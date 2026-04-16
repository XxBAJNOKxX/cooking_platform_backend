<?php

namespace App\Http\Controllers;

use App\Models\Recipe;
use Illuminate\Http\Request;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use App\Http\Resources\RecipeResource;
use App\Services\DietaryTaggerService;

class RecipeController extends Controller
{
    use AuthorizesRequests;

    public function index(Request $request)
    {
        $query = Recipe::with(['user', 'categories', 'ingredients']);

        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            });
        }

        if ($request->filled('category')) {
            $category = $request->input('category');
            $query->whereHas('categories', function ($q) use ($category) {
                $q->where('name', $category);
            });
        }

        if ($request->filled('max_time')) {
            $maxTime = $request->input('max_time');
            $query->where('prep_time', '<=', $maxTime);
        }

        if ($request->filled('difficulty')) {
            $difficulty = $request->input('difficulty');
            $query->where('difficulty', $difficulty);
        }

        if ($request->filled('user_id')) {
            $query->where('user_id', $request->input('user_id'));
        }

        $recipes = $query->paginate(15);

        $recipes->appends($request->query());

        return RecipeResource::collection($recipes);
    }

    public function store(Request $request)
    {
        $this->authorize('create', Recipe::class);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string'],
            'steps' => ['required', 'string'],
            'prep_time' => ['required', 'integer', 'min:1'],
            'servings'  => ['nullable', 'integer', 'min:1', 'max:100'],
            'difficulty' => ['required', 'string', 'in:Könnyű,Közepes,Nehéz'],
            'image_url' => ['nullable', 'url', 'max:1024'],
            'category_ids' => ['nullable', 'array'],
            'category_ids.*' => 'exists:categories,id',
            'ingredients' => ['nullable', 'array'],
            'ingredients.*.id' => ['required_with:ingredients', 'exists:ingredients,id'],
            'ingredients.*.quantity' => ['required_with:ingredients', 'numeric', 'min:0.1'],
            'ingredients.*.unit' => ['required_with:ingredients', 'string', 'max:50'],
        ]);

        $recipe = $request->user()->recipes()->create([
            'title'       => $validated['title'],
            'description' => $validated['description'],
            'steps'       => $validated['steps'],
            'prep_time'   => $validated['prep_time'],
            'servings'    => $validated['servings'] ?? null,
            'difficulty'  => $validated['difficulty'],
            'image_url'   => $validated['image_url'] ?? null,
        ]);

        if (!empty($validated['category_ids'])) {
            $recipe->categories()->attach($validated['category_ids']);
        }

        if (!empty($validated['ingredients'])) {
            $ingredientData = [];
            foreach ($validated['ingredients'] as $ingredient) {
                $ingredientData[$ingredient['id']] = [
                    'quantity' => $ingredient['quantity'],
                    'unit' => $ingredient['unit'],
                ];
            }
            $recipe->ingredients()->attach($ingredientData);
        }

        $tagger = app(DietaryTaggerService::class);
        $dietaryIds = $tagger->analyzeAndTag($recipe);

        $managedIds = \App\Models\Category::whereIn('name', $tagger->getManagedCategoryNames())->pluck('id')->toArray();
        $recipe->categories()->detach($managedIds);

        if (!empty($dietaryIds)) {
            $recipe->categories()->syncWithoutDetaching($dietaryIds);
        }

        return new RecipeResource($recipe->load(['categories', 'ingredients']));
    }

    public function show(Recipe $recipe)
    {
        $recipe->load(['user', 'categories', 'ingredients', 'reviews.user']);
        return new RecipeResource($recipe);
    }

    public function update(Request $request, Recipe $recipe)
    {
        $this->authorize('update', $recipe);

        $validated = $request->validate([
            'title' => ['sometimes', 'required', 'string', 'max:255'],
            'description' => ['sometimes', 'required', 'string'],
            'steps' => ['sometimes', 'required', 'string'],
            'prep_time' => ['sometimes', 'required', 'integer', 'min:1'],
            'servings'  => ['nullable', 'integer', 'min:1', 'max:100'],
            'difficulty' => ['sometimes', 'required', 'string', 'in:Könnyű,Közepes,Nehéz'],
            'image_url' => ['nullable', 'url', 'max:1024'],
            'category_ids' => ['nullable', 'array'],
            'category_ids.*' => 'exists:categories,id',
            'ingredients' => ['nullable', 'array'],
            'ingredients.*.id' => ['required_with:ingredients', 'exists:ingredients,id'],
            'ingredients.*.quantity' => ['required_with:ingredients', 'numeric', 'min:0.1'],
            'ingredients.*.unit' => ['required_with:ingredients', 'string', 'max:50'],
        ]);

        $recipe->update($validated);

        if (isset($validated['category_ids'])) {
            $recipe->categories()->sync($validated['category_ids']);
        }

        if (isset($validated['ingredients'])) {
            $ingredientData = [];
            foreach ($validated['ingredients'] as $ingredient) {
                $ingredientData[$ingredient['id']] = [
                    'quantity' => $ingredient['quantity'],
                    'unit' => $ingredient['unit'],
                ];
            }
            $recipe->ingredients()->sync($ingredientData);
        }

        $tagger = app(DietaryTaggerService::class);
        $dietaryIds = $tagger->analyzeAndTag($recipe);

        $managedIds = \App\Models\Category::whereIn('name', $tagger->getManagedCategoryNames())->pluck('id')->toArray();
        $recipe->categories()->detach($managedIds);

        if (!empty($dietaryIds)) {
            $recipe->categories()->syncWithoutDetaching($dietaryIds);
        }

        return new RecipeResource($recipe->load(['categories', 'ingredients']));
    }

    public function destroy(Recipe $recipe)
    {
        $this->authorize('delete', $recipe);

        $recipe->delete();

        return response()->json(['message' => 'Recipe deleted successfully.']);
    }
}
