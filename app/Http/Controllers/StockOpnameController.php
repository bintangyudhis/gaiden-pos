<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\StockOpname;
use App\Models\Warehouse;
use App\Services\StockService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class StockOpnameController extends Controller
{
    public function __construct(private StockService $stock) {}

    public function index(Request $request): Response
    {
        $opnames = StockOpname::with(['warehouse:id,name', 'creator:id,name'])
            ->when($request->input('status'), fn ($q, $status) => $q->where('status', $status))
            ->when($request->input('search'), fn ($q, $term) => $q->where('number', 'like', "%{$term}%"))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('Opname/Index', [
            'opnames' => $opnames,
            'statuses' => StockOpname::LABELS,
            'filters' => [
                'status' => $request->input('status'),
                'search' => $request->input('search'),
            ],
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Opname/Create', [
            'warehouses' => Warehouse::where('is_active', true)->orderBy('name')->get(['id', 'name']),
            'products' => Product::active()->orderBy('name')->get(['id', 'name', 'sku']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'warehouse_id' => ['required', 'exists:warehouses,id'],
            'product_ids' => ['required', 'array', 'min:1'],
            'product_ids.*' => ['required', 'exists:products,id'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $opname = $this->stock->createOpname($request->user()->id, $data);

        return redirect()->route('opname.show', $opname)
            ->with('success', 'Opname '.$opname->number.' dibuat, isi hasil hitung tiap barang.');
    }

    public function show(StockOpname $opname): Response
    {
        $opname->load(['warehouse:id,name', 'creator:id,name', 'items.product:id,name,sku']);

        $opname->items->each(function ($item) {
            $item->difference = $item->difference();
        });

        return Inertia::render('Opname/Show', ['opname' => $opname]);
    }

    public function complete(Request $request, StockOpname $opname): RedirectResponse
    {
        $data = $request->validate([
            'counts' => ['required', 'array', 'min:1'],
            'counts.*.product_id' => ['required', 'exists:products,id'],
            'counts.*.counted_stock' => ['required', 'integer', 'min:0'],
        ]);

        $this->stock->completeOpname($request->user()->id, $opname, $data['counts']);

        return redirect()->route('opname.show', $opname)
            ->with('success', 'Opname '.$opname->number.' selesai, stok disesuaikan ke hasil hitung.');
    }

    public function cancel(StockOpname $opname): RedirectResponse
    {
        $this->stock->cancelOpname($opname);

        return redirect()->route('opname.show', $opname)
            ->with('success', 'Opname '.$opname->number.' dibatalkan.');
    }
}
