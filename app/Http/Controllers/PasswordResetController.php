<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Elfelejtett jelszó folyamat: reset-link küldés + új jelszó beállítás.
 */
class PasswordResetController extends Controller
{
    /**
     * Email a reset link to the given address. Always returns 200 with a
     * generic message so callers cannot enumerate registered emails.
     */
    public function sendLink(Request $request)
    {
        $request->validate([
            'email' => ['required', 'email'],
        ]);

        Password::broker()->sendResetLink([
            'email' => mb_strtolower($request->input('email'), 'UTF-8'),
        ]);

        return response()->json([
            'message' => 'Ha létezik fiók ezzel az e-mail címmel, elküldtük rá a jelszó-visszaállítási linket.',
        ]);
    }

    /**
     * Consume a reset token and set the new password.
     */
    public function reset(Request $request)
    {
        $request->validate([
            'token'                 => ['required', 'string'],
            'email'                 => ['required', 'email'],
            'password'              => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $status = Password::broker()->reset(
            [
                'email'                 => mb_strtolower($request->input('email'), 'UTF-8'),
                'password'              => $request->input('password'),
                'password_confirmation' => $request->input('password_confirmation'),
                'token'                 => $request->input('token'),
            ],
            function ($user, $password) {
                $user->forceFill([
                    'password'       => Hash::make($password),
                    'remember_token' => Str::random(60),
                ])->save();
                // Invalidate any existing Sanctum tokens after a password reset.
                $user->tokens()->delete();
            }
        );

        if ($status !== Password::PASSWORD_RESET) {
            throw ValidationException::withMessages([
                'email' => [trans($status)],
            ]);
        }

        return response()->json([
            'message' => 'A jelszavad sikeresen megváltozott. Jelentkezz be az új jelszóval.',
        ]);
    }
}
