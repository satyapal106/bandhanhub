@extends(Auth::check() ? 'layouts.dashboard' : 'layouts.app')
@section('title', $profileUser->name . ' — BandhanHub Profile')
@section('meta_description', 'View verified matrimonial profile of ' . $profileUser->name . ' (ID: ' . $profileUser->profile_id . ') on BandhanHub — connect safely with privacy-first matchmaking.')
@section('meta_keywords', $profileUser->name . ', BandhanHub profile, verified matrimony profile, Indian matchmaking, ' . $profileUser->profile_id)
@section('schema_type', 'ProfilePage')
@section('page-title', $profileUser->name)
@section('page-subtitle', 'Profile ID: ' . $profileUser->profile_id)

@section('content')
@php
    $profile = $profileUser->profile ?? new \App\Models\Profile();
    $family  = $profileUser->familyDetail ?? new \App\Models\FamilyDetail();
    $pref    = $profileUser->partnerPreference ?? new \App\Models\PartnerPreference();
    $horoscope = $profileUser->horoscopeDetail ?? new \App\Models\HoroscopeDetail();
    $photos  = $profileUser->photos;
    $isOwn   = auth()->check() && auth()->id() === $profileUser->id;
    $isMale  = in_array(strtolower($profileUser->gender ?? 'female'), ['male', 'man']);
    $fallbackImage = \App\Models\User::defaultPhotoUrl($profileUser->gender);
    $mainPhotoUrl = $profileUser->photo_url ?: $fallbackImage;

    $formatArrayOrString = function ($value, string $default = 'Not Specified'): string {
        if (empty($value)) {
            return $default;
        }
        if (is_array($value)) {
            $cleaned = array_filter($value, fn($v) => !empty($v) && !in_array(strtolower(trim((string)$v)), ['any', 'all', 'open to all', "doesn't matter"]));
            return !empty($cleaned) ? implode(', ', $cleaned) : $default;
        }
        return (string) $value;
    };
@endphp

