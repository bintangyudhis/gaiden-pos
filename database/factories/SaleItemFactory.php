<?php

namespace Database\Factories;

use App\Models\Product;
use App\Models\Sale;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\SaleItem>
 */
class SaleItemFactory extends Factory
{
    public function definition(): array
    {
        $price = $this->faker->numberBetween(5000, 50000);
        $qty = $this->faker->numberBetween(1, 5);

        return [
            'sale_id' => Sale::factory(),
            'product_id' => Product::factory(),
            'product_name' => $this->faker->words(2, true),
            'price' => $price,
            'discount' => 0,
            'cost' => (int) round($price * 0.6),
            'qty' => $qty,
            'subtotal' => $price * $qty,
        ];
    }
}
