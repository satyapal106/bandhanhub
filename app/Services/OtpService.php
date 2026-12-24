<?php

namespace App\Services;

use App\Models\OtpChallenge;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class OtpService
{
    public const OTP_EXPIRY_MINUTES = 5;
    public const MAX_FAILED_ATTEMPTS = 5;
    public const RESEND_COOLDOWN_SECONDS = 60;
    public const VERIFICATION_PROOF_MINUTES = 30;

    public function __construct(
        protected SmsService $smsService
    ) {}

    /**
     * Normalize Indian mobile numbers to bare 10 digits.
     */
    public function normalizePhone(?string $raw): string
    {
        $clean = preg_replace('/[^0-9]/', '', (string) $raw);
        if (strlen($clean) === 12 && str_starts_with($clean, '91')) {
            $clean = substr($clean, 2);
        } elseif (strlen($clean) === 11 && str_starts_with($clean, '0')) {
            $clean = substr($clean, 1);
        }
        return $clean;
    }

    /**
     * Compute keyed HMAC-SHA256 hash binding OTP to challenge_id, normalized phone, and purpose.
     */
    public function hashOtp(string $challengeId, string $phone, string $purpose, string $otp): string
    {
        return hash_hmac(
            'sha256',
            "{$challengeId}|{$phone}|{$purpose}|{$otp}",
            $this->hmacKey()
        );
    }

    /**
     * Compute keyed HMAC-SHA256 hash for a post-verification registration proof token.
     */
    public function hashVerificationToken(string $challengeId, string $phone, string $token): string
    {
        return hash_hmac(
            'sha256',
            "reg_proof|{$challengeId}|{$phone}|{$token}",
            $this->hmacKey()
        );
    }

    protected function hmacKey(): string
    {
        return (string) config('app.key');
    }

    /**
     * Issue a new OTP challenge, enforcing 60s resend cooldown and invalidating prior challenges.
     * Never returns the plaintext OTP in the return payload.
     */
    public function issueChallenge(
        string $rawPhone,
        string $purpose,
        ?User $user = null,
        ?string $ip = null,
        ?string $userAgent = null,
        bool $bindUser = false
    ): array {
        $phone = $this->normalizePhone($rawPhone);
        if (strlen($phone) !== 10) {
            return [
                'ok'      => false,
                'status'  => 422,
                'message' => 'Please enter a valid 10-digit mobile number.',
            ];
        }

        if ($bindUser && !$user) {
            return [
                'ok'      => false,
                'status'  => 401,
                'message' => 'Authenticated account is required for this verification challenge.',
            ];
        }

        // Enforce minimum 60-second resend cooldown for same phone + purpose
        $recent = OtpChallenge::where('phone', $phone)
            ->where('purpose', $purpose)
            ->where('resend_available_at', '>', now())
            ->orderByDesc('id')
            ->first();

        if ($recent) {
            $waitSeconds = max(1, (int) now()->diffInSeconds($recent->resend_available_at, false));
            return [
                'ok'          => false,
                'status'      => 429,
                'retry_after' => $waitSeconds,
                'message'     => "Please wait {$waitSeconds} seconds before requesting a new OTP.",
            ];
        }

        // Cryptographically secure 6-digit OTP
        $otp = (string) random_int(100000, 999999);
        $challengeId = (string) Str::uuid();
        $expiresAt = now()->addMinutes(self::OTP_EXPIRY_MINUTES);
        $resendAt = now()->addSeconds(self::RESEND_COOLDOWN_SECONDS);

        $challenge = DB::transaction(function () use ($phone, $purpose, $user, $challengeId, $otp, $expiresAt, $resendAt, $ip, $userAgent) {
            // Invalidate all previous unconsumed challenges for same phone + purpose
            OtpChallenge::where('phone', $phone)
                ->where('purpose', $purpose)
                ->whereNull('consumed_at')
                ->whereNull('invalidated_at')
                ->update(['invalidated_at' => now()]);

            // Ensure legacy plaintext OTP columns on users are never retained
            if ($user) {
                $user->forceFill([
                    'otp'            => null,
                    'otp_expires_at' => null,
                ])->save();
            }

            return OtpChallenge::create([
                'challenge_id'        => $challengeId,
                'phone'               => $phone,
                'purpose'             => $purpose,
                'user_id'             => $user?->id,
                'otp_hash'            => $this->hashOtp($challengeId, $phone, $purpose, $otp),
                'attempts'            => 0,
                'max_attempts'        => self::MAX_FAILED_ATTEMPTS,
                'expires_at'          => $expiresAt,
                'resend_available_at' => $resendAt,
                'ip_address'          => $ip ? Str::limit($ip, 45, '') : null,
                'user_agent'          => $userAgent ? Str::limit($userAgent, 255, '') : null,
            ]);
        });

        $smsResult = $this->smsService->sendOtp($user?->phone ?? $phone, $otp);

        if (isset($smsResult['success']) && $smsResult['success'] === false) {
            $challenge->update([
                'invalidated_at'      => now(),
                'resend_available_at' => now(),
            ]);

            return [
                'ok'      => false,
                'status'  => 502,
                'message' => $smsResult['description'] ?? 'Failed to dispatch OTP SMS. Please try again.',
            ];
        }

        return [
            'ok'                      => true,
            'status'                  => 200,
            'challenge_id'            => $challenge->challenge_id,
            'phone'                   => $phone,
            'purpose'                 => $purpose,
            'expires_in_seconds'      => self::OTP_EXPIRY_MINUTES * 60,
            'expires_in_minutes'      => self::OTP_EXPIRY_MINUTES,
            'resend_cooldown_seconds' => self::RESEND_COOLDOWN_SECONDS,
            'sms_status'              => $smsResult['description'] ?? 'Message accepted',
        ];
    }

    /**
     * Atomically verify and consume an OTP challenge.
     * Prevents race conditions, replay attacks, cross-phone/purpose reuse, and brute-force attempts.
     */
    public function verifyChallenge(
        string $rawPhone,
        string $otp,
        string $purpose,
        ?string $challengeId = null,
        ?int $requiredUserId = null
    ): array {
        $phone = $this->normalizePhone($rawPhone);
        $cleanOtp = trim($otp);

        if (strlen($phone) !== 10 || !preg_match('/^\d{6}$/', $cleanOtp)) {
            return [
                'ok'      => false,
                'status'  => 422,
                'message' => 'Please enter a valid 10-digit mobile number and 6-digit OTP.',
            ];
        }

        return DB::transaction(function () use ($phone, $cleanOtp, $purpose, $challengeId, $requiredUserId) {
            $query = OtpChallenge::query()->lockForUpdate();

            if (!empty($challengeId)) {
                $challenge = $query->where('challenge_id', $challengeId)->first();
                if (!$challenge || $challenge->phone !== $phone || $challenge->purpose !== $purpose) {
                    return [
                        'ok'      => false,
                        'status'  => 400,
                        'message' => 'Verification request mismatch or expired. Please request a new OTP.',
                    ];
                }
            } else {
                $challenge = $query
                    ->where('phone', $phone)
                    ->where('purpose', $purpose)
                    ->orderByDesc('id')
                    ->first();

                if (!$challenge) {
                    return [
                        'ok'      => false,
                        'status'  => 400,
                        'message' => 'OTP challenge not found or expired. Please request a new OTP.',
                    ];
                }
            }

            if ($requiredUserId !== null && (int) $challenge->user_id !== $requiredUserId) {
                return [
                    'ok'      => false,
                    'status'  => 403,
                    'message' => 'This verification code does not belong to your account.',
                ];
            }

            if ($challenge->consumed_at !== null) {
                return [
                    'ok'      => false,
                    'status'  => 400,
                    'message' => 'This OTP has already been used. Please request a new OTP.',
                ];
            }

            if ($challenge->invalidated_at !== null) {
                return [
                    'ok'      => false,
                    'status'  => 400,
                    'message' => 'This OTP is no longer valid. Please request a new OTP.',
                ];
            }

            if ($challenge->expires_at->isPast()) {
                $challenge->update(['invalidated_at' => now()]);
                return [
                    'ok'      => false,
                    'status'  => 400,
                    'message' => 'OTP has expired. Please request a new OTP.',
                ];
            }

            if ($challenge->attempts >= $challenge->max_attempts) {
                $challenge->update(['invalidated_at' => now()]);
                return [
                    'ok'      => false,
                    'status'  => 429,
                    'message' => 'Maximum failed verification attempts exceeded. Please request a new OTP.',
                ];
            }

            $expectedHash = $this->hashOtp($challenge->challenge_id, $phone, $purpose, $cleanOtp);
            if (!hash_equals($challenge->otp_hash, $expectedHash)) {
                $nextAttempts = $challenge->attempts + 1;
                $lockedOut = $nextAttempts >= $challenge->max_attempts;

                $challenge->update([
                    'attempts'       => $nextAttempts,
                    'invalidated_at' => $lockedOut ? now() : null,
                ]);

                $remaining = max(0, $challenge->max_attempts - $nextAttempts);
                return [
                    'ok'                 => false,
                    'status'             => $lockedOut ? 429 : 400,
                    'attempts_remaining' => $remaining,
                    'message'            => $lockedOut
                        ? 'Maximum failed verification attempts exceeded. Please request a new OTP.'
                        : 'Invalid OTP code. Please enter the correct 6-digit OTP.',
                ];
            }

            // Atomic consumption
            $verificationToken = null;
            $updateFields = ['consumed_at' => now()];

            if ($purpose === 'registration') {
                $verificationToken = Str::random(64);
                $updateFields['proof_purpose'] = 'registration';
                $updateFields['verified_token_hash'] = $this->hashVerificationToken(
                    $challenge->challenge_id,
                    $phone,
                    $verificationToken
                );
            }

            $challenge->update($updateFields);

            return [
                'ok'                 => true,
                'status'             => 200,
                'challenge'          => $challenge,
                'challenge_id'       => $challenge->challenge_id,
                'verification_token' => $verificationToken,
            ];
        });
    }

    /**
     * Issue a short-lived, single-use purpose proof token bound to an already consumed challenge.
     */
    public function issuePurposeToken(OtpChallenge $challenge, string $proofPurpose): string
    {
        $token = Str::random(64);
        $challenge->update([
            'proof_purpose'       => $proofPurpose,
            'verified_token_hash' => $this->hashVerificationToken($challenge->challenge_id, $challenge->phone, $token),
            'invalidated_at'      => null,
        ]);

        return $token;
    }

    /**
     * Atomically consume a short-lived purpose-bound proof token (registration, resume_registration, reactivation).
     */
    public function consumePurposeToken(
        string $rawPhone,
        string $expectedProofPurpose,
        ?string $token,
        ?string $challengeId = null
    ): ?OtpChallenge {
        $phone = $this->normalizePhone($rawPhone);
        if (strlen($phone) !== 10 || empty($token)) {
            return null;
        }

        return DB::transaction(function () use ($phone, $expectedProofPurpose, $token, $challengeId) {
            $query = OtpChallenge::query()
                ->where('phone', $phone)
                ->whereNotNull('consumed_at')
                ->whereNotNull('verified_token_hash')
                ->whereNull('invalidated_at')
                ->where('consumed_at', '>=', now()->subMinutes(self::VERIFICATION_PROOF_MINUTES))
                ->where(function ($q) use ($expectedProofPurpose) {
                    $q->where('proof_purpose', $expectedProofPurpose);
                    if ($expectedProofPurpose === 'registration') {
                        $q->orWhere(function ($sub) {
                            $sub->whereNull('proof_purpose')->where('purpose', 'registration');
                        });
                    }
                })
                ->lockForUpdate();

            if (!empty($challengeId)) {
                $query->where('challenge_id', $challengeId);
            }

            $challenge = $query->orderByDesc('id')->first();
            if (!$challenge) {
                return null;
            }

            $expectedHash = $this->hashVerificationToken($challenge->challenge_id, $phone, $token);
            if (!hash_equals((string) $challenge->verified_token_hash, $expectedHash)) {
                return null;
            }

            $challenge->update([
                'verified_token_hash' => null,
                'invalidated_at'      => now(),
            ]);

            return $challenge;
        });
    }

    /**
     * Atomically consume a server-issued registration verification proof during /auth/register.
     */
    public function consumeRegistrationProof(
        string $rawPhone,
        ?string $verificationToken,
        ?string $challengeId = null
    ): bool {
        return $this->consumePurposeToken($rawPhone, 'registration', $verificationToken, $challengeId) !== null;
    }
}
