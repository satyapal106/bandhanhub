<?php

namespace App\Services;

use App\Models\Plan;
use App\Models\Referral;
use App\Models\SiteSetting;
use App\Models\Subscription;
use App\Models\User;
use App\Models\UserNotification;
use Illuminate\Support\Facades\DB;

class ReferralService
{
    public function ensureUserReferralCode(User $user): string
    {
        if (!empty($user->referral_code)) {
            return $user->referral_code;
        }

        $code = User::generateUniqueReferralCode();
        $user->forceFill(['referral_code' => $code])->save();

        return $code;
    }

    public function normalizeCode(?string $code): string
    {
        return strtoupper(trim((string) $code));
    }

    public function resolveReferrerByCode(?string $code): ?User
    {
        $normalized = $this->normalizeCode($code);
        if ($normalized === '') {
            return null;
        }

        $user = User::where('referral_code', $normalized)
            ->where('is_active', true)
            ->where('is_fake', false)
            ->whereNull('deleted_at')
            ->first();

        if (!$user) {
            return null;
        }

        $statusStr = strtolower(is_string($user->status) ? $user->status : ($user->status?->value ?? 'active'));
        if (!in_array($statusStr, ['active', 'approved'], true)) {
            return null;
        }

        return $user;
    }

    /**
     * Bind a referral relationship when a new user registers and immediately evaluate triggers.
     */
    public function registerReferral(User $newUser, ?string $referralCode, array $context = []): ?Referral
    {
        $settings = SiteSetting::getReferralSettings();
        if (!$settings['is_enabled']) {
            return null;
        }

        $normalized = $this->normalizeCode($referralCode);
        if ($normalized === '') {
            return null;
        }

        if ($newUser->referred_by_user_id !== null || Referral::where('referred_user_id', $newUser->id)->exists()) {
            return null;
        }

        $referrer = $this->resolveReferrerByCode($normalized);
        if (!$referrer || (int) $referrer->id === (int) $newUser->id) {
            return null;
        }

        // Prevent same-email or same-phone self-referrals
        if (strtolower((string) $referrer->email) === strtolower((string) $newUser->email)) {
            return null;
        }

        $referrerPhone = User::normalizePhoneValue($referrer->phone);
        $newPhone = User::normalizePhoneValue($newUser->phone);
        if ($referrerPhone !== '' && $referrerPhone === $newPhone) {
            return null;
        }

        $fingerprint = trim((string) ($context['device_fingerprint'] ?? ''));
        if ($fingerprint !== '') {
            $deviceAlreadyClaimed = Referral::where('device_fingerprint', $fingerprint)
                ->where('status', '!=', Referral::STATUS_REJECTED)
                ->exists();
            if ($deviceAlreadyClaimed) {
                return null;
            }
        }

        $referral = DB::transaction(function () use ($newUser, $referrer, $normalized, $context, $fingerprint) {
            $newUser->forceFill([
                'referred_by_user_id' => $referrer->id,
                'referred_by_code'    => $normalized,
            ])->save();

            return Referral::create([
                'referrer_id'        => $referrer->id,
                'referred_user_id'   => $newUser->id,
                'referral_code'      => $normalized,
                'status'             => Referral::STATUS_PENDING,
                'device_fingerprint' => $fingerprint !== '' ? $fingerprint : null,
                'ip_address'         => $context['ip_address'] ?? null,
                'meta'               => array_filter([
                    'source' => $context['source'] ?? 'registration',
                ]),
            ]);
        });

        return $this->evaluateTriggersForUser($newUser->fresh(), 'signup') ?? $referral;
    }

    /**
     * Allow an existing user (newly joined) to apply a referral code post-signup.
     *
     * @return array{ok: bool, message: string, referral: ?Referral}
     */
    public function applyReferralCodePostSignup(User $user, string $code, array $context = []): array
    {
        $settings = SiteSetting::getReferralSettings();
        if (!$settings['is_enabled']) {
            return ['ok' => false, 'message' => 'Referral program is currently disabled.', 'referral' => null];
        }

        if ($user->referred_by_user_id !== null || Referral::where('referred_user_id', $user->id)->exists()) {
            return ['ok' => false, 'message' => 'You have already used a referral code.', 'referral' => null];
        }

        if ($user->created_at && $user->created_at->lt(now()->subDays(7))) {
            return ['ok' => false, 'message' => 'Referral code can only be applied within 7 days of registration.', 'referral' => null];
        }

        $normalized = $this->normalizeCode($code);
        if ($normalized === $this->normalizeCode($user->referral_code)) {
            return ['ok' => false, 'message' => 'You cannot use your own referral code.', 'referral' => null];
        }

        $referrer = $this->resolveReferrerByCode($normalized);
        if (!$referrer) {
            return ['ok' => false, 'message' => 'Invalid or inactive referral code.', 'referral' => null];
        }

        $fingerprint = trim((string) ($context['device_fingerprint'] ?? ''));
        if ($fingerprint !== '' && Referral::where('device_fingerprint', $fingerprint)->where('status', '!=', Referral::STATUS_REJECTED)->exists()) {
            return ['ok' => false, 'message' => 'A referral reward has already been claimed on this device.', 'referral' => null];
        }

        $referral = $this->registerReferral($user, $normalized, array_merge($context, ['source' => 'post_signup_api']));
        if (!$referral) {
            return ['ok' => false, 'message' => 'Unable to apply referral code.', 'referral' => null];
        }

        return [
            'ok'       => true,
            'message'  => 'Referral code applied successfully!',
            'referral' => $referral->fresh(),
        ];
    }

