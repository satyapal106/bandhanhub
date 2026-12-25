<?php

namespace App\Services\Account;

use App\Enums\UserStatus;
use App\Enums\VerificationStatus;
use App\Jobs\CleanupDeletedAccountFilesJob;
use App\Models\AccountDeletionLog;
use App\Models\BlockedUser;
use App\Models\Favorite;
use App\Models\Interest;
use App\Models\OtpChallenge;
use App\Models\ProfileVisitor;
use App\Models\Subscription;
use App\Models\User;
use App\Models\UserNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class AccountDeletionService
{
    public function __construct(
        protected ModerationRestrictionService $moderationService
    ) {}

    /**
     * Execute complete, atomic, idempotent permanent account deletion while preserving
     * financial/tax records and shared conversation integrity for surviving participants.
     */
    public function executePermanentDeletion(
        User $user,
        ?string $reasonCode = null,
        ?string $reasonText = null,
        ?User $actor = null
    ): array {
        $result = DB::transaction(function () use ($user, $reasonCode, $reasonText, $actor) {
            /** @var User|null $locked */
            $locked = User::withTrashed()->lockForUpdate()->find($user->id);

            if (!$locked) {
                return [
                    'ok'              => false,
                    'already_deleted' => true,
                    'status'          => 404,
                    'message'         => 'Account not found.',
                ];
            }

            $oldStatus = strtolower(is_string($locked->status) ? $locked->status : ($locked->status?->value ?? ''));

            // Idempotency guard for duplicate/concurrent deletion requests
            if ($oldStatus === UserStatus::DELETED->value && $locked->deleted_at !== null && $locked->active_phone === null) {
                return [
                    'ok'              => true,
                    'already_deleted' => true,
                    'status'          => 200,
                    'message'         => 'Your account has already been permanently deleted.',
                ];
            }

            $originalPhone = $locked->active_phone ?: User::normalizePhoneValue($locked->phone);
            $hasValidPhone = strlen($originalPhone) === 10 && !str_starts_with((string) $locked->phone, 'deleted_');

            // Ban protection: deleting an account must never strip an active admin ban restriction
            if ($oldStatus === UserStatus::BLOCKED->value || $locked->banned_at !== null) {
                $this->moderationService->recordBanRestriction(
                    $locked,
                    $actor,
                    $locked->ban_reason ?: 'Banned prior to account deletion',
                    $hasValidPhone ? $originalPhone : null
                );
            }

            // Revoke all Sanctum API tokens & web DB sessions immediately
            $locked->tokens()->delete();
            if (Schema::hasTable('sessions')) {
                DB::table('sessions')->where('user_id', $locked->id)->delete();
            }

            // Cancel active subscription / recurring billing while preserving financial records intact
            $hadActiveSubscription = $locked->hasActiveSubscription();
            Subscription::where('user_id', $locked->id)
                ->where('status', 'active')
                ->update([
                    'status'            => 'cancelled',
                    'auto_renew'        => false,
                    'next_billing_date' => null,
                ]);

            // Collect exact file paths for post-commit idempotent cleanup; delete DB rows inside transaction
            $pathsToDelete = [];
            if ($this->isDeletableRelativePath($locked->profile_photo)) {
                $pathsToDelete[] = $locked->profile_photo;
            }
            foreach ($locked->photos()->get() as $photo) {
                if ($this->isDeletableRelativePath($photo->path)) {
                    $pathsToDelete[] = $photo->path;
                }
                $photo->delete();
            }

            // Collect KYC/verification document paths and remove verification records
            foreach ($locked->verifications()->get() as $verification) {
                foreach ((array) $verification->document_path as $docPath) {
                    if ($this->isDeletableRelativePath(is_string($docPath) ? $docPath : null)) {
                        $pathsToDelete[] = $docPath;
                    }
                }
                $verification->delete();
            }

            // Delete user-owned PII / profile tables
            $locked->partnerPreference()->delete();
            $locked->familyDetail()->delete();
            $locked->horoscopeDetail()->delete();
            $locked->profile()->delete();
            $locked->loginHistories()->delete();

            // Clean up bidirectional social interaction records & notifications
            Interest::where('sender_id', $locked->id)->orWhere('receiver_id', $locked->id)->delete();
            Favorite::where('user_id', $locked->id)->orWhere('favorite_user_id', $locked->id)->delete();
            ProfileVisitor::where('visitor_id', $locked->id)->orWhere('profile_owner_id', $locked->id)->delete();
            BlockedUser::where('user_id', $locked->id)->orWhere('blocked_id', $locked->id)->delete();
            UserNotification::where('user_id', $locked->id)->orWhere('from_user_id', $locked->id)->delete();

            // Invalidate any pending OTP challenges linked to this user or released phone
            OtpChallenge::where('user_id', $locked->id)
                ->whereNull('invalidated_at')
                ->update(['invalidated_at' => now()]);
            if ($hasValidPhone) {
                OtpChallenge::where('phone', $originalPhone)
                    ->whereNull('invalidated_at')
                    ->update(['invalidated_at' => now()]);
            }

            $normalizedCode = $reasonCode && isset(AccountDeletionLog::REASON_OPTIONS[$reasonCode])
                ? $reasonCode
                : ($reasonCode ?: 'unspecified');
            $cleanReasonText = $reasonText
                ? trim($reasonText)
                : ($normalizedCode !== 'unspecified' ? (AccountDeletionLog::REASON_OPTIONS[$normalizedCode] ?? $normalizedCode) : null);

            $phoneHash = $hasValidPhone ? $this->moderationService->hashPhone($originalPhone) : null;

            // Scrub PII and release active_phone + mobile identifier for fresh registration
            $locked->forceFill([
                'name'                => 'Deleted User',
                'email'               => 'deleted+' . $locked->id . '@bandhanhub.invalid',
                'phone'               => 'deleted_' . $locked->id,
                'active_phone'        => null,
                'deleted_phone_hash'  => $phoneHash,
                'password'            => Hash::make(Str::random(40)),
                'is_active'           => false,
                'status'              => UserStatus::DELETED->value,
                'is_profile_paused'   => true,
                'is_verified_profile' => false,
                'verification_status' => VerificationStatus::REJECTED,
                'profile_verified_at' => null,
                'identity_verified_at'=> null,
                'phone_verified'      => false,
                'otp'                 => null,
                'otp_expires_at'      => null,
                'profile_photo'       => null,
                'fcm_token'           => null,
                'remember_token'      => null,
                'deletion_requested_at'=> $locked->deletion_requested_at ?? now(),
                'deletion_reason'     => $cleanReasonText,
            ])->save();

            if ($locked->deleted_at === null) {
                $locked->delete();
            }

            AccountDeletionLog::create([
                'user_id'                 => $locked->id,
                'reason_code'             => $normalizedCode,
                'reason_text'             => $cleanReasonText,
                'status'                  => 'completed',
                'had_active_subscription' => $hadActiveSubscription,
                'requested_at'            => $locked->deletion_requested_at ?? now(),
                'completed_at'            => now(),
            ]);

            try {
                activity()
                    ->performedOn($locked)
                    ->causedBy($actor ?? $locked)
                    ->withProperties([
                        'action'      => 'permanent_delete',
                        'old_status'  => $oldStatus,
                        'new_status'  => UserStatus::DELETED->value,
                        'reason_code' => $normalizedCode,
                    ])
                    ->log('Permanently deleted user account and released mobile number');
            } catch (\Throwable $e) {
                Log::warning('AccountDeletionService: activity log failed', [
                    'user_id' => $locked->id,
                    'error'   => $e->getMessage(),
                ]);
            }

            $deletedUserId = (int) $locked->id;
            $pathsSnapshot = array_values(array_unique($pathsToDelete));

            DB::afterCommit(function () use ($deletedUserId, $pathsSnapshot) {
                try {
                    CleanupDeletedAccountFilesJob::dispatch($deletedUserId, $pathsSnapshot);
                } catch (\Throwable $e) {
                    Log::warning('AccountDeletionService: cleanup job dispatch failed', [
                        'user_id' => $deletedUserId,
                        'error'   => $e->getMessage(),
                    ]);
                }
            });

            return [
                'ok'              => true,
                'already_deleted' => false,
                'status'          => 200,
                'user_id'         => $deletedUserId,
                'message'         => 'Your account has been permanently deleted successfully.',
            ];
        });

        return $result;
    }

    protected function isDeletableRelativePath(?string $path): bool
    {
        return is_string($path)
            && $path !== ''
            && !str_starts_with($path, 'http://')
            && !str_starts_with($path, 'https://')
            && !str_starts_with($path, 'assets/')
            && !str_contains($path, '..');
    }
}
