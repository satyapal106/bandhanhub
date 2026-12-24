<?php

namespace App\Http\Controllers;

use App\Models\Conversation;
use App\Models\Message;
use App\Models\UserNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class ChatController extends Controller
{

    public function index()
    {
        $user = Auth::user();
        if (!$user || !$user->hasActiveSubscription()) {
            return redirect()->route('membership')->withErrors([
                'error' => 'Upgrade your subscription plan to read and send messages.',
            ]);
        }

        $userId        = Auth::id();
        $conversations = Conversation::where('user_one_id', $userId)
            ->orWhere('user_two_id', $userId)
            ->with(['userOne.profile', 'userOne.primaryPhoto', 'userTwo.profile', 'userTwo.primaryPhoto', 'latestMessage'])
            ->orderByDesc('last_message_at')
            ->get();

        $activeConversation = null;
        $messages           = collect();

        return view('dashboard.chat.index', compact('conversations', 'activeConversation', 'messages'));
    }

    public function conversation(int $conversationId)
    {
        $user = Auth::user();
        if (!$user || !$user->hasActiveSubscription()) {
            return redirect()->route('membership')->withErrors([
                'error' => 'Upgrade your subscription plan to read and send messages.',
            ]);
        }

        $userId        = Auth::id();
        $conversation  = Conversation::where(function ($q) use ($userId) {
            $q->where('user_one_id', $userId)->orWhere('user_two_id', $userId);
        })->findOrFail($conversationId);

        $otherId = $conversation->user_one_id === $userId ? $conversation->user_two_id : $conversation->user_one_id;
        if (!$user->hasMutualAcceptanceWith($otherId)) {
            return redirect()->route('chat.index')->withErrors([
                'error' => 'Mutual request acceptance from both users is required to unlock chatting.',
            ]);
        }

        $conversations = Conversation::where('user_one_id', $userId)
            ->orWhere('user_two_id', $userId)
            ->with(['userOne.profile', 'userOne.primaryPhoto', 'userTwo.profile', 'userTwo.primaryPhoto', 'latestMessage'])
            ->orderByDesc('last_message_at')
            ->get();

        $messages = $this->getMessagesFor($conversation, $userId);

        return view('dashboard.chat.index', compact('conversations', 'conversation', 'messages'));
    }

    public function send(Request $request, int $conversationId)
    {
        $sender = Auth::user();
        if (!$sender) {
            abort(403);
        }

        $userId       = $sender->id;
        $conversation = Conversation::where(function ($q) use ($userId) {
            $q->where('user_one_id', $userId)->orWhere('user_two_id', $userId);
        })->findOrFail($conversationId);

        $otherId   = $conversation->user_one_id === $userId ? $conversation->user_two_id : $conversation->user_one_id;
        $otherUser = \App\Models\User::findOrFail($otherId);

        // Security check: Blocked status runs BEFORE subscription check
        if ($sender->hasBlockedUser($otherId) || $otherUser->hasBlockedUser($userId)) {
            abort(403, 'Communication is blocked between these users.');
        }

        if (!$sender->hasActiveSubscription()) {
            if ($request->expectsJson() || $request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success'               => false,
                    'requires_subscription' => true,
                    'message'               => 'An active subscription plan is required to send messages.',
                ], 403);
            }
            return redirect()->route('membership')->withErrors([
                'error' => 'An active subscription plan is required to send messages.',
            ]);
        }

        $request->validate([
            'body'       => 'required_without:attachment|nullable|string|max:2000',
            'attachment' => 'nullable|file|max:10240|mimes:jpeg,jpg,png,gif,pdf,doc,docx',
        ]);

        // Security check: Mutual acceptance required
        if (!$sender->hasMutualAcceptanceWith($otherId)) {
            if ($request->expectsJson() || $request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success'                    => false,
                    'requires_mutual_acceptance' => true,
                    'message'                    => 'Mutual request acceptance from both users is required to send messages.',
                ], 403);
            }
            return back()->withErrors([
                'error' => 'Mutual request acceptance from both users is required to send messages.',
            ]);
        }

        // Security check: Recipient account active
        if (!$otherUser->isOperable()) {
            abort(403, 'The recipient account is no longer active.');
        }

        $attachmentPath = null;
        $attachmentType = null;
        if ($request->hasFile('attachment')) {
            $file = $request->file('attachment');
            $attachmentPath = app(\App\Services\MediaSecurityService::class)->sanitizeAndStoreChatAttachment($file, $userId);
            if (!$attachmentPath) {
                return back()->withErrors(['attachment' => 'The attachment could not be securely verified or uploaded.']);
            }
            $mime = $file->getMimeType();
            $attachmentType = str_contains($mime, 'image') ? 'image' : 'file';
        }

        $message = Message::create([
            'conversation_id' => $conversation->id,
            'sender_id'       => $userId,
            'body'            => $request->body,
            'attachment'      => $attachmentPath,
            'attachment_type' => $attachmentType,
        ]);

        $conversation->update(['last_message_at' => now()]);

        // Notify other user
        UserNotification::send(
            $otherId, 'new_message',
            'New Message',
            "{$sender->name} sent you a message.",
            $userId,
            route('chat.conversation', $conversation->id)
        );

        if ($request->expectsJson() || $request->ajax() || $request->wantsJson()) {
            return response()->json(['success' => true, 'message' => $message->load('sender')]);
        }

        return back();
    }

    public function fetchMessages(int $conversationId)
    {
        $user = Auth::user();
        if (!$user || !$user->hasActiveSubscription()) {
            return response()->json([
                'success'               => false,
                'requires_subscription' => true,
                'message'               => 'Upgrade your subscription plan to view messages.',
                'messages'              => [],
            ], 403);
        }

        $userId       = Auth::id();
        $conversation = Conversation::where(function ($q) use ($userId) {
            $q->where('user_one_id', $userId)->orWhere('user_two_id', $userId);
        })->findOrFail($conversationId);

        $otherUser = $conversation->otherUser($userId);
        if (!$user->hasMutualAcceptanceWith($otherUser->id)) {
            return response()->json([
                'success'                    => false,
                'requires_mutual_acceptance' => true,
                'message'                    => 'Mutual request acceptance from both users is required to view messages.',
                'messages'                   => [],
            ], 403);
        }

        $messages  = $this->getMessagesFor($conversation, $userId);

        $conversations = Conversation::where('user_one_id', $userId)
            ->orWhere('user_two_id', $userId)
            ->with(['latestMessage'])
            ->get();

        $conversationsData = $conversations->map(function ($c) use ($userId) {
            $other = $c->otherUser($userId);
            return [
                'id'             => $c->id,
                'other_id'       => $other->id,
                'is_online'      => $other->isOnline(),
                'unread'         => $c->unreadCountFor($userId),
                'latest_message' => $c->latestMessage ? ($c->latestMessage->body ?? '📎 Attachment') : 'No messages yet',
            ];
        });

        return response()->json([
            'success'       => true,
            'messages'      => $messages,
            'unread_total'  => Auth::user()->unreadMessagesCount(),
            'other_user'    => [
                'id'        => $otherUser->id,
                'name'      => $otherUser->name,
                'is_online' => $otherUser->isOnline(),
                'last_seen' => $otherUser->isOnline() 
                    ? '● Online now' 
                    : 'Last seen ' . ($otherUser->last_seen_at ? $otherUser->last_seen_at->diffForHumans() : 'recently'),
            ],
            'conversations' => $conversationsData,
        ]);
    }

    private function getMessagesFor(Conversation $conversation, int $userId)
    {
        $otherUserId = $conversation->user_one_id === $userId ? $conversation->user_two_id : $conversation->user_one_id;

        // Mark messages as read
        Message::where('conversation_id', $conversation->id)
            ->where('sender_id', '!=', $userId)
            ->whereNull('read_at')
            ->update(['read_at' => now()]);

        // Mark corresponding chat notifications from this sender as read
        UserNotification::where('user_id', $userId)
            ->where('from_user_id', $otherUserId)
            ->where('type', 'new_message')
            ->whereNull('read_at')
            ->update(['read_at' => now()]);

        return $conversation->messages()
            ->with('sender.primaryPhoto')
            ->latest()
            ->take(50)
            ->get()
            ->reverse()
            ->values();
    }

    public function streamAttachment(int $messageId)
    {
        $user    = Auth::user();
        if (!$user || !$user->hasActiveSubscription()) {
            abort(403, 'An active subscription plan is required to view chat attachments.');
        }

        $message = Message::with('conversation')->findOrFail($messageId);
        $userId  = Auth::id();

        $conversation = $message->conversation;
        if ($userId !== $conversation->user_one_id && $userId !== $conversation->user_two_id) {
            abort(403, 'Unauthorized access to chat attachment.');
        }

        $otherId   = $conversation->user_one_id === $userId ? $conversation->user_two_id : $conversation->user_one_id;
        if (!$user->hasMutualAcceptanceWith($otherId)) {
            abort(403, 'Mutual request acceptance from both users is required to view chat attachments.');
        }

        $otherUser = \App\Models\User::find($otherId);

        if (!$otherUser || !$otherUser->isOperable()) {
            abort(403, 'The conversation participant account is no longer operable.');
        }

        if ($user->hasBlockedUser($otherId) || $otherUser->hasBlockedUser($userId)) {
            abort(403, 'Communication is blocked between these users.');
        }

        $path = $message->attachment;
        if (!$path) {
            abort(404, 'Attachment not found.');
        }

        if (Storage::disk('local')->exists($path)) {
            return Storage::disk('local')->response($path);
        }

        abort(404, 'Attachment file not found.');
    }
}
