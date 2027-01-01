<?php

namespace App\Http\Controllers;

use App\Models\Favorite;
use Illuminate\Support\Facades\Auth;

class FavoriteController extends Controller
{

public function index()
    {
        $favorites = Favorite::where('user_id', Auth::id())
            ->whereHas('favoriteUser', fn($q) => $q->excludeAdmins()->whereNull('deleted_at'))
            ->with(['favoriteUser.profile', 'favoriteUser.primaryPhoto'])
            ->latest()
            ->paginate(12);
        return view('dashboard.favorites.index', compact('favorites'));
    }

    public function toggle(int $userId)
    {
        $user       = Auth::user();
        $targetUser = \App\Models\User::find($userId);
        if (!$targetUser || $targetUser->isAdmin()) {
            if (request()->expectsJson()) {
                return response()->json(['success' => false, 'message' => 'Profile not found.'], 404);
            }
            return back()->withErrors(['error' => 'Profile not found.']);
        }
        $favorite = Favorite::where('user_id', $user->id)->where('favorite_user_id', $userId)->first();

        if ($favorite) {
            $favorite->delete();
            $status = 'removed';
        } else {
            Favorite::create(['user_id' => $user->id, 'favorite_user_id' => $userId]);
            $status = 'added';
        }

        if (request()->expectsJson()) {
            return response()->json(['success' => true, 'status' => $status]);
        }
        return back()->with('success', $status === 'added' ? 'Profile shortlisted!' : 'Removed from favorites.');
    }
}
