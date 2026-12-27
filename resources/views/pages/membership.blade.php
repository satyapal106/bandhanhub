@extends(auth()->check() ? 'layouts.dashboard' : 'layouts.app')

@section('title', 'Membership Plans - BandhanHub Matrimony')
@section('meta_description', 'Compare BandhanHub Free, Silver, Gold, and Platinum membership plans. Unlock verified phone numbers, unlimited chat, and priority matchmaking.')
@section('meta_keywords', 'BandhanHub membership plans, matrimony pricing India, Silver Gold Platinum matrimony plan, VIP matchmaking subscription')

@push('schema')
@php
    $offers = [];
    foreach ($plans ?? [] as $p) {
        $offers[] = [
            '@type' => 'Offer',
            'name' => $p->name,
            'price' => number_format((float) ($p->monthly_price ?? 0), 2, '.', ''),
            'priceCurrency' => 'INR',
            'url' => url('/membership'),
            'availability' => 'https://schema.org/InStock',
        ];
    }
    $catalogSchema = [
        '@context' => 'https://schema.org',
        '@type' => 'OfferCatalog',
        'name' => 'BandhanHub Matrimony Membership Plans',
        'url' => url('/membership'),
        'provider' => ['@id' => 'https://bandhanhub.in/#organization'],
        'itemListElement' => $offers,
    ];
