<?php

namespace App\Services;

use App\Enums\VerificationStatus;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class UserLifecycleService
{
    /**
     * Register new user (Initialized with pending_verification & is_active = false).
     */
    public function registerUser(array $data): User
    {
        $callback = function () use ($data) {
            $user = User::create([
                'name'                => trim($data['name']),
                'email'               => strtolower(trim($data['email'])),
                'phone'               => trim($data['phone']),
                'password'            => $data['password'],
                'gender'              => $data['gender'],
                'role'                => 'user',
                'status'              => 'active',
                'is_active'           => true,
                'is_verified_profile' => false,
                'verification_status' => VerificationStatus::PENDING,
                'contact_visibility'  => $data['contact_visibility'] ?? 'private',
            ]);

            $this->logActivity($user, null, 'registered', 'active', 'active', 'User registered profile');

            NewMemberNotificationService::dispatchForNewUser($user);

            return $user;
        };

        return DB::transactionLevel() > 0 ? $callback() : DB::transaction($callback);
    }

    /**
     * Transition account to UNDER_REVIEW (when submitting documents or re-submitting after rejection).
     */
    public function markUnderReview(User $user): void
    {
        DB::transaction(function () use ($user) {
            $oldStatus = $user->status;
            $user->update([
                'status'              => 'under_review',
                'verification_status' => VerificationStatus::UNDER_REVIEW,
                'is_active'           => false,
            ]);

            $this->logActivity($user, auth()->user(), 'mark_under_review', $oldStatus, 'under_review', 'Submitted documents for verification');
        });
    }

    /**
     * Transition account from REJECTED back to UNDER_REVIEW for re-submission.
     */
    public function resubmitForReview(User $user): void
    {
        if ($user->status !== 'rejected' && $user->verification_status !== VerificationStatus::REJECTED) {
            throw new \InvalidArgumentException("Only rejected profiles can resubmit for review.");
        }

        $this->markUnderReview($user);
    }

    /**
     * Approve and verify user (UNDER_REVIEW / PENDING -> ACTIVE & VERIFIED).
     */
    public function approveAndVerify(User $user, ?User $actor = null): void
    {
        DB::transaction(function () use ($user, $actor) {
            $oldStatus = $user->status;
            $user->update([
                'status'              => 'active',
                'is_active'           => true,
                'is_verified_profile' => true,
                'verification_status' => VerificationStatus::VERIFIED,
                'profile_verified_at' => now(),
            ]);

            $this->logActivity($user, $actor, 'approve_and_verify', $oldStatus, 'active', 'Profile verified and account activated');
        });

        app(ReferralService::class)->evaluateTriggersForUser($user->fresh(), 'admin_verified');
    }

    /**
     * Reject user verification.
     */
    public function rejectUser(User $user, ?User $actor = null, string $reason = 'Verification failed'): void
    {
        DB::transaction(function () use ($user, $actor, $reason) {
            $oldStatus = $user->status;
            $user->update([
                'status'              => 'rejected',
                'is_active'           => false,
                'is_verified_profile' => false,
                'verification_status' => VerificationStatus::REJECTED,
                'profile_verified_at' => null,
            ]);

            $this->logActivity($user, $actor, 'reject', $oldStatus, 'rejected', $reason);
        });
    }

    /**
     * Suspend user account.
     */
    public function suspendUser(User $user, ?User $actor = null, string $reason = 'Account suspended'): void
    {
        DB::transaction(function () use ($user, $actor, $reason) {
            $oldStatus = is_string($user->status) ? $user->status : ($user->status?->value ?? 'active');
            $user->update([
                'status'            => 'suspended',
                'is_active'         => false,
                'suspended_at'      => now(),
                'suspension_reason' => $reason,
            ]);
            $user->tokens()->delete();

            $this->logActivity($user, $actor, 'suspend', $oldStatus, 'suspended', $reason);
        });
    }

    /**
     * Admin block/ban account (Administrative account restriction).
     */
    public function blockAccount(User $user, ?User $actor = null, string $reason = 'Account blocked by admin'): void
    {
        DB::transaction(function () use ($user, $actor, $reason) {
            $oldStatus = is_string($user->status) ? $user->status : ($user->status?->value ?? 'active');
            $user->update([
                'status'     => 'blocked',
                'is_active'  => false,
                'banned_at'  => now(),
                'ban_reason' => $reason,
            ]);
            $user->tokens()->delete();

            app(\App\Services\Account\ModerationRestrictionService::class)
                ->recordBanRestriction($user, $actor, $reason);

            $this->logActivity($user, $actor, 'block_account', $oldStatus, 'blocked', $reason);
        });
    }

    /**
     * Reactivate suspended or deactivated account.
     */
    public function reactivateUser(User $user, ?User $actor = null): void
    {
        if ($user->verification_status !== VerificationStatus::VERIFIED) {
            throw new \InvalidArgumentException("Cannot reactivate an unverified account. Verification required.");
        }

        DB::transaction(function () use ($user, $actor) {
            $oldStatus = $user->status;
            $user->update([
                'status'    => 'active',
                'is_active' => true,
            ]);

            $this->logActivity($user, $actor, 'reactivate', $oldStatus, 'active', 'Account reactivated');
        });
    }

    /**
     * User self-deactivate account.
     */
    public function deactivateUser(User $user, ?string $reason = null): void
    {
        app(\App\Services\Account\AccountDeactivationService::class)->deactivate($user, $reason);
    }

    /**
     * Restore soft-deleted user (admin-only manual override if ever invoked).
     */
    public function restoreUser(User $user, ?User $actor = null): void
    {
        DB::transaction(function () use ($user, $actor) {
            $user->restore();
            $user->update([
                'status'              => 'pending_verification',
                'is_active'           => false,
                'verification_status' => VerificationStatus::PENDING,
            ]);

            $this->logActivity($user, $actor, 'restore', 'deleted', 'pending_verification', 'Restored soft-deleted account');
        });
    }

    /**
     * Anonymize PII and permanently delete user account, preserving legal/financial compliance logs.
     */
    public function anonymizeAndDeleteUser(User $user, ?User $actor = null, ?string $reasonCode = null, ?string $reasonText = null): void
    {
        app(\App\Services\Account\AccountDeletionService::class)
            ->executePermanentDeletion($user, $reasonCode, $reasonText, $actor);
    }

    /**
     * Standardized Spatie Activity log writer.
     */
    private function logActivity(User $target, ?User $actor, string $action, string $oldStatus, string $newStatus, string $reason): void
    {
        $actorUser = $actor ?? auth()->user();
        $request = request();

        activity()
            ->performedOn($target)
            ->causedBy($actorUser)
            ->withProperties([
                'action'     => $action,
                'old_status' => $oldStatus,
                'new_status' => $newStatus,
                'reason'     => $reason,
                'ip'         => $request?->ip() ?? '127.0.0.1',
                'user_agent' => $request?->userAgent() ?? 'CLI',
            ])
            ->log("Lifecycle action: {$action}");
    }
}
