<?php

namespace App\Http\Controllers;

use App\Http\Resources\RecipeResource;
use App\Models\Recipe;
use Illuminate\Http\Request;

/**
 * Kedvenc receptek listázása és toggle művelet.
 */
class FavoriteController extends Controller
{
    public function index(Request $request)
    {
        $perPage = min($request->integer('per_page', 15), 100);

        $user = $request->user();

        $recipes = $user
            ->favoriteRecipes()
            ->with(['user', 'categories'])
            ->withExists(['favoritedBy as is_favorited' => fn ($q) => $q->where('user_id', $user->id)])
            ->paginate($perPage)
            ->appends($request->query());

        return RecipeResource::collection($recipes);
    }

    public function toggle(Request $request, Recipe $recipe)
    {
        $user = $request->user();

        $existing = $user->favorites()->where('recipe_id', $recipe->id)->first();

        if ($existing) {
            $existing->delete();
            return response()->json([
                'favorited' => false,
                'message'   => 'Kedvencekből eltávolítva.',
            ]);
        }

        $user->favorites()->create(['recipe_id' => $recipe->id]);

        return response()->json([
            'favorited' => true,
            'message'   => 'Kedvencekhez adva.',
        ]);
    }
}
