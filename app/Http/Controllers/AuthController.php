<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Http\Resources\UserResource;
use App\Services\OtpService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

/**
 * Regisztráció, bejelentkezés, OTP email-verifikáció és kijelentkezés.
 */
class AuthController extends Controller
{
    public function __construct(private OtpService $otp)
    {
    }

    public function register(Request $request)
    {
        $validated = $request->validate([
            'username' => ['required', 'string', 'max:255', 'unique:users'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $user = User::create([
            'username' => $validated['username'],
            'email' => mb_strtolower($validated['email'], 'UTF-8'),
            'password' => Hash::make($validated['password']),
            'is_admin' => false,
        ]);

        $token = $user->createToken('auth_token')->plainTextToken;

        // Send OTP for email verification. Best-effort: any mail-transport
        // failure must not block the registration response — we return a
        // flag so the frontend can warn the user the email hasn't arrived.
        $otpSent = true;
        try {
            $this->otp->issueFor($user);
        } catch (\Throwable $e) {
            report($e);
            $otpSent = false;
        }

        return response()->json([
            'message' => 'Sikeres regisztráció',
            'access_token' => $token,
            'token_type' => 'Bearer',
            'user' => UserResource::self($user),
            'otp_sent' => $otpSent,
        ], 201);
    }

    public function verifyOtp(Request $request)
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'regex:/^\d{6}$/'],
        ]);

        if (!$this->otp->verify($request->user(), $data['code'])) {
            throw ValidationException::withMessages([
                'code' => ['Érvénytelen vagy lejárt kód.'],
            ]);
        }

        return response()->json([
            'message' => 'Sikeres hitelesítés',
            'user'    => UserResource::self($request->user()->fresh()),
        ]);
    }

    public function resendOtp(Request $request)
    {
        $user = $request->user();
        if (($user->getAttributes()['email_verified_at'] ?? null) !== null) {
            return response()->json(['message' => 'A fiókod már hitelesítve van.']);
        }

        try {
            $this->otp->issueFor($user);
        } catch (\Throwable $e) {
            report($e);
            return response()->json([
                'message' => 'A kód kiküldése sikertelen volt — a mail kiszolgáló nem elérhető. Próbáld újra később, vagy szólj az üzemeltetőnek.',
            ], 503);
        }

        return response()->json(['message' => 'Új kódot küldtünk az e-mail címedre.']);
    }

    public function login(Request $request)
    {
        $request->validate([
            'email' => ['required', 'email'],
            'password' => 'required',
        ]);

        $email = mb_strtolower((string) $request->email, 'UTF-8');
        $throttleKey = 'login:' . sha1($email . '|' . $request->ip());

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);
            throw ValidationException::withMessages([
                'email' => ["Túl sok sikertelen próbálkozás. Próbáld újra {$seconds} másodperc múlva."],
            ])->status(429);
        }

        $user = User::where('email', $email)->first();

        if (!$user || !Hash::check($request->password, $user->password)) {
            RateLimiter::hit($throttleKey, 60);
            throw ValidationException::withMessages([
                'email' => ['Az e-mail cím vagy a jelszó helytelen.'],
            ]);
        }

        RateLimiter::clear($throttleKey);

        if (Hash::needsRehash($user->password)) {
            $user->forceFill(['password' => Hash::make($request->password)])->save();
        }

        $token = $user->createToken('auth_token')->plainTextToken;

        return response()->json([
            'message' => 'Sikeres bejelentkezés',
            'access_token' => $token,
            'token_type' => 'Bearer',
            'user' => UserResource::self($user)
        ]);
    }

    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json([
            'message' => 'Sikeres kijelentkezés'
        ]);
    }
}
