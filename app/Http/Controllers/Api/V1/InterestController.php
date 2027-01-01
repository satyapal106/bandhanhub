<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Conversation;
use App\Models\Interest;
use App\Models\User;
use App\Models\UserNotification;
use App\Services\ProfileVisibilityService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class InterestController extends Controller
{
    /**
     * Get List of Interests
     * GET /api/v1/interests?type=received|sent|accepted|rejected
     */
    public function index(Request $request): JsonResponse
    {
        /** @var User $authUser */
        $authUser = $request->user();

        $type = $request->query('type', 'received'); // received, sent, accepted, contacts, rejected

        $query = Interest::with([
            'sender.profile',
            'sender.primaryPhoto',
            'receiver.profile',
            'receiver.primaryPhoto',
        ]);

        switch ($type) {
            case 'sent':
                $query->where('sender_id', $authUser->id);
                break;
            case 'accepted':
            case 'contacts':
                $query->where('status', 'accepted')
                      ->where(fn($q) => $q->where('sender_id', $authUser->id)->orWhere('receiver_id', $authUser->id));
                break;
            case 'rejected':
                $query->where('status', 'rejected')
                      ->where(fn($q) => $q->where('sender_id', $authUser->id)->orWhere('receiver_id', $authUser->id));
                break;
            case 'received':
            default:
                $query->where('receiver_id', $authUser->id)->where('status', 'pending');
                break;
        }

        if (!$authUser->isAdmin()) {
            $query->whereHas('sender', fn($q) => $q->operableMembers())
                  ->whereHas('receiver', fn($q) => $q->operableMembers());
        } else {
            $query->whereHas('sender', fn($q) => $q->whereNull('deleted_at')->where('status', 'active')->where('is_active', true))
                  ->whereHas('receiver', fn($q) => $q->whereNull('deleted_at')->where('status', 'active')->where('is_active', true));
        }

        $interests = $query->orderByDesc('created_at')->orderByDesc('id')->paginate(15);

        $excludeAdminParticipants = function ($q) use ($authUser) {
            if (!$authUser->isAdmin()) {
                $q->whereHas('sender', fn($sq) => $sq->operableMembers())
                  ->whereHas('receiver', fn($rq) => $rq->operableMembers());
            } else {
                $q->whereHas('sender', fn($sq) => $sq->whereNull('deleted_at')->where('status', 'active')->where('is_active', true))
                  ->whereHas('receiver', fn($rq) => $rq->whereNull('deleted_at')->where('status', 'active')->where('is_active', true));
            }
        };

        $acceptedQuery = Interest::where('status', 'accepted')
            ->where(fn($q) => $q->where('sender_id', $authUser->id)->orWhere('receiver_id', $authUser->id));
        $excludeAdminParticipants($acceptedQuery);
        $acceptedCount = $acceptedQuery->count();

        $receivedQuery = Interest::where('receiver_id', $authUser->id)->where('status', 'pending');
        $excludeAdminParticipants($receivedQuery);

        $sentQuery = Interest::where('sender_id', $authUser->id);
        $excludeAdminParticipants($sentQuery);

        $rejectedQuery = Interest::where('status', 'rejected')
            ->where(fn($q) => $q->where('sender_id', $authUser->id)->orWhere('receiver_id', $authUser->id));
        $excludeAdminParticipants($rejectedQuery);

        $counts = [
            'received' => $receivedQuery->count(),
            'sent'     => $sentQuery->count(),
            'accepted' => $acceptedCount,
            'contacts' => $acceptedCount,
            'rejected' => $rejectedQuery->count(),
        ];

        $visibilityService = app(ProfileVisibilityService::class);
        $items = collect($interests->items())->map(function (Interest $interest) use ($authUser, $visibilityService) {
            $otherUser = $interest->sender_id === $authUser->id ? $interest->receiver : $interest->sender;
            if (!$otherUser || !$otherUser->isOperable() || strtolower(trim((string) $otherUser->name)) === 'deleted user') {
                return null;
            }
            $otherId = $otherUser->id;
            $isMutuallyAccepted = $otherId ? $authUser->hasMutualAcceptanceWith($otherId) : false;
            $reverseInterest = $otherId
                ? Interest::where('sender_id', $interest->sender_id === $authUser->id ? $otherId : $authUser->id)
                    ->where('receiver_id', $interest->sender_id === $authUser->id ? $authUser->id : $otherId)
                    ->first()
                : null;
            $privacyFlags = $otherUser ? $visibilityService->getPrivacyFlagsForViewer($authUser, $otherUser) : [];
            $maskedProfile = ($otherUser && $otherUser->profile)
                ? $visibilityService->maskProfileFields($authUser, $otherUser, $otherUser->profile->toArray())
                : null;

            return [
                'id'                      => $interest->id,
                'status'                  => $interest->status,
                'message'                 => $interest->message,
                'is_sender'               => $interest->sender_id === $authUser->id,
                'is_mutually_accepted'    => $isMutuallyAccepted,
                'reverse_interest_status' => $reverseInterest?->status,
                'can_accept'              => $authUser->hasActiveSubscription(),
                'sent_at'                 => $interest->created_at?->toIso8601String(),
                'responded_at'            => $interest->responded_at?->toIso8601String(),
                'user'                    => $otherUser ? array_merge([
                    'id'                  => $otherUser->id,
                    'public_id'           => $otherUser->public_id,
                    'profile_id'          => $otherUser->profile_id,
                    'name'                => $otherUser->name,
                    'photo_url'           => $visibilityService->getViewerPhotoUrl($authUser, $otherUser),
                    'is_verified_profile' => $otherUser->is_verified_profile,
                    'profile'             => $maskedProfile,
                ], $privacyFlags) : null,
            ];
        })->filter()->values();

        return response()->json([
            'status' => true,
            'data'   => [
                'type'         => $type,
                'counts'       => $counts,
                'interests'    => $items,
                'current_page' => $interests->currentPage(),
                'last_page'    => $interests->lastPage(),
                'total'        => $interests->total(),
            ],
        ]);
    }

    /**
     * Send Interest / Express Interest
     * POST /api/v1/interests
     * POST /api/v1/interests/{userId}
     */
    public function store(Request $request, int $userId = null): JsonResponse
    {
        $targetId = $userId ?? $request->input('receiver_id') ?? $request->input('user_id');
        $request->merge(['receiver_id' => $targetId]);

        $validator = Validator::make($request->all(), [
            'receiver_id' => 'required|integer|exists:users,id',
            'message'     => 'nullable|string|max:250',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status'  => false,
                'message' => 'Validation Error',
                'errors'  => $validator->errors(),
            ], 422);
        }

        /** @var User $authUser */
        $authUser = $request->user();
        $receiverId = (int) $request->receiver_id;

        if ($authUser->id === $receiverId) {
            return response()->json([
                'status'  => false,
                'message' => 'You cannot send interest to yourself.',
            ], 400);
        }

        $receiver = User::find($receiverId);
        if (!$receiver || !$receiver->isOperable() || $receiver->is_profile_paused || $receiver->isAdmin()) {
            return response()->json([
                'status'  => false,
                'message' => 'User profile is currently paused or not active.',
            ], 404);
        }

        // If already connected (accepted in either direction), never require re-sending interest
        if ($authUser->hasMutualAcceptanceWith($receiverId)) {
            return response()->json([
                'status'               => false,
                'message'              => 'You are already connected with this profile.',
                'interest_status'      => 'accepted',
                'is_mutually_accepted' => true,
            ], 400);
        }

        // Check if logged-in user already sent a request to this receiver
        $existing = Interest::where('sender_id', $authUser->id)
            ->where('receiver_id', $receiverId)
            ->first();

        if ($existing) {
            return response()->json([
                'status'  => false,
                'message' => 'You have already sent an interest request to this profile.',
                'interest_status' => $existing->status,
            ], 400);
        }

        $interest = DB::transaction(function () use ($authUser, $receiver, $request) {
            $interest = Interest::create([
                'sender_id'   => $authUser->id,
                'receiver_id' => $receiver->id,
                'status'      => 'pending',
                'message'     => $request->message,
            ]);

            // Notify Receiver
            UserNotification::create([
                'user_id'      => $receiver->id,
                'from_user_id' => $authUser->id,
                'type'         => 'interest_received',
                'title'        => 'New Interest Received',
                'message'      => "{$authUser->name} expressed interest in your profile.",
                'link'         => '/profile/' . $authUser->public_id,
            ]);

            // Send instant Push Notification to receiver
            try {
                \App\Services\FirebaseNotificationService::sendInterestReceived($receiver->id, $authUser);
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::warning('FCM interest_received push failed: ' . $e->getMessage());
            }

            // Send Express Interest Received Email
            if (!empty($receiver->email)) {
                try {
                    \Illuminate\Support\Facades\Mail::to($receiver->email)->send(
                        new \App\Mail\ExpressInterestReceivedMail($receiver, $authUser, $interest)
                    );
                } catch (\Throwable $e) {
                    \Illuminate\Support\Facades\Log::warning('ExpressInterestReceivedMail error: ' . $e->getMessage());
                }
            }

            return $interest;
        });

        return response()->json([
            'status'  => true,
            'message' => 'Interest sent successfully.',
            'data'    => [
                'interest' => $interest,
            ],
        ], 201);
    }

    /**
     * Respond to Interest (Accept / Decline)
     * PUT /api/v1/interests/{id}
     */
    public function update(Request $request, int $id): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'action' => 'required|in:accept,decline,reject',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status'  => false,
                'message' => 'Validation Error',
                'errors'  => $validator->errors(),
            ], 422);
        }

        /** @var User $authUser */
        $authUser = $request->user();

        $interest = Interest::where('id', $id)
            ->where(function ($q) use ($authUser) {
                $q->where('receiver_id', $authUser->id)
                  ->orWhere('sender_id', $authUser->id);
            })->first();

        if (!$interest) {
            return response()->json([
                'status'  => false,
                'message' => 'Interest request not found.',
            ], 404);
        }

        $action = $request->action;
        $newStatus = in_array($action, ['decline', 'reject']) ? 'rejected' : 'accepted';

        if ($newStatus === 'accepted') {
            if ($interest->receiver_id !== $authUser->id) {
                return response()->json([
                    'status'  => false,
                    'message' => 'Only the recipient of a request can accept it.',
                ], 403);
            }

            if (!$authUser->hasActiveSubscription()) {
                return response()->json([
                    'status'                => false,
                    'requires_subscription' => true,
                    'code'                  => 'SUBSCRIPTION_REQUIRED',
                    'message'               => 'An active subscription plan is required to accept interest requests. Upgrade your plan to connect and chat.',
                ], 403);
            }
        }

        $isMutuallyAccepted = false;

        DB::transaction(function () use ($interest, $newStatus, $authUser, &$isMutuallyAccepted) {
            $interest->update([
                'status'       => $newStatus,
                'responded_at' => now(),
            ]);

            if ($newStatus === 'accepted') {
                $otherUserId = $interest->sender_id === $authUser->id
                    ? $interest->receiver_id
                    : $interest->sender_id;

                $isMutuallyAccepted = $authUser->hasMutualAcceptanceWith($otherUserId);
                $userOneId = min($interest->sender_id, $interest->receiver_id);
                $userTwoId = max($interest->sender_id, $interest->receiver_id);

                // Create conversation only once BOTH users have accepted each other's requests
                if ($isMutuallyAccepted) {
                    Conversation::firstOrCreate([
                        'user_one_id' => $userOneId,
                        'user_two_id' => $userTwoId,
                    ], [
                        'interest_id' => $interest->id,
                    ]);
                }

                // Notify Sender (non-subscribed senders can receive acceptance notifications)
                UserNotification::create([
                    'user_id'      => $interest->sender_id,
                    'from_user_id' => $authUser->id,
                    'type'         => 'interest_accepted',
                    'title'        => 'Interest Accepted! 🎉',
                    'message'      => $isMutuallyAccepted
                        ? "{$authUser->name} accepted your interest! Mutual connection unlocked."
                        : "{$authUser->name} accepted your interest! Send/accept mutually to unlock chat & contact details.",
                    'link'         => '/profile/' . ($authUser->public_id ?? $authUser->id),
                ]);

                // Send instant Push Notification to sender
                try {
                    \App\Services\FirebaseNotificationService::sendInterestAccepted($interest->sender_id, $authUser);
                } catch (\Throwable $e) {
                    \Illuminate\Support\Facades\Log::warning('FCM interest_accepted push failed: ' . $e->getMessage());
                }

                // Send Express Interest Accepted Email
                $senderUser = $interest->sender ?? User::find($interest->sender_id);
                if ($senderUser && !empty($senderUser->email)) {
                    try {
                        \Illuminate\Support\Facades\Mail::to($senderUser->email)->send(
                            new \App\Mail\ExpressInterestAcceptedMail($senderUser, $authUser, $interest)
                        );
                    } catch (\Throwable $e) {
                        \Illuminate\Support\Facades\Log::warning('ExpressInterestAcceptedMail error: ' . $e->getMessage());
                    }
                }
            }
        });

        return response()->json([
            'status'  => true,
            'message' => $newStatus === 'accepted'
                ? ($isMutuallyAccepted
                    ? 'Mutual match unlocked! You can now chat and view full details.'
                    : 'Interest accepted! Waiting for mutual request acceptance to unlock chat & contact details.')
                : "Interest request has been {$newStatus}.",
            'data'    => [
                'interest'             => $interest->fresh(),
                'is_mutually_accepted' => $isMutuallyAccepted,
            ],
        ]);
    }

    /**
     * Cancel Sent Interest
     * DELETE /api/v1/interests/{id}
     */
    public function destroy(Request $request, int $id): JsonResponse
    {
        /** @var User $authUser */
        $authUser = $request->user();

        $interest = Interest::where('id', $id)
            ->where('sender_id', $authUser->id)
            ->where('status', 'pending')
            ->first();

        if (!$interest) {
            return response()->json([
                'status'  => false,
                'message' => 'Pending interest request not found.',
            ], 404);
        }

        $interest->delete();

        return response()->json([
            'status'  => true,
            'message' => 'Interest request cancelled.',
        ]);
    }

    /**
     * Accept Interest Request (Convenience Route)
     * POST /api/v1/interests/{id}/accept
     */
    public function accept(Request $request, int $id): JsonResponse
    {
        $request->merge(['action' => 'accept']);
        return $this->update($request, $id);
    }

    /**
     * Decline / Reject Interest Request (Convenience Route)
     * POST /api/v1/interests/{id}/reject
     * POST /api/v1/interests/{id}/decline
     */
    public function reject(Request $request, int $id): JsonResponse
    {
        $request->merge(['action' => 'reject']);
        return $this->update($request, $id);
    }
}
