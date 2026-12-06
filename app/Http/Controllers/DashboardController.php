<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Customer;
use App\Models\Product;
use App\Services\ShiftService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __construct(private ShiftService $shifts) {}

    public function index(Request $request): Response
    {
        $lowStock = Product::active()
            ->whereColumn('stock', '<=', 'min_stock')
            ->orderBy('stock')
            ->limit(5)
            ->get(['id', 'name', 'sku', 'stock', 'min_stock']);

        $currentShift = $this->shifts->currentShift($request->user()->id);

        return Inertia::render('Dashboard', [
            'stats' => [
                'products_count' => Product::count(),
                'categories_count' => Category::count(),
                'customers_count' => Customer::count(),
                'low_stock_count' => Product::active()
                    ->whereColumn('stock', '<=', 'min_stock')
                    ->count(),
            ],
            'low_stock_products' => $lowStock,
            'current_shift' => $currentShift ? [
                'outlet_name' => $currentShift->outlet->name,
                'opened_at' => $currentShift->opened_at,
                'opening_cash' => (float) $currentShift->opening_cash,
                'expected_cash' => $this->shifts->expectedCash($currentShift),
            ] : null,
        ]);
    }
}
