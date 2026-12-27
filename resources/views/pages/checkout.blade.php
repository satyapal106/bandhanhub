@extends(auth()->check() ? 'layouts.dashboard' : 'layouts.app')

@section('title', 'Subscription Checkout - BandhanHub')
@section('meta_description', 'Complete your BandhanHub premium membership checkout securely to unlock verified contacts and unlimited chat.')
@section('meta_keywords', 'BandhanHub checkout, matrimony subscription payment, upgrade VIP plan')
@section('robots', 'noindex, nofollow')
@section('page-title', 'Subscription Checkout')
@section('page-subtitle', 'Complete your secure membership payment')

@section('content')
<section class="relative {{ auth()->check() ? 'p-3 sm:p-5 lg:p-6' : 'bg-gradient-to-b from-[#FFFDF9] via-[#FCF8F3] to-[#FBF5EC] pt-8 sm:pt-12 pb-16 min-h-screen' }}">

    <div class="max-w-5xl mx-auto px-4 sm:px-6 relative z-10">
        
        {{-- Top Navigation Breadcrumb --}}
        <nav class="flex items-center gap-1.5 text-xs text-gray-500 mb-4 sm:mb-5 font-medium">
            <a href="{{ route('home') }}" class="hover:text-[#801B2B] transition-colors">Home</a>
            <span>/</span>
            <a href="{{ auth()->check() ? route('subscription.index') : route('membership') }}" class="hover:text-[#801B2B] transition-colors">Membership Plans</a>
            <span>/</span>
            <span class="text-[#801B2B] font-semibold">Checkout</span>
        </nav>

        {{-- Page Header (Refined & Elegant Proportions) --}}
        <div class="text-center mb-6 sm:mb-8">
            {{-- 100% Secure Checkout Badge --}}
            <div class="inline-flex items-center gap-1.5 bg-[#FFF9E6] border border-[#E5C365] text-[#96600E] font-semibold text-[10px] sm:text-xs uppercase tracking-wider px-3 py-1 rounded-full shadow-2xs mb-2">
                <svg class="w-3 h-3 text-[#96600E] fill-current" viewBox="0 0 24 24">
                    <path d="M12 1L3 5v6c0 5.55 3.84 10.74 9 12 5.16-1.26 9-6.45 9-12V5l-9-4zm-2 16l-4-4 1.41-1.41L10 14.17l6.59-6.59L18 9l-8 8z"/>
                </svg>
                <span>100% SECURE CHECKOUT</span>
            </div>

            {{-- Compact & Graceful Heading --}}
            <h1 class="font-serif text-2xl sm:text-3xl font-bold text-[#691423] tracking-tight mb-1">
                Complete Your Subscription
            </h1>

            {{-- Subtle Golden Heart Accent --}}
            <div class="flex items-center justify-center gap-2.5 my-1.5">
                <span class="w-8 h-[1px] bg-gradient-to-r from-transparent to-[#D4AF37]"></span>
                <span class="text-[#D4AF37] text-sm select-none">💛</span>
                <span class="w-8 h-[1px] bg-gradient-to-l from-transparent to-[#D4AF37]"></span>
            </div>

            {{-- Subtitle --}}
            <p class="text-xs sm:text-sm text-gray-500 max-w-md mx-auto">
                Upgrade your membership and unlock more meaningful connections
            </p>
        </div>

        {{-- Two-Column Grid --}}
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 sm:gap-7 items-start">
            
            {{-- Left Column: Selected Plan Card (col-span-7) --}}
            <div class="lg:col-span-7 bg-white rounded-2xl border border-[#F0E6D8] shadow-md overflow-hidden relative">
                
                {{-- Top Amber/Gold Banner Ribbon --}}
                <div class="bg-gradient-to-r from-[#D97706] via-[#F59E0B] to-[#D97706] text-white px-5 py-2 flex items-center gap-1.5 text-xs font-bold uppercase tracking-wider shadow-2xs">
                    <span class="text-xs">👑</span>
                    <span>Your Selected Plan</span>
                </div>

                <div class="p-5 sm:p-6 space-y-5">
                    
                    {{-- Plan Header with Golden Seal Badge --}}
                    <div class="flex items-start justify-between gap-3">
                        <div class="flex-1">
                            <div class="flex items-center gap-2.5 flex-wrap">
                                <h2 class="font-serif text-xl sm:text-2xl font-bold text-gray-900 leading-snug">
                                    {{ $subscription->plan_name ?? 'Gold Membership' }}
                                </h2>
                                <span class="bg-[#FCE8EC] text-[#7B1324] border border-[#F2AAB5] text-[10px] font-bold px-2.5 py-0.5 rounded-full uppercase tracking-wider shadow-2xs">
                                    {{ \App\Models\Plan::formatBillingCycle($subscription->billing_cycle ?? 'monthly', $subscription->duration_days ?? null) }}
                                </span>
                            </div>
                            <p class="text-xs text-gray-500 mt-0.5">
                                Get more visibility, better matches and faster responses
                            </p>
                        </div>

                        {{-- Golden Seal / Medallion with Ribbon Tails --}}
                        <div class="relative w-14 h-16 sm:w-16 sm:h-20 flex-shrink-0 drop-shadow-xs -mt-1">
                            <svg viewBox="0 0 80 100" class="w-full h-full" fill="none" xmlns="http://www.w3.org/2000/svg">
                                <defs>
                                    <linearGradient id="goldMedalGrad" x1="0%" y1="0%" x2="100%" y2="100%">
                                        <stop offset="0%" stop-color="#FDE68A"/>
                                        <stop offset="35%" stop-color="#F59E0B"/>
                                        <stop offset="75%" stop-color="#D97706"/>
                                        <stop offset="100%" stop-color="#B45309"/>
                                    </linearGradient>
                                    <linearGradient id="ribbonTailGrad" x1="0%" y1="0%" x2="0%" y2="100%">
                                        <stop offset="0%" stop-color="#F59E0B"/>
                                        <stop offset="100%" stop-color="#B45309"/>
                                    </linearGradient>
                                    <filter id="sealShadow" x="-10%" y="-10%" width="120%" height="120%">
                                        <feDropShadow dx="0" dy="2" stdDeviation="1.5" flood-color="#804D00" flood-opacity="0.25"/>
                                    </filter>
                                </defs>
                                
                                {{-- Left ribbon tail --}}
                                <path d="M28 48 L18 92 L30 84 L42 92 L36 48 Z" fill="url(#ribbonTailGrad)"/>
                                {{-- Right ribbon tail --}}
                                <path d="M44 48 L38 92 L50 84 L62 92 L52 48 Z" fill="url(#ribbonTailGrad)"/>
                                {{-- Ribbon dark fold shadows --}}
                                <path d="M28 48 L36 48 L32 55 Z" fill="#78350F" opacity="0.5"/>
                                <path d="M44 48 L52 48 L48 55 Z" fill="#78350F" opacity="0.5"/>
                                
                                {{-- Main Gold Medallion --}}
                                <circle cx="40" cy="38" r="30" fill="url(#goldMedalGrad)" filter="url(#sealShadow)"/>
                                {{-- Inner decorative stitch / ring --}}
                                <circle cx="40" cy="38" r="26" stroke="#FFFBEB" stroke-width="1.2" stroke-dasharray="2 2" opacity="0.9"/>
                                <circle cx="40" cy="38" r="23" stroke="#92400E" stroke-width="0.8" opacity="0.4"/>
                                
                                {{-- Crown Icon in center --}}
                                <path d="M28 44 L30 33 L35 37 L40 29 L45 37 L50 33 L52 44 Z" fill="#FFFFFF" opacity="0.95"/>
                                <path d="M28 45.5 H52 V47.5 H28 Z" fill="#FFFFFF" opacity="0.95"/>
                                <circle cx="30" cy="32" r="1.3" fill="#FFFFFF"/>
                                <circle cx="40" cy="28" r="1.6" fill="#FFFFFF"/>
                                <circle cx="50" cy="32" r="1.3" fill="#FFFFFF"/>
                            </svg>
                        </div>
                    </div>

                    {{-- Plan Benefits List --}}
                    <div>
                        <h3 class="text-xs font-bold uppercase tracking-wider text-[#691423] mb-2.5">
                            Plan Benefits
                        </h3>
                        <ul class="space-y-2.5">
                            {{-- Benefit 1: Interest Sending --}}
                            <li class="flex items-center gap-2.5 text-xs sm:text-[13px] font-medium text-gray-800">
                                <span class="w-6 h-6 rounded-md bg-[#FFF1EB] border border-[#FFD5C2] text-[#E05328] flex items-center justify-center flex-shrink-0">
                                    <svg class="w-3 h-3 fill-current" viewBox="0 0 24 24">
                                        <path d="M2.01 21L23 12 2.01 3 2 10l15 2-15 2z"/>
                                    </svg>
                                </span>
                                <span>Unlimited Interest Sending to Male & Female Profiles</span>
                            </li>

                            {{-- Benefit 2: WhatsApp / Mobile Access --}}
                            <li class="flex items-center gap-2.5 text-xs sm:text-[13px] font-medium text-gray-800">
                                <span class="w-6 h-6 rounded-md bg-[#EDFAF0] border border-[#BAE8C4] text-[#16A34A] flex items-center justify-center flex-shrink-0">
                                    <svg class="w-3 h-3 fill-current" viewBox="0 0 24 24">
                                        <path d="M20 2H4c-1.1 0-1.99.9-1.99 2L2 22l4-4h14c1.1 0 2-.9 2-2V4c0-1.1-.9-2-2-2zm-2 12H6v-2h12v2zm0-3H6V9h12v2zm0-3H6V6h12v2z"/>
                                    </svg>
                                </span>
                                <span>Direct Mobile Number & WhatsApp Access</span>
                            </li>

                            {{-- Benefit 3: Instant Chat & Messaging --}}
                            <li class="flex items-center gap-2.5 text-xs sm:text-[13px] font-medium text-gray-800">
                                <span class="w-6 h-6 rounded-md bg-[#FFF8E7] border border-[#FEE3A2] text-[#D97706] flex items-center justify-center flex-shrink-0">
                                    <svg class="w-3 h-3 fill-current" viewBox="0 0 24 24">
                                        <path d="M20 2H4c-1.1 0-2 .9-2 2v18l4-4h14c1.1 0 2-.9 2-2V4c0-1.1-.9-2-2-2zm0 14H6l-2 2V4h16v12z"/>
                                    </svg>
                                </span>
                                <span>Instant Direct Chat & Messaging</span>
                            </li>

                            {{-- Benefit 4: Priority Ranking & Profile Boost --}}
                            <li class="flex items-center gap-2.5 text-xs sm:text-[13px] font-medium text-gray-800">
                                <span class="w-6 h-6 rounded-md bg-[#FFF0F3] border border-[#FDC5D0] text-[#BE185D] flex items-center justify-center flex-shrink-0">
                                    <svg class="w-3 h-3 fill-current" viewBox="0 0 24 24">
                                        <path d="M16 6l2.29 2.29-4.88 4.88-4-4L2 16.59 3.41 18l6-6 4 4 6.3-6.29L22 12V6z"/>
                                    </svg>
                                </span>
                                <span>Priority Search Result Ranking & Profile Boost</span>
                            </li>
                        </ul>
                    </div>

                    {{-- Promo / Coupon Code Section --}}
                    <div class="bg-[#FCFAF7] border border-[#F3ECE2] rounded-xl p-3.5">
                        <label for="coupon-code" class="flex items-center gap-1.5 text-xs font-bold text-[#691423] mb-1.5">
                            <span>🏷️</span>
                            <span>Have a Promo / Coupon Code?</span>
                        </label>
                        <div class="flex gap-2">
                            <input type="text" id="coupon-code" placeholder="Enter coupon code (e.g. BANDHAN10)" 
                                   class="flex-1 bg-white border border-gray-300 rounded-lg px-3 py-1.5 text-xs sm:text-[13px] text-gray-800 placeholder-gray-400 uppercase tracking-wider focus:outline-none focus:border-[#801B2B] focus:ring-1 focus:ring-[#801B2B] transition">
                            <button type="button" id="apply-coupon-btn" 
                                    class="bg-[#801B2B] hover:bg-[#661320] text-white font-bold text-xs px-4 py-1.5 rounded-lg transition shadow-2xs cursor-pointer">
                                Apply
                            </button>
                        </div>
                        <div id="coupon-message" class="text-xs mt-1.5 hidden font-medium"></div>
                    </div>

                    {{-- Price Breakdown --}}
                    <div class="space-y-2 pt-1 text-xs sm:text-[13px] text-gray-600">
                        <div class="flex justify-between items-center">
                            <span>Plan Price ({{ \App\Models\Plan::formatBillingCycle($subscription->billing_cycle ?? 'monthly', $subscription->duration_days ?? null) }})</span>
                            <span class="font-bold text-gray-900">₹{{ number_format($amount, 2) }}</span>
                        </div>
                        <div class="flex justify-between items-center">
                            <span>GST / Taxes</span>
                            <span class="text-[#16A34A] font-bold">Included</span>
                        </div>
                        <div class="flex justify-between items-center">
                            <span>Instant Discount</span>
                            <span class="text-gray-500 font-semibold" id="discount-amount">₹0.00</span>
                        </div>
                    </div>

                    {{-- Total Amount Payable Box --}}
                    <div class="bg-[#FFF4F5] border border-[#FCD5DC] rounded-xl p-3.5 sm:p-4 flex items-center justify-between shadow-2xs">
                        <div>
                            <span class="block text-xs sm:text-sm font-bold text-[#691423]">Total Amount Payable</span>
                            <span class="block text-[11px] text-gray-500 mt-0.5">All inclusive of taxes & fees</span>
                        </div>
                        <div class="text-right">
                            <span class="font-serif text-xl sm:text-2xl font-bold text-[#691423]" id="total-amount-display">
                                ₹{{ number_format($amount, 2) }}
                            </span>
                        </div>
                    </div>

                </div>
            </div>

            {{-- Right Column: Payment & Billing Card (col-span-5) --}}
            <div class="lg:col-span-5 bg-white rounded-2xl border border-[#F0E6D8] shadow-md p-5 sm:p-6 space-y-5 relative">
                
                {{-- Payment & Billing Header --}}
                <div class="flex items-center gap-2.5 pb-3 border-b border-gray-100">
                    <div class="w-9 h-9 rounded-xl bg-[#FFF0F3] border border-[#FCD5DC] flex items-center justify-center text-[#801B2B] flex-shrink-0 shadow-2xs">
                        <svg class="w-4 h-4 fill-current" viewBox="0 0 24 24">
                            <path d="M21 18v1c0 1.1-.9 2-2 2H5c-1.11 0-2-.9-2-2V5c0-1.1.89-2 2-2h14c1.1 0 2 .9 2 2v1h-9c-1.11 0-2 .9-2 2v8c0 1.1.89 2 2 2h9zm-9-2h10V8H12v8zm4-2.5c-.83 0-1.5-.67-1.5-1.5s.67-1.5 1.5-1.5 1.5.67 1.5 1.5-.67 1.5-1.5 1.5z"/>
                        </svg>
                    </div>
                    <div>
                        <h3 class="font-serif text-lg sm:text-xl font-bold text-gray-900 leading-tight">
                            Payment & Billing
                        </h3>
                        <p class="text-[11px] sm:text-xs text-gray-500">
                            Complete your payment securely
                        </p>
                    </div>
                </div>

                {{-- Subscriber Details Section --}}
                <div>
                    <h4 class="text-xs font-bold uppercase tracking-wider text-[#691423] flex items-center gap-1.5 mb-2.5">
                        <svg class="w-3.5 h-3.5 fill-current text-[#691423]" viewBox="0 0 24 24">
                            <path d="M12 12c2.21 0 4-1.79 4-4s-1.79-4-4-4-4 1.79-4 4 1.79 4 4 4zm0 2c-2.67 0-8 1.34-8 4v2h16v-2c0-2.66-5.33-4-8-4z"/>
                        </svg>
                        <span>Subscriber Details</span>
                    </h4>

                    <div class="bg-[#FCFAF7] border border-[#F3ECE2] rounded-xl p-3.5 space-y-2 text-xs sm:text-[13px]">
                        <div class="flex justify-between items-center">
                            <span class="text-gray-500">Subscriber Name:</span>
                            <span class="font-semibold text-gray-900">{{ auth()->user()->name ?? 'Satya Pal' }}</span>
                        </div>
                        <div class="flex justify-between items-center">
                            <span class="text-gray-500">Email Address:</span>
                            <span class="font-semibold text-gray-900 truncate max-w-[190px]" title="{{ auth()->user()->email ?? 'satyalaravel2023@gmail.com' }}">
                                {{ auth()->user()->email ?? 'satyalaravel2023@gmail.com' }}
                            </span>
                        </div>
                        <div class="flex justify-between items-center">
                            <span class="text-gray-500">Phone:</span>
                            <span class="font-semibold text-gray-900">{{ auth()->user()->phone ?? '9877924929' }}</span>
                        </div>
                    </div>
                </div>

                {{-- Payment Method Section (Only Active Gateway Displayed) --}}
                <div>
                    <h4 class="text-xs font-bold uppercase tracking-wider text-[#691423] flex items-center gap-1.5 mb-2.5">
                        <svg class="w-3.5 h-3.5 fill-current text-[#691423]" viewBox="0 0 24 24">
                            <path d="M20 4H4c-1.11 0-1.99.89-1.99 2L2 18c0 1.11.89 2 2 2h16c1.11 0 2-.89 2-2V6c0-1.11-.89-2-2-2zm0 14H4v-6h16v6zm0-10H4V6h16v2z"/>
                        </svg>
                        <span>Payment Method</span>
                    </h4>

                    <div class="space-y-2.5">
                        @if(($activeGateway ?? 'razorpay') === 'razorpay')
                            {{-- Razorpay Gateway Option Only --}}
                            <div class="border-2 rounded-xl p-3.5 flex items-center justify-between shadow-2xs border-[#0C2340] bg-[#F4F7FB]" id="gateway-card-active">
                                <div class="flex items-center gap-3">
                                    <input type="hidden" name="payment_gateway" id="active-payment-gateway-input" value="razorpay">
                                    <div class="w-10 h-8 px-1 rounded-lg bg-[#0C2340] flex items-center justify-center flex-shrink-0 shadow-2xs">
                                        <span class="text-white font-black text-[11px] tracking-tight">RZP</span>
                                    </div>
                                    <div>
                                        <div class="flex items-center gap-1.5 flex-wrap">
                                            <span class="font-bold text-gray-900 text-xs sm:text-[13px]">Razorpay Secure Checkout</span>
                                            <span class="bg-[#0C2340] text-white text-[9px] font-bold px-1.5 py-0.5 rounded-full inline-flex items-center gap-0.5 shadow-2xs">
                                                <span>Active Gateway</span>
                                            </span>
                                        </div>
                                        <span class="text-[10px] sm:text-[11px] text-gray-500 block">UPI (GPay, PhonePe, Paytm), Cards & NetBanking</span>
                                    </div>
                                </div>
                                <span class="text-[11px] font-bold text-emerald-700 bg-emerald-50 border border-emerald-200 px-2 py-0.5 rounded-full flex items-center gap-1 shadow-2xs flex-shrink-0">
                                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span>
                                    100% Secure
                                </span>
                            </div>
                        @else
                            {{-- Paytm Gateway Option Only --}}
                            <div class="border-2 rounded-xl p-3.5 flex items-center justify-between shadow-2xs border-[#002E6E] bg-[#F5F9FF]" id="gateway-card-active">
                                <div class="flex items-center gap-3">
                                    <input type="hidden" name="payment_gateway" id="active-payment-gateway-input" value="paytm">
                                    <div class="w-10 h-8 px-1 rounded-lg bg-white border border-[#DCE8F8] flex items-center justify-center flex-shrink-0 shadow-2xs">
                                        <span class="text-[#002E6E] font-black text-xs tracking-tighter">Pay</span><span class="text-[#00BAF2] font-black text-xs tracking-tighter">tm</span>
                                    </div>
                                    <div>
                                        <div class="flex items-center gap-1.5 flex-wrap">
                                            <span class="font-bold text-gray-900 text-xs sm:text-[13px]">Paytm Payment Gateway</span>
                                            <span class="bg-[#002E6E] text-white text-[9px] font-bold px-1.5 py-0.5 rounded-full inline-flex items-center gap-0.5 shadow-2xs">
                                                <span>Active Gateway</span>
                                            </span>
                                        </div>
                                        <span class="text-[10px] sm:text-[11px] text-gray-500 block">Paytm Wallet, UPI, QR Code & NetBanking</span>
                                    </div>
                                </div>
                                <span class="text-[11px] font-bold text-blue-700 bg-blue-50 border border-blue-200 px-2 py-0.5 rounded-full flex items-center gap-1 shadow-2xs flex-shrink-0">
                                    <span class="w-1.5 h-1.5 rounded-full bg-blue-500 animate-pulse"></span>
                                    100% Secure
                                </span>
                            </div>
                        @endif
                    </div>
                </div>

                {{-- Pay Now Button --}}
                <form id="checkout-form" onsubmit="return false;">
                    @csrf
                    <input type="hidden" name="plan" id="checkout-plan-slug" value="{{ $subscription->plan ?? 'gold' }}">
                    <input type="hidden" name="billing_cycle" id="checkout-billing-cycle" value="{{ $subscription->billing_cycle ?? 'monthly' }}">

                    <button type="button" id="paytm-pay-button" 
                            class="w-full bg-gradient-to-r from-[#801B2B] via-[#6D1220] to-[#801B2B] hover:from-[#6D1220] hover:to-[#560E19] text-white font-bold text-sm sm:text-base py-3 sm:py-3.5 px-5 rounded-xl shadow-md flex items-center justify-center gap-2 transition-all duration-200 transform hover:-translate-y-0.5 cursor-pointer">
                        <svg class="w-4 h-4 text-amber-300 fill-current" viewBox="0 0 24 24">
                            <path d="M18 8h-1V6c0-2.76-2.24-5-5-5S7 3.24 7 6v2H6c-1.1 0-2 .9-2 2v10c0 1.1.9 2 2 2h12c1.1 0 2-.9 2-2V10c0-1.1-.9-2-2-2zm-6 9c-1.1 0-2-.9-2-2s.9-2 2-2 2 .9 2 2-.9 2-2 2zm3.1-9H8.9V6c0-1.71 1.39-3.1 3.1-3.1 1.71 0 3.1 1.39 3.1 3.1v2z"/>
                        </svg>
                        <span>Pay ₹{{ number_format($amount, 2) }} via {{ ($activeGateway ?? 'razorpay') === 'razorpay' ? 'Razorpay' : 'Paytm' }}</span>
                        <svg class="w-4 h-4 ml-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M14 5l7 7m0 0l-7 7m7-7H3"/>
                        </svg>
                    </button>
                </form>

                {{-- Status Alert Box for Payment Messages --}}
                <div id="payment-status-box" class="hidden rounded-xl p-3 text-xs font-medium border"></div>

                {{-- Terms & Privacy Disclaimer --}}
                <p class="text-[10px] sm:text-[11px] text-gray-500 text-center leading-relaxed">
                    By clicking "Pay via {{ ($activeGateway ?? 'razorpay') === 'razorpay' ? 'Razorpay' : 'Paytm' }}", you agree to BandhanHub's 
                    <a href="#" class="underline text-[#801B2B] hover:text-[#560E19] font-medium">Terms of Service</a> 
                    and 
                    <a href="#" class="underline text-[#801B2B] hover:text-[#560E19] font-medium">Privacy Policy</a>.
                </p>

            </div>

        </div>
    </div>
