@extends('layouts.admin')

@section('title', 'Payment Gateway Status Check')
@section('page-title', 'Payment Status Verification')

@section('content')
<div class="space-y-6 pb-12">

    {{-- Breadcrumb & Back Link --}}
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <div class="flex items-center gap-2 text-xs text-gray-500 mb-1">
                <a href="{{ route('admin.dashboard') }}" class="hover:text-maroon">Dashboard</a>
                <span>/</span>
                <a href="{{ route('admin.subscriptions.index') }}" class="hover:text-maroon">Subscriptions</a>
                <span>/</span>
                <span class="text-darkgray font-semibold">Status Verification</span>
            </div>
            <h1 class="text-2xl font-bold text-darkgray">Paytm & Gateway Status Verification</h1>
            <p class="text-xs text-gray-500">Query live payment status directly from Paytm PG Server-to-Server API (/v3/order/status) and resolve status mismatches.</p>
        </div>
        <div class="flex items-center gap-3">
            <a href="{{ route('admin.subscriptions.index') }}" class="px-4 py-2 bg-gray-100 hover:bg-gray-200 text-darkgray text-xs font-bold rounded-xl transition-colors flex items-center gap-1.5">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
                <span>Back to Subscriptions</span>
            </a>
        </div>
    </div>

    {{-- Search / Lookup Card --}}
    <div class="bg-white rounded-2xl border border-gray-200 p-6 shadow-sm">
        <form method="GET" action="{{ route('admin.subscriptions.status') }}" id="adminStatusForm" class="flex flex-col md:flex-row gap-3">
            <div class="relative flex-1">
                <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-gray-400">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-18 0 7 7 0 0114 0z"/>
                    </svg>
                </div>
                <input type="text"
                       name="order_id"
                       id="adminOrderIdInput"
                       value="{{ $orderId }}"
                       required
                       placeholder="Enter Order ID or Gateway Transaction ID (e.g. PAYTM_SUB_...)"
                       class="w-full pl-10 pr-4 py-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-maroon focus:border-maroon text-sm font-mono uppercase placeholder:normal-case placeholder:font-sans transition-all">
            </div>
            <button type="submit"
                    id="adminSubmitBtn"
                    class="px-6 py-3 bg-[#801B2B] hover:bg-[#60121E] text-white font-bold rounded-xl text-sm transition-all shadow-md flex items-center justify-center gap-2 flex-shrink-0">
                <span id="adminBtnSpinner" class="hidden animate-spin rounded-full h-4 w-4 border-2 border-white border-t-transparent"></span>
                <svg id="adminBtnIcon" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                </svg>
                <span>Query Paytm S2S API</span>
            </button>
        </form>
    </div>

    {{-- Inspection & Comparison Results --}}
    @if(!empty($orderId))
        @php
            $isRazorpayOrder = ($subscription && $subscription->payment_gateway === 'razorpay') || str_starts_with($orderId, 'order_') || str_starts_with($orderId, 'pay_');
            $syncRoute = $isRazorpayOrder ? route('admin.subscriptions.sync-razorpay') : route('admin.subscriptions.sync-status');
            $gatewayDisplayName = $isRazorpayOrder ? 'Razorpay' : 'Paytm';

            $isGatewaySuccess = !empty($statusResult['success']) || !empty($statusResult['is_paid']);
            $isGatewayPending = !empty($statusResult['isPending']) || (($statusResult['payment_status'] ?? '') === 'pending');
            $isGatewayFailed  = !empty($statusResult['isFailed']) || (($statusResult['payment_status'] ?? '') === 'failed');

            $isLocalSuccess = ($subscription && $subscription->status === 'active' && $subscription->payment_status === 'paid');
            $isLocalPending = ($subscription && $subscription->status === 'pending');
            $hasMismatch = ($isGatewaySuccess && !$isLocalSuccess);
        @endphp

        {{-- Mismatch & Sync Callout Banner --}}
        @if($hasMismatch)
            <div class="bg-amber-50 border-2 border-amber-400 rounded-2xl p-6 shadow-sm flex flex-col md:flex-row md:items-center justify-between gap-4">
                <div class="flex items-start gap-3">
                    <div class="w-10 h-10 rounded-full bg-amber-500 text-white flex items-center justify-center flex-shrink-0 font-bold text-lg">⚠️</div>
                    <div>
                        <h4 class="font-bold text-amber-900 text-base">Status Mismatch Detected!</h4>
                        <p class="text-xs sm:text-sm text-amber-800 mt-0.5">
                            {{ $gatewayDisplayName }} Gateway reports this transaction is <strong class="uppercase font-bold text-emerald-800">SUCCESS / PAID</strong>, but the local database subscription status is <strong class="uppercase font-bold text-amber-900">{{ $subscription->status ?? 'NOT FOUND' }}</strong>.
                        </p>
                    </div>
                </div>

                @if($subscription)
                    <form action="{{ $syncRoute }}" method="POST" onsubmit="return confirm('Confirm force-activation of this subscription based on {{ $gatewayDisplayName }} verified status?');">
                        @csrf
                        <input type="hidden" name="order_id" value="{{ $orderId }}">
                        <button type="submit" class="px-5 py-2.5 bg-emerald-700 hover:bg-emerald-800 text-white font-bold rounded-xl text-xs transition-colors shadow-md flex items-center gap-2 flex-shrink-0 whitespace-nowrap">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                            <span>Sync & Activate Subscription</span>
                        </button>
                    </form>
                @endif
            </div>
        @elseif($isGatewaySuccess && $isLocalSuccess)
            <div class="bg-emerald-50 border border-emerald-300 rounded-2xl p-4 flex items-center gap-3 text-emerald-800 text-xs font-semibold">
                <span class="w-6 h-6 rounded-full bg-emerald-500 text-white flex items-center justify-center text-xs font-bold">✓</span>
                <span>Both {{ $gatewayDisplayName }} Gateway and Local Database are fully synchronized and active.</span>
            </div>
        @endif

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">

            {{-- 1. Paytm Gateway S2S Verification Result --}}
            <div class="bg-white rounded-2xl border border-gray-200 shadow-sm overflow-hidden flex flex-col">
                <div class="p-5 border-b border-gray-100 bg-gray-50/75 flex items-center justify-between">
                    <div class="flex items-center gap-2">
                        <span class="w-2.5 h-2.5 rounded-full {{ $isGatewaySuccess ? 'bg-emerald-500 animate-pulse' : ($isGatewayPending ? 'bg-amber-500 animate-pulse' : 'bg-rose-500') }}"></span>
                        <h3 class="font-bold text-darkgray text-sm">Paytm PG S2S Status (/v3/order/status)</h3>
                    </div>
                    <span class="px-2.5 py-1 rounded-full text-xs font-mono font-bold {{ $isGatewaySuccess ? 'bg-emerald-100 text-emerald-800' : ($isGatewayPending ? 'bg-amber-100 text-amber-800' : 'bg-rose-100 text-rose-800') }}">
                        {{ $statusResult['resultStatus'] ?? 'UNKNOWN' }}
                    </span>
                </div>

                <div class="p-6 space-y-4 flex-1">
                    <div class="grid grid-cols-2 gap-4 text-xs">
                        <div class="bg-gray-50 rounded-xl p-3 border border-gray-100">
                            <span class="text-gray-400 block uppercase font-semibold text-[10px]">Result Code</span>
                            <span class="font-bold text-darkgray font-mono">{{ $statusResult['resultCode'] ?? 'N/A' }}</span>
                        </div>
                        <div class="bg-gray-50 rounded-xl p-3 border border-gray-100">
                            <span class="text-gray-400 block uppercase font-semibold text-[10px]">Result Message</span>
                            <span class="font-bold text-darkgray truncate block" title="{{ $statusResult['resultMsg'] ?? 'N/A' }}">{{ $statusResult['resultMsg'] ?? 'N/A' }}</span>
                        </div>
                    </div>

                    <div class="space-y-2.5 text-xs divide-y divide-gray-100 pt-1">
                        <div class="flex items-center justify-between py-1.5">
                            <span class="text-gray-500 font-medium">Gateway Txn ID:</span>
                            <span class="font-mono font-bold text-darkgray">{{ $statusResult['txnId'] ?? 'N/A' }}</span>
                        </div>
                        <div class="flex items-center justify-between py-1.5">
                            <span class="text-gray-500 font-medium">Transaction Amount:</span>
                            <span class="font-bold text-darkgray text-sm">{{ !empty($statusResult['txnAmount']) ? '₹' . number_format((float)$statusResult['txnAmount'], 2) : 'N/A' }}</span>
                        </div>
                        <div class="flex items-center justify-between py-1.5">
                            <span class="text-gray-500 font-medium">Payment Mode / Method:</span>
                            <span class="font-bold text-darkgray">
                                {{ $statusResult['paymentMethod'] ?? 'N/A' }}
                                @if(!empty($statusResult['paymentMode']))
                                    <span class="text-gray-400 font-normal">({{ $statusResult['paymentMode'] }})</span>
                                @endif
                            </span>
                        </div>
                        <div class="flex items-center justify-between py-1.5">
                            <span class="text-gray-500 font-medium">Bank Name:</span>
                            <span class="font-bold text-darkgray">{{ $statusResult['bankName'] ?? 'N/A' }}</span>
                        </div>
                        <div class="flex items-center justify-between py-1.5">
                            <span class="text-gray-500 font-medium">Bank Txn Ref ID:</span>
                            <span class="font-mono font-bold text-darkgray">{{ $statusResult['bankTxnId'] ?? 'N/A' }}</span>
                        </div>
                        <div class="flex items-center justify-between py-1.5">
                            <span class="text-gray-500 font-medium">Txn Timestamp:</span>
                            <span class="font-medium text-darkgray">{{ $statusResult['txnDate'] ?? 'N/A' }}</span>
                        </div>
                        <div class="flex items-center justify-between py-1.5">
                            <span class="text-gray-500 font-medium">Checksum Signature:</span>
                            <span>
                                @if(($statusResult['signatureValid'] ?? null) === true)
                                    <span class="text-emerald-700 font-bold bg-emerald-50 px-2 py-0.5 rounded border border-emerald-200">✓ Verified Authentic</span>
                                @elseif(($statusResult['signatureValid'] ?? null) === false)
                                    <span class="text-rose-700 font-bold bg-rose-50 px-2 py-0.5 rounded border border-rose-200">✗ Signature Failed</span>
                                @else
                                    <span class="text-gray-500">Not present / Untracked</span>
                                @endif
                            </span>
                        </div>
                    </div>

                    {{-- Raw JSON accordion --}}
                    <div x-data="{ showRaw: false }" class="pt-3 border-t border-gray-100">
                        <button type="button" @click="showRaw = !showRaw" class="text-[11px] font-bold text-gray-500 hover:text-maroon flex items-center gap-1 transition-colors">
                            <svg class="w-3.5 h-3.5 transition-transform" :class="showRaw ? 'rotate-90' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                            <span x-text="showRaw ? 'Hide Raw Paytm S2S JSON Response' : 'View Raw Paytm S2S JSON Response'"></span>
                        </button>
                        <div x-show="showRaw" x-cloak class="mt-2 bg-gray-900 text-gray-200 p-3 rounded-xl text-[11px] font-mono overflow-x-auto max-h-60">
                            <pre>{{ json_encode($statusResult['raw'] ?? $statusResult, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) }}</pre>
                        </div>
                    </div>
                </div>
            </div>

            {{-- 2. Local Database Subscription Record --}}
            <div class="bg-white rounded-2xl border border-gray-200 shadow-sm overflow-hidden flex flex-col">
                <div class="p-5 border-b border-gray-100 bg-gray-50/75 flex items-center justify-between">
                    <h3 class="font-bold text-darkgray text-sm">Local Database Record</h3>
                    @if($subscription)
                        <span class="px-2.5 py-1 rounded-full text-xs font-bold capitalize {{ $subscription->status === 'active' ? 'bg-emerald-100 text-emerald-800' : ($subscription->status === 'pending' ? 'bg-amber-100 text-amber-800' : 'bg-rose-100 text-rose-800') }}">
                            {{ $subscription->status }} ({{ $subscription->payment_status }})
                        </span>
                    @else
                        <span class="px-2.5 py-1 rounded-full text-xs font-bold bg-gray-100 text-gray-600">No Record</span>
                    @endif
                </div>

                <div class="p-6 space-y-4 flex-1">
                    @if(!$subscription)
                        <div class="h-full flex flex-col items-center justify-center text-center p-8 text-gray-400">
                            <div class="w-12 h-12 rounded-full bg-gray-100 flex items-center justify-center text-xl mb-2">🔍</div>
                            <h4 class="font-bold text-darkgray text-sm">No Matching Subscription Found</h4>
                            <p class="text-xs text-gray-500 mt-1 max-w-xs">No subscription in the local database matches Order ID <code>{{ $orderId }}</code>.</p>
                        </div>
                    @else
                        {{-- User overview --}}
                        @php
                            $subUserName = $subscription->user?->name ?? 'Deleted User';
                            $subUserPhoto = $subscription->user?->photo_url ?? ('https://ui-avatars.com/api/?name=' . urlencode($subUserName) . '&color=8d1329&background=faf7f2');
                        @endphp
                        <div class="flex items-center gap-3 p-3 bg-gray-50 rounded-xl border border-gray-100">
                            <img src="{{ $subUserPhoto }}" alt="" class="w-10 h-10 rounded-full object-cover border border-gray-200">
                            <div class="min-w-0 flex-1">
                                <h4 class="font-bold text-darkgray text-sm truncate">
                                    @if($subscription->user)
                                        <a href="{{ route('admin.users.show', $subscription->user_id) }}" class="hover:text-maroon transition-colors" target="_blank">{{ $subUserName }}</a>
                                    @else
                                        <span class="text-gray-400">{{ $subUserName }}</span>
                                    @endif
                                </h4>
                                <p class="text-xs text-gray-500 truncate">{{ $subscription->user?->email ?? 'N/A' }} • {{ $subscription->user?->profile_id ?? 'No Profile ID' }}</p>
                            </div>
                            <a href="{{ route('admin.subscriptions.show', $subscription->id) }}" class="text-xs font-bold text-maroon hover:underline flex-shrink-0" target="_blank">
                                View Sub #{{ $subscription->id }} →
                            </a>
                        </div>

                        <div class="space-y-2.5 text-xs divide-y divide-gray-100 pt-1">
                            <div class="flex items-center justify-between py-1.5">
                                <span class="text-gray-500 font-medium">Plan Name:</span>
                                <span class="font-bold text-darkgray">{{ $subscription->plan_name ?? (optional($subscription->subscriptionPlan)->name ?? ucfirst($subscription->plan)) }} ({{ \App\Models\Plan::formatBillingCycle($subscription->billing_cycle, $subscription->duration_days) }})</span>
                            </div>
                            <div class="flex items-center justify-between py-1.5">
                                <span class="text-gray-500 font-medium">DB Amount:</span>
                                <span class="font-bold text-darkgray text-sm">₹{{ number_format((float)$subscription->amount, 2) }}</span>
                            </div>
                            <div class="flex items-center justify-between py-1.5">
                                <span class="text-gray-500 font-medium">Payment Gateway:</span>
                                <span class="font-bold text-darkgray capitalize">{{ $subscription->payment_gateway ?? 'Manual' }}</span>
                            </div>
                            <div class="flex items-center justify-between py-1.5">
                                <span class="text-gray-500 font-medium">Stored Payment Method:</span>
                                <span class="font-bold text-darkgray">{{ $subscription->formatted_payment_method ?? ($subscription->payment_method ?? 'N/A') }}</span>
                            </div>
                            <div class="flex items-center justify-between py-1.5">
                                <span class="text-gray-500 font-medium">Stored Bank Details:</span>
                                <span class="font-bold text-darkgray">{{ $subscription->bank_name ?? 'N/A' }} {{ $subscription->bank_txn_id ? '('.$subscription->bank_txn_id.')' : '' }}</span>
                            </div>
                            <div class="flex items-center justify-between py-1.5">
                                <span class="text-gray-500 font-medium">Created At:</span>
                                <span class="font-medium text-darkgray">{{ optional($subscription->created_at)->format('d M Y, h:i A') }}</span>
                            </div>
                            <div class="flex items-center justify-between py-1.5">
                                <span class="text-gray-500 font-medium">Plan Validity:</span>
                                <span class="font-medium text-darkgray">
                                    {{ optional($subscription->starts_at)->format('d M Y') ?? 'N/A' }} &rarr; {{ optional($subscription->expires_at)->format('d M Y') ?? 'N/A' }}
                                </span>
                            </div>
                        </div>

                        {{-- Manual Activation Fallback --}}
                        @if($subscription->status === 'pending')
                            <div class="pt-3 border-t border-gray-100 flex items-center justify-between gap-3">
                                <span class="text-xs text-gray-500">Need to manually activate?</span>
                                <form action="{{ route('admin.subscriptions.activate', $subscription->id) }}" method="POST" onsubmit="return confirm('Manually activate this subscription now?');">
                                    @csrf @method('PATCH')
                                    <button type="submit" class="px-3.5 py-1.5 bg-green-600 hover:bg-green-700 text-white font-bold rounded-lg text-xs transition-colors">
                                        Activate Without S2S
                                    </button>
                                </form>
                            </div>
                        @endif
                    @endif
                </div>
            </div>

        </div>
    @endif

    {{-- Recent Orders Quick Verification Table --}}
    <div class="bg-white rounded-2xl border border-gray-200 shadow-sm overflow-hidden">
        <div class="p-6 border-b border-gray-100 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h3 class="text-base font-bold text-darkgray">Recent Gateway Orders</h3>
                <p class="text-xs text-gray-500 mt-0.5">Click "Verify Status" on any record to query the live Paytm PG API immediately.</p>
            </div>
            <span class="text-xs text-gray-400 font-medium">Showing latest orders</span>
        </div>

        @if($recentOrders->isEmpty())
            <div class="p-12 text-center text-gray-400 text-xs">
                No orders with Gateway Order IDs found.
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-gray-50 text-gray-500 uppercase tracking-wider font-semibold border-b border-gray-100">
                        <tr>
                            <th class="py-3 px-4">User</th>
                            <th class="py-3 px-4">Order ID</th>
                            <th class="py-3 px-4">Plan</th>
                            <th class="py-3 px-4">Amount</th>
                            <th class="py-3 px-4">Gateway</th>
                            <th class="py-3 px-4">Payment Method</th>
                            <th class="py-3 px-4">Status</th>
                            <th class="py-3 px-4">Date</th>
                            <th class="py-3 px-4 text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 font-medium">
                        @foreach($recentOrders as $order)
                            @php
                                $statusBadge = match($order->status) {
                                    'active'    => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                                    'pending'   => 'bg-amber-50 text-amber-700 border-amber-200',
                                    'cancelled' => 'bg-rose-50 text-rose-700 border-rose-200',
                                    'expired'   => 'bg-gray-100 text-gray-600 border-gray-200',
                                    default     => 'bg-gray-100 text-gray-600 border-gray-200'
                                };
                            @endphp
                            <tr class="hover:bg-gray-50/75 transition-colors {{ $orderId === $order->gateway_order_id ? 'bg-amber-50/60' : '' }}">
                                <td class="py-3 px-4">
                                    <a href="{{ route('admin.users.show', $order->user_id) }}" class="font-bold text-darkgray hover:text-maroon transition-colors block truncate max-w-[130px]">
                                        {{ optional($order->user)->name ?? 'User #' . $order->user_id }}
                                    </a>
                                    <span class="text-[10px] text-gray-400 block truncate max-w-[130px]">{{ optional($order->user)->email }}</span>
                                </td>
                                <td class="py-3 px-4 font-mono font-bold text-darkgray">
                                    <span class="truncate inline-block max-w-[170px]" title="{{ $order->gateway_order_id }}">
                                        {{ $order->gateway_order_id }}
                                    </span>
                                </td>
                                <td class="py-3 px-4">
                                    <span class="font-bold text-darkgray">{{ $order->plan_name ?? (optional($order->subscriptionPlan)->name ?? ucfirst($order->plan)) }}</span>
                                    <span class="text-[10px] text-gray-400 block capitalize">{{ \App\Models\Plan::formatBillingCycle($order->billing_cycle, $order->duration_days) }}</span>
                                </td>
                                <td class="py-3 px-4 font-bold text-darkgray">
                                    ₹{{ number_format((float) $order->amount, 2) }}
                                </td>
                                <td class="py-3 px-4 capitalize font-semibold text-gray-600">
                                    {{ $order->payment_gateway ?? 'Paytm' }}
                                </td>
                                <td class="py-3 px-4">
                                    <span class="text-xs text-gray-700">{{ $order->formatted_payment_method ?? ($order->payment_method ?? 'N/A') }}</span>
                                    @if($order->bank_name)
                                        <span class="text-[10px] text-gray-400 block truncate max-w-[110px]" title="{{ $order->bank_name }}">{{ $order->bank_name }}</span>
                                    @endif
                                </td>
                                <td class="py-3 px-4">
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full border text-[10px] font-bold capitalize {{ $statusBadge }}">
                                        {{ $order->status }}
                                    </span>
                                </td>
                                <td class="py-3 px-4 text-gray-500 whitespace-nowrap">
                                    {{ optional($order->created_at)->format('d M, Y') }}
                                </td>
                                <td class="py-3 px-4 text-right">
                                    <a href="{{ route('admin.subscriptions.status', ['order_id' => $order->gateway_order_id]) }}"
                                       class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg bg-gray-100 hover:bg-[#801B2B] hover:text-white text-darkgray font-bold text-xs transition-colors">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                                        <span>Verify Live</span>
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if($recentOrders->hasPages())
                <div class="p-4 border-t border-gray-100">
                    {{ $recentOrders->links() }}
                </div>
            @endif
        @endif
    </div>

</div>
@endsection

@section('scripts')
<script>
    document.getElementById('adminStatusForm')?.addEventListener('submit', function() {
        const spinner = document.getElementById('adminBtnSpinner');
        const icon = document.getElementById('adminBtnIcon');
        const btn = document.getElementById('adminSubmitBtn');
        if (spinner && icon) {
            spinner.classList.remove('hidden');
            icon.classList.add('hidden');
        }
        if (btn) {
            btn.disabled = true;
        }
    });
</script>
@endsection

