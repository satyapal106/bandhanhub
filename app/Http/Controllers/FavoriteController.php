<?php

namespace App\Http\Controllers;

use App\Models\Favorite;
use Illuminate\Support\Facades\Auth;

class FavoriteController extends Controller
{

public function index()
    {
        $favorites = Favorite::where('user_id', Auth::id())
            ->with(['favoriteUser.profile', 'favoriteUser.primaryPhoto'])
            ->latest()
            ->paginate(12);
        return view('dashboard.favorites.index', compact('favorites'));
    }

    public function toggle(int $userId)
    {
        $user     = Auth::user();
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
