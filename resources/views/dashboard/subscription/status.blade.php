@extends('layouts.dashboard')

@section('title', 'Payment & Order Status')
@section('page-title', 'Payment Status')
@section('page-subtitle', 'Track, verify, and check live payment status for your subscription orders.')

@section('content')
<div class="max-w-5xl mx-auto space-y-8 pb-12">

    {{-- Session Flash Alerts --}}
    @if(session('success'))
        <div class="bg-gradient-to-r from-emerald-600 to-teal-600 text-white p-4 rounded-2xl shadow-md flex items-center justify-between text-xs sm:text-sm font-semibold">
            <div class="flex items-center gap-2.5">
                <span class="w-6 h-6 rounded-full bg-white/20 flex items-center justify-center font-bold text-xs">✓</span>
                <span>{{ session('success') }}</span>
            </div>
            <button onclick="this.parentElement.remove()" class="text-white/80 hover:text-white font-bold text-xl leading-none">&times;</button>
        </div>
    @endif

    @if(session('error'))
        <div class="bg-gradient-to-r from-rose-600 to-red-600 text-white p-4 rounded-2xl shadow-md flex items-center justify-between text-xs sm:text-sm font-semibold">
            <div class="flex items-center gap-2.5">
                <span class="w-6 h-6 rounded-full bg-white/20 flex items-center justify-center font-bold text-xs">!</span>
                <span>{{ session('error') }}</span>
            </div>
            <button onclick="this.parentElement.remove()" class="text-white/80 hover:text-white font-bold text-xl leading-none">&times;</button>
        </div>
    @endif

    @if(!empty($newlyActivated))
        <div class="bg-gradient-to-r from-emerald-500 via-teal-600 to-emerald-700 text-white p-5 rounded-2xl shadow-lg border border-emerald-400/40 flex flex-col sm:flex-row items-center justify-between gap-4 animate-bounce-short">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-full bg-white/20 flex items-center justify-center text-xl font-bold flex-shrink-0">🎉</div>
                <div>
                    <h4 class="font-bold text-base">Plan Activated Automatically!</h4>
                    <p class="text-xs sm:text-sm text-emerald-100">Paytm verified your transaction as successful. Your membership features have been unlocked immediately.</p>
                </div>
            </div>
            <a href="{{ route('subscription.index') }}" class="px-4 py-2 bg-white text-emerald-800 font-bold rounded-xl text-xs hover:bg-emerald-50 transition-all shadow-sm flex-shrink-0">
                View Subscription
            </a>
        </div>
    @endif

    {{-- Order ID Search Card --}}
    <div class="bg-white rounded-2xl border border-cream shadow-sm p-6 sm:p-8 relative overflow-hidden">
        <div class="absolute -right-8 -top-8 w-32 h-32 bg-gold/10 rounded-full blur-2xl pointer-events-none"></div>

        <div class="max-w-2xl">
            <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-[#801B2B]/10 text-[#801B2B] text-xs font-bold mb-3 uppercase tracking-wider">
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                Real-Time Verification
            </div>
            <h2 class="text-xl sm:text-2xl font-serif font-bold text-darkgray">Check Live Payment Status</h2>
            <p class="text-sm text-gray-500 mt-1">
                Enter your <strong class="text-darkgray font-medium">Order ID</strong> (found in your payment confirmation or your orders below) to check live status directly with Paytm Gateway.
            </p>
        </div>

        <form method="GET" action="{{ route('subscription.status.check') }}" id="statusSearchForm" class="mt-6 flex flex-col sm:flex-row gap-3">
            <div class="relative flex-1">
                <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-gray-400">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                    </svg>
                </div>
                <input type="text"
                       name="order_id"
                       id="orderIdInput"
                       value="{{ $orderId }}"
                       required
                       placeholder="e.g. PAYTM_SUB_57_1793914648_EOWE"
                       class="w-full pl-10 pr-4 py-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-maroon focus:border-maroon text-sm font-mono text-darkgray uppercase placeholder:normal-case placeholder:font-sans transition-all">
            </div>
            <button type="submit"
                    id="submitCheckBtn"
                    class="px-6 py-3 bg-[#801B2B] hover:bg-[#60121E] text-white font-bold rounded-xl text-sm transition-all shadow-md flex items-center justify-center gap-2 flex-shrink-0">
                <span id="btnSpinner" class="hidden animate-spin rounded-full h-4 w-4 border-2 border-white border-t-transparent"></span>
                <svg id="btnIcon" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                </svg>
                <span>Check Live Status</span>
            </button>
        </form>
    </div>

    {{-- Live Result Card --}}
    @if(!empty($orderId) && ($subscription || !empty($statusResult)))
        @php
            $isSuccess = (!empty($statusResult['success']) || (optional($subscription)->payment_status === 'paid' && optional($subscription)->status === 'active'));
            $isPending = (!empty($statusResult['isPending']) || (optional($subscription)->status === 'pending' && !$isSuccess));
            $isFailed  = (!empty($statusResult['isFailed']) || (optional($subscription)->payment_status === 'failed' && !$isSuccess));

            $resultStatus = $statusResult['resultStatus'] ?? (
                $isSuccess ? 'TXN_SUCCESS' : ($isFailed ? 'TXN_FAILURE' : ($isPending ? 'PENDING' : 'NOT_FOUND'))
            );

            $resultMsg = $statusResult['resultMsg'] ?? (
                $isSuccess ? 'Transaction Completed Successfully' : (
                    $isPending ? 'Transaction is Pending / In Progress' : 'No response from payment gateway'
                )
            );

            $paymentMethod = $statusResult['paymentMethod'] ?? ($subscription?->formatted_payment_method ?? ($subscription?->payment_method ?? 'Paytm'));
            $bankName = $statusResult['bankName'] ?? ($subscription?->bank_name ?? null);
            $bankTxnId = $statusResult['bankTxnId'] ?? ($subscription?->bank_txn_id ?? null);
            $txnId = $statusResult['txnId'] ?? ($subscription?->gateway_payment_id ?? null);
            $amount = $statusResult['txnAmount'] ?? ($subscription?->amount ?? null);
            $planName = $subscription?->plan_name ?? (optional($subscription?->subscriptionPlan)->name ?? 'Subscription');
        @endphp

        <div class="bg-white rounded-2xl border {{ $isSuccess ? 'border-emerald-300 shadow-emerald-50' : ($isPending ? 'border-amber-300 shadow-amber-50' : 'border-rose-300 shadow-rose-50') }} shadow-lg overflow-hidden transition-all">
            {{-- Top Result Status Banner --}}
            <div class="{{ $isSuccess ? 'bg-gradient-to-r from-emerald-600 to-teal-700' : ($isPending ? 'bg-gradient-to-r from-amber-500 to-amber-600' : 'bg-gradient-to-r from-rose-600 to-red-700') }} text-white p-6 sm:p-7 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div class="flex items-center gap-4">
                    <div class="w-14 h-14 rounded-2xl bg-white/20 backdrop-blur-sm flex items-center justify-center flex-shrink-0 shadow-inner">
                        @if($isSuccess)
                            <svg class="w-8 h-8 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/>
                            </svg>
                        @elseif($isPending)
                            <svg class="w-8 h-8 text-white animate-spin" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                            </svg>
                        @else
                            <svg class="w-8 h-8 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"/>
                            </svg>
                        @endif
                    </div>
                    <div>
                        <div class="flex items-center gap-2">
                            <span class="text-xs uppercase tracking-widest font-extrabold text-white/80">Gateway Live Status</span>
                            <span class="px-2 py-0.5 rounded-full bg-white/25 text-white text-[11px] font-mono font-bold">{{ $resultStatus }}</span>
                        </div>
                        <h3 class="text-xl sm:text-2xl font-bold mt-0.5">
                            @if($isSuccess)
                                Payment Successful
                            @elseif($isPending)
                                Payment Pending / In Verification
                            @else
                                Payment Failed or Not Completed
                            @endif
                        </h3>
                        <p class="text-xs sm:text-sm text-white/90 mt-0.5">{{ $resultMsg }}</p>
                    </div>
                </div>

                @if($amount)
                    <div class="text-left sm:text-right bg-white/10 px-4 py-3 rounded-xl backdrop-blur-sm border border-white/15">
                        <span class="text-xs text-white/80 block uppercase tracking-wider font-semibold">Amount</span>
                        <span class="text-2xl sm:text-3xl font-extrabold text-white">₹{{ number_format((float) $amount, 2) }}</span>
                    </div>
                @endif
            </div>

            {{-- Breakdown Grid --}}
            <div class="p-6 sm:p-8 space-y-6">
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">

                    {{-- Order ID --}}
                    <div class="bg-gray-50 rounded-xl p-4 border border-gray-100">
                        <span class="text-xs font-semibold text-gray-500 block uppercase tracking-wider">Order ID</span>
                        <div class="flex items-center justify-between gap-2 mt-1">
                            <span class="text-sm font-mono font-bold text-darkgray truncate" title="{{ $orderId }}">{{ $orderId }}</span>
                            <button onclick="copyToClipboard('{{ $orderId }}', this)" title="Copy Order ID" class="text-gray-400 hover:text-maroon transition-colors p-1">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z"/></svg>
                            </button>
                        </div>
                    </div>

                    {{-- Paytm / Gateway Txn ID --}}
                    <div class="bg-gray-50 rounded-xl p-4 border border-gray-100">
                        <span class="text-xs font-semibold text-gray-500 block uppercase tracking-wider">Gateway Transaction ID</span>
                        <div class="flex items-center justify-between gap-2 mt-1">
                            <span class="text-sm font-mono font-bold text-darkgray truncate" title="{{ $txnId ?? 'Pending / Not Available' }}">{{ $txnId ?? 'N/A' }}</span>
                            @if($txnId)
                                <button onclick="copyToClipboard('{{ $txnId }}', this)" title="Copy Txn ID" class="text-gray-400 hover:text-maroon transition-colors p-1">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z"/></svg>
                                </button>
                            @endif
                        </div>
                    </div>

                    {{-- Payment Method / Mode --}}
                    <div class="bg-gray-50 rounded-xl p-4 border border-gray-100">
                        <span class="text-xs font-semibold text-gray-500 block uppercase tracking-wider">Payment Method</span>
                        <div class="mt-1 flex items-center gap-2">
                            @if(in_array(strtoupper($paymentMethod), ['UPI']))
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-indigo-50 border border-indigo-200 text-indigo-700 font-bold text-xs">
                                    📱 UPI
                                </span>
                            @elseif(str_contains(strtoupper($paymentMethod), 'CARD'))
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-blue-50 border border-blue-200 text-blue-700 font-bold text-xs">
                                    💳 {{ $paymentMethod }}
                                </span>
                            @elseif(str_contains(strtoupper($paymentMethod), 'NET') || strtoupper($paymentMethod) === 'NB')
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-purple-50 border border-purple-200 text-purple-700 font-bold text-xs">
                                    🏦 Net Banking
                                </span>
                            @elseif(str_contains(strtoupper($paymentMethod), 'WALLET') || strtoupper($paymentMethod) === 'PPI')
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-cyan-50 border border-cyan-200 text-cyan-700 font-bold text-xs">
                                    👛 Wallet
                                </span>
                            @else
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-gray-100 border border-gray-200 text-darkgray font-bold text-xs">
                                    ⚡ {{ $paymentMethod }}
                                </span>
                            @endif
                        </div>
                    </div>

                    {{-- Bank Name --}}
                    @if($bankName)
                    <div class="bg-gray-50 rounded-xl p-4 border border-gray-100">
                        <span class="text-xs font-semibold text-gray-500 block uppercase tracking-wider">Bank Name</span>
                        <p class="text-sm font-bold text-darkgray mt-1 truncate">{{ $bankName }}</p>
                    </div>
                    @endif

                    {{-- Bank Transaction Ref ID --}}
                    @if($bankTxnId)
                    <div class="bg-gray-50 rounded-xl p-4 border border-gray-100">
                        <span class="text-xs font-semibold text-gray-500 block uppercase tracking-wider">Bank Reference / Txn ID</span>
                        <div class="flex items-center justify-between gap-2 mt-1">
                            <span class="text-sm font-mono font-bold text-darkgray truncate" title="{{ $bankTxnId }}">{{ $bankTxnId }}</span>
                            <button onclick="copyToClipboard('{{ $bankTxnId }}', this)" title="Copy Bank Ref" class="text-gray-400 hover:text-maroon transition-colors p-1">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z"/></svg>
                            </button>
                        </div>
                    </div>
                    @endif

                    {{-- Associated Plan --}}
                    <div class="bg-gray-50 rounded-xl p-4 border border-gray-100">
                        <span class="text-xs font-semibold text-gray-500 block uppercase tracking-wider">Membership Plan</span>
                        <p class="text-sm font-bold text-darkgray mt-1">{{ $planName }}</p>
                    </div>

                    {{-- Date & Time --}}
                    <div class="bg-gray-50 rounded-xl p-4 border border-gray-100">
                        <span class="text-xs font-semibold text-gray-500 block uppercase tracking-wider">Transaction Time</span>
                        <p class="text-sm font-medium text-darkgray mt-1">
                            {{ $statusResult['txnDate'] ?? (optional($subscription?->created_at)->format('d M Y, h:i A') ?? 'N/A') }}
                        </p>
                    </div>
                </div>

                {{-- Action / Resolution Buttons --}}
                <div class="pt-4 border-t border-gray-100 flex flex-wrap items-center justify-between gap-4">
                    @if($isSuccess)
                        <div class="flex items-center gap-2 text-xs font-bold text-emerald-700 bg-emerald-50 px-3 py-1.5 rounded-lg border border-emerald-200">
                            <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
                            Subscription is active and operational.
                        </div>
                        <div class="flex items-center gap-3">
                            <a href="{{ route('subscription.index') }}" class="px-4 py-2 bg-emerald-700 hover:bg-emerald-800 text-white font-bold rounded-xl text-xs transition-colors shadow-sm">
                                View Plan Details
                            </a>
                            <a href="{{ route('matches.index') }}" class="px-4 py-2 bg-gray-100 hover:bg-gray-200 text-darkgray font-bold rounded-xl text-xs transition-colors">
                                Explore Matches
                            </a>
                        </div>
                    @elseif($isPending)
                        <div class="flex items-center gap-2 text-xs font-medium text-amber-800 bg-amber-50 px-3 py-1.5 rounded-lg border border-amber-200">
                            <svg class="w-4 h-4 text-amber-600 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                            If money was debited from your bank, it may take 2-5 minutes for the bank to confirm status. Please check again shortly.
                        </div>
                        <a href="{{ route('subscription.status.check', ['order_id' => $orderId]) }}" class="px-4 py-2 bg-amber-600 hover:bg-amber-700 text-white font-bold rounded-xl text-xs transition-colors shadow-sm flex items-center gap-1.5">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                            Refresh Status
                        </a>
                    @else
                        <div class="flex items-center gap-2 text-xs font-medium text-rose-800 bg-rose-50 px-3 py-1.5 rounded-lg border border-rose-200">
                            <svg class="w-4 h-4 text-rose-600 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                            If payment failed or timed out, you can retry checkout without worries.
                        </div>
                        <a href="{{ route('subscription.index') }}" class="px-4 py-2 bg-maroon hover:bg-red-800 text-white font-bold rounded-xl text-xs transition-colors shadow-sm">
                            Try Again / Select Plan
                        </a>
                    @endif
                </div>
            </div>
        </div>
    @endif

    {{-- My Recent Subscription Orders Table --}}
    <div class="bg-white rounded-2xl border border-cream shadow-sm overflow-hidden">
        <div class="p-6 border-b border-gray-100 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h3 class="text-lg font-serif font-bold text-darkgray">Your Recent Subscription Orders</h3>
                <p class="text-xs text-gray-500 mt-0.5">Click "Check Status" on any order to query the payment gateway instantly.</p>
            </div>
            <a href="{{ route('subscription.index') }}" class="inline-flex items-center gap-1.5 text-xs font-bold text-maroon hover:text-red-800 transition-colors">
                <span>View Plans & Pricing</span>
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
            </a>
        </div>

        @if($recentOrders->isEmpty())
            <div class="p-12 text-center">
                <div class="w-16 h-16 rounded-full bg-cream mx-auto flex items-center justify-center text-2xl text-gray-400 mb-3">💳</div>
                <h4 class="text-base font-bold text-darkgray">No Orders Found</h4>
                <p class="text-xs text-gray-500 mt-1 max-w-sm mx-auto">You have not initiated any subscription orders yet. Upgrade your plan to unlock full contact access.</p>
                <a href="{{ route('subscription.index') }}" class="inline-block mt-4 px-5 py-2.5 bg-maroon hover:bg-red-800 text-white font-bold rounded-xl text-xs transition-all shadow-sm">
                    Browse Membership Plans
                </a>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-gray-50/75 text-gray-500 uppercase tracking-wider font-semibold border-b border-gray-100">
                        <tr>
                            <th class="py-3.5 px-4">Order ID</th>
                            <th class="py-3.5 px-4">Plan</th>
                            <th class="py-3.5 px-4">Amount</th>
                            <th class="py-3.5 px-4">Payment Method</th>
                            <th class="py-3.5 px-4">Status</th>
                            <th class="py-3.5 px-4">Date</th>
                            <th class="py-3.5 px-4 text-right">Action</th>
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
                            <tr class="hover:bg-cream/40 transition-colors {{ $orderId === $order->gateway_order_id ? 'bg-amber-50/50' : '' }}">
                                <td class="py-3.5 px-4 font-mono font-bold text-darkgray">
                                    <span class="truncate inline-block max-w-[170px]" title="{{ $order->gateway_order_id }}">
                                        {{ $order->gateway_order_id }}
                                    </span>
                                </td>
                                <td class="py-3.5 px-4">
                                    <span class="font-bold text-darkgray">{{ $order->plan_name ?? (optional($order->subscriptionPlan)->name ?? ucfirst($order->plan)) }}</span>
                                    <span class="text-[10px] text-gray-400 block capitalize">{{ \App\Models\Plan::formatBillingCycle($order->billing_cycle, $order->duration_days) }}</span>
                                </td>
                                <td class="py-3.5 px-4 font-bold text-darkgray">
                                    ₹{{ number_format((float) $order->amount, 2) }}
                                </td>
                                <td class="py-3.5 px-4">
                                    <span class="text-xs text-gray-600">{{ $order->formatted_payment_method ?? ($order->payment_method ?? 'Paytm') }}</span>
                                    @if($order->bank_name)
                                        <span class="text-[10px] text-gray-400 block truncate max-w-[120px]" title="{{ $order->bank_name }}">{{ $order->bank_name }}</span>
                                    @endif
                                </td>
                                <td class="py-3.5 px-4">
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full border text-[11px] font-bold capitalize {{ $statusBadge }}">
                                        {{ $order->status }}
                                    </span>
                                </td>
                                <td class="py-3.5 px-4 text-gray-500 whitespace-nowrap">
                                    {{ optional($order->created_at)->format('d M, Y') }}
                                </td>
                                <td class="py-3.5 px-4 text-right">
                                    <button type="button"
                                            onclick="quickCheckStatus('{{ $order->gateway_order_id }}')"
                                            class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg bg-gray-100 hover:bg-maroon hover:text-white text-darkgray font-bold text-xs transition-colors">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                                        <span>Check</span>
                                    </button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

</div>
@endsection

@section('scripts')
<script>
    function copyToClipboard(text, btnElement) {
        if (!navigator.clipboard) {
            const el = document.createElement('textarea');
            el.value = text;
            document.body.appendChild(el);
            el.select();
            document.execCommand('copy');
            document.body.removeChild(el);
        } else {
            navigator.clipboard.writeText(text);
        }

        const originalHtml = btnElement.innerHTML;
        btnElement.innerHTML = '<span class="text-emerald-600 font-bold text-[11px]">Copied!</span>';
        setTimeout(() => {
            btnElement.innerHTML = originalHtml;
        }, 1800);
    }

    function quickCheckStatus(orderId) {
        const input = document.getElementById('orderIdInput');
        if (input) {
            input.value = orderId;
            const form = document.getElementById('statusSearchForm');
            const submitBtn = document.getElementById('submitCheckBtn');
            const spinner = document.getElementById('btnSpinner');
            const icon = document.getElementById('btnIcon');

            if (spinner && icon) {
                spinner.classList.remove('hidden');
                icon.classList.add('hidden');
            }
            if (submitBtn) {
                submitBtn.disabled = true;
            }
            form.submit();
        }
    }

    document.getElementById('statusSearchForm')?.addEventListener('submit', function() {
        const spinner = document.getElementById('btnSpinner');
        const icon = document.getElementById('btnIcon');
        const btn = document.getElementById('submitCheckBtn');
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

