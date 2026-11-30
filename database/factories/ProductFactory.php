<?php

namespace Database\Factories;

use App\Models\Category;
use App\Models\Unit;
use Illuminate\Database\Eloquent\Factories\Factory;

class ProductFactory extends Factory
{
    public function definition(): array
    {
        $purchase = fake()->numberBetween(1000, 50000);

        return [
            'category_id' => Category::factory(),
            'unit_id' => Unit::factory(),
            'name' => fake()->words(3, true),
            'sku' => 'SKU-'.fake()->unique()->numerify('######'),
            'barcode' => fake()->optional()->numerify('899##########'),
            'description' => fake()->optional()->sentence(),
            'purchase_price' => $purchase,
            'selling_price' => $purchase + fake()->numberBetween(500, 20000),
            'stock' => fake()->numberBetween(0, 100),
            'min_stock' => 5,
            'is_active' => true,
        ];
    }
}
