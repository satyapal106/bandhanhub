@extends('layouts.admin')

@section('title', 'Payment Gateway Activity Logs')
@section('page-title', 'Gateway Activity Logs')

@section('content')
<div class="space-y-6 pb-12" x-data="{ selectedLog: null, modalOpen: false }">

    {{-- Breadcrumbs & Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <div class="flex items-center gap-2 text-xs text-gray-500 mb-1">
                <a href="{{ route('admin.dashboard') }}" class="hover:text-maroon">Dashboard</a>
                <span>/</span>
                <a href="{{ route('admin.subscriptions.index') }}" class="hover:text-maroon">Subscriptions</a>
                <span>/</span>
                <span class="text-darkgray font-semibold">Gateway Logs</span>
            </div>
            <h1 class="text-2xl font-bold text-darkgray">Payment Gateway Audit Logs</h1>
            <p class="text-xs text-gray-500">Comprehensive audit trail of all payment events, token initiations, S2S queries, callbacks, and security alerts.</p>
        </div>

        <div class="flex items-center gap-3">
            <a href="{{ route('admin.subscriptions.status') }}" class="px-4 py-2 bg-gray-100 hover:bg-gray-200 text-darkgray text-xs font-bold rounded-xl transition-colors flex items-center gap-1.5">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                <span>Check Live Status</span>
            </a>
            <a href="{{ route('admin.subscriptions.index') }}" class="px-4 py-2 bg-[#801B2B] hover:bg-[#60121E] text-white text-xs font-bold rounded-xl transition-colors shadow-sm">
                Subscriptions List
            </a>
        </div>
    </div>

    {{-- Summary Stats Grid --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white rounded-2xl p-5 border border-gray-200 shadow-sm flex items-center justify-between">
            <div>
                <span class="text-xs font-semibold text-gray-500 uppercase tracking-wider block">Total Log Events</span>
                <span class="text-2xl font-extrabold text-darkgray mt-1 block">{{ number_format($stats['total'] ?? 0) }}</span>
            </div>
            <div class="w-12 h-12 rounded-xl bg-gray-100 text-gray-600 flex items-center justify-center font-bold text-lg">
                📜
            </div>
        </div>

        <div class="bg-white rounded-2xl p-5 border border-gray-200 shadow-sm flex items-center justify-between">
            <div>
                <span class="text-xs font-semibold text-emerald-600 uppercase tracking-wider block">Successful Events</span>
                <span class="text-2xl font-extrabold text-emerald-700 mt-1 block">{{ number_format($stats['success'] ?? 0) }}</span>
            </div>
            <div class="w-12 h-12 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center font-bold text-lg">
                ✓
            </div>
        </div>

        <div class="bg-white rounded-2xl p-5 border border-gray-200 shadow-sm flex items-center justify-between">
            <div>
                <span class="text-xs font-semibold text-rose-600 uppercase tracking-wider block">Failed / Aborted</span>
                <span class="text-2xl font-extrabold text-rose-700 mt-1 block">{{ number_format($stats['failed'] ?? 0) }}</span>
            </div>
            <div class="w-12 h-12 rounded-xl bg-rose-50 text-rose-600 flex items-center justify-center font-bold text-lg">
                ✕
            </div>
        </div>

        <div class="bg-white rounded-2xl p-5 border {{ ($stats['critical'] ?? 0) > 0 ? 'border-red-400 bg-red-50/40' : 'border-gray-200' }} shadow-sm flex items-center justify-between">
            <div>
                <span class="text-xs font-semibold text-red-700 uppercase tracking-wider block">Security Alerts</span>
                <span class="text-2xl font-extrabold text-red-800 mt-1 block">{{ number_format($stats['critical'] ?? 0) }}</span>
            </div>
            <div class="w-12 h-12 rounded-xl bg-red-100 text-red-700 flex items-center justify-center font-bold text-lg">
                🛡️
            </div>
        </div>
    </div>

    {{-- Filter Card --}}
    <div class="bg-white rounded-2xl border border-gray-200 p-5 shadow-sm">
        <form method="GET" action="{{ route('admin.subscriptions.logs') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">
            {{-- Search --}}
            <div class="lg:col-span-2 relative">
                <input type="text"
                       name="search"
                       value="{{ request('search') }}"
                       placeholder="Search by Order ID, Txn ID, Bank, IP, User..."
                       class="w-full pl-9 pr-3 py-2 border border-gray-300 rounded-xl text-xs font-medium focus:ring-2 focus:ring-maroon focus:border-maroon">
                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-gray-400">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                </div>
            </div>

            {{-- Gateway --}}
            <div>
                <select name="gateway" class="w-full py-2 px-3 border border-gray-300 rounded-xl text-xs font-medium focus:ring-2 focus:ring-maroon">
                    <option value="all">All Gateways</option>
                    <option value="paytm" {{ request('gateway') === 'paytm' ? 'selected' : '' }}>Paytm</option>
                    <option value="razorpay" {{ request('gateway') === 'razorpay' ? 'selected' : '' }}>Razorpay</option>
                </select>
            </div>

            {{-- Status --}}
            <div>
                <select name="status" class="w-full py-2 px-3 border border-gray-300 rounded-xl text-xs font-medium focus:ring-2 focus:ring-maroon">
                    <option value="all">All Statuses</option>
                    <option value="success" {{ request('status') === 'success' ? 'selected' : '' }}>Success</option>
                    <option value="pending" {{ request('status') === 'pending' ? 'selected' : '' }}>Pending</option>
                    <option value="failed" {{ request('status') === 'failed' ? 'selected' : '' }}>Failed</option>
                    <option value="critical" {{ request('status') === 'critical' ? 'selected' : '' }}>Critical Security</option>
                    <option value="warning" {{ request('status') === 'warning' ? 'selected' : '' }}>Warning</option>
                </select>
            </div>

            {{-- Buttons --}}
            <div class="flex items-center gap-2">
                <button type="submit" class="flex-1 py-2 bg-[#801B2B] hover:bg-[#60121E] text-white font-bold rounded-xl text-xs transition-colors shadow-sm">
                    Filter
                </button>
                <a href="{{ route('admin.subscriptions.logs') }}" class="py-2 px-3 bg-gray-100 hover:bg-gray-200 text-gray-700 font-bold rounded-xl text-xs transition-colors">
                    Reset
                </a>
            </div>
        </form>
    </div>

    {{-- Logs Table Card --}}
    <div class="bg-white rounded-2xl border border-gray-200 shadow-sm overflow-hidden">
        <div class="p-5 border-b border-gray-100 flex items-center justify-between">
            <h3 class="font-bold text-darkgray text-sm">Audit Trail Entries</h3>
            <span class="text-xs text-gray-400">Storage log file: <code>storage/logs/payment-*.log</code></span>
        </div>

        @if($logs->isEmpty())
            <div class="p-12 text-center text-gray-400 text-xs">
                No payment gateway activity logs found for the selected criteria.
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-gray-50 text-gray-500 uppercase tracking-wider font-semibold border-b border-gray-100">
                        <tr>
                            <th class="py-3 px-4">Timestamp & IP</th>
                            <th class="py-3 px-4">Gateway</th>
                            <th class="py-3 px-4">Event</th>
                            <th class="py-3 px-4">Status</th>
                            <th class="py-3 px-4">Order / Txn ID</th>
                            <th class="py-3 px-4">User</th>
                            <th class="py-3 px-4">Amount & Method</th>
                            <th class="py-3 px-4">Latency</th>
                            <th class="py-3 px-4 text-right">Details</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 font-medium">
                        @foreach($logs as $log)
                            <tr class="hover:bg-gray-50/75 transition-colors {{ $log->status === 'critical' ? 'bg-red-50/50' : '' }}">
                                {{-- Timestamp & IP --}}
                                <td class="py-3 px-4 whitespace-nowrap">
                                    <span class="font-bold text-darkgray block">{{ $log->created_at->format('d M, Y h:i:s A') }}</span>
                                    <span class="text-[10px] text-gray-400 font-mono">{{ $log->ip_address ?? 'N/A' }}</span>
                                </td>

                                {{-- Gateway --}}
                                <td class="py-3 px-4">
                                    @if(strtolower($log->gateway) === 'paytm')
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-sky-50 text-sky-800 border border-sky-200">
                                            Paytm
                                        </span>
                                    @elseif(strtolower($log->gateway) === 'razorpay')
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-blue-50 text-blue-800 border border-blue-200">
                                            Razorpay
                                        </span>
                                    @else
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-gray-100 text-gray-700">
                                            {{ ucfirst($log->gateway) }}
                                        </span>
                                    @endif
                                </td>

                                {{-- Event --}}
                                <td class="py-3 px-4">
                                    <span class="font-mono text-xs font-bold text-darkgray block truncate max-w-[170px]" title="{{ $log->event }}">
                                        {{ $log->event }}
                                    </span>
                                    @if($log->response_code)
                                        <span class="text-[10px] text-gray-400">Code: {{ $log->response_code }}</span>
                                    @endif
                                </td>

                                {{-- Status --}}
                                <td class="py-3 px-4">
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full border text-[10px] font-bold uppercase {{ $log->status_badge }}">
                                        {{ $log->status }}
                                    </span>
                                </td>

                                {{-- Order ID & Txn ID --}}
                                <td class="py-3 px-4 font-mono">
                                    <span class="font-bold text-darkgray block truncate max-w-[160px]" title="{{ $log->order_id }}">
                                        {{ $log->order_id ?? 'N/A' }}
                                    </span>
                                    @if($log->transaction_id)
                                        <span class="text-[10px] text-gray-400 block truncate max-w-[160px]" title="{{ $log->transaction_id }}">
                                            Txn: {{ $log->transaction_id }}
                                        </span>
                                    @endif
                                </td>

                                {{-- User --}}
                                <td class="py-3 px-4">
                                    @if($log->user)
                                        <a href="{{ route('admin.users.show', $log->user_id) }}" class="font-bold text-darkgray hover:text-maroon truncate block max-w-[130px]">
                                            {{ $log->user->name }}
                                        </a>
                                        <span class="text-[10px] text-gray-400 block truncate max-w-[130px]">{{ $log->user->email }}</span>
                                    @else
                                        <span class="text-gray-400">Guest / System</span>
                                    @endif
                                </td>

                                {{-- Amount & Method --}}
                                <td class="py-3 px-4">
                                    @if($log->amount !== null)
                                        <span class="font-bold text-darkgray block">₹{{ number_format((float)$log->amount, 2) }}</span>
                                    @else
                                        <span class="text-gray-400 block">—</span>
                                    @endif
                                    <span class="text-[10px] text-gray-500">
                                        {{ $log->payment_method ?? ($log->payment_mode ?? '—') }}
                                        @if($log->bank_name)
                                            • {{ $log->bank_name }}
                                        @endif
                                    </span>
                                </td>

                                {{-- Duration --}}
                                <td class="py-3 px-4 whitespace-nowrap">
                                    @if($log->duration_ms !== null)
                                        <span class="text-xs font-mono {{ $log->duration_ms > 2000 ? 'text-amber-600 font-bold' : 'text-gray-500' }}">
                                            {{ $log->duration_ms }} ms
                                        </span>
                                    @else
                                        <span class="text-gray-400">—</span>
                                    @endif
                                </td>

                                {{-- Actions --}}
                                <td class="py-3 px-4 text-right whitespace-nowrap">
                                    <button type="button"
                                            @click="selectedLog = {{ json_encode($log) }}; modalOpen = true"
                                            class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-gray-100 hover:bg-[#801B2B] hover:text-white text-darkgray font-bold text-[11px] transition-colors">
                                        <span>View Payload</span>
                                    </button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if($logs->hasPages())
                <div class="p-4 border-t border-gray-100">
                    {{ $logs->links() }}
                </div>
            @endif
        @endif
    </div>

    {{-- Payload Inspection Modal --}}
    <div x-show="modalOpen"
         x-cloak
         class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/60 backdrop-blur-sm"
         @keydown.escape.window="modalOpen = false">
        
        <div class="bg-white rounded-2xl shadow-2xl max-w-3xl w-full max-h-[90vh] flex flex-col border border-gray-200 overflow-hidden"
             @click.outside="modalOpen = false">
            
            {{-- Modal Header --}}
            <div class="p-5 border-b border-gray-100 flex items-center justify-between bg-gray-50/75">
                <div class="flex items-center gap-2">
                    <span class="w-3 h-3 rounded-full" :class="{
                        'bg-emerald-500': selectedLog?.status === 'success',
                        'bg-rose-500': selectedLog?.status === 'failed',
                        'bg-red-600': selectedLog?.status === 'critical',
                        'bg-amber-500': selectedLog?.status === 'pending'
                    }"></span>
                    <h3 class="font-bold text-darkgray text-sm">Payment Event Payload Inspection</h3>
                </div>
                <button type="button" @click="modalOpen = false" class="text-gray-400 hover:text-darkgray text-xl font-bold leading-none p-1">
                    &times;
                </button>
            </div>

            {{-- Modal Body --}}
            <div class="p-6 overflow-y-auto space-y-4 text-xs">
                {{-- Quick metadata grid --}}
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                    <div class="bg-gray-50 rounded-xl p-3 border border-gray-100">
                        <span class="text-gray-400 block font-semibold text-[10px] uppercase">Event</span>
                        <span class="font-bold font-mono text-darkgray truncate block" x-text="selectedLog?.event"></span>
                    </div>
                    <div class="bg-gray-50 rounded-xl p-3 border border-gray-100">
                        <span class="text-gray-400 block font-semibold text-[10px] uppercase">Order ID</span>
                        <span class="font-bold font-mono text-darkgray truncate block" x-text="selectedLog?.order_id || 'N/A'"></span>
                    </div>
                    <div class="bg-gray-50 rounded-xl p-3 border border-gray-100">
                        <span class="text-gray-400 block font-semibold text-[10px] uppercase">Status</span>
                        <span class="font-bold uppercase" :class="{
                            'text-emerald-700': selectedLog?.status === 'success',
                            'text-rose-700': selectedLog?.status === 'failed',
                            'text-red-800': selectedLog?.status === 'critical'
                        }" x-text="selectedLog?.status"></span>
                    </div>
                    <div class="bg-gray-50 rounded-xl p-3 border border-gray-100">
                        <span class="text-gray-400 block font-semibold text-[10px] uppercase">Latency</span>
                        <span class="font-bold font-mono text-darkgray" x-text="(selectedLog?.duration_ms || '—') + ' ms'"></span>
                    </div>
                </div>

                <div x-show="selectedLog?.error_message" class="bg-rose-50 border border-rose-200 rounded-xl p-3 text-rose-800">
                    <strong class="font-bold block mb-0.5">Error / Alert Details:</strong>
                    <span x-text="selectedLog?.error_message"></span>
                </div>

                {{-- Sanitized Request Data --}}
                <div>
                    <h4 class="font-bold text-darkgray mb-1 uppercase tracking-wider text-[11px]">Sanitized Request Payload:</h4>
                    <div class="bg-gray-900 text-gray-200 p-3 rounded-xl font-mono text-[11px] overflow-x-auto max-h-48">
                        <pre x-text="JSON.stringify(selectedLog?.request_data || {}, null, 2)"></pre>
                    </div>
                </div>

                {{-- Sanitized Response Data --}}
                <div>
                    <h4 class="font-bold text-darkgray mb-1 uppercase tracking-wider text-[11px]">Sanitized Response Payload:</h4>
                    <div class="bg-gray-900 text-gray-200 p-3 rounded-xl font-mono text-[11px] overflow-x-auto max-h-48">
                        <pre x-text="JSON.stringify(selectedLog?.response_data || {}, null, 2)"></pre>
                    </div>
                </div>

                {{-- Client info --}}
                <div class="pt-2 border-t border-gray-100 flex flex-col sm:flex-row sm:items-center justify-between text-[11px] text-gray-500 gap-1">
                    <span>IP Address: <strong class="text-darkgray font-mono" x-text="selectedLog?.ip_address || 'N/A'"></strong></span>
                    <span class="truncate max-w-md" :title="selectedLog?.user_agent">Agent: <span x-text="selectedLog?.user_agent || 'N/A'"></span></span>
                </div>
            </div>

            {{-- Modal Footer --}}
            <div class="p-4 border-t border-gray-100 bg-gray-50 flex items-center justify-between">
                <span class="text-[11px] text-gray-400">All sensitive credentials (passwords, CVVs, keys) are strictly masked.</span>
                <button type="button" @click="modalOpen = false" class="px-4 py-2 bg-gray-200 hover:bg-gray-300 text-darkgray font-bold rounded-xl text-xs transition-colors">
                    Close
                </button>
            </div>
        </div>
    </div>

</div>
@endsection

