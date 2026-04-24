<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Http\Resources\UserResource;

/**
 * Saját profil lekérdezés és szerkesztés (bio, avatar, jelszó).
 */
class ProfileController extends Controller
{
    public function getProfileDetails(Request $request)
    {
        return new UserResource($request->user());
    }

    public function updateProfileDetails(Request $request)
    {
        $validated = $request->validate([
            'username' => ['sometimes', 'required', 'string', 'max:255', 'unique:users,username,' . $request->user()->id],
            'phone' => ['nullable', 'string', 'max:20'],
            'bio' => ['nullable', 'string', 'max:1000'],
            'avatar_url' => ['nullable', 'url', 'max:255'],
        ]);

        $user = $request->user();
        $user->update($validated);

        return new UserResource($user);
    }
}
