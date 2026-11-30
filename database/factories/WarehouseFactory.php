<?php

namespace Database\Factories;

use App\Models\Outlet;
use Illuminate\Database\Eloquent\Factories\Factory;

class WarehouseFactory extends Factory
{
    public function definition(): array
    {
        return [
            'outlet_id' => Outlet::factory(),
            'name' => 'Gudang '.fake()->city(),
            'code' => 'GDG-'.fake()->unique()->numerify('###'),
            'address' => fake()->optional()->address(),
            'is_active' => true,
        ];
    }
}
