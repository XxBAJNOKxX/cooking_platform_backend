<?php

namespace App\Http\Controllers;

use App\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class CategoryController extends Controller
{
    public function index()
    {
        $data = Cache::remember('categories.index', 600, function () {
            return Category::orderBy('name')->get(['id', 'name'])
                ->map(fn($c) => ['id' => $c->id, 'name' => $c->name])
                ->all();
        });

        return response()->json(['data' => $data]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:80'],
        ]);

        $name = trim($validated['name']);

        $category = Category::firstOrCreate(['name' => $name]);

        Cache::forget('categories.index');

        return response()->json(['data' => ['id' => $category->id, 'name' => $category->name]], 201);
    }
}
