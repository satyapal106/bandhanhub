<?php

namespace App\Services;

use App\Models\User;
use App\Models\Subscription;
use App\Models\SubscriptionPayment;
use Illuminate\Support\Facades\DB;

class SubscriptionService
{
    /**
     * Activate subscription for a user from a verified payment.
     */
    public function activateFromPayment(
        ?User $user, 
        Subscription $subscription, 
        string $paymentId, 
        ?string $orderId = null,
        array $paymentMetadata = []
    ): Subscription {
        return DB::transaction(function () use ($user, $subscription, $paymentId, $orderId, $paymentMetadata) {
            // Pessimistic locking on both user and subscription to prevent webhook reactivation of deleted accounts
            $targetUserId = $user?->id ?? $subscription->user_id;
            $lockedUser = $targetUserId ? User::withTrashed()->lockForUpdate()->find($targetUserId) : null;
            $lockedSub = Subscription::where('id', $subscription->id)->lockForUpdate()->first();
            if (!$lockedSub) {
                $lockedSub = $subscription;
            }

            $userStatusStr = strtolower((string) ($lockedUser?->status instanceof \BackedEnum
                ? $lockedUser->status->value
                : ($lockedUser?->status ?? 'deleted')));

            if (
                !$lockedUser
                || $lockedUser->trashed()
                || in_array($userStatusStr, ['deleted', 'deletion_pending', 'blocked', 'suspended'], true)
            ) {
                if ($lockedSub->status !== 'cancelled') {
                    $lockedSub->update([
                        'status'            => 'cancelled',
                        'auto_renew'        => false,
                        'next_billing_date' => null,
                    ]);
                }

                activity()
                    ->withProperties([
                        'subscription_id' => $lockedSub->id,
                        'user_id'         => $targetUserId,
                        'payment_id'      => $paymentId,
                        'user_status'     => $userStatusStr,
                    ])
                    ->log('Blocked subscription activation for deleted or restricted account');

                return $lockedSub;
            }

            $user = $lockedUser;

            // Concurrency Idempotency Guard: if already activated with this payment ID, return early
            if ($lockedSub->status === 'active' && $lockedSub->gateway_payment_id === $paymentId) {
                return $lockedSub;
            }

            // Expire any currently active subscriptions for the user
            Subscription::where('user_id', $user->id)
                ->where('status', 'active')
                ->where('id', '!=', $lockedSub->id)
                ->update(['status' => 'expired']);

            // Clean up any stale or orphaned pending checkouts for this user so only the paid entry remains
            Subscription::where('user_id', $user->id)
                ->where('id', '!=', $lockedSub->id)
                ->where('status', 'pending')
                ->delete();

            $days = (int) ($lockedSub->duration_days ?? 0);
            if ($days <= 0) {
                $plan = $lockedSub->subscriptionPlan
                    ?? ($lockedSub->plan ? \App\Models\Plan::where('slug', $lockedSub->plan)->first() : null);
                if ($plan && ($resolved = $plan->resolveBillingOption($lockedSub->billing_cycle))) {
                    $days = (int) $resolved['duration_days'];
                } elseif (preg_match('/^days_([1-9]\d*)$/', (string) $lockedSub->billing_cycle, $m)) {
                    $days = (int) $m[1];
                } else {
                    $days = \App\Models\Plan::STANDARD_CYCLE_DAYS[$lockedSub->billing_cycle] ?? 30;
                }
            }

            $startsAt = now();
            $expiresAt = $startsAt->copy()->addDays($days);

            $subUpdateData = [
                'status'             => 'active',
                'payment_status'     => 'paid',
                'duration_days'      => $days,
                'starts_at'          => $startsAt,
                'expires_at'         => $expiresAt,
                'next_billing_date'  => $expiresAt,
                'gateway_payment_id' => $paymentId,
                'gateway_order_id'   => $orderId ?? $lockedSub->gateway_order_id,
            ];

            if (!empty($paymentMetadata['payment_gateway'])) {
                $subUpdateData['payment_gateway'] = $paymentMetadata['payment_gateway'];
            }
            if (!empty($paymentMetadata['payment_method'])) {
                $subUpdateData['payment_method'] = $paymentMetadata['payment_method'];
            }
            if (!empty($paymentMetadata['payment_mode'])) {
                $subUpdateData['payment_mode'] = $paymentMetadata['payment_mode'];
            }
            if (!empty($paymentMetadata['bank_name'])) {
                $subUpdateData['bank_name'] = $paymentMetadata['bank_name'];
            }
            if (!empty($paymentMetadata['bank_txn_id'])) {
                $subUpdateData['bank_txn_id'] = $paymentMetadata['bank_txn_id'];
            }
            if (!empty($paymentMetadata['payment_details'])) {
                $subUpdateData['payment_details'] = $paymentMetadata['payment_details'];
            }

            $lockedSub->update($subUpdateData);

            // Persist payment ledger if not already recorded (guarded by unique transaction_id constraint)
            $amountPaise = $lockedSub->amount_paise ?? (int) round(((float) $lockedSub->amount) * 100);
            if ($amountPaise > 0 || $lockedSub->amount > 0) {
                $paymentRecord = SubscriptionPayment::firstOrCreate(
                    ['transaction_id' => $paymentId],
                    [
                        'subscription_id' => $lockedSub->id,
                        'price_paid'      => $lockedSub->amount,
                        'amount_paise'    => $amountPaise,
                        'currency'        => $lockedSub->currency ?? 'INR',
                        'subtotal'        => $lockedSub->amount,
                        'discount'        => 0,
                        'tax'             => 0,
                        'grand_total'     => $lockedSub->amount,
                        'payment_gateway' => $paymentMetadata['payment_gateway'] ?? ($lockedSub->payment_gateway ?? 'paytm'),
                        'payment_method'  => $paymentMetadata['payment_method'] ?? ($lockedSub->payment_method ?? null),
                        'payment_mode'    => $paymentMetadata['payment_mode'] ?? ($lockedSub->payment_mode ?? null),
                        'bank_name'       => $paymentMetadata['bank_name'] ?? ($lockedSub->bank_name ?? null),
                        'bank_txn_id'     => $paymentMetadata['bank_txn_id'] ?? ($lockedSub->bank_txn_id ?? null),
                        'payment_details' => $paymentMetadata['payment_details'] ?? ($lockedSub->payment_details ?? null),
                        'invoice_number'  => 'INV-' . date('Ymd') . '-' . str_pad($lockedSub->id, 5, '0', STR_PAD_LEFT),
                        'paid_at'         => now(),
                    ]
                );

                if (!$paymentRecord->wasRecentlyCreated && !empty($paymentMetadata['payment_method'])) {
                    $paymentRecord->update(array_filter([
                        'payment_method'  => $paymentMetadata['payment_method'],
                        'payment_mode'    => $paymentMetadata['payment_mode'] ?? null,
                        'bank_name'       => $paymentMetadata['bank_name'] ?? null,
                        'bank_txn_id'     => $paymentMetadata['bank_txn_id'] ?? null,
                        'payment_details' => $paymentMetadata['payment_details'] ?? null,
                    ]));
                }
            }

            // Update user profile entitlement flags
            $user->profile?->update([
                'is_premium'      => true,
                'membership_type' => $lockedSub->plan,
            ]);

            activity()
                ->performedOn($user)
                ->withProperties([
                    'subscription_id' => $lockedSub->id, 
                    'plan'            => $lockedSub->plan,
                    'payment_method'  => $lockedSub->payment_method,
                    'bank_name'       => $lockedSub->bank_name,
                ])
                ->log('Activated subscription via payment');

            app(\App\Services\EmailNotificationService::class)->sendSubscriptionSuccess($user, $lockedSub);

            return $lockedSub;
        });
    }

