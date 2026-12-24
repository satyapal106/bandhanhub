@php
    $p = $cardUser->profile;
    $ageVal = $p?->age ?? ($cardUser->gender === 'male' ? '28' : '25');
    $rawHeight = trim((string) ($p?->height ?? ($cardUser->gender === 'male' ? "5'10\"" : "5'4\"")));
    if (preg_match('/^(\d+)\s*ft\s*(\d+)\s*in/i', $rawHeight, $hm)) {
        $heightVal = $hm[1] . "'" . $hm[2] . '"';
    } else {
        $heightVal = $rawHeight !== '' ? $rawHeight : ($cardUser->gender === 'male' ? "5'10\"" : "5'4\"");
    }
    $educationVal = trim((string) ($p?->education_level ?: 'Graduate'));
    $cityVal = trim((string) ($p?->city ?: 'India'));
    $professionVal = trim((string) ($p?->profession ?: ($p?->job_title ?: 'Professional')));

    $isPremiumCard = $cardUser->isPremium() || (bool) ($p?->is_premium ?? false) || (bool) ($cardUser->is_featured ?? false);
    $isVerifiedCard = (bool) ($cardUser->is_verified_profile ?? false);
    $isFavorited = auth()->check() && auth()->user()->hasFavorited($cardUser->id);
    $shouldReveal = $useReveal ?? true;
@endphp

