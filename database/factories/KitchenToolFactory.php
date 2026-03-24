<?php

namespace Database\Factories;

use App\Models\KitchenTool;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<KitchenTool>
 */
class KitchenToolFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'name' => fake()->word() . ' gép',
            'description' => fake()->sentence(),
            'price_per_day' => fake()->randomFloat(2, 500, 5000),
            'address' => fake()->city() . ', ' . fake()->streetAddress(),
            'latitude' => fake()->latitude(46.0, 48.0),
            'longitude' => fake()->longitude(16.0, 22.0),
            'is_available' => fake()->boolean(80),
        ];
    }
}
