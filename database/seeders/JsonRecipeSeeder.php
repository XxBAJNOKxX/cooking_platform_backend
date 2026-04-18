<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Ingredient;
use App\Models\Recipe;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

class JsonRecipeSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $filePath = 'scraped_recipes.json';

        if (!Storage::disk('local')->exists($filePath)) {
            $this->command->error("The file {$filePath} does not exist. Run 'php artisan scrape:sk {url}' first.");
            return;
        }

        $json = Storage::disk('local')->get($filePath);
        $recipes = json_decode($json, true);

        if (empty($recipes)) {
            $this->command->warn("No recipes found in {$filePath}.");
            return;
        }

        // Get or create a default user
        $user = User::first() ?? User::factory()->create([
            'username' => 'RecipeScraper',
            'email' => 'scraper@example.com',
            'password' => bcrypt('password'),
        ]);

        foreach ($recipes as $data) {
            $this->command->info("Seeding recipe: {$data['title']}");

            // Create or update the recipe
            $recipe = Recipe::updateOrCreate(
                ['title' => $data['title']],
                [
                    'user_id'     => $user->id,
                    'description' => $data['description'] ?? '',
                    'steps'       => $data['steps'] ?? '',
                    'prep_time'   => $data['prep_time'] ?? 0,
                    'servings'    => $data['servings'] ?? 1,
                    'difficulty'  => $data['difficulty'] ?? 'közepes',
                    'image_url'   => $data['image_url'] ?? null,
                ]
            );

            // Handle Categories
            if (!empty($data['categories'])) {
                $categoryIds = [];
                foreach ($data['categories'] as $catName) {
                    $category = Category::firstOrCreate(['name' => trim($catName)]);
                    $categoryIds[] = $category->id;
                }
                $recipe->categories()->sync($categoryIds);
            }

            // Handle Ingredients
            if (!empty($data['ingredients'])) {
                $syncData = [];
                foreach ($data['ingredients'] as $ing) {
                    if (empty(trim($ing['name']))) continue;

                    $ingredient = Ingredient::firstOrCreate(['name' => mb_strtolower(trim($ing['name']), 'UTF-8')]);
                    
                    // Street Kitchen sometimes has quantity like "0.5" or "1/2"
                    // Our database expects decimal:2 for quantity. 
                    // I'll try to convert common fractions or just keep the number.
                    $quantity = $this->normalizeQuantity($ing['quantity']);

                    $syncData[$ingredient->id] = [
                        'quantity' => $quantity,
                        'unit'     => $ing['unit'] ?? '',
                    ];
                }
                $recipe->ingredients()->sync($syncData);
            }
        }

        $this->command->info("Seeding completed successfully!");
    }

    private function normalizeQuantity($qty)
    {
        if (empty($qty)) return 0;
        
        $qty = str_replace(',', '.', $qty);
        
        // Handle fractions like 1/2
        if (str_contains($qty, '/')) {
            $parts = explode('/', $qty);
            if (count($parts) === 2 && is_numeric($parts[0]) && is_numeric($parts[1]) && $parts[1] > 0) {
                return round($parts[0] / $parts[1], 2);
            }
        }

        // Handle text with numbers
        if (preg_match('/([\d\.]+)/', $qty, $matches)) {
            return (float) $matches[1];
        }

        return 0;
    }
}
