<?php

namespace App\Http\Controllers;

use App\Models\Purchase;
use App\Services\PurchaseService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class PurchasePaymentController extends Controller
{
    public function __construct(private PurchaseService $purchases) {}

    public function store(Request $request, Purchase $pembelian): RedirectResponse
    {
        $data = $request->validate([
            'payment_date' => ['required', 'date'],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'method' => ['required', 'string', 'in:'.implode(',', Purchase::PAYMENT_METHODS)],
            'reference' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $this->purchases->recordPayment($request->user()->id, $pembelian, $data);

        return redirect()->route('pembelian.show', $pembelian)
            ->with('success', 'Pembayaran hutang Rp'.number_format((float) $data['amount'], 0, ',', '.').' dicatat untuk '.$pembelian->number.'.');
    }
}
