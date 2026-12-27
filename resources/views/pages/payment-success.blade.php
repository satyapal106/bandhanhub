@extends(auth()->check() ? 'layouts.dashboard' : 'layouts.app')

@section('title', 'Subscription Activated - BandhanHub')
@section('meta_description', 'Your BandhanHub premium membership is now active. Start connecting with verified matches.')
@section('meta_keywords', 'BandhanHub payment success, premium membership active')
@section('robots', 'noindex, nofollow')
@section('page-title', 'Subscription Activated')
@section('page-subtitle', 'Welcome to Premium Membership')

@section('content')
<section class="relative {{ auth()->check() ? 'p-2 sm:p-6' : 'bg-gradient-to-b from-[#FFFDF9] via-[#FFF9F2] to-[#FFF5EC] pt-28 pb-20 min-h-screen' }} flex items-center justify-center">
    
    <div class="max-w-xl mx-auto px-4 w-full relative z-10">
        
        <div class="bg-white rounded-3xl p-8 sm:p-10 border border-[#F2E2CF] shadow-2xl text-center relative overflow-hidden">
            <div class="absolute top-0 left-0 right-0 h-2 bg-gradient-to-r from-emerald-400 via-emerald-500 to-teal-500"></div>

            {{-- Animated Success Checkmark Badge --}}
            <div class="w-20 h-20 bg-emerald-100 text-emerald-600 rounded-full flex items-center justify-center mx-auto mb-6 shadow-inner border border-emerald-200">
                <svg class="w-10 h-10 stroke-current fill-none stroke-[2.5]" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                </svg>
            </div>

            <span class="inline-block bg-emerald-50 text-emerald-700 font-bold text-xs px-3.5 py-1 rounded-full uppercase tracking-wider border border-emerald-200 mb-3">
                Payment Successful 🎉
            </span>

            <h1 class="font-serif text-3xl font-bold text-gray-900 mb-2">
                Thank You for Subscribing!
            </h1>

            <p class="text-gray-600 text-sm leading-relaxed mb-6">
                Your payment was received and verified successfully. Your <span class="font-bold text-gray-900">{{ $subscription->plan_name ?? 'Premium' }}</span> membership is now active!
            </p>

            @if(session('success'))
            <div class="bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs sm:text-sm rounded-xl p-3.5 mb-6 text-center font-medium">
                {{ session('success') }}
            </div>
            @endif

            {{-- Transaction Details Box --}}
            <div class="bg-[#FFFDF9] border border-[#F2E2CF] rounded-2xl p-5 mb-8 text-left text-xs space-y-2.5">
                <div class="flex justify-between border-b border-gray-100 pb-2">
                    <span class="text-gray-500">Plan Subscribed:</span>
                    <span class="font-bold text-gray-900">{{ $subscription->plan_name ?? 'Gold Plan' }}</span>
                </div>
                <div class="flex justify-between border-b border-gray-100 pb-2">
                    <span class="text-gray-500">Billing Cycle:</span>
                    <span class="font-bold text-gray-900 uppercase">{{ \App\Models\Plan::formatBillingCycle($subscription->billing_cycle ?? 'yearly', $subscription->duration_days ?? null) }}</span>
                </div>
                <div class="flex justify-between border-b border-gray-100 pb-2">
                    <span class="text-gray-500">Amount Paid:</span>
                    <span class="font-bold text-[#6B0518] text-sm">₹{{ number_format($subscription->amount ?? 0, 2) }}</span>
                </div>
                <div class="flex justify-between border-b border-gray-100 pb-2">
                    <span class="text-gray-500">Payment Method:</span>
                    <div class="text-right">
                        <span class="inline-flex items-center gap-1 font-bold text-gray-900 bg-gray-50 border border-gray-200 px-2.5 py-0.5 rounded-md text-[11px]">
                            @if(str_contains(strtoupper($subscription->payment_method ?? ''), 'UPI'))
                                <span class="text-emerald-700">📱 UPI</span>
                            @elseif(str_contains(strtoupper($subscription->payment_method ?? ''), 'CREDIT CARD') || str_contains(strtoupper($subscription->payment_method ?? ''), 'CC'))
                                <span class="text-blue-700">💳 Credit Card</span>
                            @elseif(str_contains(strtoupper($subscription->payment_method ?? ''), 'DEBIT CARD') || str_contains(strtoupper($subscription->payment_method ?? ''), 'DC'))
                                <span class="text-indigo-700">💳 Debit Card</span>
                            @elseif(str_contains(strtoupper($subscription->payment_method ?? ''), 'NET BANKING') || str_contains(strtoupper($subscription->payment_method ?? ''), 'NB'))
                                <span class="text-purple-700">🏦 Net Banking</span>
                            @elseif(str_contains(strtoupper($subscription->payment_method ?? ''), 'WALLET') || str_contains(strtoupper($subscription->payment_method ?? ''), 'PPI'))
                                <span class="text-cyan-700">👛 Paytm Wallet</span>
                            @else
                                <span>{{ $subscription->formatted_payment_method }}</span>
                            @endif
                        </span>
                        @if(!empty($subscription->bank_name))
                            <span class="block text-[10px] text-gray-500 mt-0.5 font-medium">{{ $subscription->bank_name }}</span>
                        @endif
                    </div>
                </div>
                @if(!empty($subscription->bank_txn_id))
                <div class="flex justify-between border-b border-gray-100 pb-2">
                    <span class="text-gray-500">Bank Ref / Txn ID:</span>
                    <span class="font-mono text-gray-700">{{ $subscription->bank_txn_id }}</span>
                </div>
                @endif
                @if(!empty($subscription->gateway_order_id) || request('order_id'))
                <div class="flex justify-between border-b border-gray-100 pb-2">
                    <span class="text-gray-500">Order ID:</span>
                    <span class="font-mono text-gray-700">{{ $subscription->gateway_order_id ?? request('order_id') }}</span>
                </div>
                @endif
                @if(!empty($subscription->gateway_payment_id))
                <div class="flex justify-between border-b border-gray-100 pb-2">
                    <span class="text-gray-500">Transaction ID:</span>
                    <span class="font-mono text-gray-700">{{ $subscription->gateway_payment_id }}</span>
                </div>
                @endif
                <div class="flex justify-between">
                    <span class="text-gray-500">Valid Until:</span>
                    <span class="font-bold text-gray-900">{{ optional($subscription->expires_at)->format('d M, Y') ?? now()->addMonth()->format('d M, Y') }}</span>
                </div>
            </div>

            {{-- Action Buttons --}}
            <div class="flex flex-col sm:flex-row gap-3">
                <a href="{{ auth()->check() ? route('subscription.index') : route('home') }}" class="flex-1 bg-gradient-to-r from-[#6B0518] to-[#8C001C] hover:from-[#8C001C] hover:to-[#A80727] text-white font-bold text-sm py-3.5 px-6 rounded-xl shadow-md transition-all text-center">
                    {{ auth()->check() ? 'Back to Subscription' : 'Explore Profiles' }}
                </a>
                <a href="{{ auth()->check() ? route('dashboard') : route('membership') }}" class="bg-white hover:bg-gray-50 text-gray-700 border border-gray-300 font-bold text-sm py-3.5 px-6 rounded-xl transition-all text-center">
                    {{ auth()->check() ? 'Dashboard Overview' : 'View Membership' }}
                </a>
            </div>

        </div>

    </div>
</section>
@endsection
