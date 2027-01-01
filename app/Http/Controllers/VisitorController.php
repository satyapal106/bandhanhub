<?php

namespace App\Http\Controllers;

use App\Models\ProfileVisitor;
use Illuminate\Support\Facades\Auth;

class VisitorController extends Controller
{

public function index()
    {
        $query = ProfileVisitor::where('profile_owner_id', Auth::id())
            ->whereHas('visitor', fn($q) => $q->excludeAdmins());

        $visitors = (clone $query)
            ->with(['visitor.profile', 'visitor.primaryPhoto'])
            ->orderByDesc('visited_at')
            ->paginate(15);

        $totalVisits = $query->count();

        return view('dashboard.visitors.index', compact('visitors', 'totalVisits'));
    }
}
