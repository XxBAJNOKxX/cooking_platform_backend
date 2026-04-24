<?php

namespace App\Http\Controllers;

use App\Models\MealPlan;
use Illuminate\Http\Request;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use App\Http\Resources\MealPlanResource;

/**
 * Heti étkezési terv (naptár) CRUD.
 */
class MealPlanController extends Controller
{
    use AuthorizesRequests;

    public function index(Request $request)
    {
        $perPage = min($request->integer('per_page', 15), 100);

        $query = $request->user()->mealPlans()->with('recipe')->orderBy('planned_date');

        if ($request->filled('start_date')) {
            $query->where('planned_date', '>=', $request->input('start_date'));
        }
        if ($request->filled('end_date')) {
            $query->where('planned_date', '<=', $request->input('end_date'));
        }

        return MealPlanResource::collection($query->paginate($perPage));
    }

    public function store(Request $request)
    {
        $this->authorize('create', MealPlan::class);

        $validated = $request->validate([
            'recipe_id' => ['required', 'exists:recipes,id'],
            'planned_date' => ['required', 'date'],
            'meal_type' => ['required', 'string', 'in:Reggeli,Tízórai,Ebéd,Uzsonna,Vacsora'],
            'servings' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        // $exists = $request->user()->mealPlans()
        //     ->where('planned_date', $validated['planned_date'])
        //     ->where('meal_type', $validated['meal_type'])
        //     ->exists();

        // if ($exists) {
        //     return response()->json([
        //         'message' => 'Ezen a napon ehhez az étkezéshez már van tervezett recept.',
        //         'errors' => ['meal_type' => ['Ezen a napon ehhez az étkezéshez már van tervezett recept.']],
        //     ], 422);
        // }

        $mealPlan = $request->user()->mealPlans()->create($validated);

        return new MealPlanResource($mealPlan->load('recipe'));
    }

    public function show(MealPlan $mealPlan)
    {
        $this->authorize('view', $mealPlan);

        $mealPlan->load('recipe');
        return new MealPlanResource($mealPlan);
    }

    public function update(Request $request, MealPlan $mealPlan)
    {
        $this->authorize('update', $mealPlan);

        $validated = $request->validate([
            'recipe_id' => ['sometimes', 'required', 'exists:recipes,id'],
            'planned_date' => ['sometimes', 'required', 'date'],
            'meal_type' => ['sometimes', 'required', 'string', 'in:Reggeli,Tízórai,Ebéd,Uzsonna,Vacsora'],
            'servings' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $mealPlan->update($validated);

        return new MealPlanResource($mealPlan->load('recipe'));
    }

    public function destroy(MealPlan $mealPlan)
    {
        $this->authorize('delete', $mealPlan);

        $mealPlan->delete();

        return response()->json(['message' => 'Meal plan deleted successfully.']);
    }
}
