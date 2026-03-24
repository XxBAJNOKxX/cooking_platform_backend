<?php

namespace App\Http\Controllers;

use App\Models\MealPlan;
use Illuminate\Http\Request;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use App\Http\Resources\MealPlanResource;

class MealPlanController extends Controller
{
    use AuthorizesRequests;

    public function index(Request $request)
    {
        $mealPlans = $request->user()->mealPlans()->with('recipe')->paginate(15);
        return MealPlanResource::collection($mealPlans);
    }

    public function store(Request $request)
    {
        $this->authorize('create', MealPlan::class);

        $validated = $request->validate([
            'recipe_id' => ['required', 'exists:recipes,id'],
            'planned_date' => ['required', 'date'],
            'meal_type' => ['required', 'string', 'max:255'],
        ]);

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
            'meal_type' => ['sometimes', 'required', 'string', 'max:255'],
        ]);

        $mealPlan->update($validated);

        return new MealPlanResource($mealPlan->fresh()->load('recipe'));
    }

    public function destroy(MealPlan $mealPlan)
    {
        $this->authorize('delete', $mealPlan);

        $mealPlan->delete();

        return response()->json(['message' => 'Meal plan deleted successfully.']);
    }
}