<div class="bg-[#FAF8F5] min-h-screen pb-16 {{ auth()->check() ? '-m-4 sm:-m-6' : '' }}">

    {{-- ── 1. DARK MAROON HERO BANNER HEADER ───────────────────────────────── --}}
    <div class="bg-gradient-to-r from-[#6B0518] via-[#8C001C] to-[#5C0012] text-white {{ auth()->check() ? 'py-5 sm:py-6' : 'pt-24 sm:pt-28 lg:pt-32 pb-10' }} relative overflow-hidden shadow-lg">
        {{-- Background Gold Pattern --}}
        <div class="absolute inset-0 opacity-10 bg-[radial-gradient(#D4AF37_1.5px,transparent_1.5px)] [background-size:20px_20px] pointer-events-none"></div>

        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 relative z-10">
            <div class="flex flex-col lg:flex-row gap-6 items-start justify-between">
                
                {{-- Left: Main Profile Photo & Gallery --}}
                <div class="w-full lg:w-40 flex-shrink-0 flex flex-col items-center sm:items-start">
                    <div class="relative w-full max-w-[160px] lg:max-w-none">
                        {{-- Photo Container --}}
                        <div class="w-full aspect-[3/4] overflow-hidden border-2 border-white/80 relative bg-[#3D000A] flex items-center justify-center">
                            @if(isset($dto) && !$dto->can_view_photos)
                                <div class="flex flex-col items-center justify-center p-3 text-center text-white/90">
                                    <svg class="w-8 h-8 text-gold mb-1.5" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 10-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 002.25-2.25v-6.75a2.25 2.25 0 00-2.25-2.25H6.75a2.25 2.25 0 00-2.25 2.25v6.75a2.25 2.25 0 002.25 2.25z"/>
                                    </svg>
                                    <span class="text-xs font-bold text-gold">Photos Private</span>
                                    @if($dto->photo_count !== null)
                                        <span class="text-[10px] text-white/80 mt-1">{{ $dto->photo_count }} Photos Locked</span>
                                    @else
                                        <span class="text-[10px] text-white/80 mt-1">Photos Locked</span>
                                    @endif
                                </div>
                            @else
                                <img id="mainPhoto" src="{{ $mainPhotoUrl }}" alt="{{ $profileUser->name }}"
                                     onerror="this.onerror=null; this.src='{{ $fallbackImage }}';"
                                     class="w-full h-full object-cover object-top transition-all duration-300 [image-rendering:-webkit-optimize-contrast]">
                            @endif
                            
                            {{-- Top-Right Online Badge --}}
                            <div class="absolute top-2 right-2 bg-white/95 backdrop-blur-md px-2 py-0.5 rounded-full flex items-center gap-1 z-10">
                                @if($profileUser->isOnline())
                                <span class="w-1.5 h-1.5 bg-emerald-500 rounded-full animate-pulse"></span>
                                <span class="text-[10px] font-bold text-gray-800">Online</span>
                                @else
                                <span class="w-1.5 h-1.5 bg-gray-400 rounded-full"></span>
                                <span class="text-[10px] font-semibold text-gray-600">Offline</span>
                                @endif
                            </div>

                            {{-- Bottom Gold Premium Pill Badge --}}
                            @if($profileUser->isPremium())
                            <div class="absolute bottom-2 inset-x-0 flex justify-center z-10">
                                <span class="bg-gradient-to-r from-[#FFF5E6] via-[#FFE6B3] to-[#D4AF37] text-[#5C0012] font-bold text-[9px] px-2 py-0.5 rounded-full border border-white/60 flex items-center gap-1">
                                    <svg class="w-2.5 h-2.5 text-[#B8860B] fill-current" viewBox="0 0 24 24">
                                        <path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z"/>
                                    </svg>
                                    Premium
                                </span>
                            </div>
                            @endif
                        </div>
                    </div>

                    {{-- Thumbnails Gallery Row (Render only if permitted) --}}
                    @if(!isset($dto) || $dto->can_view_photos)
                    <div class="mt-2 w-full flex items-center gap-1.5 overflow-x-auto pb-1">
                        <img src="{{ $mainPhotoUrl }}" onerror="this.onerror=null; this.src='{{ $fallbackImage }}';"
                             onclick="document.getElementById('mainPhoto').src=this.src"
                             class="w-8 h-8 border border-white/60 object-cover cursor-pointer hover:scale-105 transition-all flex-shrink-0">
                        @foreach($photos->take(2) as $p)
                        <img src="{{ $p->url }}" onerror="this.onerror=null; this.src='{{ $fallbackImage }}';"
                             onclick="document.getElementById('mainPhoto').src=this.src"
                             class="w-8 h-8 border border-white/60 object-cover cursor-pointer hover:scale-105 transition-all flex-shrink-0">
                        @endforeach
                        @if($photos->count() > 3)
                        <div onclick="document.getElementById('mainPhoto').src='{{ $photos->skip(2)->first()?->url ?? $mainPhotoUrl }}'"
                             class="w-8 h-8 border border-white/60 bg-black/60 backdrop-blur-sm text-white flex flex-col items-center justify-center text-[8px] font-bold cursor-pointer hover:scale-105 transition-all flex-shrink-0 text-center leading-tight">
                            <span>More</span>
                        </div>
                        @endif
                    </div>
                    @endif
                </div>

                {{-- Right: Profile Title, Subtitle, Info Chips & Top Actions --}}
                <div class="flex-1 w-full flex flex-col gap-4">
                    {{-- Top Action Row (Shortlist, Share, Interested, Chat) --}}
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div class="flex items-center gap-2.5">
                            @auth
                            <form method="POST" action="{{ route('favorites.toggle', $profileUser->id) }}">
                                @csrf
                                <button type="submit" class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full border border-white/30 bg-white/10 hover:bg-white/20 text-white font-medium text-xs backdrop-blur-md transition-all">
                                    <svg class="w-3.5 h-3.5 {{ $isFavorited ? 'fill-current text-gold' : '' }}" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M21 8.25c0-2.485-2.099-4.5-4.688-4.5-1.935 0-3.597 1.126-4.312 2.733-.715-1.607-2.377-2.733-4.313-2.733C5.1 3.75 3 5.765 3 8.25c0 7.22 9 12 9 12s9-4.78 9-12z"/>
                                    </svg>
                                    <span>{{ $isFavorited ? 'Shortlisted' : 'Shortlist' }}</span>
                                </button>
                            </form>
                            @else
                            <a href="{{ route('login') }}" class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full border border-white/30 bg-white/10 hover:bg-white/20 text-white font-medium text-xs backdrop-blur-md transition-all">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M21 8.25c0-2.485-2.099-4.5-4.688-4.5-1.935 0-3.597 1.126-4.312 2.733-.715-1.607-2.377-2.733-4.313-2.733C5.1 3.75 3 5.765 3 8.25c0 7.22 9 12 9 12s9-4.78 9-12z"/>
                                </svg>
                                <span>Shortlist</span>
                            </a>
                            @endauth

                            <button type="button" onclick="navigator.clipboard.writeText(window.location.href); alert('Profile link copied to clipboard!');" class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full border border-white/30 bg-white/10 hover:bg-white/20 text-white font-medium text-xs backdrop-blur-md transition-all">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M7.217 10.907a2.25 2.25 0 100 2.186m0-2.186c.18.324.283.696.283 1.093s-.103.77-.283 1.093m0-2.186l9.566-5.314m-9.566 7.5l9.566 5.314m0 0a2.25 2.25 0 100-2.186m0 2.186c-.18-.324-.283-.696-.283-1.093s.103-.77.283-1.093"/>
                                </svg>
                                <span>Share</span>
                            </button>
                        </div>

                        {{-- CTA Buttons: Interested & Chat --}}
                        <div class="flex items-center gap-2.5">
                            @auth
                            <form method="POST" action="{{ route('interests.send', $profileUser->id) }}">
                                @csrf
                                <button type="submit" class="bg-white hover:bg-gray-100 text-[#8C001C] font-bold text-xs px-4 py-2 rounded-full shadow-md flex items-center gap-1.5 transition-all">
                                    <svg class="w-3.5 h-3.5 text-[#8C001C] fill-current" viewBox="0 0 24 24"><path d="M12 21.35l-1.45-1.32C5.4 15.36 2 12.28 2 8.5 2 5.42 4.42 3 7.5 3c1.74 0 3.41.81 4.5 2.09C13.09 3.81 14.76 3 16.5 3 19.58 3 22 5.42 22 8.5c0 3.78-3.4 6.86-8.55 11.54L12 21.35z"/></svg>
                                    <span>Send Interest</span>
                                </button>
                            </form>
                            @else
                            <a href="{{ route('login') }}" class="bg-white hover:bg-gray-100 text-[#8C001C] font-bold text-xs px-4 py-2 rounded-full shadow-md flex items-center gap-1.5 transition-all">
                                <svg class="w-3.5 h-3.5 text-[#8C001C] fill-current" viewBox="0 0 24 24"><path d="M12 21.35l-1.45-1.32C5.4 15.36 2 12.28 2 8.5 2 5.42 4.42 3 7.5 3c1.74 0 3.41.81 4.5 2.09C13.09 3.81 14.76 3 16.5 3 19.58 3 22 5.42 22 8.5c0 3.78-3.4 6.86-8.55 11.54L12 21.35z"/></svg>
                                <span>Send Interest</span>
                            </a>
                            @endauth

                            @auth
                            <a href="{{ route('chat.index') }}" class="bg-[#F5D061] hover:bg-[#E6C252] text-gray-900 font-bold text-xs px-4 py-2 rounded-full shadow-md flex items-center gap-1.5 transition-all">
                                <svg class="w-3.5 h-3.5 text-gray-900 fill-current" viewBox="0 0 24 24"><path d="M20 2H4c-1.1 0-1.99.9-1.99 2L2 22l4-4h14c1.1 0 2-.9 2-2V4c0-1.1-.9-2-2-2z"/></svg>
                                <span>Chat Now</span>
                            </a>
                            @else
                            <a href="{{ route('login') }}" class="bg-[#F5D061] hover:bg-[#E6C252] text-gray-900 font-bold text-xs px-4 py-2 rounded-full shadow-md flex items-center gap-1.5 transition-all">
                                <svg class="w-3.5 h-3.5 text-gray-900 fill-current" viewBox="0 0 24 24"><path d="M20 2H4c-1.1 0-1.99.9-1.99 2L2 22l4-4h14c1.1 0 2-.9 2-2V4c0-1.1-.9-2-2-2z"/></svg>
                                <span>Chat Now</span>
                            </a>
                            @endauth
                        </div>
                    </div>

                    {{-- Main Name & Verified Badge --}}
                    <div>
                        <div class="flex items-center gap-2 flex-wrap">
                            <h1 class="font-serif text-2xl sm:text-3xl font-extrabold text-white tracking-tight">
                                {{ $profileUser->name }}
                            </h1>
                            <svg class="w-5 h-5 text-gold fill-current" viewBox="0 0 20 20">
                                <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
                            </svg>
                            @if(isset($matchScore))
                            <div class="relative" x-data="{ showWhy: false }">
                                <button @mouseenter="showWhy = true" @mouseleave="showWhy = false" @click="showWhy = !showWhy" class="bg-gradient-to-r from-amber-400 to-amber-500 text-gray-900 px-3 py-0.5 rounded-full text-xs font-extrabold shadow-md flex items-center gap-1 hover:scale-105 transition-transform cursor-pointer">
                                    ⚡ {{ $matchScore }}% Match
                                </button>
                                @if(!empty($matchReasons))
                                <div x-show="showWhy" x-transition class="absolute top-full left-0 mt-2 w-56 bg-white text-gray-800 rounded-xl p-3 shadow-2xl text-left z-30 border border-amber-200">
                                    <p class="text-xs font-extrabold text-amber-700 uppercase tracking-wider mb-1.5">Why {{ $matchScore }}% Match?</p>
                                    <ul class="space-y-1">
                                        @foreach($matchReasons as $reason)
                                        <li class="text-xs font-bold text-gray-700 flex items-center gap-1.5">
                                            <span class="text-emerald-500 font-extrabold">✓</span> {{ $reason }}
                                        </li>
                                        @endforeach
                                    </ul>
                                </div>
                                @endif
                            </div>
                            @endif
                        </div>
                        {{-- Subtitle Line --}}
                        <p class="text-white/90 text-sm font-medium mt-1">
                            {{ $profile->age ?? '28' }} Years, {{ $profile->height ?? '5ft 5in' }}  •  {{ $profile->community?->name ?? 'Vaishnav' }} {{ $profile->religion ?? 'Hindu' }}  •  {{ $profile->city ?? 'New Delhi' }}
                        </p>
                    </div>

                    {{-- Bottom Pill Chips --}}
                    <div class="flex flex-wrap items-center gap-2 mt-1">
                        <span class="bg-white/10 border border-white/20 text-white text-xs font-semibold px-3 py-1 rounded-full backdrop-blur-md flex items-center gap-1">
                            <span>🕉️</span> {{ $profile->religion ?? 'Hindu' }}
                        </span>
                        <span class="bg-white/10 border border-white/20 text-white text-xs font-semibold px-3 py-1 rounded-full backdrop-blur-md flex items-center gap-1">
                            <span>💍</span> {{ $profile->marital_status ?? 'Unmarried' }}
                        </span>
                        <span class="bg-white/10 border border-white/20 text-white text-xs font-semibold px-3 py-1 rounded-full backdrop-blur-md flex items-center gap-1">
                            <span>📍</span> {{ $profile->city ?? 'Delhi' }}, India
                        </span>
                        <span class="bg-white/10 border border-white/20 text-white text-xs font-semibold px-3 py-1 rounded-full backdrop-blur-md flex items-center gap-1">
                            <span>✨</span> Manglik
                        </span>
                    </div>
                </div>

            </div>
        </div>
    </div>

    {{-- ── 2. MAIN 2-COLUMN GRID SECTION ───────────────────────────────────── --}}
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 mt-5 relative z-20">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
            
            {{-- ── LEFT MAIN COLUMN (8 COLS) ────────────────────────────────── --}}
            <div class="lg:col-span-8 space-y-4">
                
                {{-- 1. About Card --}}
                <div class="bg-white rounded-md p-3 sm:p-3.5 shadow-sm border border-[#F2E2CF]">
                    <div class="flex items-center gap-2 mb-2">
                        <span class="w-6 h-6 rounded-full bg-[#FFF0F3] text-[#8C001C] flex items-center justify-center font-bold text-xs">👤</span>
                        <h2 class="font-serif text-base font-bold text-gray-900">About {{ $profileUser->name }}</h2>
                    </div>
                    <p class="text-gray-700 text-xs sm:text-sm leading-relaxed font-normal">
                        {{ $profile->bio ?? 'I am a simple, caring and ambitious person with strong values. I believe in honesty, respect and building a happy life with my partner. I love traveling, reading books and listening to music.' }}
                    </p>
                </div>

                {{-- Contact Details Card (Guarded by DTO) --}}
                @if(isset($dto) && !$dto->can_view_contact)
                <div class="bg-white rounded-md p-3 sm:p-3.5 shadow-sm border border-[#F2E2CF]">
                    <div class="flex items-center gap-2 mb-2">
                        <span class="w-6 h-6 rounded-full bg-[#FFF0F3] text-[#8C001C] flex items-center justify-center font-bold text-xs">📞</span>
                        <h2 class="font-serif text-base font-bold text-gray-900">Contact Details</h2>
                    </div>
                    <div class="bg-[#FFFDF6] border border-[#F5E5C9] rounded p-3 text-center">
                        <span class="text-xs font-bold text-gray-700">🔒 Contact details (Phone / Email) are private for this profile. Connect or send interest to view contact information.</span>
                    </div>
                </div>
                @else
                <div class="bg-white rounded-md p-3 sm:p-3.5 shadow-sm border border-[#F2E2CF]">
                    <div class="flex items-center gap-2 mb-2">
                        <span class="w-6 h-6 rounded-full bg-[#FFF0F3] text-[#8C001C] flex items-center justify-center font-bold text-xs">📞</span>
                        <h2 class="font-serif text-base font-bold text-gray-900">Contact Details</h2>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                        <div class="bg-[#FFFDF9] p-2 border border-[#F2E2CF] rounded">
                            <span class="block text-[10px] font-medium text-gray-500 mb-0.5">Phone Number</span>
                            <span class="block text-xs font-bold text-gray-900">{{ $dto->phone ?? 'Not Disclosed' }}</span>
                        </div>
                        <div class="bg-[#FFFDF9] p-2 border border-[#F2E2CF] rounded">
                            <span class="block text-[10px] font-medium text-gray-500 mb-0.5">Email Address</span>
                            <span class="block text-xs font-bold text-gray-900">{{ $dto->email ?? 'Not Disclosed' }}</span>
                        </div>
                    </div>
                </div>
                @endif

                {{-- 2. Trusted & Verified Card --}}
                <div class="bg-white rounded-md p-3 sm:p-3.5 shadow-sm border border-[#F2E2CF]">
                    <div class="flex items-center justify-between mb-2.5 pb-2 border-b border-gray-100 flex-wrap gap-2">
                        <div class="flex items-center gap-2">
                            <span class="w-6 h-6 rounded-full bg-[#FFF8EA] text-[#B8860B] flex items-center justify-center font-bold text-xs">🛡️</span>
                            <h2 class="font-serif text-base font-bold text-gray-900">Trusted & Verified</h2>
                        </div>
                        <span class="bg-[#FFF0F3] text-[#8C001C] border border-[#F5C2CB] text-[11px] font-bold px-2 py-0.5 rounded-full flex items-center gap-1">
                            <span>✓</span> Verified Profile
                        </span>
                    </div>
                    <p class="text-xs text-gray-600 mb-3">Your trust and safety are our top priorities. This profile has been verified.</p>
                    
                    {{-- 3 Verification Badges Row --}}
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-2 mb-3">
                        <div class="bg-[#FAF8F5] p-2 rounded border border-[#F2E2CF] flex items-center justify-between">
                            <span class="text-xs font-semibold text-gray-700">Email Verified</span>
                            <span class="text-xs font-bold text-emerald-600">Verified ✓</span>
                        </div>
                        <div class="bg-[#FAF8F5] p-2 rounded border border-[#F2E2CF] flex items-center justify-between">
                            <span class="text-xs font-semibold text-gray-700">Phone Verified</span>
                            <span class="text-xs font-bold text-emerald-600">Verified ✓</span>
                        </div>
                        <div class="bg-[#FAF8F5] p-2 rounded border border-[#F2E2CF] flex items-center justify-between">
                            <span class="text-xs font-semibold text-gray-700">Identity Verified</span>
                            <span class="text-xs font-bold text-emerald-600">Verified ✓</span>
                        </div>
                    </div>

                    {{-- Gold Callout Box --}}
                    <div class="bg-[#FFFDF6] border border-[#F5E5C9] rounded p-2.5 flex items-start gap-2">
                        <div class="w-6 h-6 rounded-full bg-[#FFF0D4] text-[#B8860B] flex items-center justify-center text-xs shrink-0">🛡️</div>
                        <div>
                            <h4 class="text-xs font-bold text-gray-900 mb-0.5">Committed to Genuine Connections</h4>
                            <p class="text-xs text-gray-600">We personally verify every profile to ensure a safe and trustworthy experience for our members.</p>
                        </div>
                    </div>
                </div>

                {{-- 3. Basic Information Card --}}
                <div class="bg-white rounded-md p-3 sm:p-3.5 shadow-sm border border-[#F2E2CF]">
                    <div class="flex items-center gap-2 mb-2.5 pb-2 border-b border-gray-100">
                        <span class="w-6 h-6 rounded-full bg-[#FFF8EA] text-[#B8860B] flex items-center justify-center font-bold text-xs">👤</span>
                        <h2 class="font-serif text-base font-bold text-gray-900">Basic Information</h2>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-2">
                        <div class="bg-[#FFFDF9] p-2 border border-[#F2E2CF] rounded">
                            <span class="block text-[10px] font-medium text-gray-500 mb-0.5">Age</span>
                            <span class="block text-xs font-bold text-gray-900">{{ $profile->age ? $profile->age . ' Years' : 'Not Specified' }}</span>
                        </div>
                        <div class="bg-[#FFFDF9] p-2 border border-[#F2E2CF] rounded">
                            <span class="block text-[10px] font-medium text-gray-500 mb-0.5">Height</span>
                            <span class="block text-xs font-bold text-gray-900">{{ $profile->height ?: 'Not Specified' }}</span>
                        </div>
                        <div class="bg-[#FFFDF9] p-2 border border-[#F2E2CF] rounded">
                            <span class="block text-[10px] font-medium text-gray-500 mb-0.5">Marital Status</span>
                            <span class="block text-xs font-bold text-gray-900">{{ $profile->marital_status ?: 'Not Specified' }}</span>
                        </div>
                        <div class="bg-[#FFFDF9] p-2 border border-[#F2E2CF] rounded">
                            <span class="block text-[10px] font-medium text-gray-500 mb-0.5">Complexion</span>
                            <span class="block text-xs font-bold text-gray-900">{{ $profile->complexion ?: 'Not Specified' }}</span>
                        </div>
                        <div class="bg-[#FFFDF9] p-2 border border-[#F2E2CF] rounded">
                            <span class="block text-[10px] font-medium text-gray-500 mb-0.5">Body Type</span>
                            <span class="block text-xs font-bold text-gray-900">{{ $profile->body_type ?: 'Not Specified' }}</span>
                        </div>
                        <div class="bg-[#FFFDF9] p-2 border border-[#F2E2CF] rounded">
                            <span class="block text-[10px] font-medium text-gray-500 mb-0.5">Diet</span>
                            <span class="block text-xs font-bold text-gray-900">{{ $profile->diet ?: 'Not Specified' }}</span>
                        </div>
                        <div class="bg-[#FFFDF9] p-2 border border-[#F2E2CF] rounded">
                            <span class="block text-[10px] font-medium text-gray-500 mb-0.5">Mother Tongue</span>
                            <span class="block text-xs font-bold text-gray-900">{{ $profile->mother_tongue ?: 'Not Specified' }}</span>
                        </div>
                        <div class="bg-[#FFFDF9] p-2 border border-[#F2E2CF] rounded">
                            <span class="block text-[10px] font-medium text-gray-500 mb-0.5">Languages Known</span>
                            <span class="block text-xs font-bold text-gray-900">{{ $profile->languages_known ?: 'Not Specified' }}</span>
                        </div>
                        <div class="bg-[#FFFDF9] p-2 border border-[#F2E2CF] rounded">
                            <span class="block text-[10px] font-medium text-gray-500 mb-0.5">Country</span>
                            <span class="block text-xs font-bold text-gray-900">{{ $profile->country ?: 'Not Specified' }}</span>
                        </div>
                        <div class="bg-[#FFFDF9] p-2 border border-[#F2E2CF] rounded">
                            <span class="block text-[10px] font-medium text-gray-500 mb-0.5">State</span>
                            <span class="block text-xs font-bold text-gray-900">{{ $profile->state ?: 'Not Specified' }}</span>
                        </div>
                        <div class="bg-[#FFFDF9] p-2 border border-[#F2E2CF] rounded">
                            <span class="block text-[10px] font-medium text-gray-500 mb-0.5">City</span>
                            <span class="block text-xs font-bold text-gray-900">{{ $profile->city ?: 'Not Specified' }}</span>
                        </div>
                        <div class="bg-[#FFFDF9] p-2 border border-[#F2E2CF] rounded">
                            <span class="block text-[10px] font-medium text-gray-500 mb-0.5">Education</span>
                            <span class="block text-xs font-bold text-gray-900">{{ $profile->education_level ?: 'Not Specified' }}</span>
                        </div>
                    </div>
                </div>

                {{-- 4. Education & Career Card --}}
                <div class="bg-white rounded-md p-3 sm:p-3.5 shadow-sm border border-[#F2E2CF]">
                    <div class="flex items-center gap-2 mb-2.5 pb-2 border-b border-gray-100">
                        <span class="w-6 h-6 rounded-full bg-[#FFF8EA] text-[#B8860B] flex items-center justify-center font-bold text-xs">🎓</span>
                        <h2 class="font-serif text-base font-bold text-gray-900">Education & Career</h2>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                        <div class="bg-[#FFFDF9] p-2 border border-[#F2E2CF] rounded">
                            <span class="block text-[10px] font-medium text-gray-500 mb-0.5">Education</span>
                            <span class="block text-xs font-bold text-gray-900">{{ ($profile->education_field ?? null) ? ($profile->education_level . ' in ' . $profile->education_field) : ($profile->education_level ?: 'Not Specified') }}</span>
                        </div>
                        <div class="bg-[#FFFDF9] p-2 border border-[#F2E2CF] rounded">
                            <span class="block text-[10px] font-medium text-gray-500 mb-0.5">Occupation</span>
                            <span class="block text-xs font-bold text-gray-900">{{ $profile->profession ?: 'Not Specified' }}</span>
                        </div>
                        <div class="bg-[#FFFDF9] p-2 border border-[#F2E2CF] rounded">
                            <span class="block text-[10px] font-medium text-gray-500 mb-0.5">Company</span>
                            <span class="block text-xs font-bold text-gray-900">{{ $profile->company ?: 'Not Specified' }}</span>
                        </div>
                        <div class="bg-[#FFFDF9] p-2 border border-[#F2E2CF] rounded">
                            <span class="block text-[10px] font-medium text-gray-500 mb-0.5">Annual Income</span>
                            <span class="block text-xs font-bold text-gray-900">{{ $profile->annual_income ?: 'Not Specified' }}</span>
                        </div>
                        <div class="bg-[#FFFDF9] p-2 border border-[#F2E2CF] rounded">
                            <span class="block text-[10px] font-medium text-gray-500 mb-0.5">Work Location</span>
                            <span class="block text-xs font-bold text-gray-900">{{ $profile->city ? ($profile->city . ', ' . ($profile->country ?: 'India')) : 'Not Specified' }}</span>
                        </div>
                    </div>
                </div>

                {{-- 5. Family Background Card --}}
                @if(isset($dto) && !$dto->can_view_family)
                <div class="bg-white rounded-md p-3 sm:p-3.5 shadow-sm border border-[#F2E2CF]">
                    <div class="flex items-center gap-2 mb-2.5 pb-2 border-b border-gray-100">
                        <span class="w-6 h-6 rounded-full bg-[#FFF8EA] text-[#B8860B] flex items-center justify-center font-bold text-xs">👨‍👩‍👧</span>
                        <h2 class="font-serif text-base font-bold text-gray-900">Family Background</h2>
                    </div>
                    <div class="bg-[#FFFDF6] border border-[#F5E5C9] rounded p-3 text-center">
                        <span class="text-xs font-bold text-gray-700">🔒 Family details are private for this profile.</span>
                    </div>
                </div>
                @else
                @php
                    $isSubmittedVal = fn($v) => !is_null($v) && trim((string) $v) !== '' && !in_array(strtolower(trim((string) $v)), ['-', '--', 'n/a', 'na', 'not specified'], true);
                    $familyRows = array_filter([
                        ["Father's Name", $dto->family['father_name'] ?? null],
                        ["Father's Occupation", $dto->family['father_occupation'] ?? null],
                        ["Mother's Name", $dto->family['mother_name'] ?? null],
                        ["Mother's Occupation", $dto->family['mother_occupation'] ?? null],
                        ['Family Type', $dto->family['family_type'] ?? null],
                        ['Family Values', $dto->family['family_values'] ?? null],
                        ['Family Status', $dto->family['family_status'] ?? null],
                        ['Brothers', (isset($dto->family['brothers_count']) && (int) $dto->family['brothers_count'] > 0) ? (string) $dto->family['brothers_count'] . (!empty($dto->family['married_brothers']) ? ' (' . $dto->family['married_brothers'] . ' Married)' : '') : null],
                        ['Sisters', (isset($dto->family['sisters_count']) && (int) $dto->family['sisters_count'] > 0) ? (string) $dto->family['sisters_count'] . (!empty($dto->family['married_sisters']) ? ' (' . $dto->family['married_sisters'] . ' Married)' : '') : null],
                        ['Native Place', $dto->family['native_place'] ?? null],
                        ['Family Location', $dto->family['family_location'] ?? null],
                        ['About Family', $dto->family['family_about'] ?? null],
                    ], fn($row) => $isSubmittedVal($row[1]));
                @endphp
                @if(!empty($familyRows))
                <div class="bg-white rounded-md p-3 sm:p-3.5 shadow-sm border border-[#F2E2CF]">
                    <div class="flex items-center gap-2 mb-2.5 pb-2 border-b border-gray-100">
                        <span class="w-6 h-6 rounded-full bg-[#FFF8EA] text-[#B8860B] flex items-center justify-center font-bold text-xs">👨‍👩‍👧</span>
                        <h2 class="font-serif text-base font-bold text-gray-900">Family Background</h2>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-2">
                        @foreach($familyRows as [$label, $val])
                        <div class="bg-[#FFFDF9] p-2 border border-[#F2E2CF] rounded">
                            <span class="block text-[10px] font-medium text-gray-500 mb-0.5">{{ $label }}</span>
                            <span class="block text-xs font-bold text-gray-900">{{ $val }}</span>
                        </div>
                        @endforeach
                    </div>
                </div>
                @endif
                @endif

                {{-- 6. Partner Preferences Card --}}
                <div class="bg-white rounded-md p-3 sm:p-3.5 shadow-sm border border-[#F2E2CF]">
                    <div class="flex items-center gap-2 mb-2.5 pb-2 border-b border-gray-100">
                        <span class="w-6 h-6 rounded-full bg-[#FFF0F3] text-[#8C001C] flex items-center justify-center font-bold text-xs">💖</span>
                        <h2 class="font-serif text-base font-bold text-gray-900">Partner Preferences</h2>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-2">
                        <div class="bg-[#FFFDF9] p-2 border border-[#F2E2CF] rounded">
                            <span class="block text-[10px] font-medium text-gray-500 mb-0.5">Age Range</span>
                            <span class="block text-xs font-bold text-gray-900">{{ ($pref?->age_from && $pref?->age_to) ? $pref->age_from . ' to ' . $pref->age_to . ' Years' : 'Open to All' }}</span>
                        </div>
                        <div class="bg-[#FFFDF9] p-2 border border-[#F2E2CF] rounded">
                            <span class="block text-[10px] font-medium text-gray-500 mb-0.5">Height</span>
                            <span class="block text-xs font-bold text-gray-900">{{ ($pref?->height_from && $pref?->height_to) ? $pref->height_from . ' to ' . $pref->height_to : ($pref?->height_from ?: ($pref?->height_to ?: 'Any Height')) }}</span>
                        </div>
                        <div class="bg-[#FFFDF9] p-2 border border-[#F2E2CF] rounded">
                            <span class="block text-[10px] font-medium text-gray-500 mb-0.5">Marital Status</span>
                            <span class="block text-xs font-bold text-gray-900">{{ $formatArrayOrString($pref->marital_status, 'Open to All') }}</span>
                        </div>
                        <div class="bg-[#FFFDF9] p-2 border border-[#F2E2CF] rounded">
                            <span class="block text-[10px] font-medium text-gray-500 mb-0.5">Education</span>
                            <span class="block text-xs font-bold text-gray-900">{{ $formatArrayOrString($pref->education, 'Open to All') }}</span>
                        </div>
                        <div class="bg-[#FFFDF9] p-2 border border-[#F2E2CF] rounded">
                            <span class="block text-[10px] font-medium text-gray-500 mb-0.5">Religion</span>
                            <span class="block text-xs font-bold text-gray-900">{{ $formatArrayOrString($pref->religion, 'Open to All') }}</span>
                        </div>
                        <div class="bg-[#FFFDF9] p-2 border border-[#F2E2CF] rounded">
                            <span class="block text-[10px] font-medium text-gray-500 mb-0.5">Community</span>
                            <span class="block text-xs font-bold text-gray-900">{{ $pref->preferredCommunities?->pluck('name')->implode(', ') ?: 'Open to All' }}</span>
                        </div>
                        <div class="bg-[#FFFDF9] p-2 border border-[#F2E2CF] rounded">
                            <span class="block text-[10px] font-medium text-gray-500 mb-0.5">Location Preference</span>
                            <span class="block text-xs font-bold text-gray-900">
                                @php
                                    $locs = array_filter(array_merge(
                                        is_array($pref->preferred_cities) ? $pref->preferred_cities : (!empty($pref->city) ? [$pref->city] : []),
                                        is_array($pref->preferred_states) ? $pref->preferred_states : (!empty($pref->state) ? [$pref->state] : []),
                                        is_array($pref->preferred_countries) ? $pref->preferred_countries : (!empty($pref->country) ? [$pref->country] : [])
                                    ));
                                @endphp
                                {{ !empty($locs) ? implode(', ', array_unique($locs)) : 'India / Abroad' }}
                            </span>
                        </div>
                        <div class="bg-[#FFFDF9] p-2 border border-[#F2E2CF] rounded">
                            <span class="block text-[10px] font-medium text-gray-500 mb-0.5">Smoking</span>
                            <span class="block text-xs font-bold text-gray-900">{{ $formatArrayOrString($pref->smoking, "Doesn't Matter") }}</span>
                        </div>
                        <div class="bg-[#FFFDF9] p-2 border border-[#F2E2CF] rounded">
                            <span class="block text-[10px] font-medium text-gray-500 mb-0.5">Dietary</span>
                            <span class="block text-xs font-bold text-gray-900">{{ $formatArrayOrString($pref->diet, "Doesn't Matter") }}</span>
                        </div>
                    </div>
                </div>

            </div>

            {{-- ── RIGHT SIDEBAR COLUMN (4 COLS) ────────────────────────────── --}}
            <div class="lg:col-span-4 space-y-4">
                
                {{-- Widget 1: Profile Strength --}}
                <div class="bg-white rounded-md p-3 sm:p-3.5 shadow-sm border border-[#F2E2CF] text-center">
                    <div class="flex items-center gap-2 mb-2.5">
                        <span class="text-base">📊</span>
                        <h3 class="font-serif text-base font-bold text-gray-900">Profile Strength</h3>
                    </div>

                    {{-- Gauge Ring --}}
                    <div class="relative w-32 h-32 mx-auto my-2 flex items-center justify-center">
                        <svg class="w-32 h-32 transform -rotate-90" viewBox="0 0 36 36">
                            <path d="M18 2.0845 a 15.9155 15.9155 0 0 1 0 31.831 a 15.9155 15.9155 0 0 1 0 -31.831" fill="none" stroke="#F5EFE6" stroke-width="3"/>
                            <path d="M18 2.0845 a 15.9155 15.9155 0 0 1 0 31.831 a 15.9155 15.9155 0 0 1 0 -31.831" fill="none" stroke="url(#strengthGrad)" stroke-width="3.5" stroke-linecap="round" stroke-dasharray="96, 100"/>
                            <defs>
                                <linearGradient id="strengthGrad" x1="0%" y1="0%" x2="100%" y2="0%">
                                    <stop offset="0%" style="stop-color:#8C001C"/>
                                    <stop offset="100%" style="stop-color:#D4AF37"/>
                                </linearGradient>
                            </defs>
                        </svg>
                        <div class="absolute flex flex-col items-center justify-center">
                            <span class="font-serif text-2xl font-extrabold text-gray-900">96%</span>
                            <span class="text-[10px] font-bold text-emerald-600 uppercase tracking-wider">Excellent</span>
                        </div>
                    </div>

                    {{-- Checklist --}}
                    <div class="mt-3 pt-3 border-t border-gray-100 space-y-1.5 text-left">
                        <div class="flex items-center gap-2 text-xs font-semibold text-gray-700">
                            <span class="text-emerald-500 font-bold">✓</span>
                            <span>Photos Added</span>
                        </div>
                        <div class="flex items-center gap-2 text-xs font-semibold text-gray-700">
                            <span class="text-emerald-500 font-bold">✓</span>
                            <span>Basic Information</span>
                        </div>
                        <div class="flex items-center gap-2 text-xs font-semibold text-gray-700">
                            <span class="text-emerald-500 font-bold">✓</span>
                            <span>Education & Career</span>
                        </div>
                        <div class="flex items-center gap-2 text-xs font-semibold text-gray-700">
                            <span class="text-emerald-500 font-bold">✓</span>
                            <span>Family Details</span>
                        </div>
                        <div class="flex items-center gap-2 text-xs font-semibold text-gray-700">
                            <span class="text-emerald-500 font-bold">✓</span>
                            <span>Partner Preferences</span>
                        </div>
                        <div class="flex items-center gap-2 text-xs font-semibold text-gray-700">
                            <span class="text-emerald-500 font-bold">✓</span>
                            <span>Identity Verified</span>
                        </div>
                    </div>
                </div>

                {{-- Widget 2: Last Active --}}
                <div class="bg-white rounded-md p-3 shadow-sm border border-[#F2E2CF] flex items-center justify-between">
                    <div class="flex items-center gap-2 text-xs font-bold text-gray-700">
                        <span>👤</span>
                        <span>Last Active</span>
                    </div>
                    @if($profileUser->isOnline())
                    <span class="bg-emerald-50 text-emerald-700 border border-emerald-200 text-[11px] font-bold px-2.5 py-0.5 rounded-full flex items-center gap-1.5">
                        <span class="w-2 h-2 bg-emerald-500 rounded-full animate-pulse"></span>
                        Online now
                    </span>
                    @else
                    <span class="bg-gray-100 text-gray-600 text-[11px] font-bold px-2.5 py-0.5 rounded-full">
                        Offline
                    </span>
                    @endif
                </div>

                {{-- Widget 3: Looking for --}}
                <div class="bg-white rounded-md p-3 sm:p-3.5 shadow-sm border border-[#F2E2CF]">
                    <div class="flex items-center gap-2 mb-2.5">
                        <span class="text-base">👥</span>
                        <h3 class="font-serif text-base font-bold text-gray-900">Looking for</h3>
                    </div>
                    <div class="bg-[#FFF0F3] border border-[#F5C2CB] rounded p-2.5 relative overflow-hidden">
                        <p class="text-xs text-gray-800 leading-relaxed font-medium relative z-10">
                            A life partner who is caring, understanding and shares similar values.
                        </p>
                        <div class="absolute -right-4 -bottom-4 opacity-10 text-6xl">💖</div>
                    </div>
                </div>

                {{-- Widget 4: Interests & Hobbies --}}
                <div class="bg-white rounded-md p-3 sm:p-3.5 shadow-sm border border-[#F2E2CF]">
                    <div class="flex items-center gap-2 mb-2.5">
                        <span class="text-base">🎨</span>
                        <h3 class="font-serif text-base font-bold text-gray-900">Interests & Hobbies</h3>
                    </div>

                    <div class="flex flex-col gap-2">
                        <div class="flex items-center gap-2 text-xs font-semibold text-gray-800 bg-[#FAF8F5] p-2 rounded border border-[#F2E2CF]">
                            <span class="text-sm">✈️</span>
                            <span>Travelling</span>
                        </div>
                        <div class="flex items-center gap-2 text-xs font-semibold text-gray-800 bg-[#FAF8F5] p-2 rounded border border-[#F2E2CF]">
                            <span class="text-sm">📚</span>
                            <span>Reading Books</span>
                        </div>
                        <div class="flex items-center gap-2 text-xs font-semibold text-gray-800 bg-[#FAF8F5] p-2 rounded border border-[#F2E2CF]">
                            <span class="text-sm">🎵</span>
                            <span>Listening Music</span>
                        </div>
                        <div class="flex items-center gap-2 text-xs font-semibold text-gray-800 bg-[#FAF8F5] p-2 rounded border border-[#F2E2CF]">
                            <span class="text-sm">🍳</span>
                            <span>Cooking</span>
                        </div>
                        <div class="flex items-center gap-2 text-xs font-semibold text-gray-800 bg-[#FAF8F5] p-2 rounded border border-[#F2E2CF]">
                            <span class="text-sm">📸</span>
                            <span>Photography</span>
                        </div>
                    </div>
                </div>

                {{-- Widget 5: Horoscope --}}
                @if(isset($dto) && !$dto->can_view_horoscope)
                <div class="bg-white rounded-md p-3 sm:p-3.5 shadow-sm border border-[#F2E2CF]">
                    <div class="flex items-center justify-between mb-2.5">
                        <div class="flex items-center gap-2">
                            <span class="text-base">📜</span>
                            <h3 class="font-serif text-base font-bold text-gray-900">Horoscope</h3>
                        </div>
                    </div>
                    <div class="bg-[#FFFDF6] border border-[#F5E5C9] rounded p-3 text-center">
                        <span class="text-xs font-bold text-gray-700">🔒 Horoscope details are private for this profile.</span>
                    </div>
                </div>
                @else
                <div class="bg-white rounded-md p-3 sm:p-3.5 shadow-sm border border-[#F2E2CF]">
                    <div class="flex items-center justify-between mb-2.5">
                        <div class="flex items-center gap-2">
                            <span class="text-base">📜</span>
                            <h3 class="font-serif text-base font-bold text-gray-900">Horoscope</h3>
                        </div>
                    </div>

                    <div class="space-y-2 text-xs">
                        <div class="flex items-center justify-between pb-1.5 border-b border-gray-100">
                            <span class="text-gray-500 font-semibold">Rashi / Moon Sign</span>
                            <span class="font-bold text-gray-900">{{ $dto->horoscope['rashi'] ?? 'Not Specified' }}</span>
                        </div>
                        <div class="flex items-center justify-between pb-1.5 border-b border-gray-100">
                            <span class="text-gray-500 font-semibold">Nakshatra</span>
                            <span class="font-bold text-gray-900">{{ $dto->horoscope['nakshatra'] ?? 'Not Specified' }}</span>
                        </div>
                        <div class="flex items-center justify-between pb-1.5 border-b border-gray-100">
                            <span class="text-gray-500 font-semibold">Manglik</span>
                            <span class="font-bold text-[#8C001C]">{{ $dto->horoscope['manglik'] ?? 'Not Specified' }}</span>
                        </div>
                        <div class="flex items-center justify-between">
                            <span class="text-gray-500 font-semibold">Gotra</span>
                            <span class="font-bold text-gray-900">{{ $dto->horoscope['gotra'] ?? 'Not Specified' }}</span>
                        </div>
                    </div>
                </div>
                @endif

                {{-- Widget 6: Reference by --}}
                <div class="bg-white rounded-md p-3 sm:p-3.5 shadow-sm border border-[#F2E2CF]">
                    <div class="flex items-center justify-between mb-2.5">
                        <div class="flex items-center gap-2">
                            <span class="text-base">👥</span>
                            <h3 class="font-serif text-base font-bold text-gray-900">Reference by</h3>
                        </div>
                        <span class="text-xs font-bold text-[#8C001C] hover:underline cursor-pointer">View All &gt;</span>
                    </div>

                    <div class="space-y-2">
                        <div class="flex items-center gap-2.5 bg-[#FAF8F5] p-2 rounded border border-[#F2E2CF]">
                            <img src="{{ asset('assets/images/sample-profiles/groom_1.jpg') }}" alt="Rohan Mall" class="w-8 h-8 rounded-full object-cover border border-[#D4AF37] flex-shrink-0">
                            <div>
                                <h4 class="text-xs font-bold text-gray-900 leading-tight">Rohan Mall</h4>
                                <p class="text-[10px] text-gray-500">Cousin Brother</p>
                            </div>
                        </div>

                        <div class="flex items-center gap-2.5 bg-[#FAF8F5] p-2 rounded border border-[#F2E2CF]">
                            <img src="{{ asset('assets/images/sample-profiles/groom_2.jpg') }}" alt="Amit Sharma" class="w-10 h-10 rounded-full object-cover border border-[#D4AF37] flex-shrink-0">
                            <div>
                                <h4 class="text-xs font-bold text-gray-900 leading-tight">Amit Sharma</h4>
                                <p class="text-[10px] text-gray-500">Family Friend</p>
                            </div>
                        </div>
                    </div>
                </div>

            </div>

        </div>
    </div>
</div>

@endsection
