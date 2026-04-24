<?php

namespace Database\Factories;

use App\Models\Recipe;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Seed factory receptekhez (title/leírás/lépések/prep_time/difficulty).
 *
 * @extends Factory<Recipe>
 */
class RecipeFactory extends Factory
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
            'title' => fake()->sentence(3),
            'description' => fake()->paragraph(),
            'steps' => fake()->text(500),
            'prep_time' => fake()->numberBetween(15, 120),
            'difficulty' => fake()->randomElement(['Könnyű', 'Közepes', 'Nehéz']),
        ];
    }
}
