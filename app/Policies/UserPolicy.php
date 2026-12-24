<?php

namespace App\Policies;

use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class UserPolicy
{
    use HandlesAuthorization;

    /**
     * Perform pre-authorization checks.
     */
    public function before(User $authUser, string $ability): ?bool
    {
        // Super admin bypasses generic permission checks except explicit Super Admin protection rules
        if ($authUser->hasRole('Super Admin') && !in_array($ability, ['delete', 'changeRole', 'demote'])) {
            return true;
        }

        return null;
    }

    public function viewAny(User $authUser): bool
    {
        return $authUser->can('users.view') || $authUser->can('view_users') || $authUser->can('manage_users');
    }

    public function view(User $authUser, User $targetUser): bool
    {
        if ($authUser->id === $targetUser->id) {
            return true;
        }

        if ($authUser->isAdmin()) {
            return $authUser->can('users.view') || $authUser->can('view_users') || $authUser->can('manage_users');
        }

        // Regular users can view active, approved opposite-gender users (unless blocked)
        if (!$targetUser->is_active || $targetUser->status === 'blocked' || $targetUser->status === 'suspended') {
            return false;
        }

        return !$authUser->hasBlockedUser($targetUser->id) && !$targetUser->hasBlockedUser($authUser->id);
    }

    public function create(User $authUser): bool
    {
        return $authUser->isAdmin() && ($authUser->can('users.create') || $authUser->can('manage_users'));
    }

    public function update(User $authUser, User $targetUser): bool
    {
        if ($authUser->id === $targetUser->id) {
            return true;
        }

        if ($authUser->isAdmin()) {
            if ($targetUser->hasRole('Super Admin') && !$authUser->hasRole('Super Admin')) {
                return false;
            }
            return $authUser->can('users.edit') || $authUser->can('edit_users') || $authUser->can('manage_users');
        }

        return false;
    }

    public function toggleActive(User $authUser, User $targetUser): bool
    {
        if ($authUser->id === $targetUser->id) {
            return false; // Cannot deactivate self
        }

        if ($targetUser->hasRole('Super Admin')) {
            return false; // Cannot deactivate Super Admin
        }

        return $authUser->isAdmin() && ($authUser->can('users.block') || $authUser->can('activate_users') || $authUser->can('suspend_users') || $authUser->can('edit_users') || $authUser->can('users.edit'));
    }

    public function toggleVerified(User $authUser, User $targetUser): bool
    {
        return $authUser->isAdmin() && ($authUser->can('users.verify') || $authUser->can('verify_users') || $authUser->can('edit_users') || $authUser->can('users.edit'));
    }

    public function delete(User $authUser, User $targetUser): bool
    {
        // Self-deletion check
        if ($authUser->id === $targetUser->id) {
            return false;
        }

        // Super Admin protection: Cannot delete Super Admin
        if ($targetUser->hasRole('Super Admin')) {
            return false;
        }

        // Super Admin can delete non-Super-Admin users
        if ($authUser->hasRole('Super Admin')) {
            return true;
        }

        return $authUser->isAdmin() && ($authUser->can('users.delete') || $authUser->can('delete_users'));
    }

    public function manageNotes(User $authUser): bool
    {
        return $authUser->isAdmin() && ($authUser->can('users.edit') || $authUser->can('manage_user_notes') || $authUser->can('edit_users'));
    }

    public function manageStatus(User $authUser, ?User $targetUser = null): bool
    {
        if ($targetUser !== null) {
            if ($authUser->id === $targetUser->id) {
                return false;
            }

            if ($targetUser->hasRole('Super Admin') && !$authUser->hasRole('Super Admin')) {
                return false;
            }
        }

        return $authUser->isAdmin() && ($authUser->can('users.block') || $authUser->can('manage_user_status') || $authUser->can('edit_users') || $authUser->can('users.edit'));
    }

    // ─── Profile Privacy Matrix Checks ──────────────────────────────────────────

    public function viewContactDetails(User $authUser, User $targetUser): bool
    {
        return app(\App\Services\ProfileVisibilityService::class)->canViewContactDetails($authUser, $targetUser);
    }

    public function viewPhotos(User $authUser, User $targetUser): bool
    {
        return app(\App\Services\ProfileVisibilityService::class)->canViewPhotos($authUser, $targetUser);
    }

    public function viewHoroscope(User $authUser, User $targetUser): bool
    {
        return app(\App\Services\ProfileVisibilityService::class)->canViewHoroscope($authUser, $targetUser);
    }

    public function viewFamilyDetails(User $authUser, User $targetUser): bool
    {
        return app(\App\Services\ProfileVisibilityService::class)->canViewFamilyDetails($authUser, $targetUser);
    }
}
