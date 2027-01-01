<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Subscription extends Model
{
    protected $fillable = [
        'user_id', 'plan_id', 'plan_name', 'plan_version', 'plan', 'amount', 'amount_paise', 'currency', 'billing_cycle', 
        'duration_days', 'features_snapshot', 'status', 'payment_status', 'payment_gateway', 
        'payment_method', 'payment_mode', 'bank_name', 'bank_txn_id', 'payment_details',
        'gateway_order_id', 'gateway_payment_id', 'gateway_signature', 'gateway_response', 'transaction_id',
        'starts_at', 'expires_at', 'auto_renew', 'next_billing_date'
    ];
    protected $casts = [
        'starts_at'  => 'datetime',
        'expires_at' => 'datetime',
        'amount'     => 'decimal:2',
        'next_billing_date' => 'date',
        'auto_renew' => 'boolean',
        'gateway_response' => 'array',
        'payment_details' => 'array',
        'features_snapshot' => 'array',
    ];

    public function user() { return $this->belongsTo(User::class)->withTrashed(); }
    public function subscriptionPlan() { return $this->belongsTo(Plan::class, 'plan_id')->withTrashed(); }
    public function payments() { return $this->hasMany(SubscriptionPayment::class); }

    public function getFeaturesAttribute()
    {
        if (!empty($this->features_snapshot) && is_array($this->features_snapshot)) {
            return $this->features_snapshot;
        }
        return $this->subscriptionPlan?->features ?? [];
    }

    public function hasFeature(string $key): bool
    {
        $features = $this->features;
        $f = $features[$key] ?? ['enabled' => false];
        return is_array($f) ? ($f['enabled'] ?? false) : (bool) $f;
    }

    public function getFeatureLimit(string $key): int
    {
        $features = $this->features;
        $f = $features[$key] ?? ['limit' => 0, 'unlimited' => false];
        if (is_array($f)) {
            if ($f['unlimited'] ?? false) return -1;
            return (int) ($f['limit'] ?? 0);
        }
        return 0;
    }

    public function isActive(): bool { return $this->status === 'active' && $this->expires_at > now(); }
    public function isExpired(): bool{ return $this->expires_at <= now(); }

    public function daysRemaining(): int
    {
        if (!$this->expires_at) {
            return 0;
        }
        $seconds = now()->diffInSeconds($this->expires_at, false);
        if ($seconds <= 0) {
            return 0;
        }
        return (int) ceil($seconds / 86400);
    }

    public function getFormattedPaymentMethodAttribute(): string
    {
        if (!empty($this->payment_method)) {
            $text = $this->payment_method;
            if (!empty($this->bank_name)) {
                $text .= ' (' . $this->bank_name . ')';
            }
            return $text;
        }

        if (!empty($this->payment_gateway)) {
            return ucfirst($this->payment_gateway);
        }

        return 'Online Payment';
    }

    /**
     * Plan feature config — designed to be easily extended with AI recommendations later.
     */
    public static function planFeatures(): array
    {
        return [
            'free'     => ['contact_requests' => 5,  'messages' => false, 'ai_matches' => false, 'photo_visibility' => 'blurred'],
            'gold'     => ['contact_requests' => 30, 'messages' => true,  'ai_matches' => false, 'photo_visibility' => 'full'],
            'platinum' => ['contact_requests' => -1, 'messages' => true,  'ai_matches' => true,  'photo_visibility' => 'full'],
        ];
    }

    public static function planPricing(): array
    {
        return [
            'gold'     => ['monthly' => 499,  'quarterly' => 1299, 'yearly' => 3999],
            'platinum' => ['monthly' => 999,  'quarterly' => 2499, 'yearly' => 7499],
        ];
    }
}
