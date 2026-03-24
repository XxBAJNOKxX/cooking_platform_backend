<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class ShoppingListController extends Controller
{
    public function generateShoppingList(Request $request)
    {
        $validated = $request->validate([
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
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
                $key = $ingredient->id;

                if (!isset($shoppingList[$key])) {
                    $shoppingList[$key] = [
                        'id' => $ingredient->id,
                        'name' => $ingredient->name,
                        'quantity' => 0,
                        'unit' => $ingredient->pivot->unit,
                    ];
                }

                $shoppingList[$key]['quantity'] += (float) $ingredient->pivot->quantity;
            }
        }

        return response()->json(array_values($shoppingList));
    }
}
