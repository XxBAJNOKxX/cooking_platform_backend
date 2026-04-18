<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Recipe;
use App\Models\Category;
use App\Models\Ingredient;
use App\Models\KitchenTool;
use App\Models\MealPlan;
use App\Models\Review;
use App\Models\Message;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        DB::transaction(function () {
            $testUser = User::factory()->create([
                'username' => 'TesztElek',
                'email' => 'test@test.com',
                'password' => bcrypt('password'),
            ]);

            $randomUsers = User::factory(16)->create();
            $allUsers = $randomUsers->push($testUser);

            $categories = collect([
                'Hó végi túlélő',
                '20 perces vacsora',
                'Vasárnapi klasszikus',
                'Egytepsis mentőötlet',
                'Reggeli',
                'Desszert',
                'Vegán',
                'Gyors vacsora',
                'Gluténmentes',
                'Főétel',
            ])->map(function ($name) {
                return Category::create(['name' => $name]);
            });

            $ingredients = collect(['liszt', 'tojás', 'tej', 'csirkemell', 'só', 'bors', 'cukor', 'olívaolaj', 'vaj', 'hagyma'])
                ->map(function ($name) {
                    return Ingredient::create(['name' => $name]);
                });

            foreach ($allUsers as $user) {
                $recipes = Recipe::factory(24)->create(['user_id' => $user->id]);

                foreach ($recipes as $recipe) {
                    $recipe->categories()->attach($categories->random(rand(1, 3))->pluck('id'));

                    $randomIngredients = $ingredients->random(rand(6, 10));
                    foreach ($randomIngredients as $ingredient) {
                        $recipe->ingredients()->attach($ingredient->id, [
                            'quantity' => rand(1, 500),
                            'unit' => fake()->randomElement(['g', 'ml', 'db', 'ek', 'kk'])
                        ]);
                    }
                }

                KitchenTool::factory(4)->create(['user_id' => $user->id]);
            }

            $allRecipes = Recipe::all();

            foreach ($allUsers as $user) {

                for ($i = 0; $i < rand(12, 20); $i++) {
                    MealPlan::factory()->create([
                        'user_id' => $user->id,
                        'recipe_id' => $allRecipes->random()->id,
                    ]);
                }

                $reviewedRecipeIds = collect();
                for ($i = 0; $i < rand(8, 16); $i++) {
                    $available = $allRecipes->whereNotIn('id', $reviewedRecipeIds->all());
                    if ($available->isEmpty()) break;
                    $recipe = $available->random();
                    $reviewedRecipeIds->push($recipe->id);
                    Review::factory()->create([
                        'user_id' => $user->id,
                        'recipe_id' => $recipe->id,
                    ]);
                }

                for ($i = 0; $i < rand(16, 24); $i++) {
                    $otherUser = $allUsers->where('id', '!=', $user->id)->random();
                    Message::factory()->create([
                        'sender_id' => $user->id,
                        'receiver_id' => $otherUser->id,
                    ]);
                }
            }
        });

        $this->call(JsonRecipeSeeder::class);
    }
}
