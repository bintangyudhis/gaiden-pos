<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Sale;
use App\Services\IdempotencyService;
use App\Services\SaleService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class SaleController extends Controller
{
    public function __construct(private SaleService $sales, private IdempotencyService $idempotency) {}

    public function index(Request $request): JsonResponse
    {
        $sales = Sale::with(['outlet:id,name', 'customer:id,name'])
            ->when($this->isScopedToOwnOutlet($request->user()), fn ($q) => $q->where('outlet_id', $request->user()->outlet_id))
            ->when($request->input('outlet_id'), fn ($q, $id) => $q->where('outlet_id', $id))
            ->when($request->input('status'), fn ($q, $status) => $q->where('status', $status))
            ->when($request->input('search'), fn ($q, $term) => $q->where('invoice_number', 'like', "%{$term}%"))
            ->orderByDesc('created_at')
            ->paginate(min((int) $request->input('per_page', 15), 100));

        return response()->json($sales);
    }

    public function show(Request $request, Sale $sale): JsonResponse
    {
        $this->ensureSaleVisible($request->user(), $sale);

        return response()->json($sale->load(['outlet', 'customer', 'items', 'payments']));
    }

    public function store(Request $request): JsonResponse
    {
        $user = $request->user();

        $data = $request->validate([
            'outlet_id' => ['required', 'exists:outlets,id', function ($attribute, $value, $fail) use ($user) {
                if ($user->outlet_id && ! $user->hasRole('owner') && ! $user->hasRole('admin')
                    && (int) $value !== (int) $user->outlet_id) {
                    $fail('Kasir hanya bisa bertransaksi di outlet asalnya.');
                }
            }],
            'customer_id' => ['nullable', 'exists:customers,id'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'exists:products,id'],
            'items.*.qty' => ['required', 'integer', 'min:1'],
            'items.*.discount' => ['nullable', 'numeric', 'min:0'],
            'global_discount_percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'promo_code' => ['nullable', 'string', 'max:20'],
            'points_redeemed' => ['nullable', 'integer', 'min:0'],
            'tax_mode' => ['nullable', 'string', 'in:exclusive,inclusive'],
            'tax_enabled' => ['nullable', 'boolean'],
            'notes' => ['nullable', 'string', 'max:500'],
            'payments' => ['required', 'array', 'min:1'],
            'payments.*.method' => ['required', 'string', 'in:'.implode(',', Sale::PAYMENT_METHODS)],
            'payments.*.amount' => ['required', 'numeric', 'min:0'],
            'payments.*.reference' => ['nullable', 'string', 'max:100'],
        ]);

        $key = $request->header('Idempotency-Key');

        if ($key !== null && (strlen($key) < 1 || strlen($key) > 100)) {
            return response()->json(['message' => 'Idempotency-Key harus 1 sampai 100 karakter.'], 422);
        }

        $claim = null;

        if ($key !== null) {
            $replay = $this->replayIfCompleted($request->user()->id, $key);

            if ($replay !== null) {
                return $replay;
            }

            $claim = $this->idempotency->claim($request->user()->id, $key, IdempotencyService::ENDPOINT_API_SALE);

            if ($claim === null) {
                $replay = $this->replayIfCompleted($request->user()->id, $key);

                return $replay ?? response()->json(
                    ['message' => 'Transaksi dengan kunci ini sedang diproses, coba lagi sebentar.'],
                    409
                );
            }
        }

        try {
            $sale = $this->sales->checkout($request->user()->id, $data);
        } catch (\Throwable $e) {
            // Transaksi gagal (mis. stok kurang) tidak boleh mengunci
            // kunci selamanya; kirim ulang boleh mencoba lagi.
            $claim?->delete();

            throw $e;
        }

        $body = $sale->load(['items', 'payments'])->toArray();

        if ($claim !== null) {
            $this->idempotency->complete($claim, 201, $body, $sale->id);
        }

        return response()->json($body, 201);
    }

    /**
     * Kirim ulang kunci yang sama mengembalikan respons transaksi
     * pertama. null bila kunci belum pernah dipakai atau transaksinya
     * masih berjalan (pemanggil menjawab 409).
     */
    private function replayIfCompleted(int $userId, string $key): ?JsonResponse
    {
        $existing = $this->idempotency->lookup($userId, $key, IdempotencyService::ENDPOINT_API_SALE);

        if ($existing === null) {
            return null;
        }

        if ($existing->isCompleted()) {
            return response()->json($existing->response_body, $existing->response_status);
        }

        return response()->json(
            ['message' => 'Transaksi dengan kunci ini sedang diproses, coba lagi sebentar.'],
            409
        );
    }

    /**
     * Batalkan transaksi selesai lewat API. Butuh izin
     * penjualan-batalkan (owner/admin) dan, untuk kasir yang
     * punya outlet asal, transaksinya harus dari outlet itu.
     */
    public function void(Request $request, Sale $sale): JsonResponse
    {
        $user = $request->user();

        if (! $user->can('penjualan-batalkan')) {
            abort(403, 'Tidak punya izin membatalkan penjualan.');
        }

        $this->ensureSaleVisible($user, $sale);

        $data = $request->validate([
            'void_reason' => ['required', 'string', 'max:500'],
        ]);

        $voided = $this->sales->void($user->id, $sale, $data['void_reason']);

        return response()->json($voided->load(['items', 'payments']));
    }

    /**
     * Kasir dengan outlet asal hanya boleh melihat transaksi
     * outletnya sendiri; pemilik dan admin bebas semua outlet.
     */
    private function isScopedToOwnOutlet($user): bool
    {
        return (bool) $user->outlet_id && ! $user->hasRole('owner') && ! $user->hasRole('admin');
    }

    private function ensureSaleVisible($user, Sale $sale): void
    {
        if ($this->isScopedToOwnOutlet($user) && (int) $sale->outlet_id !== (int) $user->outlet_id) {
            abort(404);
        }
    }
}
