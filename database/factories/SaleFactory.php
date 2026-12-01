<?php

namespace Database\Factories;

use App\Models\Customer;
use App\Models\Outlet;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Sale>
 */
class SaleFactory extends Factory
{
    public function definition(): array
    {
        return [
            'outlet_id' => Outlet::factory(),
            'user_id' => User::factory(),
            'customer_id' => null,
            'invoice_number' => 'INV-TEST-'.$this->faker->unique()->numerify('########'),
            'status' => 'completed',
            'subtotal' => 0,
            'discount_total' => 0,
            'tax_total' => 0,
            'tax_mode' => 'exclusive',
            'grand_total' => 0,
            'paid_total' => 0,
            'change_total' => 0,
            'completed_at' => now(),
        ];
    }

    public function held(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'held',
            'completed_at' => null,
        ]);
    }

    public function forCustomer(): static
    {
        return $this->state(fn (array $attributes) => [
            'customer_id' => Customer::factory(),
        ]);
    }
}
