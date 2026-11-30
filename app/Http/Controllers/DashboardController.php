<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Customer;
use App\Models\Product;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function index(): Response
    {
        $lowStock = Product::active()
            ->whereColumn('stock', '<=', 'min_stock')
            ->orderBy('stock')
            ->limit(5)
            ->get(['id', 'name', 'sku', 'stock', 'min_stock']);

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
        ]);
    }
}
