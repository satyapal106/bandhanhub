<?php

namespace App\Http\Controllers;

use App\Models\ProfileVisitor;
use Illuminate\Support\Facades\Auth;

class VisitorController extends Controller
{

public function index()
    {
        $visitors = ProfileVisitor::where('profile_owner_id', Auth::id())
            ->with(['visitor.profile', 'visitor.primaryPhoto'])
            ->orderByDesc('visited_at')
            ->paginate(15);

        $totalVisits = ProfileVisitor::where('profile_owner_id', Auth::id())->count();

        return view('dashboard.visitors.index', compact('visitors', 'totalVisits'));
    }
}
