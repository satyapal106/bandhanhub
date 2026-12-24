<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OtpChallenge extends Model
{
    protected $fillable = [
        'challenge_id',
        'phone',
        'purpose',
        'proof_purpose',
        'user_id',
        'otp_hash',
        'attempts',
        'max_attempts',
        'expires_at',
        'resend_available_at',
        'consumed_at',
        'invalidated_at',
        'verified_token_hash',
        'ip_address',
        'user_agent',
    ];

    protected $hidden = [
        'otp_hash',
        'verified_token_hash',
    ];

    protected $casts = [
        'attempts'            => 'integer',
        'max_attempts'        => 'integer',
        'expires_at'          => 'datetime',
        'resend_available_at' => 'datetime',
        'consumed_at'         => 'datetime',
        'invalidated_at'      => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