    /**
     * Evaluate friend & referrer reward triggers for a referred user.
     */
    public function evaluateTriggersForUser(User $user, string $event = 'auto'): ?Referral
    {
        $settings = SiteSetting::getReferralSettings();
        if (!$settings['is_enabled']) {
            return null;
        }

        return DB::transaction(function () use ($user, $settings) {
            $referral = Referral::where('referred_user_id', $user->id)->lockForUpdate()->first();
            if (!$referral || $referral->status === Referral::STATUS_REJECTED || $referral->status === Referral::STATUS_COMPLETED) {
                return $referral;
            }

            $freshUser = User::with(['profile', 'photos'])->find($user->id);
            if (!$freshUser || $freshUser->trashed() || !$freshUser->is_active || $freshUser->is_fake) {
                return $referral;
            }

            $rewardMode = $settings['reward_mode'];
            $friendDays = (int) $settings['friend_reward_days'];
            $referrerDays = (int) $settings['referrer_reward_days'];

            // 1. Evaluate Friend Reward
            if (
                in_array($rewardMode, ['both', 'friend_only'], true)
                && $referral->friend_rewarded_at === null
                && $friendDays > 0
                && $this->meetsTrigger($freshUser, $settings['friend_trigger'], $settings)
            ) {
                $friendSub = $this->grantTrialDays(
                    $freshUser,
                    $friendDays,
                    $settings,
                    'friend',
                    $referral
                );

                $referral->friend_rewarded_at = now();
                $referral->friend_reward_days = $friendDays;
                $referral->friend_subscription_id = $friendSub->id;
            }

            // 2. Evaluate Referrer Reward
            if (
                in_array($rewardMode, ['both', 'referrer_only'], true)
                && $referral->referrer_rewarded_at === null
                && $referrerDays > 0
                && $this->meetsTrigger($freshUser, $settings['referrer_trigger'], $settings)
            ) {
                $referrer = User::find($referral->referrer_id);
                if ($this->isReferrerEligibleForReward($referrer, $settings)) {
                    $refSub = $this->grantTrialDays(
                        $referrer,
                        $referrerDays,
                        $settings,
                        'referrer',
                        $referral
                    );

                    $referral->referrer_rewarded_at = now();
                    $referral->referrer_reward_days = $referrerDays;
                    $referral->referrer_subscription_id = $refSub->id;
                    $referral->qualification_reason = $settings['referrer_trigger'];
                }
            }

            $referral->status = $this->computeStatus($referral, $settings);
            $referral->save();

            return $referral;
        });
    }

    /**
     * Admin manual approval to grant any pending referral rewards immediately.
     */
    public function forceApproveReferral(Referral $referral, User $actor): Referral
    {
        $settings = SiteSetting::getReferralSettings();

        return DB::transaction(function () use ($referral, $actor, $settings) {
            $locked = Referral::where('id', $referral->id)->lockForUpdate()->firstOrFail();
            $rewardMode = $settings['reward_mode'];
            $friendDays = (int) $settings['friend_reward_days'];
            $referrerDays = (int) $settings['referrer_reward_days'];

            $friend = User::find($locked->referred_user_id);
            $referrer = User::find($locked->referrer_id);

            if (in_array($rewardMode, ['both', 'friend_only'], true) && $locked->friend_rewarded_at === null && $friendDays > 0 && $friend) {
                $friendSub = $this->grantTrialDays($friend, $friendDays, $settings, 'friend', $locked);
                $locked->friend_rewarded_at = now();
                $locked->friend_reward_days = $friendDays;
                $locked->friend_subscription_id = $friendSub->id;
            }

            if (in_array($rewardMode, ['both', 'referrer_only'], true) && $locked->referrer_rewarded_at === null && $referrerDays > 0 && $referrer) {
                $refSub = $this->grantTrialDays($referrer, $referrerDays, $settings, 'referrer', $locked);
                $locked->referrer_rewarded_at = now();
                $locked->referrer_reward_days = $referrerDays;
                $locked->referrer_subscription_id = $refSub->id;
            }

            $locked->qualification_reason = 'manual_admin_approved';
            $locked->rejection_reason = null;
            $locked->status = $this->computeStatus($locked, $settings);
            $locked->save();

            activity()
                ->performedOn($locked)
                ->causedBy($actor)
                ->log("Manually approved referral #{$locked->id}");

            return $locked;
        });
    }

