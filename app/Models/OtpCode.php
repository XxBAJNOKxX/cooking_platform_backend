<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Email-verifikációs OTP kód (hash-elve tárolva, lejárattal).
 */
class OtpCode extends Model
{
    protected $fillable = [
        'user_id',
        'code_hash',
        'sent_at',
        'expires_at',
        'consumed_at',
    ];

    protected $casts = [
        'sent_at'     => 'datetime',
        'expires_at'  => 'datetime',
        'consumed_at' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function isExpired(): bool
    {
        return $this->expires_at->isPast();
    }

    public function isConsumed(): bool
    {
        return $this->consumed_at !== null;
    }
}
