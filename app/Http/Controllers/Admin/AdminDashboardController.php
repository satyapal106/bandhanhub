<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AccountDeletionLog;
use App\Models\Interest;
use App\Models\RestrictedIdentifier;
use App\Models\Subscription;
use App\Models\SuccessStory;
use App\Models\User;

class AdminDashboardController extends Controller
{
    public function index()
    {
        $stats = [
            'total_users'             => User::where('role', 'user')->count(),
            'active_users'            => User::where('role', 'user')->where('status', 'active')->where('is_active', true)->count(),
            'incomplete_users'        => User::where('role', 'user')->whereIn('status', ['incomplete', 'pending_verification'])->count(),
            'deactivated_users'       => User::where('role', 'user')->where('status', 'deactivated')->count(),
            'deletion_pending_users'  => User::where('role', 'user')->where('status', 'deletion_pending')->count(),
            'deleted_users'           => User::withTrashed()->where('role', 'user')->where('status', 'deleted')->count(),
            'suspended_users'         => User::where('role', 'user')->where('status', 'suspended')->count(),
            'banned_users'            => User::where('role', 'user')->where('status', 'blocked')->count(),
            'active_restrictions'     => RestrictedIdentifier::active()->count(),
            'verified_profiles'       => User::where('is_verified_profile', true)->count(),
            'premium_users'           => User::whereHas('profile', fn($q) => $q->where('is_premium', true))->count(),
            'total_interests'         => Interest::count(),
            'accepted_interests'      => Interest::where('status', 'accepted')->count(),
            'active_subscriptions'    => Subscription::where('status', 'active')->count(),
            'revenue'                 => Subscription::where('status', 'active')->sum('amount'),
            'pending_stories'         => SuccessStory::where('is_published', false)->count(),
        ];

        $deletionReasons = AccountDeletionLog::query()
            ->selectRaw('COALESCE(reason_code, "unspecified") as reason_code, COUNT(*) as total')
            ->groupBy('reason_code')
            ->orderByDesc('total')
            ->get()
            ->map(function ($row) {
                return [
                    'code'  => $row->reason_code,
                    'label' => AccountDeletionLog::REASON_OPTIONS[$row->reason_code] ?? ucfirst(str_replace('_', ' ', (string) $row->reason_code)),
                    'total' => (int) $row->total,
                ];
            });

        $newUsersChart = User::where('role', 'user')
            ->where('created_at', '>=', now()->subDays(29))
            ->selectRaw('DATE(created_at) as date, COUNT(*) as count')
            ->groupBy('date')
            ->orderBy('date')
            ->pluck('count', 'date');

        $recentUsers = User::where('role', 'user')->with('profile')->latest()->take(8)->get();

        return view('admin.dashboard', compact('stats', 'deletionReasons', 'newUsersChart', 'recentUsers'));
    }
}
