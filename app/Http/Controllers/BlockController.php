<?php

namespace App\Http\Controllers;

use App\Models\BlockedUser;
use Illuminate\Support\Facades\Auth;

class BlockController extends Controller
{

public function block(int $userId)
    {
        $user = Auth::user();
        if ($user->id === $userId) return back()->withErrors(['error' => 'You cannot block yourself.']);
        BlockedUser::firstOrCreate(['user_id' => $user->id, 'blocked_id' => $userId]);
        return back()->with('success', 'User has been blocked.');
    }

    public function unblock(int $userId)
    {
        BlockedUser::where('user_id', Auth::id())->where('blocked_id', $userId)->delete();
        return back()->with('success', 'User has been unblocked.');
    }
}
