@extends('layouts.admin')

@section('title', 'Subscription Management')
@section('page-title', 'Subscriptions')

@section('content')
<div class="space-y-6">

    <!-- KPI Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
        <div class="bg-white rounded-xl border border-gray-200 p-5 shadow-sm">
            <div class="flex justify-between items-start">
                <div>
                    <p class="text-sm text-gray-500 font-medium">Active Subscriptions</p>
                    <h3 class="text-2xl font-bold text-darkgray mt-1">{{ number_format($stats['active']) }}</h3>
                </div>
                <div class="w-10 h-10 bg-green-50 text-green-600 rounded-lg flex items-center justify-center">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                </div>
            </div>
        </div>

        <div class="bg-white rounded-xl border border-gray-200 p-5 shadow-sm">
            <div class="flex justify-between items-start">
                <div>
                    <p class="text-sm text-gray-500 font-medium">Expired</p>
                    <h3 class="text-2xl font-bold text-darkgray mt-1">{{ number_format($stats['expired']) }}</h3>
                </div>
                <div class="w-10 h-10 bg-red-50 text-red-600 rounded-lg flex items-center justify-center">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                </div>
            </div>
        </div>

        <div class="bg-white rounded-xl border border-gray-200 p-5 shadow-sm">
            <div class="flex justify-between items-start">
                <div>
                    <p class="text-sm text-gray-500 font-medium">Free / Trial Users</p>
                    <h3 class="text-2xl font-bold text-darkgray mt-1">{{ number_format($stats['trial']) }}</h3>
                </div>
                <div class="w-10 h-10 bg-gray-100 text-gray-600 rounded-lg flex items-center justify-center">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                </div>
            </div>
        </div>

        <div class="bg-white rounded-xl border border-gray-200 p-5 shadow-sm">
            <div class="flex justify-between items-start">
                <div>
                    <p class="text-sm text-gray-500 font-medium">Total Revenue (Active)</p>
                    <h3 class="text-2xl font-bold text-darkgray mt-1">₹{{ number_format($stats['revenue']) }}</h3>
                </div>
                <div class="w-10 h-10 bg-purple-50 text-purple-600 rounded-lg flex items-center justify-center">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 8h6M9 11h6M9 14h3.5a2.5 2.5 0 0 0 0-5H9v5M9 14l5 5M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                </div>
            </div>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Revenue Chart -->
        <div class="lg:col-span-2 bg-white rounded-xl border border-gray-200 p-6 shadow-sm">
            <h3 class="text-lg font-bold text-darkgray mb-4">Monthly Revenue</h3>
            <div class="relative w-full h-[300px]">
                <canvas id="revenueChart"></canvas>
            </div>
        </div>
        <!-- Plan Distribution Chart -->
        <div class="bg-white rounded-xl border border-gray-200 p-6 shadow-sm flex flex-col">
            <h3 class="text-lg font-bold text-darkgray mb-4">Active Plan Distribution</h3>
            <div class="flex-1 relative w-full min-h-[300px] flex items-center justify-center">
                <canvas id="planChart"></canvas>
            </div>
        </div>
    </div>

    <!-- Actions & Filters -->
    <div class="bg-white rounded-xl border border-gray-200 p-5 shadow-sm">
        <div class="flex flex-col md:flex-row md:items-end justify-between gap-4">
            <form method="GET" action="{{ route('admin.subscriptions.index') }}" class="flex-1 grid grid-cols-1 md:grid-cols-4 gap-4">
                <div class="md:col-span-2">
                    <label class="block text-xs font-semibold text-gray-500 mb-1">Search User</label>
                    <input type="text" name="search" value="{{ request('search') }}" placeholder="Name or Email..." class="w-full px-3 py-2 bg-gray-50 border border-gray-200 rounded-lg text-sm focus:outline-none focus:border-maroon focus:ring-1 focus:ring-maroon">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-500 mb-1">Status</label>
                    <select name="status" class="w-full px-3 py-2 bg-gray-50 border border-gray-200 rounded-lg text-sm focus:outline-none focus:border-maroon focus:ring-1 focus:ring-maroon">
                        <option value="">All Statuses</option>
                        <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>Active</option>
                        <option value="expired" {{ request('status') === 'expired' ? 'selected' : '' }}>Expired</option>
                        <option value="pending" {{ request('status') === 'pending' ? 'selected' : '' }}>Pending</option>
                        <option value="cancelled" {{ request('status') === 'cancelled' ? 'selected' : '' }}>Cancelled</option>
                        <option value="trial" {{ request('status') === 'trial' ? 'selected' : '' }}>Trial</option>
                        <option value="refunded" {{ request('status') === 'refunded' ? 'selected' : '' }}>Refunded</option>
                    </select>
                </div>
                <div class="flex items-end gap-2">
                    <button type="submit" class="w-full bg-maroon text-white font-semibold text-sm py-2 px-4 rounded-lg hover:bg-gold transition-colors">
                        Filter
                    </button>
                </div>
            </form>
            
            <div class="flex items-center gap-2">
                @php
                    $currentActiveGw = \App\Models\SiteSetting::getActivePaymentGateway();
                @endphp
                <a href="{{ route('admin.settings.index', ['tab' => 'payment']) }}" 
                   class="bg-gray-100 hover:bg-gray-200 text-gray-800 text-xs font-bold py-2 px-3 rounded-lg border border-gray-300 transition-colors flex items-center gap-1.5 whitespace-nowrap"
                   title="Click to manage active payment gateway in Site Settings">
                    <span class="w-2 h-2 rounded-full {{ $currentActiveGw === 'razorpay' ? 'bg-emerald-500' : 'bg-blue-500' }} animate-pulse"></span>
                    <span>Gateway: <strong class="text-maroon">{{ strtoupper($currentActiveGw) }}</strong></span>
                    <span class="text-gray-500">⚙️</span>
                </a>
                <button onclick="document.getElementById('assignModal').classList.remove('hidden')" class="bg-darkgray text-white font-semibold text-sm py-2 px-4 rounded-lg hover:bg-black transition-colors whitespace-nowrap">
                    + Manual Assign
                </button>
            </div>
        </div>
    </div>

    <!-- Table -->
    <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-gray-50 border-b border-gray-200 text-xs text-gray-500 uppercase tracking-wider">
                        <th class="px-6 py-4 font-semibold">User</th>
                        <th class="px-6 py-4 font-semibold">Plan Details</th>
                        <th class="px-6 py-4 font-semibold">Timeline</th>
                        <th class="px-6 py-4 font-semibold">Status</th>
                        <th class="px-6 py-4 font-semibold text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 text-sm">
                    @forelse($subscriptions as $sub)
                        <tr class="hover:bg-gray-50 transition-colors">
                            <td class="px-6 py-4">
                                @php
                                    $subUserName = $sub->user?->name ?? 'Deleted User';
                                    $subUserEmail = $sub->user?->email ?? 'N/A';
                                    $subUserPhoto = $sub->user?->photo_url ?? ('https://ui-avatars.com/api/?name=' . urlencode($subUserName) . '&color=8d1329&background=faf7f2');
                                @endphp
                                <div class="flex items-center gap-3">
                                    <img src="{{ $subUserPhoto }}" alt="" class="w-10 h-10 rounded-full object-cover">
                                    <div>
                                        @if($sub->user)
                                            <a href="{{ route('admin.users.show', $sub->user_id) }}" class="font-bold text-darkgray hover:text-maroon">{{ $subUserName }}</a>
                                        @else
                                            <span class="font-bold text-gray-400">{{ $subUserName }}</span>
                                        @endif
                                        <div class="text-xs text-gray-500">{{ $subUserEmail }}</div>
                                    </div>
                                </div>
                            </td>
                            <td class="px-6 py-4">
                                @php
                                    $planColor = $sub->subscriptionPlan ? $sub->subscriptionPlan->color : '#444';
                                    $planName = $sub->subscriptionPlan ? $sub->subscriptionPlan->name : $sub->plan;
                                @endphp
                                <div class="font-bold uppercase" style="color: {{ $planColor }}">{{ $planName }}</div>
                                <div class="text-xs text-gray-500 capitalize">{{ \App\Models\Plan::formatBillingCycle($sub->billing_cycle, $sub->duration_days) }} • ₹{{ number_format($sub->amount) }}</div>
                                @if(!empty($sub->payment_method))
                                    <div class="mt-1">
                                        <span class="inline-flex items-center gap-1 text-[10px] font-semibold px-2 py-0.5 rounded bg-gray-100 text-gray-700 border border-gray-200" title="{{ $sub->bank_name ? 'Bank: ' . $sub->bank_name : '' }}">
                                            @if(str_contains(strtoupper($sub->payment_method), 'UPI'))
                                                <span class="text-emerald-700">📱 UPI</span>
                                            @elseif(str_contains(strtoupper($sub->payment_method), 'CREDIT CARD') || str_contains(strtoupper($sub->payment_method), 'CC'))
                                                <span class="text-blue-700">💳 Credit Card</span>
                                            @elseif(str_contains(strtoupper($sub->payment_method), 'DEBIT CARD') || str_contains(strtoupper($sub->payment_method), 'DC'))
                                                <span class="text-indigo-700">💳 Debit Card</span>
                                            @elseif(str_contains(strtoupper($sub->payment_method), 'NET BANKING') || str_contains(strtoupper($sub->payment_method), 'NB'))
                                                <span class="text-purple-700">🏦 Net Banking</span>
                                            @else
                                                <span>{{ $sub->payment_method }}</span>
                                            @endif
                                            @if(!empty($sub->bank_name))
                                                <span class="text-gray-500 font-normal">({{ \Illuminate\Support\Str::limit($sub->bank_name, 14) }})</span>
                                            @endif
                                        </span>
                                    </div>
                                @endif
                            </td>
                            <td class="px-6 py-4 text-gray-500 text-sm">
                                <div><span class="font-semibold text-gray-400 text-xs">Start:</span> {{ $sub->starts_at ? \Carbon\Carbon::parse($sub->starts_at)->format('M d, Y') : 'N/A' }}</div>
                                <div><span class="font-semibold text-gray-400 text-xs">End:</span> <span class="{{ $sub->expires_at && \Carbon\Carbon::parse($sub->expires_at)->isPast() ? 'text-red-500 font-bold' : 'text-darkgray font-semibold' }}">{{ $sub->expires_at ? \Carbon\Carbon::parse($sub->expires_at)->format('M d, Y') : 'N/A' }}</span></div>
                            </td>
                            <td class="px-6 py-4">
                                @if($sub->status === 'active')
                                    <span class="px-2.5 py-1 rounded-full text-xs font-semibold bg-green-100 text-green-700">Active</span>
                                @elseif($sub->status === 'expired')
                                    <span class="px-2.5 py-1 rounded-full text-xs font-semibold bg-red-100 text-red-700">Expired</span>
                                @elseif($sub->status === 'pending')
                                    <span class="px-2.5 py-1 rounded-full text-xs font-semibold bg-yellow-100 text-yellow-700">Pending</span>
                                @else
                                    <span class="px-2.5 py-1 rounded-full text-xs font-semibold bg-gray-100 text-gray-700 capitalize">{{ $sub->status }}</span>
                                @endif
                            </td>
                            <td class="px-6 py-4 text-right">
                                <a href="{{ route('admin.subscriptions.show', $sub->id) }}" class="inline-flex items-center gap-1 px-3 py-1.5 bg-gray-100 text-gray-700 text-xs font-semibold rounded hover:bg-gray-200 transition-colors">
                                    Manage
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-6 py-8 text-center text-gray-500">
                                No subscriptions found matching criteria.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        
        @if($subscriptions->hasPages())
            <div class="px-6 py-4 border-t border-gray-200 bg-gray-50">
                {{ $subscriptions->links() }}
            </div>
        @endif
    </div>
