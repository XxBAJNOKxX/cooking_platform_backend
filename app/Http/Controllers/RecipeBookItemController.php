<?php

namespace App\Http\Controllers;

use App\Http\Resources\RecipeBookItemResource;
use App\Http\Resources\RecipeBookResource;
use App\Models\RecipeBook;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Receptkönyv tételeinek kezelése — recept hozzáadás, eltávolítás, sorrendezés.
 */
class RecipeBookItemController extends Controller
{
    use AuthorizesRequests;

    public function store(Request $request, $bookId)
    {
        $book = RecipeBook::forUser($request->user())->findOrFail($bookId);
        $this->authorize('manageItems', $book);

        $validated = $request->validate([
            'recipe_id' => ['required', 'exists:recipes,id'],
            'note'      => ['nullable', 'string', 'max:500'],
        ]);

        if ($book->items()->where('recipe_id', $validated['recipe_id'])->exists()) {
            throw ValidationException::withMessages([
                'recipe_id' => ['Ez a recept már szerepel a könyvben.'],
            ]);
        }

        $maxPosition = (int) $book->items()->max('position');

        $item = $book->items()->create([
            'recipe_id' => $validated['recipe_id'],
            'note'      => $validated['note'] ?? null,
            'position'  => $maxPosition + 1,
        ]);

        $book->touch();

        return new RecipeBookItemResource($item->load('recipe.user'));
    }

    public function destroy(Request $request, $bookId, $itemId)
    {
        $book = RecipeBook::forUser($request->user())->findOrFail($bookId);
        $this->authorize('manageItems', $book);

        $item = $book->items()->where('id', $itemId)->firstOrFail();
        $item->delete();

        $book->touch();

        return response()->json(['message' => 'Recept eltávolítva a könyvből.']);
    }

    public function reorder(Request $request, $bookId)
    {
        $book = RecipeBook::forUser($request->user())->findOrFail($bookId);
        $this->authorize('manageItems', $book);

        $validated = $request->validate([
            'positions'              => ['required', 'array', 'min:1'],
            'positions.*.id'         => ['required', 'integer'],
            'positions.*.position'   => ['required', 'integer', 'min:0'],
        ]);

        $itemIds = $book->items()->pluck('id')->all();

        DB::transaction(function () use ($validated, $itemIds, $book) {
            foreach ($validated['positions'] as $entry) {
                if (! in_array($entry['id'], $itemIds, true)) {
                    continue;
                }
                $book->items()->where('id', $entry['id'])
                    ->update(['position' => $entry['position']]);
            }
        });

        $book->touch();
        $book->load('items.recipe.user');

        return RecipeBookItemResource::collection($book->items);
    }
}
