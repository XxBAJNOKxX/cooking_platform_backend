<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\EscapesLikeSearch;
use App\Models\Unit;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\Request;

/**
 * Mértékegységek katalógusa (ek, tk, g, stb.) — publikus lista + admin CRUD.
 */
class UnitController extends Controller
{
    use AuthorizesRequests;
    use EscapesLikeSearch;

    public function index(Request $request)
    {
        // Admin felületnek lapozott + kereshető lista, teljes sorokkal és ID-kkel
        if ($request->boolean('paginate') || $request->filled('search')) {
            $q = Unit::query();
            if ($request->filled('search')) {
                $q->where('name', 'like', '%' . $this->escapeLike($request->input('search')) . '%');
            }
            $perPage = min($request->integer('per_page', 20), 100);
            return response()->json($q->orderBy('name')->paginate($perPage));
        }

        // Admin teljes lista lekérés — minden egység ID-vel egy kérésben
        if ($request->boolean('full')) {
            return response()->json([
                'data' => Unit::orderBy('name')->get(['id', 'name']),
            ]);
        }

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

    public function update(Request $request, Unit $unit)
    {
        $this->authorize('update', $unit);

        $validated = $request->validate([
            'name' => ['required', 'string', 'min:1', 'max:50'],
        ]);

        $unit->update(['name' => mb_strtolower(trim($validated['name']))]);

        return response()->json(['data' => $unit]);
    }

    public function destroy(Unit $unit)
    {
        $this->authorize('delete', $unit);

        $unit->delete();

        return response()->json(['message' => 'Egység törölve.']);
    }
}
