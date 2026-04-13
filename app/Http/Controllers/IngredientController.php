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
            'name' => 'required|string|max:255',
        ]);

        $normalizedName = mb_strtolower(trim($validated['name']), 'UTF-8');
        $ingredient = Ingredient::firstOrCreate(['name' => $normalizedName]);

        return response()->json([
            'data' => $ingredient
        ], 201);
    }
}
