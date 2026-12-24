<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Favorite;
use App\Models\Interest;
use App\Models\ProfileVisitor;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    /**
     * Get Mobile App Home / Dashboard Summary Statistics
     * GET /api/v1/dashboard
     */
    public function index(Request $request): JsonResponse
    {
        /** @var User $authUser */
        $authUser = $request->user()->load(['profile', 'subscription']);

        $interestsReceivedCount = Interest::where('receiver_id', $authUser->id)->where('status', 'pending')->count();
        $interestsSentCount     = Interest::where('sender_id', $authUser->id)->count();
        $acceptedInterestsCount = Interest::where(fn($q) => $q->where('sender_id', $authUser->id)->orWhere('receiver_id', $authUser->id))
            ->where('status', 'accepted')
            ->count();

        $shortlistsCount = Favorite::where('user_id', $authUser->id)->count();
        $recentVisitorsCount = ProfileVisitor::where('profile_owner_id', $authUser->id)->count();

        // Calculate potential matches count
        $matchesCount = User::activeAndApproved()
            ->oppositeGenderOf($authUser)
            ->excludeUserAndBlocked($authUser)
            ->count();

        return response()->json([
            'status' => true,
            'data'   => [
                'user'                     => [
                    'id'                  => $authUser->id,
                    'public_id'           => $authUser->public_id,
                    'profile_id'          => $authUser->profile_id,
                    'name'                => $authUser->name,
                    'email'               => $authUser->email,
                    'phone'               => $authUser->phone,
                    'gender'              => $authUser->gender,
                    'photo_url'           => $authUser->photo_url,
                    'is_verified_profile' => $authUser->is_verified_profile,
                    'verification_status' => is_string($authUser->verification_status)
                        ? $authUser->verification_status
                        : ($authUser->verification_status?->value ?? 'pending'),
                    'is_premium'          => $authUser->isPremium(),
                ],
                'stats'                    => [
                    'potential_matches'       => $matchesCount,
                    'pending_interests'       => $interestsReceivedCount,
                    'sent_interests'          => $interestsSentCount,
                    'accepted_interests'      => $acceptedInterestsCount,
                    'shortlists_count'        => $shortlistsCount,
                    'profile_visitors_count'  => $recentVisitorsCount,
                    'unread_messages_count'   => $authUser->unreadMessagesCount(),
                    'unread_notifications'    => $authUser->unreadNotificationsCount(),
                ],
            ],
        ]);
    }
}