@endphp
<script type="application/ld+json">{!! json_encode($catalogSchema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
@endpush
@section('page-title', 'Membership Plans')
@section('page-subtitle', 'Upgrade your membership to connect freely with potential life partners.')

@section('styles')
<!-- Swiper 11 CSS CDN -->
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.css" />

<style>
    /* Shimmer & Glow Effects */
    .glow-gold { box-shadow: 0 12px 36px -6px rgba(217, 119, 6, 0.35); }

    /* Navigation Container with Extra Spacing */
    .plans-nav-wrapper {
        display: flex;
        align-items: center;
        justify-content: flex-end;
        gap: 12px;
        margin-bottom: 20px; /* 20px vertical space above cards */
        position: relative;
        z-index: 20;
    }

    /* Slider Arrows */
    .plan-nav-btn {
        width: 38px; height: 38px; border-radius: 50%; background: #ffffff;
        border: 1px solid rgba(128, 27, 43, 0.25); color: #801b2b;
        box-shadow: 0 4px 12px rgba(0,0,0,0.06); display: flex; align-items: center; justify-content: center;
        transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1); cursor: pointer;
    }
    .plan-nav-btn:hover:not(.swiper-button-disabled) {
        background: #801b2b; color: #ffffff; border-color: #801b2b;
        transform: translateY(-2px); box-shadow: 0 8px 20px rgba(128, 27, 43, 0.28);
    }
    .plan-nav-btn.swiper-button-disabled { opacity: 0.3; cursor: not-allowed; box-shadow: none; transform: none; }

    /* Swiper Slider Overrides */
    .plans-swiper {
        width: 100% !important;
        overflow: hidden !important;
        padding: 10px 6px 32px 6px !important;
        margin: 0 -6px -32px -6px !important;
    }
    .plans-swiper .swiper-wrapper {
        display: flex !important;
        flex-direction: row !important;
        align-items: stretch !important;
    }
    .plans-swiper .swiper-slide {
        height: auto !important;
        display: flex !important;
        flex-direction: column !important;
    }

    /* Swiper Bullets */
    .swiper-pagination-plans { display: flex; justify-content: center; align-items: center; gap: 6px; margin-top: 1.5rem; }
    .swiper-pagination-plans .swiper-pagination-bullet {
        width: 8px; height: 8px; background: #cbd5e1; opacity: 1; border-radius: 9999px; transition: all 0.3s ease; cursor: pointer;
    }
    .swiper-pagination-plans .swiper-pagination-bullet-active { width: 26px; background: linear-gradient(90deg, #801b2b, #d97706); }
</style>
@endsection

@section('content')
<div class="bg-[#faf7f2] min-h-screen pt-28 pb-20">
    <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
        
        <!-- Page Header Banner (Slim & Compact Height) -->
        <div class="bg-gradient-to-r from-[#fdfbf7] via-[#faf5ec] to-[#f8f2e6] rounded-2xl py-4 px-5 sm:py-5 sm:px-7 border border-[#efe6d5] shadow-2xs relative overflow-hidden">
            
            <!-- Background Floral Pattern Accents -->
            <div class="absolute -top-10 -right-10 w-40 h-40 bg-gradient-to-br from-amber-200/20 via-rose-200/10 to-transparent rounded-full blur-xl pointer-events-none"></div>

            <div class="relative z-10 space-y-1 sm:space-y-1.5">
                <!-- Badge: 👑 PREMIUM PACKAGES -->
                <div>
                    <span class="inline-flex items-center gap-1 bg-[#fef3c7] text-[#92400e] text-[10px] font-extrabold px-2.5 py-0.5 rounded-full uppercase tracking-wider border border-[#fde68a]">
                        👑 PREMIUM PACKAGES
                    </span>
                </div>
                
                <!-- Heading: Select Membership Plan -->
                <h1 class="font-serif text-2xl sm:text-3xl font-extrabold text-gray-900 leading-tight">
                    Select <span class="text-[#801b2b]">Membership</span> Plan
                </h1>
                
                <!-- Subtitle -->
                <p class="text-xs text-gray-600 font-normal">
                    Unlock direct contact details, express interests, and live chat with verified matches.
                </p>
            </div>
        </div>

        @php
            $allPlans = isset($plans) && count($plans) > 0 ? $plans : collect([]);
        @endphp

        <!-- Swiper Header Controls & Slider Container -->
        <div>
            <!-- Navigation Arrows Wrapper -->
            <div class="plans-nav-wrapper">
                <button id="planPrevBtn" type="button" class="plan-nav-btn" title="Previous Plan">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M15 19l-7-7 7-7"/></svg>
                </button>
                <button id="planNextBtn" type="button" class="plan-nav-btn" title="Next Plan">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 5l7 7-7 7"/></svg>
                </button>
            </div>

            <!-- 3-Card Swiper Container -->
            <div class="swiper plans-swiper">
                <div class="swiper-wrapper">
                    
                    @forelse($allPlans as $index => $plan)
                        @php
                            $slug = strtolower($plan->slug);
                            $isFree = $plan->isFreePlan();
                            $isSilver = $slug === 'silver' || ($index === 1 && !$isFree);
                            $isGold = $slug === 'gold' || $plan->is_popular || strtolower($plan->badge ?? '') === 'most popular';

                            $mPrice = (float)($plan->monthly_price ?? 0);
                            $yPrice = (float)($plan->yearly_price ?? ($mPrice > 0 ? $mPrice * 12 * 0.67 : 0));
                            $ySavings = $isGold ? '35%' : ($isSilver ? '20%' : '30%');
                            $primaryPrice = $plan->getPrimaryDisplayPrice();
                            $availableCycles = $plan->getAvailableCycles();
                            $daysOptions = $plan->getDaysOptions();

                            $featuresList = [];
                            if($isFree) {
                                $featuresList = [
                                    ['enabled' => true,  'label' => 'View Limited Profiles'],
                                    ['enabled' => true,  'label' => 'Send Limited Interests'],
                                    ['enabled' => true,  'label' => 'Create Your Profile'],
                                    ['enabled' => false, 'label' => 'Direct Contact Details'],
                                    ['enabled' => false, 'label' => 'Chat with Matches'],
                                ];
                            } elseif($isSilver) {
                                $featuresList = [
                                    ['enabled' => true,  'label' => 'View Unlimited Profiles'],
                                    ['enabled' => true,  'label' => 'Send Unlimited Interests'],
                                    ['enabled' => true,  'label' => 'Instant Live Chat'],
                                    ['enabled' => true,  'label' => 'Verified Contact Details (Limited)'],
                                    ['enabled' => false, 'label' => 'Priority Profile Listing'],
                                ];
                            } elseif($isGold) {
                                $featuresList = [
                                    ['enabled' => true,  'label' => 'View Unlimited Profiles'],
                                    ['enabled' => true,  'label' => 'Send Unlimited Interests'],
                                    ['enabled' => true,  'label' => 'Instant Live Chat'],
                                    ['enabled' => true,  'label' => 'Verified Contact Details (Full Access)'],
                                    ['enabled' => true,  'label' => 'Priority Profile Listing (Higher Visibility)'],
                                    ['enabled' => true,  'label' => 'Advanced Search Filters'],
                                ];
                            } else {
                                $featuresList = [
                                    ['enabled' => true,  'label' => 'View Unlimited Profiles'],
                                    ['enabled' => true,  'label' => 'Send Unlimited Interests'],
                                    ['enabled' => true,  'label' => 'Instant Live Chat'],
                                    ['enabled' => true,  'label' => 'VIP Personal Support'],
                                    ['enabled' => true,  'label' => 'Top Priority Listing'],
                                ];
                            }
                        @endphp

                        <div class="swiper-slide">
                            
                            @if($isFree)
                                <!-- FREE CARD -->
                                <div class="bg-white rounded-3xl p-6 sm:p-7 border border-gray-200 shadow-sm flex flex-col justify-between h-full relative transition-all duration-300 hover:shadow-md">
                                    <div>
                                        <div class="flex items-center gap-3.5 mb-3">
                                            <div class="w-12 h-12 rounded-full bg-[#fdf2f2] text-[#801b2b] flex items-center justify-center text-xl font-bold flex-shrink-0">
                                                🎁
                                            </div>
                                            <div>
                                                <h3 class="font-serif text-2xl font-bold text-gray-900 leading-tight">{{ $plan->name }}</h3>
                                                <p class="text-xs font-medium text-gray-500">Basic Membership</p>
                                            </div>
                                        </div>
                                        <p class="text-xs text-gray-500 mb-5 leading-relaxed">
                                            Explore profiles and create your presence on BandhanHub.
                                        </p>
                                        <div class="bg-[#fdf2f2] rounded-2xl p-4 text-center mb-6 border border-red-100">
                                            <span class="font-serif text-3xl sm:text-4xl font-extrabold text-[#801b2b] block">
                                                Free
                                            </span>
                                            <p class="text-xs font-semibold text-[#801b2b] mt-0.5">
                                                Basic Exploration Plan
                                            </p>
                                        </div>
                                        <ul class="space-y-3 mb-6 text-xs text-gray-700">
                                            @foreach($featuresList as $feat)
                                                <li class="flex items-center justify-between gap-2">
                                                    <div class="flex items-center gap-2.5 {{ $feat['enabled'] ? '' : 'text-gray-400' }}">
                                                        @if($feat['enabled'])
                                                            <span class="w-4 h-4 rounded-full bg-emerald-100 text-emerald-600 flex items-center justify-center text-[10px] font-bold flex-shrink-0">✓</span>
                                                            <span class="font-medium text-gray-800">{{ $feat['label'] }}</span>
                                                        @else
                                                            <span class="w-4 h-4 rounded-full bg-gray-100 text-gray-300 flex items-center justify-center text-[10px] font-bold flex-shrink-0">✕</span>
                                                            <span class="line-through text-gray-400">{{ $feat['label'] }}</span>
                                                        @endif
                                                    </div>
                                                    <span class="text-gray-300 hover:text-gray-500 cursor-pointer text-[11px]" title="Feature Information">ⓘ</span>
                                                </li>
                                            @endforeach
                                        </ul>
                                    </div>
                                    <div class="mt-auto">
                                        <a href="{{ route('register') }}" class="w-full py-3 rounded-full border border-[#801b2b] text-[#801b2b] font-extrabold text-sm hover:bg-[#801b2b] hover:text-white transition-all flex items-center justify-center gap-2">
                                            <span>Get Started Free</span>
                                            <span>→</span>
                                        </a>
                                    </div>
                                </div>

                            @elseif($isGold)
                                <!-- GOLD CARD -->
                                <div class="relative flex flex-col h-full transform md:-translate-y-2 transition-all duration-300">
                                    <div class="bg-[#801b2b] text-white text-[11px] font-bold tracking-widest py-2 rounded-t-3xl text-center uppercase shadow-xs flex items-center justify-center gap-1.5">
                                        <svg class="w-3.5 h-3.5 text-[#ffd700]" fill="currentColor" viewBox="0 0 24 24"><path d="M12 2l2.4 7.4h7.6l-6.2 4.5 2.4 7.4-6.2-4.5-6.2 4.5 2.4-7.4-6.2-4.5h7.6z"/></svg>
                                        👑 MOST POPULAR
                                    </div>
                                    <div class="bg-white rounded-b-3xl border-2 border-amber-400 p-6 sm:p-7 shadow-xl flex-1 flex flex-col justify-between relative glow-gold">
                                        <div class="absolute top-5 right-5">
                                            <span class="bg-[#f3a83b] text-white text-[10px] font-extrabold px-3 py-1 rounded-full shadow-2xs flex items-center gap-1">
                                                ⭐ Best Value
                                            </span>
                                        </div>
                                        <div>
                                            <div class="flex items-center gap-3.5 mb-3">
                                                <div class="w-12 h-12 rounded-full bg-[#fef3c7] text-[#d97706] flex items-center justify-center text-xl font-bold flex-shrink-0 shadow-2xs">
                                                    👑
                                                </div>
                                                <div>
                                                    <h3 class="font-serif text-2xl font-bold text-gray-900 leading-tight">{{ $plan->name }}</h3>
                                                    <p class="text-xs font-medium text-gray-500">Premium Membership</p>
                                                </div>
                                            </div>
                                            <p class="text-xs text-gray-500 mb-5 leading-relaxed">
                                                Complete access to connect, chat and build meaningful relationships.
                                            </p>
                                            <div class="bg-[#fff8e7] rounded-2xl p-4 text-center mb-6 border border-amber-200/60">
                                                <div class="flex items-baseline justify-center gap-1">
                                                    <span class="font-serif text-3xl sm:text-4xl font-extrabold text-[#801b2b] membership-card-price">
                                                        ₹{{ number_format($primaryPrice['amount']) }}
                                                    </span>
                                                    <span class="text-xs font-semibold text-gray-500 membership-card-period">/ {{ $primaryPrice['period'] }}</span>
                                                </div>
                                                @if($yPrice > 0)
                                                    <p class="text-xs font-bold text-emerald-600 mt-1">
                                                        Yearly: ₹{{ number_format($yPrice) }} (Save {{ $ySavings }})
                                                    </p>
                                                @endif
                                                @if(count($daysOptions) > 0)
                                                    <p class="text-[11px] font-semibold text-amber-800 mt-1">
                                                        Days Pass: {{ collect($daysOptions)->map(fn($d) => $d['label'] . ' (₹' . number_format($d['price'], 0) . ')')->implode(' • ') }}
                                                    </p>
                                                @endif
                                            </div>
                                            <ul class="space-y-3 mb-6 text-xs text-gray-700">
                                                @foreach($featuresList as $feat)
                                                    <li class="flex items-center justify-between gap-2">
                                                        <div class="flex items-center gap-2.5">
                                                            <span class="w-4 h-4 rounded-full bg-emerald-100 text-emerald-600 flex items-center justify-center text-[10px] font-bold flex-shrink-0">✓</span>
                                                            <span class="font-medium text-gray-800">{{ $feat['label'] }}</span>
                                                        </div>
                                                        <span class="text-gray-300 hover:text-gray-500 cursor-pointer text-[11px]" title="Feature Information">ⓘ</span>
                                                    </li>
                                                @endforeach
                                            </ul>
                                        </div>
                                        <div class="space-y-3 mt-auto">
                                            @auth
                                                <form action="{{ route('subscription.checkout') }}" method="POST">
                                                    @csrf
                                                    <input type="hidden" name="plan" value="{{ $plan->slug }}">
                                                    <div class="mb-3">
                                                        <select name="billing_cycle" onchange="updateMembershipCardPrice(this)" class="w-full bg-white border border-gray-300 rounded-xl px-3 py-2 text-xs font-semibold text-gray-800 focus:outline-none focus:border-amber-500 shadow-2xs">
                                                            @foreach($availableCycles as $cyc)
                                                                <option value="{{ $cyc['cycle'] }}" data-amount="{{ $cyc['amount'] }}" data-period="{{ $cyc['short_period'] }}">
                                                                    {{ $cyc['label'] }} — ₹{{ number_format($cyc['amount']) }}
                                                                </option>
                                                            @endforeach
                                                        </select>
                                                    </div>
                                                    <button type="submit" class="w-full py-3 rounded-full bg-gradient-to-r from-[#d97706] via-[#eab308] to-[#ca8a04] hover:from-[#b45309] hover:to-[#a16207] text-gray-900 font-extrabold text-sm shadow-md transition-all flex items-center justify-center gap-2">
                                                        <span>Select {{ $plan->name }} Plan</span>
                                                        <span>→</span>
                                                    </button>
                                                </form>
                                            @else
                                                <div class="mb-3">
                                                    <select onchange="updateMembershipCardPrice(this)" class="w-full bg-white border border-gray-300 rounded-xl px-3 py-2 text-xs font-semibold text-gray-800 focus:outline-none focus:border-amber-500 shadow-2xs">
                                                        @foreach($availableCycles as $cyc)
                                                            <option value="{{ $cyc['cycle'] }}" data-amount="{{ $cyc['amount'] }}" data-period="{{ $cyc['short_period'] }}">
                                                                {{ $cyc['label'] }} — ₹{{ number_format($cyc['amount']) }}
                                                            </option>
                                                        @endforeach
                                                    </select>
                                                </div>
                                                <a href="{{ route('register') }}" class="w-full py-3 rounded-full bg-gradient-to-r from-[#d97706] via-[#eab308] to-[#ca8a04] hover:from-[#b45309] hover:to-[#a16207] text-gray-900 font-extrabold text-sm shadow-md transition-all flex items-center justify-center gap-2">
                                                    <span>Select {{ $plan->name }} Plan</span>
                                                    <span>→</span>
                                                </a>
                                            @endauth
                                        </div>
                                    </div>
                                </div>

                            @elseif($isSilver)
                                <!-- SILVER CARD -->
                                <div class="bg-white rounded-3xl p-6 sm:p-7 border border-gray-200 shadow-sm flex flex-col justify-between h-full relative transition-all duration-300 hover:shadow-md">
                                    <div>
                                        <div class="flex items-center gap-3.5 mb-3">
                                            <div class="w-12 h-12 rounded-full bg-[#f3f4f6] text-gray-600 flex items-center justify-center text-xl font-bold flex-shrink-0">
                                                👑
                                            </div>
                                            <div>
                                                <h3 class="font-serif text-2xl font-bold text-gray-900 leading-tight">{{ $plan->name }}</h3>
                                                <p class="text-xs font-medium text-gray-500">Standard Membership</p>
                                            </div>
                                        </div>
                                        <p class="text-xs text-gray-500 mb-5 leading-relaxed">
                                            Get more visibility and better connection opportunities.
                                        </p>
                                        <div class="bg-[#f4f5f7] rounded-2xl p-4 text-center mb-6 border border-gray-100">
                                            <div class="flex items-baseline justify-center gap-1">
                                                <span class="font-serif text-3xl sm:text-4xl font-extrabold text-[#801b2b] membership-card-price">
                                                    ₹{{ number_format($primaryPrice['amount']) }}
                                                </span>
                                                <span class="text-xs font-semibold text-gray-500 membership-card-period">/ {{ $primaryPrice['period'] }}</span>
                                            </div>
                                            @if($yPrice > 0)
                                                <p class="text-xs font-bold text-emerald-600 mt-1">
                                                    Yearly: ₹{{ number_format($yPrice) }} (Save {{ $ySavings }})
                                                </p>
                                            @endif
                                            @if(count($daysOptions) > 0)
                                                <p class="text-[11px] font-semibold text-[#801b2b] mt-1">
                                                    Days Pass: {{ collect($daysOptions)->map(fn($d) => $d['label'] . ' (₹' . number_format($d['price'], 0) . ')')->implode(' • ') }}
                                                </p>
                                            @endif
                                        </div>
                                        <ul class="space-y-3 mb-6 text-xs text-gray-700">
                                            @foreach($featuresList as $feat)
                                                <li class="flex items-center justify-between gap-2">
                                                    <div class="flex items-center gap-2.5 {{ $feat['enabled'] ? '' : 'text-gray-400' }}">
                                                        @if($feat['enabled'])
                                                            <span class="w-4 h-4 rounded-full bg-emerald-100 text-emerald-600 flex items-center justify-center text-[10px] font-bold flex-shrink-0">✓</span>
                                                            <span class="font-medium text-gray-800">{{ $feat['label'] }}</span>
                                                        @else
                                                            <span class="w-4 h-4 rounded-full bg-gray-100 text-gray-300 flex items-center justify-center text-[10px] font-bold flex-shrink-0">✕</span>
                                                            <span class="line-through text-gray-400">{{ $feat['label'] }}</span>
                                                        @endif
                                                    </div>
                                                    <span class="text-gray-300 hover:text-gray-500 cursor-pointer text-[11px]" title="Feature Information">ⓘ</span>
                                                </li>
                                            @endforeach
                                        </ul>
                                    </div>
                                    <div class="space-y-3 mt-auto">
                                        @auth
                                            <form action="{{ route('subscription.checkout') }}" method="POST">
                                                @csrf
                                                <input type="hidden" name="plan" value="{{ $plan->slug }}">
                                                <div class="mb-3">
                                                    <select name="billing_cycle" onchange="updateMembershipCardPrice(this)" class="w-full bg-white border border-gray-300 rounded-xl px-3 py-2 text-xs font-semibold text-gray-800 focus:outline-none focus:border-[#801b2b] shadow-2xs">
                                                        @foreach($availableCycles as $cyc)
                                                            <option value="{{ $cyc['cycle'] }}" data-amount="{{ $cyc['amount'] }}" data-period="{{ $cyc['short_period'] }}">
                                                                {{ $cyc['label'] }} — ₹{{ number_format($cyc['amount']) }}
                                                            </option>
                                                        @endforeach
                                                    </select>
                                                </div>
                                                <button type="submit" class="w-full py-3 rounded-full bg-[#801b2b] hover:bg-[#661320] text-white font-extrabold text-sm shadow-md transition-all flex items-center justify-center gap-2">
                                                    <span>Select {{ $plan->name }} Plan</span>
                                                    <span>→</span>
                                                </button>
                                            </form>
                                        @else
                                            <div class="mb-3">
                                                <select onchange="updateMembershipCardPrice(this)" class="w-full bg-white border border-gray-300 rounded-xl px-3 py-2 text-xs font-semibold text-gray-800 focus:outline-none focus:border-[#801b2b] shadow-2xs">
                                                    @foreach($availableCycles as $cyc)
                                                        <option value="{{ $cyc['cycle'] }}" data-amount="{{ $cyc['amount'] }}" data-period="{{ $cyc['short_period'] }}">
                                                            {{ $cyc['label'] }} — ₹{{ number_format($cyc['amount']) }}
                                                        </option>
                                                    @endforeach
                                                </select>
                                            </div>
                                            <a href="{{ route('register') }}" class="w-full py-3 rounded-full bg-[#801b2b] hover:bg-[#661320] text-white font-extrabold text-sm shadow-md transition-all flex items-center justify-center gap-2">
                                                <span>Select {{ $plan->name }} Plan</span>
                                                <span>→</span>
                                            </a>
                                        @endauth
                                    </div>
                                </div>

                            @else
                                <!-- OTHER PAID CARD (e.g. Platinum, VIP) -->
                                <div class="bg-white rounded-3xl p-6 sm:p-7 border border-gray-200 shadow-sm flex flex-col justify-between h-full relative transition-all duration-300 hover:shadow-md">
                                    <div>
                                        <div class="flex items-center gap-3.5 mb-3">
                                            <div class="w-12 h-12 rounded-full bg-[#fdf2f2] text-[#801b2b] flex items-center justify-center text-xl font-bold flex-shrink-0">
                                                💎
                                            </div>
                                            <div>
                                                <h3 class="font-serif text-2xl font-bold text-gray-900 leading-tight">{{ $plan->name }}</h3>
                                                <p class="text-xs font-medium text-gray-500">VIP Membership</p>
                                            </div>
                                        </div>
                                        <p class="text-xs text-gray-500 mb-5 leading-relaxed">
                                            Maximum features, top priority listing, and personalized assistance.
                                        </p>
                                        <div class="bg-[#f4f5f7] rounded-2xl p-4 text-center mb-6 border border-gray-100">
                                            <div class="flex items-baseline justify-center gap-1">
                                                <span class="font-serif text-3xl sm:text-4xl font-extrabold text-[#801b2b] membership-card-price">
                                                    ₹{{ number_format($primaryPrice['amount']) }}
                                                </span>
                                                <span class="text-xs font-semibold text-gray-500 membership-card-period">/ {{ $primaryPrice['period'] }}</span>
                                            </div>
                                            @if($yPrice > 0)
                                                <p class="text-xs font-bold text-emerald-600 mt-1">
                                                    Yearly: ₹{{ number_format($yPrice) }} (Save {{ $ySavings }})
                                                </p>
                                            @endif
                                            @if(count($daysOptions) > 0)
                                                <p class="text-[11px] font-semibold text-[#801b2b] mt-1">
                                                    Days Pass: {{ collect($daysOptions)->map(fn($d) => $d['label'] . ' (₹' . number_format($d['price'], 0) . ')')->implode(' • ') }}
                                                </p>
                                            @endif
                                        </div>
                                        <ul class="space-y-3 mb-6 text-xs text-gray-700">
                                            @foreach($featuresList as $feat)
                                                <li class="flex items-center justify-between gap-2">
                                                    <div class="flex items-center gap-2.5 {{ $feat['enabled'] ? '' : 'text-gray-400' }}">
                                                        @if($feat['enabled'])
                                                            <span class="w-4 h-4 rounded-full bg-emerald-100 text-emerald-600 flex items-center justify-center text-[10px] font-bold flex-shrink-0">✓</span>
                                                            <span class="font-medium text-gray-800">{{ $feat['label'] }}</span>
                                                        @else
                                                            <span class="w-4 h-4 rounded-full bg-gray-100 text-gray-300 flex items-center justify-center text-[10px] font-bold flex-shrink-0">✕</span>
                                                            <span class="line-through text-gray-400">{{ $feat['label'] }}</span>
                                                        @endif
                                                    </div>
                                                    <span class="text-gray-300 hover:text-gray-500 cursor-pointer text-[11px]" title="Feature Information">ⓘ</span>
                                                </li>
                                            @endforeach
                                        </ul>
                                    </div>
                                    <div class="space-y-3 mt-auto">
                                        @auth
                                            <form action="{{ route('subscription.checkout') }}" method="POST">
                                                @csrf
                                                <input type="hidden" name="plan" value="{{ $plan->slug }}">
                                                <div class="mb-3">
                                                    <select name="billing_cycle" onchange="updateMembershipCardPrice(this)" class="w-full bg-white border border-gray-300 rounded-xl px-3 py-2 text-xs font-semibold text-gray-800 focus:outline-none focus:border-[#801b2b] shadow-2xs">
                                                        @foreach($availableCycles as $cyc)
                                                            <option value="{{ $cyc['cycle'] }}" data-amount="{{ $cyc['amount'] }}" data-period="{{ $cyc['short_period'] }}">
                                                                {{ $cyc['label'] }} — ₹{{ number_format($cyc['amount']) }}
                                                            </option>
                                                        @endforeach
                                                    </select>
                                                </div>
                                                <button type="submit" class="w-full py-3 rounded-full bg-[#801b2b] hover:bg-[#661320] text-white font-extrabold text-sm shadow-md transition-all flex items-center justify-center gap-2">
                                                    <span>Select {{ $plan->name }} Plan</span>
                                                    <span>→</span>
                                                </button>
                                            </form>
                                        @else
                                            <div class="mb-3">
                                                <select onchange="updateMembershipCardPrice(this)" class="w-full bg-white border border-gray-300 rounded-xl px-3 py-2 text-xs font-semibold text-gray-800 focus:outline-none focus:border-[#801b2b] shadow-2xs">
                                                    @foreach($availableCycles as $cyc)
                                                        <option value="{{ $cyc['cycle'] }}" data-amount="{{ $cyc['amount'] }}" data-period="{{ $cyc['short_period'] }}">
                                                            {{ $cyc['label'] }} — ₹{{ number_format($cyc['amount']) }}
                                                        </option>
                                                    @endforeach
                                                </select>
                                            </div>
                                            <a href="{{ route('register') }}" class="w-full py-3 rounded-full bg-[#801b2b] hover:bg-[#661320] text-white font-extrabold text-sm shadow-md transition-all flex items-center justify-center gap-2">
                                                <span>Select {{ $plan->name }} Plan</span>
                                                <span>→</span>
                                            </a>
                                        @endauth
                                    </div>
                                </div>
                            @endif

                        </div>
                    @empty
                        <div class="swiper-slide w-full">
                            <div class="w-full bg-white rounded-3xl p-8 text-center border border-gray-100">
                                <p class="text-gray-500 text-xs">No membership plans available.</p>
                            </div>
                        </div>
                    @endforelse

                </div>

                <!-- Pagination Dots -->
                <div class="swiper-pagination-plans"></div>
            </div>
        </div>

        <!-- Feature Comparison Matrix Section -->
        <div class="bg-white rounded-3xl p-6 sm:p-8 border border-gray-200 shadow-sm mt-12 space-y-6">
            
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div>
                    <h2 class="font-serif text-2xl font-bold text-gray-900">Feature Comparison Matrix</h2>
                    <p class="text-xs text-gray-500">Compare features across all plans and choose what's best for you.</p>
                </div>
                <a href="{{ route('register') }}" class="inline-flex items-center gap-2 border border-[#801b2b] text-[#801b2b] hover:bg-[#801b2b] hover:text-white font-bold text-xs px-5 py-2.5 rounded-full transition-all self-start sm:self-auto shadow-2xs">
                    <span>Full Plan Comparison</span>
                    <span>→</span>
                </a>
            </div>

            <div class="overflow-x-auto rounded-2xl border border-gray-100">
                <table class="w-full text-left border-collapse min-w-[640px]">
                    <thead>
                        <tr class="text-xs uppercase font-bold text-gray-700">
                            <th class="py-4 px-6 bg-gray-50 w-2/5">Features</th>
                            <th class="py-4 px-4 text-center bg-[#fdf2f2] text-[#801b2b]">
                                🎁 Free
                            </th>
                            <th class="py-4 px-4 text-center bg-[#f3f4f6] text-gray-800">
                                👑 Silver
                            </th>
                            <th class="py-4 px-4 text-center bg-[#fef8e7] text-[#b45309]">
                                👑 Gold
                            </th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 text-xs">
                        <tr class="hover:bg-gray-50/50 transition-colors">
                            <td class="py-3.5 px-6 font-semibold text-gray-800 flex items-center gap-2.5">
                                <span class="text-gray-400">👁️</span> View Profiles
                            </td>
                            <td class="py-3.5 px-4 text-center text-[#801b2b] font-bold bg-[#fdf2f2]/30">Limited</td>
                            <td class="py-3.5 px-4 text-center text-emerald-600 font-bold bg-[#f3f4f6]/30">Unlimited</td>
                            <td class="py-3.5 px-4 text-center text-emerald-600 font-bold bg-[#fef8e7]/30">Unlimited</td>
                        </tr>
                        <tr class="hover:bg-gray-50/50 transition-colors">
                            <td class="py-3.5 px-6 font-semibold text-gray-800 flex items-center gap-2.5">
                                <span class="text-gray-400">💖</span> Send Interests
                            </td>
                            <td class="py-3.5 px-4 text-center text-[#801b2b] font-bold bg-[#fdf2f2]/30">Limited</td>
                            <td class="py-3.5 px-4 text-center text-emerald-600 font-bold bg-[#f3f4f6]/30">Unlimited</td>
                            <td class="py-3.5 px-4 text-center text-emerald-600 font-bold bg-[#fef8e7]/30">Unlimited</td>
                        </tr>
                        <tr class="hover:bg-gray-50/50 transition-colors">
                            <td class="py-3.5 px-6 font-semibold text-gray-800 flex items-center gap-2.5">
                                <span class="text-gray-400">💬</span> Live Chat
                            </td>
                            <td class="py-3.5 px-4 text-center text-gray-300 font-bold bg-[#fdf2f2]/30">✕</td>
                            <td class="py-3.5 px-4 text-center text-emerald-600 font-bold bg-[#f3f4f6]/30 text-base">✓</td>
                            <td class="py-3.5 px-4 text-center text-emerald-600 font-bold bg-[#fef8e7]/30 text-base">✓</td>
                        </tr>
                        <tr class="hover:bg-gray-50/50 transition-colors">
                            <td class="py-3.5 px-6 font-semibold text-gray-800 flex items-center gap-2.5">
                                <span class="text-gray-400">📞</span> Contact Details
                            </td>
                            <td class="py-3.5 px-4 text-center text-[#801b2b] font-bold bg-[#fdf2f2]/30">✕</td>
                            <td class="py-3.5 px-4 text-center text-gray-700 font-bold bg-[#f3f4f6]/30">Limited Access</td>
                            <td class="py-3.5 px-4 text-center text-emerald-600 font-bold bg-[#fef8e7]/30">Full Access</td>
                        </tr>
                        <tr class="hover:bg-gray-50/50 transition-colors">
                            <td class="py-3.5 px-6 font-semibold text-gray-800 flex items-center gap-2.5">
                                <span class="text-gray-400">⭐</span> Priority Listing
                            </td>
                            <td class="py-3.5 px-4 text-center text-gray-300 font-bold bg-[#fdf2f2]/30">✕</td>
                            <td class="py-3.5 px-4 text-center text-gray-300 font-bold bg-[#f3f4f6]/30">✕</td>
                            <td class="py-3.5 px-4 text-center text-emerald-600 font-bold bg-[#fef8e7]/30 text-base">✓</td>
                        </tr>
                    </tbody>
                </table>
            </div>

        </div>

    </div>
</div>
@endsection

@section('scripts')
<!-- Swiper 11 JS CDN -->
<script src="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.js"></script>
<script>
    function initPlansSwiper() {
        const swiperEl = document.querySelector('.plans-swiper');
        if (!swiperEl || typeof Swiper === 'undefined') return;

        const slidesCount = swiperEl.querySelectorAll('.swiper-slide').length;
        const prevBtn = document.getElementById('planPrevBtn');
        const nextBtn = document.getElementById('planNextBtn');

        if (window.plansSwiperInstance) {
            try { window.plansSwiperInstance.destroy(true, true); } catch (e) {}
        }

        // Enable autoplay only if total cards > 3
        const isAutoplayEnabled = slidesCount > 3;

        window.plansSwiperInstance = new Swiper('.plans-swiper', {
            direction: 'horizontal',
            slidesPerView: 1,
            spaceBetween: 20,
            grabCursor: slidesCount > 1,
            observer: true,
            observeParents: true,
            watchOverflow: true,
            loop: slidesCount > 3,
            autoplay: isAutoplayEnabled ? {
                delay: 3500,
                disableOnInteraction: false,
                pauseOnMouseEnter: true,
            } : false,
            navigation: {
                nextEl: '#planNextBtn',
                prevEl: '#planPrevBtn',
            },
            pagination: {
                el: '.swiper-pagination-plans',
                clickable: true,
            },
            breakpoints: {
                640: {
                    slidesPerView: 2,
                    spaceBetween: 20,
                },
                1024: {
                    slidesPerView: 3,
                    spaceBetween: 24,
                    allowTouchMove: slidesCount > 3,
                },
            },
            on: {
                init: function () {
                    updateNavButtonsVisibility(slidesCount, prevBtn, nextBtn);
                },
                resize: function () {
                    updateNavButtonsVisibility(slidesCount, prevBtn, nextBtn);
                }
            }
        });

        updateNavButtonsVisibility(slidesCount, prevBtn, nextBtn);
    }

    function updateNavButtonsVisibility(totalSlides, prevBtn, nextBtn) {
        if (!prevBtn || !nextBtn) return;
        const isDesktop = window.innerWidth >= 1024;

        // Hide navigation buttons on desktop if total cards <= 3
        if (isDesktop && totalSlides <= 3) {
            prevBtn.style.display = 'none';
            nextBtn.style.display = 'none';
        } else if (totalSlides <= 1) {
            prevBtn.style.display = 'none';
            nextBtn.style.display = 'none';
        } else {
            prevBtn.style.display = 'flex';
            nextBtn.style.display = 'flex';
        }
    }

    function updateMembershipCardPrice(selectEl) {
        const opt = selectEl.options[selectEl.selectedIndex];
        if (!opt) return;
        const slide = selectEl.closest('.swiper-slide');
        if (!slide) return;
        const priceEl = slide.querySelector('.membership-card-price');
        const periodEl = slide.querySelector('.membership-card-period');
        const amount = parseFloat(opt.getAttribute('data-amount')) || 0;
        const period = opt.getAttribute('data-period') || 'month';
        if (priceEl) priceEl.textContent = '₹' + amount.toLocaleString();
        if (periodEl) periodEl.textContent = '/ ' + period;
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initPlansSwiper);
    } else {
        initPlansSwiper();
    }
</script>
@endsection
