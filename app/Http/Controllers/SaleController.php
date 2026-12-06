<?php

namespace App\Http\Controllers;

use App\Models\Sale;
use App\Services\SaleService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class SaleController extends Controller
{
    public function __construct(private SaleService $sales) {}

    public function index(Request $request): Response
    {
        $sales = Sale::with(['outlet:id,name', 'customer:id,name', 'user:id,name'])
            ->when($request->input('search'), fn ($q, $term) => $q->where('invoice_number', 'like', "%{$term}%"))
            ->when($request->input('outlet_id'), fn ($q, $id) => $q->where('outlet_id', $id))
            ->when($request->input('status'), fn ($q, $status) => $q->where('status', $status))
            ->when($request->input('dari'), fn ($q, $date) => $q->whereDate('created_at', '>=', $date))
            ->when($request->input('sampai'), fn ($q, $date) => $q->whereDate('created_at', '<=', $date))
            ->orderByDesc('created_at')
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('Penjualan/Index', [
            'sales' => $sales,
            'outlets' => \App\Models\Outlet::orderBy('name')->get(['id', 'name']),
            'filters' => [
                'search' => $request->input('search'),
                'outlet_id' => $request->input('outlet_id'),
                'status' => $request->input('status'),
                'dari' => $request->input('dari'),
                'sampai' => $request->input('sampai'),
            ],
            'summary' => [
                'total_completed' => Sale::completed()->count(),
                'total_omzet' => (float) Sale::completed()->sum('grand_total'),
            ],
        ]);
    }

    public function show(Sale $penjualan): Response
    {
        $penjualan->load(['outlet', 'customer', 'user:id,name', 'items.product:id,name,sku', 'payments']);

        return Inertia::render('Penjualan/Show', [
            'sale' => $penjualan,
        ]);
    }

    public function receipt(Sale $penjualan): Response
    {
        $penjualan->load(['outlet', 'customer', 'user:id,name', 'items', 'payments']);

        return Inertia::render('Penjualan/Receipt', [
            'sale' => $penjualan,
        ]);
    }

    public function void(Request $request, Sale $penjualan): RedirectResponse
    {
        $data = $request->validate([
            'void_reason' => ['required', 'string', 'max:500'],
        ]);

        $this->sales->void($request->user()->id, $penjualan, $data['void_reason']);

        return redirect()->route('penjualan.show', $penjualan)
            ->with('success', 'Transaksi '.$penjualan->invoice_number.' dibatalkan, stok dikembalikan.');
    }
}
