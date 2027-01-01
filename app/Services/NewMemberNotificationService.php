<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;

class NewMemberNotificationService
{
    /**
     * Dispatch opposite-gender notifications after the HTTP response is sent.
     */
    public static function dispatchForNewUser(User $user): void
    {
        $userId = $user->id;
        FirebaseNotificationService::dispatchAfterResponse(
            fn () => app(self::class)->notifyOppositeGender($userId),
            'NewMemberNotification'
        );
    }

    /**
     * Notify all active opposite-gender members when a new user is created.
     * Sends only in-app notifications and Firebase push notifications (never email).
     */
    public function notifyOppositeGender(int $newUserId): int
    {
        $newUser = User::with('profile')->find($newUserId);
        if (!$newUser || $newUser->role !== 'user' || $newUser->isAdmin() || !$newUser->is_active || $newUser->is_fake) {
            return 0;
        }
        if (!in_array((string) $newUser->status, ['active', 'approved'], true)) {
            return 0;
        }

        $gender = strtolower(trim((string) ($newUser->gender ?? '')));
        $targetGenders = match ($gender) {
            'male', 'man'     => ['female', 'woman'],
            'female', 'woman' => ['male', 'man'],
            default           => [],
        };

        if (empty($targetGenders)) {
            return 0;
        }

        $displayName = trim((string) ($newUser->name ?: 'A new member'));
        $city = trim((string) ($newUser->profile?->city ?? ''));
        $title = 'New Match Joined BandhanHub ✨';
        $message = $city !== ''
            ? "{$displayName} from {$city} just joined BandhanHub. View profile!"
            : "{$displayName} just joined BandhanHub. View profile!";
        $link = $newUser->public_id ? route('profile.show', $newUser->public_id) : null;
        $photoUrl = url('/api/v1/users/' . $newUser->id . '/profile-photo');
        $pushData = [
            'type'        => 'new_member',
            'sender_id'   => $newUser->id,
            'sender_name' => $displayName,
            'user_id'     => $newUser->id,
            'screen'      => 'ProfileDetailsScreen',
        ];

        $query = User::query()
            ->where('id', '!=', $newUser->id)
            ->where('role', 'user')
            ->excludeAdmins()
            ->where('is_active', true)
            ->where('is_fake', false)
            ->whereIn('status', ['active', 'approved'])
            ->whereIn(DB::raw('LOWER(TRIM(gender))'), $targetGenders);

        return FirebaseNotificationService::broadcastToUsers(
            $query,
            'new_member',
            $title,
            $message,
            $newUser->id,
            $link,
            $pushData,
            $photoUrl
        );
    }
}
