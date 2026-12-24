<?php

namespace App\Services;

use App\Models\User;
use App\Models\ProfileVerification;
use App\Models\UserNotification;
use Illuminate\Support\Facades\DB;

class ProfileVerificationService
{
    /**
     * Update verification status for a specific type.
     */
    public function updateStatus(User $user, string $type, string $status, array $options = [])
    {
        return DB::transaction(function () use ($user, $type, $status, $options) {
            $verification = ProfileVerification::firstOrCreate(
                ['user_id' => $user->id, 'verification_type' => $type]
            );

            // Prevent duplicate approvals if already approved
            if ($status === 'approved' && $verification->status === 'approved') {
                return $verification;
            }

            $updateData = [
                'status' => $status,
                'reviewed_by' => auth()->id(),
                'reviewed_at' => now(),
            ];

            if ($status === 'rejected') {
                $updateData['rejection_reason'] = $options['reason'] ?? null;
            } elseif ($status === 'changes_requested') {
                $updateData['change_request_note'] = $options['reason'] ?? null;
            }

            $verification->update($updateData);

            // Log activity
            activity()
                ->performedOn($user)
                ->causedBy(auth()->user())
                ->withProperties(['type' => $type, 'status' => $status, 'notes' => $options['reason'] ?? null])
                ->log("Updated {$type} verification status to {$status}");

            // Handle special logic (e.g. Email/Mobile/Identity)
            if ($status === 'approved') {
                if ($type === 'email' && !$user->email_verified_at) {
                    $user->update(['email_verified_at' => now()]);
                }
                if ($type === 'mobile' && !$user->phone_verified) {
                    $user->update(['phone_verified' => true]);
                }
                if ($type === 'identity' && !$user->identity_verified_at) {
                    $user->update(['identity_verified_at' => now()]);
                }
            } else {
                if ($type === 'email' && $user->email_verified_at) {
                    $user->update(['email_verified_at' => null]);
                }
                if ($type === 'mobile' && $user->phone_verified) {
                    $user->update(['phone_verified' => false]);
                }
                if ($type === 'identity' && $user->identity_verified_at) {
                    $user->update(['identity_verified_at' => null]);
                }
            }

            // Check if overall profile is verified (all required are approved)
            $this->evaluateOverallVerification($user);

            // Notify user
            $this->notifyUser($user, $type, $status, $options['reason'] ?? null);

            return $verification;
        });
    }

    /**
     * Toggle featured or trusted badges with expiration
     */
    public function toggleFeature(User $user, string $feature, bool $enable, ?string $until = null)
    {
        return DB::transaction(function () use ($user, $feature, $enable, $until) {
            if ($feature === 'featured') {
                $user->update([
                    'featured_until' => $enable ? ($until ?? now()->addDays(30)) : null,
                    'featured_by' => $enable ? auth()->id() : null,
                ]);
            } elseif ($feature === 'trusted') {
                $user->update([
                    'trusted_until' => $enable ? ($until ?? now()->addDays(365)) : null,
                    'trusted_by' => $enable ? auth()->id() : null,
                ]);
            }

            $action = $enable ? 'Assigned' : 'Removed';
            activity()
                ->performedOn($user)
                ->causedBy(auth()->user())
                ->log("{$action} {$feature} badge");

            if ($enable) {
                UserNotification::send(
                    $user->id, "{$feature}_badge",
                    ucfirst($feature) . ' Badge Assigned! 🌟',
                    "Your profile has been marked as {$feature}.",
                    null, route('dashboard')
                );
            }
        });
    }

    private function evaluateOverallVerification(User $user)
    {
        // Core requirements for profile verification: Mobile, Profile Photos
        $core = ProfileVerification::where('user_id', $user->id)
            ->whereIn('verification_type', ['mobile', 'profile_photos'])
            ->where('status', 'approved')
            ->count();
        
        $isVerified = ($core === 2);

        if ($isVerified && $user->verification_status !== \App\Enums\VerificationStatus::VERIFIED) {
            $user->update([
                'verification_status' => \App\Enums\VerificationStatus::VERIFIED,
                'is_verified_profile' => true,
                'profile_verified_at' => now(),
            ]);
            activity()
                ->performedOn($user)
                ->log('Profile achieved fully verified status');
        }
    }

    private function notifyUser(User $user, string $type, string $status, ?string $reason)
    {
        $title = "";
        $body = "";
        $typeFormatted = str_replace('_', ' ', ucfirst($type));

        if ($status === 'approved') {
            $title = "{$typeFormatted} Approved ✅";
            $body = "Your {$typeFormatted} verification has been approved.";
        } elseif ($status === 'rejected') {
            $title = "{$typeFormatted} Rejected ❌";
            $body = "Your {$typeFormatted} verification was rejected. Reason: {$reason}";
        } elseif ($status === 'changes_requested') {
            $title = "Changes Requested for {$typeFormatted} ⚠️";
            $body = "Please update your {$typeFormatted}. Note: {$reason}";
        } else {
            return; // No notification for other statuses
        }

        UserNotification::send($user->id, "verify_{$type}_{$status}", $title, $body, null, route('dashboard'));
    }
}
