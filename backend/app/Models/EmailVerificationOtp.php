<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EmailVerificationOtp extends Model
{
    protected $fillable = [
        'challenge_id',
        'user_id',
        'email',
        'code',
        'role',
        'attempts',
        'expires_at',
        'resend_available_at',
        'verified_at',
    ];

    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
            'resend_available_at' => 'datetime',
            'verified_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function isExpired(): bool
    {
        return $this->expires_at->isPast();
    }

    public function isVerified(): bool
    {
        return $this->verified_at !== null;
    }

    public function canResend(): bool
    {
        return $this->resend_available_at->isPast();
    }

    public function incrementAttempts(): void
    {
        $this->increment('attempts');
    }

    public function tooManyAttempts(int $max = 5): bool
    {
        return $this->attempts >= $max;
    }
}
