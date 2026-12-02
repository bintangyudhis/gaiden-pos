<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\StockTransfer;
use App\Models\Warehouse;
use App\Services\StockService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class StockTransferController extends Controller
{
    public function __construct(private StockService $stock) {}

    public function index(Request $request): Response
    {
        $transfers = StockTransfer::with(['fromWarehouse:id,name', 'toWarehouse:id,name', 'creator:id,name'])
            ->when($request->input('status'), fn ($q, $status) => $q->where('status', $status))
            ->when($request->input('search'), fn ($q, $term) => $q->where('number', 'like', "%{$term}%"))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('Transfer/Index', [
            'transfers' => $transfers,
            'statuses' => StockTransfer::LABELS,
            'filters' => [
                'status' => $request->input('status'),
                'search' => $request->input('search'),
            ],
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Transfer/Create', [
            'warehouses' => Warehouse::where('is_active', true)->orderBy('name')->get(['id', 'name']),
            'products' => Product::active()->orderBy('name')->get(['id', 'name', 'sku']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'from_warehouse_id' => ['required', 'exists:warehouses,id'],
            'to_warehouse_id' => ['required', 'exists:warehouses,id'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'exists:products,id'],
            'items.*.qty' => ['required', 'integer', 'min:1'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $transfer = $this->stock->createTransfer($request->user()->id, $data);

        return redirect()->route('transfer.show', $transfer)
            ->with('success', 'Transfer '.$transfer->number.' dibuat sebagai draf.');
    }

    public function show(StockTransfer $transfer): Response
    {
        $transfer->load(['fromWarehouse:id,name', 'toWarehouse:id,name', 'creator:id,name', 'items.product:id,name,sku']);

        return Inertia::render('Transfer/Show', ['transfer' => $transfer]);
    }

    public function send(Request $request, StockTransfer $transfer): RedirectResponse
    {
        $this->stock->sendTransfer($request->user()->id, $transfer);

        return redirect()->route('transfer.show', $transfer)
            ->with('success', 'Transfer '.$transfer->number.' dikirim, stok keluar dari gudang asal.');
    }

    public function receive(Request $request, StockTransfer $transfer): RedirectResponse
    {
        $this->stock->receiveTransfer($request->user()->id, $transfer);

        return redirect()->route('transfer.show', $transfer)
            ->with('success', 'Transfer '.$transfer->number.' diterima, stok masuk gudang tujuan.');
    }

    public function cancel(Request $request, StockTransfer $transfer): RedirectResponse
    {
        $this->stock->cancelTransfer($request->user()->id, $transfer);

        return redirect()->route('transfer.show', $transfer)
            ->with('success', 'Transfer '.$transfer->number.' dibatalkan.');
    }
}
