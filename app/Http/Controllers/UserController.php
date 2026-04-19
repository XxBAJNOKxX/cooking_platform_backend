<?php

namespace App\Http\Controllers;

use App\Http\Resources\KitchenToolResource;
use App\Http\Resources\RecipeResource;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Http\Request;

class UserController extends Controller
{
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
}
