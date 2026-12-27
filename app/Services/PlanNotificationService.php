<?php

namespace App\Services;

use App\Models\Plan;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class PlanNotificationService
{
    public const PRICE_FIELDS = [
        'monthly_price',
        'yearly_price',
        'quarterly_price',
        'half_yearly_price',
        'lifetime_price',
    ];

    /**
     * Dispatch notification to Free / Non-Subscribed users when a new paid plan is launched.
     */
    public static function dispatchForNewPlan(Plan $plan): void
    {
        if (!$plan->is_active || !$plan->is_visible || self::getLowestPositivePrice($plan) <= 0) {
            return;
        }

        $planId = $plan->id;
        FirebaseNotificationService::dispatchAfterResponse(
            fn () => app(self::class)->notifyNewPlan($planId),
            'PlanLaunchNotification'
        );
    }

    /**
     * Dispatch notification to Free / Non-Subscribed users only when a plan's price decreases.
     */
    public static function dispatchForPriceDrop(Plan $plan, array $oldPrices): void
    {
        if (!$plan->is_active || !$plan->is_visible) {
            return;
        }

        $drop = self::findPrimaryPriceDrop($plan, $oldPrices);
        if (!$drop) {
            return;
        }

        $planId = $plan->id;
        $oldPrice = $drop['old'];
        $newPrice = $drop['new'];

        FirebaseNotificationService::dispatchAfterResponse(
            fn () => app(self::class)->notifyPriceDrop($planId, $oldPrice, $newPrice),
            'PlanPriceDropNotification'
        );
    }

    /**
     * Send notification for a newly added active visible paid plan (never sends email).
     */
    public function notifyNewPlan(int $planId): int
    {
        $plan = Plan::find($planId);
        if (!$plan || !$plan->is_active || !$plan->is_visible) {
            return 0;
        }

        $startingPrice = self::getLowestPositivePrice($plan);
        if ($startingPrice <= 0) {
            return 0;
        }

        $title = "New Plan Launched: {$plan->name} 👑";
        $message = "Upgrade now starting at ₹" . number_format($startingPrice, 0) . " to unlock verified contacts & unlimited chat!";

        return $this->broadcastToFreeUsers($plan, $title, $message);
    }

    /**
     * Send notification when an active visible plan's price drops (never sends email).
     */
    public function notifyPriceDrop(int $planId, float $oldPrice, float $newPrice): int
    {
        $plan = Plan::find($planId);
        if (!$plan || !$plan->is_active || !$plan->is_visible) {
            return 0;
        }

        if ($oldPrice <= 0 || $newPrice <= 0 || $newPrice >= $oldPrice) {
            return 0;
        }

        $title = "Price Drop Alert: {$plan->name} 🎉";
        $message = "{$plan->name} plan price dropped from ₹" . number_format($oldPrice, 0) . " to just ₹" . number_format($newPrice, 0) . "! Upgrade now.";

        return $this->broadcastToFreeUsers($plan, $title, $message);
    }

    public static function getLowestPositivePrice(Plan $plan): float
    {
        $positive = [];
        foreach (self::PRICE_FIELDS as $field) {
            $val = (float) ($plan->{$field} ?? 0);
            if ($val > 0) {
                $positive[] = $val;
            }
        }

        foreach ($plan->getDaysOptions() as $opt) {
            if ($opt['price'] > 0) {
                $positive[] = $opt['price'];
            }
        }

        return empty($positive) ? 0.0 : min($positive);
    }

    /**
     * Dispatch notification to Free / Non-Subscribed users whenever an active visible plan's pricing is updated.
     */
    public static function dispatchForPriceChange(Plan $plan, array $oldPrices, array $oldDaysPricing = []): void
    {
        if (!$plan->is_active || !$plan->is_visible) {
            return;
        }

        $change = self::findPrimaryPriceChange($plan, $oldPrices, $oldDaysPricing);
        if (!$change) {
            return;
        }

        $planId = $plan->id;
        $field = $change['field'];
        $oldPrice = $change['old'];
        $newPrice = $change['new'];

        FirebaseNotificationService::dispatchAfterResponse(
            fn () => app(self::class)->notifyPriceChange($planId, $oldPrice, $newPrice, $field),
            'PlanPriceChangeNotification'
        );
    }

    /**
     * Send notification when an active visible plan's pricing is updated from Admin panel (never sends email).
     */
    public function notifyPriceChange(int $planId, float $oldPrice, float $newPrice, string $field = 'monthly_price'): int
    {
        $plan = Plan::find($planId);
        if (!$plan || !$plan->is_active || !$plan->is_visible || $newPrice <= 0) {
            return 0;
        }

        if (preg_match('/^days_(\d+)$/', $field, $matches)) {
            $d = (int) $matches[1];
            $periodLabel = $d . ' ' . ($d === 1 ? 'day' : 'days');
        } else {
            $periodLabel = match ($field) {
                'monthly_price'     => '1 month',
                'quarterly_price'   => '3 months',
                'half_yearly_price' => '6 months',
                'yearly_price'      => '1 year',
                'lifetime_price'    => 'lifetime',
                default             => '1 month',
            };
        }

        $formattedNew = number_format($newPrice, 0);
        $formattedOld = number_format($oldPrice, 0);
        $isDrop = $oldPrice > 0 && $newPrice < $oldPrice;

        if ($isDrop) {
            $discountPct = (int) round((($oldPrice - $newPrice) / $oldPrice) * 100);
            $title = $discountPct >= 1
                ? "🔥 Special Offer: {$plan->name} Plan ({$discountPct}% OFF)!"
                : "🔥 Price Drop Alert: {$plan->name} Plan!";
            $message = "Great news! BandhanHub {$plan->name} ({$periodLabel}) is now just ₹{$formattedNew} (was ₹{$formattedOld}). Unlock unlimited chats & verified contacts — grab this offer now!";
        } else {
            $title = "👑 Offer Update: {$plan->name} Plan at ₹{$formattedNew}";
            $message = "BandhanHub {$plan->name} subscription is now available at ₹{$formattedNew} for {$periodLabel} — unlock unlimited chat, verified contacts & priority matches!";
        }

        return $this->broadcastToFreeUsers($plan, $title, $message, [
            'new_price'    => (string) $newPrice,
            'old_price'    => (string) $oldPrice,
            'period_label' => $periodLabel,
        ]);
    }

    public static function findPrimaryPriceDrop(Plan $plan, array $oldPrices): ?array
    {
        foreach (self::PRICE_FIELDS as $field) {
            $oldVal = (float) ($oldPrices[$field] ?? 0);
            $newVal = (float) ($plan->{$field} ?? 0);
            if ($oldVal > 0 && $newVal > 0 && $newVal < $oldVal) {
                return ['field' => $field, 'old' => $oldVal, 'new' => $newVal];
            }
        }

        return null;
    }

    public static function findPrimaryPriceChange(Plan $plan, array $oldPrices, array $oldDaysPricing = []): ?array
    {
        foreach (self::PRICE_FIELDS as $field) {
            $oldVal = (float) ($oldPrices[$field] ?? 0);
            $newVal = (float) ($plan->{$field} ?? 0);
            if ($newVal > 0 && abs($newVal - $oldVal) > 0.001) {
                return ['field' => $field, 'old' => $oldVal, 'new' => $newVal];
            }
        }

        $oldDaysMap = [];
        foreach ($oldDaysPricing as $item) {
            if (isset($item['days'])) {
                $oldDaysMap[(int) $item['days']] = (float) ($item['price'] ?? 0);
            }
        }

        foreach ($plan->getDaysOptions() as $opt) {
            $oldVal = $oldDaysMap[$opt['days']] ?? 0.0;
            $newVal = $opt['price'];
            if ($newVal > 0 && abs($newVal - $oldVal) > 0.001) {
                return ['field' => $opt['cycle'], 'old' => $oldVal, 'new' => $newVal];
            }
        }

        return null;
    }

    protected function broadcastToFreeUsers(Plan $plan, string $title, string $message, array $extraData = []): int
    {
        $link = route('membership');
        $pushData = array_merge([
            'type'      => 'subscription',
            'plan_id'   => $plan->id,
            'plan_slug' => $plan->slug,
            'plan_name' => $plan->name,
            'screen'    => 'SubscriptionScreen',
        ], $extraData);

        return FirebaseNotificationService::broadcastToUsers(
            $this->freeUsersQuery(),
            'subscription',
            $title,
            $message,
            null,
            $link,
            $pushData
        );
    }

    /**
     * Target strictly active Free / Non-Subscribed / Expired-plan users
     * matching User::hasActiveSubscription() eligibility semantics.
     */
    protected function freeUsersQuery(): Builder
    {
        return User::query()
            ->where('role', 'user')
            ->where('is_active', true)
            ->where('is_fake', false)
            ->whereIn('status', ['active', 'approved'])
            ->whereDoesntHave('subscriptions', function ($q) {
                $q->where('status', 'active')
                    ->where(function ($exp) {
                        $exp->whereNull('expires_at')->orWhere('expires_at', '>', now());
                    })
                    ->where(function ($paid) {
                        $paid->where('amount', '>', 0)
                            ->orWhereNotIn(
                                DB::raw("LOWER(COALESCE(NULLIF(plan, ''), plan_name, ''))"),
                                ['', 'free', 'basic', 'free plan', 'free member']
                            );
                    });
            })
            ->where(function ($q) {
                // Users with expired paid history are always eligible even if profile.is_premium is stale
                $q->whereHas('subscriptions', function ($sub) {
                    $sub->where('amount', '>', 0)
                        ->orWhereNotIn(
                            DB::raw("LOWER(COALESCE(NULLIF(plan, ''), plan_name, ''))"),
                            ['', 'free', 'basic', 'free plan', 'free member']
                        );
                })
                ->orWhereDoesntHave('profile')
                ->orWhereHas('profile', fn ($pq) => $pq->where('is_premium', false)->orWhereNull('is_premium'));
            });
    }
}
