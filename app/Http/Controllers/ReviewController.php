<?php

namespace App\Http\Controllers;

use App\Models\Recipe;
use App\Models\Review;
use Illuminate\Http\Request;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Validation\Rule;
use App\Http\Resources\ReviewResource;

class ReviewController extends Controller
{
    use AuthorizesRequests;

    public function index(Request $request)
    {
        $query = Review::with(['user', 'recipe']);

        if ($request->filled('recipe_id')) {
            $query->where('recipe_id', $request->input('recipe_id'));
        }

        $reviews = $query->paginate(15);

        return ReviewResource::collection($reviews);
    }

    public function store(Request $request)
    {
        $this->authorize('create', Review::class);

        $recipe = Recipe::findOrFail($request->input('recipe_id'));
        if ($recipe->user_id === $request->user()->id) {
            return response()->json([
                'message' => 'Nem értékelheted a saját receptedet.',
            ], 403);
        }

        $validated = $request->validate([
            'recipe_id' => [
                'required',
                'exists:recipes,id',
                Rule::unique('reviews')->where(fn($q) => $q->where('user_id', $request->user()->id)),
            ],
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'comment' => ['nullable', 'string'],
            'photo_url' => ['nullable', 'url', 'max:255'],
        ], [
            'recipe_id.unique' => 'Ezt a receptet már értékelted.',
        ]);

        $review = $request->user()->reviews()->create($validated);

        return new ReviewResource($review->load(['user', 'recipe']));
    }

    public function show(Review $review)
    {
        $review->load(['user', 'recipe']);
        return new ReviewResource($review);
    }

    public function update(Request $request, Review $review)
    {
        $this->authorize('update', $review);

        $validated = $request->validate([
            'rating' => ['sometimes', 'required', 'integer', 'min:1', 'max:5'],
            'comment' => ['nullable', 'string'],
            'photo_url' => ['nullable', 'url', 'max:255'],
        ]);

        $review->update($validated);

        return new ReviewResource($review->load(['user', 'recipe']));
    }

    public function destroy(Review $review)
    {
        $this->authorize('delete', $review);

        $review->delete();

        return response()->json(['message' => 'Review deleted successfully.']);
    }
}
