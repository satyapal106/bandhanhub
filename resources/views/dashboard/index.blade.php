@extends('layouts.dashboard')

@section('title', 'Dashboard')
@section('page-title', 'Dashboard')
@section('page-subtitle', 'Welcome back, ' . $user->name . '! Here\'s your overview.')

@section('styles')
<style>
    .stat-card {
        background: white;
        border-radius: 1rem;
        border: 1px solid rgba(200,155,60,0.1);
        transition: all 0.2s ease;
    }
    .stat-card:hover { transform: translateY(-3px); box-shadow: 0 12px 30px rgba(0,0,0,0.08); }

    .profile-card-dash {
        background: white;
        border-radius: 1rem;
        border: 1px solid rgba(200,155,60,0.1);
        overflow: hidden;
        transition: all 0.2s ease;
    }
    .profile-card-dash:hover { transform: translateY(-3px); box-shadow: 0 12px 30px rgba(0,0,0,0.1); }

    .verified-badge-sm {
        background: linear-gradient(135deg, #8d1329, #c89b3c);
        color: white;
        font-size: 0.65rem;
        padding: 2px 6px;
        border-radius: 9999px;
        font-weight: 600;
    }

    .interest-item:hover { background: #faf7f2; }
    .completion-circle { transform: rotate(-90deg); }

    @keyframes countUp { from { opacity: 0; transform: translateY(10px); } to { opacity: 1; transform: translateY(0); } }
    .stat-number { animation: countUp 0.6s ease forwards; }
</style>
@endsection

@section('content')
<div class="space-y-6 animate-fadeIn">

    {{-- ── Profile Completion Banner ────────────────────────────────────── --}}
    @if($completion < 80)
    <div class="bg-gradient-to-r from-maroon to-[#b5193a] rounded-2xl p-5 sm:p-6 text-white relative overflow-hidden">
        <div class="absolute right-0 top-0 w-32 h-32 bg-white/5 rounded-full -translate-y-8 translate-x-8"></div>
        <div class="absolute right-16 bottom-0 w-20 h-20 bg-white/5 rounded-full translate-y-6"></div>
        <div class="relative z-10 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
            <div>
                <h3 class="font-serif text-xl font-bold mb-1">Complete Your Profile</h3>
                <p class="text-white/80 text-sm">Your profile is {{ $completion }}% complete. A complete profile gets 5x more matches!</p>
                <div class="mt-3 flex items-center gap-3">
                    <div class="flex-1 max-w-xs h-2 bg-white/20 rounded-full overflow-hidden">
                        <div class="h-full bg-gold rounded-full transition-all duration-1000" style="width: {{ $completion }}%"></div>
                    </div>
                    <span class="text-gold font-bold text-sm">{{ $completion }}%</span>
                </div>
            </div>
            <a href="{{ route('profile.edit') }}"
               class="flex-shrink-0 bg-gold text-darkgray font-bold px-5 py-2.5 rounded-full text-sm hover:bg-yellow-400 transition-colors shadow-lg">
                Complete Profile →
            </a>
        </div>
    </div>
    @endif

    {{-- ── Stats Grid ──────────────────────────────────────────────────── --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 sm:gap-6">
        @php
            $statItems = [
                [
                    'label'       => 'Profile Views',
                    'value'       => $stats['profile_views'],
                    'icon'        => 'M15 12a3 3 0 11-6 0 3 3 0 016 0z M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z',
                    'gradient'    => 'from-maroon/10 via-gold/5 to-maroon/5',
                    'iconBg'      => 'bg-gradient-to-br from-maroon to-[#b5193a]',
                    'borderColor' => 'border-maroon/20 hover:border-maroon/50',
                    'glow'        => 'shadow-maroon/5 hover:shadow-maroon/15',
                    'badge'       => '👁️ Views',
                ],
                [
                    'label'       => 'Interests Sent',
                    'value'       => $stats['interests_sent'],
                    'icon'        => 'M12 19l9 2-9-18-9 18 9-2zm0 0v-8',
                    'gradient'    => 'from-gold/15 via-gold/5 to-maroon/10',
                    'iconBg'      => 'bg-gradient-to-br from-gold to-[#d4af37]',
                    'borderColor' => 'border-gold/30 hover:border-gold/60',
                    'glow'        => 'shadow-gold/5 hover:shadow-gold/15',
                    'badge'       => '💌 Sent',
                ],
                [
                    'label'       => 'Interests Received',
                    'value'       => $stats['interests_received'],
                    'icon'        => 'M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z',
                    'gradient'    => 'from-maroon/10 via-gold/10 to-maroon/15',
                    'iconBg'      => 'bg-gradient-to-br from-maroon via-[#a01630] to-gold',
                    'borderColor' => 'border-maroon/20 hover:border-gold/50',
                    'glow'        => 'shadow-maroon/5 hover:shadow-gold/15',
                    'badge'       => '💖 Received',
                ],
                [
                    'label'       => 'Connections',
                    'value'       => $stats['connections'],
                    'icon'        => 'M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z',
                    'gradient'    => 'from-gold/20 via-maroon/5 to-gold/10',
                    'iconBg'      => 'bg-gradient-to-br from-[#c89b3c] to-[#8d1329]',
                    'borderColor' => 'border-gold/30 hover:border-maroon/40',
                    'glow'        => 'shadow-gold/5 hover:shadow-maroon/15',
                    'badge'       => '🤝 Matches',
                ],
            ];
        @endphp

        @foreach($statItems as $i => $stat)
        <div class="relative overflow-hidden bg-white rounded-3xl p-5 sm:p-6 border {{ $stat['borderColor'] }} shadow-lg {{ $stat['glow'] }} transition-all duration-300 hover:-translate-y-1.5 group">
            {{-- Ambient Background Glow --}}
            <div class="absolute -right-8 -bottom-8 w-32 h-32 bg-gradient-to-br {{ $stat['gradient'] }} rounded-full blur-2xl group-hover:scale-150 transition-transform duration-500 pointer-events-none"></div>

            <div class="relative z-10 flex items-center justify-between mb-4">
                {{-- Icon Badge --}}
                <div class="{{ $stat['iconBg'] }} text-white w-12 h-12 rounded-2xl flex items-center justify-center shadow-md group-hover:scale-110 transition-transform duration-300">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="{{ $stat['icon'] }}"/>
                    </svg>
                </div>
                <span class="text-[11px] font-extrabold px-2.5 py-1 rounded-full bg-cream/80 border border-gold/20 text-darkgray uppercase tracking-wider group-hover:border-gold/50 transition-colors">
                    {{ $stat['badge'] }}
                </span>
            </div>

            <div class="relative z-10">
                <div class="font-serif text-3xl sm:text-4xl font-extrabold text-darkgray tracking-tight group-hover:text-maroon transition-colors">
                    {{ number_format($stat['value']) }}
                </div>
                <div class="text-xs sm:text-sm font-semibold text-gray-500 mt-1 flex items-center gap-1">
                    <span>{{ $stat['label'] }}</span>
                </div>
            </div>
        </div>
        @endforeach
    </div>

    {{-- ── Main Grid: Matches + Sidebar ───────────────────────────────── --}}
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

        {{-- Recent Matches --}}
        <div class="lg:col-span-2">
            <div class="flex items-center justify-between mb-4">
                <h2 class="font-serif text-xl font-bold text-darkgray">Recent Matches</h2>
                <a href="{{ route('search') }}" class="text-sm text-maroon font-semibold hover:text-gold transition-colors">View All →</a>
            </div>

            @if($recentMatches->isEmpty())
            <div class="bg-white rounded-2xl border border-gold/10 p-12 text-center">
                <div class="w-16 h-16 mx-auto mb-4 bg-cream rounded-full flex items-center justify-center">
                    <svg class="w-8 h-8 text-gray-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z"/>
                    </svg>
                </div>
                <h3 class="font-serif text-lg font-bold text-darkgray mb-2">No Matches Yet</h3>
                <p class="text-gray-500 text-sm mb-4">Complete your profile to start seeing matches.</p>
                <a href="{{ route('profile.edit') }}" class="inline-block bg-maroon text-white px-5 py-2.5 rounded-full text-sm font-semibold hover:bg-gold transition-colors">Complete Profile</a>
            </div>
            @else
            <div class="grid grid-cols-2 sm:grid-cols-3 gap-4">
                @foreach($recentMatches as $match)
                <div class="profile-card-dash">
                    <div class="relative">
                        <img src="{{ $match->photo_url }}" alt="{{ $match->name }}"
                             class="w-full h-40 object-cover object-top" onerror="this.onerror=null; this.src='{{ \App\Models\User::defaultPhotoUrl($match->gender) }}';">
                        <div class="absolute top-2 left-2 flex items-center gap-1 bg-white/90 backdrop-blur-sm px-2 py-0.5 rounded-full">
                            <span class="w-1.5 h-1.5 {{ $match->isOnline() ? 'bg-green-500' : 'bg-gray-400' }} rounded-full"></span>
                            <span class="text-xs font-medium {{ $match->isOnline() ? 'text-green-600' : 'text-gray-500' }}">
                                {{ $match->isOnline() ? 'Online' : 'Offline' }}
                            </span>
                        </div>
                        @if($match->is_verified_profile)
                        <div class="absolute top-2 right-2">
                            <span class="verified-badge-sm">✓ Verified</span>
                        </div>
                        @endif
                    </div>
                    <div class="p-3">
                        <h3 class="font-serif text-sm font-bold text-darkgray truncate">{{ $match->name }}</h3>
                        <p class="text-xs text-gray-500 mt-1 truncate">
                            {{ $match->profile?->age ? $match->profile->age . ' yrs' : '' }}
                            {{ $match->profile?->city ? '• ' . $match->profile->city : '' }}
                        </p>
                        <a href="{{ route('profile.show', $match->public_id ?? $match->id) }}"
                           class="mt-2 block text-center text-xs font-semibold text-maroon hover:text-gold transition-colors border border-maroon/30 rounded-lg py-1.5 hover:bg-maroon/5">
                            View Profile
                        </a>
                    </div>
                </div>
                @endforeach
            </div>
            @endif
        </div>

        {{-- Sidebar: Interests + Visitors --}}
        <div class="space-y-5">

            {{-- Subscription Status Card (Styled exactly like reference screenshot) --}}
            <div class="relative overflow-hidden bg-gradient-to-br from-[#720e20] via-[#8d1329] to-[#590b1a] rounded-[28px] p-6 text-white shadow-2xl border border-gold/30 group">
                {{-- Decorative Watermark Motif --}}
                <div class="absolute -right-6 -bottom-6 opacity-10 pointer-events-none transform rotate-12 group-hover:scale-110 transition-transform duration-500">
                    <svg class="w-44 h-44 text-gold" fill="currentColor" viewBox="0 0 24 24">
                        <path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z"/>
                    </svg>
                </div>

                {{-- Header: Crown + Plan Name + Active Badge --}}
                <div class="relative z-10 flex items-center justify-between mb-3">
                    <div class="flex items-center gap-3">
                        <div class="w-11 h-11 rounded-full bg-gold/20 backdrop-blur-md border border-gold/40 flex items-center justify-center text-gold shadow-inner flex-shrink-0">
                            <span class="text-xl">👑</span>
                        </div>
                        <h3 class="font-serif text-xl font-bold text-white tracking-wide">
                            {{ $subscription ? ucfirst($subscription->plan) . ' Plan' : 'Gold Plan' }}
                        </h3>
                    </div>
                    @if($subscription && $subscription->isActive())
                    <span class="text-xs bg-emerald-950/80 text-emerald-400 border border-emerald-500/40 px-3 py-1 rounded-full font-bold shadow-sm flex items-center gap-1">
                        <span class="w-1.5 h-1.5 bg-emerald-400 rounded-full animate-pulse"></span>
                        Active
                    </span>
                    @else
                    <span class="text-xs bg-gold/20 text-gold border border-gold/40 px-3 py-1 rounded-full font-bold">
                        Free
                    </span>
                    @endif
                </div>

                {{-- Subtitle Days Remaining --}}
                <div class="relative z-10 text-white/80 text-xs font-medium mb-3">
                    @if($subscription && $subscription->isActive())
                        {{ $subscription->daysRemaining() }} days remaining
                    @else
                        Upgrade to unlock premium features
                    @endif
                </div>

                {{-- Gold Progress Bar --}}
                @if($subscription && $subscription->isActive())
                @php
                    $daysRemaining = $subscription->daysRemaining();
                    $totalDays = 30;
                    $usedDays = max(0, $totalDays - $daysRemaining);
                    $percent = min(100, max(5, round(($usedDays / $totalDays) * 100)));
                @endphp
                <div class="relative z-10 mb-4 space-y-1.5">
                    <div class="w-full h-3 bg-black/40 rounded-full overflow-hidden p-0.5 border border-white/10">
                        <div class="h-full bg-gradient-to-r from-gold via-amber-400 to-yellow-300 rounded-full shadow-md transition-all duration-1000" style="width: {{ $percent }}%"></div>
                    </div>
                    <div class="text-center text-[11px] font-bold text-white/90">
                        {{ $usedDays }} / {{ $totalDays }} days
                    </div>
                </div>
                @endif

                {{-- Gold Action Button --}}
                <div class="relative z-10 mb-5">
                    <a href="{{ route('subscription.index') }}"
                       class="w-full bg-gradient-to-r from-gold via-[#d4af37] to-amber-400 hover:brightness-110 text-darkgray font-extrabold text-sm py-3 px-4 rounded-2xl shadow-lg transition-all text-center flex items-center justify-center gap-2">
                        <span>{{ $subscription ? 'Manage Plan' : 'Upgrade Plan ✨' }}</span>
                    </a>
                </div>

                {{-- Feature Checkmarks List --}}
                <div class="relative z-10 space-y-2.5 pt-2 border-t border-white/10">
                    <div class="flex items-center gap-2.5 text-white/90 text-xs font-semibold">
                        <span class="w-5 h-5 rounded-full border border-gold/60 bg-gold/10 text-gold flex items-center justify-center text-[10px] font-extrabold flex-shrink-0">✓</span>
                        <span>Unlimited Matches</span>
                    </div>
                    <div class="flex items-center gap-2.5 text-white/90 text-xs font-semibold">
                        <span class="w-5 h-5 rounded-full border border-gold/60 bg-gold/10 text-gold flex items-center justify-center text-[10px] font-extrabold flex-shrink-0">✓</span>
                        <span>See Contact Details</span>
                    </div>
                    <div class="flex items-center gap-2.5 text-white/90 text-xs font-semibold">
                        <span class="w-5 h-5 rounded-full border border-gold/60 bg-gold/10 text-gold flex items-center justify-center text-[10px] font-extrabold flex-shrink-0">✓</span>
                        <span>Priority Support</span>
                    </div>
                    <div class="flex items-center gap-2.5 text-white/90 text-xs font-semibold">
                        <span class="w-5 h-5 rounded-full border border-gold/60 bg-gold/10 text-gold flex items-center justify-center text-[10px] font-extrabold flex-shrink-0">✓</span>
                        <span>Profile Boost</span>
                    </div>
                </div>
            </div>

            {{-- Pending Interests --}}
            <div class="bg-white rounded-3xl border border-gold/15 shadow-sm p-6">
                <div class="flex items-center justify-between mb-5">
                    <h3 class="font-serif font-bold text-maroon text-base">Pending Interests</h3>
                    <a href="{{ route('interests.received') }}" class="text-xs text-maroon font-semibold hover:text-gold transition-colors">View All</a>
                </div>
                @forelse($receivedInterests as $interest)
                <div class="interest-item flex items-center gap-3 p-2.5 rounded-2xl mb-2 hover:bg-cream/50 transition-colors cursor-pointer border border-transparent hover:border-gold/20">
                    <img src="{{ $interest->sender->photo_url }}" alt="{{ $interest->sender->name }}"
                         class="w-10 h-10 rounded-full object-cover border-2 border-gold/30 flex-shrink-0" onerror="this.onerror=null; this.src='{{ \App\Models\User::defaultPhotoUrl($interest->sender->gender) }}';">
                    <div class="min-w-0 flex-1">
                        <p class="text-xs font-bold text-darkgray truncate">{{ $interest->sender->name }}</p>
                        <p class="text-xs text-gray-400 truncate">{{ $interest->sender->profile?->city ?? 'Location not set' }}</p>
                    </div>
                    <div class="flex gap-1.5 flex-shrink-0">
                        <form method="POST" action="{{ route('interests.accept', $interest->id) }}">
                            @csrf @method('PATCH')
                            <button type="submit" class="w-8 h-8 bg-green-100 hover:bg-green-200 text-green-600 rounded-full flex items-center justify-center transition-colors shadow-sm" title="Accept">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/>
                                </svg>
                            </button>
                        </form>
                        <form method="POST" action="{{ route('interests.reject', $interest->id) }}">
                            @csrf @method('PATCH')
                            <button type="submit" class="w-8 h-8 bg-red-100 hover:bg-red-200 text-red-500 rounded-full flex items-center justify-center transition-colors shadow-sm" title="Decline">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"/>
                                </svg>
                            </button>
                        </form>
                    </div>
                </div>
                @empty
                <div class="py-6 text-center">
                    <div class="w-12 h-12 rounded-full bg-[#fdf2f4] text-maroon flex items-center justify-center mx-auto mb-3 shadow-inner">
                        <svg class="w-5 h-5 -rotate-45" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8"/>
                        </svg>
                    </div>
                    <p class="text-sm font-semibold text-gray-700 mb-1">No pending interests</p>
                    <p class="text-xs text-gray-400 font-medium">New interests will appear here</p>
                </div>
                @endforelse
            </div>

            {{-- Recent Visitors --}}
            <div class="bg-white rounded-3xl border border-gold/15 shadow-sm p-6">
                <div class="flex items-center justify-between mb-5">
                    <h3 class="font-serif font-bold text-maroon text-base">Recent Visitors</h3>
                    <a href="{{ route('visitors.index') }}" class="text-xs text-maroon font-semibold hover:text-gold transition-colors">View All</a>
                </div>
                @if($recentVisitors->isNotEmpty())
                <div class="flex flex-wrap gap-2.5">
                    @foreach($recentVisitors->take(8) as $visit)
                    <a href="{{ route('profile.show', $visit->visitor->public_id ?? $visit->visitor->id) }}" class="relative group">
                        <img src="{{ $visit->visitor->photo_url }}" alt="{{ $visit->visitor->name }}"
                             class="w-11 h-11 rounded-full object-cover border-2 border-gold/30 hover:border-maroon transition-all shadow-sm" onerror="this.onerror=null; this.src='{{ \App\Models\User::defaultPhotoUrl($visit->visitor->gender) }}';">
                        <div class="absolute bottom-full left-1/2 -translate-x-1/2 mb-1.5 bg-darkgray text-white text-[11px] font-medium px-2.5 py-1 rounded-xl whitespace-nowrap opacity-0 group-hover:opacity-100 transition-opacity pointer-events-none shadow-lg z-20">
                            {{ $visit->visitor->name }}
                        </div>
                    </a>
                    @endforeach
                </div>
                @else
                <div class="py-6 text-center">
                    <div class="w-12 h-12 rounded-full bg-[#fdf2f4] text-maroon flex items-center justify-center mx-auto mb-3 shadow-inner">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                        </svg>
                    </div>
                    <p class="text-sm font-semibold text-gray-700 mb-1">No visitors yet</p>
                    <p class="text-xs text-gray-400 font-medium max-w-[200px] mx-auto leading-relaxed">
                        When someone visits your profile, they'll appear here
                    </p>
                </div>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection
