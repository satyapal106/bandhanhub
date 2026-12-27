@extends('layouts.dashboard')

@section('title', 'Membership Plans & Subscription')
@section('page-title', 'Subscription Plans')
@section('page-subtitle', 'Unlock direct contact details, express interest, and chat with verified matches.')

@section('styles')
<style>
    .glow-gold {
        box-shadow: 0 16px 40px -8px rgba(217, 119, 6, 0.3);
    }
    .glow-maroon {
        box-shadow: 0 16px 40px -8px rgba(128, 27, 43, 0.25);
    }
    .cycle-btn.active {
        background: linear-gradient(135deg, #801B2B, #60121E);
        color: #ffffff;
        box-shadow: 0 4px 14px rgba(128, 27, 43, 0.35);
    }
</style>
@endsection

@section('content')
<div class="max-w-6xl mx-auto space-y-8 pb-12">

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

    {{-- Current Active Subscription Status Banner --}}
    @if($subscription && $subscription->isActive())
        <div class="bg-gradient-to-r from-white via-[#FFFDF9] to-[#FFF9F2] rounded-2xl p-5 sm:p-6 border border-[#E8D5BE] shadow-sm flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4 relative overflow-hidden">
            <div class="absolute -right-12 -top-12 w-36 h-36 bg-amber-400/10 rounded-full blur-2xl pointer-events-none"></div>

            <div class="space-y-1 relative z-10">
                <div class="flex items-center gap-2">
                    <span class="inline-flex items-center gap-1.5 px-3 py-0.5 rounded-full bg-[#801B2B]/10 text-[#801B2B] text-[11px] font-extrabold uppercase tracking-wider">
                        👑 ACTIVE MEMBERSHIP TIER
                    </span>
                    <span class="inline-flex items-center gap-1 text-xs font-bold text-emerald-600 bg-emerald-50 border border-emerald-200 px-2.5 py-0.5 rounded-full">
                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span>
                        Active
                    </span>
                </div>
                <h3 class="text-xl sm:text-2xl font-serif font-bold text-gray-900 capitalize">
                    {{ $subscription->plan_name ?? ucfirst($subscription->plan) }} Plan
                </h3>
                <p class="text-xs sm:text-sm text-gray-600">
                    Expires on <span class="font-bold text-gray-900">{{ optional($subscription->expires_at)->format('d M, Y') ?? 'N/A' }}</span>
                    <span class="text-[#801B2B] font-bold">({{ $subscription->daysRemaining() }} days left)</span>
                </p>
            </div>

            <div class="flex items-center gap-3 relative z-10">
                <a href="#plans-selection" class="bg-gradient-to-r from-[#801B2B] to-[#60121E] hover:from-[#60121E] hover:to-[#4A0D17] text-white text-xs sm:text-sm font-bold px-5 py-2.5 rounded-xl shadow-sm transition transform hover:-translate-y-0.5">
                    Extend / Upgrade Plan →
                </a>
            </div>
        </div>
    @endif

    {{-- Page Header Banner --}}
    <div id="plans-selection" class="bg-gradient-to-r from-[#FCFAF7] via-[#FFF9F2] to-[#FAF4EB] rounded-3xl p-6 sm:p-8 border border-[#EFE4D3] shadow-xs relative overflow-hidden text-center">
        
        <div class="max-w-2xl mx-auto space-y-2">
            <div>
                <span class="inline-flex items-center gap-1.5 bg-[#FEF3C7] text-[#92400E] text-[11px] font-extrabold px-3 py-1 rounded-full uppercase tracking-wider border border-[#FDE68A] shadow-2xs">
                    👑 PREMIUM MATCHMAKING PLANS
                </span>
            </div>
            
            <h1 class="font-serif text-2xl sm:text-3xl lg:text-4xl font-bold text-gray-900 leading-tight">
                Select Your <span class="text-[#801B2B]">Membership</span> Plan
            </h1>
            
            <p class="text-xs sm:text-sm text-gray-600 leading-relaxed">
                Connect directly with prospective life partners. Access verified contact details, unlimited interests, and real-time chat.
            </p>
        </div>

        {{-- Global Billing Cycle Switcher --}}
        <div class="mt-6 inline-flex p-1 bg-white border border-gray-200 rounded-2xl shadow-xs">
            <button type="button" onclick="switchGlobalCycle('monthly')" id="btn-cycle-monthly" class="cycle-btn active px-4 sm:px-6 py-2 rounded-xl text-xs sm:text-sm font-bold transition-all cursor-pointer">
                Monthly
            </button>
            <button type="button" onclick="switchGlobalCycle('quarterly')" id="btn-cycle-quarterly" class="cycle-btn px-4 sm:px-6 py-2 rounded-xl text-xs sm:text-sm font-bold text-gray-600 hover:text-gray-900 transition-all cursor-pointer">
                Quarterly <span class="text-[10px] text-amber-600 font-extrabold ml-1">(Save 12%)</span>
            </button>
            <button type="button" onclick="switchGlobalCycle('yearly')" id="btn-cycle-yearly" class="cycle-btn px-4 sm:px-6 py-2 rounded-xl text-xs sm:text-sm font-bold text-gray-600 hover:text-gray-900 transition-all cursor-pointer">
                Yearly <span class="text-[10px] text-emerald-600 font-extrabold ml-1">🔥 Save 35%</span>
            </button>
        </div>

    </div>

    {{-- Plans Grid (Clean 3-Card Responsive Layout) --}}
    @php
        $allPlans = isset($dbPlans) && $dbPlans->count() > 0 ? $dbPlans : collect([]);
    @endphp

    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6 sm:gap-7 items-stretch">
        @forelse($allPlans as $index => $plan)
            @php
                $slug = strtolower($plan->slug);
                $isFree = $plan->isFreePlan();
                $isSilver = $slug === 'silver' || ($index === 1 && !$isFree);
                $isGold = $slug === 'gold' || $plan->is_popular || strtolower($plan->badge ?? '') === 'most popular';
                $isPlatinum = $slug === 'platinum' || $slug === 'vip';

                $mPrice = (float)($plan->monthly_price ?? 0);
                $qPrice = (float)($plan->quarterly_price ?? ($mPrice > 0 ? round($mPrice * 3 * 0.88) : 0));
                $yPrice = (float)($plan->yearly_price ?? ($mPrice > 0 ? round($mPrice * 12 * 0.65) : 0));
                $daysOptions = $plan->getDaysOptions();
                $availableCycles = $plan->getAvailableCycles();
                $hasStandardCycles = ($mPrice > 0 || (float)($plan->quarterly_price ?? 0) > 0 || (float)($plan->half_yearly_price ?? 0) > 0 || (float)($plan->yearly_price ?? 0) > 0 || (float)($plan->lifetime_price ?? 0) > 0);
                $primaryPrice = $plan->getPrimaryDisplayPrice();
                $initialCycle = $hasStandardCycles ? 'monthly' : ($primaryPrice['cycle'] ?? 'monthly');
                $initialDisplayAmount = $hasStandardCycles ? $mPrice : $primaryPrice['amount'];
                $initialDisplayPeriod = $hasStandardCycles ? 'month' : $primaryPrice['period'];
                $initialSubLabel = $hasStandardCycles ? 'Save 35% with Yearly Plan' : ('Valid for ' . $primaryPrice['period']);

                $isCurrentPlan = $subscription && $subscription->isActive() && (
                    strtolower($subscription->plan) === $slug || 
                    $subscription->plan_id === $plan->id
                );

                if($isFree) {
                    $featuresList = [
                        ['enabled' => true,  'label' => 'View Limited Profiles'],
                        ['enabled' => true,  'label' => 'Send Limited Interests (5/month)'],
                        ['enabled' => true,  'label' => 'Create & Edit Matrimony Profile'],
                        ['enabled' => false, 'label' => 'Direct Phone & WhatsApp Access'],
                        ['enabled' => false, 'label' => 'Real-Time Direct Chat'],
                        ['enabled' => false, 'label' => 'Priority Profile Listing Boost'],
                    ];
                } elseif($isSilver) {
                    $featuresList = [
                        ['enabled' => true,  'label' => 'View Unlimited Profiles'],
                        ['enabled' => true,  'label' => 'Send Unlimited Interests'],
                        ['enabled' => true,  'label' => 'Instant Direct Live Chat'],
                        ['enabled' => true,  'label' => 'Verified Contact Details (15 contacts)'],
                        ['enabled' => false, 'label' => 'Priority Search Ranking Boost'],
                        ['enabled' => false, 'label' => 'Dedicated Relationship Manager'],
                    ];
                } elseif($isGold) {
                    $featuresList = [
                        ['enabled' => true,  'label' => 'View Unlimited Verified Profiles'],
                        ['enabled' => true,  'label' => 'Send Unlimited Interests & Messages'],
                        ['enabled' => true,  'label' => 'Instant Direct Chat & Messaging'],
                        ['enabled' => true,  'label' => 'Verified Contact Details (Full Access)'],
                        ['enabled' => true,  'label' => 'Priority Search Result Ranking & Boost'],
                        ['enabled' => true,  'label' => 'Advanced Horoscope & Astro Filters'],
                    ];
                } else {
                    $featuresList = [
                        ['enabled' => true,  'label' => 'All Gold Membership Features'],
                        ['enabled' => true,  'label' => 'Unlimited Contact & WhatsApp Access'],
                        ['enabled' => true,  'label' => 'VIP Personal Matchmaker Support'],
                        ['enabled' => true,  'label' => 'Top Priority Profile Highlighting'],
                        ['enabled' => true,  'label' => 'Handpicked Curated Matches'],
                        ['enabled' => true,  'label' => 'Dedicated Relationship Manager'],
                    ];
                }
            @endphp

            @if($isFree)
                {{-- FREE PLAN CARD --}}
                <div class="bg-white rounded-3xl border border-gray-200 shadow-sm p-6 sm:p-7 flex flex-col justify-between hover:shadow-md transition-all duration-300">
                    <div>
                        {{-- Header Icon & Title --}}
                        <div class="flex items-center gap-3.5 mb-3">
                            <div class="w-12 h-12 rounded-2xl bg-gray-50 border border-gray-200 text-gray-700 flex items-center justify-center text-2xl font-bold flex-shrink-0">
                                🎁
                            </div>
                            <div>
                                <h3 class="font-serif text-2xl font-bold text-gray-900 leading-tight">{{ $plan->name }}</h3>
                                <p class="text-xs font-medium text-gray-500">Basic Exploration Plan</p>
                            </div>
                        </div>

                        <p class="text-xs text-gray-500 mb-5 leading-relaxed">
                            Get started on BandhanHub, explore verified profiles, and introduce yourself.
                        </p>

                        {{-- Price Container Box --}}
                        <div class="bg-gray-50 rounded-2xl p-4 text-center mb-6 border border-gray-200/80">
                            <span class="font-serif text-3xl font-extrabold text-gray-800 block">
                                Free
                            </span>
                            <p class="text-[11px] font-semibold text-gray-500 mt-0.5">
                                Forever free access
                            </p>
                        </div>

                        {{-- Features Checklist --}}
                        <ul class="space-y-3 mb-6 text-xs text-gray-700">
                            @foreach($featuresList as $feat)
                                <li class="flex items-center gap-2.5 {{ $feat['enabled'] ? '' : 'text-gray-400' }}">
                                    @if($feat['enabled'])
                                        <span class="w-4 h-4 rounded-full bg-emerald-100 text-emerald-600 flex items-center justify-center text-[10px] font-bold flex-shrink-0">✓</span>
                                        <span class="font-medium text-gray-800">{{ $feat['label'] }}</span>
                                    @else
                                        <span class="w-4 h-4 rounded-full bg-gray-100 text-gray-300 flex items-center justify-center text-[10px] font-bold flex-shrink-0">✕</span>
                                        <span class="line-through text-gray-400">{{ $feat['label'] }}</span>
                                    @endif
                                </li>
                            @endforeach
                        </ul>
                    </div>

                    <div class="mt-auto pt-2">
                        @if($isCurrentPlan)
                            <div class="w-full py-3 bg-gray-100 rounded-xl text-center text-xs font-bold text-gray-600 border border-gray-200">
                                Current Active Plan
                            </div>
                        @else
                            <button type="button" disabled class="w-full py-3 rounded-xl border border-gray-300 bg-gray-50 text-gray-500 font-bold text-xs text-center cursor-not-allowed">
                                Free Plan Active
                            </button>
                        @endif
                    </div>
                </div>

            @elseif($isGold)
                {{-- GOLD / MOST POPULAR CARD (HIGHLIGHTED) --}}
                <div class="plan-card relative flex flex-col justify-between bg-white rounded-3xl border-2 border-amber-400 shadow-xl p-6 sm:p-7 glow-gold transform lg:-translate-y-2 transition-all duration-300" data-has-standard="{{ $hasStandardCycles ? '1' : '0' }}">
                    
                    {{-- Top Ribbon Badge --}}
                    <div class="absolute -top-3.5 left-1/2 -translate-x-1/2 bg-gradient-to-r from-[#D97706] via-[#F59E0B] to-[#D97706] text-white text-[10px] font-extrabold tracking-widest px-4 py-1 rounded-full uppercase shadow-sm flex items-center gap-1.5 whitespace-nowrap">
                        <span>⭐</span>
                        <span>MOST POPULAR • BEST VALUE</span>
                    </div>

                    <div>
                        {{-- Header Icon & Title --}}
                        <div class="flex items-center justify-between gap-3 mb-3 mt-1">
                            <div class="flex items-center gap-3">
                                <div class="w-12 h-12 rounded-2xl bg-amber-50 border border-amber-200 text-amber-600 flex items-center justify-center text-2xl font-bold flex-shrink-0 shadow-2xs">
                                    👑
                                </div>
                                <div>
                                    <h3 class="font-serif text-2xl font-bold text-gray-900 leading-tight">{{ $plan->name }}</h3>
                                    <p class="text-xs font-medium text-amber-700">Recommended for Quick Matches</p>
                                </div>
                            </div>
                        </div>

                        <p class="text-xs text-gray-600 mb-5 leading-relaxed">
                            Complete access to connect, chat, view phone numbers, and find your partner faster.
                        </p>

                        {{-- Dynamic Price Container Box --}}
                        <div class="bg-gradient-to-b from-amber-50/70 to-amber-50/30 rounded-2xl p-4 text-center mb-4 border border-amber-200">
                            <div class="flex items-baseline justify-center gap-1">
                                <span class="font-serif text-3xl sm:text-4xl font-extrabold text-[#801B2B] plan-price-display"
                                      data-m="{{ $mPrice }}" data-q="{{ $qPrice }}" data-y="{{ $yPrice }}" data-has-standard="{{ $hasStandardCycles ? '1' : '0' }}">
                                    ₹{{ number_format($initialDisplayAmount) }}
                                </span>
                                <span class="text-xs font-semibold text-gray-500 plan-cycle-label">/ {{ $initialDisplayPeriod }}</span>
                            </div>
                            <p class="text-[11px] font-bold text-emerald-600 mt-1 plan-savings-label">
                                {{ $initialSubLabel }}
                            </p>
                        </div>

                        @if(count($daysOptions) > 0)
                            <div class="mb-5">
                                <p class="text-[10px] font-bold uppercase tracking-wider text-gray-500 mb-1.5 text-center">
                                    {{ $hasStandardCycles ? 'Or Choose Short-Term Days Pass' : 'Select Validity Days' }}
                                </p>
                                <div class="flex flex-wrap justify-center gap-1.5">
                                    @foreach($daysOptions as $dIdx => $dOpt)
                                        @php $isInitialDays = !$hasStandardCycles && $dIdx === 0; @endphp
                                        <button type="button"
                                                onclick="selectCardDaysOption(this, '{{ $dOpt['cycle'] }}', {{ $dOpt['price'] }}, '{{ $dOpt['days'] . ' ' . ($dOpt['days'] === 1 ? 'day' : 'days') }}', '{{ addslashes($dOpt['label']) }}')"
                                                class="days-pill px-2.5 py-1 rounded-lg text-[11px] font-bold border transition cursor-pointer {{ $isInitialDays ? 'bg-[#801B2B] text-white border-[#801B2B]' : 'bg-amber-50/60 text-amber-900 border-amber-200 hover:border-[#801B2B]' }}">
                                            {{ $dOpt['label'] }} • ₹{{ number_format($dOpt['price'], 0) }}
                                        </button>
                                    @endforeach
                                </div>
                            </div>
                        @endif

                        {{-- Features Checklist --}}
                        <ul class="space-y-3 mb-6 text-xs text-gray-800">
                            @foreach($featuresList as $feat)
                                <li class="flex items-center gap-2.5">
                                    <span class="w-4 h-4 rounded-full bg-emerald-100 text-emerald-600 flex items-center justify-center text-[10px] font-bold flex-shrink-0">✓</span>
                                    <span class="font-semibold text-gray-900">{{ $feat['label'] }}</span>
                                </li>
                            @endforeach
                        </ul>
                    </div>

                    {{-- Actions --}}
                    <div class="mt-auto space-y-2 pt-2">
                        <form action="{{ route('subscription.checkout') }}" method="POST">
                            @csrf
                            <input type="hidden" name="plan" value="{{ $plan->slug }}">
                            <input type="hidden" name="billing_cycle" class="card-cycle-input" value="{{ $initialCycle }}">

                            <button type="submit" 
                                    class="w-full py-3.5 rounded-xl bg-gradient-to-r from-[#801B2B] via-[#941A2F] to-[#801B2B] hover:from-[#6B1423] hover:to-[#560E19] text-white font-extrabold text-sm shadow-md transition-all flex items-center justify-center gap-2 cursor-pointer transform hover:-translate-y-0.5">
                                <span>{{ $isCurrentPlan ? 'Extend ' . $plan->name . ' Plan' : 'Get ' . $plan->name . ' Membership' }}</span>
                                <span>→</span>
                            </button>
                        </form>

                        @if(($activeGateway ?? 'razorpay') === 'paytm')
                            {{-- Quick Instant Paytm Modal Option --}}
                            <button type="button" 
                                    data-cycles='@json($availableCycles)'
                                    onclick="openPlanCheckoutModal('{{ $plan->slug }}', '{{ addslashes($plan->name) }}', {{ (float)$mPrice }}, {{ (float)$qPrice }}, {{ (float)$yPrice }}, this.closest('.plan-card').querySelector('.card-cycle-input').value, JSON.parse(this.getAttribute('data-cycles') || '[]'))"
                                    class="w-full text-center text-xs font-bold text-[#002E6E] hover:text-[#001D47] py-1 transition flex items-center justify-center gap-1.5 cursor-pointer">
                                <span>⚡ Quick Pay with Paytm Modal</span>
                            </button>
                        @endif
                    </div>
                </div>

            @else
                {{-- PLATINUM / VIP / OTHER PAID PLAN --}}
                <div class="plan-card bg-white rounded-3xl border border-gray-200 shadow-sm p-6 sm:p-7 flex flex-col justify-between hover:shadow-md transition-all duration-300" data-has-standard="{{ $hasStandardCycles ? '1' : '0' }}">
                    <div>
                        {{-- Header Icon & Title --}}
                        <div class="flex items-center gap-3.5 mb-3">
                            <div class="w-12 h-12 rounded-2xl bg-purple-50 border border-purple-200 text-purple-700 flex items-center justify-center text-2xl font-bold flex-shrink-0">
                                💎
                            </div>
                            <div>
                                <h3 class="font-serif text-2xl font-bold text-gray-900 leading-tight">{{ $plan->name }}</h3>
                                <p class="text-xs font-medium text-purple-700">{{ $hasStandardCycles ? 'VIP Personalized Matchmaking' : 'Short-Term Days-Wise Plan' }}</p>
                            </div>
                        </div>

                        <p class="text-xs text-gray-500 mb-5 leading-relaxed">
                            {{ $plan->short_description ?: 'Maximum features, dedicated relationship manager, and top priority listing.' }}
                        </p>

                        {{-- Dynamic Price Container Box --}}
                        <div class="bg-purple-50/50 rounded-2xl p-4 text-center mb-4 border border-purple-100">
                            <div class="flex items-baseline justify-center gap-1">
                                <span class="font-serif text-3xl sm:text-4xl font-extrabold text-gray-900 plan-price-display"
                                      data-m="{{ $mPrice }}" data-q="{{ $qPrice }}" data-y="{{ $yPrice }}" data-has-standard="{{ $hasStandardCycles ? '1' : '0' }}">
                                    ₹{{ number_format($initialDisplayAmount) }}
                                </span>
                                <span class="text-xs font-semibold text-gray-500 plan-cycle-label">/ {{ $initialDisplayPeriod }}</span>
                            </div>
                            <p class="text-[11px] font-bold text-emerald-600 mt-1 plan-savings-label">
                                {{ $initialSubLabel }}
                            </p>
                        </div>

                        @if(count($daysOptions) > 0)
                            <div class="mb-5">
                                <p class="text-[10px] font-bold uppercase tracking-wider text-gray-500 mb-1.5 text-center">
                                    {{ $hasStandardCycles ? 'Or Choose Short-Term Days Pass' : 'Select Validity Days' }}
                                </p>
                                <div class="flex flex-wrap justify-center gap-1.5">
                                    @foreach($daysOptions as $dIdx => $dOpt)
                                        @php $isInitialDays = !$hasStandardCycles && $dIdx === 0; @endphp
                                        <button type="button"
                                                onclick="selectCardDaysOption(this, '{{ $dOpt['cycle'] }}', {{ $dOpt['price'] }}, '{{ $dOpt['days'] . ' ' . ($dOpt['days'] === 1 ? 'day' : 'days') }}', '{{ addslashes($dOpt['label']) }}')"
                                                class="days-pill px-2.5 py-1 rounded-lg text-[11px] font-bold border transition cursor-pointer {{ $isInitialDays ? 'bg-[#801B2B] text-white border-[#801B2B]' : 'bg-purple-50/70 text-purple-900 border-purple-200 hover:border-[#801B2B]' }}">
                                            {{ $dOpt['label'] }} • ₹{{ number_format($dOpt['price'], 0) }}
                                        </button>
                                    @endforeach
                                </div>
                            </div>
                        @endif

                        {{-- Features Checklist --}}
                        <ul class="space-y-3 mb-6 text-xs text-gray-700">
                            @foreach($featuresList as $feat)
                                <li class="flex items-center gap-2.5">
                                    <span class="w-4 h-4 rounded-full bg-emerald-100 text-emerald-600 flex items-center justify-center text-[10px] font-bold flex-shrink-0">✓</span>
                                    <span class="font-medium text-gray-800">{{ $feat['label'] }}</span>
                                </li>
                            @endforeach
                        </ul>
                    </div>

                    {{-- Actions --}}
                    <div class="mt-auto space-y-2 pt-2">
                        <form action="{{ route('subscription.checkout') }}" method="POST">
                            @csrf
                            <input type="hidden" name="plan" value="{{ $plan->slug }}">
                            <input type="hidden" name="billing_cycle" class="card-cycle-input" value="{{ $initialCycle }}">

                            <button type="submit" 
                                    class="w-full py-3.5 rounded-xl bg-gray-900 hover:bg-gray-800 text-white font-extrabold text-sm shadow-md transition-all flex items-center justify-center gap-2 cursor-pointer transform hover:-translate-y-0.5">
                                <span>{{ $isCurrentPlan ? 'Extend ' . $plan->name : 'Select ' . $plan->name }}</span>
                                <span>→</span>
                            </button>
                        </form>

                        @if(($activeGateway ?? 'razorpay') === 'paytm')
                            {{-- Quick Instant Paytm Modal Option --}}
                            <button type="button" 
                                    data-cycles='@json($availableCycles)'
                                    onclick="openPlanCheckoutModal('{{ $plan->slug }}', '{{ addslashes($plan->name) }}', {{ (float)$mPrice }}, {{ (float)$qPrice }}, {{ (float)$yPrice }}, this.closest('.plan-card').querySelector('.card-cycle-input').value, JSON.parse(this.getAttribute('data-cycles') || '[]'))"
                                    class="w-full text-center text-xs font-bold text-[#002E6E] hover:text-[#001D47] py-1 transition flex items-center justify-center gap-1.5 cursor-pointer">
                                <span>⚡ Quick Pay with Paytm Modal</span>
                            </button>
                        @endif
                    </div>
                </div>
            @endif

        @empty
            <div class="col-span-3 bg-white rounded-3xl p-8 text-center border border-gray-200">
                <p class="text-gray-500 text-sm">No membership plans currently available.</p>
            </div>
        @endforelse
    </div>

    {{-- In-Dashboard Quick-Pay Modal --}}
    <div id="dashboardPlanCheckoutModal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/60 backdrop-blur-xs hidden transition-opacity duration-200">
        <div class="bg-white rounded-3xl max-w-lg w-full border border-gray-200 shadow-2xl relative overflow-hidden">
            
            {{-- Modal Header --}}
            <div class="bg-gradient-to-r from-[#801B2B] via-[#941A2F] to-[#801B2B] text-white p-5 sm:p-6 relative">
                <button type="button" onclick="closePlanCheckoutModal()" class="absolute top-4 right-4 text-white/80 hover:text-white bg-white/10 hover:bg-white/20 w-8 h-8 rounded-full flex items-center justify-center text-lg font-bold transition cursor-pointer">
                    &times;
                </button>
                <div class="flex items-center gap-2 mb-1">
                    <span id="modalPlanBadge" class="bg-amber-400/20 text-amber-200 text-[10px] font-bold px-2.5 py-0.5 rounded-full uppercase tracking-wider border border-amber-400/30">Membership</span>
                    <span class="text-white/70 text-xs">• Instant Activation</span>
                </div>
                <h3 id="modalPlanTitle" class="font-serif text-2xl font-bold text-white">Selected Plan</h3>
                <p class="text-xs text-white/80 mt-0.5">Pay securely via Paytm without leaving your dashboard</p>
            </div>

            {{-- Modal Body --}}
            <div class="p-6 space-y-4">
                <div>
                    <label class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-2">Billing Cycle</label>
                    <select id="modalBillingCycle" onchange="updateModalPrice()" class="w-full bg-[#FCFAF7] border border-gray-300 rounded-xl px-4 py-2.5 text-xs sm:text-sm font-semibold text-gray-800 focus:outline-none focus:border-[#801B2B]">
                    </select>
                </div>

                <div class="bg-[#FFF4F5] border border-[#FCD5DC] rounded-2xl p-4 flex items-center justify-between">
                    <div>
                        <span class="text-xs text-gray-600 font-bold block">Total Amount Payable</span>
                        <span class="text-[11px] text-emerald-600 font-semibold">✓ All Taxes & GST Included</span>
                    </div>
                    <div class="text-right">
                        <span id="modalDisplayPrice" class="font-serif text-2xl sm:text-3xl font-extrabold text-[#801B2B]">₹0</span>
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-2">Payment Gateway</label>
                    <div class="p-3.5 rounded-2xl border-2 border-[#002E6E] bg-[#F5F9FF] flex items-center justify-between">
                        <div class="flex items-center gap-3">
                            <div class="w-12 h-9 rounded-xl bg-white border border-[#DCE8F8] flex items-center justify-center font-black text-xs">
                                <span class="text-[#002E6E]">Pay</span><span class="text-[#00BAF2]">tm</span>
                            </div>
                            <div>
                                <span class="font-bold text-xs sm:text-sm text-gray-900 block">Paytm Payment Gateway</span>
                                <span class="text-[10px] text-gray-500">UPI, QR Code, NetBanking & Cards</span>
                            </div>
                        </div>
                        <span class="text-[10px] font-bold text-[#002E6E] bg-white border border-blue-200 px-2 py-0.5 rounded-full">
                            Verified
                        </span>
                    </div>
                </div>

                <button type="button" id="modalPayButton" onclick="executeInDashboardPayment()" class="w-full py-3.5 rounded-xl bg-gradient-to-r from-[#801B2B] via-[#941A2F] to-[#801B2B] hover:from-[#6B1423] hover:to-[#560E19] text-white font-bold text-base shadow-lg transition flex items-center justify-center gap-2 cursor-pointer mt-2">
                    <span id="modalPayButtonText">Pay Securely via Paytm</span>
                </button>
            </div>
        </div>
    </div>

</div>
@endsection

@section('scripts')
{{-- Paytm Checkout JS SDK --}}
@if(!empty($paytmCheckoutJs))
<script type="application/javascript" src="{{ $paytmCheckoutJs }}" crossorigin="anonymous"></script>
@endif

<script>
    // Global Billing Cycle Switcher Logic
    var activeGlobalCycle = 'monthly';

    function selectCardDaysOption(btn, cycle, price, periodText, labelText) {
        var card = btn.closest('.plan-card');
        if (!card) return;

        card.querySelectorAll('.days-pill').forEach(function(pill) {
            pill.classList.remove('bg-[#801B2B]', 'text-white', 'border-[#801B2B]');
        });
        btn.classList.add('bg-[#801B2B]', 'text-white', 'border-[#801B2B]');

        var cycleInput = card.querySelector('.card-cycle-input');
        if (cycleInput) cycleInput.value = cycle;

        var priceEl = card.querySelector('.plan-price-display');
        if (priceEl) priceEl.innerText = '₹' + parseFloat(price).toLocaleString();

        var periodEl = card.querySelector('.plan-cycle-label');
        if (periodEl) periodEl.innerText = '/ ' + periodText;

        var savingsEl = card.querySelector('.plan-savings-label');
        if (savingsEl) savingsEl.innerText = labelText + ' (Days-wise validity)';
    }

    function switchGlobalCycle(cycle) {
        activeGlobalCycle = cycle;

        document.querySelectorAll('.cycle-btn').forEach(function(btn) {
            btn.classList.remove('active');
            btn.classList.add('text-gray-600');
        });
        var activeBtn = document.getElementById('btn-cycle-' + cycle);
        if (activeBtn) {
            activeBtn.classList.add('active');
            activeBtn.classList.remove('text-gray-600');
        }

        document.querySelectorAll('.plan-card[data-has-standard="1"]').forEach(function(card) {
            card.querySelectorAll('.days-pill').forEach(function(pill) {
                pill.classList.remove('bg-[#801B2B]', 'text-white', 'border-[#801B2B]');
            });

            var input = card.querySelector('.card-cycle-input');
            if (input) input.value = cycle;

            var el = card.querySelector('.plan-price-display');
            if (el) {
                var m = parseFloat(el.getAttribute('data-m')) || 0;
                var q = parseFloat(el.getAttribute('data-q')) || 0;
                var y = parseFloat(el.getAttribute('data-y')) || 0;

                var val = m;
                if (cycle === 'quarterly' && q > 0) val = q;
                if (cycle === 'yearly' && y > 0) val = y;

                el.innerText = '₹' + val.toLocaleString();
            }

            var cycleLabel = card.querySelector('.plan-cycle-label');
            if (cycleLabel) {
                if (cycle === 'monthly') cycleLabel.innerText = '/ month';
                if (cycle === 'quarterly') cycleLabel.innerText = '/ 3 months';
                if (cycle === 'yearly') cycleLabel.innerText = '/ year';
            }

            var savingsLabel = card.querySelector('.plan-savings-label');
            if (savingsLabel) {
                if (cycle === 'monthly') savingsLabel.innerText = 'Billed monthly';
                if (cycle === 'quarterly') savingsLabel.innerText = 'Billed quarterly (Save 12%)';
                if (cycle === 'yearly') savingsLabel.innerText = 'Billed annually (Save 35%)';
            }
        });
    }

    // Modal State
    var currentModalData = {
        slug: '',
        name: '',
        mPrice: 0,
        qPrice: 0,
        yPrice: 0,
        cycle: 'monthly',
        cyclesMap: {}
    };

    function openPlanCheckoutModal(slug, name, mPrice, qPrice, yPrice, initialCycle, availableCycles) {
        currentModalData.slug   = slug;
        currentModalData.name   = name;
        currentModalData.mPrice = parseFloat(mPrice) || 0;
        currentModalData.qPrice = parseFloat(qPrice) || 0;
        currentModalData.yPrice = parseFloat(yPrice) || 0;
        currentModalData.cycle  = initialCycle || activeGlobalCycle || 'monthly';
        currentModalData.cyclesMap = {};

        document.getElementById('modalPlanTitle').innerText = name + ' Membership';
        document.getElementById('modalPlanBadge').innerText = name;

        var select = document.getElementById('modalBillingCycle');
        select.innerHTML = '';

        if (Array.isArray(availableCycles) && availableCycles.length > 0) {
            availableCycles.forEach(function(item) {
                currentModalData.cyclesMap[item.cycle] = parseFloat(item.amount) || 0;
                var opt = document.createElement('option');
                opt.value = item.cycle;
                opt.text = item.label + ' — ₹' + (parseFloat(item.amount) || 0).toLocaleString();
                select.appendChild(opt);
            });
        } else {
            if (currentModalData.mPrice > 0) {
                currentModalData.cyclesMap['monthly'] = currentModalData.mPrice;
                var optM = document.createElement('option');
                optM.value = 'monthly';
                optM.text = 'Monthly — ₹' + currentModalData.mPrice.toLocaleString();
                select.appendChild(optM);
            }
            if (currentModalData.qPrice > 0) {
                currentModalData.cyclesMap['quarterly'] = currentModalData.qPrice;
                var optQ = document.createElement('option');
                optQ.value = 'quarterly';
                optQ.text = 'Quarterly — ₹' + currentModalData.qPrice.toLocaleString() + ' (Save 12%)';
                select.appendChild(optQ);
            }
            if (currentModalData.yPrice > 0) {
                currentModalData.cyclesMap['yearly'] = currentModalData.yPrice;
                var optY = document.createElement('option');
                optY.value = 'yearly';
                optY.text = 'Yearly — ₹' + currentModalData.yPrice.toLocaleString() + ' (Save 35%)';
                select.appendChild(optY);
            }
        }

        if (currentModalData.cyclesMap.hasOwnProperty(currentModalData.cycle)) {
            select.value = currentModalData.cycle;
        } else if (select.options.length > 0) {
            select.selectedIndex = 0;
            currentModalData.cycle = select.value;
        }

        updateModalPrice();

        document.getElementById('dashboardPlanCheckoutModal').classList.remove('hidden');
    }

    function closePlanCheckoutModal() {
        document.getElementById('dashboardPlanCheckoutModal').classList.add('hidden');
        resetModalButton();
    }

    function updateModalPrice() {
        var select = document.getElementById('modalBillingCycle');
        currentModalData.cycle = select.value;

        var price = currentModalData.cyclesMap.hasOwnProperty(currentModalData.cycle)
            ? currentModalData.cyclesMap[currentModalData.cycle]
            : currentModalData.mPrice;

        var formattedPrice = '₹' + price.toLocaleString();
        document.getElementById('modalDisplayPrice').innerText = formattedPrice;
        document.getElementById('modalPayButtonText').innerText = 'Pay ' + formattedPrice + ' via Paytm';
    }

    function resetModalButton() {
        var btn = document.getElementById('modalPayButton');
        if (btn) btn.disabled = false;
        var formattedPrice = document.getElementById('modalDisplayPrice').innerText;
        document.getElementById('modalPayButtonText').innerText = 'Pay ' + formattedPrice + ' via Paytm';
    }

    function executeInDashboardPayment() {
        var btn = document.getElementById('modalPayButton');
        var btnText = document.getElementById('modalPayButtonText');

        btn.disabled = true;
        btnText.innerHTML = '<svg class="animate-spin -ml-1 mr-2 h-4 w-4 text-white inline" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path></svg> Connecting to Paytm Gateway...';

        var csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');

        fetch("{{ route('subscription.paytm.initiate') }}", {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': csrfToken
            },
            body: JSON.stringify({
                plan: currentModalData.slug,
                billing_cycle: currentModalData.cycle
            })
        })
        .then(function(res) { return res.json(); })
        .then(function(response) {
            if (!response.status || !response.data || !response.data.txnToken) {
                throw new Error(response.message || 'Unable to initiate Paytm transaction.');
            }

            var data = response.data;
            var config = {
                "root": "",
                "flow": "DEFAULT",
                "data": {
                    "orderId": data.orderId,
                    "token": data.txnToken,
                    "tokenType": "TXN_TOKEN",
                    "amount": data.amount
                },
                "handler": {
                    "notifyMerchant": function(eventName, d) {
                        console.log("[Paytm in-dashboard notifyMerchant]", eventName, d);
                        if (eventName === 'APP_CLOSED') {
                            resetModalButton();
                        }
                    },
                    "transactionStatus": function(d) {
                        console.log("[Paytm in-dashboard transactionStatus]", d);
                        if (d && (d.STATUS === 'TXN_SUCCESS' || d.status === 'TXN_SUCCESS')) {
                            window.location.href = "{{ route('subscription.success') }}?order_id=" + encodeURIComponent(data.orderId);
                        } else if (d && (d.STATUS === 'TXN_FAILURE' || d.status === 'TXN_FAILURE')) {
                            var msg = d.RESPMSG || d.message || 'Payment failed';
                            window.location.href = "{{ route('subscription.failed') }}?error=" + encodeURIComponent(msg);
                        } else {
                            window.location.href = "{{ route('subscription.success') }}?order_id=" + encodeURIComponent(data.orderId);
                        }
                    }
                }
            };

            function redirectToPaytmHostedPage(d) {
                var baseUrl = (d && d.baseUrl) || "{{ $paytmBaseUrl ?? 'https://securestage.paytmpayments.com' }}";
                var form = document.createElement('form');
                form.method = 'POST';
                form.action = baseUrl + '/theia/api/v1/showPaymentPage?mid=' + encodeURIComponent(d.mid) + '&orderId=' + encodeURIComponent(d.orderId);
                var fields = { 'mid': d.mid, 'orderId': d.orderId, 'txnToken': d.txnToken };
                for (var key in fields) {
                    var input = document.createElement('input');
                    input.type = 'hidden';
                    input.name = key;
                    input.value = fields[key];
                    form.appendChild(input);
                }
                document.body.appendChild(form);
                form.submit();
            }

            if (window.Paytm && window.Paytm.CheckoutJS && typeof window.Paytm.CheckoutJS.init === 'function') {
                window.Paytm.CheckoutJS.init(config).then(function() {
                    window.Paytm.CheckoutJS.invoke();
                    resetModalButton();
                }).catch(function(err) {
                    console.warn("[Paytm CheckoutJS invoke error, falling back to hosted page]", err);
                    redirectToPaytmHostedPage(data);
                });
            } else {
                redirectToPaytmHostedPage(data);
            }
        })
        .catch(function(err) {
            alert(err.message || 'Error initiating Paytm payment.');
            resetModalButton();
        });
    }
</script>
@endsection
