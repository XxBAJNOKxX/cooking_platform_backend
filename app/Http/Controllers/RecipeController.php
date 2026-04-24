<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\EscapesLikeSearch;
use App\Models\Recipe;
use Illuminate\Http\Request;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use App\Http\Resources\RecipeResource;

/**
 * Receptek CRUD, listázás keresés/szűrés/rendezés támogatással.
 */
class RecipeController extends Controller
{
    use AuthorizesRequests;
    use EscapesLikeSearch;

    public function index(Request $request)
    {
        $query = Recipe::with(['user', 'categories']);

        $viewer = auth('sanctum')->user();

        if ($viewer) {
            $query->withExists(['favoritedBy as is_favorited' => fn ($q) => $q->where('user_id', $viewer->id)]);
        }

        if ($request->boolean('favorites_only') && $viewer) {
            $query->whereHas('favoritedBy', fn ($q) => $q->where('user_id', $viewer->id));
        }

        if ($request->filled('search')) {
            $search = $this->escapeLike($request->input('search'));
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            });
        }

        if ($request->filled('category')) {
            $raw = $request->input('category');
            $names = is_array($raw) ? $raw : explode(',', (string) $raw);
            $names = array_values(array_filter(array_map('trim', $names), fn ($n) => $n !== ''));

            foreach ($names as $name) {
                $query->whereHas('categories', function ($q) use ($name) {
                    $q->where('name', $name);
                });
            }
        }

        if ($request->filled('max_time')) {
            $maxTime = $request->input('max_time');
            $query->where('prep_time', '<=', $maxTime);
        }

        if ($request->filled('difficulty')) {
            $difficulty = $request->input('difficulty');
            if (\in_array($difficulty, ['Könnyű', 'Közepes', 'Nehéz'], true)) {
                $query->where('difficulty', $difficulty);
            }
        }

        if ($request->filled('user_id')) {
            $query->where('user_id', $request->input('user_id'));
        }

        $perPage = min($request->integer('per_page', 15), 100);
        $recipes = $query->orderByDesc('created_at')->paginate($perPage);

        $recipes->appends($request->query());

        return RecipeResource::collection($recipes);
    }

    public function daily()
    {
        $today = now()->startOfDay();
        $query = Recipe::with(['user', 'categories'])->where('created_at', '<', $today);
        $count = $query->count();
        if ($count === 0) {
            return response()->json(['data' => null]);
        }

        $seed = (int) hexdec(substr(md5($today->toDateString()), 0, 8));
        $offset = $seed % $count;
        $recipe = $query->orderBy('id')->skip($offset)->take(1)->first();

        return new RecipeResource($recipe);
    }

    public function store(Request $request)
    {
        $this->authorize('create', Recipe::class);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string', 'max:5000'],
            'steps' => ['required', 'string', 'max:20000'],
            'prep_time' => ['required', 'integer', 'min:1', 'max:100000'],
            'servings'  => ['nullable', 'integer', 'min:1', 'max:100'],
            'difficulty' => ['required', 'string', 'in:Könnyű,Közepes,Nehéz'],
            'image_url' => ['nullable', 'url', 'max:1024'],
            'category_ids' => ['nullable', 'array', 'max:20'],
            'category_ids.*' => 'exists:categories,id',
            'ingredients' => ['nullable', 'array', 'max:50'],
            'ingredients.*.id' => ['required_with:ingredients', 'exists:ingredients,id'],
            'ingredients.*.quantity' => ['nullable', 'numeric', 'min:0'],
            'ingredients.*.unit' => ['nullable', 'string', 'max:50'],
            'ingredients.*.group' => ['nullable', 'string', 'max:80'],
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
            $recipe->ingredients()->attach($this->pivotDataFromIngredients($validated['ingredients']));
        }

        return RecipeResource::detailed($recipe->load(['user', 'categories', 'ingredients']));
    }

    public function show(Request $request, Recipe $recipe)
    {
        $recipe->load(['user', 'categories', 'ingredients', 'reviews.user']);

        if ($viewer = $request->user()) {
            $recipe->loadExists(['favoritedBy as is_favorited' => fn ($q) => $q->where('user_id', $viewer->id)]);
        }

        return RecipeResource::detailed($recipe);
    }

    public function update(Request $request, Recipe $recipe)
    {
        $this->authorize('update', $recipe);

        $validated = $request->validate([
            'title' => ['sometimes', 'required', 'string', 'max:255'],
            'description' => ['sometimes', 'required', 'string', 'max:5000'],
            'steps' => ['sometimes', 'required', 'string', 'max:20000'],
            'prep_time' => ['sometimes', 'required', 'integer', 'min:1', 'max:100000'],
            'servings'  => ['nullable', 'integer', 'min:1', 'max:100'],
            'difficulty' => ['sometimes', 'required', 'string', 'in:Könnyű,Közepes,Nehéz'],
            'image_url' => ['nullable', 'url', 'max:1024'],
            'category_ids' => ['nullable', 'array', 'max:20'],
            'category_ids.*' => 'exists:categories,id',
            'ingredients' => ['nullable', 'array', 'max:50'],
            'ingredients.*.id' => ['required_with:ingredients', 'exists:ingredients,id'],
            'ingredients.*.quantity' => ['nullable', 'numeric', 'min:0'],
            'ingredients.*.unit' => ['nullable', 'string', 'max:50'],
            'ingredients.*.group' => ['nullable', 'string', 'max:80'],
        ]);

        $recipe->update(collect($validated)->except(['category_ids', 'ingredients'])->toArray());

        if (isset($validated['category_ids'])) {
            $recipe->categories()->sync($validated['category_ids']);
        }

        if (isset($validated['ingredients'])) {
            $recipe->ingredients()->sync($this->pivotDataFromIngredients($validated['ingredients']));
        }

        return RecipeResource::detailed($recipe->load(['user', 'categories', 'ingredients']));
    }

    /**
     * Build the pivot payload keyed by ingredient id. Preserves client-provided
     * order via `position`, and normalizes empty group strings to NULL so the
     * default (ungrouped) bucket stays consistent.
     *
     * @param  array<int, array{id:int,quantity:float|int|string,unit:string,group?:?string}> $items
     * @return array<int, array{quantity:mixed,unit:string,group_name:?string,position:int}>
     */
    private function pivotDataFromIngredients(array $items): array
    {
        $data = [];
        foreach ($items as $position => $ingredient) {
            $group = isset($ingredient['group']) ? trim((string) $ingredient['group']) : '';
            $unit = isset($ingredient['unit']) ? trim((string) $ingredient['unit']) : '';
            $data[$ingredient['id']] = [
                'quantity'   => isset($ingredient['quantity']) && $ingredient['quantity'] !== '' ? $ingredient['quantity'] : null,
                'unit'       => $unit !== '' ? $unit : null,
                'group_name' => $group !== '' ? $group : null,
                'position'   => $position,
            ];
        }
        return $data;
    }

    public function destroy(Recipe $recipe)
    {
        $this->authorize('delete', $recipe);

        $recipe->delete();

        return response()->json(['message' => 'A recept sikeresen törölve lett.']);
    }
}
