<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * 6-jegyű OTP kódot küld emailben (email-verifikáció folyamat).
 */
class OtpCodeNotification extends Notification
{
    use Queueable;

    public function __construct(
        public string $code,
        public int $expiresInMinutes = 10,
    ) {
    }

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Hitelesítési kódod — Cookr')
            ->view('emails.otp', [
                'username'         => $notifiable->username ?? '',
                'code'             => $this->code,
                'expiresInMinutes' => $this->expiresInMinutes,
            ]);
    }
}