</section>

@endsection

@section('scripts')
{{-- Razorpay Checkout JS Library --}}
<script src="https://checkout.razorpay.com/v1/checkout.js"></script>

{{-- Define onScriptLoad handler before script tag as required by Paytm Docs --}}
<script type="application/javascript">
function onScriptLoad() {
    console.log("[Paytm] CheckoutJS library loaded successfully via onload.");
}
</script>

{{-- Paytm Checkout JS Library --}}
@if(!empty($paytmCheckoutJs))
<script type="application/javascript" src="{{ $paytmCheckoutJs }}" onload="onScriptLoad();" crossorigin="anonymous"></script>
@endif

<script>
document.addEventListener('DOMContentLoaded', function () {
    const couponInput = document.getElementById('coupon-code');
    const applyBtn = document.getElementById('apply-coupon-btn');
    const messageEl = document.getElementById('coupon-message');
    const discountEl = document.getElementById('discount-amount');
    const totalEl = document.getElementById('total-amount-display');
    const payBtn = document.getElementById('paytm-pay-button');
    const payBtnSpan = payBtn ? payBtn.querySelector('span') : null;
    const statusBox = document.getElementById('payment-status-box');
    let currentPayAmount = {{ (float) $amount }};
    const originalAmount = {{ (float) $amount }};
    const selectedGateway = '{{ $activeGateway ?? 'razorpay' }}';

    function updatePayButtonLabel() {
        if (payBtnSpan) {
            const gwLabel = selectedGateway === 'razorpay' ? 'Razorpay' : 'Paytm';
            payBtnSpan.textContent = 'Pay ₹' + currentPayAmount.toFixed(2) + ' via ' + gwLabel;
        }
    }

    // Initialize button label
    updatePayButtonLabel();

    function showStatus(msg, type) {
        if (!statusBox) return;
        statusBox.classList.remove('hidden', 'bg-red-50', 'text-red-700', 'border-red-200', 'bg-amber-50', 'text-amber-700', 'border-amber-200', 'bg-emerald-50', 'text-emerald-700', 'border-emerald-200', 'bg-blue-50', 'text-blue-700', 'border-blue-200');
        if (type === 'error') {
            statusBox.classList.add('bg-red-50', 'text-red-700', 'border-red-200');
        } else if (type === 'warning') {
            statusBox.classList.add('bg-amber-50', 'text-amber-700', 'border-amber-200');
        } else if (type === 'info') {
            statusBox.classList.add('bg-blue-50', 'text-blue-700', 'border-blue-200');
        } else {
            statusBox.classList.add('bg-emerald-50', 'text-emerald-700', 'border-emerald-200');
        }
        statusBox.innerHTML = msg;
    }

    if (applyBtn && couponInput) {
        applyBtn.addEventListener('click', function () {
            const code = couponInput.value.trim().toUpperCase();
            if (!code) {
                messageEl.textContent = 'Please enter a coupon code.';
                messageEl.className = 'text-xs mt-1.5 text-red-600 font-medium block';
                return;
            }

            if (code === 'BANDHAN10' || code === 'SAVE10') {
                const discount = originalAmount * 0.10;
                currentPayAmount = originalAmount - discount;
                
                discountEl.textContent = '-₹' + discount.toFixed(2);
                discountEl.className = 'text-emerald-600 font-bold';
                totalEl.textContent = '₹' + currentPayAmount.toFixed(2);
                updatePayButtonLabel();

                messageEl.textContent = 'Coupon applied successfully! 10% discount added.';
                messageEl.className = 'text-xs mt-1.5 text-emerald-600 font-medium block';
                couponInput.disabled = true;
                applyBtn.disabled = true;
                applyBtn.classList.add('opacity-50', 'cursor-not-allowed');
            } else {
                messageEl.textContent = 'Invalid or expired coupon code.';
                messageEl.className = 'text-xs mt-1.5 text-red-600 font-medium block';
            }
        });
    }

    function resetPayButton() {
        if (!payBtn) return;
        payBtn.disabled = false;
        payBtn.classList.remove('opacity-75', 'cursor-not-allowed');
        updatePayButtonLabel();
    }

    // ─────────────────────────────────────────────────────────────────────────
    // RAZORPAY CHECKOUT POPUP HANDLER
    // ─────────────────────────────────────────────────────────────────────────
    function openRazorpayGateway(data) {
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');

        const options = {
            key: data.key,
            amount: data.amount_paise,
            currency: data.currency || 'INR',
            name: data.name || 'BandhanHub Matrimony',
            description: data.description || 'Membership Plan Upgrade',
            order_id: data.order_id,
            prefill: {
                name: data.prefill?.name || '',
                email: data.prefill?.email || '',
                contact: data.prefill?.contact || ''
            },
            notes: data.notes || {},
            theme: {
                color: '#801B2B'
            },
            modal: {
                ondismiss: function() {
                    console.log('Razorpay modal dismissed by user.');
                    resetPayButton();
                    showStatus('Payment cancelled or window closed. You can retry anytime.', 'warning');
                }
            },
            handler: function(response) {
                showStatus('Verifying payment signature with Razorpay...', 'info');

                fetch("{{ route('subscription.razorpay.verify') }}", {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken
                    },
                    body: JSON.stringify({
                        razorpay_payment_id: response.razorpay_payment_id,
                        razorpay_order_id: response.razorpay_order_id,
                        razorpay_signature: response.razorpay_signature,
                        subscription_id: data.subscription_id
                    })
                })
                .then(function(res) {
                    return res.json().then(function(body) {
                        return { ok: res.ok, data: body };
                    });
                })
                .then(function(result) {
                    if (!result.ok || !result.data.status) {
                        throw new Error(result.data.message || 'Signature verification failed.');
                    }

                    showStatus('Payment successful! Activating membership...', 'success');
                    window.location.href = result.data.redirect_url || ("{{ route('subscription.success') }}?order_id=" + encodeURIComponent(data.order_id));
                })
                .catch(function(err) {
                    console.error('Verification error:', err);
                    showStatus(err.message || 'Payment verification failed.', 'error');
                    resetPayButton();
                });
            }
        };

        try {
            const rzp = new Razorpay(options);
            rzp.on('payment.failed', function(resp) {
                console.error('Razorpay payment failed:', resp.error);
                showStatus('Payment failed: ' + (resp.error.description || 'Transaction declined by bank.'), 'error');
                resetPayButton();
            });
            rzp.open();
        } catch (e) {
            console.error('Failed to open Razorpay modal:', e);
            showStatus('Failed to load Razorpay checkout: ' + e.message, 'error');
            resetPayButton();
        }
    }

    // ─────────────────────────────────────────────────────────────────────────
    // PAYTM CHECKOUT HANDLERS
    // ─────────────────────────────────────────────────────────────────────────
    function redirectToPaytmPage(data) {
        var baseUrl = (data && data.baseUrl) || "{{ $paytmBaseUrl ?? 'https://securestage.paytmpayments.com' }}";
        var mid = (data && data.mid) || "{{ $paytmMid ?? '' }}";
        var orderId = data && data.orderId;
        var txnToken = data && data.txnToken;

        if (!mid || !orderId || !txnToken) {
            showStatus('Paytm transaction initialize nahi ho saka. Kripya page refresh karein.', 'error');
            resetPayButton();
            return;
        }

        showStatus('Paytm Secure Payment Gateway par redirect ho raha hai...', 'info');

        var form = document.createElement('form');
        form.method = 'POST';
        form.action = baseUrl + '/theia/api/v1/showPaymentPage?mid=' + encodeURIComponent(mid) + '&orderId=' + encodeURIComponent(orderId);

        var fields = {
            'mid': mid,
            'orderId': orderId,
            'txnToken': txnToken
        };

        for (var name in fields) {
            var input = document.createElement('input');
            input.type = 'hidden';
            input.name = name;
            input.value = fields[name];
            form.appendChild(input);
        }

        document.body.appendChild(form);
        form.submit();
    }

    function tryInvokeCashier(data) {
        var config = {
            "root": "",
            "flow": "DEFAULT",
            "data": {
                "orderId": data.orderId,
                "token": data.txnToken,
                "tokenType": "TXN_TOKEN",
                "amount": String(data.amount)
            },
            "handler": {
                "notifyMerchant": function(eventName, eventData) {
                    if (eventName === 'APP_CLOSED') {
                        resetPayButton();
                    }
                },
                "transactionStatus": function(paymentData) {
                    if (paymentData && (paymentData.STATUS === 'TXN_SUCCESS' || paymentData.status === 'TXN_SUCCESS')) {
                        window.location.href = "{{ route('subscription.success') }}?order_id=" + encodeURIComponent(data.orderId);
                    } else if (paymentData && (paymentData.STATUS === 'TXN_FAILURE' || paymentData.status === 'TXN_FAILURE')) {
                        var errMsg = paymentData.RESPMSG || paymentData.resultMsg || paymentData.message || 'Payment transaction failed';
                        window.location.href = "{{ route('subscription.failed') }}?error=" + encodeURIComponent(errMsg);
                    } else {
                        window.location.href = "{{ route('subscription.success') }}?order_id=" + encodeURIComponent(data.orderId);
                    }
                }
            }
        };

        if (window.Paytm && window.Paytm.CheckoutJS) {
            var cashierInvoked = false;

            function runCheckoutInvoke() {
                if (cashierInvoked) return;
                cashierInvoked = true;
                window.Paytm.CheckoutJS.init(config).then(function onSuccess() {
                    window.Paytm.CheckoutJS.invoke();
                    resetPayButton();
                }).catch(function onError(error) {
                    redirectToPaytmPage(data);
                });
            }

            if (typeof window.Paytm.CheckoutJS.onLoad === 'function') {
                window.Paytm.CheckoutJS.onLoad(function excecuteAfterCompleteLoad() {
                    runCheckoutInvoke();
                });
            }

            if (typeof window.Paytm.CheckoutJS.init === 'function') {
                runCheckoutInvoke();
            }
        } else {
            redirectToPaytmPage(data);
        }
    }

    function openPaytmGateway(data) {
        showStatus('Connecting to Paytm Secure Gateway...', 'info');

        if (window.Paytm && window.Paytm.CheckoutJS) {
            tryInvokeCashier(data);
            return;
        }

        var startTime = Date.now();
        var timer = setInterval(function() {
            if (window.Paytm && window.Paytm.CheckoutJS) {
                clearInterval(timer);
                tryInvokeCashier(data);
                return;
            }

            if (Date.now() - startTime > 2500) {
                clearInterval(timer);
                redirectToPaytmPage(data);
            }
        }, 100);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // MASTER PAY BUTTON CLICK DISPATCHER
    // ─────────────────────────────────────────────────────────────────────────
    if (payBtn) {
        payBtn.addEventListener('click', function(e) {
            e.preventDefault();

            payBtn.disabled = true;
            payBtn.classList.add('opacity-75', 'cursor-not-allowed');

            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
            const planInput = document.getElementById('checkout-plan-slug');
            const cycleInput = document.getElementById('checkout-billing-cycle');

            const requestPayload = {
                plan: planInput ? planInput.value : "{{ $subscription->plan ?? 'gold' }}",
                billing_cycle: cycleInput ? cycleInput.value : "{{ $subscription->billing_cycle ?? 'monthly' }}",
                subscription_id: "{{ $subscription->id ?? '' }}"
            };

            if (selectedGateway === 'razorpay') {
                if (payBtnSpan) {
                    payBtnSpan.innerHTML = '<svg class="animate-spin -ml-1 mr-2 h-4 w-4 text-white inline" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path></svg> Connecting to Razorpay...';
                }

                fetch("{{ route('subscription.razorpay.initiate') }}", {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken
                    },
                    body: JSON.stringify(requestPayload)
                })
                .then(function(res) {
                    return res.json().then(function(data) {
                        return { ok: res.ok, data: data };
                    });
                })
                .then(function(result) {
                    const response = result.data;
                    if (!result.ok || !response.status || !response.data || !response.data.order_id) {
                        throw new Error(response.message || 'Razorpay order could not be created.');
                    }

                    openRazorpayGateway(response.data);
                })
                .catch(function(err) {
                    console.error("Razorpay initiation error:", err);
                    showStatus(err.message || 'Error connecting to Razorpay. Please try again.', 'error');
                    resetPayButton();
                });

            } else {
                // Paytm Gateway
                if (payBtnSpan) {
                    payBtnSpan.innerHTML = '<svg class="animate-spin -ml-1 mr-2 h-4 w-4 text-white inline" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path></svg> Connecting to Paytm Gateway...';
                }

                fetch("{{ route('subscription.paytm.initiate') }}", {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken
                    },
                    body: JSON.stringify(requestPayload)
                })
                .then(function(res) {
                    return res.json().then(function(data) {
                        return { ok: res.ok, data: data };
                    });
                })
                .then(function(result) {
                    const response = result.data;
                    if (!result.ok || !response.status || !response.data || !response.data.txnToken) {
                        throw new Error(response.message || 'Paytm transaction could not be initialized.');
                    }

                    openPaytmGateway(response.data);
                })
                .catch(function(err) {
                    console.error("Paytm initiation error:", err);
                    showStatus(err.message || 'Error connecting to Paytm. Please check credentials or try again.', 'error');
                    resetPayButton();
                });
            }
        });
    }
});
</script>
@endsection
