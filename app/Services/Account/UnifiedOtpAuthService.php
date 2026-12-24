<?php

namespace App\Services\Account;

use App\Enums\AuthNextAction;
use App\Enums\UserStatus;
use App\Models\User;
use App\Services\OtpService;
use Illuminate\Http\Request;

class UnifiedOtpAuthService
{
    public function __construct(
        protected OtpService $otpService,
        protected ModerationRestrictionService $moderationService
    ) {}

    /**
     * Send unified OTP without revealing account existence or status prior to verification.
     */
    public function sendOtp(string $rawPhone, ?string $ip = null, ?string $userAgent = null, string $purpose = 'unified_auth'): array
    {
        $cleanPhone = $this->otpService->normalizePhone($rawPhone);
        if (strlen($cleanPhone) !== 10) {
            return [
                'ok'      => false,
                'status'  => 422,
                'message' => 'Please enter a valid 10-digit mobile number.',
            ];
        }

        // Look up live user purely internally for SMS metadata; never expose status before OTP verify
        $liveUser = User::byActivePhone($cleanPhone)->first();

        $issued = $this->otpService->issueChallenge(
            $cleanPhone,
            $purpose,
            $liveUser,
            $ip,
            $userAgent
        );

        if (!$issued['ok']) {
            return $issued;
        }

        return [
            'ok'                      => true,
            'status'                  => 200,
            'challenge_id'            => $issued['challenge_id'],
            'phone'                   => $issued['phone'],
            'purpose'                 => $purpose,
            'expires_in_seconds'      => $issued['expires_in_seconds'],
            'expires_in_minutes'      => $issued['expires_in_minutes'],
            'resend_cooldown_seconds' => $issued['resend_cooldown_seconds'],
            'sms_status'              => $issued['sms_status'],
            'message'                 => 'OTP sent successfully.',
        ];
    }

    /**
     * Verify OTP, resolve account lifecycle state, and determine standardized next action.
     */
    public function verifyOtpAndResolveAction(
        string $rawPhone,
        string $otp,
        ?string $challengeId = null,
        string $purpose = 'unified_auth',
        string $deviceName = 'mobile_app',
        bool $issueSanctumToken = true
    ): array {
        $cleanPhone = $this->otpService->normalizePhone($rawPhone);

        $verified = $this->otpService->verifyChallenge($cleanPhone, $otp, $purpose, $challengeId);
        if (!$verified['ok']) {
            return $verified;
        }

        /** @var \App\Models\OtpChallenge $challenge */
        $challenge = $verified['challenge'];

        // 1. Administrative ban protection applies across deleted/re-registered accounts
        if ($this->moderationService->isPhoneBanned($cleanPhone)) {
            return [
                'ok'          => false,
                'status'      => 403,
                'next_action' => AuthNextAction::ACCOUNT_BANNED->value,
                'message'     => 'Your account access is restricted due to policy violations. Please contact support.',
            ];
        }

        // 2. Inspect live non-deleted user bound to active_phone
        $user = User::byActivePhone($cleanPhone)
            ->with(['profile', 'primaryPhoto', 'subscription', 'familyDetail', 'horoscopeDetail', 'partnerPreference'])
            ->first();

        // New number OR previously permanently deleted account (active_phone was released)
        if (!$user) {
            $regToken = $this->otpService->issuePurposeToken($challenge, 'registration');

            return [
                'ok'                 => true,
                'status'             => 200,
                'next_action'        => AuthNextAction::START_REGISTRATION->value,
                'is_registered'      => false,
                'phone'              => $cleanPhone,
                'challenge_id'       => $challenge->challenge_id,
                'registration_token' => $regToken,
                'verification_token' => $regToken,
                'registration_step'  => 0,
                'message'            => 'Mobile number verified. Proceed to registration.',
            ];
        }

        $statusStr = strtolower(is_string($user->status) ? $user->status : ($user->status?->value ?? 'active'));

        // 3. Admin Banned
        if ($statusStr === UserStatus::BLOCKED->value) {
            return [
                'ok'          => false,
                'status'      => 403,
                'next_action' => AuthNextAction::ACCOUNT_BANNED->value,
                'message'     => 'Your account has been banned due to policy violations. Please contact support.',
            ];
        }

        // 4. Admin Suspended
        if ($statusStr === UserStatus::SUSPENDED->value) {
            return [
                'ok'          => false,
                'status'      => 403,
                'next_action' => AuthNextAction::ACCOUNT_SUSPENDED->value,
                'message'     => 'Your account has been suspended. Please contact support.',
            ];
        }

        // 5. Deletion Pending
        if ($statusStr === UserStatus::DELETION_PENDING->value) {
            return [
                'ok'          => false,
                'status'      => 403,
                'next_action' => AuthNextAction::ACCOUNT_DELETION_PENDING->value,
                'message'     => 'Your account deletion request is currently being processed.',
            ];
        }

        // 6. Temporarily Deactivated -> explicit confirmation required (no auto-reactivation!)
        if ($statusStr === UserStatus::DEACTIVATED->value) {
            $reactivationToken = $this->otpService->issuePurposeToken($challenge, 'reactivation');

            return [
                'ok'                 => true,
                'status'             => 200,
                'next_action'        => AuthNextAction::REACTIVATION_REQUIRED->value,
                'is_registered'      => true,
                'phone'              => $cleanPhone,
                'challenge_id'       => $challenge->challenge_id,
                'reactivation_token' => $reactivationToken,
                'message'            => 'Your account is currently deactivated. Would you like to reactivate your account?',
            ];
        }

        // 7. Incomplete Registration -> resume from last valid step (never misclassify active accounts!)
        if ($statusStr === UserStatus::INCOMPLETE->value || ($statusStr === UserStatus::PENDING_VERIFICATION->value && $user->registration_completed_at === null && !$user->profile)) {
            $resumeToken = $this->otpService->issuePurposeToken($challenge, 'resume_registration');

            return [
                'ok'                 => true,
                'status'             => 200,
                'next_action'        => AuthNextAction::RESUME_REGISTRATION->value,
                'is_registered'      => true,
                'phone'              => $cleanPhone,
                'challenge_id'       => $challenge->challenge_id,
                'resume_token'       => $resumeToken,
                'registration_token' => $resumeToken,
                'verification_token' => $resumeToken,
                'registration_step'  => (int) ($user->registration_step ?? 1),
                'user_id'            => $user->id,
                'message'            => 'Please complete your pending registration.',
            ];
        }

        // 8. Inactive / Rejected fallback
        if (!$user->isOperable()) {
            return [
                'ok'          => false,
                'status'      => 403,
                'next_action' => AuthNextAction::ACCOUNT_SUSPENDED->value,
                'message'     => 'Your account cannot be accessed right now. Please contact support.',
            ];
        }

        // 9. Active Account -> issue token/session
        $user->update([
            'otp'            => null,
            'otp_expires_at' => null,
            'phone_verified' => true,
            'last_seen_at'   => now(),
        ]);

        $token = $issueSanctumToken ? $user->createToken($deviceName)->plainTextToken : null;

        return [
            'ok'            => true,
            'status'        => 200,
            'next_action'   => AuthNextAction::LOGIN_SUCCESS->value,
            'is_registered' => true,
            'user'          => $user->fresh(['profile', 'primaryPhoto', 'subscription', 'familyDetail', 'horoscopeDetail', 'partnerPreference']),
            'token'         => $token,
            'token_type'    => 'Bearer',
            'message'       => 'Login successful.',
        ];
    }
}
