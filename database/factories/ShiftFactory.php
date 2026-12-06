<?php

namespace Database\Factories;

use App\Models\Outlet;
use App\Models\Shift;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Shift>
 */
class ShiftFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'outlet_id' => Outlet::factory(),
            'opened_at' => now()->subHours(2),
            'closed_at' => null,
            'opening_cash' => 100000,
            'closing_cash' => null,
            'expected_cash' => null,
            'difference' => null,
            'status' => Shift::STATUS_OPEN,
            'notes' => null,
        ];
    }
}
