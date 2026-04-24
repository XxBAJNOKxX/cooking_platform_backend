<?php

namespace App\Notifications;

use Illuminate\Auth\Notifications\ResetPassword as BaseResetPassword;
use Illuminate\Notifications\Messages\MailMessage;

/**
 * Jelszó-visszaállító link a frontend reset oldalára (nem a Laravel default).
 */
class ResetPasswordNotification extends BaseResetPassword
{
    public function toMail($notifiable): MailMessage
    {
        $frontend = rtrim((string) config('app.frontend_url', env('APP_FRONTEND_URL', 'http://localhost:5173')), '/');
        $email    = $notifiable->getEmailForPasswordReset();
        $url      = "{$frontend}/reset-password?token={$this->token}&email=" . urlencode($email);
        $expire   = config('auth.passwords.' . config('auth.defaults.passwords') . '.expire');

        return (new MailMessage)
            ->subject('Jelszó visszaállítása — Cookr')
            ->view('emails.reset-password', [
                'resetUrl'         => $url,
                'expiresInMinutes' => $expire,
            ]);
    }
}
