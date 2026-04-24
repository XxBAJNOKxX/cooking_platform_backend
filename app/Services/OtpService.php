<?php

namespace App\Services;

use App\Models\OtpCode;
use App\Models\User;
use App\Notifications\OtpCodeNotification;
use Illuminate\Support\Facades\Hash;

/**
 * OTP kód generálás (kibocsátás) és ellenőrzés (hash-alapú).
 */
class OtpService
{
    public const EXPIRES_MINUTES = 10;

    /**
     * Generate a fresh 6-digit code, invalidate previous unconsumed codes,
     * store the hash, and email the plain code to the user.
     */
    public function issueFor(User $user): string
    {
        OtpCode::where('user_id', $user->id)
            ->whereNull('consumed_at')
            ->delete();

        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        OtpCode::create([
            'user_id'    => $user->id,
            'code_hash'  => Hash::make($code),
            'sent_at'    => now(),
            'expires_at' => now()->addMinutes(self::EXPIRES_MINUTES),
        ]);

        $user->notify(new OtpCodeNotification($code, self::EXPIRES_MINUTES));

        return $code;
    }

    /**
     * Verify the submitted code against the latest active OTP for the user.
     * Returns true and marks both the OTP consumed + the user verified; false
     * on wrong / expired / missing code.
     */
    public function verify(User $user, string $code): bool
    {
        $otp = OtpCode::where('user_id', $user->id)
            ->whereNull('consumed_at')
            ->latest('id')
            ->first();

        if (!$otp || $otp->isExpired()) {
            return false;
        }
        if (!Hash::check($code, $otp->code_hash)) {
            return false;
        }

        $otp->update(['consumed_at' => now()]);
        $user->forceFill(['email_verified_at' => now()])->save();

        return true;
    }
}
