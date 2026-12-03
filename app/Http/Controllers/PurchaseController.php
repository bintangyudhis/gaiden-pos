<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Purchase;
use App\Models\Supplier;
use App\Models\Warehouse;
use App\Services\PurchaseService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PurchaseController extends Controller
{
    public function __construct(private PurchaseService $purchases) {}

    public function index(Request $request): Response
    {
        $purchases = Purchase::with(['supplier:id,name', 'warehouse:id,name', 'creator:id,name'])
            ->when($request->input('status'), fn ($q, $status) => $q->where('status', $status))
            ->when($request->input('supplier_id'), fn ($q, $id) => $q->where('supplier_id', $id))
            ->when($request->input('search'), fn ($q, $term) => $q->where('number', 'like', "%{$term}%"))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('Pembelian/Index', [
            'purchases' => $purchases,
            'statuses' => Purchase::LABELS,
            'suppliers' => Supplier::orderBy('name')->get(['id', 'name']),
            'filters' => [
                'status' => $request->input('status'),
                'supplier_id' => $request->input('supplier_id'),
                'search' => $request->input('search'),
            ],
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Pembelian/Create', [
            'suppliers' => Supplier::orderBy('name')->get(['id', 'name']),
            'warehouses' => Warehouse::where('is_active', true)->orderBy('name')->get(['id', 'name']),
            'products' => Product::active()->orderBy('name')->get(['id', 'name', 'sku', 'purchase_price']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'supplier_id' => ['required', 'exists:suppliers,id'],
            'warehouse_id' => ['required', 'exists:warehouses,id'],
            'purchase_date' => ['required', 'date'],
            'due_date' => ['nullable', 'date', 'after_or_equal:purchase_date'],
            'discount_amount' => ['nullable', 'numeric', 'min:0'],
            'tax_percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'exists:products,id'],
            'items.*.qty' => ['required', 'integer', 'min:1'],
            'items.*.purchase_price' => ['required', 'numeric', 'min:0'],
            'items.*.discount_amount' => ['nullable', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $pembelian = $this->purchases->createPurchase($request->user()->id, $data);

        return redirect()->route('pembelian.show', $pembelian)
            ->with('success', 'PO '.$pembelian->number.' dibuat sebagai draf.');
    }

    public function show(Purchase $pembelian): Response
    {
        $pembelian->load([
            'supplier:id,name,phone',
            'warehouse:id,name',
            'creator:id,name',
            'items.product:id,name,sku',
            'receipts.receiver:id,name',
            'receipts.items.product:id,name,sku',
            'payments.payer:id,name',
        ]);

        return Inertia::render('Pembelian/Show', [
            'purchase' => $pembelian,
            'statuses' => Purchase::LABELS,
            'paymentMethods' => Purchase::PAYMENT_METHOD_LABELS,
        ]);
    }

    public function order(Request $request, Purchase $pembelian): RedirectResponse
    {
        $this->purchases->orderPurchase($request->user()->id, $pembelian);

        return redirect()->route('pembelian.show', $pembelian)
            ->with('success', 'PO '.$pembelian->number.' dipesan ke pemasok.');
    }

    public function cancel(Request $request, Purchase $pembelian): RedirectResponse
    {
        $this->purchases->cancelPurchase($pembelian);

        return redirect()->route('pembelian.show', $pembelian)
            ->with('success', 'PO '.$pembelian->number.' dibatalkan.');
    }
}
