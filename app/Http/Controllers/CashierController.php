<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Outlet;
use App\Models\Product;
use App\Models\Sale;
use App\Services\SaleService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CashierController extends Controller
{
    public function __construct(private SaleService $sales) {}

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
            'outlets' => Outlet::where('is_active', true)->orderBy('name')->get(['id', 'name', 'code']),
            'customers' => Customer::orderBy('name')->get(['id', 'name', 'phone', 'is_member']),
            'heldSales' => $heldSales,
            'heldSale' => $heldSale,
            'filters' => ['search' => $request->input('search')],
        ]);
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

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validateCart($request);

        $sale = $this->sales->checkout($request->user()->id, $data);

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

        $sale = $this->sales->completeHeld($sale, $data['payments']);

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
        $rules = [
            'outlet_id' => ['required', 'exists:outlets,id'],
            'customer_id' => ['nullable', 'exists:customers,id'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'exists:products,id'],
            'items.*.qty' => ['required', 'integer', 'min:1'],
            'items.*.discount' => ['nullable', 'numeric', 'min:0'],
            'global_discount_percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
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
