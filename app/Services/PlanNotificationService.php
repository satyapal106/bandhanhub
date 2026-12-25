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

        return empty($positive) ? 0.0 : min($positive);
    }

    /**
     * Dispatch notification to Free / Non-Subscribed users whenever an active visible plan's pricing is updated.
     */
    public static function dispatchForPriceChange(Plan $plan, array $oldPrices): void
    {
        if (!$plan->is_active || !$plan->is_visible) {
            return;
        }

        $change = self::findPrimaryPriceChange($plan, $oldPrices);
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

        $periodLabel = match ($field) {
            'monthly_price'     => '1 month',
            'quarterly_price'   => '3 months',
            'half_yearly_price' => '6 months',
            'yearly_price'      => '1 year',
            'lifetime_price'    => 'lifetime',
            default             => '1 month',
        };

        $formattedNew = number_format($newPrice, 0);
        $isDrop = $oldPrice > 0 && $newPrice < $oldPrice;
        $title = $isDrop
            ? "Special Offer: {$plan->name} Plan 🎉"
            : "Subscription Offer: {$plan->name} Plan 👑";
        $message = "Bandhan Hub {$plan->name} subscription is now available at ₹{$formattedNew} for {$periodLabel} — check out the offer!";

        return $this->broadcastToFreeUsers($plan, $title, $message);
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

    public static function findPrimaryPriceChange(Plan $plan, array $oldPrices): ?array
    {
        foreach (self::PRICE_FIELDS as $field) {
            $oldVal = (float) ($oldPrices[$field] ?? 0);
            $newVal = (float) ($plan->{$field} ?? 0);
            if ($newVal > 0 && abs($newVal - $oldVal) > 0.001) {
                return ['field' => $field, 'old' => $oldVal, 'new' => $newVal];
            }
        }

        return null;
    }

    protected function broadcastToFreeUsers(Plan $plan, string $title, string $message): int
    {
        $link = route('membership');
        $pushData = [
            'type'      => 'subscription',
            'plan_id'   => $plan->id,
            'plan_slug' => $plan->slug,
            'screen'    => 'SubscriptionScreen',
        ];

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
     * Target strictly active Free / Non-Subscribed / Expired-plan users.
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
                            ->orWhereNotIn(DB::raw('LOWER(COALESCE(plan, ""))'), ['free', 'basic']);
                    });
            })
            ->where(function ($q) {
                $q->whereDoesntHave('profile')
                    ->orWhereHas('profile', fn ($pq) => $pq->where('is_premium', false)->orWhereNull('is_premium'));
            });
    }
}
