<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\EscapesLikeSearch;
use App\Models\Ingredient;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\Request;

/**
 * Hozzávalók katalógusa (autocomplete + admin CRUD).
 */
class IngredientController extends Controller
{
    use AuthorizesRequests;
    use EscapesLikeSearch;

    public function index(Request $request)
    {
        $query = Ingredient::query();

        if ($request->filled('search')) {
            $query->where('name', 'like', '%' . $this->escapeLike($request->input('search')) . '%');
        }

        $perPage = (int) $request->input('per_page', 0);
        if ($perPage > 0) {
            return response()->json(
                $query->orderBy('name')->paginate(min($perPage, 100))
            );
        }

        return response()->json([
            'data' => $query->orderBy('name')->take(50)->get(['id', 'name'])
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:60', 'regex:/^[\p{L}\p{N}\s\-\'\(\)\.\,\/]+$/u'],
        ], [
            'name.regex' => 'A hozzávaló neve csak betűket, számokat és alapvető írásjeleket tartalmazhat.',
        ]);

        $normalizedName = mb_strtolower(preg_replace('/\s+/u', ' ', trim($validated['name'])), 'UTF-8');
        $ingredient = Ingredient::firstOrCreate(['name' => $normalizedName]);

        return response()->json([
            'data' => $ingredient
        ], 201);
    }

    public function update(Request $request, Ingredient $ingredient)
    {
        $this->authorize('update', $ingredient);

        $validated = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:60'],
        ]);

        $ingredient->update([
            'name' => mb_strtolower(trim($validated['name']), 'UTF-8'),
        ]);

        return response()->json(['data' => $ingredient]);
    }

    public function destroy(Ingredient $ingredient)
    {
        $this->authorize('delete', $ingredient);

        $ingredient->delete();

        return response()->json(['message' => 'Hozzávaló törölve.']);
    }
}
