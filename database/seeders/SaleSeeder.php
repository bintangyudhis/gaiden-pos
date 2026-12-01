<?php

namespace Database\Seeders;

use App\Models\Customer;
use App\Models\Outlet;
use App\Models\Product;
use App\Models\User;
use App\Services\SaleService;
use Illuminate\Database\Seeder;

class SaleSeeder extends Seeder
{
    public function run(): void
    {
        $outlet = Outlet::where('code', 'OUT-001')->first();

        if (! $outlet) {
            return;
        }

        $kasir = User::role('kasir')->first() ?? User::role('owner')->first();

        if (! $kasir) {
            return;
        }

        $products = Product::where('is_active', true)->orderBy('id')->limit(6)->get();

        if ($products->count() < 3) {
            return;
        }

        $customer = Customer::where('is_member', true)->first();

        $service = app(SaleService::class);

        $carts = [
            [
                'items' => [
                    ['product_id' => $products[0]->id, 'qty' => 2, 'discount' => 0],
                    ['product_id' => $products[1]->id, 'qty' => 1, 'discount' => 0],
                ],
                'payments' => [['method' => 'tunai', 'amount' => 100000]],
                'customer' => $customer?->id,
            ],
            [
                'items' => [
                    ['product_id' => $products[2]->id, 'qty' => 3, 'discount' => 500],
                    ['product_id' => $products[3]->id, 'qty' => 1, 'discount' => 0],
                ],
                'payments' => [['method' => 'qris', 'amount' => 0]],
                'customer' => null,
            ],
            [
                'items' => [
                    ['product_id' => $products[4]->id, 'qty' => 1, 'discount' => 0],
                    ['product_id' => $products[5]->id, 'qty' => 2, 'discount' => 0],
                ],
                'payments' => [['method' => 'transfer', 'amount' => 0, 'reference' => 'TRF-20261201-001']],
                'customer' => null,
            ],
        ];

        foreach ($carts as $cart) {
            $items = array_map(fn ($item) => [
                'product_id' => $item['product_id'],
                'qty' => $item['qty'],
                'discount' => $item['discount'],
                'price' => (float) Product::find($item['product_id'])->selling_price,
            ], $cart['items']);

            $totals = $service->calculate($items, 0, 'exclusive', true);

            $payments = array_map(function ($payment) use ($totals) {
                if ((float) $payment['amount'] === 0.0) {
                    $payment['amount'] = $totals['grand_total'];
                }

                return $payment;
            }, $cart['payments']);

            $service->checkout($kasir->id, [
                'outlet_id' => $outlet->id,
                'customer_id' => $cart['customer'],
                'items' => $cart['items'],
                'payments' => $payments,
                'global_discount_percent' => 0,
                'tax_mode' => 'exclusive',
                'tax_enabled' => true,
            ]);
        }

        $service->hold($kasir->id, [
            'outlet_id' => $outlet->id,
            'customer_id' => null,
            'items' => [
                ['product_id' => $products[0]->id, 'qty' => 1, 'discount' => 0],
            ],
            'global_discount_percent' => 0,
            'tax_mode' => 'exclusive',
            'tax_enabled' => true,
            'held_label' => 'Meja 3',
        ]);
    }
}
