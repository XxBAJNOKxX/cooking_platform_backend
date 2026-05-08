<?php

namespace App\Http\Controllers;

use App\Http\Resources\RecipeBookResource;
use App\Models\RecipeBook;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\Request;

/**
 * Receptkönyv CRUD — minden végpont a saját könyvekre korlátozódik a Policy által.
 */
class RecipeBookController extends Controller
{
    use AuthorizesRequests;

    public function index(Request $request)
    {
        $perPage = min($request->integer('per_page', 20), 50);

        $books = $request->user()->recipeBooks()
            ->withCount('items')
            ->orderByDesc('updated_at')
            ->paginate($perPage);

        return RecipeBookResource::collection($books);
    }

    public function store(Request $request)
    {
        $this->authorize('create', RecipeBook::class);

        $validated = $request->validate([
            'title'           => ['required', 'string', 'max:120'],
            'subtitle'        => ['nullable', 'string', 'max:200'],
            'description'     => ['nullable', 'string', 'max:5000'],
            'cover_image_url' => ['nullable', 'url', 'max:1024'],
        ]);

        $book = $request->user()->recipeBooks()->create($validated);
        $book->loadCount('items');
        $book->load('user');

        return RecipeBookResource::detailed($book);
    }

    public function show(Request $request, $id)
    {
        $book = RecipeBook::forUser($request->user())
            ->with([
                'user',
                'items.recipe.user',
                'items.recipe.categories',
                'items.recipe.ingredients',
            ])->withCount('items')->findOrFail($id);

        $this->authorize('view', $book);

        return RecipeBookResource::detailed($book);
    }

    public function update(Request $request, $id)
    {
        $book = RecipeBook::forUser($request->user())->findOrFail($id);
        $this->authorize('update', $book);

        $validated = $request->validate([
            'title'           => ['sometimes', 'required', 'string', 'max:120'],
            'subtitle'        => ['nullable', 'string', 'max:200'],
            'description'     => ['nullable', 'string', 'max:5000'],
            'cover_image_url' => ['nullable', 'url', 'max:1024'],
        ]);

        $book->update($validated);
        $book->loadCount('items');
        $book->load('user');

        return RecipeBookResource::detailed($book);
    }

    public function destroy(Request $request, $id)
    {
        $book = RecipeBook::forUser($request->user())->findOrFail($id);
        $this->authorize('delete', $book);

        $book->delete();

        return response()->json(['message' => 'Receptkönyv sikeresen törölve.']);
    }
}
