<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

/**
 * Bevásárlólista-generálás a tervezett étkezésekből (aggregált + receptenként).
 */
class ShoppingListController extends Controller
{
    private const MASS_UNITS = ['g' => 1.0, 'dkg' => 10.0, 'kg' => 1000.0];
    private const VOLUME_UNITS = ['ml' => 1.0, 'dl' => 100.0, 'l' => 1000.0];

    // Bevásárlólista összeállítása dátumtartományból: aggregált összegek + receptenkénti bontás
    public function generateShoppingList(Request $request)
    {
        $validated = $request->validate([
            'start_date' => ['required', 'date'],
            'end_date'   => ['required', 'date', 'after_or_equal:start_date', 'before_or_equal:' . date('Y-m-d', strtotime($request->input('start_date', 'today') . ' +90 days'))],
        ], [
            'end_date.before_or_equal' => 'A bevásárlólista maximum 90 napos időszakot ölelhet át.',
        ]);

        $mealPlans = $request->user()->mealPlans()
            ->with(['recipe.ingredients'])
            ->whereDate('planned_date', '>=', $validated['start_date'])
            ->whereDate('planned_date', '<=', $validated['end_date'])
            ->orderBy('planned_date')
            ->get();

        $aggregated = [];
        $byRecipe = [];

        foreach ($mealPlans as $plan) {
            if (!$plan->recipe) {
                continue;
            }

            $recipe   = $plan->recipe;
            $baseServ = $recipe->servings;
            $planServ = $plan->servings;
            $scale    = ($baseServ && $planServ) ? ($planServ / $baseServ) : 1.0;

            if (!isset($byRecipe[$recipe->id])) {
                $byRecipe[$recipe->id] = [
                    'recipe' => [
                        'id'        => $recipe->id,
                        'title'     => $recipe->title,
                        'image_url' => $recipe->image_url,
                    ],
                    'plans'       => [],
                    '_ingredients' => [],
                ];
            }

            $byRecipe[$recipe->id]['plans'][] = [
                'id'           => $plan->id,
                'planned_date' => $plan->planned_date?->format('Y-m-d'),
                'meal_type'    => $plan->meal_type,
                'servings'     => $planServ,
            ];

            foreach ($recipe->ingredients as $ingredient) {
                $rawUnit = (string) ($ingredient->pivot->unit ?? '');
                $qty = ((float) $ingredient->pivot->quantity) * $scale;

                if ($qty <= 0) {
                    continue;
                }

                [$category, $baseUnit, $factor] = $this->categoryFor($rawUnit);
                $baseQty = $qty * $factor;
                $key = $ingredient->id . '|' . ($category === 'other' ? 'other:' . $baseUnit : $category);

                if (!isset($aggregated[$key])) {
                    $aggregated[$key] = [
                        'id'        => $ingredient->id,
                        'name'      => $ingredient->name,
                        '_category' => $category,
                        '_baseUnit' => $baseUnit,
                        '_baseQty'  => 0.0,
                    ];
                }
                $aggregated[$key]['_baseQty'] += $baseQty;

                if (!isset($byRecipe[$recipe->id]['_ingredients'][$key])) {
                    $byRecipe[$recipe->id]['_ingredients'][$key] = [
                        'id'        => $ingredient->id,
                        'name'      => $ingredient->name,
                        '_category' => $category,
                        '_baseUnit' => $baseUnit,
                        '_baseQty'  => 0.0,
                    ];
                }
                $byRecipe[$recipe->id]['_ingredients'][$key]['_baseQty'] += $baseQty;
            }
        }

        $aggregatedOut = [];
        foreach ($aggregated as $row) {
            $out = $this->finalizeRow($row);
            if ($out !== null) {
                $aggregatedOut[] = $out;
            }
        }
        usort($aggregatedOut, fn($a, $b) => strcmp($a['name'], $b['name']));

        $byRecipeOut = [];
        foreach ($byRecipe as $entry) {
            $ings = [];
            foreach ($entry['_ingredients'] as $row) {
                $out = $this->finalizeRow($row);
                if ($out !== null) {
                    $ings[] = $out;
                }
            }
            usort($ings, fn($a, $b) => strcmp($a['name'], $b['name']));

            $byRecipeOut[] = [
                'recipe'      => $entry['recipe'],
                'plans'       => $entry['plans'],
                'ingredients' => $ings,
            ];
        }
        usort($byRecipeOut, fn($a, $b) => strcmp($a['recipe']['title'], $b['recipe']['title']));

        return response()->json([
            'aggregated' => $aggregatedOut,
            'by_recipe'  => $byRecipeOut,
        ]);
    }

    // Mértékegység kategorizálása (tömeg/térfogat/egyéb) és átváltási alapegységre konvertálás
    private function categoryFor(string $unit): array
    {
        $u = mb_strtolower(trim($unit));
        if (isset(self::MASS_UNITS[$u])) {
            return ['mass', 'g', self::MASS_UNITS[$u]];
        }
        if (isset(self::VOLUME_UNITS[$u])) {
            return ['volume', 'ml', self::VOLUME_UNITS[$u]];
        }
        return ['other', $u, 1.0];
    }

    private function finalizeRow(array $row): ?array
    {
        if ($row['_baseQty'] <= 0) {
            return null;
        }

        [$displayUnit, $displayQty] = $this->pickDisplayUnit($row['_category'], $row['_baseUnit'], $row['_baseQty']);
        $rounded = round($displayQty, 2);

        if ($rounded <= 0) {
            return null;
        }

        return [
            'id'       => $row['id'],
            'name'     => $row['name'],
            'quantity' => $rounded,
            'unit'     => $displayUnit,
        ];
    }

    // A megjelenítendő egység választása (1000g felett kg, 1000ml felett l)
    private function pickDisplayUnit(string $category, string $baseUnit, float $baseQty): array
    {
        if ($category === 'mass') {
            return $baseQty >= 1000 ? ['kg', $baseQty / 1000] : ['g', $baseQty];
        }
        if ($category === 'volume') {
            return $baseQty >= 1000 ? ['l', $baseQty / 1000] : ['ml', $baseQty];
        }
        return [$baseUnit, $baseQty];
    }
}
