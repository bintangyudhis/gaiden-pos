<?php

namespace Database\Factories;

use App\Models\Customer;
use Illuminate\Database\Eloquent\Factories\Factory;

class PointTransactionFactory extends Factory
{
    public function definition(): array
    {
        return [
            'customer_id' => Customer::factory(),
            'sale_id' => null,
            'type' => 'earn',
            'points' => 10,
            'balance_after' => 10,
            'note' => null,
        ];
    }
}
