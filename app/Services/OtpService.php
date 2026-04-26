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

    // Új 6 jegyű OTP generálása, régiek érvénytelenítése és emailben kiküldése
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

    // Beküldött kód ellenőrzése az utolsó aktív OTP-vel; siker esetén usert és OTP-t megjelöli felhasználtként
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