    public function rejectReferral(Referral $referral, User $actor, ?string $reason = null): Referral
    {
        $referral->update([
            'status'           => Referral::STATUS_REJECTED,
            'rejection_reason' => $reason ?: 'Rejected by administrator',
        ]);

        activity()
            ->performedOn($referral)
            ->causedBy($actor)
            ->withProperties(['reason' => $referral->rejection_reason])
            ->log("Rejected referral #{$referral->id}");

        return $referral->fresh();
    }

    /**
     * Grant N days of trial access (extends existing active subscription or creates a new active days-wise subscription).
     */
    public function grantTrialDays(User $targetUser, int $days, array $settings, string $role, ?Referral $referral = null): Subscription
    {
        return DB::transaction(function () use ($targetUser, $days, $settings, $role, $referral) {
            $lockedUser = User::with('profile')->where('id', $targetUser->id)->lockForUpdate()->firstOrFail();

            $activeSub = Subscription::where('user_id', $lockedUser->id)
                ->where('status', 'active')
                ->where('expires_at', '>', now())
                ->lockForUpdate()
                ->latest('expires_at')
                ->first();

            $isExtendableActive = $activeSub && (
                (float) $activeSub->amount > 0
                || !in_array(strtolower((string) ($activeSub->plan ?: $activeSub->plan_name)), ['', 'free', 'basic', 'free plan', 'free member'], true)
            );

            if ($isExtendableActive) {
                $newExpiry = ($activeSub->expires_at ?? now())->copy()->addDays($days);
                $newDuration = (int) ($activeSub->duration_days ?? 0) + $days;

                $activeSub->update([
                    'duration_days'     => $newDuration,
                    'expires_at'        => $newExpiry,
                    'next_billing_date' => $newExpiry,
                ]);

                $subscription = $activeSub->fresh();
            } else {
                // Expire any lingering free-tier active rows
                Subscription::where('user_id', $lockedUser->id)
                    ->where('status', 'active')
                    ->update(['status' => 'expired']);

                $trialPlan = $this->resolveTrialPlan($settings);
                $planSlug = $trialPlan ? $trialPlan->slug : 'referral-trial';
                if (in_array(strtolower($planSlug), ['', 'free', 'basic'], true)) {
                    $planSlug = 'referral-trial';
                }

                $planName = $trialPlan ? ($trialPlan->name . ' (Referral Trial)') : 'Referral Free Trial';
                $features = $trialPlan?->features ?? [
                    'view_contact'     => ['enabled' => true, 'limit' => 5, 'unlimited' => false],
                    'send_interest'    => ['enabled' => true, 'limit' => 15, 'unlimited' => false],
                    'chat'             => ['enabled' => true, 'limit' => 0, 'unlimited' => true],
                    'whatsapp'         => ['enabled' => true, 'limit' => 0, 'unlimited' => true],
                    'hide_details'     => ['enabled' => false, 'limit' => 0, 'unlimited' => false],
                    'profile_boost'    => ['enabled' => false, 'limit' => 0, 'unlimited' => false],
                    'featured_profile' => ['enabled' => false, 'limit' => 0, 'unlimited' => false],
                    'trusted_badge'    => ['enabled' => false, 'limit' => 0, 'unlimited' => false],
                    'priority_search'  => ['enabled' => false, 'limit' => 0, 'unlimited' => false],
                    'premium_badge'    => ['enabled' => false, 'limit' => 0, 'unlimited' => false],
                ];

                $subscription = Subscription::create([
                    'user_id'           => $lockedUser->id,
                    'plan_id'           => $trialPlan?->id,
                    'plan_name'         => $planName,
                    'plan_version'      => $trialPlan?->version ?? 'V1',
                    'plan'              => $planSlug,
                    'amount'            => 0,
                    'amount_paise'      => 0,
                    'currency'          => 'INR',
                    'billing_cycle'     => 'days_' . $days,
                    'duration_days'     => $days,
                    'features_snapshot' => $features,
                    'status'            => 'active',
                    'payment_status'    => 'paid',
                    'payment_gateway'   => 'referral',
                    'payment_method'    => 'Referral Reward',
                    'payment_mode'      => 'REFERRAL',
                    'gateway_order_id'  => 'REF_' . strtoupper($role) . '_' . ($referral?->id ?? '0') . '_' . time(),
                    'starts_at'         => now(),
                    'expires_at'        => now()->addDays($days),
                    'auto_renew'        => false,
                    'next_billing_date' => now()->addDays($days),
                ]);

                $lockedUser->profile?->update([
                    'is_premium'      => true,
                    'membership_type' => $planSlug,
                ]);
            }

            $dayLabel = $days . ' ' . ($days === 1 ? 'Day' : 'Days');
            $title = "🎁 {$dayLabel} Free Trial Unlocked!";
            $message = $role === 'friend'
                ? "Welcome to BandhanHub! Your referral code unlocked a {$dayLabel} Free Premium Trial. Start connecting with matches now!"
                : "Congrats! Your referral qualified and you received +{$dayLabel} Free Premium Trial on your account.";

            try {
                UserNotification::send(
                    $lockedUser->id,
                    'subscription',
                    $title,
                    $message,
                    null,
                    route('subscription.index'),
                    [
                        'type'        => 'referral_reward',
                        'reward_days' => (string) $days,
                        'role'        => $role,
                    ]
                );
            } catch (\Throwable $e) {
                // Non-critical notification failure should not roll back reward
            }

            activity()
                ->performedOn($lockedUser)
                ->withProperties([
                    'referral_id'     => $referral?->id,
                    'role'            => $role,
                    'days_granted'    => $days,
                    'subscription_id' => $subscription->id,
                ])
                ->log("Granted {$dayLabel} referral trial ({$role})");

            return $subscription;
        });
    }

