<?php

namespace App\Http\Controllers;

use App\Models\Purchase;
use App\Services\PurchaseService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PurchaseReceiptController extends Controller
{
    public function __construct(private PurchaseService $purchases) {}

    public function create(Purchase $purchase): Response
    {
        $purchase->load(['supplier:id,name', 'warehouse:id,name', 'items.product:id,name,sku']);

        return Inertia::render('Penerimaan/Create', ['purchase' => $purchase]);
    }

    public function store(Request $request, Purchase $purchase): RedirectResponse
    {
        $data = $request->validate([
            'items' => ['required', 'array', 'min:1'],
            'items.*.purchase_item_id' => ['required', 'exists:purchase_items,id'],
            'items.*.qty' => ['required', 'integer', 'min:1'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $receipt = $this->purchases->receivePurchase(
            $request->user()->id,
            $purchase,
            $data['items'],
            $data['notes'] ?? null,
        );

        return redirect()->route('pembelian.show', $purchase)
            ->with('success', 'Penerimaan '.$receipt->number.' dicatat, stok masuk '.$purchase->warehouse->name.'.');
    }
}
