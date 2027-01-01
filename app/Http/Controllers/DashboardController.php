<?php

namespace App\Http\Controllers;

use App\Models\Interest;
use App\Models\ProfileVisitor;
use App\Models\Subscription;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class DashboardController extends Controller
{

    public function index()
    {
        $user = Auth::user();

        if ($user->isAdmin()) {
            return redirect()->route('admin.dashboard');
        }

        $user->load(['profile', 'primaryPhoto']);

        $recentMatches = \App\Models\User::activeAndApproved()
            ->oppositeGenderOf($user)
            ->excludeUserAndBlocked($user)
            ->with(['profile', 'primaryPhoto'])
            ->latest()
            ->take(6)
            ->get()
            ->each(function ($matchUser) use ($user) {
                $matchUser->match_percentage = $user->calculateMatchScore($matchUser);
            });

        // Interests received (pending)
        $receivedInterests = Interest::where('receiver_id', $user->id)
            ->where('status', 'pending')
            ->with(['sender.profile', 'sender.primaryPhoto'])
            ->latest()
            ->take(5)
            ->get();

        // Recent visitors
        $recentVisitors = ProfileVisitor::where('profile_owner_id', $user->id)
            ->whereHas('visitor', fn($q) => $q->excludeAdmins())
            ->with(['visitor.profile', 'visitor.primaryPhoto'])
            ->latest('visited_at')
            ->take(6)
            ->get();

        // Accepted interests (connections)
        $acceptedCount = Interest::where(function($q) use ($user) {
            $q->where('sender_id', $user->id)->orWhere('receiver_id', $user->id);
        })->where('status', 'accepted')->count();

        // Stats
        $stats = [
            'profile_views'     => ProfileVisitor::where('profile_owner_id', $user->id)->count(),
            'interests_sent'    => Interest::where('sender_id', $user->id)->count(),
            'interests_received'=> Interest::where('receiver_id', $user->id)->count(),
            'connections'       => $acceptedCount,
        ];

        $subscription = $user->subscription;
        $completion   = $user->profile?->profile_completion ?? 0;
        $unreadNotifs = $user->unreadNotificationsCount();

        return view('dashboard.index', compact(
            'user', 'recentMatches', 'receivedInterests',
            'recentVisitors', 'stats', 'subscription', 'completion', 'unreadNotifs'
        ));
    }
}
