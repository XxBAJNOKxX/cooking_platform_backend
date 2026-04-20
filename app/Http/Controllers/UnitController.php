<?php

namespace App\Http\Controllers;

use App\Models\Unit;

class UnitController extends Controller
{
    public function index()
    {
        return response()->json([
            'data' => Unit::orderBy('name')->pluck('name'),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'min:1', 'max:50'],
        ]);

        $name = mb_strtolower(trim($validated['name']));

        $unit = Unit::firstOrCreate(['name' => $name]);

        return response()->json(['data' => $unit->name], 201);
    }
}
