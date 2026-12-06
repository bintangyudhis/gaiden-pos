<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Customer;
use App\Models\Outlet;
use App\Models\Product;
use App\Models\Supplier;
use App\Models\Unit;
use App\Models\User;
use App\Models\Warehouse;
use Illuminate\Database\Seeder;

class MasterDataSeeder extends Seeder
{
    public function run(): void
    {
        $units = [];
        foreach ([
            ['Pcs', 'pcs'],
            ['Kilogram', 'kg'],
            ['Liter', 'ltr'],
            ['Dus', 'dus'],
            ['Pack', 'pack'],
        ] as [$name, $symbol]) {
            $units[$symbol] = Unit::firstOrCreate(['symbol' => $symbol], ['name' => $name]);
        }

        $categories = [];
        foreach (['Makanan', 'Minuman', 'ATK', 'Elektronik', 'Pakaian'] as $name) {
            $categories[$name] = Category::firstOrCreate(['name' => $name]);
        }

        $products = [
            ['Kopi Gula Aren 250ml', 'Makanan', 'pcs', 'KOPI-AREN-250', 8000, 12000, 48],
            ['Teh Melati 500ml', 'Minuman', 'pcs', 'TEH-MELATI-500', 4000, 7000, 60],
            ['Air Mineral 600ml', 'Minuman', 'pcs', 'AQUA-600', 2500, 4000, 120],
            ['Buku Tulis A5', 'ATK', 'pcs', 'BUKU-A5', 5000, 8000, 35],
            ['Pulpen Hitam 0.5', 'ATK', 'pcs', 'PULPEN-H05', 2000, 3500, 200],
            ['Kabel USB-C 1m', 'Elektronik', 'pcs', 'KABEL-USBC-1M', 15000, 25000, 25],
            ['Kaos Polos Hitam L', 'Pakaian', 'pcs', 'KAOS-HITAM-L', 35000, 55000, 18],
            ['Gula Pasir 1kg', 'Makanan', 'kg', 'GULA-1KG', 17000, 20000, 40],
            ['Minyak Goreng 1L', 'Makanan', 'ltr', 'MINYAK-1L', 38000, 45000, 22],
            ['Mie Instan Goreng', 'Makanan', 'pcs', 'MIE-GORENG', 3000, 4500, 150],
        ];

        foreach ($products as [$name, $category, $unit, $sku, $buy, $sell, $stock]) {
            Product::firstOrCreate(['sku' => $sku], [
                'category_id' => $categories[$category]->id,
                'unit_id' => $units[$unit]->id,
                'name' => $name,
                'purchase_price' => $buy,
                'selling_price' => $sell,
                'stock' => $stock,
                'min_stock' => 5,
            ]);
        }

        foreach ([
            ['Budi Santoso', '081234567890', 'budi@example.com', true, 120],
            ['Siti Aminah', '081298765432', null, true, 45],
            ['Andi Wijaya', '085712345678', 'andi@example.com', false, 0],
            ['Rina Marlina', '081377788899', null, false, 0],
            ['Joko Prasetyo', '082144455566', 'joko@example.com', true, 300],
        ] as [$name, $phone, $email, $member, $points]) {
            Customer::firstOrCreate(['phone' => $phone], [
                'name' => $name,
                'email' => $email,
                'is_member' => $member,
                'points' => $points,
            ]);
        }

        foreach ([
            ['PT Sinar Abadi', '0215551234', 'sales@sinarabadi.test'],
            ['CV Berkah Jaya', '0215555678', 'order@berkahjaya.test'],
            ['Toko Grosir Makmur', '081233344455', null],
        ] as [$name, $phone, $email]) {
            Supplier::firstOrCreate(['name' => $name], [
                'phone' => $phone,
                'email' => $email,
            ]);
        }

        $outlet = Outlet::firstOrCreate(['code' => 'OUT-001'], [
            'name' => 'Outlet Pusat',
            'address' => 'Jl. Merdeka No. 1, Purwokerto',
            'phone' => '0281123456',
        ]);

        Warehouse::firstOrCreate(['code' => 'GDG-001'], [
            'outlet_id' => $outlet->id,
            'name' => 'Gudang Utama',
            'address' => 'Jl. Merdeka No. 1, Purwokerto',
        ]);

        // Akun kasir contoh bekerja di Outlet Pusat, supaya demo shift
        // dan batas outlet langsung terlihat setelah seed.
        User::where('email', 'kasir@gaidenpos.test')->update(['outlet_id' => $outlet->id]);
    }
}
