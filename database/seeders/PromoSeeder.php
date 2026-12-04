<?php

namespace Database\Seeders;

use App\Models\Promo;
use Illuminate\Database\Seeder;

class PromoSeeder extends Seeder
{
    public function run(): void
    {
        $promos = [
            [
                'code' => 'HEMAT10',
                'name' => 'Hemat 10% (maks Rp50.000)',
                'type' => 'persen',
                'value' => 10,
                'min_purchase' => 100000,
                'max_discount' => 50000,
                'starts_at' => now()->startOfDay(),
                'ends_at' => now()->addMonths(3)->endOfDay(),
                'usage_limit' => null,
                'is_active' => true,
                'is_member_only' => false,
            ],
            [
                'code' => 'GAIDEN5K',
                'name' => 'Potongan Rp5.000',
                'type' => 'nominal',
                'value' => 5000,
                'min_purchase' => 50000,
                'max_discount' => null,
                'starts_at' => now()->startOfDay(),
                'ends_at' => now()->addMonths(3)->endOfDay(),
                'usage_limit' => null,
                'is_active' => true,
                'is_member_only' => false,
            ],
            [
                'code' => 'MEMBER15',
                'name' => 'Member 15% (maks Rp100.000)',
                'type' => 'persen',
                'value' => 15,
                'min_purchase' => 50000,
                'max_discount' => 100000,
                'starts_at' => now()->startOfDay(),
                'ends_at' => now()->addMonths(3)->endOfDay(),
                'usage_limit' => 100,
                'is_active' => true,
                'is_member_only' => true,
            ],
        ];

        foreach ($promos as $promo) {
            Promo::updateOrCreate(['code' => $promo['code']], $promo);
        }
    }
}
