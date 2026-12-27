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
        'yearly_price', 'lifetime_price', 'days_pricing', 'joining_fee', 'renewal_price',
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
        'days_pricing' => 'array',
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

    public const STANDARD_CYCLE_DAYS = [
        'monthly'     => 30,
        'quarterly'   => 90,
        'half_yearly' => 180,
        'yearly'      => 365,
        'lifetime'    => 36500,
    ];

    /**
     * Return normalized, ascending-sorted days-wise pricing options for this plan.
     *
     * @return array<int, array{days: int, price: float, cycle: string, label: string}>
     */
    public function getDaysOptions(): array
    {
        $raw = $this->days_pricing;
        if (!is_array($raw) || empty($raw)) {
            return [];
        }

        $byDays = [];
        foreach ($raw as $item) {
            if (!is_array($item)) {
                continue;
            }
            $days = isset($item['days']) ? (int) $item['days'] : 0;
            $price = $item['price'] ?? null;
            if ($days <= 0 || $price === '' || $price === null || !is_numeric($price) || (float) $price < 0) {
                continue;
            }
            $customLabel = isset($item['label']) ? trim((string) $item['label']) : '';
            $defaultLabel = $days . ' ' . ($days === 1 ? 'Day' : 'Days');

            $byDays[$days] = [
                'days'  => $days,
                'price' => round((float) $price, 2),
                'cycle' => 'days_' . $days,
                'label' => $customLabel !== '' ? $customLabel : $defaultLabel,
            ];
        }

        ksort($byDays);

        return array_values($byDays);
    }

    /**
     * Determine whether this plan has any positive price across standard or days-wise tiers.
     */
    public function hasPositivePrice(): bool
    {
        foreach (array_keys(self::STANDARD_CYCLE_DAYS) as $cycle) {
            if ((float) ($this->{$cycle . '_price'} ?? 0) > 0) {
                return true;
            }
        }

        foreach ($this->getDaysOptions() as $opt) {
            if ($opt['price'] > 0) {
                return true;
            }
        }

        return false;
    }

    /**
     * Whether this plan should be treated as a free plan.
     */
    public function isFreePlan(): bool
    {
        return strtolower((string) $this->slug) === 'free' || !$this->hasPositivePrice();
    }

    /**
     * Return the primary display price and period for plan cards.
     *
     * @return array{amount: float, period: string, cycle: string, label: string}
     */
    public function getPrimaryDisplayPrice(): array
    {
        if ((float) ($this->monthly_price ?? 0) > 0) {
            return [
                'amount' => (float) $this->monthly_price,
                'period' => 'month',
                'cycle'  => 'monthly',
                'label'  => 'Monthly',
            ];
        }

        foreach ($this->getDaysOptions() as $opt) {
            if ($opt['price'] > 0) {
                return [
                    'amount' => $opt['price'],
                    'period' => $opt['days'] . ' ' . ($opt['days'] === 1 ? 'day' : 'days'),
                    'cycle'  => $opt['cycle'],
                    'label'  => $opt['label'],
                ];
            }
        }

        $fallbacks = [
            'quarterly'   => ['period' => '3 months', 'label' => 'Quarterly'],
            'half_yearly' => ['period' => '6 months', 'label' => 'Half Yearly'],
            'yearly'      => ['period' => 'year',     'label' => 'Yearly'],
            'lifetime'    => ['period' => 'lifetime', 'label' => 'Lifetime'],
        ];

        foreach ($fallbacks as $cycle => $meta) {
            $val = (float) ($this->{$cycle . '_price'} ?? 0);
            if ($val > 0) {
                return [
                    'amount' => $val,
                    'period' => $meta['period'],
                    'cycle'  => $cycle,
                    'label'  => $meta['label'],
                ];
            }
        }

        return [
            'amount' => 0.0,
            'period' => 'month',
            'cycle'  => 'monthly',
            'label'  => 'Free',
        ];
    }

    public function getDefaultBillingCycle(): string
    {
        return $this->getPrimaryDisplayPrice()['cycle'];
    }

    /**
     * Return all available purchasable cycles for this plan (standard + days-wise).
     *
     * @return array<int, array{cycle: string, label: string, short_period: string, duration_days: int, amount: float, formatted: string, is_days: bool}>
     */
    public function getAvailableCycles(): array
    {
        $cycles = [];

        foreach ($this->getDaysOptions() as $opt) {
            $cycles[] = [
                'cycle'         => $opt['cycle'],
                'label'         => $opt['label'],
                'short_period'  => $opt['days'] . ' ' . ($opt['days'] === 1 ? 'day' : 'days'),
                'duration_days' => $opt['days'],
                'amount'        => $opt['price'],
                'formatted'     => $opt['price'] == 0 ? 'Free' : '₹' . number_format($opt['price'], 2),
                'is_days'       => true,
            ];
        }

        $standardMeta = [
            'monthly'     => ['label' => 'Monthly',     'short_period' => 'month'],
            'quarterly'   => ['label' => 'Quarterly',   'short_period' => '3 months'],
            'half_yearly' => ['label' => 'Half Yearly', 'short_period' => '6 months'],
            'yearly'      => ['label' => 'Yearly',      'short_period' => 'year'],
            'lifetime'    => ['label' => 'Lifetime',    'short_period' => 'lifetime'],
        ];

        foreach ($standardMeta as $cycle => $meta) {
            $val = $this->{$cycle . '_price'};
            if ($val !== null && (float) $val > 0) {
                $amount = (float) $val;
                $cycles[] = [
                    'cycle'         => $cycle,
                    'label'         => $meta['label'],
                    'short_period'  => $meta['short_period'],
                    'duration_days' => self::STANDARD_CYCLE_DAYS[$cycle],
                    'amount'        => $amount,
                    'formatted'     => '₹' . number_format($amount, 2),
                    'is_days'       => false,
                ];
            }
        }

        return $cycles;
    }

    /**
     * Resolve a billing cycle ('monthly', 'yearly', 'days_7', etc.) into price & duration_days.
     *
     * @return array{cycle: string, amount: float, duration_days: int, label: string}|null
     */
    public function resolveBillingOption(?string $cycle): ?array
    {
        $cycle = $cycle ? trim($cycle) : $this->getDefaultBillingCycle();

        if (preg_match('/^days_([1-9]\d*)$/', $cycle, $matches)) {
            $days = (int) $matches[1];
            foreach ($this->getDaysOptions() as $opt) {
                if ($opt['days'] === $days) {
                    return [
                        'cycle'         => $opt['cycle'],
                        'amount'        => $opt['price'],
                        'duration_days' => $days,
                        'label'         => $opt['label'],
                    ];
                }
            }
            return null;
        }

        if (!array_key_exists($cycle, self::STANDARD_CYCLE_DAYS)) {
            return null;
        }

        $days = self::STANDARD_CYCLE_DAYS[$cycle];
        $amount = (float) ($this->{$cycle . '_price'} ?? 0);

        if ($amount <= 0 && $cycle !== 'monthly') {
            $amount = (float) ($this->monthly_price ?? 0);
        }

        return [
            'cycle'         => $cycle,
            'amount'        => $amount,
            'duration_days' => $days,
            'label'         => self::formatBillingCycle($cycle, $days),
        ];
    }

    public static function billingCycleValidationRule(): string
    {
        return 'regex:/^(monthly|quarterly|half_yearly|yearly|lifetime|days_[1-9]\d*)$/';
    }

    public static function isValidBillingCycle(?string $cycle): bool
    {
        if (empty($cycle)) {
            return false;
        }
        return in_array($cycle, array_keys(self::STANDARD_CYCLE_DAYS), true)
            || preg_match('/^days_[1-9]\d*$/', $cycle) === 1;
    }

    public static function formatBillingCycle(?string $cycle, ?int $durationDays = null): string
    {
        if (!empty($cycle) && preg_match('/^days_(\d+)$/', $cycle, $matches)) {
            $days = (int) $matches[1];
            return $days . ' ' . ($days === 1 ? 'Day' : 'Days');
        }

        if ($cycle === 'custom_days' && $durationDays && $durationDays > 0) {
            return $durationDays . ' ' . ($durationDays === 1 ? 'Day' : 'Days');
        }

        return ucwords(str_replace('_', ' ', $cycle ?: 'monthly'));
    }
}
