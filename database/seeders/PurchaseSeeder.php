<?php

namespace Database\Seeders;

use App\Models\Product;
use App\Models\Supplier;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\PurchaseService;
use Illuminate\Database\Seeder;

class PurchaseSeeder extends Seeder
{
    public function run(): void
    {
        $gudang = Warehouse::where('code', 'GDG-001')->first();
        $owner = User::role('owner')->first() ?? User::first();

        if (! $gudang || ! $owner) {
            return;
        }

        $kopi = Product::where('sku', 'KOPI-AREN-250')->first();
        $gula = Product::where('sku', 'GULA-1KG')->first();
        $mie = Product::where('sku', 'MIE-GORENG')->first();

        if (! $kopi || ! $gula || ! $mie) {
            return;
        }

        $service = app(PurchaseService::class);
        $sinar = Supplier::where('name', 'PT Sinar Abadi')->first();
        $berkah = Supplier::where('name', 'CV Berkah Jaya')->first();
        $makmur = Supplier::where('name', 'Toko Grosir Makmur')->first();

        if ($sinar) {
            $service->createPurchase($owner->id, [
                'supplier_id' => $sinar->id,
                'warehouse_id' => $gudang->id,
                'purchase_date' => now()->toDateString(),
                'due_date' => now()->addDays(14)->toDateString(),
                'discount_amount' => 0,
                'tax_percent' => 11,
                'items' => [
                    ['product_id' => $kopi->id, 'qty' => 24, 'purchase_price' => 8000],
                    ['product_id' => $gula->id, 'qty' => 10, 'purchase_price' => 17000],
                ],
                'notes' => 'Contoh PO draf: restock kopi dan gula.',
            ]);
        }

        if ($berkah) {
            $dipesan = $service->createPurchase($owner->id, [
                'supplier_id' => $berkah->id,
                'warehouse_id' => $gudang->id,
                'purchase_date' => now()->toDateString(),
                'due_date' => now()->addDays(7)->toDateString(),
                'discount_amount' => 10000,
                'tax_percent' => 0,
                'items' => [
                    ['product_id' => $mie->id, 'qty' => 100, 'purchase_price' => 3000],
                ],
                'notes' => 'Contoh PO dipesan: mie instan 100 pcs.',
            ]);
            $service->orderPurchase($owner->id, $dipesan);
        }

        if ($makmur) {
            $sebagian = $service->createPurchase($owner->id, [
                'supplier_id' => $makmur->id,
                'warehouse_id' => $gudang->id,
                'purchase_date' => now()->subDays(2)->toDateString(),
                'due_date' => now()->addDays(5)->toDateString(),
                'discount_amount' => 0,
                'tax_percent' => 0,
                'items' => [
                    ['product_id' => $kopi->id, 'qty' => 20, 'purchase_price' => 8000],
                ],
                'notes' => 'Contoh PO diterima sebagian + dibayar sebagian.',
            ]);
            $service->orderPurchase($owner->id, $sebagian);
            $service->receivePurchase($owner->id, $sebagian->fresh(), [
                ['purchase_item_id' => $sebagian->items[0]->id, 'qty' => 12],
            ], 'Barang dicek, kondisi baik.');
            $service->recordPayment($owner->id, $sebagian->fresh(), [
                'payment_date' => now()->toDateString(),
                'amount' => 50000,
                'method' => 'transfer',
                'reference' => 'Contoh bayar sebagian',
            ]);
        }
    }
}
