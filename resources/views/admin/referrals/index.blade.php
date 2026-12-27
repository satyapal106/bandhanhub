@extends('layouts.admin')

@section('title', 'Referral Program')
@section('page-title', 'Referrals & Free Trial Rewards')

@section('content')
<div class="space-y-6">

    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
            <p class="text-sm text-gray-500">Manage referral free-trial rewards, settings, and user referral logs.</p>
        </div>
        <button type="button" onclick="document.getElementById('addReferralModal').classList.remove('hidden')" class="px-4 py-2 bg-maroon hover:bg-gold text-white text-sm font-semibold rounded-lg shadow-sm transition flex items-center gap-2 self-start sm:self-auto cursor-pointer">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
            Add Referral
        </button>
    </div>

    @if(session('success'))
        <div class="bg-emerald-50 border border-emerald-200 text-emerald-700 px-4 py-3 rounded-lg text-sm font-medium">
            {{ session('success') }}
        </div>
    @endif

    @if(session('error'))
        <div class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-lg text-sm font-medium">
            {{ session('error') }}
        </div>
    @endif

    @if($errors->any())
        <div class="bg-red-50 border border-red-200 text-red-600 px-4 py-3 rounded-lg text-sm">
            <ul class="list-disc pl-5">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <!-- Stats Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4">
        <div class="bg-white p-5 rounded-xl border border-gray-200 shadow-sm">
            <span class="text-xs font-semibold uppercase text-gray-400">Total Referrals</span>
            <p class="text-2xl font-bold text-gray-900 mt-1">{{ number_format($stats['total']) }}</p>
        </div>
        <div class="bg-white p-5 rounded-xl border border-gray-200 shadow-sm">
            <span class="text-xs font-semibold uppercase text-gray-400">Completed</span>
            <p class="text-2xl font-bold text-emerald-600 mt-1">{{ number_format($stats['completed']) }}</p>
        </div>
        <div class="bg-white p-5 rounded-xl border border-gray-200 shadow-sm">
            <span class="text-xs font-semibold uppercase text-gray-400">Pending / Partial</span>
            <p class="text-2xl font-bold text-amber-600 mt-1">{{ number_format($stats['pending']) }}</p>
        </div>
        <div class="bg-white p-5 rounded-xl border border-gray-200 shadow-sm">
            <span class="text-xs font-semibold uppercase text-gray-400">Rejected</span>
            <p class="text-2xl font-bold text-red-600 mt-1">{{ number_format($stats['rejected']) }}</p>
        </div>
        <div class="bg-white p-5 rounded-xl border border-gray-200 shadow-sm">
            <span class="text-xs font-semibold uppercase text-gray-400">Total Trial Days Given</span>
            <p class="text-2xl font-bold text-maroon mt-1">{{ number_format($stats['total_days_granted']) }} Days</p>
        </div>
    </div>

    <!-- Referral Program Settings -->
    <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-6">
        <div class="flex items-center justify-between border-b border-gray-100 pb-4 mb-5">
            <div>
                <h3 class="text-lg font-bold text-gray-800">Referral Program Configuration</h3>
                <p class="text-xs text-gray-500">Control 2-day free trial rewards, triggers, and anti-abuse caps.</p>
            </div>
            <span class="px-3 py-1 rounded-full text-xs font-bold {{ $settings['is_enabled'] ? 'bg-emerald-100 text-emerald-700' : 'bg-gray-100 text-gray-600' }}">
                {{ $settings['is_enabled'] ? 'Program Active' : 'Program Paused' }}
            </span>
        </div>

        <form action="{{ route('admin.referrals.settings.update') }}" method="POST" class="space-y-5">
            @csrf
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">Reward Mode</label>
                    <select name="reward_mode" class="w-full border border-gray-300 rounded-lg p-2.5 text-sm focus:ring-maroon focus:border-maroon">
                        <option value="both" {{ $settings['reward_mode'] === 'both' ? 'selected' : '' }}>Both (Referrer + New Friend)</option>
                        <option value="referrer_only" {{ $settings['reward_mode'] === 'referrer_only' ? 'selected' : '' }}>Referrer Only</option>
                        <option value="friend_only" {{ $settings['reward_mode'] === 'friend_only' ? 'selected' : '' }}>New Friend Only</option>
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">Referrer Free Trial (Days)</label>
                    <input type="number" min="0" max="365" name="referrer_reward_days" value="{{ $settings['referrer_reward_days'] }}" class="w-full border border-gray-300 rounded-lg p-2.5 text-sm focus:ring-maroon focus:border-maroon" required>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">New Friend Free Trial (Days)</label>
                    <input type="number" min="0" max="365" name="friend_reward_days" value="{{ $settings['friend_reward_days'] }}" class="w-full border border-gray-300 rounded-lg p-2.5 text-sm focus:ring-maroon focus:border-maroon" required>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">Friend Reward Trigger</label>
                    <select name="friend_trigger" class="w-full border border-gray-300 rounded-lg p-2.5 text-sm focus:ring-maroon focus:border-maroon">
                        <option value="signup_otp" {{ $settings['friend_trigger'] === 'signup_otp' ? 'selected' : '' }}>Signup + OTP Verified</option>
                        <option value="signup" {{ $settings['friend_trigger'] === 'signup' ? 'selected' : '' }}>Immediate on Signup</option>
                        <option value="profile_complete" {{ $settings['friend_trigger'] === 'profile_complete' ? 'selected' : '' }}>Profile Completed</option>
                        <option value="admin_verified" {{ $settings['friend_trigger'] === 'admin_verified' ? 'selected' : '' }}>Admin Profile Verified</option>
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">Referrer Reward Trigger</label>
                    <select name="referrer_trigger" class="w-full border border-gray-300 rounded-lg p-2.5 text-sm focus:ring-maroon focus:border-maroon">
                        <option value="profile_complete" {{ $settings['referrer_trigger'] === 'profile_complete' ? 'selected' : '' }}>Friend Completes Profile</option>
                        <option value="signup_otp" {{ $settings['referrer_trigger'] === 'signup_otp' ? 'selected' : '' }}>Friend OTP Verified</option>
                        <option value="signup" {{ $settings['referrer_trigger'] === 'signup' ? 'selected' : '' }}>Immediate on Friend Signup</option>
                        <option value="admin_verified" {{ $settings['referrer_trigger'] === 'admin_verified' ? 'selected' : '' }}>Admin Verifies Friend</option>
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">Trial Features Plan</label>
                    <select name="trial_plan_id" class="w-full border border-gray-300 rounded-lg p-2.5 text-sm focus:ring-maroon focus:border-maroon">
                        <option value="">Auto (Lowest Paid Plan)</option>
                        @foreach($plans as $p)
                            <option value="{{ $p->id }}" {{ (int) ($settings['trial_plan_id'] ?? 0) === $p->id ? 'selected' : '' }}>
                                {{ $p->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">Min Profile Completion (%)</label>
                    <input type="number" min="0" max="100" name="min_profile_completion" value="{{ $settings['min_profile_completion'] }}" class="w-full border border-gray-300 rounded-lg p-2.5 text-sm focus:ring-maroon focus:border-maroon" required>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">Monthly Referrer Cap (0 = Unlimited)</label>
                    <input type="number" min="0" max="500" name="monthly_referrer_cap" value="{{ $settings['monthly_referrer_cap'] }}" class="w-full border border-gray-300 rounded-lg p-2.5 text-sm focus:ring-maroon focus:border-maroon" required>
                </div>

                <div class="flex flex-col justify-center gap-2 pt-4">
                    <label class="inline-flex items-center gap-2 text-sm font-medium text-gray-700 cursor-pointer">
                        <input type="hidden" name="is_enabled" value="0">
                        <input type="checkbox" name="is_enabled" value="1" class="rounded text-maroon focus:ring-maroon" {{ $settings['is_enabled'] ? 'checked' : '' }}>
                        Enable Referral Program
                    </label>
                    <label class="inline-flex items-center gap-2 text-sm font-medium text-gray-700 cursor-pointer">
                        <input type="hidden" name="require_photo_for_reward" value="0">
                        <input type="checkbox" name="require_photo_for_reward" value="1" class="rounded text-maroon focus:ring-maroon" {{ $settings['require_photo_for_reward'] ? 'checked' : '' }}>
                        Require Profile Photo for Profile Trigger
                    </label>
                </div>
            </div>

            <div>
                <label class="block text-xs font-semibold text-gray-700 mb-1">Google Play Store App Link</label>
                <input type="url" name="play_store_url" value="{{ $settings['play_store_url'] ?? 'https://play.google.com/store/apps/details?id=com.bandhanhub' }}" placeholder="https://play.google.com/store/apps/details?id=com.bandhanhub" class="w-full border border-gray-300 rounded-lg p-2.5 text-sm focus:ring-maroon focus:border-maroon">
            </div>

            <div>
                <label class="block text-xs font-semibold text-gray-700 mb-1">Share Message Template</label>
                <textarea name="share_message_template" rows="2" class="w-full border border-gray-300 rounded-lg p-2.5 text-sm focus:ring-maroon focus:border-maroon">{{ $settings['share_message_template'] }}</textarea>
                <p class="text-[11px] text-gray-400 mt-1">Placeholders: <code>{code}</code>, <code>{friend_days}</code>, <code>{referrer_days}</code>, <code>{link}</code>, <code>{play_store_url}</code>, <code>{web_link}</code></p>
            </div>

            <div class="flex justify-end">
                <button type="submit" class="px-5 py-2.5 bg-maroon hover:bg-gold text-white text-sm font-bold rounded-lg transition shadow-sm cursor-pointer">
                    Save Referral Settings
                </button>
            </div>
        </form>
    </div>

    <!-- Referrals History Table -->
    <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">
        <div class="p-5 border-b border-gray-100 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <h3 class="text-base font-bold text-gray-800">Referral Logs</h3>
            <form method="GET" action="{{ route('admin.referrals.index') }}" class="flex flex-wrap gap-2">
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Search name, phone, code..." class="border border-gray-300 rounded-lg px-3 py-1.5 text-xs focus:ring-maroon focus:border-maroon">
                <select name="status" class="border border-gray-300 rounded-lg px-3 py-1.5 text-xs focus:ring-maroon focus:border-maroon">
                    <option value="all">All Statuses</option>
                    <option value="pending" {{ request('status') === 'pending' ? 'selected' : '' }}>Pending</option>
                    <option value="friend_rewarded" {{ request('status') === 'friend_rewarded' ? 'selected' : '' }}>Friend Rewarded</option>
                    <option value="referrer_rewarded" {{ request('status') === 'referrer_rewarded' ? 'selected' : '' }}>Referrer Rewarded</option>
                    <option value="completed" {{ request('status') === 'completed' ? 'selected' : '' }}>Completed</option>
                    <option value="rejected" {{ request('status') === 'rejected' ? 'selected' : '' }}>Rejected</option>
                </select>
                <button type="submit" class="px-3 py-1.5 bg-gray-800 text-white text-xs font-semibold rounded-lg">Filter</button>
            </form>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-gray-50 text-gray-500 uppercase font-semibold border-b border-gray-100">
                    <tr>
                        <th class="px-4 py-3">Referrer</th>
                        <th class="px-4 py-3">Referred Friend</th>
                        <th class="px-4 py-3">Code</th>
                        <th class="px-4 py-3">Friend Qualification</th>
                        <th class="px-4 py-3">Rewards Granted</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse($referrals as $ref)
                        <tr class="hover:bg-gray-50/75">
                            <td class="px-4 py-3">
                                <div class="font-bold text-gray-900">{{ $ref->referrer?->name ?? 'User #' . $ref->referrer_id }}</div>
                                <div class="text-[11px] text-gray-500">{{ $ref->referrer?->phone ?? $ref->referrer?->email }}</div>
                            </td>
                            <td class="px-4 py-3">
                                <div class="font-bold text-gray-900">{{ $ref->referredUser?->name ?? 'User #' . $ref->referred_user_id }}</div>
                                <div class="text-[11px] text-gray-500">{{ $ref->referredUser?->phone ?? $ref->referredUser?->email }}</div>
                            </td>
                            <td class="px-4 py-3 font-mono font-bold text-maroon">{{ $ref->referral_code }}</td>
                            <td class="px-4 py-3">
                                <div>OTP: <span class="font-bold">{{ $ref->referredUser?->phone_verified ? 'Yes' : 'No' }}</span></div>
                                <div>Profile: <span class="font-bold">{{ $ref->referredUser?->profile?->profile_completion ?? 0 }}%</span></div>
                            </td>
                            <td class="px-4 py-3">
                                <div>Friend: <span class="font-bold text-emerald-700">{{ $ref->friend_reward_days > 0 ? $ref->friend_reward_days . ' Days' : '-' }}</span></div>
                                <div>Referrer: <span class="font-bold text-blue-700">{{ $ref->referrer_reward_days > 0 ? $ref->referrer_reward_days . ' Days' : '-' }}</span></div>
                            </td>
                            <td class="px-4 py-3">
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase
                                    {{ $ref->status === 'completed' ? 'bg-emerald-100 text-emerald-700' : ($ref->status === 'rejected' ? 'bg-red-100 text-red-700' : 'bg-amber-100 text-amber-700') }}">
                                    {{ str_replace('_', ' ', $ref->status) }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-right space-x-1">
                                @if(!in_array($ref->status, ['completed', 'rejected']))
                                    <form action="{{ route('admin.referrals.approve', $ref->id) }}" method="POST" class="inline">
                                        @csrf
                                        <button type="submit" class="px-2.5 py-1 bg-emerald-600 hover:bg-emerald-700 text-white rounded text-[11px] font-semibold cursor-pointer">Approve</button>
                                    </form>
                                    <form action="{{ route('admin.referrals.reject', $ref->id) }}" method="POST" class="inline" onsubmit="return confirm('Reject this referral?')">
                                        @csrf
                                        <button type="submit" class="px-2.5 py-1 bg-red-600 hover:bg-red-700 text-white rounded text-[11px] font-semibold cursor-pointer">Reject</button>
                                    </form>
                                @else
                                    <span class="text-gray-400">—</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-4 py-8 text-center text-gray-400">No referrals recorded yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($referrals->hasPages())
            <div class="p-4 border-t border-gray-100">
                {{ $referrals->links() }}
            </div>
        @endif
    </div>

</div>

<!-- Add Referral Modal -->
<div id="addReferralModal" class="fixed inset-0 bg-black/50 backdrop-blur-xs z-50 hidden flex items-center justify-center p-4">
    <div class="bg-white rounded-xl max-w-md w-full shadow-2xl border border-gray-100 overflow-hidden">
        <div class="p-5 border-b border-gray-100 flex justify-between items-center bg-gray-50">
            <h3 class="font-bold text-gray-800">Add Referral Manually</h3>
            <button type="button" onclick="document.getElementById('addReferralModal').classList.add('hidden')" class="text-gray-400 hover:text-gray-600 text-xl font-bold leading-none cursor-pointer">&times;</button>
        </div>
        <form action="{{ route('admin.referrals.store') }}" method="POST" class="p-6 space-y-4">
            @csrf
            <div>
                <label class="block text-xs font-semibold text-gray-700 mb-1">Referrer (Inviter User) *</label>
                <select name="referrer_id" required class="w-full px-3 py-2 bg-gray-50 border border-gray-200 rounded-lg text-sm focus:outline-none focus:border-maroon">
                    <option value="">-- Select Referrer --</option>
                    @foreach($users as $u)
                        <option value="{{ $u->id }}">{{ $u->name }} ({{ $u->phone ?? $u->email }}) — {{ $u->referral_code ?? 'No Code' }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-gray-700 mb-1">Referred Friend (New User) *</label>
                <select name="referred_user_id" required class="w-full px-3 py-2 bg-gray-50 border border-gray-200 rounded-lg text-sm focus:outline-none focus:border-maroon">
                    <option value="">-- Select Referred Friend --</option>
                    @foreach($unreferredUsers as $fu)
                        <option value="{{ $fu->id }}">{{ $fu->name }} ({{ $fu->phone ?? $fu->email }})</option>
                    @endforeach
                </select>
                <p class="text-[11px] text-gray-400 mt-1">Only users who do not already have a referral are listed.</p>
            </div>
            <div>
                <label class="inline-flex items-center gap-2 text-xs font-semibold text-gray-700 cursor-pointer">
                    <input type="hidden" name="grant_immediately" value="0">
                    <input type="checkbox" name="grant_immediately" value="1" checked class="rounded text-maroon focus:ring-maroon">
                    Grant Free Trial Days Immediately (Bypass OTP / Profile Triggers)
                </label>
            </div>
            <div class="pt-3 border-t border-gray-100 flex justify-end gap-2">
                <button type="button" onclick="document.getElementById('addReferralModal').classList.add('hidden')" class="px-4 py-2 bg-gray-100 text-gray-700 rounded-lg text-xs font-semibold hover:bg-gray-200 cursor-pointer">Cancel</button>
                <button type="submit" class="px-4 py-2 bg-maroon hover:bg-gold text-white rounded-lg text-xs font-bold cursor-pointer">Add Referral</button>
            </div>
        </form>
    </div>
</div>
@endsection
