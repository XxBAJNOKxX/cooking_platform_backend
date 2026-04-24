<?php

namespace Database\Factories;

use App\Models\MealPlan;
use App\Models\User;
use App\Models\Recipe;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Seed factory étkezési tervekhez (random dátum + étkezés-típus).
 *
 * @extends Factory<MealPlan>
 */
class MealPlanFactory extends Factory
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
            'recipe_id' => Recipe::factory(),
            'planned_date' => fake()->dateTimeBetween('-1 week', '+2 weeks')->format('Y-m-d'),
            'meal_type' => fake()->randomElement(['Reggeli', 'Tízórai', 'Ebéd', 'Uzsonna', 'Vacsora']),
        ];
    }
}
