<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Coupon extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'code', 'type', 'discount', 'minimum_order_amount', 'maximum_discount',
        'per_user_limit', 'total_usage_limit', 'used_count', 'starts_at', 'expires_at',
        'applicable_plans', 'applicable_users', 'first_purchase_only', 'is_active'
    ];

    protected $casts = [
        'discount' => 'decimal:2',
        'minimum_order_amount' => 'decimal:2',
        'maximum_discount' => 'decimal:2',
        'starts_at' => 'datetime',
        'expires_at' => 'datetime',
        'applicable_plans' => 'array',
        'applicable_users' => 'array',
        'first_purchase_only' => 'boolean',
        'is_active' => 'boolean',
    ];

    public function isValidForAmount($amount)
    {
        if (!$this->is_active) return false;
        
        if ($this->starts_at && $this->starts_at->isFuture()) return false;
        if ($this->expires_at && $this->expires_at->isPast()) return false;
        
        if ($this->total_usage_limit && $this->used_count >= $this->total_usage_limit) return false;
        
        if ($this->minimum_order_amount > 0 && $amount < $this->minimum_order_amount) return false;
        
        return true;
    }

    public function calculateDiscount($amount)
    {
        if (!$this->isValidForAmount($amount)) return 0;
        
        $discountValue = 0;
        if ($this->type === 'percentage') {
            $discountValue = ($amount * $this->discount) / 100;
        } else {
            $discountValue = $this->discount;
        }
        
        if ($this->maximum_discount && $discountValue > $this->maximum_discount) {
            $discountValue = $this->maximum_discount;
        }
        
        // Discount cannot be more than the amount
        return min($discountValue, $amount);
    }
}
