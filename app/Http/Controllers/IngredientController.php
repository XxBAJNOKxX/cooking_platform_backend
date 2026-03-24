<?php

namespace App\Http\Controllers;

use App\Models\Ingredient;
use Illuminate\Http\Request;

class IngredientController extends Controller
{
    public function index(Request $request)
    {
        $query = Ingredient::query();

        if ($request->has('search')) {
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

        $ingredient = Ingredient::firstOrCreate(['name' => $validated['name']]);

        return response()->json([
            'data' => $ingredient
        ], 201);
    }
}
