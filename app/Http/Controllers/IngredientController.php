<?php

namespace App\Http\Controllers;

use App\Models\Ingredient;
use Illuminate\Http\Request;

class IngredientController extends Controller
{
    public function index(Request $request)
    {
        $query = Ingredient::query();

        if ($request->filled('search')) {
            $query->where('name', 'like', '%' . $request->input('search') . '%');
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
}