    /**
     * Build referral dashboard summary for a user (used by API and Web).
     */
    public function getUserReferralSummary(User $user): array
    {
        $code = $this->ensureUserReferralCode($user);
        $settings = SiteSetting::getReferralSettings();
        $playStoreUrl = !empty($settings['play_store_url'])
            ? trim((string) $settings['play_store_url'])
            : 'https://play.google.com/store/apps/details?id=com.bandhanhub';
        $webShareUrl = url('/r/' . $code);
        $shareUrl = $playStoreUrl;

        $shareMessage = str_replace(
            ['{code}', '{friend_days}', '{referrer_days}', '{link}', '{play_store_url}', '{web_link}'],
            [$code, (string) $settings['friend_reward_days'], (string) $settings['referrer_reward_days'], $shareUrl, $playStoreUrl, $webShareUrl],
            (string) $settings['share_message_template']
        );

        $referrals = Referral::with(['referredUser.profile', 'referredUser.photos'])
            ->where('referrer_id', $user->id)
            ->latest()
            ->get();

        $monthlyRewardedCount = $referrals
            ->filter(fn (Referral $r) => $r->referrer_rewarded_at && $r->referrer_rewarded_at->gte(now()->startOfMonth()))
            ->count();

        $monthlyCap = (int) $settings['monthly_referrer_cap'];

        $items = $referrals->map(function (Referral $r) use ($settings) {
            $friend = $r->referredUser;
            $completion = (int) ($friend?->profile?->profile_completion ?? 0);
            $hasPhoto = $friend ? (!empty($friend->profile_photo) || $friend->photos->isNotEmpty()) : false;

            return [
                'id'                   => $r->id,
                'referred_user_id'     => $r->referred_user_id,
                'friend_name'          => $friend?->name ?? 'Member',
                'friend_photo_url'     => $friend?->photo_url,
                'status'               => $r->status,
                'friend_reward_days'   => (int) $r->friend_reward_days,
                'friend_rewarded_at'   => $r->friend_rewarded_at?->toIso8601String(),
                'referrer_reward_days' => (int) $r->referrer_reward_days,
                'referrer_rewarded_at' => $r->referrer_rewarded_at?->toIso8601String(),
                'joined_at'            => $r->created_at?->toIso8601String(),
                'qualification'        => [
                    'phone_verified'       => (bool) ($friend?->phone_verified ?? false),
                    'has_photo'            => $hasPhoto,
                    'profile_completion'   => $completion,
                    'min_completion'       => (int) $settings['min_profile_completion'],
                    'is_verified_profile'  => (bool) ($friend?->is_verified_profile ?? false),
                ],
            ];
        })->values();

        return [
            'referral_code'  => $code,
            'play_store_url' => $playStoreUrl,
            'web_share_url'  => $webShareUrl,
            'share_url'      => $shareUrl,
            'share_message'  => $shareMessage,
            'program'       => [
                'is_enabled'               => (bool) $settings['is_enabled'],
                'reward_mode'              => $settings['reward_mode'],
                'referrer_reward_days'     => (int) $settings['referrer_reward_days'],
                'friend_reward_days'       => (int) $settings['friend_reward_days'],
                'friend_trigger'           => $settings['friend_trigger'],
                'referrer_trigger'         => $settings['referrer_trigger'],
                'min_profile_completion'   => (int) $settings['min_profile_completion'],
                'require_photo_for_reward' => (bool) $settings['require_photo_for_reward'],
                'monthly_referrer_cap'     => $monthlyCap,
            ],
            'stats' => [
                'total_invited'          => $referrals->count(),
                'pending_count'          => $referrals->where('status', Referral::STATUS_PENDING)->count()
                    + $referrals->where('status', Referral::STATUS_FRIEND_REWARDED)->count(),
                'rewarded_count'         => $referrals->whereNotNull('referrer_rewarded_at')->count(),
                'rejected_count'         => $referrals->where('status', Referral::STATUS_REJECTED)->count(),
                'total_days_earned'      => (int) $referrals->sum('referrer_reward_days'),
                'monthly_rewarded_count' => $monthlyRewardedCount,
                'monthly_remaining'      => $monthlyCap > 0 ? max(0, $monthlyCap - $monthlyRewardedCount) : null,
            ],
            'referrals' => $items,
        ];
    }

