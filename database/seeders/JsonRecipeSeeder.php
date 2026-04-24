<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Ingredient;
use App\Models\Recipe;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

/**
 * Scrape-elt JSON-ből tölti fel a recepteket (kategóriák + hozzávalók feloldásával).
 */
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
                    'difficulty'  => $data['difficulty'] ?? 'Közepes',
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

            // Handle Ingredients (with group support)
            if (!empty($data['ingredients'])) {
                $syncData = [];
                $position = 0;

                foreach ($data['ingredients'] as $group) {
                    // New format: each element has 'group' and 'items'
                    if (isset($group['items'])) {
                        $groupName = $group['group'] ?? null;

                        foreach ($group['items'] as $ing) {
                            $pivotData = $this->buildIngredientPivot($ing, $groupName, $position);
                            if ($pivotData) {
                                $syncData[] = $pivotData;
                                $position++;
                            }
                        }
                    } else {
                        // Legacy flat format (backwards compatibility)
                        $pivotData = $this->buildIngredientPivot($group, null, $position);
                        if ($pivotData) {
                            $syncData[] = $pivotData;
                            $position++;
                        }
                    }
                }

                // Build sync array: since same ingredient can appear in multiple groups,
                // we need to use attach/detach instead of sync
                $recipe->ingredients()->detach();
                foreach ($syncData as $entry) {
                    $recipe->ingredients()->attach($entry['ingredient_id'], $entry['pivot']);
                }
            }
        }

        $this->command->info("Seeding completed successfully!");
    }

    /**
     * Build pivot data for a single ingredient.
     */
    private function buildIngredientPivot(array $ing, ?string $groupName, int $position): ?array
    {
        $name = trim($ing['name'] ?? '');
        if (empty($name)) return null;

        $ingredient = Ingredient::firstOrCreate(['name' => mb_strtolower($name, 'UTF-8')]);

        $quantity = $this->normalizeQuantity($ing['quantity'] ?? '');
        $unit = trim($ing['unit'] ?? '');

        return [
            'ingredient_id' => $ingredient->id,
            'pivot' => [
                'quantity'   => $quantity,
                'unit'       => !empty($unit) ? $unit : null,
                'group_name' => $groupName,
                'position'   => $position,
            ],
        ];
    }

    /**
     * Normalize quantity: empty/zero → null, fractions → decimal.
     */
    private function normalizeQuantity($qty): ?float
    {
        if ($qty === '' || $qty === null) return null;

        $qty = str_replace(',', '.', (string) $qty);

        // Handle fractions like 1/2
        if (str_contains($qty, '/')) {
            $parts = explode('/', $qty);
            if (count($parts) === 2 && is_numeric($parts[0]) && is_numeric($parts[1]) && $parts[1] > 0) {
                $result = round($parts[0] / $parts[1], 2);
                return $result == 0 ? null : $result;
            }
        }

        // Handle text with numbers
        if (preg_match('/([\d\.]+)/', $qty, $matches)) {
            $result = (float) $matches[1];
            return $result == 0 ? null : $result;
        }

        return null;
    }
}
