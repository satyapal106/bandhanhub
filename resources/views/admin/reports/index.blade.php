@extends('layouts.admin')

@section('title', 'Reports & Analytics')
@section('page-title', 'Reports & Analytics')

@section('content')
<div class="space-y-6">

    <!-- Date Range & Export Header -->
    <div class="bg-white rounded-xl border border-gray-200 p-5 shadow-sm flex flex-col md:flex-row md:items-end justify-between gap-4">
        <form method="GET" action="{{ route('admin.reports.index') }}" class="flex-1 flex flex-col md:flex-row items-end gap-4">
            <div>
                <label class="block text-xs font-semibold text-gray-500 mb-1">Start Date</label>
                <input type="date" name="start_date" value="{{ $startDate }}" class="px-3 py-2 bg-gray-50 border border-gray-200 rounded-lg text-sm focus:outline-none focus:border-maroon focus:ring-1 focus:ring-maroon">
            </div>
            <div>
                <label class="block text-xs font-semibold text-gray-500 mb-1">End Date</label>
                <input type="date" name="end_date" value="{{ $endDate }}" class="px-3 py-2 bg-gray-50 border border-gray-200 rounded-lg text-sm focus:outline-none focus:border-maroon focus:ring-1 focus:ring-maroon">
            </div>
            <div>
                <button type="submit" class="bg-maroon text-white font-semibold text-sm py-2 px-4 rounded-lg hover:bg-gold transition-colors">
                    Update Dashboard
                </button>
            </div>
        </form>

        <div class="flex items-center gap-2">
            <a href="{{ route('admin.reports.export', ['type' => 'users']) }}" class="flex items-center gap-2 bg-gray-100 text-gray-700 font-semibold text-sm py-2 px-4 rounded-lg hover:bg-gray-200 transition-colors">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                Export Users
            </a>
            <a href="{{ route('admin.reports.export', ['type' => 'subscriptions']) }}" class="flex items-center gap-2 bg-gray-100 text-gray-700 font-semibold text-sm py-2 px-4 rounded-lg hover:bg-gray-200 transition-colors">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                Export Subscriptions
            </a>
        </div>
    </div>

    <!-- Overview Stats -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
        <div class="bg-white rounded-xl border border-gray-200 p-5 shadow-sm border-l-4 border-l-blue-500">
            <p class="text-xs text-gray-500 font-bold uppercase tracking-wider mb-1">Total Verified</p>
            <h3 class="text-2xl font-bold text-darkgray">{{ number_format($verifiedCount) }}</h3>
        </div>
        <div class="bg-white rounded-xl border border-gray-200 p-5 shadow-sm border-l-4 border-l-yellow-500">
            <p class="text-xs text-gray-500 font-bold uppercase tracking-wider mb-1">Total Unverified</p>
            <h3 class="text-2xl font-bold text-darkgray">{{ number_format($unverifiedCount) }}</h3>
        </div>
        <div class="bg-white rounded-xl border border-gray-200 p-5 shadow-sm border-l-4 border-l-green-500">
            <p class="text-xs text-gray-500 font-bold uppercase tracking-wider mb-1">Active Accounts</p>
            <h3 class="text-2xl font-bold text-darkgray">{{ number_format($activeCount) }}</h3>
        </div>
        <div class="bg-white rounded-xl border border-gray-200 p-5 shadow-sm border-l-4 border-l-red-500">
            <p class="text-xs text-gray-500 font-bold uppercase tracking-wider mb-1">Inactive/Blocked</p>
            <h3 class="text-2xl font-bold text-darkgray">{{ number_format($inactiveCount) }}</h3>
        </div>
    </div>

    <!-- Primary Charts -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- User Growth Line Chart -->
        <div class="lg:col-span-2 bg-white rounded-xl border border-gray-200 p-6 shadow-sm">
            <h3 class="text-lg font-bold text-darkgray mb-4">User Registration Growth</h3>
            <div class="relative" style="height: 300px;">
                <canvas id="growthChart"></canvas>
            </div>
        </div>
        
        <!-- Gender Distribution Doughnut -->
        <div class="bg-white rounded-xl border border-gray-200 p-6 shadow-sm">
            <h3 class="text-lg font-bold text-darkgray mb-4">Gender Distribution</h3>
            <div class="relative" style="height: 300px;">
                <canvas id="genderChart"></canvas>
            </div>
        </div>
    </div>

    <!-- Secondary Charts & Data -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Plan Distribution -->
        <div class="bg-white rounded-xl border border-gray-200 p-6 shadow-sm">
            <h3 class="text-lg font-bold text-darkgray mb-4">Subscription Distribution</h3>
            <div class="relative" style="height: 250px;">
                <canvas id="planChart"></canvas>
            </div>
        </div>

        <!-- Revenue Trends -->
        <div class="bg-white rounded-xl border border-gray-200 p-6 shadow-sm">
            <h3 class="text-lg font-bold text-darkgray mb-4">Revenue Trends (Last 6 Months)</h3>
            <div class="relative" style="height: 250px;">
                <canvas id="revenueChart"></canvas>
            </div>
        </div>
        
        <!-- Platform Activity Snapshot -->
        <div class="bg-white rounded-xl border border-gray-200 p-6 shadow-sm">
            <h3 class="text-lg font-bold text-darkgray mb-4">Platform Activity (In Range)</h3>
            <div class="space-y-4">
                <div class="flex items-center justify-between p-3 bg-gray-50 rounded-lg border border-gray-100">
                    <span class="text-sm font-semibold text-gray-600">Interests Sent</span>
                    <span class="font-bold text-maroon">{{ number_format($activityStats['interests_sent']) }}</span>
                </div>
                <div class="flex items-center justify-between p-3 bg-gray-50 rounded-lg border border-gray-100">
                    <span class="text-sm font-semibold text-gray-600">Interests Accepted</span>
                    <span class="font-bold text-green-600">{{ number_format($activityStats['interests_accepted']) }}</span>
                </div>
                <div class="flex items-center justify-between p-3 bg-gray-50 rounded-lg border border-gray-100">
                    <span class="text-sm font-semibold text-gray-600">Favorites Added</span>
                    <span class="font-bold text-gold">{{ number_format($activityStats['favorites']) }}</span>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Religion Distribution Bar Chart -->
    <div class="bg-white rounded-xl border border-gray-200 p-6 shadow-sm">
        <h3 class="text-lg font-bold text-darkgray mb-4">Demographics by Religion</h3>
        <div class="relative" style="height: 250px;">
            <canvas id="religionChart"></canvas>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function() {
        
        // --- 1. User Growth (Line) ---
        const growthCtx = document.getElementById('growthChart').getContext('2d');
        const growthData = @json($chartData);
        new Chart(growthCtx, {
            type: 'line',
            data: {
                labels: Object.keys(growthData),
                datasets: [{
                    label: 'Registrations',
                    data: Object.values(growthData),
                    borderColor: '#8d1329',
                    backgroundColor: 'rgba(141, 19, 41, 0.1)',
                    borderWidth: 2,
                    fill: true,
                    tension: 0.4,
                    pointRadius: 2
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: {
                    y: { beginAtZero: true, grid: { borderDash: [2, 4] } },
                    x: { grid: { display: false } }
                }
            }
        });

        // --- 2. Gender Distribution (Doughnut) ---
        const genderCtx = document.getElementById('genderChart').getContext('2d');
        const genderDataRaw = @json($genderDist);
        // Map raw DB values to pretty labels
        const genderLabels = Object.keys(genderDataRaw).map(k => k.charAt(0).toUpperCase() + k.slice(1));
        const genderValues = Object.values(genderDataRaw);
        new Chart(genderCtx, {
            type: 'doughnut',
            data: {
                labels: genderLabels,
                datasets: [{
                    data: genderValues,
                    backgroundColor: ['#c89b3c', '#8d1329', '#e5e7eb'], // Adjust colors if more genders
                    borderWidth: 0
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '65%',
                plugins: {
                    legend: { position: 'bottom', labels: { usePointStyle: true, padding: 20 } }
                }
            }
        });

        // --- 3. Plan Distribution (Pie) ---
        const planCtx = document.getElementById('planChart').getContext('2d');
        const planDataRaw = @json($planDist);
        new Chart(planCtx, {
            type: 'pie',
            data: {
                labels: Object.keys(planDataRaw).map(k => k.toUpperCase()),
                datasets: [{
                    data: Object.values(planDataRaw),
                    backgroundColor: ['#e5e7eb', '#c89b3c', '#7e22ce'],
                    borderWidth: 0
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { position: 'right', labels: { usePointStyle: true, padding: 15 } }
                }
            }
        });

        // --- 4. Revenue Trends (Bar) ---
        const revCtx = document.getElementById('revenueChart').getContext('2d');
        const revData = @json($monthlyRev);
        new Chart(revCtx, {
            type: 'bar',
            data: {
                labels: Object.keys(revData),
                datasets: [{
                    label: 'Revenue (₹)',
                    data: Object.values(revData),
                    backgroundColor: '#10b981', // green
                    borderRadius: 4
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: {
                    y: { beginAtZero: true, grid: { borderDash: [2, 4] } },
                    x: { grid: { display: false } }
                }
            }
        });
        
        // --- 5. Religion Distribution (Bar) ---
        const relCtx = document.getElementById('religionChart').getContext('2d');
        const relDataRaw = @json($religionDist);
        // Filter out empty religion if any
        const relLabels = Object.keys(relDataRaw).map(k => k ? k : 'Not Specified');
        new Chart(relCtx, {
            type: 'bar',
            data: {
                labels: relLabels,
                datasets: [{
                    label: 'Profiles',
                    data: Object.values(relDataRaw),
                    backgroundColor: '#8d1329',
                    borderRadius: 4
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: {
                    y: { beginAtZero: true, grid: { borderDash: [2, 4] } },
                    x: { grid: { display: false } }
                }
            }
        });
    });
</script>
@endsection
