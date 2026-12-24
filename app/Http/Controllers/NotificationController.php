<?php

namespace App\Http\Controllers;

use App\Models\UserNotification;
use Illuminate\Support\Facades\Auth;

class NotificationController extends Controller
{

public function index()
    {
        $notifications = Auth::user()->notifications()->where('type', '!=', 'new_message')->paginate(20);
        return view('dashboard.notifications.index', compact('notifications'));
    }

    public function markRead(int $id)
    {
        Auth::user()->notifications()->findOrFail($id)->markAsRead();
        return back();
    }

    public function markAllRead()
    {
        Auth::user()->notifications()->whereNull('read_at')->update(['read_at' => now()]);
        return back()->with('success', 'All notifications marked as read.');
    }

    public function getUnread()
    {
        $user  = Auth::user();
        $notifs= $user->notifications()->where('type', '!=', 'new_message')->whereNull('read_at')->take(10)->get();
        return response()->json([
            'count'           => $user->unreadNotificationsCount(),
            'unread_messages' => $user->unreadMessagesCount(),
            'notifications'   => $notifs
        ]);
    }
}