</div>

<!-- Manual Assign Modal -->
<div id="assignModal" class="fixed inset-0 z-50 bg-black/60 hidden flex items-center justify-center p-4">
    <div class="bg-white rounded-xl shadow-xl max-w-lg w-full overflow-hidden">
        <div class="px-6 py-4 border-b border-gray-100 flex justify-between items-center bg-gray-50">
            <h3 class="font-bold text-darkgray text-lg">Manual Subscription Assignment</h3>
            <button onclick="document.getElementById('assignModal').classList.add('hidden')" class="text-gray-400 hover:text-maroon">&times;</button>
        </div>
        <form action="{{ route('admin.subscriptions.assign') }}" method="POST" class="p-6 space-y-4">
            @csrf
            <div>
                <label class="block text-sm font-semibold text-gray-700 mb-1">Select User</label>
                <select name="user_id" required class="w-full px-3 py-2 bg-gray-50 border border-gray-200 rounded-lg text-sm focus:outline-none focus:border-maroon focus:ring-1 focus:ring-maroon">
                    <option value="">-- Choose User --</option>
                    @foreach($users as $u)
                        <option value="{{ $u->id }}">{{ $u->name }} ({{ $u->email }})</option>
                    @endforeach
                </select>
            </div>
            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-1">Plan</label>
                    <select name="plan_id" required class="w-full px-3 py-2 bg-gray-50 border border-gray-200 rounded-lg text-sm focus:outline-none focus:border-maroon focus:ring-1 focus:ring-maroon">
                        <option value="">-- Select Plan --</option>
                        @foreach($plans as $p)
                            <option value="{{ $p->id }}">{{ $p->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-1">Billing Cycle</label>
                    <select name="billing_cycle" id="assignBillingCycle" onchange="toggleAssignCustomDays(this.value)" required class="w-full px-3 py-2 bg-gray-50 border border-gray-200 rounded-lg text-sm focus:outline-none focus:border-maroon focus:ring-1 focus:ring-maroon">
                        <option value="monthly">Monthly (30 Days)</option>
                        <option value="quarterly">Quarterly (90 Days)</option>
                        <option value="half_yearly">Half Yearly (180 Days)</option>
                        <option value="yearly">Yearly (365 Days)</option>
                        <option value="lifetime">Lifetime</option>
                        <option value="days_7">7 Days</option>
                        <option value="days_2">2 Days</option>
                        <option value="custom_days">Custom Days...</option>
                    </select>
                </div>
            </div>
            <div id="assignCustomDaysWrapper" class="hidden">
                <label class="block text-sm font-semibold text-gray-700 mb-1">Custom Duration (Days)</label>
                <input type="number" name="custom_days" id="assignCustomDaysInput" min="1" max="3650" placeholder="e.g. 7 or 2" class="w-full px-3 py-2 bg-gray-50 border border-gray-200 rounded-lg text-sm focus:outline-none focus:border-maroon focus:ring-1 focus:ring-maroon">
            </div>
            <div>
                <label class="block text-sm font-semibold text-gray-700 mb-1">Amount Paid (₹)</label>
                <input type="number" name="amount" value="0" min="0" required class="w-full px-3 py-2 bg-gray-50 border border-gray-200 rounded-lg text-sm focus:outline-none focus:border-maroon focus:ring-1 focus:ring-maroon">
                <p class="text-xs text-gray-500 mt-1">Enter 0 if this is a complimentary upgrade.</p>
            </div>
            <div class="pt-4 border-t border-gray-100 flex justify-end gap-2">
                <button type="button" onclick="document.getElementById('assignModal').classList.add('hidden')" class="px-4 py-2 bg-gray-100 text-gray-700 rounded-lg text-sm font-semibold hover:bg-gray-200">Cancel</button>
                <button type="submit" class="px-4 py-2 bg-maroon text-white rounded-lg text-sm font-semibold hover:bg-gold">Assign Subscription</button>
            </div>
        </form>
    </div>
</div>
@endsection

@section('scripts')
<script>
    function toggleAssignCustomDays(val) {
        var wrapper = document.getElementById('assignCustomDaysWrapper');
        var input = document.getElementById('assignCustomDaysInput');
        if (!wrapper || !input) return;
        if (val === 'custom_days') {
            wrapper.classList.remove('hidden');
            input.required = true;
        } else {
            wrapper.classList.add('hidden');
            input.required = false;
            input.value = '';
        }
    }

    document.addEventListener('DOMContentLoaded', function() {
        // Revenue Chart
        const revCtx = document.getElementById('revenueChart').getContext('2d');
        const revData = @json($monthlyRevenue);
        new Chart(revCtx, {
            type: 'bar',
            data: {
                labels: Object.keys(revData),
                datasets: [{
                    label: 'Revenue (₹)',
                    data: Object.values(revData),
                    backgroundColor: '#8d1329',
                    borderRadius: 4
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: {
                    y: { beginAtZero: true, grid: { borderDash: [2, 4], color: '#f3f4f6' } },
                    x: { grid: { display: false } }
                }
            }
        });

        const planCtx = document.getElementById('planChart').getContext('2d');
        const planData = @json($planDistribution);
        const planColors = @json($plans->pluck('color', 'name'));
        
        const fallbackColors = ['#e5e7eb', '#c89b3c', '#7e22ce', '#3b82f6', '#ef4444', '#10b981'];
        const backgroundColors = Object.keys(planData).map((name, index) => planColors[name] || fallbackColors[index % fallbackColors.length]);

        new Chart(planCtx, {
            type: 'doughnut',
            data: {
                labels: Object.keys(planData),
                datasets: [{
                    data: Object.values(planData),
                    backgroundColor: backgroundColors,
                    borderWidth: 0
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '70%',
                plugins: {
                    legend: { position: 'bottom', labels: { usePointStyle: true, padding: 20 } }
                }
            }
        });
    });
</script>
@endsection