    /**
     * Manually activate plan for local test environment.
     */
    public function activateManualTest(User $user, string $planSlug, string $billingCycle): Subscription
    {
        if (!app()->environment('local', 'testing')) {
            throw new \RuntimeException('Manual activation is restricted to local/testing environment.');
        }

        return DB::transaction(function () use ($user, $planSlug, $billingCycle) {
            $planRecord = \App\Models\Plan::where('slug', $planSlug)->first();
            $resolved = $planRecord?->resolveBillingOption($billingCycle);

            if ($resolved) {
                $billingCycle = $resolved['cycle'];
                $days = $resolved['duration_days'];
                $amount = $resolved['amount'];
            } else {
                $months = ['monthly' => 1, 'quarterly' => 3, 'yearly' => 12, 'half_yearly' => 6, 'lifetime' => 1200][$billingCycle] ?? 1;
                $days = $months * 30;
                $pricing = Subscription::planPricing();
                $amount = $pricing[$planSlug][$billingCycle] ?? 0;
            }

            Subscription::where('user_id', $user->id)->where('status', 'active')->update(['status' => 'expired']);

            $sub = Subscription::create([
                'user_id'          => $user->id,
                'plan_id'          => $planRecord?->id,
                'plan_name'        => $planRecord ? $planRecord->name : ucfirst($planSlug),
                'plan_version'     => $planRecord ? ($planRecord->version ?? 'V1') : 'V1',
                'plan'             => $planSlug,
                'amount'           => $amount,
                'currency'         => 'INR',
                'billing_cycle'    => $billingCycle,
                'duration_days'    => $days,
                'features_snapshot'=> $planRecord ? $planRecord->features : null,
                'status'           => 'active',
                'payment_status'   => 'paid',
                'payment_gateway'  => 'manual_test',
                'payment_method'   => 'Manual Test',
                'payment_mode'     => 'TEST',
                'starts_at'        => now(),
                'expires_at'       => now()->addDays($days),
                'next_billing_date'=> now()->addDays($days),
            ]);

            if ($amount > 0 || $planRecord) {
                SubscriptionPayment::create([
                    'subscription_id' => $sub->id,
                    'price_paid'      => $amount,
                    'currency'        => 'INR',
                    'subtotal'        => $amount,
                    'discount'        => 0,
                    'tax'             => 0,
                    'grand_total'     => $amount,
                    'payment_gateway' => 'manual_test',
                    'payment_method'  => 'Manual Test',
                    'payment_mode'    => 'TEST',
                    'transaction_id'  => 'TEST_' . time() . '_' . $sub->id,
                    'invoice_number'  => 'INV-' . date('Ymd') . '-' . str_pad($sub->id, 5, '0', STR_PAD_LEFT),
                    'paid_at'         => now(),
                ]);
            }

            $user->profile?->update([
                'is_premium'      => true,
                'membership_type' => $planSlug,
            ]);

            return $sub;
        });
    }
}
