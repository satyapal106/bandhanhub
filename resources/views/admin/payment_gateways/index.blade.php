@extends('layouts.admin')

@section('title', 'Payment Gateway Manager')
@section('page-title', 'Payment Gateways')

@section('styles')
<style>
    /* Pulse glow keyframes */
    @keyframes glow-pulse {
        0%, 100% { box-shadow: 0 0 0 0 rgba(16, 185, 129, 0.4); }
        50% { box-shadow: 0 0 0 8px rgba(16, 185, 129, 0); }
    }
    .animate-glow {
        animation: glow-pulse 2s infinite;
    }
    /* Toggle Switch styles */
    .switch-track {
        transition: background-color 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    }
    .switch-thumb {
        transition: transform 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    }
</style>
@endsection

@section('content')
<div class="space-y-7 pb-12">

    {{-- ───────────────────────────────────────────────────────────────────────── --}}
    {{-- TOP BAR: Title & Quick Actions --}}
    {{-- ───────────────────────────────────────────────────────────────────────── --}}
    <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
        <div>
            <div class="flex items-center gap-2.5">
                <h1 class="text-2xl font-bold text-gray-900 tracking-tight">Payment Gateways & Orchestrator</h1>
                <span class="inline-flex items-center gap-1.5 px-3 py-0.5 rounded-full text-xs font-bold uppercase tracking-wider {{ $activeGateway === 'razorpay' ? 'bg-[#0C2340] text-white' : 'bg-[#002E6E] text-white' }} shadow-2xs">
                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-400 animate-pulse"></span>
                    <span>LIVE: {{ strtoupper($activeGateway) }}</span>
                </span>
            </div>
            <p class="text-xs sm:text-sm text-gray-500 mt-1">
                Configure, monitor, and toggle which payment gateway powers subscriber checkouts in real-time.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2.5">
            <a href="{{ route('admin.subscriptions.status') }}" 
               class="px-4 py-2 bg-white hover:bg-gray-50 text-gray-700 text-xs font-semibold rounded-xl border border-gray-200 transition shadow-2xs flex items-center gap-1.5">
                <svg class="w-4 h-4 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                <span>Check Order Status</span>
            </a>
            <a href="{{ route('subscription.checkout', ['plan' => 'gold']) }}" target="_blank" 
               class="px-4 py-2 bg-maroon hover:bg-gold text-white text-xs font-bold rounded-xl transition shadow-sm flex items-center gap-1.5 cursor-pointer">
                <span>Preview Checkout Page</span>
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
            </a>
        </div>
    </div>

    {{-- ───────────────────────────────────────────────────────────────────────── --}}
    {{-- STATS KPI CARDS --}}
    {{-- ───────────────────────────────────────────────────────────────────────── --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 sm:gap-5">
        
        {{-- Active Gateway Status Card --}}
        <div class="bg-white rounded-2xl border-2 {{ $activeGateway === 'razorpay' ? 'border-[#0C2340]' : 'border-[#002E6E]' }} p-5 shadow-xs relative overflow-hidden">
            <div class="flex items-start justify-between">
                <div>
                    <span class="text-[11px] font-bold text-gray-400 uppercase tracking-wider block">Serving Customer Checkout</span>
                    <h3 class="text-xl sm:text-2xl font-extrabold text-gray-900 mt-1 flex items-center gap-2">
                        {{ $activeGateway === 'razorpay' ? 'Razorpay' : 'Paytm' }}
                        <span class="w-2.5 h-2.5 rounded-full bg-emerald-500 animate-pulse"></span>
                    </h3>
                    <span class="text-xs font-semibold text-emerald-700 bg-emerald-50 px-2 py-0.5 rounded-full mt-1.5 inline-block border border-emerald-200">
                        100% of checkouts routed here
                    </span>
                </div>
                <div class="w-11 h-11 rounded-xl {{ $activeGateway === 'razorpay' ? 'bg-[#0C2340] text-white' : 'bg-[#002E6E] text-white' }} flex items-center justify-center font-black text-xs shadow-2xs">
                    {{ $activeGateway === 'razorpay' ? 'RZP' : 'PAY' }}
                </div>
            </div>
        </div>

        {{-- Razorpay Performance --}}
        <div class="bg-white rounded-2xl border border-gray-200 p-5 shadow-xs">
            <div class="flex items-start justify-between">
                <div>
                    <span class="text-[11px] font-bold text-gray-400 uppercase tracking-wider block">Razorpay Volume</span>
                    <h3 class="text-xl sm:text-2xl font-extrabold text-gray-900 mt-1">₹{{ number_format($stats['razorpay_revenue']) }}</h3>
                    <div class="flex items-center gap-1.5 mt-1.5">
                        <span class="text-[11px] font-bold px-2 py-0.5 rounded-full {{ $activeGateway === 'razorpay' ? 'bg-emerald-100 text-emerald-800' : 'bg-gray-100 text-gray-600' }}">
                            {{ $activeGateway === 'razorpay' ? 'ACTIVE' : 'INACTIVE' }}
                        </span>
                        <span class="text-xs text-gray-500">{{ $stats['razorpay_count'] }} orders</span>
                    </div>
                </div>
                <div class="w-11 h-11 rounded-xl bg-gray-50 border border-gray-200 text-gray-700 flex items-center justify-center font-black text-xs">
                    RZP
                </div>
            </div>
        </div>

        {{-- Paytm Performance --}}
        <div class="bg-white rounded-2xl border border-gray-200 p-5 shadow-xs">
            <div class="flex items-start justify-between">
                <div>
                    <span class="text-[11px] font-bold text-gray-400 uppercase tracking-wider block">Paytm Volume</span>
                    <h3 class="text-xl sm:text-2xl font-extrabold text-gray-900 mt-1">₹{{ number_format($stats['paytm_revenue']) }}</h3>
                    <div class="flex items-center gap-1.5 mt-1.5">
                        <span class="text-[11px] font-bold px-2 py-0.5 rounded-full {{ $activeGateway === 'paytm' ? 'bg-blue-100 text-blue-800' : 'bg-gray-100 text-gray-600' }}">
                            {{ $activeGateway === 'paytm' ? 'ACTIVE' : 'INACTIVE' }}
                        </span>
                        <span class="text-xs text-gray-500">{{ $stats['paytm_count'] }} orders</span>
                    </div>
                </div>
                <div class="w-11 h-11 rounded-xl bg-white border border-[#DCE8F8] text-[#002E6E] flex items-center justify-center font-black text-[11px]">
                    Paytm
                </div>
            </div>
        </div>

        {{-- Total Revenue Across Gateways --}}
        <div class="bg-white rounded-2xl border border-gray-200 p-5 shadow-xs">
            <div class="flex items-start justify-between">
                <div>
                    <span class="text-[11px] font-bold text-gray-400 uppercase tracking-wider block">Total Platform Revenue</span>
                    <h3 class="text-xl sm:text-2xl font-extrabold text-gray-900 mt-1">₹{{ number_format($stats['total_revenue']) }}</h3>
                    <span class="text-xs text-emerald-600 font-semibold mt-1.5 block">
                        {{ number_format($stats['total_paid']) }} paid subscriptions
                    </span>
                </div>
                <div class="w-11 h-11 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                </div>
            </div>
        </div>

    </div>

    {{-- ───────────────────────────────────────────────────────────────────────── --}}
    {{-- MASTER SWITCHER: Two Prominent Gateway Cards --}}
    {{-- ───────────────────────────────────────────────────────────────────────── --}}
    <div>
        <div class="flex items-center justify-between mb-4">
            <div>
                <h2 class="text-lg font-bold text-gray-900">Payment Gateway Orchestration</h2>
                <p class="text-xs text-gray-500">Toggle a gateway to immediately make it the single active checkout method.</p>
            </div>
            <span class="text-xs text-amber-700 bg-amber-50 border border-amber-200 px-3 py-1 rounded-full font-semibold hidden sm:inline-flex items-center gap-1.5">
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                <span>Only 1 Gateway can be Active at a time</span>
            </span>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">

            {{-- ═════════════════════════════════════════════════════════════════ --}}
            {{-- 1. RAZORPAY GATEWAY CARD --}}
            {{-- ═════════════════════════════════════════════════════════════════ --}}
            <div class="bg-white rounded-3xl border-2 transition-all duration-300 overflow-hidden flex flex-col justify-between shadow-xs {{ $activeGateway === 'razorpay' ? 'border-[#0C2340] ring-4 ring-[#0C2340]/10' : 'border-gray-200 hover:border-gray-300' }}" id="card-razorpay">
                
                {{-- Card Header Banner --}}
                <div class="p-6 sm:p-7">
                    
                    {{-- Top Status Pill + Brand --}}
                    <div class="flex items-start justify-between gap-4 mb-5">
                        <div class="flex items-center gap-3.5">
                            {{-- Brand Badge --}}
                            <div class="w-14 h-14 rounded-2xl bg-[#0C2340] text-white flex items-center justify-center flex-shrink-0 shadow-md">
                                <span class="font-black text-base tracking-tight">RZP</span>
                            </div>
                            <div>
                                <div class="flex items-center gap-2 flex-wrap">
                                    <h3 class="text-xl font-bold text-gray-900 leading-tight">Razorpay</h3>
                                    <span class="bg-[#0C2340] text-white text-[10px] font-extrabold px-2 py-0.5 rounded-full shadow-2xs">Recommended</span>
                                    @if(($paymentSettings['razorpay_mode'] ?? 'test') === 'live')
                                        <span class="bg-emerald-100 text-emerald-800 text-[10px] font-bold px-2 py-0.5 rounded-full">LIVE</span>
                                    @else
                                        <span class="bg-amber-100 text-amber-800 text-[10px] font-bold px-2 py-0.5 rounded-full">SANDBOX</span>
                                    @endif
                                </div>
                                <span class="text-xs text-gray-500 mt-0.5 block">Official Cards, UPI (GPay/PhonePe), NetBanking & Wallets</span>
                            </div>
                        </div>

                        {{-- Active Status Indicator Badge --}}
                        <div class="flex flex-col items-end flex-shrink-0">
                            @if($activeGateway === 'razorpay')
                                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-extrabold bg-emerald-500 text-white shadow-sm">
                                    <span class="w-2 h-2 rounded-full bg-white animate-pulse"></span>
                                    <span>ACTIVE</span>
                                </span>
                                <span class="text-[10px] text-emerald-600 font-semibold mt-1">Live on checkout</span>
                            @else
                                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-gray-100 text-gray-600 border border-gray-200">
                                    <span class="w-1.5 h-1.5 rounded-full bg-gray-400"></span>
                                    <span>INACTIVE</span>
                                </span>
                                <span class="text-[10px] text-gray-400 mt-1">Hidden from users</span>
                            @endif
                        </div>
                    </div>

                    {{-- Technical Specifications Grid --}}
                    <div class="bg-gray-50 rounded-2xl p-4 grid grid-cols-2 gap-3 text-xs border border-gray-100 mb-5">
                        <div>
                            <span class="text-gray-400 text-[11px] block font-medium">API Key Status</span>
                            @if($isRazorpayConfigured)
                                <span class="font-bold text-emerald-700 flex items-center gap-1 mt-0.5">
                                    <svg class="w-3.5 h-3.5 text-emerald-600" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/></svg>
                                    Configured & Ready
                                </span>
                            @else
                                <span class="font-bold text-amber-700 flex items-center gap-1 mt-0.5">
                                    ⚠️ Missing Credentials
                                </span>
                            @endif
                        </div>
                        <div>
                            <span class="text-gray-400 text-[11px] block font-medium">SSL / Encryption</span>
                            <span class="font-bold text-gray-800 flex items-center gap-1 mt-0.5">
                                <svg class="w-3.5 h-3.5 text-emerald-600" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M5 9V7a5 5 0 0110 0v2a2 2 0 012 2v5a2 2 0 01-2 2H5a2 2 0 01-2-2v-5a2 2 0 012-2zm8-2v2H7V7a3 3 0 016 0z" clip-rule="evenodd"/></svg>
                                TLS 1.3 Verified
                            </span>
                        </div>
                        <div>
                            <span class="text-gray-400 text-[11px] block font-medium">Checkout Experience</span>
                            <span class="font-bold text-gray-800 mt-0.5 block">Modal Popup / Embed</span>
                        </div>
                        <div>
                            <span class="text-gray-400 text-[11px] block font-medium">Settlement Cycle</span>
                            <span class="font-bold text-gray-800 mt-0.5 block">T+2 Standard Days</span>
                        </div>
                    </div>

                    {{-- Payment Methods Accepted --}}
                    <div>
                        <span class="text-[11px] font-bold text-gray-400 uppercase tracking-wider block mb-2">Supported Payment Instruments:</span>
                        <div class="flex flex-wrap gap-1.5 text-[11px]">
                            <span class="bg-[#F4F7FB] text-[#0C2340] border border-[#D0DFEE] px-2.5 py-1 rounded-lg font-semibold flex items-center gap-1">
                                <span>📱 UPI (GPay, PhonePe)</span>
                            </span>
                            <span class="bg-[#F4F7FB] text-[#0C2340] border border-[#D0DFEE] px-2.5 py-1 rounded-lg font-semibold flex items-center gap-1">
                                <span>💳 Visa / Mastercard / RuPay</span>
                            </span>
                            <span class="bg-[#F4F7FB] text-[#0C2340] border border-[#D0DFEE] px-2.5 py-1 rounded-lg font-semibold flex items-center gap-1">
                                <span>🏦 50+ NetBanking</span>
                            </span>
                            <span class="bg-[#F4F7FB] text-[#0C2340] border border-[#D0DFEE] px-2.5 py-1 rounded-lg font-semibold flex items-center gap-1">
                                <span>🪙 Wallets & PayLater</span>
                            </span>
                        </div>
                    </div>

                </div>

                {{-- Action Footer --}}
                <div class="p-6 bg-gray-50/80 border-t border-gray-100 flex flex-col sm:flex-row items-center justify-between gap-3">
                    
                    {{-- Ping Test Button --}}
                    <button type="button" onclick="testGatewayApi('razorpay')" id="btn-test-razorpay"
                            class="w-full sm:w-auto px-4 py-2.5 bg-white hover:bg-gray-100 text-gray-700 text-xs font-bold rounded-xl border border-gray-300 transition shadow-2xs flex items-center justify-center gap-1.5 cursor-pointer">
                        <svg class="w-3.5 h-3.5 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
                        <span>Test API Ping</span>
                    </button>

                    {{-- Main Toggle Switch / Activation Button --}}
                    @if($activeGateway === 'razorpay')
                        <div class="w-full sm:w-auto px-5 py-2.5 bg-emerald-500 text-white text-xs sm:text-sm font-extrabold rounded-xl shadow-xs flex items-center justify-center gap-2 cursor-default">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7"/></svg>
                            <span>Active Gateway</span>
                        </div>
                    @else
                        <button type="button" onclick="activateGateway('razorpay')"
                                class="w-full sm:w-auto px-6 py-2.5 bg-[#0C2340] hover:bg-[#1a385f] text-white text-xs sm:text-sm font-extrabold rounded-xl shadow-md transition flex items-center justify-center gap-2 cursor-pointer transform hover:-translate-y-0.5">
                            <svg class="w-4 h-4 text-amber-300" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M11.3 1.046A1 1 0 0112 2v5h4a1 1 0 01.82 1.573l-7 10A1 1 0 018 18v-5H4a1 1 0 01-.82-1.573l7-10a1 1 0 011.12-.38z" clip-rule="evenodd"/></svg>
                            <span>⚡ Activate Razorpay (Hide Paytm)</span>
                        </button>
                    @endif

                </div>

            </div>

            {{-- ═════════════════════════════════════════════════════════════════ --}}
            {{-- 2. PAYTM GATEWAY CARD --}}
            {{-- ═════════════════════════════════════════════════════════════════ --}}
            <div class="bg-white rounded-3xl border-2 transition-all duration-300 overflow-hidden flex flex-col justify-between shadow-xs {{ $activeGateway === 'paytm' ? 'border-[#002E6E] ring-4 ring-[#002E6E]/10' : 'border-gray-200 hover:border-gray-300' }}" id="card-paytm">
                
                {{-- Card Header Banner --}}
                <div class="p-6 sm:p-7">
                    
                    {{-- Top Status Pill + Brand --}}
                    <div class="flex items-start justify-between gap-4 mb-5">
                        <div class="flex items-center gap-3.5">
                            {{-- Brand Badge --}}
                            <div class="w-14 h-14 rounded-2xl bg-white border border-[#DCE8F8] flex items-center justify-center flex-shrink-0 shadow-md">
                                <span class="text-[#002E6E] font-black text-sm tracking-tighter">Pay</span><span class="text-[#00BAF2] font-black text-sm tracking-tighter">tm</span>
                            </div>
                            <div>
                                <div class="flex items-center gap-2 flex-wrap">
                                    <h3 class="text-xl font-bold text-gray-900 leading-tight">Paytm Gateway</h3>
                                    <span class="bg-[#002E6E] text-white text-[10px] font-extrabold px-2 py-0.5 rounded-full shadow-2xs">Alternative</span>
                                    <span class="bg-blue-100 text-blue-800 text-[10px] font-bold px-2 py-0.5 rounded-full uppercase">{{ $paymentSettings['paytm_environment'] ?? 'staging' }}</span>
                                </div>
                                <span class="text-xs text-gray-500 mt-0.5 block">Paytm Wallet, Dynamic UPI QR, NetBanking & Cards</span>
                            </div>
                        </div>

                        {{-- Active Status Indicator Badge --}}
                        <div class="flex flex-col items-end flex-shrink-0">
                            @if($activeGateway === 'paytm')
                                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-extrabold bg-[#002E6E] text-white shadow-sm">
                                    <span class="w-2 h-2 rounded-full bg-cyan-400 animate-pulse"></span>
                                    <span>ACTIVE</span>
                                </span>
                                <span class="text-[10px] text-blue-700 font-semibold mt-1">Live on checkout</span>
                            @else
                                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-gray-100 text-gray-600 border border-gray-200">
                                    <span class="w-1.5 h-1.5 rounded-full bg-gray-400"></span>
                                    <span>INACTIVE</span>
                                </span>
                                <span class="text-[10px] text-gray-400 mt-1">Hidden from users</span>
                            @endif
                        </div>
                    </div>

                    {{-- Technical Specifications Grid --}}
                    <div class="bg-gray-50 rounded-2xl p-4 grid grid-cols-2 gap-3 text-xs border border-gray-100 mb-5">
                        <div>
                            <span class="text-gray-400 text-[11px] block font-medium">Merchant ID (MID)</span>
                            @if($isPaytmConfigured)
                                <span class="font-bold text-emerald-700 flex items-center gap-1 mt-0.5">
                                    <svg class="w-3.5 h-3.5 text-emerald-600" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/></svg>
                                    Configured & Ready
                                </span>
                            @else
                                <span class="font-bold text-amber-700 flex items-center gap-1 mt-0.5">
                                    ⚠️ Missing MID / Key
                                </span>
                            @endif
                        </div>
                        <div>
                            <span class="text-gray-400 text-[11px] block font-medium">Checkout Flow</span>
                            <span class="font-bold text-gray-800 flex items-center gap-1 mt-0.5">
                                <svg class="w-3.5 h-3.5 text-emerald-600" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M5 9V7a5 5 0 0110 0v2a2 2 0 012 2v5a2 2 0 01-2 2H5a2 2 0 01-2-2v-5a2 2 0 012-2zm8-2v2H7V7a3 3 0 016 0z" clip-rule="evenodd"/></svg>
                                Paytm S2S / Hosted
                            </span>
                        </div>
                        <div>
                            <span class="text-gray-400 text-[11px] block font-medium">Website Tag</span>
                            <span class="font-bold text-gray-800 mt-0.5 block font-mono">{{ $paymentSettings['paytm_website'] ?? 'WEBSTAGING' }}</span>
                        </div>
                        <div>
                            <span class="text-gray-400 text-[11px] block font-medium">Settlement Cycle</span>
                            <span class="font-bold text-gray-800 mt-0.5 block">T+1 Business Day</span>
                        </div>
                    </div>

                    {{-- Payment Methods Accepted --}}
                    <div>
                        <span class="text-[11px] font-bold text-gray-400 uppercase tracking-wider block mb-2">Supported Payment Instruments:</span>
                        <div class="flex flex-wrap gap-1.5 text-[11px]">
                            <span class="bg-[#F5F9FF] text-[#002E6E] border border-[#D2E2F8] px-2.5 py-1 rounded-lg font-semibold flex items-center gap-1">
                                <span>👛 Paytm Wallet</span>
                            </span>
                            <span class="bg-[#F5F9FF] text-[#002E6E] border border-[#D2E2F8] px-2.5 py-1 rounded-lg font-semibold flex items-center gap-1">
                                <span>📱 Dynamic UPI QR</span>
                            </span>
                            <span class="bg-[#F5F9FF] text-[#002E6E] border border-[#D2E2F8] px-2.5 py-1 rounded-lg font-semibold flex items-center gap-1">
                                <span>🏦 Direct NetBanking</span>
                            </span>
                            <span class="bg-[#F5F9FF] text-[#002E6E] border border-[#D2E2F8] px-2.5 py-1 rounded-lg font-semibold flex items-center gap-1">
                                <span>💳 All Debit & Credit Cards</span>
                            </span>
                        </div>
                    </div>

                </div>

                {{-- Action Footer --}}
                <div class="p-6 bg-gray-50/80 border-t border-gray-100 flex flex-col sm:flex-row items-center justify-between gap-3">
                    
                    {{-- Ping Test Button --}}
                    <button type="button" onclick="testGatewayApi('paytm')" id="btn-test-paytm"
                            class="w-full sm:w-auto px-4 py-2.5 bg-white hover:bg-gray-100 text-gray-700 text-xs font-bold rounded-xl border border-gray-300 transition shadow-2xs flex items-center justify-center gap-1.5 cursor-pointer">
                        <svg class="w-3.5 h-3.5 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
                        <span>Verify MID & Key</span>
                    </button>

                    {{-- Main Toggle Switch / Activation Button --}}
                    @if($activeGateway === 'paytm')
                        <div class="w-full sm:w-auto px-5 py-2.5 bg-[#002E6E] text-white text-xs sm:text-sm font-extrabold rounded-xl shadow-xs flex items-center justify-center gap-2 cursor-default">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7"/></svg>
                            <span>Active Gateway</span>
                        </div>
                    @else
                        <button type="button" onclick="activateGateway('paytm')"
                                class="w-full sm:w-auto px-6 py-2.5 bg-[#002E6E] hover:bg-[#00204d] text-white text-xs sm:text-sm font-extrabold rounded-xl shadow-md transition flex items-center justify-center gap-2 cursor-pointer transform hover:-translate-y-0.5">
                            <svg class="w-4 h-4 text-cyan-300" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M11.3 1.046A1 1 0 0112 2v5h4a1 1 0 01.82 1.573l-7 10A1 1 0 018 18v-5H4a1 1 0 01-.82-1.573l7-10a1 1 0 011.12-.38z" clip-rule="evenodd"/></svg>
                            <span>⚡ Activate Paytm (Hide Razorpay)</span>
                        </button>
                    @endif

                </div>

            </div>

        </div>
    </div>

    {{-- ───────────────────────────────────────────────────────────────────────── --}}
    {{-- LIVE CHECKOUT SIMULATOR & AUDIT PREVIEW --}}
    {{-- ───────────────────────────────────────────────────────────────────────── --}}
    <div class="bg-white rounded-3xl border border-gray-200 p-6 sm:p-7 shadow-xs">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-5 border-b border-gray-100">
            <div>
                <h3 class="text-base font-bold text-gray-900 flex items-center gap-2">
                    <span class="w-2.5 h-2.5 rounded-full bg-emerald-500 animate-pulse"></span>
                    <span>Live Customer Experience Simulator</span>
                </h3>
                <p class="text-xs text-gray-500 mt-0.5">This represents the exact checkout modal displayed to subscribers at <code class="bg-gray-100 px-1.5 py-0.5 rounded text-gray-700">/subscription/checkout</code></p>
            </div>
            <div class="flex items-center gap-2">
                <span class="text-xs text-gray-500 font-medium">Currently Routed:</span>
                <span class="text-xs font-bold px-3 py-1 rounded-full uppercase {{ $activeGateway === 'razorpay' ? 'bg-[#0C2340] text-white' : 'bg-[#002E6E] text-white' }}">
                    {{ strtoupper($activeGateway) }}
                </span>
            </div>
        </div>

        <div class="mt-6 max-w-xl mx-auto">
            <div class="bg-[#FFFDF9] border border-[#F0E6D8] rounded-2xl p-5 sm:p-6 shadow-sm">
                
                {{-- Mock Order Summary Header --}}
                <div class="flex items-center justify-between pb-3 border-b border-[#F0E6D8]">
                    <div>
                        <span class="text-xs font-serif font-bold text-gray-900">Gold Membership Upgrade</span>
                        <span class="text-[11px] text-gray-500 block">30 Days • Unlimited Connections</span>
                    </div>
                    <span class="text-lg font-serif font-extrabold text-[#801B2B]">₹1,499.00</span>
                </div>

                {{-- Simulated Active Payment Gateway Card --}}
                <div class="mt-4">
                    <span class="text-[10px] font-bold text-gray-400 uppercase tracking-wider block mb-2">Presented Payment Option:</span>

                    @if($activeGateway === 'razorpay')
                        <div class="border-2 rounded-xl p-3.5 flex items-center justify-between shadow-2xs border-[#0C2340] bg-[#F4F7FB]">
                            <div class="flex items-center gap-3">
                                <div class="w-10 h-8 px-1 rounded-lg bg-[#0C2340] flex items-center justify-center flex-shrink-0 shadow-2xs">
                                    <span class="text-white font-black text-[11px] tracking-tight">RZP</span>
                                </div>
                                <div>
                                    <div class="flex items-center gap-1.5 flex-wrap">
                                        <span class="font-bold text-gray-900 text-xs sm:text-[13px]">Razorpay Secure Checkout</span>
                                        <span class="bg-[#0C2340] text-white text-[9px] font-bold px-1.5 py-0.5 rounded-full">Active</span>
                                    </div>
                                    <span class="text-[10px] text-gray-500 block">UPI (GPay, PhonePe, Paytm), Cards & NetBanking</span>
                                </div>
                            </div>
                            <span class="text-[11px] font-bold text-emerald-700 bg-emerald-50 border border-emerald-200 px-2.5 py-0.5 rounded-full flex items-center gap-1 shadow-2xs flex-shrink-0">
                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span>
                                100% Secure
                            </span>
                        </div>
                    @else
                        <div class="border-2 rounded-xl p-3.5 flex items-center justify-between shadow-2xs border-[#002E6E] bg-[#F5F9FF]">
                            <div class="flex items-center gap-3">
                                <div class="w-10 h-8 px-1 rounded-lg bg-white border border-[#DCE8F8] flex items-center justify-center flex-shrink-0 shadow-2xs">
                                    <span class="text-[#002E6E] font-black text-xs tracking-tighter">Pay</span><span class="text-[#00BAF2] font-black text-xs tracking-tighter">tm</span>
                                </div>
                                <div>
                                    <div class="flex items-center gap-1.5 flex-wrap">
                                        <span class="font-bold text-gray-900 text-xs sm:text-[13px]">Paytm Payment Gateway</span>
                                        <span class="bg-[#002E6E] text-white text-[9px] font-bold px-1.5 py-0.5 rounded-full">Active</span>
                                    </div>
                                    <span class="text-[10px] text-gray-500 block">Paytm Wallet, UPI, QR Code & NetBanking</span>
                                </div>
                            </div>
                            <span class="text-[11px] font-bold text-blue-700 bg-blue-50 border border-blue-200 px-2.5 py-0.5 rounded-full flex items-center gap-1 shadow-2xs flex-shrink-0">
                                <span class="w-1.5 h-1.5 rounded-full bg-blue-500 animate-pulse"></span>
                                100% Secure
                            </span>
                        </div>
                    @endif

                    {{-- Simulated Pay Button --}}
                    <div class="mt-4">
                        <div class="w-full bg-gradient-to-r from-[#801B2B] via-[#6D1220] to-[#801B2B] text-white font-bold text-xs sm:text-sm py-3 px-4 rounded-xl shadow-md flex items-center justify-center gap-2 opacity-95">
                            <svg class="w-4 h-4 text-amber-300 fill-current" viewBox="0 0 24 24"><path d="M18 8h-1V6c0-2.76-2.24-5-5-5S7 3.24 7 6v2H6c-1.1 0-2 .9-2 2v10c0 1.1.9 2 2 2h12c1.1 0 2-.9 2-2V10c0-1.1-.9-2-2-2zm-6 9c-1.1 0-2-.9-2-2s.9-2 2-2 2 .9 2 2-.9 2-2 2zm3.1-9H8.9V6c0-1.71 1.39-3.1 3.1-3.1 1.71 0 3.1 1.39 3.1 3.1v2z"/></svg>
                            <span>Pay ₹1,499.00 via {{ $activeGateway === 'razorpay' ? 'Razorpay' : 'Paytm' }}</span>
                        </div>
                    </div>

                    <p class="text-[10px] text-gray-400 text-center mt-3">
                        ✓ Single-gateway isolation enforced: The inactive gateway is completely excluded from client HTML & JS.
                    </p>
                </div>

            </div>
        </div>
    </div>

    {{-- ───────────────────────────────────────────────────────────────────────── --}}
    {{-- CREDENTIALS & WEBHOOKS MANAGER (TABBED INTERFACE) --}}
    {{-- ───────────────────────────────────────────────────────────────────────── --}}
    <div class="bg-white rounded-3xl border border-gray-200 shadow-xs overflow-hidden" x-data="{ currentTab: 'razorpay' }">
        
        {{-- Header & Sub-Tabs --}}
        <div class="p-6 border-b border-gray-100 flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div>
                <h3 class="text-base font-bold text-gray-900 flex items-center gap-2">
                    <svg class="w-5 h-5 text-gray-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z"/></svg>
                    <span>API Credentials & Webhook Endpoints</span>
                </h3>
                <p class="text-xs text-gray-500 mt-0.5">Manage live/test keys and copy webhook URLs for payment status synchronisation.</p>
            </div>

            {{-- Tabs --}}
            <div class="flex items-center gap-1.5 bg-gray-100 p-1 rounded-xl">
                <button type="button" @click="currentTab = 'razorpay'" 
                        :class="currentTab === 'razorpay' ? 'bg-white text-gray-900 shadow-2xs font-bold' : 'text-gray-500 hover:text-gray-900 font-medium'"
                        class="px-3.5 py-1.5 text-xs rounded-lg transition flex items-center gap-1.5 cursor-pointer">
                    <span class="w-2 h-2 rounded-full bg-[#0C2340]"></span>
                    <span>Razorpay Keys</span>
                </button>
                <button type="button" @click="currentTab = 'paytm'" 
                        :class="currentTab === 'paytm' ? 'bg-white text-gray-900 shadow-2xs font-bold' : 'text-gray-500 hover:text-gray-900 font-medium'"
                        class="px-3.5 py-1.5 text-xs rounded-lg transition flex items-center gap-1.5 cursor-pointer">
                    <span class="w-2 h-2 rounded-full bg-[#002E6E]"></span>
                    <span>Paytm Keys</span>
                </button>
                <button type="button" @click="currentTab = 'webhooks'" 
                        :class="currentTab === 'webhooks' ? 'bg-white text-gray-900 shadow-2xs font-bold' : 'text-gray-500 hover:text-gray-900 font-medium'"
                        class="px-3.5 py-1.5 text-xs rounded-lg transition flex items-center gap-1.5 cursor-pointer">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.828 10.172a4 4 0 00-5.656 0l-4 4a4 4 0 105.656 5.656l1.102-1.101m-.758-4.899a4 4 0 005.656 0l4-4a4 4 0 00-5.656-5.656l-1.1 1.1"/></svg>
                    <span>Webhooks & URLs</span>
                </button>
            </div>
        </div>

        {{-- Form Body --}}
        <form action="{{ route('admin.payment-gateways.update') }}" method="POST">
            @csrf
            <input type="hidden" name="gateway_target" value="all">
            <input type="hidden" name="active_gateway" value="{{ $activeGateway }}">

            <div class="p-6 sm:p-7">
                
                {{-- ───────────────────────────────────────────────────────────── --}}
                {{-- TAB 1: RAZORPAY KEYS --}}
                {{-- ───────────────────────────────────────────────────────────── --}}
                <div x-show="currentTab === 'razorpay'" class="space-y-5">
                    <div class="bg-blue-50/50 border border-blue-100 rounded-2xl p-4 text-xs text-blue-900 flex items-start gap-2.5">
                        <span class="text-base">💡</span>
                        <div class="leading-relaxed">
                            Aapko Razorpay keys <strong>Razorpay Dashboard &gt; Settings &gt; API Keys</strong> mein milengi. 
                            Yahan save karne par credentials immediately apply ho jaate hain bina <code class="font-mono bg-blue-100 px-1 py-0.5 rounded">.env</code> edit kiye.
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-5" x-data="{ showSecret: false }">
                        <div>
                            <label class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-1.5">Razorpay Key ID</label>
                            <input type="text" name="razorpay_key" value="{{ $paymentSettings['razorpay_key'] ?? '' }}" placeholder="rzp_test_..."
                                   class="w-full bg-gray-50 border border-gray-300 rounded-xl px-4 py-2.5 text-xs font-mono text-gray-900 focus:bg-white focus:outline-none focus:border-maroon focus:ring-1 focus:ring-maroon">
                            <span class="text-[11px] text-gray-400 mt-1 block">Visible in client-side modal scripts</span>
                        </div>

                        <div>
                            <div class="flex justify-between items-center mb-1.5">
                                <label class="text-xs font-bold text-gray-700 uppercase tracking-wider">Razorpay Key Secret</label>
                                <button type="button" @click="showSecret = !showSecret" class="text-[11px] text-maroon hover:underline font-semibold cursor-pointer">
                                    <span x-text="showSecret ? 'Hide Secret' : 'Show Secret'">Show Secret</span>
                                </button>
                            </div>
                            <input :type="showSecret ? 'text' : 'password'" name="razorpay_secret" value="{{ $paymentSettings['razorpay_secret'] ?? '' }}" placeholder="••••••••••••••••"
                                   class="w-full bg-gray-50 border border-gray-300 rounded-xl px-4 py-2.5 text-xs font-mono text-gray-900 focus:bg-white focus:outline-none focus:border-maroon focus:ring-1 focus:ring-maroon">
                            <span class="text-[11px] text-gray-400 mt-1 block">Used server-side for HMAC SHA-256 signatures</span>
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-1.5">Razorpay Webhook Secret (Optional)</label>
                            <input type="text" name="razorpay_webhook_secret" value="{{ $paymentSettings['razorpay_webhook_secret'] ?? '' }}" placeholder="Optional webhook secret"
                                   class="w-full bg-gray-50 border border-gray-300 rounded-xl px-4 py-2.5 text-xs font-mono text-gray-900 focus:bg-white focus:outline-none focus:border-maroon focus:ring-1 focus:ring-maroon">
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-1.5">Environment Mode</label>
                            <select name="razorpay_mode" class="w-full bg-gray-50 border border-gray-300 rounded-xl px-4 py-2.5 text-xs font-semibold text-gray-900 focus:bg-white focus:outline-none focus:border-maroon">
                                <option value="test" {{ ($paymentSettings['razorpay_mode'] ?? 'test') === 'test' ? 'selected' : '' }}>Test / Sandbox Mode</option>
                                <option value="live" {{ ($paymentSettings['razorpay_mode'] ?? '') === 'live' ? 'selected' : '' }}>Live / Production Mode</option>
                            </select>
                        </div>
                    </div>
                </div>

                {{-- ───────────────────────────────────────────────────────────── --}}
                {{-- TAB 2: PAYTM KEYS --}}
                {{-- ───────────────────────────────────────────────────────────── --}}
                <div x-show="currentTab === 'paytm'" class="space-y-5" style="display: none;">
                    <div class="bg-blue-50/50 border border-blue-100 rounded-2xl p-4 text-xs text-blue-900 flex items-start gap-2.5">
                        <span class="text-base">💡</span>
                        <div class="leading-relaxed">
                            Paytm credentials aapko <strong>Paytm Merchant Dashboard &gt; API Keys</strong> mein milenge. 
                            Testing ke liye Environment ko <strong>Staging</strong> aur Website ko <strong>WEBSTAGING</strong> rakhein.
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-5" x-data="{ showPaytmKey: false }">
                        <div>
                            <label class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-1.5">Paytm Merchant ID (MID)</label>
                            <input type="text" name="paytm_mid" value="{{ $paymentSettings['paytm_mid'] ?? '' }}" placeholder="e.g. TestMe1234567890"
                                   class="w-full bg-gray-50 border border-gray-300 rounded-xl px-4 py-2.5 text-xs font-mono text-gray-900 focus:bg-white focus:outline-none focus:border-maroon focus:ring-1 focus:ring-maroon">
                        </div>

                        <div>
                            <div class="flex justify-between items-center mb-1.5">
                                <label class="text-xs font-bold text-gray-700 uppercase tracking-wider">Paytm Merchant Key</label>
                                <button type="button" @click="showPaytmKey = !showPaytmKey" class="text-[11px] text-maroon hover:underline font-semibold cursor-pointer">
                                    <span x-text="showPaytmKey ? 'Hide Key' : 'Show Key'">Show Key</span>
                                </button>
                            </div>
                            <input :type="showPaytmKey ? 'text' : 'password'" name="paytm_merchant_key" value="{{ $paymentSettings['paytm_merchant_key'] ?? '' }}" placeholder="••••••••••••••••"
                                   class="w-full bg-gray-50 border border-gray-300 rounded-xl px-4 py-2.5 text-xs font-mono text-gray-900 focus:bg-white focus:outline-none focus:border-maroon focus:ring-1 focus:ring-maroon">
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-1.5">Website Name</label>
                            <input type="text" name="paytm_website" value="{{ $paymentSettings['paytm_website'] ?? 'WEBSTAGING' }}" placeholder="WEBSTAGING"
                                   class="w-full bg-gray-50 border border-gray-300 rounded-xl px-4 py-2.5 text-xs font-mono text-gray-900 focus:bg-white focus:outline-none focus:border-maroon focus:ring-1 focus:ring-maroon">
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-1.5">Environment Mode</label>
                            <select name="paytm_environment" class="w-full bg-gray-50 border border-gray-300 rounded-xl px-4 py-2.5 text-xs font-semibold text-gray-900 focus:bg-white focus:outline-none focus:border-maroon">
                                <option value="staging" {{ ($paymentSettings['paytm_environment'] ?? 'staging') === 'staging' ? 'selected' : '' }}>Staging (Sandbox)</option>
                                <option value="production" {{ ($paymentSettings['paytm_environment'] ?? '') === 'production' ? 'selected' : '' }}>Production (Live)</option>
                            </select>
                        </div>
                    </div>
                </div>

                {{-- ───────────────────────────────────────────────────────────── --}}
                {{-- TAB 3: WEBHOOKS & ENDPOINTS --}}
                {{-- ───────────────────────────────────────────────────────────── --}}
                <div x-show="currentTab === 'webhooks'" class="space-y-5" style="display: none;">
                    <p class="text-xs text-gray-600">
                        Copy these exact Webhook &amp; Callback endpoints into your Merchant Dashboards so that offline transactions, UPI QR scans, and auto-renewals synchronize automatically.
                    </p>

                    <div class="space-y-4">
                        {{-- Razorpay Webhook --}}
                        <div class="bg-gray-50 border border-gray-200 rounded-2xl p-4">
                            <div class="flex items-center justify-between mb-1.5">
                                <span class="text-xs font-bold text-gray-800 flex items-center gap-1.5">
                                    <span class="w-2 h-2 rounded-full bg-[#0C2340]"></span>
                                    <span>Razorpay Webhook URL:</span>
                                </span>
                                <span class="text-[10px] text-gray-400 font-medium">Events: payment.captured, order.paid</span>
                            </div>
                            <div class="flex items-center gap-2">
                                <input type="text" readonly value="{{ url('/webhook/razorpay') }}" id="rzp-webhook-url"
                                       class="flex-1 bg-white border border-gray-300 rounded-xl px-3.5 py-2 text-xs font-mono text-gray-800 select-all">
                                <button type="button" onclick="copyToClipboard('rzp-webhook-url')"
                                        class="px-4 py-2 bg-gray-800 hover:bg-black text-white text-xs font-bold rounded-xl transition shadow-2xs cursor-pointer flex-shrink-0">
                                    Copy URL
                                </button>
                            </div>
                        </div>

                        {{-- Paytm Callback URL --}}
                        <div class="bg-gray-50 border border-gray-200 rounded-2xl p-4">
                            <div class="flex items-center justify-between mb-1.5">
                                <span class="text-xs font-bold text-gray-800 flex items-center gap-1.5">
                                    <span class="w-2 h-2 rounded-full bg-[#002E6E]"></span>
                                    <span>Paytm Callback &amp; Redirection URL:</span>
                                </span>
                                <span class="text-[10px] text-gray-400 font-medium">S2S Checksum Verified</span>
                            </div>
                            <div class="flex items-center gap-2">
                                <input type="text" readonly value="{{ url('/subscription/paytm/callback') }}" id="paytm-callback-url"
                                       class="flex-1 bg-white border border-gray-300 rounded-xl px-3.5 py-2 text-xs font-mono text-gray-800 select-all">
                                <button type="button" onclick="copyToClipboard('paytm-callback-url')"
                                        class="px-4 py-2 bg-gray-800 hover:bg-black text-white text-xs font-bold rounded-xl transition shadow-2xs cursor-pointer flex-shrink-0">
                                    Copy URL
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

            </div>

            {{-- Drawer Submit Footer --}}
            <div class="p-6 bg-gray-50 border-t border-gray-100 flex flex-col sm:flex-row items-center justify-between gap-4">
                <span class="text-xs text-gray-500">
                    Saved credentials take immediate effect and are stored securely with encryption.
                </span>
                <button type="submit" class="w-full sm:w-auto px-7 py-2.5 bg-maroon hover:bg-gold text-white text-xs sm:text-sm font-bold rounded-xl shadow-md transition cursor-pointer">
                    Save Gateway Credentials
                </button>
            </div>
        </form>

    </div>

    {{-- ───────────────────────────────────────────────────────────────────────── --}}
    {{-- RECENT SUBSCRIPTION TRANSACTIONS BREAKDOWN --}}
    {{-- ───────────────────────────────────────────────────────────────────────── --}}
    <div class="bg-white rounded-3xl border border-gray-200 p-6 sm:p-7 shadow-xs">
        <div class="flex items-center justify-between mb-4">
            <div>
                <h3 class="text-base font-bold text-gray-900">Recent Gateway Transactions</h3>
                <p class="text-xs text-gray-500">Audit trail of recent payments processed across both gateways</p>
            </div>
            <a href="{{ route('admin.subscriptions.logs') }}" class="text-xs font-bold text-maroon hover:underline">
                View All Activity Logs →
            </a>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs border-collapse">
                <thead>
                    <tr class="bg-gray-50 text-gray-500 font-semibold border-b border-gray-200 uppercase text-[10px] tracking-wider">
                        <th class="py-3 px-4">User</th>
                        <th class="py-3 px-4">Plan & Amount</th>
                        <th class="py-3 px-4">Gateway</th>
                        <th class="py-3 px-4">Order / Payment ID</th>
                        <th class="py-3 px-4">Status</th>
                        <th class="py-3 px-4 text-right">Date</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 text-gray-700">
                    @forelse($recentOrders as $order)
                        <tr class="hover:bg-gray-50/50 transition">
                            <td class="py-3 px-4">
                                <div class="font-bold text-gray-900">{{ $order->user->name ?? 'Guest/Unknown' }}</div>
                                <div class="text-[11px] text-gray-400">{{ $order->user->email ?? 'N/A' }}</div>
                            </td>
                            <td class="py-3 px-4">
                                <div class="font-bold text-gray-900">₹{{ number_format($order->amount, 2) }}</div>
                                <div class="text-[11px] text-gray-500 uppercase">{{ $order->plan_name ?? $order->plan }} ({{ $order->billing_cycle ?? 'monthly' }})</div>
                            </td>
                            <td class="py-3 px-4">
                                @if($order->payment_gateway === 'razorpay')
                                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-extrabold bg-[#0C2340] text-white">
                                        RZP Razorpay
                                    </span>
                                @elseif($order->payment_gateway === 'paytm')
                                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-extrabold bg-[#002E6E] text-white">
                                        Paytm
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-medium bg-gray-100 text-gray-700">
                                        {{ ucfirst($order->payment_gateway ?? 'Manual') }}
                                    </span>
                                @endif
                            </td>
                            <td class="py-3 px-4 font-mono text-[11px] text-gray-600">
                                {{ $order->gateway_order_id ?? $order->transaction_id ?? 'N/A' }}
                            </td>
                            <td class="py-3 px-4">
                                @if($order->payment_status === 'paid' || $order->status === 'active')
                                    <span class="px-2 py-0.5 bg-emerald-50 text-emerald-700 border border-emerald-200 rounded-full font-bold text-[10px]">
                                        ✓ Paid
                                    </span>
                                @elseif($order->payment_status === 'pending' || $order->status === 'pending')
                                    <span class="px-2 py-0.5 bg-amber-50 text-amber-700 border border-amber-200 rounded-full font-bold text-[10px]">
                                        Pending
                                    </span>
                                @else
                                    <span class="px-2 py-0.5 bg-gray-100 text-gray-700 rounded-full font-bold text-[10px]">
                                        {{ ucfirst($order->payment_status ?? $order->status) }}
                                    </span>
                                @endif
                            </td>
                            <td class="py-3 px-4 text-right text-gray-400 text-[11px]">
                                {{ $order->created_at ? $order->created_at->format('M d, Y H:i') : 'N/A' }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center py-6 text-gray-400 text-xs">
                                No gateway subscription records found yet.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

</div>
@endsection

@section('scripts')
<script>
/**
 * 1-Click Instant Gateway Activator with SweetAlert
 */
function activateGateway(gateway) {
    const label = gateway === 'razorpay' ? 'Razorpay' : 'Paytm';
    const altLabel = gateway === 'razorpay' ? 'Paytm' : 'Razorpay';

    Swal.fire({
        title: `Activate ${label}?`,
        html: `Are you sure you want to switch to <strong>${label}</strong>?<br><span class="text-xs text-gray-500">All subscriber checkouts will strictly present ${label}. ${altLabel} will be completely deactivated and hidden.</span>`,
        icon: 'question',
        showCancelButton: true,
        confirmButtonColor: gateway === 'razorpay' ? '#0C2340' : '#002E6E',
        cancelButtonColor: '#6b7280',
        confirmButtonText: `Yes, Make ${label} Active!`,
        cancelButtonText: 'Cancel'
    }).then((result) => {
        if (result.isConfirmed) {
            Swal.fire({
                title: 'Activating...',
                text: `Switching active gateway to ${label}...`,
                allowOutsideClick: false,
                didOpen: () => {
                    Swal.showLoading();
                }
            });

            $.ajax({
                url: "{{ route('admin.payment-gateways.toggle') }}",
                type: "POST",
                data: {
                    _token: "{{ csrf_token() }}",
                    gateway: gateway
                },
                success: function(response) {
                    Swal.fire({
                        icon: 'success',
                        title: `${label} is Now Active!`,
                        text: response.message,
                        confirmButtonColor: '#8d1329',
                        confirmButtonText: 'Great!'
                    }).then(() => {
                        window.location.reload();
                    });
                },
                error: function(xhr) {
                    Swal.fire({
                        icon: 'error',
                        title: 'Activation Failed',
                        text: xhr.responseJSON?.message || 'Could not switch active payment gateway.',
                        confirmButtonColor: '#8d1329'
                    });
                }
            });
        }
    });
}

/**
 * Live API Connection Ping Tester
 */
function testGatewayApi(gateway) {
    const btn = document.getElementById(`btn-test-${gateway}`);
    const originalHtml = btn ? btn.innerHTML : '';
    if (btn) {
        btn.disabled = true;
        btn.innerHTML = '<svg class="animate-spin h-3.5 w-3.5 mr-1 text-gray-600 inline" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path></svg> Pinging...';
    }

    $.ajax({
        url: "{{ route('admin.payment-gateways.test-connection') }}",
        type: "POST",
        data: {
            _token: "{{ csrf_token() }}",
            gateway: gateway
        },
        success: function(response) {
            if (btn) btn.innerHTML = originalHtml;
            if (btn) btn.disabled = false;

            Swal.fire({
                icon: 'success',
                title: 'Live Connection Verified!',
                text: response.message,
                confirmButtonColor: '#0C2340'
            });
        },
        error: function(xhr) {
            if (btn) btn.innerHTML = originalHtml;
            if (btn) btn.disabled = false;

            Swal.fire({
                icon: 'warning',
                title: 'Connection Check Failed',
                text: xhr.responseJSON?.message || 'Verification failed. Please check your credentials.',
                confirmButtonColor: '#8d1329'
            });
        }
    });
}

/**
 * Helper to copy Webhook URLs to Clipboard
 */
function copyToClipboard(elementId) {
    const input = document.getElementById(elementId);
    if (!input) return;

    input.select();
    input.setSelectionRange(0, 99999);
    navigator.clipboard.writeText(input.value).then(() => {
        Swal.fire({
            toast: true,
            position: 'top-end',
            icon: 'success',
            title: 'Copied to clipboard!',
            showConfirmButton: false,
            timer: 2000
        });
    });
}
</script>
@endsection
