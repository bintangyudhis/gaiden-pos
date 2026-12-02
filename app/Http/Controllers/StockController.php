<?php

namespace App\Http\Controllers;

use App\Models\StockMovement;
use App\Models\Warehouse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class StockController extends Controller
{
    public function index(Request $request): Response
    {
        $stocks = DB::table('product_warehouse')
            ->join('products', 'products.id', '=', 'product_warehouse.product_id')
            ->join('warehouses', 'warehouses.id', '=', 'product_warehouse.warehouse_id')
            ->leftJoin('categories', 'categories.id', '=', 'products.category_id')
            ->when($request->input('warehouse_id'), fn ($q, $id) => $q->where('product_warehouse.warehouse_id', $id))
            ->when($request->input('search'), function ($q, $term) {
                $q->where(function ($sub) use ($term) {
                    $sub->where('products.name', 'like', "%{$term}%")
                        ->orWhere('products.sku', 'like', "%{$term}%");
                });
            })
            ->orderBy('warehouses.name')
            ->orderBy('products.name')
            ->select([
                'product_warehouse.product_id',
                'product_warehouse.warehouse_id',
                'product_warehouse.stock',
                'product_warehouse.min_stock',
                'products.name as product_name',
                'products.sku',
                'products.stock as total_stock',
                'warehouses.name as warehouse_name',
                'categories.name as category_name',
            ])
            ->paginate(15)
            ->withQueryString();

        $movements = StockMovement::with(['product:id,name,sku', 'warehouse:id,name', 'user:id,name'])
            ->when($request->input('warehouse_id'), fn ($q, $id) => $q->where('warehouse_id', $id))
            ->when($request->input('type'), fn ($q, $type) => $q->where('type', $type))
            ->latest()
            ->paginate(15, ['*'], 'movement_page')
            ->withQueryString();

        return Inertia::render('Stok/Index', [
            'stocks' => $stocks,
            'movements' => $movements,
            'warehouses' => Warehouse::orderBy('name')->get(['id', 'name']),
            'types' => StockMovement::LABELS,
            'filters' => [
                'warehouse_id' => $request->input('warehouse_id'),
                'search' => $request->input('search'),
                'type' => $request->input('type'),
            ],
        ]);
    }
}
