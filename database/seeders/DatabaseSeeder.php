<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Recipe;
use App\Models\Category;
use App\Models\Ingredient;
use App\Models\KitchenTool;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $testUser = User::factory()->create([
            'username' => 'TesztElek',
            'email' => 'test@test.com',
            'password' => bcrypt('password'),
        ]);

        $randomUsers = User::factory(4)->create();
        $allUsers = $randomUsers->push($testUser);

        $categories = collect(['Vegán', 'Gyors vacsora', 'Gluténmentes', 'Reggeli', 'Desszert', 'Főétel'])
            ->map(function ($name) {
                return Category::create(['name' => $name]);
            });

        $ingredients = collect(['Liszt', 'Tojás', 'Tej', 'Csirkemell', 'Só', 'Bors', 'Cukor', 'Olívaolaj', 'Vaj', 'Hagyma'])
            ->map(function ($name) {
                return Ingredient::create(['name' => $name]);
            });

        foreach ($allUsers as $user) {
            $recipes = Recipe::factory(3)->create(['user_id' => $user->id]);

            foreach ($recipes as $recipe) {
                $recipe->categories()->attach($categories->random(rand(1, 3))->pluck('id'));

                $randomIngredients = $ingredients->random(rand(3, 6));
                foreach ($randomIngredients as $ingredient) {
                    $recipe->ingredients()->attach($ingredient->id, [
                        'quantity' => rand(1, 500),
                        'unit' => fake()->randomElement(['g', 'ml', 'db', 'ek', 'kk'])
                    ]);
                }
            }

            KitchenTool::factory(2)->create(['user_id' => $user->id]);
        }
    }
}
