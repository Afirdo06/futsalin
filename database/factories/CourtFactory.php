<?php

namespace Database\Factories;

use App\Models\Court;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Court>
 */
class CourtFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => 'Lapangan '.fake()->unique()->bothify('?#'),
            'description' => fake()->sentence(),
            'price_per_hour' => 100000,
            'open_hour' => 8,
            'close_hour' => 22,
            'is_active' => true,
        ];
    }
}
