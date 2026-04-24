<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * OTP-verifikáció ellenőrzése — nem-hitelesített user-t 403-mal dob vissza.
 */
class EnsureVerified
{
    /**
     * Block unverified users from actions that create/mutate content.
     * Unauthenticated requests pass through (the `auth:sanctum` middleware in
     * the route group rejects those before we get here).
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        $verifiedAt = $user ? ($user->getAttributes()['email_verified_at'] ?? null) : null;
        if ($user && $verifiedAt === null) {
            return response()->json([
                'message' => 'A fiókod még nincs hitelesítve. Erősítsd meg az e-mail címedet.',
                'code'    => 'VERIFICATION_REQUIRED',
            ], 403);
        }

        return $next($request);
    }
}
