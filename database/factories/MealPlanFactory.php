<?php

namespace Database\Factories;

use App\Models\MealPlan;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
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
            'planned_date' => fake()->dateTimeBetween('-1 week', '+2 weeks')->format('Y-m-d'),
            'meal_type' => fake()->randomElement(['reggeli', 'ebéd', 'vacsora', 'nasi']),
        ];
    }
}
