<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Outlet;
use App\Models\Product;
use App\Models\Sale;
use App\Services\IdempotencyService;
use App\Services\PromoService;
use App\Services\SaleService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class CashierController extends Controller
{
    public function __construct(private SaleService $sales, private PromoService $promos, private IdempotencyService $idempotency) {}

    public function index(Request $request): Response
    {
        $heldSale = null;

        if ($request->input('held')) {
            $heldSale = Sale::held()
                ->with('items.product:id,name,sku,selling_price,stock')
                ->findOrFail($request->input('held'));
        }

        $products = Product::active()
            ->with(['category:id,name', 'unit:id,name,symbol'])
            ->search($request->input('search'))
            ->orderBy('name')
            ->paginate(24)
            ->withQueryString();

        $heldSales = Sale::held()
            ->with(['outlet:id,name', 'customer:id,name'])
            ->when(! $request->user()->hasRole('owner'), fn ($q) => $q->where('user_id', $request->user()->id))
            ->orderByDesc('created_at')
            ->get(['id', 'invoice_number', 'outlet_id', 'customer_id', 'grand_total', 'held_label', 'created_at']);

        return Inertia::render('Kasir/Index', [
            'products' => $products,
            'outlets' => $this->visibleOutlets($request),
            'defaultOutletId' => $request->user()->outlet_id,
            'customers' => Customer::orderBy('name')->get(['id', 'name', 'phone', 'is_member', 'points']),
            'heldSales' => $heldSales,
            'heldSale' => $heldSale,
            'filters' => ['search' => $request->input('search')],
        ]);
    }

    /**
     * Kasir yang sudah dipasangi outlet asal hanya melihat outlet itu;
     * pemilik dan admin bebas memilih semua outlet aktif.
     */
    private function visibleOutlets(Request $request)
    {
        $user = $request->user();

        $query = Outlet::where('is_active', true)->orderBy('name');

        if ($user->outlet_id && ! $user->hasRole('owner') && ! $user->hasRole('admin')) {
            $query->where('id', $user->outlet_id);
        }

        return $query->get(['id', 'name', 'code']);
    }

    public function searchProducts(Request $request): JsonResponse
    {
        $products = Product::active()
            ->search($request->input('q'))
            ->orderBy('name')
            ->limit(20)
            ->get(['id', 'name', 'sku', 'barcode', 'selling_price', 'stock']);

        return response()->json(['data' => $products]);
    }

    public function checkPromo(Request $request): JsonResponse
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'max:20'],
            'subtotal' => ['required', 'numeric', 'min:0'],
            'customer_id' => ['nullable', 'exists:customers,id'],
        ]);

        $customer = ($data['customer_id'] ?? null) ? Customer::findOrFail($data['customer_id']) : null;

        try {
            $promo = $this->promos->validateCode($data['code'], (float) $data['subtotal'], $customer);
        } catch (ValidationException $e) {
            return response()->json(['message' => $e->errors()['promo_code'][0] ?? 'Kode promo tidak valid.'], 422);
        }

        return response()->json([
            'data' => [
                'code' => $promo->code,
                'name' => $promo->name,
                'type' => $promo->type,
                'value' => (float) $promo->value,
                'discount' => $this->promos->calculateDiscount($promo, (float) $data['subtotal']),
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse|JsonResponse
    {
        $data = $this->validateCart($request);

        $key = $request->header('Idempotency-Key');
        $claim = null;

        if ($key !== null && strlen($key) >= 1 && strlen($key) <= 100) {
            $existing = $this->idempotency->lookup($request->user()->id, $key, IdempotencyService::ENDPOINT_WEB_SALE);

            if ($existing !== null && $existing->sale_id !== null) {
                if ($request->header('X-Offline-Sync') === '1') {
                    return response()->json([
                        'id' => $existing->sale->id,
                        'invoice_number' => $existing->sale->invoice_number,
                        'grand_total' => (float) $existing->sale->grand_total,
                        'receipt_url' => route('penjualan.struk', $existing->sale),
                    ]);
                }

                return redirect()->route('penjualan.struk', $existing->sale_id)
                    ->with('success', 'Transaksi '.$existing->sale->invoice_number.' selesai.');
            }

            if ($existing !== null) {
                return redirect()->route('kasir.index')
                    ->with('error', 'Transaksi dengan kunci ini sedang diproses, coba lagi sebentar.');
            }

            $claim = $this->idempotency->claim($request->user()->id, $key, IdempotencyService::ENDPOINT_WEB_SALE);

            if ($claim === null) {
                return redirect()->route('kasir.index')
                    ->with('error', 'Transaksi dengan kunci ini sedang diproses, coba lagi sebentar.');
            }
        }

        try {
            $sale = $this->sales->checkout($request->user()->id, $data);
        } catch (\Throwable $e) {
            $claim?->delete();

            throw $e;
        }

        if ($claim !== null) {
            $this->idempotency->complete($claim, 302, null, $sale->id);
        }

        // Sinkronisasi antrean offline meminta JSON, bukan redirect
        // Inertia, supaya klien tahu transaksi mana yang sudah masuk.
        if ($request->header('X-Offline-Sync') === '1') {
            return response()->json([
                'id' => $sale->id,
                'invoice_number' => $sale->invoice_number,
                'grand_total' => (float) $sale->grand_total,
                'receipt_url' => route('penjualan.struk', $sale),
            ], 201);
        }

        return redirect()->route('penjualan.struk', $sale)
            ->with('success', 'Transaksi '.$sale->invoice_number.' selesai.');
    }

    public function hold(Request $request): RedirectResponse
    {
        $data = $this->validateCart($request, false);

        $sale = $this->sales->hold($request->user()->id, $data);

        return redirect()->route('kasir.index')
            ->with('success', 'Transaksi ditahan sebagai '.$sale->invoice_number.'.');
    }

    public function completeHeld(Request $request, Sale $sale): RedirectResponse
    {
        $data = $request->validate([
            'payments' => ['required', 'array', 'min:1'],
            'payments.*.method' => ['required', 'string', 'in:'.implode(',', Sale::PAYMENT_METHODS)],
            'payments.*.amount' => ['required', 'numeric', 'min:0'],
            'payments.*.reference' => ['nullable', 'string', 'max:100'],
        ]);

        $sale = $this->sales->completeHeld($request->user()->id, $sale, $data['payments']);

        return redirect()->route('penjualan.struk', $sale)
            ->with('success', 'Transaksi '.$sale->invoice_number.' selesai.');
    }

    public function destroyHeld(Request $request, Sale $sale): RedirectResponse
    {
        if (! $sale->isHeld()) {
            return redirect()->route('kasir.index')
                ->with('error', 'Hanya transaksi ditahan yang bisa dihapus.');
        }

        if ($sale->user_id !== $request->user()->id && ! $request->user()->hasRole('owner')) {
            abort(403);
        }

        $sale->delete();

        return redirect()->route('kasir.index')
            ->with('success', 'Transaksi ditahan dihapus.');
    }

    private function validateCart(Request $request, bool $withPayments = true): array
    {
        $user = $request->user();

        $rules = [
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
            'held_label' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string', 'max:500'],
        ];

        if ($withPayments) {
            $rules['payments'] = ['required', 'array', 'min:1'];
            $rules['payments.*.method'] = ['required', 'string', 'in:'.implode(',', Sale::PAYMENT_METHODS)];
            $rules['payments.*.amount'] = ['required', 'numeric', 'min:0'];
            $rules['payments.*.reference'] = ['nullable', 'string', 'max:100'];
        }

        return $request->validate($rules);
    }
}
