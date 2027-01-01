<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\BlockedUser;
use App\Models\Conversation;
use App\Models\Interest;
use App\Models\Message;
use App\Models\User;
use App\Models\UserNotification;
use App\Services\MediaSecurityService;
use App\Services\ProfileVisibilityService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class ChatController extends Controller
{
    /**
     * Get Conversations List
     * GET /api/v1/conversations
     */
    public function conversations(Request $request): JsonResponse
    {
        /** @var User $authUser */
        $authUser = $request->user();

        $conversationsQuery = Conversation::with([
            'userOne.profile',
            'userOne.primaryPhoto',
            'userTwo.profile',
            'userTwo.primaryPhoto',
        ])
            ->where(function ($q) use ($authUser) {
                $q->where('user_one_id', $authUser->id)
                  ->orWhere('user_two_id', $authUser->id);
            });

        if (!$authUser->isAdmin()) {
            $conversationsQuery
                ->whereHas('userOne', fn($q) => $q->operableMembers())
                ->whereHas('userTwo', fn($q) => $q->operableMembers());
        } else {
            $conversationsQuery
                ->whereHas('userOne', fn($q) => $q->whereNull('deleted_at')->where('status', 'active')->where('is_active', true))
                ->whereHas('userTwo', fn($q) => $q->whereNull('deleted_at')->where('status', 'active')->where('is_active', true));
        }

        $conversations = $conversationsQuery
            ->orderByDesc('last_message_at')
            ->orderByDesc('id')
            ->paginate(min((int) ($request->input('per_page', 20)), 50));

        $hasActiveSub = $authUser->hasActiveSubscription();
        $isAuthAdmin = $authUser->isAdmin();
        $visibilityService = app(ProfileVisibilityService::class);

        $convCollection = collect($conversations->items());
        $convIds = $convCollection->pluck('id')->filter()->values()->all();
        $otherUserIds = $convCollection
            ->map(fn(Conversation $c) => $c->user_one_id === $authUser->id ? $c->user_two_id : $c->user_one_id)
            ->filter()
            ->unique()
            ->values()
            ->all();

        // Batch-load unread message counts, notification counts, latest visible messages, block pairs, and accepted interests
        $unreadMsgCounts = !empty($convIds)
            ? Message::whereIn('conversation_id', $convIds)
                ->where('sender_id', '!=', $authUser->id)
                ->where('is_deleted_by_receiver', false)
                ->whereNull('read_at')
                ->selectRaw('conversation_id, COUNT(*) as cnt')
                ->groupBy('conversation_id')
                ->pluck('cnt', 'conversation_id')
                ->all()
            : [];

        $latestVisibleMsgs = [];
        if (!empty($convIds)) {
            $latestMsgIds = Message::whereIn('conversation_id', $convIds)
                ->where(function ($q) use ($authUser) {
                    $q->where(function ($sq) use ($authUser) {
                        $sq->where('sender_id', $authUser->id)->where('is_deleted_by_sender', false);
                    })->orWhere(function ($sq) use ($authUser) {
                        $sq->where('sender_id', '!=', $authUser->id)->where('is_deleted_by_receiver', false);
                    });
                })
                ->selectRaw('conversation_id, MAX(id) as max_id')
                ->groupBy('conversation_id')
                ->pluck('max_id', 'conversation_id')
                ->all();

            if (!empty($latestMsgIds)) {
                $latestVisibleMsgs = Message::whereIn('id', array_values($latestMsgIds))
                    ->get()
                    ->keyBy('conversation_id')
                    ->all();
            }
        }

        $unreadNotifCounts = !empty($otherUserIds)
            ? UserNotification::where('user_id', $authUser->id)
                ->whereIn('from_user_id', $otherUserIds)
                ->where('type', 'new_message')
                ->whereNull('read_at')
                ->selectRaw('from_user_id, COUNT(*) as cnt')
                ->groupBy('from_user_id')
                ->pluck('cnt', 'from_user_id')
                ->all()
            : [];

        $blockedSet = [];
        $acceptedSet = [];
        if (!empty($otherUserIds)) {
            $blockedRows = BlockedUser::where(function ($q) use ($authUser, $otherUserIds) {
                $q->where('user_id', $authUser->id)->whereIn('blocked_id', $otherUserIds);
            })->orWhere(function ($q) use ($authUser, $otherUserIds) {
                $q->whereIn('user_id', $otherUserIds)->where('blocked_id', $authUser->id);
            })->get(['user_id', 'blocked_id']);

            foreach ($blockedRows as $row) {
                $uid = $row->user_id === $authUser->id ? (int) $row->blocked_id : (int) $row->user_id;
                $blockedSet[$uid] = true;
            }

            $acceptedRows = Interest::where('status', 'accepted')
                ->where(function ($q) use ($authUser, $otherUserIds) {
                    $q->where(function ($sub) use ($authUser, $otherUserIds) {
                        $sub->where('sender_id', $authUser->id)->whereIn('receiver_id', $otherUserIds);
                    })->orWhere(function ($sub) use ($authUser, $otherUserIds) {
                        $sub->whereIn('sender_id', $otherUserIds)->where('receiver_id', $authUser->id);
                    });
                })
                ->get(['sender_id', 'receiver_id']);

            foreach ($acceptedRows as $row) {
                $uid = $row->sender_id === $authUser->id ? (int) $row->receiver_id : (int) $row->sender_id;
                $acceptedSet[$uid] = true;
            }
        }

        $items = $convCollection->map(function (Conversation $conv) use (
            $authUser,
            $hasActiveSub,
            $isAuthAdmin,
            $visibilityService,
            $unreadMsgCounts,
            $unreadNotifCounts,
            $latestVisibleMsgs,
            $blockedSet,
            $acceptedSet
        ) {
            $otherUser = $conv->otherUser($authUser->id);
            if (!$otherUser || !$otherUser->isOperable() || strtolower(trim((string) $otherUser->name)) === 'deleted user') {
                return null;
            }
            if (!$isAuthAdmin && $otherUser->isAdmin()) {
                return null;
            }
            $otherId = (int) $otherUser->id;
            $isBlocked = $otherId > 0 && isset($blockedSet[$otherId]);
            $isMutuallyAccepted = $otherId > 0 && isset($acceptedSet[$otherId]);

            $canViewMessages = false;
            if ($otherUser && !$isBlocked && $hasActiveSub) {
                $msgPrivacy = $otherUser->message_privacy ?? 'accepted_interest';
                $canViewMessages = match ($msgPrivacy) {
                    'all_matches'   => true,
                    'verified_only' => (bool) $authUser->is_verified_profile || $isMutuallyAccepted,
                    default         => $isMutuallyAccepted,
                };
            }

            $photoMeta = [
                'can_view_photo'   => false,
                'is_photo_blurred' => false,
                'is_photo_hidden'  => true,
                'photo_visibility' => $otherUser->photo_visibility ?? 'public',
            ];
            $viewerPhotoUrl = null;
            if ($otherUser) {
                $vis = $otherUser->photo_visibility ?? 'public';
                if ($authUser->id === $otherId || $isAuthAdmin) {
                    $canViewPhoto = true;
                } elseif ($isBlocked) {
                    $canViewPhoto = false;
                } else {
                    $canViewPhoto = match ($vis) {
                        'public', 'members'            => true,
                        'accepted_interest', 'private' => $isMutuallyAccepted,
                        'premium'                      => $hasActiveSub,
                        default                        => true,
                    };
                }
                $isPhotoBlurred = !$canViewPhoto && !$isBlocked && $vis === 'private';
                $isPhotoHidden = !$canViewPhoto && ($isBlocked || $vis !== 'private');
                $photoMeta = [
                    'can_view_photo'   => $canViewPhoto,
                    'is_photo_blurred' => $isPhotoBlurred,
                    'is_photo_hidden'  => $isPhotoHidden,
                    'photo_visibility' => $vis,
                ];
                if (!$isPhotoHidden) {
                    $rawPhoto = $otherUser->photo_url;
                    $viewerPhotoUrl = $rawPhoto ? $visibilityService->signStreamUrl($rawPhoto, $authUser, $otherUser) : null;
                }
            }

            $unreadCount = max(
                (int) ($unreadMsgCounts[$conv->id] ?? 0),
                $otherId > 0 ? (int) ($unreadNotifCounts[$otherId] ?? 0) : 0
            );
            $latestMsg = $latestVisibleMsgs[$conv->id] ?? null;

            return [
                'id'                   => $conv->id,
                'last_message_at'      => ($latestMsg?->created_at ?? $conv->last_message_at)?->toIso8601String(),
                'unread_count'         => $unreadCount,
                'is_mutually_accepted' => $isMutuallyAccepted,
                'can_message'          => $canViewMessages,
                'latest_message'       => $latestMsg ? $this->formatMessage($latestMsg, $authUser->id, $canViewMessages) : null,
                'recipient'            => $otherUser ? array_merge([
                    'id'           => $otherUser->id,
                    'public_id'    => $otherUser->public_id,
                    'profile_id'   => $otherUser->profile_id,
                    'name'         => $otherUser->name,
                    'gender'       => $otherUser->gender,
                    'photo_url'    => $viewerPhotoUrl,
                    'is_online'    => $otherUser->isOnline(),
                    'last_seen_at' => $otherUser->last_seen_at?->toIso8601String(),
                ], $photoMeta) : null,
            ];
        })->filter()->values();

        return response()->json([
            'status'                => true,
            'message'               => 'Conversations retrieved successfully.',
            'requires_subscription' => !$hasActiveSub,
            'data'                  => [
                'conversations'         => $items,
                'requires_subscription' => !$hasActiveSub,
                'current_page'          => $conversations->currentPage(),
                'last_page'             => $conversations->lastPage(),
                'per_page'              => $conversations->perPage(),
                'total'                 => $conversations->total(),
            ],
        ]);
    }

    /**
     * Start or Retrieve Conversation by User ID / Profile ID
     * POST /api/v1/conversations/start
     * POST /api/v1/conversations
     */
    public function startConversation(Request $request): JsonResponse
    {
        $targetInput = $request->input('recipient_id') ?? $request->input('user_id') ?? $request->input('profile_id');
        $targetId = $this->resolveUserId($targetInput);

        if (!$targetId) {
            return response()->json([
                'status'  => false,
                'message' => 'User not found or invalid user identifier.',
            ], 404);
        }

        /** @var User $authUser */
        $authUser = $request->user();

        if ($targetId === $authUser->id) {
            return response()->json([
                'status'  => false,
                'message' => 'You cannot start a conversation with yourself.',
            ], 400);
        }

        $targetUser = User::with(['profile', 'primaryPhoto'])->find($targetId);
        if (!$targetUser || !$targetUser->isOperable() || $targetUser->isAdmin()) {
            return response()->json([
                'status'  => false,
                'message' => 'Recipient profile is unavailable or inactive.',
            ], 400);
        }

        $visibilityService = app(ProfileVisibilityService::class);
        $messageAccess = $visibilityService->canMessageTarget($authUser, $targetUser);
        if (!$messageAccess['allowed']) {
            return response()->json([
                'status'                     => false,
                'requires_subscription'      => (bool) ($messageAccess['requires_subscription'] ?? false),
                'requires_mutual_acceptance' => (bool) ($messageAccess['requires_mutual_acceptance'] ?? false),
                'requires_verified_profile'  => (bool) ($messageAccess['requires_verified_profile'] ?? false),
                'code'                       => $messageAccess['code'] ?? 'MESSAGE_RESTRICTED',
                'message'                    => $messageAccess['message'] ?? 'You cannot message this member.',
            ], (int) ($messageAccess['status'] ?? 403));
        }

        $userOneId = min($authUser->id, $targetId);
        $userTwoId = max($authUser->id, $targetId);

        $conversation = Conversation::firstOrCreate([
            'user_one_id' => $userOneId,
            'user_two_id' => $userTwoId,
        ]);

        $conversation->load(['latestMessage']);
        $canViewMessages = $authUser->hasActiveSubscription();

        return response()->json([
            'status'  => true,
            'message' => 'Conversation retrieved successfully.',
            'data'    => [
                'requires_subscription' => !$canViewMessages,
                'conversation' => [
                    'id'              => $conversation->id,
                    'last_message_at' => $conversation->last_message_at?->toIso8601String(),
                    'unread_count'    => $conversation->unreadCountFor($authUser->id),
                    'latest_message'  => $conversation->latestMessage ? $this->formatMessage($conversation->latestMessage, $authUser->id, $canViewMessages) : null,
                    'recipient'       => array_merge([
                        'id'                  => $targetUser->id,
                        'public_id'           => $targetUser->public_id,
                        'profile_id'          => $targetUser->profile_id,
                        'name'                => $targetUser->name,
                        'gender'              => $targetUser->gender,
                        'photo_url'           => $visibilityService->getViewerPhotoUrl($authUser, $targetUser),
                        'is_online'           => $targetUser->isOnline(),
                        'last_seen_at'        => $targetUser->last_seen_at?->toIso8601String(),
                    ], $visibilityService->getPhotoAccess($authUser, $targetUser)),
                ],
            ],
        ]);
    }

    /**
     * Get Total Unread Messages Count
     * GET /api/v1/conversations/unread-count
     */
    public function unreadCount(Request $request): JsonResponse
    {
        /** @var User $authUser */
        $authUser = $request->user();

        return response()->json([
            'status' => true,
            'data'   => [
                'unread_count' => $authUser->unreadMessagesCount(),
            ],
        ]);
    }

    /**
     * Get Messages for a Conversation
     * GET /api/v1/conversations/{id}/messages
     */
    public function messages(Request $request, int $id): JsonResponse
    {
        /** @var User $authUser */
        $authUser = $request->user();

        $hasActiveSub = $authUser->hasActiveSubscription();
        if (!$hasActiveSub) {
            return response()->json([
                'status'                => false,
                'requires_subscription' => true,
                'code'                  => 'SUBSCRIPTION_REQUIRED',
                'message'               => 'An active subscription plan is required to view message content. Upgrade your subscription to read and reply.',
                'data'                  => [
                    'messages' => [],
                ],
            ], 403);
        }

        $conversation = Conversation::where('id', $id)
            ->where(fn($q) => $q->where('user_one_id', $authUser->id)->orWhere('user_two_id', $authUser->id))
            ->first();

        if (!$conversation) {
            return response()->json([
                'status'  => false,
                'message' => 'Conversation not found.',
            ], 404);
        }

        $recipientId = $conversation->user_one_id === $authUser->id ? $conversation->user_two_id : $conversation->user_one_id;
        $recipient = User::with('primaryPhoto')->find($recipientId);

        $visibilityService = app(ProfileVisibilityService::class);
        $isBlocked = false;
        $isMutuallyAccepted = false;

        if ($recipient) {
            $isBlocked = BlockedUser::where(function ($q) use ($authUser, $recipient) {
                $q->where('user_id', $authUser->id)->where('blocked_id', $recipient->id);
            })->orWhere(function ($q) use ($authUser, $recipient) {
                $q->where('user_id', $recipient->id)->where('blocked_id', $authUser->id);
            })->exists();

            if ($isBlocked) {
                return response()->json([
                    'status'                     => false,
                    'requires_subscription'      => false,
                    'requires_mutual_acceptance' => false,
                    'requires_verified_profile'  => false,
                    'code'                       => 'BLOCKED',
                    'message'                    => 'Communication is blocked between these users.',
                    'data'                       => ['messages' => []],
                ], 403);
            }

            $isMutuallyAccepted = $authUser->hasMutualAcceptanceWith($recipient->id);
            $msgPrivacy = $recipient->message_privacy ?? 'accepted_interest';

            if ($msgPrivacy === 'verified_only' && !$authUser->is_verified_profile && !$isMutuallyAccepted) {
                return response()->json([
                    'status'                     => false,
                    'requires_subscription'      => false,
                    'requires_mutual_acceptance' => false,
                    'requires_verified_profile'  => true,
                    'code'                       => 'VERIFIED_PROFILE_REQUIRED',
                    'message'                    => 'This member only allows messages from verified profiles.',
                    'data'                       => ['messages' => []],
                ], 403);
            }

            if ($msgPrivacy !== 'all_matches' && $msgPrivacy !== 'verified_only' && !$isMutuallyAccepted) {
                return response()->json([
                    'status'                     => false,
                    'requires_subscription'      => false,
                    'requires_mutual_acceptance' => true,
                    'requires_verified_profile'  => false,
                    'code'                       => 'MUTUAL_ACCEPTANCE_REQUIRED',
                    'message'                    => 'Both users must accept each other\'s requests before chatting is unlocked.',
                    'data'                       => ['messages' => []],
                ], 403);
            }
        }

        // Mark unread messages & notifications as read without extra overhead when none pending
        $hasUnreadMessages = Message::where('conversation_id', $conversation->id)
            ->where('sender_id', '!=', $authUser->id)
            ->whereNull('read_at')
            ->exists();
        if ($hasUnreadMessages) {
            Message::where('conversation_id', $conversation->id)
                ->where('sender_id', '!=', $authUser->id)
                ->whereNull('read_at')
                ->update(['read_at' => now()]);
        }

        if ($recipient) {
            UserNotification::where('user_id', $authUser->id)
                ->where('from_user_id', $recipient->id)
                ->where('type', 'new_message')
                ->whereNull('read_at')
                ->update(['read_at' => now()]);
        }

        $perPage = min(max((int) ($request->input('per_page', 50)), 1), 100);
        $query = $conversation->messages()
            ->where(function ($q) use ($authUser) {
                $q->where(function ($sq) use ($authUser) {
                    $sq->where('sender_id', $authUser->id)->where('is_deleted_by_sender', false);
                })->orWhere(function ($sq) use ($authUser) {
                    $sq->where('sender_id', '!=', $authUser->id)->where('is_deleted_by_receiver', false);
                });
            });

        $hasReplyColumn = $this->hasReplyToColumn();
        if ($hasReplyColumn) {
            $query->with('replyTo');
        }

        // Order descending to fetch the latest messages on page 1, then reverse for chronological display
        $paginated = $query
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate($perPage);

        $messages = collect($paginated->items())
            ->reverse()
            ->values()
            ->map(fn(Message $m) => $this->formatMessage($m, $authUser->id));

        $recipientPayload = null;
        if ($recipient) {
            $vis = $recipient->photo_visibility ?? 'public';
            $canViewPhoto = $authUser->id === $recipient->id || $authUser->isAdmin() || match ($vis) {
                'public', 'members'            => true,
                'accepted_interest', 'private' => $isMutuallyAccepted,
                'premium'                      => $hasActiveSub,
                default                        => true,
            };
            $isPhotoBlurred = !$canViewPhoto && $vis === 'private';
            $isPhotoHidden = !$canViewPhoto && $vis !== 'private';
            $rawPhoto = !$isPhotoHidden ? $recipient->photo_url : null;
            $viewerPhotoUrl = $rawPhoto ? $visibilityService->signStreamUrl($rawPhoto, $authUser, $recipient) : null;

            $recipientPayload = [
                'id'               => $recipient->id,
                'public_id'        => $recipient->public_id,
                'profile_id'       => $recipient->profile_id,
                'name'             => $recipient->name,
                'photo_url'        => $viewerPhotoUrl,
                'is_online'        => $recipient->isOnline(),
                'last_seen_at'     => $recipient->last_seen_at?->toIso8601String(),
                'can_view_photo'   => $canViewPhoto,
                'is_photo_blurred' => $isPhotoBlurred,
                'is_photo_hidden'  => $isPhotoHidden,
                'photo_visibility' => $vis,
            ];
        }

        return response()->json([
            'status'  => true,
            'message' => 'Messages retrieved successfully.',
            'data'    => [
                'conversation_id' => $conversation->id,
                'order'           => 'latest_first',
                'recipient'       => $recipientPayload,
                'messages'        => $messages,
                'current_page'    => $paginated->currentPage(),
                'last_page'       => $paginated->lastPage(),
                'per_page'        => $paginated->perPage(),
                'total'           => $paginated->total(),
            ],
        ]);
    }

    /**
     * Send Message in Conversation by Conversation ID
     * POST /api/v1/conversations/{id}/messages
     */
    public function send(Request $request, int $id): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'message'     => 'required_without_all:body,attachment|nullable|string|max:2000',
            'body'        => 'nullable|string|max:2000',
            'attachment'  => 'nullable|file|max:10240|mimes:jpeg,jpg,png,gif,webp,heic,heif,pdf,doc,docx',
            'reply_to_id' => 'nullable|integer',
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

        if (!$authUser->hasActiveSubscription()) {
            return response()->json([
                'status'                => false,
                'requires_subscription' => true,
                'code'                  => 'SUBSCRIPTION_REQUIRED',
                'message'               => 'An active subscription plan is required to send or reply to messages. Upgrade your subscription to continue.',
            ], 403);
        }

        $conversation = Conversation::where('id', $id)
            ->where(fn($q) => $q->where('user_one_id', $authUser->id)->orWhere('user_two_id', $authUser->id))
            ->first();

        if (!$conversation) {
            return response()->json([
                'status'  => false,
                'message' => 'Conversation not found.',
            ], 404);
        }

        $recipientId = $conversation->user_one_id === $authUser->id ? $conversation->user_two_id : $conversation->user_one_id;
        $recipient = User::find($recipientId);

        if (!$recipient || !$recipient->isOperable()) {
            return response()->json([
                'status'  => false,
                'message' => 'Recipient profile is unavailable or inactive.',
            ], 400);
        }

        $messageAccess = app(ProfileVisibilityService::class)->canMessageTarget($authUser, $recipient);
        if (!$messageAccess['allowed']) {
            return response()->json([
                'status'                     => false,
                'requires_subscription'      => (bool) ($messageAccess['requires_subscription'] ?? false),
                'requires_mutual_acceptance' => (bool) ($messageAccess['requires_mutual_acceptance'] ?? false),
                'requires_verified_profile'  => (bool) ($messageAccess['requires_verified_profile'] ?? false),
                'code'                       => $messageAccess['code'] ?? 'MESSAGE_RESTRICTED',
                'message'                    => $messageAccess['message'] ?? 'You cannot send messages to this member.',
            ], (int) ($messageAccess['status'] ?? 403));
        }

        $messageBody = trim((string) ($request->input('message') ?? $request->input('body') ?? ''));

        $attachmentPath = null;
        $attachmentType = null;
        if ($request->hasFile('attachment')) {
            $file = $request->file('attachment');
            $attachmentPath = app(MediaSecurityService::class)->sanitizeAndStoreChatAttachment($file, $authUser->id);
            if (!$attachmentPath) {
                return response()->json([
                    'status'  => false,
                    'message' => 'The attachment could not be verified or saved.',
                ], 422);
            }
            $mime = strtolower($file->getMimeType() ?: '');
            $ext = strtolower($file->getClientOriginalExtension() ?: '');
            $isImage = str_starts_with($mime, 'image/') || in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp', 'heic', 'heif', 'bmp'], true);
            $attachmentType = $isImage ? 'image' : 'file';
        }

        $hasReplyColumn = $this->hasReplyToColumn();
        $replyToId = null;
        if ($hasReplyColumn && $request->filled('reply_to_id')) {
            $candidateReplyId = (int) $request->input('reply_to_id');
            if ($candidateReplyId > 0) {
                $replyExists = Message::where('id', $candidateReplyId)
                    ->where('conversation_id', $conversation->id)
                    ->exists();
                if ($replyExists) {
                    $replyToId = $candidateReplyId;
                }
            }
        }

        $msg = DB::transaction(function () use ($conversation, $authUser, $recipient, $messageBody, $attachmentPath, $attachmentType, $hasReplyColumn, $replyToId) {
            $createData = [
                'conversation_id' => $conversation->id,
                'sender_id'       => $authUser->id,
                'body'            => $messageBody,
                'attachment'      => $attachmentPath,
                'attachment_type' => $attachmentType,
            ];
            if ($hasReplyColumn && $replyToId) {
                $createData['reply_to_id'] = $replyToId;
            }
            $msg = Message::create($createData);

            $conversation->update(['last_message_at' => now()]);

            UserNotification::create([
                'user_id'      => $recipient->id,
                'from_user_id' => $authUser->id,
                'type'         => 'new_message',
                'title'        => "New Message from {$authUser->name}",
                'message'      => Str::limit($messageBody ?: ($attachmentType === 'image' ? 'Sent a photo' : 'Sent an attachment'), 50),
                'link'         => '/chat/' . $conversation->id,
            ]);

            return $msg;
        });

        // Send push notification outside DB transaction so external HTTP calls never lock DB rows
        try {
            \App\Services\FirebaseNotificationService::sendChatMessage(
                $recipient->id,
                $authUser,
                $messageBody ?: ($attachmentType === 'image' ? 'Sent a photo' : 'Sent an attachment'),
                $conversation->id
            );
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('FCM Chat Message push failed: ' . $e->getMessage());
        }

        if ($hasReplyColumn && $msg->reply_to_id) {
            $msg->load('replyTo');
        }

        return response()->json([
            'status'  => true,
            'message' => 'Message sent successfully.',
            'data'    => [
                'message' => $this->formatMessage($msg, $authUser->id),
            ],
        ], 201);
    }

    /**
     * Send Message directly to User ID / Profile ID
     * POST /api/v1/chat/send
     */
    public function sendMessageToUser(Request $request): JsonResponse
    {
        $targetInput = $request->input('recipient_id') ?? $request->input('user_id') ?? $request->input('profile_id');
        $targetId = $this->resolveUserId($targetInput);

        if (!$targetId) {
            return response()->json([
                'status'  => false,
                'message' => 'User not found or invalid user identifier.',
            ], 404);
        }

        /** @var User $authUser */
        $authUser = $request->user();

        if ($targetId === $authUser->id) {
            return response()->json([
                'status'  => false,
                'message' => 'You cannot send a message to yourself.',
            ], 400);
        }

        $targetUser = User::find($targetId);
        if (!$targetUser || !$targetUser->isOperable() || $targetUser->isAdmin()) {
            return response()->json([
                'status'  => false,
                'message' => 'Recipient profile is unavailable or inactive.',
            ], 400);
        }

        $messageAccess = app(ProfileVisibilityService::class)->canMessageTarget($authUser, $targetUser);
        if (!$messageAccess['allowed']) {
            return response()->json([
                'status'                     => false,
                'requires_subscription'      => (bool) ($messageAccess['requires_subscription'] ?? false),
                'requires_mutual_acceptance' => (bool) ($messageAccess['requires_mutual_acceptance'] ?? false),
                'requires_verified_profile'  => (bool) ($messageAccess['requires_verified_profile'] ?? false),
                'code'                       => $messageAccess['code'] ?? 'MESSAGE_RESTRICTED',
                'message'                    => $messageAccess['message'] ?? 'You cannot send messages to this member.',
            ], (int) ($messageAccess['status'] ?? 403));
        }

        $userOneId = min($authUser->id, $targetId);
        $userTwoId = max($authUser->id, $targetId);

        $conversation = Conversation::firstOrCreate([
            'user_one_id' => $userOneId,
            'user_two_id' => $userTwoId,
        ]);

        return $this->send($request, $conversation->id);
    }

    /**
     * Mark All Messages in Conversation as Read
     * PUT /api/v1/conversations/{id}/read
     * POST /api/v1/conversations/{id}/read
     */
    public function markAsRead(Request $request, int $id): JsonResponse
    {
        /** @var User $authUser */
        $authUser = $request->user();

        $conversation = Conversation::where('id', $id)
            ->where(fn($q) => $q->where('user_one_id', $authUser->id)->orWhere('user_two_id', $authUser->id))
            ->first();

        if (!$conversation) {
            return response()->json([
                'status'  => false,
                'message' => 'Conversation not found.',
            ], 404);
        }

        $recipientId = $conversation->user_one_id === $authUser->id ? $conversation->user_two_id : $conversation->user_one_id;

        Message::where('conversation_id', $conversation->id)
            ->where('sender_id', '!=', $authUser->id)
            ->whereNull('read_at')
            ->update(['read_at' => now()]);

        UserNotification::where('user_id', $authUser->id)
            ->where('from_user_id', $recipientId)
            ->where('type', 'new_message')
            ->whereNull('read_at')
            ->update(['read_at' => now()]);

        return response()->json([
            'status'  => true,
            'message' => 'Conversation marked as read.',
            'data'    => [
                'unread_count' => 0,
            ],
        ]);
    }

    /**
     * Clear / Delete Conversation Messages for Logged-In User
     * DELETE /api/v1/conversations/{id}
     */
    public function deleteConversation(Request $request, int $id): JsonResponse
    {
        /** @var User $authUser */
        $authUser = $request->user();

        $conversation = Conversation::where('id', $id)
            ->where(fn($q) => $q->where('user_one_id', $authUser->id)->orWhere('user_two_id', $authUser->id))
            ->first();

        if (!$conversation) {
            return response()->json([
                'status'  => false,
                'message' => 'Conversation not found.',
            ], 404);
        }

        Message::where('conversation_id', $conversation->id)
            ->where('sender_id', $authUser->id)
            ->update(['is_deleted_by_sender' => true]);

        Message::where('conversation_id', $conversation->id)
            ->where('sender_id', '!=', $authUser->id)
            ->update(['is_deleted_by_receiver' => true]);

        return response()->json([
            'status'  => true,
            'message' => 'Conversation cleared successfully.',
        ]);
    }

    /**
     * Delete a single message for logged in user (or completely if both deleted)
     * DELETE /api/v1/conversations/{id}/messages/{messageId}
     * DELETE /api/v1/chat/messages/{id}
     */
    public function deleteMessage(Request $request, int $id = null, int $messageId = null): JsonResponse
    {
        $targetMessageId = $messageId ?? $id;
        /** @var User $authUser */
        $authUser = $request->user();

        $message = Message::with('conversation')->find($targetMessageId);
        if (!$message) {
            return response()->json(['status' => false, 'message' => 'Message not found.'], 404);
        }

        $conversation = $message->conversation;
        if (!$conversation || ($conversation->user_one_id !== $authUser->id && $conversation->user_two_id !== $authUser->id)) {
            return response()->json(['status' => false, 'message' => 'Unauthorized action.'], 403);
        }

        if ($message->sender_id === $authUser->id) {
            $message->update(['is_deleted_by_sender' => true]);
        } else {
            $message->update(['is_deleted_by_receiver' => true]);
        }

        if ($message->is_deleted_by_sender && $message->is_deleted_by_receiver) {
            $message->delete();
        }

        return response()->json([
            'status'  => true,
            'message' => 'Message deleted successfully.',
        ]);
    }

    /**
     * Set or Query typing status
     * POST /api/v1/conversations/{id}/typing
     */
    public function typing(Request $request, int $id): JsonResponse
    {
        /** @var User $authUser */
        $authUser = $request->user();

        $conversation = Conversation::where('id', $id)
            ->where(fn($q) => $q->where('user_one_id', $authUser->id)->orWhere('user_two_id', $authUser->id))
            ->first();

        if (!$conversation) {
            return response()->json(['status' => false, 'message' => 'Conversation not found.'], 404);
        }

        $isTyping = $request->boolean('is_typing', true);
        $cacheKey = "typing_{$conversation->id}_{$authUser->id}";

        if ($isTyping) {
            \Illuminate\Support\Facades\Cache::put($cacheKey, true, 10);
        } else {
            \Illuminate\Support\Facades\Cache::forget($cacheKey);
        }

        $recipientId = $conversation->user_one_id === $authUser->id ? $conversation->user_two_id : $conversation->user_one_id;
        $recipientTypingKey = "typing_{$conversation->id}_{$recipientId}";
        $isRecipientTyping = (bool) \Illuminate\Support\Facades\Cache::get($recipientTypingKey, false);

        return response()->json([
            'status' => true,
            'data'   => [
                'conversation_id'     => $conversation->id,
                'is_recipient_typing' => $isRecipientTyping,
            ],
        ]);
    }

    /**
     * Resolve user input (integer ID, profile_id, or public_id) to User ID.
     */
    protected function resolveUserId(mixed $input): ?int
    {
        if (empty($input)) return null;
        if (is_numeric($input)) return (int) $input;

        $str = trim((string) $input);
        if (preg_match('/^(BHM|BHF|BH)?\s*[-_]?\s*(\d+)$/i', $str, $m)) {
            return (int) $m[2];
        }

        $found = User::where('public_id', $str)->first();
        return $found?->id;
    }

    /**
     * Format Message model into clean JSON structure.
     * Redacts message content and attachments when viewer lacks an active subscription.
     */
    protected function formatMessage(Message $msg, int $authUserId, bool $canViewContent = true): array
    {
        if (!$canViewContent) {
            return [
                'id'              => $msg->id,
                'conversation_id' => $msg->conversation_id,
                'sender_id'       => $msg->sender_id,
                'is_me'           => $msg->sender_id === $authUserId,
                'message'         => 'New message • Upgrade subscription to read',
                'body'            => '',
                'is_locked'       => true,
                'attachment'      => null,
                'attachment_url'  => null,
                'attachment_type' => null,
                'read_at'         => $msg->read_at?->toIso8601String(),
                'is_read'         => $msg->read_at !== null,
                'created_at'      => $msg->created_at?->toIso8601String(),
            ];
        }

        $reqHost = request()?->getSchemeAndHttpHost();
        $attachmentUrlBase = $reqHost ? ($reqHost . '/api/v1/chat/attachment/') : url('/api/v1/chat/attachment/');
        $visibilityService = app(ProfileVisibilityService::class);

        $bodyText = $msg->body ?? $msg->message ?? '';
        $replyToData = null;
        if ($this->hasReplyToColumn() && $msg->reply_to_id) {
            $replyModel = $msg->relationLoaded('replyTo') ? $msg->replyTo : $msg->replyTo()->first();
            if ($replyModel) {
                $replyAttUrl = $replyModel->attachment
                    ? $visibilityService->signChatAttachmentUrl($attachmentUrlBase . $replyModel->id, $authUserId, $replyModel->id)
                    : null;
                $replyToData = [
                    'id'              => $replyModel->id,
                    'sender_id'       => $replyModel->sender_id,
                    'is_me'           => $replyModel->sender_id === $authUserId,
                    'message'         => $replyModel->body ?? $replyModel->message ?? '',
                    'body'            => $replyModel->body ?? $replyModel->message ?? '',
                    'attachment'      => $replyModel->attachment,
                    'attachment_url'  => $replyAttUrl,
                    'attachment_type' => $replyModel->attachment_type,
                ];
            }
        }

        $mainAttUrl = $msg->attachment
            ? $visibilityService->signChatAttachmentUrl($attachmentUrlBase . $msg->id, $authUserId, $msg->id)
            : null;

        return [
            'id'              => $msg->id,
            'conversation_id' => $msg->conversation_id,
            'sender_id'       => $msg->sender_id,
            'is_me'           => $msg->sender_id === $authUserId,
            'message'         => $bodyText,
            'body'            => $bodyText,
            'is_locked'       => false,
            'attachment'      => $msg->attachment,
            'attachment_url'  => $mainAttUrl,
            'attachment_type' => $msg->attachment_type,
            'reply_to_id'     => $this->hasReplyToColumn() ? $msg->reply_to_id : null,
            'reply_to'        => $replyToData,
            'read_at'         => $msg->read_at?->toIso8601String(),
            'is_read'         => $msg->read_at !== null,
            'created_at'      => $msg->created_at?->toIso8601String(),
        ];
    }

    protected function hasReplyToColumn(): bool
    {
        static $cached = null;
        if ($cached === null) {
            try {
                $cached = Schema::hasColumn('messages', 'reply_to_id');
            } catch (\Throwable $e) {
                $cached = false;
            }
        }
        return $cached;
    }

    /**
     * Stream Chat Attachment File
     * GET /api/v1/chat/attachment/{messageId}
     * GET /api/v1/conversations/{id}/messages/{messageId}/attachment
     */
    public function streamAttachment(Request $request, int $idOrMessageId, ?int $nestedMessageId = null)
    {
        $messageId = $nestedMessageId ?? $idOrMessageId;
        $visibilityService = app(ProfileVisibilityService::class);
        $authUser = $visibilityService->resolveViewerFromChatAttachmentRequest($request, $messageId);

        if (!$authUser || !$authUser->isOperable()) {
            return response()->json(['status' => false, 'message' => 'Unauthenticated.'], 401);
        }

        if (!$authUser->hasActiveSubscription()) {
            return response()->json([
                'status'                => false,
                'requires_subscription' => true,
                'code'                  => 'SUBSCRIPTION_REQUIRED',
                'message'               => 'An active subscription plan is required to view chat attachments.',
            ], 403);
        }

        $message = Message::with('conversation')->find($messageId);
        if (!$message || !$message->attachment) {
            return response()->json(['status' => false, 'message' => 'Attachment not found.'], 404);
        }

        $conversation = $message->conversation;

        if (!$conversation || ($conversation->user_one_id !== $authUser->id && $conversation->user_two_id !== $authUser->id)) {
            return response()->json(['status' => false, 'message' => 'Unauthorized access to chat attachment.'], 403);
        }

        $otherId = $conversation->user_one_id === $authUser->id ? $conversation->user_two_id : $conversation->user_one_id;
        $otherUser = User::find($otherId);

        if ($authUser->hasBlockedUser($otherId) || ($otherUser && $otherUser->hasBlockedUser($authUser->id))) {
            return response()->json(['status' => false, 'message' => 'Communication is blocked between users.'], 403);
        }

        $isAuthorizedParticipant = $authUser->hasMutualAcceptanceWith($otherId)
            || ($message->sender_id === $authUser->id)
            || ($otherUser && ($visibilityService->canMessageTarget($authUser, $otherUser)['allowed'] ?? false));

        if (!$isAuthorizedParticipant) {
            return response()->json([
                'status'                     => false,
                'requires_mutual_acceptance' => true,
                'code'                       => 'MUTUAL_ACCEPTANCE_REQUIRED',
                'message'                    => 'Mutual request acceptance is required to view chat attachments.',
            ], 403);
        }

        $path = $message->attachment;
        if (\Illuminate\Support\Facades\Storage::disk('public')->exists($path)) {
            return response()->file(\Illuminate\Support\Facades\Storage::disk('public')->path($path));
        }

        if (\Illuminate\Support\Facades\Storage::disk('local')->exists($path)) {
            return response()->file(\Illuminate\Support\Facades\Storage::disk('local')->path($path));
        }

        $privatePath = storage_path('app/private/' . $path);
        if (file_exists($privatePath)) {
            return response()->file($privatePath);
        }

        return response()->json(['status' => false, 'message' => 'Attachment file not found on disk.'], 404);
    }
}
