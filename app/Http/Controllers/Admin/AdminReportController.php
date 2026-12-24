<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Profile;
use App\Models\Subscription;
use App\Models\Interest;
use App\Models\Favorite;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Carbon\Carbon;

class AdminReportController extends Controller
{

public function index(Request $request)
    {
        $startDate = $request->get('start_date', now()->subDays(30)->toDateString());
        $endDate = $request->get('end_date', now()->toDateString());

        // 1. User Growth
        $userGrowth = User::where('role', 'user')
            ->whereBetween('created_at', [$startDate . ' 00:00:00', $endDate . ' 23:59:59'])
            ->select(DB::raw('DATE(created_at) as date'), DB::raw('count(*) as count'))
            ->groupBy('date')
            ->pluck('count', 'date');

        // Fill missing dates in the range for the chart
        $period = new \DatePeriod(
             new \DateTime($startDate),
             new \DateInterval('P1D'),
             (new \DateTime($endDate))->modify('+1 day')
        );
        
        $chartData = [];
        foreach ($period as $date) {
            $d = $date->format('Y-m-d');
            $chartData[$d] = $userGrowth->get($d, 0);
        }

        // 2. Demographics (Gender, Religion)
        $genderDist = User::where('role', 'user')->groupBy('gender')
            ->select('gender', DB::raw('count(*) as count'))->pluck('count', 'gender')->toArray();
            
        $religionDist = Profile::groupBy('religion')
            ->select('religion', DB::raw('count(*) as count'))->pluck('count', 'religion')->toArray();

        // 3. Subscription Analytics
        $planDist = Subscription::where('status', 'active')->groupBy('plan')
            ->select('plan', DB::raw('count(*) as count'))->pluck('count', 'plan')->toArray();
            
        // Provide defaults if empty
        if(empty($planDist)) $planDist = ['free' => 0, 'gold' => 0, 'platinum' => 0];
        if(empty($genderDist)) $genderDist = ['male' => 0, 'female' => 0];

        $monthlyRev = Subscription::where('status', 'active')
            ->whereBetween('created_at', [now()->subMonths(5)->startOfMonth(), now()->endOfMonth()])
            ->select(DB::raw('DATE_FORMAT(created_at, "%Y-%m") as month'), DB::raw('SUM(amount) as total'))
            ->groupBy('month')->orderBy('month')
            ->pluck('total', 'month')->toArray();

        // 4. Profile & Status Stats
        $verifiedCount = User::where('is_verified_profile', true)->count();
        $unverifiedCount = User::where('role', 'user')->where('is_verified_profile', false)->count();
        $activeCount = User::where('is_active', true)->where('role', 'user')->count();
        $inactiveCount = User::where('is_active', false)->where('role', 'user')->count();

        // 5. Platform Activity
        $activityStats = [
            'interests_sent' => Interest::whereBetween('created_at', [$startDate . ' 00:00:00', $endDate . ' 23:59:59'])->count(),
            'interests_accepted' => Interest::where('status', 'accepted')->whereBetween('updated_at', [$startDate . ' 00:00:00', $endDate . ' 23:59:59'])->count(),
            'favorites' => Favorite::whereBetween('created_at', [$startDate . ' 00:00:00', $endDate . ' 23:59:59'])->count(),
        ];

        return view('admin.reports.index', compact(
            'startDate', 'endDate', 'chartData', 'genderDist', 'religionDist',
            'planDist', 'monthlyRev', 'verifiedCount', 'unverifiedCount',
            'activeCount', 'inactiveCount', 'activityStats'
        ));
    }

    public function exportCsv(Request $request)
    {
        $type = $request->get('type', 'users');
        $filename = "export_{$type}_" . now()->format('Ymd_His') . ".csv";

        $response = new StreamedResponse(function() use ($type) {
            $handle = fopen('php://output', 'w');
            
            if ($type === 'users') {
                fputcsv($handle, ['ID', 'Name', 'Email', 'Gender', 'Status', 'Verified', 'Joined At']);
                User::where('role', 'user')->chunk(100, function($users) use ($handle) {
                    foreach ($users as $user) {
                        fputcsv($handle, [
                            $user->id, $user->name, $user->email, $user->gender,
                            $user->is_active ? 'Active' : 'Inactive',
                            $user->is_verified_profile ? 'Yes' : 'No',
                            $user->created_at->format('Y-m-d H:i:s')
                        ]);
                    }
                });
            } elseif ($type === 'subscriptions') {
                fputcsv($handle, ['ID', 'User Name', 'User Email', 'Plan', 'Amount', 'Status', 'Starts At', 'Expires At']);
                Subscription::with('user')->chunk(100, function($subs) use ($handle) {
                    foreach ($subs as $sub) {
                        fputcsv($handle, [
                            $sub->id, $sub->user->name ?? 'Unknown', $sub->user->email ?? 'Unknown', $sub->plan,
                            $sub->amount, $sub->status, $sub->starts_at, $sub->expires_at
                        ]);
                    }
                });
            }
            fclose($handle);
        });

        $response->headers->set('Content-Type', 'text/csv');
        $response->headers->set('Content-Disposition', 'attachment; filename="'.$filename.'"');
        return $response;
    }
}