<div class="profile-card group bg-white rounded-2xl p-3 border border-[#EAD9D0] shadow-[0_4px_18px_-4px_rgba(122,19,43,0.08)] hover:shadow-[0_14px_30px_-8px_rgba(122,19,43,0.18)] hover:-translate-y-1 transition-all duration-300 flex flex-col justify-between {{ $shouldReveal ? 'section-reveal' : '' }}" @if($shouldReveal) style="transition-delay: {{ min(($index ?? 0) * 0.06, 0.42) }}s" @endif>
    <div>
        {{-- Inner Framed Photo --}}
        <div class="relative rounded-xl overflow-hidden bg-[#F5ECE6] h-52 sm:h-56">
            <a href="{{ route('profile.show', $cardUser->public_id ?? $cardUser->id) }}" class="block w-full h-full">
                <img src="{{ $cardUser->cardPhotoUrl() }}"
                     alt="{{ $cardUser->name }}"
                     class="w-full h-full object-cover object-top group-hover:scale-105 transition-transform duration-500"
                     loading="lazy"
                     onerror="this.onerror=null; this.src='{{ \App\Models\User::defaultPhotoUrl($cardUser->gender) }}';" />
            </a>

            {{-- Top-Left Status Badge (Premium / Verified / Active) --}}
            <div class="absolute top-2.5 left-2.5 z-10">
                @if($isPremiumCard)
                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-bold tracking-wide text-white bg-gradient-to-r from-[#8E1231] to-[#B51D44] shadow-md border border-white/25">
                    <svg class="w-3 h-3 fill-current" viewBox="0 0 24 24">
                        <path d="M5 16L3 5l5.5 5L12 4l3.5 6L21 5l-2 11H5zm14 3c0 .6-.4 1-1 1H6c-.6 0-1-.4-1-1v-1h14v1z"/>
                    </svg>
                    <span>Premium</span>
                </span>
                @elseif($isVerifiedCard)
                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-bold tracking-wide text-white bg-[#1E88E5] shadow-md border border-white/25">
                    <svg class="w-3 h-3 fill-current" viewBox="0 0 20 20">
                        <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
                    </svg>
                    <span>Verified</span>
                </span>
                @else
                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-bold tracking-wide text-white bg-[#239B56] shadow-md border border-white/25">
                    <svg class="w-3 h-3" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                    </svg>
                    <span>Active</span>
                </span>
                @endif
            </div>

            {{-- Top-Right Circular Favorite Button --}}
            <div class="absolute top-2.5 right-2.5 z-10">
                @if(auth()->check())
                <form action="{{ route('favorites.toggle', $cardUser->id) }}" method="POST" class="inline">
                    @csrf
                    <button type="submit" aria-label="Favorite"
                            class="w-8 h-8 rounded-full backdrop-blur-sm border flex items-center justify-center transition-all {{ $isFavorited ? 'bg-[#8E1231] border-[#8E1231] text-white' : 'bg-black/35 border-white/45 text-white hover:bg-[#8E1231] hover:border-[#8E1231]' }}">
                        <svg class="w-4 h-4 {{ $isFavorited ? 'fill-current' : '' }}" fill="{{ $isFavorited ? 'currentColor' : 'none' }}" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M21 8.25c0-2.485-2.099-4.5-4.688-4.5-1.935 0-3.597 1.126-4.312 2.733-.715-1.607-2.377-2.733-4.313-2.733C5.1 3.75 3 5.765 3 8.25c0 7.22 9 12 9 12s9-4.78 9-12z"/>
                        </svg>
                    </button>
                </form>
                @else
                <a href="{{ route('login') }}" aria-label="Login to Save Favorite" title="Login to save profile"
                   class="w-8 h-8 rounded-full bg-black/35 backdrop-blur-sm border border-white/45 flex items-center justify-center text-white hover:bg-[#8E1231] hover:border-[#8E1231] transition-all">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M21 8.25c0-2.485-2.099-4.5-4.688-4.5-1.935 0-3.597 1.126-4.312 2.733-.715-1.607-2.377-2.733-4.313-2.733C5.1 3.75 3 5.765 3 8.25c0 7.22 9 12 9 12s9-4.78 9-12z"/>
                    </svg>
                </a>
                @endif
            </div>

            {{-- Subtle Match % pill for logged-in personalized recommendations --}}
            @if(isset($cardUser->match_percentage))
            <div class="absolute bottom-2 left-2.5 z-10">
                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold bg-black/55 backdrop-blur-sm text-amber-300 border border-white/15">
                    ⚡ {{ $cardUser->match_percentage }}% Match
                </span>
            </div>
            @endif
        </div>

        {{-- Profile Details --}}
        <div class="pt-3 px-0.5 text-left">
            <a href="{{ route('profile.show', $cardUser->public_id ?? $cardUser->id) }}" class="block">
                <h3 class="font-serif text-[19px] leading-snug font-bold text-[#7A132B] hover:text-[#A31639] truncate transition-colors">
                    {{ $cardUser->name }}
                </h3>
            </a>

            {{-- Age | Height | Education --}}
            <div class="flex items-center gap-1.5 text-[12.5px] text-[#3B3230] font-medium mt-1 truncate">
                <span class="flex-shrink-0">{{ $ageVal }} yrs</span>
                <span class="text-[#C7B8B2] flex-shrink-0">|</span>
                <span class="flex-shrink-0">{{ $heightVal }}</span>
                <span class="text-[#C7B8B2] flex-shrink-0">|</span>
                <span class="truncate">{{ $educationVal }}</span>
            </div>

            {{-- City --}}
            <div class="flex items-center gap-1.5 text-[12.5px] text-[#554A48] mt-2">
                <svg class="w-3.5 h-3.5 text-[#7D6E6B] flex-shrink-0" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 10.5a3 3 0 11-6 0 3 3 0 016 0z"/>
                    <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 10.5c0 7.142-7.5 11.25-7.5 11.25S4.5 17.642 4.5 10.5a7.5 7.5 0 1115 0z"/>
                </svg>
                <span class="truncate">{{ $cityVal }}</span>
            </div>

            {{-- Profession --}}
            <div class="flex items-center gap-1.5 text-[12.5px] text-[#554A48] mt-1 mb-3.5">
                <svg class="w-3.5 h-3.5 text-[#7D6E6B] flex-shrink-0" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M20.25 14.15v4.25c0 1.094-.787 2.036-1.872 2.18-2.087.277-4.216.42-6.378.42s-4.291-.143-6.378-.42c-1.085-.144-1.872-1.086-1.872-2.18v-4.25m16.5 0a2.18 2.18 0 00.75-1.661V8.706c0-1.081-.768-2.015-1.837-2.175a48.114 48.114 0 00-3.413-.387m4.5 8.006c-.194.165-.42.295-.673.38A23.978 23.978 0 0112 15.75c-2.648 0-5.195-.429-7.577-1.22a2.016 2.016 0 01-.673-.38m0 0A2.18 2.18 0 013 12.489V8.706c0-1.081.768-2.015 1.837-2.175a48.111 48.111 0 013.413-.387m7.5 0V5.25A2.25 2.25 0 0013.5 3h-3a2.25 2.25 0 00-2.25 2.25v.894m7.5 0a48.667 48.667 0 00-7.5 0"/>
                </svg>
                <span class="truncate">{{ $professionVal }}</span>
            </div>
        </div>
    </div>

    {{-- Bottom Dual Action Buttons --}}
    <div class="grid grid-cols-2 gap-2.5 pt-0.5 px-0.5">
        <a href="{{ route('profile.show', $cardUser->public_id ?? $cardUser->id) }}"
           class="py-2 px-2 rounded-lg bg-gradient-to-r from-[#8E1231] to-[#6B061D] hover:from-[#A8163A] hover:to-[#7E0823] text-white font-semibold text-xs text-center shadow-sm transition-all flex items-center justify-center whitespace-nowrap">
            View Profile
        </a>

        @if(auth()->check())
        <form action="{{ route('interests.send', $cardUser->id) }}" method="POST" class="contents">
            @csrf
            <button type="submit"
                    class="py-2 px-2 rounded-lg bg-white hover:bg-[#FFF5F7] text-[#6B061D] border border-[#DFC9CC] hover:border-[#8E1231] font-semibold text-xs text-center transition-all flex items-center justify-center gap-1 whitespace-nowrap">
                <svg class="w-3.5 h-3.5 text-[#7A132B] flex-shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M21 8.25c0-2.485-2.099-4.5-4.688-4.5-1.935 0-3.597 1.126-4.312 2.733-.715-1.607-2.377-2.733-4.313-2.733C5.1 3.75 3 5.765 3 8.25c0 7.22 9 12 9 12s9-4.78 9-12z"/>
                </svg>
                <span>Send Interest</span>
            </button>
        </form>
        @else
        <a href="{{ route('register') }}"
           class="py-2 px-2 rounded-lg bg-white hover:bg-[#FFF5F7] text-[#6B061D] border border-[#DFC9CC] hover:border-[#8E1231] font-semibold text-xs text-center transition-all flex items-center justify-center gap-1 whitespace-nowrap">
            <svg class="w-3.5 h-3.5 text-[#7A132B] flex-shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M21 8.25c0-2.485-2.099-4.5-4.688-4.5-1.935 0-3.597 1.126-4.312 2.733-.715-1.607-2.377-2.733-4.313-2.733C5.1 3.75 3 5.765 3 8.25c0 7.22 9 12 9 12s9-4.78 9-12z"/>
            </svg>
            <span>Send Interest</span>
        </a>
        @endif
    </div>
</div>