    protected function meetsTrigger(User $user, string $trigger, array $settings): bool
    {
        return match ($trigger) {
            'signup'           => true,
            'signup_otp'       => (bool) $user->phone_verified,
            'profile_complete' => $this->meetsProfileCompleteTrigger($user, $settings),
            'admin_verified'   => (bool) $user->is_verified_profile,
            default            => false,
        };
    }

    protected function meetsProfileCompleteTrigger(User $user, array $settings): bool
    {
        $completion = (int) ($user->profile?->profile_completion ?? 0);
        if ($completion < (int) $settings['min_profile_completion']) {
            return false;
        }

        if (!empty($settings['require_photo_for_reward'])) {
            $hasPhoto = !empty($user->profile_photo) || $user->photos()->exists();
            if (!$hasPhoto) {
                return false;
            }
        }

        return true;
    }

    protected function isReferrerEligibleForReward(?User $referrer, array $settings): bool
    {
        if (!$referrer || $referrer->trashed() || !$referrer->is_active || $referrer->is_fake) {
            return false;
        }

        $statusStr = strtolower(is_string($referrer->status) ? $referrer->status : ($referrer->status?->value ?? 'active'));
        if (!in_array($statusStr, ['active', 'approved'], true)) {
            return false;
        }

        $cap = (int) $settings['monthly_referrer_cap'];
        if ($cap > 0) {
            $monthlyCount = Referral::where('referrer_id', $referrer->id)
                ->whereNotNull('referrer_rewarded_at')
                ->where('referrer_rewarded_at', '>=', now()->startOfMonth())
                ->count();
            if ($monthlyCount >= $cap) {
                return false;
            }
        }

        return true;
    }

    protected function computeStatus(Referral $referral, array $settings): string
    {
        $mode = $settings['reward_mode'];
        $friendRequired = in_array($mode, ['both', 'friend_only'], true) && (int) $settings['friend_reward_days'] > 0;
        $referrerRequired = in_array($mode, ['both', 'referrer_only'], true) && (int) $settings['referrer_reward_days'] > 0;

        $friendDone = !$friendRequired || $referral->friend_rewarded_at !== null;
        $referrerDone = !$referrerRequired || $referral->referrer_rewarded_at !== null;

        if ($friendDone && $referrerDone) {
            return Referral::STATUS_COMPLETED;
        }
        if ($referral->referrer_rewarded_at !== null) {
            return Referral::STATUS_REFERRER_REWARDED;
        }
        if ($referral->friend_rewarded_at !== null) {
            return Referral::STATUS_FRIEND_REWARDED;
        }

        return Referral::STATUS_PENDING;
    }

    protected function resolveTrialPlan(array $settings): ?Plan
    {
        if (!empty($settings['trial_plan_id'])) {
            $configured = Plan::find($settings['trial_plan_id']);
            if ($configured && !$configured->isFreePlan()) {
                return $configured;
            }
        }

        return Plan::where('is_active', true)
            ->orderBy('sort_order')
            ->get()
            ->first(fn (Plan $p) => !$p->isFreePlan());
    }
}
