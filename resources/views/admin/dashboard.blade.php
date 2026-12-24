@extends('layouts.admin')

@section('title', 'Admin Dashboard')

@section('content')
<div class="space-y-6">

    <!-- Welcome Hero Banner -->
    <div class="bg-gradient-to-r from-maroon via-[#6b0e1f] to-gold rounded-2xl p-6 text-white shadow-lg relative overflow-hidden">
        <div class="relative z-10 flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl lg:text-3xl font-serif font-bold">Welcome back, {{ auth()->user()->name }} 👋</h1>
                <p class="text-white/80 text-sm mt-1">Here is what is happening on BandhanHub today.</p>
            </div>
            <div class="flex flex-wrap gap-3">
                <a href="{{ route('admin.users.create') }}" class="px-4 py-2 bg-white/20 hover:bg-white/30 backdrop-blur-md text-white rounded-xl text-sm font-semibold transition flex items-center gap-2">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                    Add User
                </a>
                <a href="{{ route('admin.reports.index') }}" class="px-4 py-2 bg-gold hover:bg-gold/90 text-maroon font-bold rounded-xl text-sm shadow transition flex items-center gap-2">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/></svg>
                    View Analytics
                </a>
            </div>
        </div>
    </div>

    <!-- KPI Cards Grid -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
        <!-- Total Users -->
        <div class="bg-white rounded-2xl border border-gray-200 p-5 shadow-sm hover:shadow-md transition-shadow">
            <div class="flex justify-between items-start">
                <div>
                    <p class="text-xs font-bold text-gray-400 uppercase tracking-wider">Total Users</p>
                    <h3 class="text-3xl font-bold text-darkgray mt-1">{{ number_format($stats['total_users']) }}</h3>
                </div>
                <div class="w-11 h-11 bg-blue-50 text-blue-600 rounded-xl flex items-center justify-center flex-shrink-0">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/></svg>
                </div>
            </div>
            <div class="mt-4 pt-3 border-t border-gray-100 flex items-center justify-between text-xs">
                <span class="text-green-600 font-semibold flex items-center gap-1">
                    <span class="w-2 h-2 rounded-full bg-green-500 inline-block"></span>
                    {{ number_format($stats['active_users']) }} Active
                </span>
                <span class="text-gray-400">Registered</span>
            </div>
        </div>

        <!-- Verified Profiles -->
        <div class="bg-white rounded-2xl border border-gray-200 p-5 shadow-sm hover:shadow-md transition-shadow">
            <div class="flex justify-between items-start">
                <div>
                    <p class="text-xs font-bold text-gray-400 uppercase tracking-wider">Verified Profiles</p>
                    <h3 class="text-3xl font-bold text-darkgray mt-1">{{ number_format($stats['verified_profiles']) }}</h3>
                </div>
                <div class="w-11 h-11 bg-green-50 text-green-600 rounded-xl flex items-center justify-center flex-shrink-0">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
                </div>
            </div>
            <div class="mt-4 pt-3 border-t border-gray-100 flex items-center justify-between text-xs text-gray-500">
                <span>Verified Members</span>
                <span class="text-green-600 font-semibold">100% Genuine</span>
            </div>
        </div>

        <!-- Premium Users -->
        <div class="bg-white rounded-2xl border border-gray-200 p-5 shadow-sm hover:shadow-md transition-shadow">
            <div class="flex justify-between items-start">
                <div>
                    <p class="text-xs font-bold text-gray-400 uppercase tracking-wider">Premium Users</p>
                    <h3 class="text-3xl font-bold text-darkgray mt-1">{{ number_format($stats['premium_users']) }}</h3>
                </div>
                <div class="w-11 h-11 bg-yellow-50 text-gold rounded-xl flex items-center justify-center flex-shrink-0">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 3v4M3 5h4M6 17v4m-2-2h4m5-16l2.286 6.857L21 12l-5.714 2.143L13 21l-2.286-6.857L5 12l5.714-2.143L13 3z"/></svg>
                </div>
            </div>
            <div class="mt-4 pt-3 border-t border-gray-100 flex items-center justify-between text-xs">
                <span class="text-gold font-semibold">{{ number_format($stats['active_subscriptions']) }} Active Subscriptions</span>
            </div>
        </div>

        <!-- Revenue (Active) -->
        <div class="bg-white rounded-2xl border border-gray-200 p-5 shadow-sm hover:shadow-md transition-shadow">
            <div class="flex justify-between items-start">
                <div>
                    <p class="text-xs font-bold text-gray-400 uppercase tracking-wider">Revenue (Active)</p>
                    <h3 class="text-3xl font-bold text-darkgray mt-1">₹{{ number_format($stats['revenue']) }}</h3>
                </div>
                <div class="w-11 h-11 bg-purple-50 text-purple-600 rounded-xl flex items-center justify-center flex-shrink-0">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 8h6M9 11h6M9 14h3.5a2.5 2.5 0 0 0 0-5H9v5M9 14l5 5M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                </div>
            </div>
            <div class="mt-4 pt-3 border-t border-gray-100 flex items-center justify-between text-xs text-gray-500">
                <span>Active Plans</span>
                <span class="text-purple-600 font-semibold">Total Revenue</span>
            </div>
        </div>
    </div>

    <!-- Account Lifecycle Metrics Grid -->
    <div class="grid grid-cols-2 sm:grid-cols-4 lg:grid-cols-7 gap-3">
        <div class="bg-white rounded-xl border border-gray-200 p-4 shadow-sm">
            <p class="text-[11px] font-bold text-gray-400 uppercase">Active</p>
            <p class="text-2xl font-bold text-emerald-700 mt-1">{{ number_format($stats['active_users']) }}</p>
        </div>
        <div class="bg-white rounded-xl border border-gray-200 p-4 shadow-sm">
            <p class="text-[11px] font-bold text-gray-400 uppercase">Incomplete</p>
            <p class="text-2xl font-bold text-blue-700 mt-1">{{ number_format($stats['incomplete_users']) }}</p>
        </div>
        <div class="bg-white rounded-xl border border-gray-200 p-4 shadow-sm">
            <p class="text-[11px] font-bold text-gray-400 uppercase">Deactivated</p>
            <p class="text-2xl font-bold text-amber-700 mt-1">{{ number_format($stats['deactivated_users']) }}</p>
        </div>
        <div class="bg-white rounded-xl border border-gray-200 p-4 shadow-sm">
            <p class="text-[11px] font-bold text-gray-400 uppercase">Deletion Pending</p>
            <p class="text-2xl font-bold text-orange-700 mt-1">{{ number_format($stats['deletion_pending_users']) }}</p>
        </div>
        <div class="bg-white rounded-xl border border-gray-200 p-4 shadow-sm">
            <p class="text-[11px] font-bold text-gray-400 uppercase">Deleted (Anon)</p>
            <p class="text-2xl font-bold text-gray-700 mt-1">{{ number_format($stats['deleted_users']) }}</p>
        </div>
        <div class="bg-white rounded-xl border border-gray-200 p-4 shadow-sm">
            <p class="text-[11px] font-bold text-gray-400 uppercase">Suspended</p>
            <p class="text-2xl font-bold text-yellow-700 mt-1">{{ number_format($stats['suspended_users']) }}</p>
        </div>
        <div class="bg-white rounded-xl border border-gray-200 p-4 shadow-sm">
            <p class="text-[11px] font-bold text-gray-400 uppercase">Banned</p>
            <p class="text-2xl font-bold text-red-700 mt-1">{{ number_format($stats['banned_users']) }}</p>
        </div>
    </div>

    <!-- Aggregated Deletion Reasons (No PII Retained) -->
    <div class="bg-white rounded-2xl border border-gray-200 p-5 shadow-sm">
        <div class="flex items-center justify-between mb-3">
            <div>
                <h3 class="text-base font-bold text-darkgray">Aggregated Account Deletion Reasons</h3>
                <p class="text-xs text-gray-400">Anonymous statistics from permanently deleted accounts</p>
            </div>
            <span class="text-xs font-semibold text-gray-500">Active Ban Hashes: {{ number_format($stats['active_restrictions']) }}</span>
        </div>
        @if($deletionReasons->isEmpty())
            <p class="text-xs text-gray-400">No permanent account deletions recorded yet.</p>
        @else
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-2.5">
                @foreach($deletionReasons as $dr)
                    <div class="flex items-center justify-between px-3 py-2 rounded-lg bg-gray-50 border border-gray-100 text-xs">
                        <span class="font-medium text-darkgray">{{ $dr['label'] }}</span>
                        <span class="font-bold text-maroon">{{ number_format($dr['total']) }}</span>
                    </div>
                @endforeach
            </div>
        @endif
    </div>

    <!-- Primary Grid: Growth Chart & Recent Registrations -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- User Growth Chart -->
        <div class="lg:col-span-2 bg-white rounded-2xl border border-gray-200 p-6 shadow-sm flex flex-col justify-between">
            <div class="flex items-center justify-between mb-4">
                <div>
                    <h3 class="text-lg font-bold text-darkgray">User Growth</h3>
                    <p class="text-xs text-gray-400">Registrations overview for the last 30 days</p>
                </div>
                <span class="text-xs font-semibold px-3 py-1 bg-maroon/10 text-maroon rounded-full">Last 30 Days</span>
            </div>
            <div class="relative w-full min-h-[260px]">
                <canvas id="growthChart"></canvas>
            </div>
        </div>

        <!-- Recent Registrations -->
        <div class="bg-white rounded-2xl border border-gray-200 p-6 shadow-sm flex flex-col">
            <div class="flex justify-between items-center mb-4 pb-3 border-b border-gray-100">
                <div>
                    <h3 class="text-lg font-bold text-darkgray">New Registrations</h3>
                    <p class="text-xs text-gray-400">Recent user signups</p>
                </div>
                <a href="{{ route('admin.users.index') }}" class="text-xs text-maroon font-bold hover:text-gold transition-colors">View All →</a>
            </div>
            <div class="space-y-3.5 overflow-y-auto max-h-[320px] pr-1">
                @forelse($recentUsers as $user)
                    <div class="flex items-center justify-between p-2.5 rounded-xl hover:bg-gray-50 transition-colors border border-transparent hover:border-gray-100">
                        <div class="flex items-center gap-3 min-w-0">
                            <img src="{{ $user->photo_url }}" alt="{{ $user->name }}" class="w-10 h-10 rounded-full object-cover border border-gold/20 flex-shrink-0">
                            <div class="min-w-0">
                                <h4 class="text-sm font-bold text-darkgray truncate">{{ $user->name }}</h4>
                                <p class="text-[11px] text-gray-400 truncate">{{ $user->email }}</p>
                            </div>
                        </div>
                        <div class="text-right flex-shrink-0">
                            <span class="text-[10px] font-bold px-2 py-0.5 rounded-full uppercase tracking-wider {{ $user->is_active ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700' }}">
                                {{ $user->is_active ? 'Active' : 'Inactive' }}
                            </span>
                            <p class="text-[10px] text-gray-400 mt-1">{{ $user->created_at->diffForHumans() }}</p>
                        </div>
                    </div>
                @empty
                    <p class="text-sm text-gray-500 text-center py-6">No recent user registrations.</p>
                @endforelse
            </div>
        </div>
    </div>

</div>
@endsection

@section('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function() {
        const ctx = document.getElementById('growthChart').getContext('2d');
        const rawData = @json($newUsersChart);
        
        const labels = Object.keys(rawData);
        const data = Object.values(rawData);

        new Chart(ctx, {
            type: 'line',
            data: {
                labels: labels,
                datasets: [{
                    label: 'New Users',
                    data: data,
                    borderColor: '#8d1329',
                    backgroundColor: 'rgba(141, 19, 41, 0.08)',
                    borderWidth: 2.5,
                    pointBackgroundColor: '#c89b3c',
                    pointBorderColor: '#ffffff',
                    pointBorderWidth: 2,
                    pointRadius: 4,
                    tension: 0.35,
                    fill: true
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: {
                    y: { 
                        beginAtZero: true, 
                        grid: { borderDash: [2, 4], color: '#f3f4f6' },
                        ticks: { stepSize: 1, precision: 0 }
                    },
                    x: { grid: { display: false } }
                }
            }
        });
    });
</script>
@endsection
