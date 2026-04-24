<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\EscapesLikeSearch;
use App\Models\Category;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

/**
 * Recept-kategóriák listázása és admin kezelése.
 */
class CategoryController extends Controller
{
    use AuthorizesRequests;
    use EscapesLikeSearch;

    public function index(Request $request)
    {
        // Admin tab needs pagination + search; public callers keep the old
        // cached flat list used by filter sidebars and the recipe editor.
        if ($request->boolean('paginate') || $request->filled('search')) {
            $q = Category::query();
            if ($request->filled('search')) {
                $q->where('name', 'like', '%' . $this->escapeLike($request->input('search')) . '%');
            }
            $perPage = min($request->integer('per_page', 20), 100);
            return response()->json($q->orderBy('name')->paginate($perPage));
        }

        if ($request->boolean('popular')) {
            $limit = max(1, min($request->integer('limit', 4), 20));
            $top = Cache::remember('categories.popular', 600, function () {
                return Category::query()
                    ->withCount('recipes')
                    ->orderByDesc('recipes_count')
                    ->orderBy('name')
                    ->limit(20)
                    ->get(['id', 'name'])
                    ->map(fn($c) => [
                        'id' => $c->id,
                        'name' => $c->name,
                        'recipes_count' => $c->recipes_count,
                    ])
                    ->all();
            });
            return response()->json(['data' => array_slice($top, 0, $limit)]);
        }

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
        Cache::forget('categories.popular');

        return response()->json(['data' => ['id' => $category->id, 'name' => $category->name]], 201);
    }

    public function update(Request $request, Category $category)
    {
        $this->authorize('update', $category);

        $validated = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:80'],
        ]);

        $category->update(['name' => trim($validated['name'])]);
        Cache::forget('categories.index');
        Cache::forget('categories.popular');

        return response()->json(['data' => ['id' => $category->id, 'name' => $category->name]]);
    }

    public function destroy(Category $category)
    {
        $this->authorize('delete', $category);

        $category->delete();
        Cache::forget('categories.index');
        Cache::forget('categories.popular');

        return response()->json(['message' => 'Kategória törölve.']);
    }
}
