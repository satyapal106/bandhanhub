<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\UserNotification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    /**
     * Get Notifications List
     * GET /api/v1/notifications
     */
    public function index(Request $request): JsonResponse
    {
        /** @var User $authUser */
        $authUser = $request->user();

        $notifications = UserNotification::with(['fromUser.profile'])
            ->where('user_id', $authUser->id)
            ->latest()
            ->paginate(20);

        $canViewMessageContent = $authUser->hasActiveSubscription();

        $items = collect($notifications->items())->map(function (UserNotification $notif) use ($canViewMessageContent) {
            $sender = $notif->fromUser;
            if (!$sender && $notif->from_user_id) {
                $sender = User::find($notif->from_user_id);
            }
            if (!$sender && !empty($notif->title)) {
                $cleanTitle = preg_replace('/^(?:New Message from |New Interest Received from |Interest from )/i', '', $notif->title);
                $sender = User::where('name', $cleanTitle)->orWhere('name', $notif->title)->first();
            }

            $photoUrl = null;
            if ($sender) {
                $photoUrl = url('/api/v1/users/' . $sender->id . '/profile-photo');
            }

            $isMessageNotif = in_array(strtolower((string) $notif->type), ['new_message', 'message'], true);
            $isLocked = $isMessageNotif && !$canViewMessageContent;
            $safeMessage = $isLocked
                ? 'Sent you a new message. Upgrade your subscription to read.'
                : $notif->message;

            return [
                'id'                    => $notif->id,
                'type'                  => $notif->type,
                'title'                 => $sender?->name ?: $notif->title,
                'message'               => $safeMessage,
                'is_locked'             => $isLocked,
                'requires_subscription' => $isLocked,
                'link'                  => $notif->link,
                'read_at'               => $notif->read_at?->toIso8601String(),
                'is_read'               => $notif->isRead(),
                'created_at'            => $notif->created_at?->toIso8601String(),
                'from_user_id'          => $notif->from_user_id ?: $sender?->id,
                'sender'                => $sender ? [
                    'id'                  => $sender->id,
                    'public_id'           => $sender->public_id,
                    'profile_id'          => $sender->profile_id,
                    'name'                => $sender->name,
                    'gender'              => $sender->gender,
                    'profile_photo'       => $sender->profile_photo,
                    'photo_url'           => $photoUrl,
                    'is_verified_profile' => $sender->is_verified_profile,
                    'profile'             => $sender->profile,
                ] : null,
            ];
        });

        return response()->json([
            'status' => true,
            'data'   => [
                'notifications' => $items,
                'unread_count'  => $authUser->unreadNotificationsCount(),
                'current_page'  => $notifications->currentPage(),
                'last_page'     => $notifications->lastPage(),
                'total'         => $notifications->total(),
            ],
        ]);
    }

    /**
     * Mark Notification as Read
     * PUT /api/v1/notifications/{id}/read
     */
    public function markAsRead(Request $request, int $id): JsonResponse
    {
        /** @var User $authUser */
        $authUser = $request->user();

        $notification = UserNotification::where('id', $id)
            ->where('user_id', $authUser->id)
            ->first();

        if (!$notification) {
            return response()->json([
                'status'  => false,
                'message' => 'Notification not found.',
            ], 404);
        }

        $notification->update(['read_at' => now()]);

        return response()->json([
            'status'  => true,
            'message' => 'Notification marked as read.',
        ]);
    }

    /**
     * Mark All Notifications as Read
     * POST /api/v1/notifications/read-all
     */
    public function markAllAsRead(Request $request): JsonResponse
    {
        /** @var User $authUser */
        $authUser = $request->user();

        UserNotification::where('user_id', $authUser->id)
            ->whereNull('read_at')
            ->update(['read_at' => now()]);

        return response()->json([
            'status'  => true,
            'message' => 'All notifications marked as read.',
        ]);
    }

    /**
     * Get Fast Unread Notifications Count
     * GET /api/v1/notifications/unread-count
     */
    public function unreadCount(Request $request): JsonResponse
    {
        /** @var User $authUser */
        $authUser = $request->user();

        return response()->json([
            'status' => true,
            'data'   => [
                'unread_count' => UserNotification::where('user_id', $authUser->id)->whereNull('read_at')->count(),
            ],
        ]);
    }

    /**
     * Delete Single Notification
     * DELETE /api/v1/notifications/{id}
     */
    public function destroy(Request $request, int $id): JsonResponse
    {
        /** @var User $authUser */
        $authUser = $request->user();

        $notification = UserNotification::where('id', $id)
            ->where('user_id', $authUser->id)
            ->first();

        if (!$notification) {
            return response()->json([
                'status'  => false,
                'message' => 'Notification not found.',
            ], 404);
        }

        $notification->delete();

        return response()->json([
            'status'  => true,
            'message' => 'Notification deleted successfully.',
        ]);
    }

    /**
     * Clear / Delete All Notifications
     * DELETE /api/v1/notifications
     */
    public function clearAll(Request $request): JsonResponse
    {
        /** @var User $authUser */
        $authUser = $request->user();

        UserNotification::where('user_id', $authUser->id)->delete();

        return response()->json([
            'status'  => true,
            'message' => 'All notifications cleared successfully.',
        ]);
    }

    /**
     * Update FCM Device Push Token
     * POST /api/v1/users/fcm-token
     */
    public function updateFcmToken(Request $request): JsonResponse
    {
        $request->validate([
            'fcm_token' => 'required|string',
        ]);

        /** @var User $authUser */
        $authUser = $request->user();
        if ($authUser) {
            $authUser->update(['fcm_token' => $request->input('fcm_token')]);
        }

        return response()->json([
            'status'  => true,
            'message' => 'FCM push token registered successfully.',
        ]);
    }
}
