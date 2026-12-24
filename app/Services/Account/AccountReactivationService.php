<?php

namespace App\Services\Account;

use App\Enums\UserStatus;
use App\Models\User;
use App\Services\OtpService;
use Illuminate\Support\Facades\DB;

class AccountReactivationService
{
    public function __construct(
        protected OtpService $otpService,
        protected ModerationRestrictionService $moderationService
    ) {}

    /**
     * Explicitly reactivate a temporarily deactivated account using an OTP-verified reactivation token.
     */
    public function reactivate(
        string $rawPhone,
        string $reactivationToken,
        ?string $challengeId = null,
        string $deviceName = 'mobile_app'
    ): array {
        $cleanPhone = $this->otpService->normalizePhone($rawPhone);

        if (strlen($cleanPhone) !== 10 || empty($reactivationToken)) {
            return [
                'ok'      => false,
                'status'  => 422,
                'message' => 'Valid mobile number and reactivation authorization are required.',
            ];
        }

        if ($this->moderationService->isPhoneBanned($cleanPhone)) {
            return [
                'ok'      => false,
                'status'  => 403,
                'code'    => 'ACCOUNT_BANNED',
                'message' => 'Access to this account is restricted due to policy violations. Please contact support.',
            ];
        }

        $challenge = $this->otpService->consumePurposeToken(
            $cleanPhone,
            'reactivation',
            $reactivationToken,
            $challengeId
        );

        if (!$challenge) {
            return [
                'ok'      => false,
                'status'  => 403,
                'message' => 'Reactivation session expired or invalid. Please verify OTP again.',
            ];
        }

        return DB::transaction(function () use ($cleanPhone, $deviceName) {
            $user = User::byActivePhone($cleanPhone)->lockForUpdate()->first();

            if (!$user) {
                return [
                    'ok'      => false,
                    'status'  => 404,
                    'message' => 'Account not found. Please register a new account.',
                ];
            }

            $rawStatus = strtolower(is_string($user->status) ? $user->status : ($user->status?->value ?? ''));

            if ($rawStatus === UserStatus::SUSPENDED->value) {
                return [
                    'ok'      => false,
                    'status'  => 403,
                    'code'    => 'ACCOUNT_SUSPENDED',
                    'message' => 'Your account has been suspended by administration. Please contact support.',
                ];
            }

            if ($rawStatus === UserStatus::BLOCKED->value) {
                return [
                    'ok'      => false,
                    'status'  => 403,
                    'code'    => 'ACCOUNT_BANNED',
                    'message' => 'Your account has been restricted due to policy violations. Please contact support.',
                ];
            }

            if ($rawStatus !== UserStatus::DEACTIVATED->value) {
                return [
                    'ok'      => false,
                    'status'  => 400,
                    'message' => 'This account is not awaiting reactivation.',
                ];
            }

            $user->update([
                'status'              => UserStatus::ACTIVE->value,
                'is_active'           => true,
                'deactivated_at'      => null,
                'deactivation_reason' => null,
                'phone_verified'      => true,
                'last_seen_at'        => now(),
            ]);

            $token = $user->createToken($deviceName)->plainTextToken;

            activity()
                ->performedOn($user)
                ->causedBy($user)
                ->withProperties([
                    'action'     => 'self_reactivate',
                    'old_status' => UserStatus::DEACTIVATED->value,
                    'new_status' => UserStatus::ACTIVE->value,
                    'reason'     => 'User confirmed account reactivation after OTP verification',
                ])
                ->log('User reactivated temporarily deactivated account');

            return [
                'ok'      => true,
                'status'  => 200,
                'user'    => $user->fresh(['profile', 'primaryPhoto', 'subscription', 'familyDetail', 'horoscopeDetail', 'partnerPreference']),
                'token'   => $token,
                'message' => 'Your account has been reactivated successfully.',
            ];
        });
    }
}
