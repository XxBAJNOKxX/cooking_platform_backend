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
    // Email-verifikálatlan usereket blokkol; nem-hitelesített kéréseket átenged (azokat a sanctum middleware fogja meg)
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
