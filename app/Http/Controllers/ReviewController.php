<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\EscapesLikeSearch;
use App\Models\Recipe;
use App\Models\Review;
use Illuminate\Http\Request;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Validation\Rule;
use App\Http\Resources\ReviewResource;

/**
 * Recept-értékelések (csillag + komment) CRUD.
 */
class ReviewController extends Controller
{
    use AuthorizesRequests;
    use EscapesLikeSearch;

    public function index(Request $request)
    {
        $query = Review::with(['user', 'recipe:id,title']);

        if ($request->filled('recipe_id')) {
            $query->where('recipe_id', $request->input('recipe_id'));
        }

        if ($request->filled('search')) {
            $s = $this->escapeLike($request->input('search'));
            $query->where(function ($w) use ($s) {
                $w->where('comment', 'like', "%{$s}%")
                    ->orWhereHas('user', fn ($q) => $q->where('username', 'like', "%{$s}%"))
                    ->orWhereHas('recipe', fn ($q) => $q->where('title', 'like', "%{$s}%"));
            });
        }

        $perPage = min($request->integer('per_page', 15), 100);
        $reviews = $query->orderByDesc('created_at')->paginate($perPage);

        return ReviewResource::collection($reviews);
    }

    public function store(Request $request)
    {
        $this->authorize('create', Review::class);

        $validated = $request->validate([
            'recipe_id' => [
                'required',
                'exists:recipes,id',
                Rule::unique('reviews')->where(fn($q) => $q->where('user_id', $request->user()->id)),
            ],
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'comment' => ['nullable', 'string', 'max:2000'],
            'photo_url' => ['nullable', 'url', 'max:255'],
        ], [
            'recipe_id.unique' => 'Ezt a receptet már értékelted.',
        ]);

        $recipe = Recipe::findOrFail($validated['recipe_id']);
        if ($recipe->user_id === $request->user()->id) {
            return response()->json([
                'message' => 'Nem értékelheted a saját receptedet.',
            ], 403);
        }

        $review = $request->user()->reviews()->create($validated);

        return new ReviewResource($review->load('user'));
    }

    public function show(Review $review)
    {
        $review->load('user');
        return new ReviewResource($review);
    }

    public function update(Request $request, Review $review)
    {
        $this->authorize('update', $review);

        $validated = $request->validate([
            'rating' => ['sometimes', 'required', 'integer', 'min:1', 'max:5'],
            'comment' => ['nullable', 'string', 'max:2000'],
            'photo_url' => ['nullable', 'url', 'max:255'],
        ]);

        $review->update($validated);

        return new ReviewResource($review->load('user'));
    }

    public function destroy(Review $review)
    {
        $this->authorize('delete', $review);

        $review->delete();

        return response()->json(['message' => 'Az értékelés sikeresen törölve lett.']);
    }
}
