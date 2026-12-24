<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Plan extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'uuid', 'name', 'slug', 'plan_family', 'version', 'short_description', 'description',
        'monthly_price', 'quarterly_price', 'half_yearly_price',
        'yearly_price', 'lifetime_price', 'joining_fee', 'renewal_price',
        'trial_days', 'sort_order', 'color', 'badge', 'icon',
        'is_recommended', 'is_popular', 'is_active', 'is_visible', 'features',
        'created_by', 'updated_by'
    ];

    protected $casts = [
        'monthly_price' => 'decimal:2',
        'quarterly_price' => 'decimal:2',
        'half_yearly_price' => 'decimal:2',
        'yearly_price' => 'decimal:2',
        'lifetime_price' => 'decimal:2',
        'joining_fee' => 'decimal:2',
        'renewal_price' => 'decimal:2',
        'is_recommended' => 'boolean',
        'is_popular' => 'boolean',
        'is_active' => 'boolean',
        'is_visible' => 'boolean',
        'features' => 'array',
    ];

    protected static function boot()
    {
        parent::boot();
        
        static::creating(function ($plan) {
            if (empty($plan->uuid)) {
                $plan->uuid = (string) Str::uuid();
            }
            if (empty($plan->slug)) {
                $plan->slug = Str::slug($plan->name);
            }
            if (empty($plan->plan_family)) {
                $plan->plan_family = Str::slug($plan->name);
            }
            if (empty($plan->version)) {
                $plan->version = 'V1';
            }
            if (!isset($plan->is_visible)) {
                $plan->is_visible = true;
            }
        });

        static::updating(function ($plan) {
            if ($plan->isDirty('plan_family') && $plan->getOriginal('plan_family') !== null) {
                $plan->plan_family = $plan->getOriginal('plan_family');
            }
            if ($plan->isDirty('version') && $plan->getOriginal('version') !== null) {
                $plan->version = $plan->getOriginal('version');
            }
        });

        static::deleting(function ($plan) {
            if ($plan->isForceDeleting()) {
                if (\App\Models\Subscription::where('plan_id', $plan->id)->exists()) {
                    throw new \Exception("Cannot force delete Plan '{$plan->name}' because it has historical or active subscriptions linked to it.");
                }
            }
        });
    }

    public function subscriptions()
    {
        return $this->hasMany(Subscription::class, 'plan_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater()
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeVisible($query)
    {
        return $query->where('is_visible', true);
    }

    public function scopePubliclyAvailable($query)
    {
        return $query->where('is_active', true)->where('is_visible', true);
    }
}
