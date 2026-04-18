<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class ShoppingListController extends Controller
{
    public function generateShoppingList(Request $request)
    {
        $validated = $request->validate([
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date', 'before_or_equal:' . date('Y-m-d', strtotime($request->input('start_date', 'today') . ' +90 days'))],
        ], [
            'end_date.before_or_equal' => 'A bevásárlólista maximum 90 napos időszakot ölelhet át.',
        ]);

        $mealPlans = $request->user()->mealPlans()
            ->with(['recipe.ingredients'])
            ->whereBetween('planned_date', [$validated['start_date'], $validated['end_date']])
            ->get();

        $shoppingList = [];

        foreach ($mealPlans as $mealPlan) {
            if (!$mealPlan->recipe) {
                continue;
            }

            foreach ($mealPlan->recipe->ingredients as $ingredient) {
                $unit = (string) $ingredient->pivot->unit;
                $key = $ingredient->id . '|' . $unit;

                if (!isset($shoppingList[$key])) {
                    $shoppingList[$key] = [
                        'id' => $ingredient->id,
                        'name' => $ingredient->name,
                        'quantity' => 0,
                        'unit' => $unit,
                    ];
                }

                $shoppingList[$key]['quantity'] += (float) $ingredient->pivot->quantity;
            }
        }

        return response()->json(array_values($shoppingList));
    }
}
