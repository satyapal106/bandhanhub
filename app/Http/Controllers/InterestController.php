<?php

namespace App\Http\Controllers;

use App\Models\Conversation;
use App\Models\Interest;
use App\Models\UserNotification;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class InterestController extends Controller
{

    public function received(Request $request)
    {
        $currentTab = $request->get('tab', 'received');

        $query = Interest::where('receiver_id', Auth::id())
            ->with(['sender.profile', 'sender.primaryPhoto']);

        if ($currentTab === 'filtered') {
            $query->where('status', 'filtered');
        } else {
            $query->where('status', '!=', 'filtered');
        }

        $interests = $query->latest()->paginate(15);

        return view('dashboard.interests.received', compact('interests', 'currentTab'));
    }

    public function sent()
    {
        $interests = Interest::where('sender_id', Auth::id())
            ->with(['receiver.profile', 'receiver.primaryPhoto'])
            ->latest()
            ->paginate(15);

        return view('dashboard.interests.sent', compact('interests'));
    }

    public function accepted()
    {
        $userId    = Auth::id();
        $interests = Interest::where('status', 'accepted')
            ->where(fn($q) => $q->where('sender_id', $userId)->orWhere('receiver_id', $userId))
            ->with(['sender.profile', 'sender.primaryPhoto', 'receiver.profile', 'receiver.primaryPhoto', 'conversation'])
            ->latest('responded_at')
            ->paginate(15);

        return view('dashboard.interests.accepted', compact('interests'));
    }

    public function declined()
    {
        $userId    = Auth::id();
        $interests = Interest::where('status', 'rejected')
            ->where(fn($q) => $q->where('sender_id', $userId)->orWhere('receiver_id', $userId))
            ->with(['sender.profile', 'sender.primaryPhoto', 'receiver.profile', 'receiver.primaryPhoto'])
            ->latest('responded_at')
            ->paginate(15);

        return view('dashboard.interests.declined', compact('interests'));
    }

    public function send(Request $request, int $receiverId)
    {
        $request->validate(['message' => 'nullable|string|max:500']);

        $sender   = Auth::user();
        $receiver = User::findOrFail($receiverId);

        // Guard: don't send to yourself
        if ($sender->id === $receiver->id) {
            return back()->withErrors(['error' => 'You cannot send interest to yourself.']);
        }

        // Guard: check receiver operability & exclude admins
        if (!$receiver->isOperable() || $receiver->isAdmin()) {
            return back()->withErrors(['error' => 'This profile is currently inactive or not verified.']);
        }

        // Guard: opposite gender check
        if (!empty($sender->gender) && !empty($receiver->gender)) {
            $senderIsMale = in_array(strtolower($sender->gender), ['male', 'man']);
            $receiverIsMale = in_array(strtolower($receiver->gender), ['male', 'man']);
            if ($senderIsMale === $receiverIsMale) {
                return back()->withErrors(['error' => 'Interest can only be sent to compatible opposite-gender profiles.']);
            }
        }

        // Guard: check if blocked
        if ($sender->hasBlockedUser($receiverId) || $receiver->hasBlockedUser($sender->id)) {
            return back()->withErrors(['error' => 'Unable to send interest.']);
        }

        // Guard: daily per-user rate limit (20 per day)
        $sentToday = Interest::where('sender_id', $sender->id)
            ->where('created_at', '>=', now()->subHours(24))
            ->count();
        if ($sentToday >= 20) {
            return back()->withErrors(['error' => 'You have reached your daily limit of 20 interest requests. Please try again tomorrow.']);
        }

        // If already connected (accepted in either direction), never require re-sending interest
        if ($sender->hasMutualAcceptanceWith($receiverId)) {
            if ($request->expectsJson()) {
                return response()->json(['success' => true, 'status' => 'accepted', 'is_mutually_accepted' => true]);
            }
            return back()->with('success', 'You are already connected with ' . $receiver->name . '!');
        }

        // Check existing interest in same direction
        $existing = Interest::where('sender_id', $sender->id)
            ->where('receiver_id', $receiverId)
            ->first();

        if ($existing) {
            return back()->withErrors(['error' => 'You have already sent an interest to this member.']);
        }

        $interest = Interest::create([
            'sender_id'   => $sender->id,
            'receiver_id' => $receiverId,
            'status'      => 'pending',
            'message'     => $request->message,
        ]);

        // Notify receiver
        UserNotification::send(
            $receiverId, 'interest_received',
            'New Interest Received!',
            "{$sender->name} has sent you an interest.",
            $sender->id,
            route('profile.show', $sender->public_id)
        );

        app(\App\Services\EmailNotificationService::class)->sendInterestReceived($receiver, $sender, $interest);

        if ($request->expectsJson()) {
            return response()->json(['success' => true, 'status' => 'pending']);
        }

        return back()->with('success', 'Interest sent to '.$receiver->name.'!');
    }

    public function accept(int $interestId)
    {
        $accepter = Auth::user();
        if (!$accepter || !$accepter->hasActiveSubscription()) {
            return back()->withErrors([
                'error' => 'An active subscription plan is required to accept interest requests. Please upgrade your membership.',
            ]);
        }

        $interest = Interest::where('receiver_id', Auth::id())
            ->where('status', 'pending')
            ->findOrFail($interestId);

        $interest->update(['status' => 'accepted', 'responded_at' => now()]);

        $isMutuallyAccepted = $accepter->hasMutualAcceptanceWith($interest->sender_id);

        if ($isMutuallyAccepted) {
            // Create conversation only after mutual acceptance by both users
            Conversation::firstOrCreate([
                'user_one_id' => min($interest->sender_id, $interest->receiver_id),
                'user_two_id' => max($interest->sender_id, $interest->receiver_id),
            ], ['interest_id' => $interest->id]);
        }

        // Notify sender
        UserNotification::send(
            $interest->sender_id, 'interest_accepted',
            'Interest Accepted! 🎉',
            $isMutuallyAccepted
                ? "{$accepter->name} accepted your interest! Mutual connection unlocked."
                : "{$accepter->name} accepted your interest! Accept mutually to unlock chat & contact details.",
            $accepter->id,
            route('profile.show', $accepter->public_id)
        );

        if ($interest->sender) {
            app(\App\Services\EmailNotificationService::class)->sendInterestAccepted($interest->sender, $accepter, $interest);
        }

        return back()->with(
            'success',
            $isMutuallyAccepted
                ? 'Mutual match unlocked! You can now start chatting.'
                : 'Interest accepted! Waiting for mutual request acceptance to unlock chat.'
        );
    }

    public function reject(int $interestId)
    {
        $interest = Interest::where('receiver_id', Auth::id())
            ->where('status', 'pending')
            ->findOrFail($interestId);

        $interest->update(['status' => 'rejected', 'responded_at' => now()]);

        return back()->with('success', 'Interest declined.');
    }

    public function withdraw(int $interestId)
    {
        $interest = Interest::where('sender_id', Auth::id())
            ->where('status', 'pending')
            ->findOrFail($interestId);

        $interest->delete();

        return back()->with('success', 'Interest withdrawn.');
    }
}
