<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Referral extends Model
{
    public const STATUS_PENDING = 'pending';
    public const STATUS_FRIEND_REWARDED = 'friend_rewarded';
    public const STATUS_REFERRER_REWARDED = 'referrer_rewarded';
    public const STATUS_COMPLETED = 'completed';
    public const STATUS_REJECTED = 'rejected';

    protected $fillable = [
        'referrer_id',
        'referred_user_id',
        'referral_code',
        'status',
        'friend_rewarded_at',
        'friend_reward_days',
        'friend_subscription_id',
        'referrer_rewarded_at',
        'referrer_reward_days',
        'referrer_subscription_id',
        'qualification_reason',
        'rejection_reason',
        'device_fingerprint',
        'ip_address',
        'meta',
    ];

    protected $casts = [
        'friend_rewarded_at'   => 'datetime',
        'referrer_rewarded_at' => 'datetime',
        'friend_reward_days'   => 'integer',
        'referrer_reward_days' => 'integer',
        'meta'                 => 'array',
    ];

    public function referrer()
    {
        return $this->belongsTo(User::class, 'referrer_id')->withTrashed();
    }

    public function referredUser()
    {
        return $this->belongsTo(User::class, 'referred_user_id')->withTrashed();
    }

    public function friendSubscription()
    {
        return $this->belongsTo(Subscription::class, 'friend_subscription_id');
    }

    public function referrerSubscription()
    {
        return $this->belongsTo(Subscription::class, 'referrer_subscription_id');
    }
}
