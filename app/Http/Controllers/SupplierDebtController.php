<?php

namespace App\Http\Controllers;

use App\Models\Purchase;
use App\Models\Supplier;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class SupplierDebtController extends Controller
{
    public function index(Request $request): Response
    {
        $debts = Purchase::with(['supplier:id,name', 'warehouse:id,name'])
            ->whereIn('status', [
                Purchase::STATUS_ORDERED,
                Purchase::STATUS_PARTIALLY_RECEIVED,
                Purchase::STATUS_RECEIVED,
            ])
            ->whereColumn('total', '>', 'paid_amount')
            ->when($request->input('supplier_id'), fn ($q, $id) => $q->where('supplier_id', $id))
            ->when($request->boolean('jatuh_tempo'), fn ($q) => $q->whereDate('due_date', '<', today()))
            ->latest('due_date')
            ->paginate(15)
            ->withQueryString();

        $summary = Purchase::whereIn('status', [
                Purchase::STATUS_ORDERED,
                Purchase::STATUS_PARTIALLY_RECEIVED,
                Purchase::STATUS_RECEIVED,
            ])
            ->whereColumn('total', '>', 'paid_amount')
            ->selectRaw('COUNT(*) as po_count, COALESCE(SUM(total - paid_amount), 0) as total_remaining, COALESCE(SUM(CASE WHEN due_date < CURRENT_DATE THEN total - paid_amount ELSE 0 END), 0) as overdue_remaining')
            ->first();

        return Inertia::render('Hutang/Index', [
            'debts' => $debts,
            'summary' => [
                'po_count' => (int) $summary->po_count,
                'total_remaining' => (float) $summary->total_remaining,
                'overdue_remaining' => (float) $summary->overdue_remaining,
            ],
            'suppliers' => Supplier::orderBy('name')->get(['id', 'name']),
            'filters' => [
                'supplier_id' => $request->input('supplier_id'),
                'jatuh_tempo' => $request->boolean('jatuh_tempo'),
            ],
        ]);
    }
}
