<?php

namespace Database\Seeders;

use App\Models\Product;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\StockService;
use Illuminate\Database\Seeder;

class StockSeeder extends Seeder
{
    public function run(): void
    {
        $utama = Warehouse::where('code', 'GDG-001')->first();

        if (! $utama) {
            return;
        }

        $cabang = Warehouse::firstOrCreate(['code' => 'GDG-002'], [
            'outlet_id' => $utama->outlet_id,
            'name' => 'Gudang Cabang',
            'address' => 'Jl. Merdeka No. 88, Purwokerto',
        ]);

        foreach (Product::all() as $product) {
            $utama->products()->syncWithoutDetaching([
                $product->id => ['stock' => $product->stock, 'min_stock' => $product->min_stock],
            ]);
        }

        $owner = User::role('owner')->first() ?? User::first();

        if (! $owner) {
            return;
        }

        $kopi = Product::where('sku', 'KOPI-AREN-250')->first();

        if ($kopi && $kopi->stock >= 10) {
            app(StockService::class)->createTransfer($owner->id, [
                'from_warehouse_id' => $utama->id,
                'to_warehouse_id' => $cabang->id,
                'items' => [['product_id' => $kopi->id, 'qty' => 10]],
                'notes' => 'Contoh transfer: restock gudang cabang.',
            ]);
        }
    }
}
