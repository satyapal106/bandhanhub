<?php

namespace App\Services\Account;

use App\Enums\UserStatus;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class AccountDeactivationService
{
    /**
     * Temporarily deactivate user account while preserving profile, ID, photos, and preferences.
     */
    public function deactivate(User $user, ?string $reason = null): User
    {
        return DB::transaction(function () use ($user, $reason) {
            $locked = User::query()->lockForUpdate()->findOrFail($user->id);
            $oldStatus = is_string($locked->status) ? $locked->status : ($locked->status?->value ?? 'active');

            if (in_array(strtolower($oldStatus), ['suspended', 'blocked', 'deleted', 'deletion_pending'], true)) {
                throw new \RuntimeException('Current account status does not permit self-deactivation.');
            }

            $cleanReason = $reason ? trim($reason) : 'User temporarily deactivated account';

            $locked->update([
                'status'              => UserStatus::DEACTIVATED->value,
                'is_active'           => false,
                'deactivated_at'      => now(),
                'deactivation_reason' => $cleanReason,
                'fcm_token'           => null,
                'remember_token'      => null,
            ]);

            // Revoke API tokens and web sessions so access ends immediately across devices
            $locked->tokens()->delete();
            DB::table('sessions')->where('user_id', $locked->id)->delete();

            activity()
                ->performedOn($locked)
                ->causedBy($locked)
                ->withProperties([
                    'action'     => 'temporary_deactivate',
                    'old_status' => $oldStatus,
                    'new_status' => UserStatus::DEACTIVATED->value,
                    'reason'     => $cleanReason,
                ])
                ->log('User temporarily deactivated account');

            return $locked->fresh();
        });
    }
}
