<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Plan;
use App\Models\Referral;
use App\Models\SiteSetting;
use App\Models\User;
use App\Services\ReferralService;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;

class AdminReferralController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('role:Super Admin|Admin'),
        ];
    }

    public function index(Request $request)
    {
        $settings = SiteSetting::getReferralSettings();
        $plans = Plan::where('is_active', true)
            ->orderBy('sort_order')
            ->get()
            ->filter(fn (Plan $p) => !$p->isFreePlan())
            ->values();

        $stats = [
            'total'              => Referral::count(),
            'completed'          => Referral::where('status', Referral::STATUS_COMPLETED)->count(),
            'pending'            => Referral::whereIn('status', [Referral::STATUS_PENDING, Referral::STATUS_FRIEND_REWARDED, Referral::STATUS_REFERRER_REWARDED])->count(),
            'rejected'           => Referral::where('status', Referral::STATUS_REJECTED)->count(),
            'total_days_granted' => (int) Referral::sum('referrer_reward_days') + (int) Referral::sum('friend_reward_days'),
        ];

        $query = Referral::with(['referrer', 'referredUser.profile']);

        if ($request->filled('status') && $request->status !== 'all') {
            $query->where('status', $request->status);
        }

        if ($request->filled('search')) {
            $s = trim((string) $request->search);
            $query->where(function ($q) use ($s) {
                $q->where('referral_code', 'like', "%{$s}%")
                    ->orWhereHas('referrer', fn ($rq) => $rq->where('name', 'like', "%{$s}%")->orWhere('email', 'like', "%{$s}%")->orWhere('phone', 'like', "%{$s}%"))
                    ->orWhereHas('referredUser', fn ($fq) => $fq->where('name', 'like', "%{$s}%")->orWhere('email', 'like', "%{$s}%")->orWhere('phone', 'like', "%{$s}%"));
            });
        }

        $referrals = $query->latest()->paginate(20)->withQueryString();

        $users = User::where('role', 'user')
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name', 'email', 'phone', 'referral_code', 'referred_by_user_id']);

        $referredIds = Referral::pluck('referred_user_id')->all();
        $unreferredUsers = $users->reject(fn ($u) => in_array($u->id, $referredIds, true))->values();

        return view('admin.referrals.index', compact('settings', 'plans', 'stats', 'referrals', 'users', 'unreferredUsers'));
    }

    public function store(Request $request, ReferralService $referralService)
    {
        $request->validate([
            'referrer_id'      => 'required|exists:users,id|different:referred_user_id',
            'referred_user_id' => 'required|exists:users,id|different:referrer_id',
            'grant_immediately'=> 'nullable|boolean',
        ], [
            'referrer_id.different'      => 'Referrer and Referred Friend cannot be the same user.',
            'referred_user_id.different' => 'Referrer and Referred Friend cannot be the same user.',
        ]);

        $referrer = User::findOrFail($request->referrer_id);
        $friend = User::findOrFail($request->referred_user_id);

        if (Referral::where('referred_user_id', $friend->id)->exists()) {
            return back()->with('error', "{$friend->name} already has a referral record.");
        }

        $code = $referralService->ensureUserReferralCode($referrer);

        $referral = Referral::create([
            'referrer_id'      => $referrer->id,
            'referred_user_id' => $friend->id,
            'referral_code'    => $code,
            'status'           => Referral::STATUS_PENDING,
            'ip_address'       => $request->ip(),
            'meta'             => ['source' => 'admin_manual', 'created_by' => auth()->id()],
        ]);

        $friend->forceFill([
            'referred_by_user_id' => $referrer->id,
            'referred_by_code'    => $code,
        ])->save();

        if ($request->boolean('grant_immediately')) {
            $referralService->forceApproveReferral($referral, auth()->user());
            return redirect()->route('admin.referrals.index')
                ->with('success', "Referral added and trial rewards granted for {$referrer->name} & {$friend->name}.");
        }

        $referralService->evaluateTriggersForUser($friend->fresh(), 'admin_manual');

        return redirect()->route('admin.referrals.index')
            ->with('success', "Referral added between {$referrer->name} and {$friend->name}.");
    }

    public function updateSettings(Request $request)
    {
        $validated = $request->validate([
            'is_enabled'               => 'boolean',
            'reward_mode'              => 'required|in:both,referrer_only,friend_only',
            'referrer_reward_days'     => 'required|integer|min:0|max:365',
            'friend_reward_days'       => 'required|integer|min:0|max:365',
            'trial_plan_id'            => 'nullable|exists:plans,id',
            'friend_trigger'           => 'required|in:signup,signup_otp,profile_complete,admin_verified',
            'referrer_trigger'         => 'required|in:signup,signup_otp,profile_complete,admin_verified',
            'min_profile_completion'   => 'required|integer|min:0|max:100',
            'require_photo_for_reward' => 'boolean',
            'monthly_referrer_cap'     => 'required|integer|min:0|max:500',
            'play_store_url'           => 'nullable|url|max:300',
            'share_message_template'   => 'required|string|max:500',
        ]);

        $payload = [
            'is_enabled'               => $request->boolean('is_enabled'),
            'reward_mode'              => $validated['reward_mode'],
            'referrer_reward_days'     => (int) $validated['referrer_reward_days'],
            'friend_reward_days'       => (int) $validated['friend_reward_days'],
            'trial_plan_id'            => !empty($validated['trial_plan_id']) ? (int) $validated['trial_plan_id'] : null,
            'friend_trigger'           => $validated['friend_trigger'],
            'referrer_trigger'         => $validated['referrer_trigger'],
            'min_profile_completion'   => (int) $validated['min_profile_completion'],
            'require_photo_for_reward' => $request->boolean('require_photo_for_reward'),
            'monthly_referrer_cap'     => (int) $validated['monthly_referrer_cap'],
            'play_store_url'           => !empty($validated['play_store_url']) ? trim($validated['play_store_url']) : 'https://play.google.com/store/apps/details?id=com.bandhanhub',
            'share_message_template'   => trim($validated['share_message_template']),
        ];

        SiteSetting::set('referral_settings', $payload, 'referral', 'Referral Program Configuration');

        activity()->causedBy(auth()->user())->withProperties($payload)->log('Updated referral program settings');

        return redirect()->route('admin.referrals.index')->with('success', 'Referral program settings updated successfully.');
    }

    public function approve(Referral $referral, ReferralService $referralService)
    {
        $referralService->forceApproveReferral($referral, auth()->user());

        return back()->with('success', 'Referral approved and free trial days granted.');
    }

    public function reject(Request $request, Referral $referral, ReferralService $referralService)
    {
        $request->validate([
            'reason' => 'nullable|string|max:255',
        ]);

        $referralService->rejectReferral($referral, auth()->user(), $request->input('reason'));

        return back()->with('success', 'Referral marked as rejected.');
    }
}
