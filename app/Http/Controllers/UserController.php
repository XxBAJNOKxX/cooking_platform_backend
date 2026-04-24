<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\EscapesLikeSearch;
use App\Http\Resources\KitchenToolResource;
use App\Http\Resources\RecipeResource;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/**
 * Nyilvános user-profil, saját receptek/eszközök listázása + admin kezelés.
 */
class UserController extends Controller
{
    use AuthorizesRequests;
    use EscapesLikeSearch;

    public function show(User $user)
    {
        $user->loadCount(['recipes', 'kitchenTools']);

        return response()->json([
            'data' => [
                'user'          => UserResource::public($user),
                'recipe_count'  => $user->recipes_count,
                'tool_count'    => $user->kitchen_tools_count,
            ],
        ]);
    }

    public function recipes(Request $request, User $user)
    {
        $perPage = min($request->integer('per_page', 12), 100);

        $recipes = $user->recipes()
            ->with(['user', 'categories'])
            ->orderByDesc('created_at')
            ->paginate($perPage)
            ->appends($request->query());

        return RecipeResource::collection($recipes);
    }

    public function kitchenTools(Request $request, User $user)
    {
        $perPage = min($request->integer('per_page', 12), 100);

        $tools = $user->kitchenTools()
            ->with('user')
            ->orderByDesc('created_at')
            ->paginate($perPage)
            ->appends($request->query());

        return KitchenToolResource::collection($tools);
    }

    public function adminIndex(Request $request)
    {
        $this->authorize('viewAny', User::class);

        $q = User::query()->withCount(['recipes', 'kitchenTools']);

        if ($request->filled('search')) {
            $s = $this->escapeLike($request->input('search'));
            $q->where(function ($w) use ($s) {
                $w->where('username', 'like', "%{$s}%")
                    ->orWhere('email', 'like', "%{$s}%");
            });
        }

        $perPage = min($request->integer('per_page', 20), 100);

        return response()->json(
            $q->orderBy('id')->paginate($perPage)->appends($request->query()),
        );
    }

    public function update(Request $request, User $user)
    {
        $this->authorize('update', $user);

        $validated = $request->validate([
            'username' => ['sometimes', 'required', 'string', 'max:255', 'unique:users,username,' . $user->id],
            'email'    => ['sometimes', 'required', 'email', 'max:255', 'unique:users,email,' . $user->id],
            'bio'      => ['nullable', 'string', 'max:1000'],
            'is_admin' => ['sometimes', 'boolean'],
        ]);

        if (isset($validated['email'])) {
            $validated['email'] = mb_strtolower($validated['email'], 'UTF-8');
        }

        $user->update($validated);

        return response()->json(['data' => new UserResource($user->fresh())]);
    }

    public function destroy(Request $request, User $user)
    {
        $this->authorize('delete', $user);

        if ($request->user()->id === $user->id) {
            throw ValidationException::withMessages([
                'id' => ['Saját fiókodat nem törölheted innen.'],
            ]);
        }

        $user->delete();

        return response()->json(['message' => 'Felhasználó törölve.']);
    }
}
