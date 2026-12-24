<?php

namespace App\Http\Controllers;

use App\Models\UserReport;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ReportController extends Controller
{

    public function report(Request $request, int $userId)
    {
        $reporterId = Auth::id();

        // 1. Prevent self-reporting
        if ($reporterId === $userId) {
            return back()->with('error', 'You cannot report your own account.');
        }

        // 2. Ensure target user exists
        $targetUser = \App\Models\User::findOrFail($userId);

        $allowedReasons = [
            'fake_profile',
            'inappropriate_photos',
            'abusive_behavior',
            'scam_or_fraud',
            'harassment',
            'other',
        ];

        $request->validate([
            'reason'  => 'required|string|in:' . implode(',', $allowedReasons),
            'details' => 'nullable|string|max:1000',
        ]);

        // 3. Duplicate check: prevent spamming duplicate reports in 24 hours
        $existing = UserReport::where('reporter_id', $reporterId)
            ->where('reported_id', $userId)
            ->where('created_at', '>=', now()->subHours(24))
            ->first();

        if ($existing) {
            return back()->with('info', 'You have already submitted a report for this profile recently.');
        }

        UserReport::create([
            'reporter_id' => $reporterId,
            'reported_id' => $userId,
            'reason'      => $request->reason,
            'details'     => $request->details,
        ]);

        return back()->with('success', 'Report submitted. Our team will review it shortly.');
    }
}
