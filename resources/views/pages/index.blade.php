@extends('layouts.app')

@section('title', 'BandhanHub - Trusted Indian Matrimony & Matchmaking')
@section('meta_description', 'Find your compatible life partner on BandhanHub by Sai Group. Browse verified Indian matrimonial profiles with privacy controls and secure chat.')
@section('meta_keywords', 'BandhanHub, Indian matrimony, verified brides and grooms, matchmaking platform India, Hindu matrimony, Muslim matrimony, Sikh matrimony, Sai Group')

@section('content')
    <!-- 2. HERO SECTION -->
    <section id="home" class="relative min-h-[560px] sm:min-h-[620px] lg:min-h-[700px] w-full overflow-hidden bg-[#1A0307] flex items-center">
        {{-- High-Resolution Banner Image & Opacity Overlays --}}
        <div class="absolute inset-0 z-0">
            <picture>
                @if(!empty($hero['mobile_image']))
                    <source media="(max-width: 640px)" srcset="{{ asset($hero['mobile_image']) }}">
                @endif
                <img src="{{ asset($hero['desktop_image'] ?? 'assets/images/bandhan_hero_perfect.png') }}"
                    alt="Royal Indian Wedding Couple Banner"
                    class="w-full h-full object-cover object-right sm:object-center lg:object-right transition-transform duration-[10s] hover:scale-105"
                    style="object-position: {{ $hero['object_position']['x'] ?? 75 }}% {{ $hero['object_position']['y'] ?? 35 }}%;"
                    loading="eager" />
            </picture>
            
            <!-- Dark Maroon Gradient Overlay on Left Side for Readability -->
            <div class="absolute inset-0 bg-gradient-to-r from-[#1C0207] via-[#2A040B]/90 sm:via-[#2A040B]/80 to-transparent z-10 pointer-events-none"></div>
            <div class="absolute inset-0 bg-gradient-to-t from-[#1C0207] via-transparent to-black/30 z-10 pointer-events-none"></div>

            <!-- Falling Petals / Floating Glow Pattern -->
            <div class="hero-pattern absolute inset-0 opacity-20 pointer-events-none z-10"></div>
        </div>

        <!-- Hero Content Container (Left Aligned Text & CTA) -->
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 relative z-20 w-full pt-16 pb-28 lg:pt-20 lg:pb-36">
            <div class="max-w-xl lg:max-w-2xl">
                


                <!-- Main Heading -->
                <h1 class="font-serif text-3xl sm:text-4xl lg:text-[48px] font-bold text-white leading-[1.25] sm:leading-[1.2] lg:leading-[60px] mb-4 tracking-tight">
                    Find Your <br>
                    <span class="text-[#E6C665] font-serif inline-flex items-center gap-3">
                        Perfect Life
                        <svg class="w-8 h-8 text-[#E6C665] inline-block filter drop-shadow" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M21 8.25c0-2.485-2.099-4.5-4.688-4.5-1.935 0-3.597 1.126-4.312 2.733-.715-1.607-2.377-2.733-4.313-2.733C5.1 3.75 3 5.765 3 8.25c0 7.22 9 12 9 12s9-4.78 9-12z"/>
                        </svg>
                    </span> <br>
                    Partner
                </h1>

                <!-- Subtitle -->
                <p class="text-white/80 text-sm sm:text-base max-w-lg mb-7 leading-relaxed font-medium">
                    Trusted by millions to help you find a compatible match for a beautiful future together.
                </p>

                <!-- Primary Action Button (Register Now) -->
                <div class="flex flex-col sm:flex-row items-start sm:items-center gap-4">
                    <a href="{{ route('register') }}"
                        class="inline-flex items-center gap-3.5 bg-gradient-to-r from-[#C90E36] via-[#B0072B] to-[#7E001B] text-white font-bold px-6 py-3.5 rounded-full shadow-xl hover:shadow-2xl hover:scale-[1.02] transition-all duration-300 group border border-white/20">
                        <span class="w-8 h-8 rounded-full bg-white/20 flex items-center justify-center text-white flex-shrink-0">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.501 20.118a7.5 7.5 0 0114.998 0"/>
                            </svg>
                        </span>
                        <span class="text-sm sm:text-base tracking-wide">Register Now</span>
                        <span class="w-8 h-8 rounded-full bg-white text-[#B0072B] flex items-center justify-center flex-shrink-0 group-hover:translate-x-1 transition-transform shadow-sm">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5L21 12m0 0l-7.5 7.5M21 12H3"/>
                            </svg>
                        </span>
                    </a>
                </div>

                <!-- Already a Member? Login -->
                <div class="mt-4 flex items-center gap-2 text-xs sm:text-sm text-white/75 font-medium pl-2">
                    <svg class="w-4 h-4 text-white/60" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0013.5 3h-6a2.25 2.25 0 00-2.25 2.25v13.5A2.25 2.25 0 007.5 21h6a2.25 2.25 0 002.25-2.25V15M12 9l-3 3m0 0l3 3m-3-3h12.75"/>
                    </svg>
                    <span>Already a member?</span>
                    <a href="{{ route('login') }}" class="text-[#E6C665] font-bold hover:underline">Login</a>
                </div>



            </div>
        </div>
    </section>

    <!-- 3. ADVANCED SEARCH FORM (FLOATING CARD MATCHING MOCKUP) -->
    <section id="search" class="relative z-30 -mt-16 lg:-mt-20">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="bg-gradient-to-b from-white via-[#FFFDF9] to-[#FFF9F2] rounded-xl p-6 sm:p-8 lg:p-9 shadow-md border border-[#F2E2CF] relative overflow-hidden backdrop-blur-xl">
                
                <!-- Card Sub-header -->
                <div class="text-center mb-6">
                    <div class="inline-flex items-center justify-center gap-3 text-base sm:text-xl lg:text-2xl font-serif font-semibold text-gray-800">
                        <span class="w-10 sm:w-16 h-[2px] bg-gradient-to-r from-transparent to-[#D4AF37]"></span>
                        <svg class="w-5 h-5 text-[#D4AF37] fill-current filter drop-shadow-sm shrink-0" viewBox="0 0 24 24">
                            <path d="M12 21.35l-1.45-1.32C5.4 15.36 2 12.28 2 8.5 2 5.42 4.42 3 7.5 3c1.74 0 3.41.81 4.5 2.09C13.09 3.81 14.76 3 16.5 3 19.58 3 22 5.42 22 8.5c0 3.78-3.4 6.86-8.55 11.54L12 21.35z"/>
                        </svg>
                        <span class="tracking-wide text-gray-900 font-bold">Find Your <span class="text-[#8C001C] font-serif font-extrabold">Perfect Life Partner</span></span>
                        <svg class="w-5 h-5 text-[#D4AF37] fill-current filter drop-shadow-sm shrink-0" viewBox="0 0 24 24">
                            <path d="M12 21.35l-1.45-1.32C5.4 15.36 2 12.28 2 8.5 2 5.42 4.42 3 7.5 3c1.74 0 3.41.81 4.5 2.09C13.09 3.81 14.76 3 16.5 3 19.58 3 22 5.42 22 8.5c0 3.78-3.4 6.86-8.55 11.54L12 21.35z"/>
                        </svg>
                        <span class="w-10 sm:w-16 h-[2px] bg-gradient-to-l from-transparent to-[#D4AF37]"></span>
                    </div>
                </div>

                <!-- Form Fields Grid -->
                <form method="GET" action="{{ route('search') }}" id="homepageSearchForm" toolname="search_matrimony_profiles" tooldescription="Search verified BandhanHub matrimonial profiles by gender, age range, religion, and community." class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-4 items-end">
                    
                    {{-- Looking For --}}
                    <div class="lg:col-span-3 sm:col-span-1">
                        <label class="block text-[11px] font-extrabold text-gray-700 mb-1.5 uppercase tracking-wider">Looking For</label>
                        <div class="relative flex items-center bg-white border border-[#EADBCE] hover:border-[#8C001C]/50 rounded-xl shadow-sm transition-all duration-300 focus-within:ring-2 focus-within:ring-[#8C001C]/15 focus-within:border-[#8C001C]">
                            <span class="pl-3.5 flex items-center pointer-events-none text-[#8C001C]">
                                <span class="w-7 h-7 rounded-lg bg-[#FFF0F3] flex items-center justify-center">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.501 20.118a7.5 7.5 0 0114.998 0"/>
                                    </svg>
                                </span>
                            </span>
                            <select name="looking_for" toolparamdescription="Gender of partner to search for (female or male)." style="background-image: none !important;"
                                class="search-input w-full pl-3 pr-9 py-3 bg-transparent text-sm font-bold text-gray-800 focus:outline-none appearance-none cursor-pointer">
                                <option value="female">Female</option>
                                <option value="male">Male</option>
                            </select>
                            <span class="absolute right-3 pointer-events-none text-gray-500 flex items-center justify-center">
                                <svg class="w-4 h-4 text-gray-500" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 8.25l-7.5 7.5-7.5-7.5"/></svg>
                            </span>
                        </div>
                    </div>

                    {{-- Age From --}}
                    <div class="lg:col-span-2 sm:col-span-1">
                        <label class="block text-[11px] font-extrabold text-gray-700 mb-1.5 uppercase tracking-wider">Age From</label>
                        <div class="relative flex items-center bg-white border border-[#EADBCE] hover:border-[#8C001C]/50 rounded-xl shadow-sm transition-all duration-300 focus-within:ring-2 focus-within:ring-[#8C001C]/15 focus-within:border-[#8C001C]">
                            <span class="pl-3.5 flex items-center pointer-events-none text-[#B8860B]">
                                <span class="w-7 h-7 rounded-lg bg-[#FFF8EA] flex items-center justify-center">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 012.25-2.25h13.5A2.25 2.25 0 0121 7.5v11.25m-18 0A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75m-18 0v-7.5A2.25 2.25 0 015.25 9h13.5A2.25 2.25 0 0121 11.25v7.5"/>
                                    </svg>
                                </span>
                            </span>
                            <select name="age_from" toolparamdescription="Minimum partner age in years (18 to 60)." style="background-image: none !important;"
                                class="search-input w-full pl-3 pr-9 py-3 bg-transparent text-sm font-bold text-gray-800 focus:outline-none appearance-none cursor-pointer">
                                @foreach(range(18, 60) as $a)
                                <option value="{{ $a }}" {{ $a == 21 ? 'selected' : '' }}>{{ $a }} Years</option>
                                @endforeach
                            </select>
                            <span class="absolute right-3 pointer-events-none text-gray-500 flex items-center justify-center">
                                <svg class="w-4 h-4 text-gray-500" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 8.25l-7.5 7.5-7.5-7.5"/></svg>
                            </span>
                        </div>
                    </div>

                    {{-- Age To --}}
                    <div class="lg:col-span-2 sm:col-span-1">
                        <label class="block text-[11px] font-extrabold text-gray-700 mb-1.5 uppercase tracking-wider">Age To</label>
                        <div class="relative flex items-center bg-white border border-[#EADBCE] hover:border-[#8C001C]/50 rounded-xl shadow-sm transition-all duration-300 focus-within:ring-2 focus-within:ring-[#8C001C]/15 focus-within:border-[#8C001C]">
                            <span class="pl-3.5 flex items-center pointer-events-none text-[#B8860B]">
                                <span class="w-7 h-7 rounded-lg bg-[#FFF8EA] flex items-center justify-center">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 012.25-2.25h13.5A2.25 2.25 0 0121 7.5v11.25m-18 0A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75m-18 0v-7.5A2.25 2.25 0 015.25 9h13.5A2.25 2.25 0 0121 11.25v7.5"/>
                                    </svg>
                                </span>
                            </span>
                            <select name="age_to" toolparamdescription="Maximum partner age in years (18 to 65)." style="background-image: none !important;"
                                class="search-input w-full pl-3 pr-9 py-3 bg-transparent text-sm font-bold text-gray-800 focus:outline-none appearance-none cursor-pointer">
                                @foreach(range(18, 65) as $a)
                                <option value="{{ $a }}" {{ $a == 32 ? 'selected' : '' }}>{{ $a }} Years</option>
                                @endforeach
                            </select>
                            <span class="absolute right-3 pointer-events-none text-gray-500 flex items-center justify-center">
                                <svg class="w-4 h-4 text-gray-500" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 8.25l-7.5 7.5-7.5-7.5"/></svg>
                            </span>
                        </div>
                    </div>

                    {{-- Religion (Optional) --}}
                    <div class="lg:col-span-3 sm:col-span-1">
                        <label class="block text-[11px] font-extrabold text-gray-700 mb-1.5 uppercase tracking-wider">Religion <span class="text-gray-400 font-normal lowercase">(Optional)</span></label>
                        <div class="relative flex items-center bg-white border border-[#EADBCE] hover:border-[#8C001C]/50 rounded-xl shadow-sm transition-all duration-300 focus-within:ring-2 focus-within:ring-[#8C001C]/15 focus-within:border-[#8C001C]">
                            <span class="pl-3.5 flex items-center pointer-events-none text-[#8C001C]">
                                <span class="w-7 h-7 rounded-lg bg-[#FFF0F3] flex items-center justify-center">
                                    <svg class="w-4 h-4 text-[#8C001C]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 21.35l-1.45-1.32C5.4 15.36 2 12.28 2 8.5 2 5.42 4.42 3 7.5 3c1.74 0 3.41.81 4.5 2.09C13.09 3.81 14.76 3 16.5 3 19.58 3 22 5.42 22 8.5c0 3.78-3.4 6.86-8.55 11.54L12 21.35z"/>
                                    </svg>
                                </span>
                            </span>
                            <select name="religion" toolparamdescription="Optional religion filter (all or religion ID/name)." style="background-image: none !important;"
                                class="search-input w-full pl-3 pr-9 py-3 bg-transparent text-sm font-bold text-gray-800 focus:outline-none appearance-none cursor-pointer">
                                <option value="all">Any Religion</option>
                                @if(isset($religions) && $religions->isNotEmpty())
                                    @foreach($religions as $r)
                                    <option value="{{ $r->id }}">{{ $r->name }}</option>
                                    @endforeach
                                @else
                                    @foreach(['Hindu','Muslim','Christian','Sikh','Buddhist','Jain'] as $r)
                                    <option value="{{ $r }}">{{ $r }}</option>
                                    @endforeach
                                @endif
                            </select>
                            <span class="absolute right-3 pointer-events-none text-gray-500 flex items-center justify-center">
                                <svg class="w-4 h-4 text-gray-500" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 8.25l-7.5 7.5-7.5-7.5"/></svg>
                            </span>
                        </div>
                    </div>

                    {{-- Search Button --}}
                    <div class="lg:col-span-2 sm:col-span-2">
                        <button type="submit"
                            class="w-full bg-gradient-to-r from-[#8C001C] via-[#A30726] to-[#730017] hover:from-[#A30726] hover:to-[#8C001C] text-white font-serif font-bold py-3.5 px-5 rounded-xl text-sm sm:text-base shadow-md hover:shadow-lg hover:-translate-y-0.5 transition-all duration-300 flex items-center justify-center gap-2 group border border-white/20">
                            <span class="w-7 h-7 rounded-lg bg-white/20 flex items-center justify-center text-white group-hover:scale-110 transition-transform">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                                </svg>
                            </span>
                            <span class="tracking-wide">Search Now</span>
                        </button>
                    </div>

                </form>

            </div>
        </div>
    </section>

    <!-- 4. TRUSTED STATISTICS -->
    <section class="py-12 lg:py-16 bg-[#FAF6F1] relative overflow-hidden">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8">
            <!-- Section Header -->
            <div class="text-center mb-10 section-reveal">
                <h2 class="font-serif text-3xl sm:text-4xl lg:text-[44px] font-bold text-[#1A1412] mb-2 tracking-tight">
                    Trusted by <span class="text-[#8E0E2B] italic font-serif">Millions</span>
                </h2>
                <p class="text-[#524846] text-sm sm:text-base font-medium max-w-xl mx-auto">
                    Building meaningful connections that last a lifetime.
                </p>
            </div>

            <!-- Cards Grid -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5 lg:gap-6">
                <!-- Card 1: Registered Profiles -->
                <div class="bg-white rounded-[18px] px-6 pt-7 pb-8 text-center border border-[#EFE5DE] shadow-[0_8px_24px_-6px_rgba(70,40,30,0.08)] hover:shadow-[0_14px_30px_-8px_rgba(142,14,43,0.16)] hover:-translate-y-1 transition-all duration-300 flex flex-col items-center justify-start section-reveal">
                    <div class="mb-4 flex items-center justify-center h-11">
                        <svg width="56" height="40" viewBox="0 0 64 44" fill="none" xmlns="http://www.w3.org/2000/svg">
                            <defs>
                                <linearGradient id="statUserSoft" x1="0" y1="6" x2="0" y2="38" gradientUnits="userSpaceOnUse">
                                    <stop stop-color="#DF7C92"/>
                                    <stop offset="1" stop-color="#C24C67"/>
                                </linearGradient>
                                <linearGradient id="statUserMain" x1="0" y1="2" x2="0" y2="41" gradientUnits="userSpaceOnUse">
                                    <stop stop-color="#B91A40"/>
                                    <stop offset="1" stop-color="#7D0924"/>
                                </linearGradient>
                            </defs>
                            <!-- Left member (softer rose) -->
                            <circle cx="15.5" cy="14" r="5" fill="url(#statUserSoft)"/>
                            <path d="M5.5 34.5C5.5 27.6 10 23 15.5 23C19 23 22 24.8 23.8 27.8C22 30 21 32.8 21 36H7.2C6.2 36 5.5 35.3 5.5 34.5Z" fill="url(#statUserSoft)"/>
                            <!-- Right member -->
                            <circle cx="48.5" cy="14" r="5" fill="url(#statUserMain)"/>
                            <path d="M40.2 27.8C42 24.8 45 23 48.5 23C54 23 58.5 27.6 58.5 34.5C58.5 35.3 57.8 36 56.8 36H43C43 32.8 42 30 40.2 27.8Z" fill="url(#statUserMain)"/>
                            <!-- Center featured member -->
                            <circle cx="32" cy="10.5" r="6.8" fill="url(#statUserMain)"/>
                            <path d="M18.5 37C18.5 28.4 24.5 22.5 32 22.5C39.5 22.5 45.5 28.4 45.5 37C45.5 38.4 44.4 39.5 43 39.5H21C19.6 39.5 18.5 38.4 18.5 37Z" fill="url(#statUserMain)"/>
                        </svg>
                    </div>
                    <div class="font-serif text-[34px] sm:text-[38px] font-bold text-[#8E0E2B] leading-none mb-2">
                        5M+
                    </div>
                    <h3 class="text-[#1A1412] font-bold text-[15.5px] mb-1.5">Registered Profiles</h3>
                    <p class="text-[#5C5350] text-[12.5px] leading-[1.45] max-w-[215px] mx-auto">
                        A large and growing community of genuine members.
                    </p>
                </div>

                <!-- Card 2: Successful Matches -->
                <div class="bg-white rounded-[18px] px-6 pt-7 pb-8 text-center border border-[#EFE5DE] shadow-[0_8px_24px_-6px_rgba(70,40,30,0.08)] hover:shadow-[0_14px_30px_-8px_rgba(184,134,40,0.18)] hover:-translate-y-1 transition-all duration-300 flex flex-col items-center justify-start section-reveal" style="transition-delay: 0.08s">
                    <div class="mb-4 flex items-center justify-center h-11">
                        <svg width="44" height="40" viewBox="0 0 48 44" fill="none" xmlns="http://www.w3.org/2000/svg">
                            <defs>
                                <linearGradient id="statGoldHeart" x1="24" y1="3" x2="24" y2="41" gradientUnits="userSpaceOnUse">
                                    <stop stop-color="#E8BE62"/>
                                    <stop offset="1" stop-color="#B98524"/>
                                </linearGradient>
                            </defs>
                            <path d="M24 40.5L21.1 37.85C10.8 28.5 4 22.35 4 14.8C4 8.65 8.85 3.8 15 3.8C18.45 3.8 21.75 5.4 24 7.95C26.25 5.4 29.55 3.8 33 3.8C39.15 3.8 44 8.65 44 14.8C44 22.35 37.2 28.5 26.9 37.88L24 40.5Z" fill="url(#statGoldHeart)"/>
                        </svg>
                    </div>
                    <div class="font-serif text-[34px] sm:text-[38px] font-bold text-[#B88628] leading-none mb-2">
                        3M+
                    </div>
                    <h3 class="text-[#1A1412] font-bold text-[15.5px] mb-1.5">Successful Matches</h3>
                    <p class="text-[#5C5350] text-[12.5px] leading-[1.45] max-w-[215px] mx-auto">
                        Real stories of people who found their life partners here.
                    </p>
                </div>

                <!-- Card 3: Satisfaction Rate -->
                <div class="bg-white rounded-[18px] px-6 pt-7 pb-8 text-center border border-[#EFE5DE] shadow-[0_8px_24px_-6px_rgba(70,40,30,0.08)] hover:shadow-[0_14px_30px_-8px_rgba(142,14,43,0.16)] hover:-translate-y-1 transition-all duration-300 flex flex-col items-center justify-start section-reveal" style="transition-delay: 0.16s">
                    <div class="mb-4 flex items-center justify-center h-11">
                        <svg width="40" height="44" viewBox="0 0 44 48" fill="none" xmlns="http://www.w3.org/2000/svg">
                            <defs>
                                <linearGradient id="statShieldMaroon" x1="22" y1="3" x2="22" y2="45" gradientUnits="userSpaceOnUse">
                                    <stop stop-color="#B91A40"/>
                                    <stop offset="1" stop-color="#7D0924"/>
                                </linearGradient>
                            </defs>
                            <path d="M22 3.5L6.5 10.2V21.5C6.5 32.1 13.1 41.8 22 44.8C30.9 41.8 37.5 32.1 37.5 21.5V10.2L22 3.5Z" fill="url(#statShieldMaroon)"/>
                            <path d="M15.8 24.4L20.1 28.7L28.8 19.6" stroke="#FFFFFF" stroke-width="3.6" stroke-linecap="round" stroke-linejoin="round"/>
                        </svg>
                    </div>
                    <div class="font-serif text-[34px] sm:text-[38px] font-bold text-[#8E0E2B] leading-none mb-2">
                        98%
                    </div>
                    <h3 class="text-[#1A1412] font-bold text-[15.5px] mb-1.5">Satisfaction Rate</h3>
                    <p class="text-[#5C5350] text-[12.5px] leading-[1.45] max-w-[215px] mx-auto">
                        Members trust us for verified, safe and quality profiles.
                    </p>
                </div>

                <!-- Card 4: Caste & Communities -->
                <div class="bg-white rounded-[18px] px-6 pt-7 pb-8 text-center border border-[#EFE5DE] shadow-[0_8px_24px_-6px_rgba(70,40,30,0.08)] hover:shadow-[0_14px_30px_-8px_rgba(184,134,40,0.18)] hover:-translate-y-1 transition-all duration-300 flex flex-col items-center justify-start section-reveal" style="transition-delay: 0.24s">
                    <div class="mb-4 flex items-center justify-center h-11">
                        <svg width="42" height="44" viewBox="0 0 48 52" fill="none" xmlns="http://www.w3.org/2000/svg">
                            <defs>
                                <linearGradient id="statGoldMedal" x1="24" y1="3" x2="24" y2="49" gradientUnits="userSpaceOnUse">
                                    <stop stop-color="#E8BE62"/>
                                    <stop offset="1" stop-color="#B98524"/>
                                </linearGradient>
                            </defs>
                            <!-- Ribbons -->
                            <path d="M16 30.5L12.5 48.5L22 43.2V31.5H16Z" fill="url(#statGoldMedal)"/>
                            <path d="M32 30.5L35.5 48.5L26 43.2V31.5H32Z" fill="url(#statGoldMedal)"/>
                            <!-- Medal circle -->
                            <circle cx="24" cy="19.5" r="15" fill="url(#statGoldMedal)"/>
                            <circle cx="24" cy="19.5" r="11.5" stroke="#FFFFFF" stroke-opacity="0.35" stroke-width="1.5"/>
                            <!-- Center star -->
                            <path d="M24 11.2L26.35 15.96L31.6 16.72L27.8 20.42L28.7 25.65L24 23.18L19.3 25.65L20.2 20.42L16.4 16.72L21.65 15.96L24 11.2Z" fill="#FFFFFF"/>
                        </svg>
                    </div>
                    <div class="font-serif text-[34px] sm:text-[38px] font-bold text-[#B88628] leading-none mb-2">
                        150+
                    </div>
                    <h3 class="text-[#1A1412] font-bold text-[15.5px] mb-1.5">Caste &amp; Communities</h3>
                    <p class="text-[#5C5350] text-[12.5px] leading-[1.45] max-w-[230px] mx-auto">
                        Diverse profiles across religions, castes and regions of <span class="font-bold text-[#1A1412]">India.</span>
                    </p>
                </div>
            </div>
        </div>
    </section>

    @if($isGuest)
    <!-- 5. UNIFIED MIXED DISCOVERY PROFILES (MALE & FEMALE TOGETHER FOR GUEST) -->
    <section id="profiles" class="py-8 lg:py-10 bg-white">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="text-center mb-12 section-reveal">
                <h2 class="font-serif text-3xl sm:text-4xl lg:text-5xl font-bold text-gray-900 mb-3 tracking-tight">
                    Discover Profiles & <span class="text-maroon font-serif">Find Your Match</span>
                </h2>
                <div class="flex items-center justify-center gap-3 my-3">
                    <span class="w-10 h-[1.5px] bg-gradient-to-r from-transparent to-gold"></span>
                    <svg class="w-3.5 h-3.5 text-gold fill-current" viewBox="0 0 24 24">
                        <path d="M12 21.35l-1.45-1.32C5.4 15.36 2 12.28 2 8.5 2 5.42 4.42 3 7.5 3c1.74 0 3.41.81 4.5 2.09C13.09 3.81 14.76 3 16.5 3 19.58 3 22 5.42 22 8.5c0 3.78-3.4 6.86-8.55 11.54L12 21.35z"/>
                    </svg>
                    <span class="w-10 h-[1.5px] bg-gradient-to-l from-transparent to-gold"></span>
                </div>
                <p class="text-gray-500 text-sm sm:text-base font-medium max-w-xl mx-auto">
                    Browse active verified Male & Female profiles or <a href="{{ route('register') }}" class="text-maroon font-bold underline hover:text-gold">Register Free</a> to unlock personalized matchmaking.
                </p>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5 lg:gap-6">
                @forelse($discoverProfiles as $index => $profile)
                    @include('pages.partials.home_profile_card', ['cardUser' => $profile, 'index' => $index])
                @empty
                <div class="col-span-full text-center text-gray-500 py-8">
                    No profiles available at the moment.
                </div>
                @endforelse
            </div>

            <div class="text-center mt-10 section-reveal">
                <a href="{{ route('register') }}"
                    class="inline-flex items-center justify-center gap-2 bg-gradient-to-r from-maroon via-[#7a0c1e] to-maroon text-white font-bold text-sm px-8 py-3.5 rounded-full shadow-lg shadow-maroon/20 hover:opacity-95 transition-all">
                    Register Free to View All Profiles &rarr;
                </a>
            </div>
        </div>
    </section>
    @else
    <!-- LOGGED-IN MATCHMAKING SECTION: HANDPICKED MATCHES FOR YOU -->
    <section id="profiles" class="py-8 lg:py-10 bg-white">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="text-center mb-12 section-reveal">
                <span class="inline-block bg-maroon/10 text-maroon text-xs font-extrabold uppercase tracking-widest px-3 py-1 rounded-full mb-3">Personalized Matchmaking</span>
                <h2 class="font-serif text-3xl sm:text-4xl lg:text-5xl font-bold text-gray-900 mb-3 tracking-tight">
                    Handpicked <span class="text-maroon font-serif">Matches for You</span>
                </h2>
                <div class="flex items-center justify-center gap-3 my-3">
                    <span class="w-10 h-[1.5px] bg-gradient-to-r from-transparent to-gold"></span>
                    <svg class="w-3.5 h-3.5 text-gold fill-current" viewBox="0 0 24 24">
                        <path d="M12 21.35l-1.45-1.32C5.4 15.36 2 12.28 2 8.5 2 5.42 4.42 3 7.5 3c1.74 0 3.41.81 4.5 2.09C13.09 3.81 14.76 3 16.5 3 19.58 3 22 5.42 22 8.5c0 3.78-3.4 6.86-8.55 11.54L12 21.35z"/>
                    </svg>
                    <span class="w-10 h-[1.5px] bg-gradient-to-l from-transparent to-gold"></span>
                </div>
                <p class="text-gray-500 text-sm sm:text-base font-medium max-w-xl mx-auto">
                    Curated {{ auth()->user()->gender === 'male' ? 'Female' : 'Male' }} profiles matching your age, location, and partner preferences.
                </p>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5 lg:gap-6">
                @forelse($handpickedMatches as $index => $match)
                    @include('pages.partials.home_profile_card', ['cardUser' => $match, 'index' => $index])
                @empty
                <div class="col-span-full text-center text-gray-500 py-8">
                    No compatible matches available at the moment. Please update your partner preferences.
                </div>
                @endforelse
            </div>

            <div class="text-center mt-10 section-reveal">
                <a href="{{ route('search') }}"
                    class="inline-flex items-center justify-center gap-2 bg-gradient-to-r from-maroon via-[#7a0c1e] to-maroon text-white font-bold text-sm px-8 py-3.5 rounded-full shadow-lg shadow-maroon/20 hover:opacity-95 transition-all">
                    Explore All Compatible Matches &rarr;
                </a>
            </div>
        </div>
    </section>
    @endif

    <!-- 7. WHY CHOOSE US -->
    <section class="py-12 lg:py-16 relative overflow-hidden" style="background: radial-gradient(circle at 6% 10%, #FCE2E0 0%, transparent 40%), radial-gradient(circle at 94% 15%, #FBF0E4 0%, transparent 38%), linear-gradient(135deg, #FFF7F5 0%, #FDF2EE 52%, #FCEAE7 100%); border-bottom: 3px solid #820E2B;">
        <!-- Soft Decorative Top-Left & Top-Right Botanical Branches -->
        <div class="absolute top-0 left-0 w-52 h-52 pointer-events-none opacity-45">
            <svg class="w-full h-full" viewBox="0 0 220 220" fill="none">
                <path d="M-10 30 C45 35 75 65 110 115 M15 -5 C45 40 70 65 125 80 M-5 75 C35 80 55 105 75 140" stroke="#DFB1A8" stroke-width="1.3" stroke-linecap="round"/>
                <ellipse cx="78" cy="56" rx="9" ry="4.5" transform="rotate(-25 78 56)" fill="#F5BDC4" fill-opacity="0.65"/>
                <ellipse cx="105" cy="92" rx="10" ry="5" transform="rotate(15 105 92)" fill="#F5BDC4" fill-opacity="0.55"/>
                <ellipse cx="48" cy="92" rx="8" ry="4" transform="rotate(-40 48 92)" fill="#E9C79B" fill-opacity="0.55"/>
                <circle cx="125" cy="80" r="3.5" fill="#F2AEB6" fill-opacity="0.7"/>
            </svg>
        </div>
        <div class="absolute top-0 right-0 w-44 h-44 pointer-events-none opacity-40">
            <svg class="w-full h-full" viewBox="0 0 180 180" fill="none">
                <path d="M190 25 C140 35 120 65 90 100 M165 -5 C145 30 130 55 100 68" stroke="#E2B986" stroke-width="1.2" stroke-linecap="round"/>
                <ellipse cx="132" cy="55" rx="7" ry="3.5" transform="rotate(28 132 55)" fill="#E8C287" fill-opacity="0.55"/>
                <ellipse cx="108" cy="86" rx="8" ry="3.8" transform="rotate(-20 108 86)" fill="#F2B9C0" fill-opacity="0.5"/>
            </svg>
        </div>

        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 relative z-10">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-8 items-center">

                <!-- Left Content (Header + 4 Cards) -->
                <div class="lg:col-span-9">
                    <div class="text-center mb-8 lg:mb-10 section-reveal">
                        <h2 class="font-serif text-3xl sm:text-4xl lg:text-[42px] font-bold mb-2.5 tracking-tight leading-tight" style="color: #7C0D26;">
                            Why Choose <span class="italic">BandhanHub?</span>
                        </h2>
                        <p class="text-sm sm:text-[15.5px] font-medium max-w-xl mx-auto" style="color: #3B3230;">
                            A safe, simple and reliable matrimonial platform for serious relationships.
                        </p>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 lg:gap-5 items-stretch">
                        <!-- Card 1: Privacy Protected -->
                        <div class="rounded-[18px] px-5 pt-7 pb-8 text-center hover:-translate-y-1 transition-all duration-300 flex flex-col items-center section-reveal" style="background: linear-gradient(180deg, rgba(255,255,255,0.97) 0%, #FFFCFA 100%); border: 1px solid #F3E5E0; box-shadow: 0 12px 30px -8px rgba(125,25,45,0.08);">
                            <div class="relative mb-4 flex items-center justify-center w-24 h-24">
                                <div class="absolute inset-0 rounded-full" style="background: radial-gradient(circle, rgba(141,17,45,0.12) 0%, rgba(255,255,255,0) 72%);"></div>
                                <svg width="60" height="60" viewBox="0 0 24 24" fill="none" class="relative z-10">
                                    <defs>
                                        <linearGradient id="whyLockGrad" x1="12" y1="3" x2="12" y2="21" gradientUnits="userSpaceOnUse">
                                            <stop stop-color="#A81437"/>
                                            <stop offset="1" stop-color="#760A23"/>
                                        </linearGradient>
                                    </defs>
                                    <path d="M8 10.5V7.5a4 4 0 0 1 8 0v3" stroke="url(#whyLockGrad)" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round"/>
                                    <rect x="4.75" y="10.5" width="14.5" height="10.5" rx="3" fill="#8D112D" fill-opacity="0.08" stroke="url(#whyLockGrad)" stroke-width="2.1" stroke-linejoin="round"/>
                                    <circle cx="12" cy="14.85" r="1.4" fill="url(#whyLockGrad)"/>
                                    <path d="M12 16.1v2.1" stroke="url(#whyLockGrad)" stroke-width="2.1" stroke-linecap="round"/>
                                </svg>
                            </div>
                            <h3 class="font-bold text-[17px] leading-[1.22] tracking-tight mb-2.5" style="color: #161211;">
                                Privacy<br>Protected
                            </h3>
                            <p class="text-[12.5px] leading-[1.5]" style="color: #4F4543;">
                                Your personal information is secure and never shared without consent.
                            </p>
                        </div>

                        <!-- Card 2: Verified Profiles -->
                        <div class="rounded-[18px] px-5 pt-7 pb-8 text-center hover:-translate-y-1 transition-all duration-300 flex flex-col items-center section-reveal" style="transition-delay: 0.08s; background: linear-gradient(180deg, rgba(255,255,255,0.97) 0%, #FFFCFA 100%); border: 1px solid #F3E5E0; box-shadow: 0 12px 30px -8px rgba(125,25,45,0.08);">
                            <div class="relative mb-4 flex items-center justify-center w-24 h-24">
                                <div class="absolute inset-0 rounded-full" style="background: radial-gradient(circle, rgba(196,146,44,0.14) 0%, rgba(255,255,255,0) 72%);"></div>
                                <svg width="60" height="60" viewBox="0 0 24 24" fill="none" class="relative z-10">
                                    <defs>
                                        <linearGradient id="whyVerifyGrad" x1="12" y1="2.5" x2="12" y2="21.5" gradientUnits="userSpaceOnUse">
                                            <stop stop-color="#D7A744"/>
                                            <stop offset="1" stop-color="#A57318"/>
                                        </linearGradient>
                                    </defs>
                                    <path fill="#C4922C" fill-opacity="0.10" stroke="url(#whyVerifyGrad)" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" d="M12 2.75l2.2 1.45 2.6-.3 1.25 2.25 2.35 1.15-.3 2.55L21.35 12l-1.25 2.15.3 2.55-2.35 1.15-1.25 2.25-2.6-.3L12 21.25l-2.2-1.45-2.6.3-1.25-2.25-2.35-1.15.3-2.55L2.65 12l1.25-2.15-.3-2.55 2.35-1.15 1.25-2.25 2.6.3L12 2.75z"/>
                                    <path d="M8.9 12.2l2.15 2.15 4.15-4.3" stroke="url(#whyVerifyGrad)" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/>
                                </svg>
                            </div>
                            <h3 class="font-bold text-[17px] leading-[1.22] tracking-tight mb-2.5" style="color: #161211;">
                                Verified<br>Profiles
                            </h3>
                            <p class="text-[12.5px] leading-[1.5]" style="color: #4F4543;">
                                Real, authentic and manually verified profiles for a trustworthy experience.
                            </p>
                        </div>

                        <!-- Card 3: Easy to Connect -->
                        <div class="rounded-[18px] px-5 pt-7 pb-8 text-center hover:-translate-y-1 transition-all duration-300 flex flex-col items-center section-reveal" style="transition-delay: 0.16s; background: linear-gradient(180deg, rgba(255,255,255,0.97) 0%, #FFFCFA 100%); border: 1px solid #F3E5E0; box-shadow: 0 12px 30px -8px rgba(125,25,45,0.08);">
                            <div class="relative mb-4 flex items-center justify-center w-24 h-24">
                                <div class="absolute inset-0 rounded-full" style="background: radial-gradient(circle, rgba(196,146,44,0.14) 0%, rgba(255,255,255,0) 72%);"></div>
                                <svg width="60" height="60" viewBox="0 0 24 24" fill="none" class="relative z-10">
                                    <defs>
                                        <linearGradient id="whyBoltGrad" x1="12" y1="2.75" x2="12" y2="21.25" gradientUnits="userSpaceOnUse">
                                            <stop stop-color="#D7A744"/>
                                            <stop offset="1" stop-color="#A57318"/>
                                        </linearGradient>
                                    </defs>
                                    <path fill="#C4922C" fill-opacity="0.12" stroke="url(#whyBoltGrad)" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" d="M13.2 2.75L5.25 13.5H11.8L10.8 21.25L18.75 10.5H12.2L13.2 2.75Z"/>
                                </svg>
                            </div>
                            <h3 class="font-bold text-[17px] leading-[1.22] tracking-tight mb-2.5" style="color: #161211;">
                                Easy to<br>Connect
                            </h3>
                            <p class="text-[12.5px] leading-[1.5]" style="color: #4F4543;">
                                Send interests, start conversations and take the next step easily.
                            </p>
                        </div>

                        <!-- Card 4: Dedicated Support -->
                        <div class="rounded-[18px] px-5 pt-7 pb-8 text-center hover:-translate-y-1 transition-all duration-300 flex flex-col items-center section-reveal" style="transition-delay: 0.24s; background: linear-gradient(180deg, rgba(255,255,255,0.97) 0%, #FFFCFA 100%); border: 1px solid #F3E5E0; box-shadow: 0 12px 30px -8px rgba(125,25,45,0.08);">
                            <div class="relative mb-4 flex items-center justify-center w-24 h-24">
                                <div class="absolute inset-0 rounded-full" style="background: radial-gradient(circle, rgba(196,146,44,0.14) 0%, rgba(255,255,255,0) 72%);"></div>
                                <svg width="60" height="60" viewBox="0 0 24 24" fill="none" class="relative z-10">
                                    <defs>
                                        <linearGradient id="whySupportGrad" x1="12" y1="3.5" x2="12" y2="21" gradientUnits="userSpaceOnUse">
                                            <stop stop-color="#D7A744"/>
                                            <stop offset="1" stop-color="#A57318"/>
                                        </linearGradient>
                                    </defs>
                                    <path d="M4.75 12.25V11a7.25 7.25 0 0 1 14.5 0v1.25" stroke="url(#whySupportGrad)" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                                    <rect x="3.5" y="11.75" width="3.35" height="5.35" rx="1.4" fill="#C4922C" fill-opacity="0.12" stroke="url(#whySupportGrad)" stroke-width="2"/>
                                    <rect x="17.15" y="11.75" width="3.35" height="5.35" rx="1.4" fill="#C4922C" fill-opacity="0.12" stroke="url(#whySupportGrad)" stroke-width="2"/>
                                    <path d="M18.85 17v1a2.5 2.5 0 0 1-2.5 2.5H13.2" stroke="url(#whySupportGrad)" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                                    <circle cx="12" cy="20.5" r="1.3" fill="url(#whySupportGrad)"/>
                                </svg>
                            </div>
                            <h3 class="font-bold text-[17px] leading-[1.22] tracking-tight mb-2.5" style="color: #161211;">
                                Dedicated<br>Support
                            </h3>
                            <p class="text-[12.5px] leading-[1.5]" style="color: #4F4543;">
                                Our support team is always here to help you at every step.
                            </p>
                        </div>
                    </div>
                </div>

                <!-- Right Column: Smartphone App Mockup + Petals & Intertwined Gold Rings -->
                <div class="lg:col-span-3 flex justify-center section-reveal" style="transition-delay: 0.15s">
                    <div class="relative max-w-[270px] w-full pt-2 pb-4">
                        <!-- Phone Bezel (Rose-Gold & Espresso Frame tilted cleanly) -->
                        <div class="relative rounded-[34px] p-[7px] transition-transform duration-500 hover:rotate-0" style="transform: rotate(2.5deg); background: linear-gradient(145deg, #3D272B 0%, #1C1214 55%, #4C3136 100%); border: 2px solid #D9B4A7; box-shadow: -14px 26px 46px -12px rgba(72,14,28,0.36);">
                            <div class="rounded-[27px] overflow-hidden text-center relative" style="background: #FFFFFF;">
                                <!-- Top Soft Blush Header inside Phone -->
                                <div class="pt-3.5 pb-2.5 px-3" style="background: linear-gradient(180deg, #FBEAE7 0%, #FDF3F1 100%);">
                                    <div class="flex items-center justify-center gap-1.5">
                                        <img src="{{ asset('assets/logo.png') }}" alt="BandhanHub" class="h-5 w-auto object-contain"
                                             onerror="this.style.display='none';" />
                                        <span class="font-serif italic font-bold text-[15px] tracking-tight" style="color: #7C0D26;">BandhanHub</span>
                                    </div>
                                </div>

                                <!-- Couple Photo -->
                                <div class="px-3 pb-2" style="background: #FDF3F1;">
                                    <div class="rounded-2xl overflow-hidden h-44 shadow-sm" style="border: 1px solid #EFE0DB; background: #F5ECE6;">
                                        <img src="{{ asset('assets/images/dulha_dulhan_login.png') }}"
                                             alt="Find Your Life Partner"
                                             class="w-full h-full object-cover object-top"
                                             loading="lazy"
                                             onerror="this.onerror=null; this.src='{{ asset('assets/images/bandhan_hero_royal.png') }}';" />
                                    </div>
                                </div>

                                <!-- Lower Info Area inside Phone -->
                                <div class="pt-2.5 pb-5 px-3.5" style="background: #FFFFFF;">
                                    <h4 class="font-serif font-bold text-[20px] leading-tight mb-3" style="color: #7C0D26;">
                                        Find Your<br>Life Partner
                                    </h4>

                                    <div class="space-y-2 text-left">
                                        <div class="flex items-center gap-2 rounded-lg px-2.5 py-1.5" style="background: #FCF7F2; border: 1px solid #EBDBD2;">
                                            <span class="w-4 h-4 rounded-full text-white flex items-center justify-center flex-shrink-0" style="background: #C99A3B;">
                                                <svg class="w-2.5 h-2.5" fill="none" stroke="currentColor" stroke-width="3" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                                                </svg>
                                            </span>
                                            <span class="text-[11px] font-bold" style="color: #2A211F;">Verified Profiles</span>
                                        </div>
                                        <div class="flex items-center gap-2 rounded-lg px-2.5 py-1.5" style="background: #FCF7F2; border: 1px solid #EBDBD2;">
                                            <span class="w-4 h-4 rounded-full text-white flex items-center justify-center flex-shrink-0" style="background: #C99A3B;">
                                                <svg class="w-2.5 h-2.5" fill="none" stroke="currentColor" stroke-width="3" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                                                </svg>
                                            </span>
                                            <span class="text-[11px] font-bold" style="color: #2A211F;">Safe &amp; Secure</span>
                                        </div>
                                        <div class="flex items-center gap-2 rounded-lg px-2.5 py-1.5" style="background: #FCF7F2; border: 1px solid #EBDBD2;">
                                            <span class="w-4 h-4 rounded-full text-white flex items-center justify-center flex-shrink-0" style="background: #C99A3B;">
                                                <svg class="w-2.5 h-2.5" fill="none" stroke="currentColor" stroke-width="3" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                                                </svg>
                                            </span>
                                            <span class="text-[11px] font-bold" style="color: #2A211F;">Genuine Members</span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Floating Soft Rose Petals near Phone Base -->
                        <div class="absolute -bottom-1 -left-8 pointer-events-none z-20">
                            <svg width="26" height="16" viewBox="0 0 26 16" fill="none">
                                <defs>
                                    <linearGradient id="petalL" x1="0" y1="0" x2="26" y2="16" gradientUnits="userSpaceOnUse">
                                        <stop stop-color="#F9BDC8"/>
                                        <stop offset="1" stop-color="#E47A92"/>
                                    </linearGradient>
                                </defs>
                                <path d="M2 11C5 4 14 1 24 5C21 13 10 16 2 11Z" fill="url(#petalL)"/>
                            </svg>
                        </div>
                        <div class="absolute -bottom-3 left-14 pointer-events-none z-20">
                            <svg width="40" height="22" viewBox="0 0 40 22" fill="none">
                                <defs>
                                    <linearGradient id="petalM" x1="0" y1="0" x2="40" y2="22" gradientUnits="userSpaceOnUse">
                                        <stop stop-color="#FAD0D7"/>
                                        <stop offset="0.6" stop-color="#F191A6"/>
                                        <stop offset="1" stop-color="#DA6380"/>
                                    </linearGradient>
                                </defs>
                                <path d="M2 14C8 4 22 1 38 7C33 18 15 22 2 14Z" fill="url(#petalM)"/>
                            </svg>
                        </div>

                        <!-- Decorative Intertwined Golden Wedding Rings -->
                        <div class="absolute -bottom-3 -right-4 z-30 pointer-events-none drop-shadow-md">
                            <svg width="78" height="54" viewBox="0 0 78 54" fill="none">
                                <defs>
                                    <linearGradient id="ringGold" x1="6" y1="6" x2="72" y2="48" gradientUnits="userSpaceOnUse">
                                        <stop stop-color="#FCE394"/>
                                        <stop offset="0.35" stop-color="#E2B94F"/>
                                        <stop offset="0.7" stop-color="#B88623"/>
                                        <stop offset="1" stop-color="#F5D376"/>
                                    </linearGradient>
                                </defs>
                                <ellipse cx="29" cy="29" rx="18" ry="15" transform="rotate(-14 29 29)" stroke="url(#ringGold)" stroke-width="5.5"/>
                                <ellipse cx="29" cy="29" rx="18" ry="15" transform="rotate(-14 29 29)" stroke="#FFF4C8" stroke-opacity="0.55" stroke-width="1.4"/>
                                <ellipse cx="50" cy="24" rx="18" ry="15" transform="rotate(18 50 24)" stroke="url(#ringGold)" stroke-width="5.5"/>
                                <ellipse cx="50" cy="24" rx="18" ry="15" transform="rotate(18 50 24)" stroke="#FFF4C8" stroke-opacity="0.55" stroke-width="1.4"/>
                            </svg>
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </section>

    <!-- 8. HOW IT WORKS -->
    <section class="py-12 lg:py-16 relative overflow-hidden" style="background: radial-gradient(circle at 50% 45%, #8D102C 0%, #6D081F 55%, #520416 100%);">

        <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 relative z-10">
            <!-- Section Header -->
            <div class="text-center mb-10 lg:mb-12 section-reveal">
                <h2 class="font-serif text-3xl sm:text-4xl lg:text-[42px] font-bold text-white tracking-tight mb-2">
                    How It Works
                </h2>
                <p class="text-sm sm:text-[15px] font-medium max-w-2xl mx-auto" style="color: rgba(255,255,255,0.88);">
                    Start your journey to a happy and lifelong relationship in 4 simple steps.
                </p>
            </div>

            <!-- 4-Step Flow with Gold Connecting Arrows -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-8 lg:gap-10">
                <!-- Step 1: Create Profile -->
                <div class="relative text-center flex flex-col items-center section-reveal">
                    <div class="w-20 h-20 rounded-full flex items-center justify-center mb-5" style="background: radial-gradient(circle at 38% 32%, #FFEBA8 0%, #F2CA69 52%, #D19932 100%); border: 2px solid rgba(255,241,191,0.75); box-shadow: inset 0 2px 6px rgba(255,255,255,0.65), inset 0 -4px 8px rgba(170,112,20,0.4), 0 10px 24px rgba(0,0,0,0.28);">
                        <svg width="38" height="38" viewBox="0 0 24 24" fill="none" stroke="#820D27" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="9.5" cy="7.5" r="3"/>
                            <path d="M4 18.25C4 15.65 6.35 13.75 9.5 13.75C12.65 13.75 15 15.65 15 18.25C15 19.05 14.35 19.6 13.5 19.6H5.5C4.65 19.6 4 19.05 4 18.25Z"/>
                            <path d="M18.5 8.5v4.5M16.25 10.75h4.5"/>
                        </svg>
                    </div>
                    <!-- Connector Arrow (Desktop) -->
                    <div class="hidden lg:flex items-center justify-center absolute -right-7 top-7 pointer-events-none">
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="#E7C065" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M5 12h14M13 6l6 6-6 6"/>
                        </svg>
                    </div>
                    <h3 class="font-bold text-[17px] text-white mb-1.5">
                        Create Profile
                    </h3>
                    <p class="text-[12.5px] leading-[1.45] max-w-[205px]" style="color: rgba(255,255,255,0.84);">
                        Sign up and create your detailed profile in minutes.
                    </p>
                </div>

                <!-- Step 2: Search & Discover -->
                <div class="relative text-center flex flex-col items-center section-reveal" style="transition-delay: 0.1s">
                    <div class="w-20 h-20 rounded-full flex items-center justify-center mb-5" style="background: radial-gradient(circle at 38% 32%, #FFEBA8 0%, #F2CA69 52%, #D19932 100%); border: 2px solid rgba(255,241,191,0.75); box-shadow: inset 0 2px 6px rgba(255,255,255,0.65), inset 0 -4px 8px rgba(170,112,20,0.4), 0 10px 24px rgba(0,0,0,0.28);">
                        <svg width="35" height="35" viewBox="0 0 24 24" fill="none" stroke="#820D27" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="10.5" cy="10.5" r="6.25"/>
                            <path d="M19.75 19.75l-4.4-4.4"/>
                        </svg>
                    </div>
                    <!-- Connector Arrow (Desktop) -->
                    <div class="hidden lg:flex items-center justify-center absolute -right-7 top-7 pointer-events-none">
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="#E7C065" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M5 12h14M13 6l6 6-6 6"/>
                        </svg>
                    </div>
                    <h3 class="font-bold text-[17px] text-white mb-1.5">
                        Search &amp; Discover
                    </h3>
                    <p class="text-[12.5px] leading-[1.45] max-w-[205px]" style="color: rgba(255,255,255,0.84);">
                        Find suitable matches using smart search and filters.
                    </p>
                </div>

                <!-- Step 3: Connect & Chat -->
                <div class="relative text-center flex flex-col items-center section-reveal" style="transition-delay: 0.2s">
                    <div class="w-20 h-20 rounded-full flex items-center justify-center mb-5" style="background: radial-gradient(circle at 38% 32%, #FFEBA8 0%, #F2CA69 52%, #D19932 100%); border: 2px solid rgba(255,241,191,0.75); box-shadow: inset 0 2px 6px rgba(255,255,255,0.65), inset 0 -4px 8px rgba(170,112,20,0.4), 0 10px 24px rgba(0,0,0,0.28);">
                        <svg width="35" height="35" viewBox="0 0 24 24" fill="none" stroke="#820D27" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M4.25 6.75A2.5 2.5 0 0 1 6.75 4.25h10.5A2.5 2.5 0 0 1 19.75 6.75v7.5A2.5 2.5 0 0 1 17.25 16.75H11.5l-4.25 3.5v-3.5h-.5A2.5 2.5 0 0 1 4.25 14.25v-7.5z"/>
                            <path d="M8.5 9h7M8.5 12.25h4.5"/>
                        </svg>
                    </div>
                    <!-- Connector Arrow (Desktop) -->
                    <div class="hidden lg:flex items-center justify-center absolute -right-7 top-7 pointer-events-none">
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="#E7C065" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M5 12h14M13 6l6 6-6 6"/>
                        </svg>
                    </div>
                    <h3 class="font-bold text-[17px] text-white mb-1.5">
                        Connect &amp; Chat
                    </h3>
                    <p class="text-[12.5px] leading-[1.45] max-w-[215px]" style="color: rgba(255,255,255,0.84);">
                        Show interest, get accepted and start a meaningful conversation.
                    </p>
                </div>

                <!-- Step 4: Find Your Match -->
                <div class="relative text-center flex flex-col items-center section-reveal" style="transition-delay: 0.3s">
                    <div class="w-20 h-20 rounded-full flex items-center justify-center mb-5" style="background: radial-gradient(circle at 38% 32%, #FFEBA8 0%, #F2CA69 52%, #D19932 100%); border: 2px solid rgba(255,241,191,0.75); box-shadow: inset 0 2px 6px rgba(255,255,255,0.65), inset 0 -4px 8px rgba(170,112,20,0.4), 0 10px 24px rgba(0,0,0,0.28);">
                        <svg width="35" height="35" viewBox="0 0 24 24" fill="none" stroke="#820D27" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M12 20.25l-1.35-1.22C5.4 14.35 2.25 11.4 2.25 7.85 2.25 4.95 4.55 2.75 7.45 2.75c1.65 0 3.25.78 4.55 2 1.3-1.22 2.9-2 4.55-2 2.9 0 5.2 2.2 5.2 5.1 0 3.55-3.15 6.5-8.4 11.18L12 20.25z"/>
                        </svg>
                    </div>
                    <h3 class="font-bold text-[17px] text-white mb-1.5">
                        Find Your Match
                    </h3>
                    <p class="text-[12.5px] leading-[1.45] max-w-[215px]" style="color: rgba(255,255,255,0.84);">
                        Build a strong connection and take it forward towards marriage.
                    </p>
                </div>
            </div>
        </div>
    </section>



    <!-- 10. SUCCESS STORIES -->
    <section id="stories" class="py-12 lg:py-16 relative overflow-hidden" style="background: radial-gradient(circle at 6% 88%, #FCE0E3 0%, transparent 38%), radial-gradient(circle at 94% 12%, #FCE0E4 0%, transparent 38%), linear-gradient(135deg, #FFF9F8 0%, #FDF2F1 55%, #FCEBE9 100%);">
        <!-- Soft Watercolor Floral Corner Flourishes -->
        <div class="hidden sm:block absolute top-8 left-0 w-44 h-56 pointer-events-none opacity-45">
            <svg class="w-full h-full" viewBox="0 0 180 220" fill="none">
                <path d="M-10 40 C35 55 55 95 75 140 M10 10 C40 45 55 80 95 95 M-5 100 C25 110 40 135 55 170" stroke="#DFB1A8" stroke-width="1.2" stroke-linecap="round"/>
                <ellipse cx="62" cy="78" rx="11" ry="5.5" transform="rotate(-28 62 78)" fill="#F7C1C8" fill-opacity="0.7"/>
                <ellipse cx="86" cy="108" rx="12" ry="6" transform="rotate(14 86 108)" fill="#F7C1C8" fill-opacity="0.6"/>
                <ellipse cx="42" cy="126" rx="10" ry="5" transform="rotate(-38 42 126)" fill="#EAC79C" fill-opacity="0.55"/>
                <circle cx="95" cy="95" r="4" fill="#F2AAB4" fill-opacity="0.75"/>
            </svg>
        </div>
        <div class="hidden sm:block absolute top-0 right-0 w-52 h-52 pointer-events-none opacity-45">
            <svg class="w-full h-full" viewBox="0 0 210 210" fill="none">
                <path d="M220 35 C170 45 145 75 120 120 M195 0 C165 35 145 65 105 80 M215 80 C180 90 155 115 135 150" stroke="#DFB1A8" stroke-width="1.2" stroke-linecap="round"/>
                <ellipse cx="155" cy="68" rx="12" ry="6" transform="rotate(24 155 68)" fill="#F7C1C8" fill-opacity="0.7"/>
                <ellipse cx="128" cy="98" rx="11" ry="5.5" transform="rotate(-18 128 98)" fill="#F7C1C8" fill-opacity="0.6"/>
                <ellipse cx="176" cy="104" rx="10" ry="5" transform="rotate(35 176 104)" fill="#EAC79C" fill-opacity="0.55"/>
            </svg>
        </div>
        <div class="hidden sm:block absolute bottom-0 left-0 w-44 h-36 pointer-events-none opacity-50">
            <svg class="w-full h-full" viewBox="0 0 180 140" fill="none">
                <ellipse cx="32" cy="116" rx="22" ry="12" transform="rotate(-18 32 116)" fill="#F8C6CE" fill-opacity="0.7"/>
                <ellipse cx="64" cy="126" rx="18" ry="10" transform="rotate(14 64 126)" fill="#F3AFB9" fill-opacity="0.65"/>
                <ellipse cx="18" cy="92" rx="14" ry="8" transform="rotate(-35 18 92)" fill="#FAD7DD" fill-opacity="0.75"/>
            </svg>
        </div>
        <div class="hidden sm:block absolute bottom-0 right-0 w-44 h-36 pointer-events-none opacity-50">
            <svg class="w-full h-full" viewBox="0 0 180 140" fill="none">
                <ellipse cx="148" cy="118" rx="22" ry="12" transform="rotate(18 148 118)" fill="#F8C6CE" fill-opacity="0.7"/>
                <ellipse cx="112" cy="128" rx="16" ry="9" transform="rotate(-14 112 128)" fill="#F3AFB9" fill-opacity="0.65"/>
            </svg>
        </div>

        <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 relative z-10">
            <!-- Section Header -->
            <div class="text-center mb-10 section-reveal">
                <h2 class="font-serif text-3xl sm:text-4xl lg:text-[42px] font-bold mb-2 tracking-tight inline-flex items-center justify-center gap-2.5 flex-wrap" style="color: #7C0D26;">
                    <span>Love Stories That Started Here</span>
                    <svg class="w-7 h-7 sm:w-8 sm:h-8 flex-shrink-0" viewBox="0 0 24 24" fill="none" stroke="#7C0D26" stroke-width="1.8">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M21 8.25c0-2.485-2.099-4.5-4.688-4.5-1.935 0-3.597 1.126-4.312 2.733-.715-1.607-2.377-2.733-4.313-2.733C5.1 3.75 3 5.765 3 8.25c0 7.22 9 12 9 12s9-4.78 9-12z"/>
                    </svg>
                </h2>
                <p class="text-sm sm:text-[15.5px] font-medium max-w-xl mx-auto mt-1" style="color: #4F4543;">
                    Real couples who found their life partner on <span class="font-bold" style="color: #1A1412;">BandhanHub.</span>
                </p>
            </div>

            <!-- Stories Grid (3 Columns) -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6 lg:gap-7 items-stretch">
                <!-- Story 1: Priya & Rahul -->
                <div class="rounded-[18px] p-3.5 flex flex-col justify-between transition-all duration-300 hover:-translate-y-1 section-reveal" style="background: rgba(255,255,255,0.97); border: 1px solid #EFE0DB; box-shadow: 0 10px 28px -8px rgba(125,25,45,0.09);">
                    <div>
                        <div class="relative rounded-xl overflow-hidden h-52 sm:h-56" style="background: #F6ECE7;">
                            <img src="https://image.qwenlm.ai/public_source/ebbee6ce-badb-4b0e-9604-651a7aa143a3/126ff8f7a-d0eb-44cd-a39b-3a4f5536aeff.png"
                                 alt="Priya & Rahul"
                                 class="w-full h-full object-cover object-top"
                                 loading="lazy"
                                 onerror="this.onerror=null; this.src='{{ asset('assets/images/dulha_dulhan_login.png') }}';" />
                        </div>

                        <!-- Bottom-Left Circular Quote Icon Badge -->
                        <div class="relative z-10 -mt-5 ml-3 w-10 h-10 rounded-full flex items-center justify-center" style="background: #FFFFFF; border: 1px solid #EAD9D3; box-shadow: 0 4px 10px rgba(122,19,43,0.10);">
                            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="#8E1231">
                                <path d="M14.017 21v-7.391c0-5.704 3.731-9.57 8.983-10.609l.995 2.151c-2.432.917-3.995 3.638-3.995 5.849h4v10h-9.983zm-14.017 0v-7.391c0-5.704 3.748-9.57 9-10.609l.996 2.151c-2.433.917-3.996 3.638-3.996 5.849h3.983v10h-9.983z"/>
                            </svg>
                        </div>

                        <div class="px-3 pt-0 pb-4 text-center -mt-2">
                            <h3 class="font-serif text-[20px] font-bold mb-2" style="color: #7A112A;">
                                Priya &amp; Rahul
                            </h3>
                            <p class="text-[12.5px] sm:text-[13px] italic leading-[1.55]" style="color: #4E4442;">
                                "We connected on BandhanHub and found not just a life partner, but also a best friend. Thank you for making it so easy and safe."
                            </p>
                        </div>
                    </div>
                </div>

                <!-- Story 2: Sneha & Arjun -->
                <div class="rounded-[18px] p-3.5 flex flex-col justify-between transition-all duration-300 hover:-translate-y-1 section-reveal" style="transition-delay: 0.12s; background: rgba(255,255,255,0.97); border: 1px solid #EFE0DB; box-shadow: 0 10px 28px -8px rgba(125,25,45,0.09);">
                    <div>
                        <div class="relative rounded-xl overflow-hidden h-52 sm:h-56" style="background: #F6ECE7;">
                            <img src="https://image.qwenlm.ai/public_source/ebbee6ce-badb-4b0e-9604-651a7aa143a3/133a7e25e-b545-41cd-8cfc-e7a96daf953b.png"
                                 alt="Sneha & Arjun"
                                 class="w-full h-full object-cover object-top"
                                 loading="lazy"
                                 onerror="this.onerror=null; this.src='{{ asset('assets/images/bandhan_hero_royal.png') }}';" />
                        </div>

                        <!-- Bottom-Left Circular Quote Icon Badge -->
                        <div class="relative z-10 -mt-5 ml-3 w-10 h-10 rounded-full flex items-center justify-center" style="background: #FFFFFF; border: 1px solid #EAD9D3; box-shadow: 0 4px 10px rgba(122,19,43,0.10);">
                            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="#8E1231">
                                <path d="M14.017 21v-7.391c0-5.704 3.731-9.57 8.983-10.609l.995 2.151c-2.432.917-3.995 3.638-3.995 5.849h4v10h-9.983zm-14.017 0v-7.391c0-5.704 3.748-9.57 9-10.609l.996 2.151c-2.433.917-3.996 3.638-3.996 5.849h3.983v10h-9.983z"/>
                            </svg>
                        </div>

                        <div class="px-3 pt-0 pb-4 text-center -mt-2">
                            <h3 class="font-serif text-[20px] font-bold mb-2" style="color: #7A112A;">
                                Sneha &amp; Arjun
                            </h3>
                            <p class="text-[12.5px] sm:text-[13px] italic leading-[1.55]" style="color: #4E4442;">
                                "The platform gave us a genuine and serious connection. After a few meaningful conversations, our families met and the rest is history!"
                            </p>
                        </div>
                    </div>
                </div>

                <!-- Story 3: Divya & Aashish -->
                <div class="rounded-[18px] p-3.5 flex flex-col justify-between transition-all duration-300 hover:-translate-y-1 section-reveal" style="transition-delay: 0.24s; background: rgba(255,255,255,0.97); border: 1px solid #EFE0DB; box-shadow: 0 10px 28px -8px rgba(125,25,45,0.09);">
                    <div>
                        <div class="relative rounded-xl overflow-hidden h-52 sm:h-56" style="background: #F6ECE7;">
                            <img src="https://image.qwenlm.ai/public_source/ebbee6ce-badb-4b0e-9604-651a7aa143a3/13710790a-5003-4afc-b074-b68676579e6a.png"
                                 alt="Divya & Aashish"
                                 class="w-full h-full object-cover object-top"
                                 loading="lazy"
                                 onerror="this.onerror=null; this.src='{{ asset('assets/images/bandhan_hero_premium.png') }}';" />
                        </div>

                        <!-- Bottom-Left Circular Quote Icon Badge -->
                        <div class="relative z-10 -mt-5 ml-3 w-10 h-10 rounded-full flex items-center justify-center" style="background: #FFFFFF; border: 1px solid #EAD9D3; box-shadow: 0 4px 10px rgba(122,19,43,0.10);">
                            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="#8E1231">
                                <path d="M14.017 21v-7.391c0-5.704 3.731-9.57 8.983-10.609l.995 2.151c-2.432.917-3.995 3.638-3.995 5.849h4v10h-9.983zm-14.017 0v-7.391c0-5.704 3.748-9.57 9-10.609l.996 2.151c-2.433.917-3.996 3.638-3.996 5.849h3.983v10h-9.983z"/>
                            </svg>
                        </div>

                        <div class="px-3 pt-0 pb-4 text-center -mt-2">
                            <h3 class="font-serif text-[20px] font-bold mb-2" style="color: #7A112A;">
                                Divya &amp; Aashish
                            </h3>
                            <p class="text-[12.5px] sm:text-[13px] italic leading-[1.55]" style="color: #4E4442;">
                                "We are truly grateful to BandhanHub. The verified profiles and simple process helped us find the perfect match for life."
                            </p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Bottom Action Button -->
            <div class="text-center mt-9">
                <a href="{{ route('success-stories') }}"
                   class="inline-flex items-center justify-center gap-2.5 text-white font-semibold text-sm px-8 py-3 rounded-full hover:opacity-95 transition-all"
                   style="background: linear-gradient(90deg, #9B1234 0%, #6D0820 100%); box-shadow: 0 10px 22px -6px rgba(122,19,43,0.45);">
                    <span>View All Success Stories</span>
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5L21 12m0 0l-7.5 7.5M21 12H3"/>
                    </svg>
                </a>
            </div>
        </div>
    </section>

    <!-- 12. DOWNLOAD APP SECTION -->
    <section class="py-12 lg:py-16 relative overflow-hidden" style="background: radial-gradient(circle at 75% 50%, #9E1432 0%, #6D081F 48%, #4A0312 100%);">
        <!-- Ambient Golden Glow Behind Phone Showcase -->
        <div class="hidden lg:block absolute right-10 top-1/2 -translate-y-1/2 w-[520px] h-[360px] rounded-full pointer-events-none" style="background: radial-gradient(circle, rgba(242,196,112,0.22) 0%, rgba(158,20,50,0) 70%);"></div>

        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 relative z-10">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-10 items-center">

                <!-- Left Content Column -->
                <div class="lg:col-span-6 text-center lg:text-left section-reveal">
                    <!-- Top Mobile App Pill Badge -->
                    <div class="inline-flex items-center gap-2 px-4 py-1.5 rounded-full mb-5" style="background: rgba(255,255,255,0.08); border: 1px solid rgba(244,196,103,0.45); backdrop-filter: blur(8px);">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="#F4C467" stroke-width="2" viewBox="0 0 24 24">
                            <rect x="7" y="2" width="10" height="20" rx="2"/>
                            <line x1="12" y1="18" x2="12.01" y2="18"/>
                        </svg>
                        <span class="text-[11px] font-bold uppercase tracking-[0.16em]" style="color: #F7D58B;">BandhanHub Android App</span>
                    </div>

                    <!-- Title -->
                    <h2 class="font-serif text-3xl sm:text-4xl lg:text-[46px] font-bold text-white leading-[1.12] mb-4 tracking-tight">
                        Download Our App &amp;<br>
                        Find <span class="italic" style="color: #F4C97A;">Love</span> on the Go
                    </h2>

                    <!-- Subtitle -->
                    <p class="text-sm sm:text-[15.5px] max-w-lg leading-relaxed mb-5 mx-auto lg:mx-0" style="color: rgba(255,255,255,0.86);">
                        Take your match search anywhere, anytime. Stay connected, get instant notifications and never miss a potential match.
                    </p>

                    <!-- Compact Feature Highlights -->
                    <div class="flex flex-wrap items-center justify-center lg:justify-start gap-2.5 mb-7">
                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-medium text-white" style="background: rgba(255,255,255,0.08); border: 1px solid rgba(255,255,255,0.14);">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="#F4C467" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                            Instant Match Alerts
                        </span>
                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-medium text-white" style="background: rgba(255,255,255,0.08); border: 1px solid rgba(255,255,255,0.14);">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="#F4C467" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                            Real-Time Private Chat
                        </span>
                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-medium text-white" style="background: rgba(255,255,255,0.08); border: 1px solid rgba(255,255,255,0.14);">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="#F4C467" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                            100% Privacy Control
                        </span>
                    </div>

                    <!-- Primary Google Play CTA + Android Badge -->
                    <div class="flex flex-wrap items-center gap-4 justify-center lg:justify-start mb-7">
                        <a href="https://play.google.com/store/apps/details?id=com.bandhanhub&hl=en_IN"
                           target="_blank"
                           rel="noopener noreferrer"
                           class="group bg-white px-6 py-3 rounded-2xl flex items-center gap-3.5 transition-all duration-300 transform hover:-translate-y-0.5"
                           style="border: 1.5px solid #F7D58B; box-shadow: 0 14px 28px -8px rgba(0,0,0,0.42);">
                            <svg class="w-7 h-7 flex-shrink-0" viewBox="0 0 24 24" fill="none">
                                <path d="M3.609 1.814L13.792 12 3.61 22.186a.996.996 0 01-.61-.92V2.734a1 1 0 01.609-.92z" fill="#4285F4"/>
                                <path d="M14.5 12.707l2.302 2.302-10.937 6.333 8.635-8.635z" fill="#EA4335"/>
                                <path d="M17.699 9.508l2.807 1.626a1 1 0 010 1.732l-2.807 1.626L15.206 12l2.493-2.492z" fill="#FBBC05"/>
                                <path d="M5.864 2.658L16.8 8.99l-2.302 2.302-8.634-8.634z" fill="#34A853"/>
                            </svg>
                            <div class="text-left leading-tight">
                                <div class="text-[10px] font-bold uppercase tracking-wider" style="color: #6E625E;">GET IT ON</div>
                                <div class="text-[18px] font-extrabold font-sans" style="color: #1A1412;">Google Play</div>
                            </div>
                            <span class="ml-1 w-7 h-7 rounded-full flex items-center justify-center transition-transform group-hover:translate-x-0.5" style="background: #FDF1F3; color: #8D102C;">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5L21 12m0 0l-7.5 7.5M21 12H3"/>
                                </svg>
                            </span>
                        </a>

                        <div class="text-left hidden sm:block">
                            <div class="text-xs font-bold" style="color: #F7D58B;">Free &amp; Official App</div>
                            <div class="text-[11px]" style="color: rgba(255,255,255,0.72);">Fast OTP Login &bull; Verified Profiles</div>
                        </div>
                    </div>

                    <!-- Luxury 3-Tile Stats Dock -->
                    <div class="grid grid-cols-3 gap-3 max-w-lg mx-auto lg:mx-0">
                        <!-- Rating -->
                        <div class="rounded-2xl px-3 py-3.5 text-center transition-all hover:bg-white/10" style="background: rgba(58,2,14,0.58); border: 1px solid rgba(244,196,103,0.30); box-shadow: inset 0 1px 0 rgba(255,255,255,0.08);">
                            <div class="inline-flex items-center justify-center gap-1.5 text-lg sm:text-[22px] font-black text-white leading-none mb-1">
                                <svg class="w-4 h-4 flex-shrink-0" fill="#F4C467" viewBox="0 0 24 24">
                                    <path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z"/>
                                </svg>
                                <span>4.8</span>
                            </div>
                            <div class="text-[11px] font-semibold tracking-wide" style="color: rgba(255,255,255,0.78);">App Rating</div>
                        </div>

                        <!-- Downloads -->
                        <div class="rounded-2xl px-3 py-3.5 text-center transition-all hover:bg-white/10" style="background: rgba(58,2,14,0.58); border: 1px solid rgba(244,196,103,0.30); box-shadow: inset 0 1px 0 rgba(255,255,255,0.08);">
                            <div class="inline-flex items-center justify-center gap-1.5 text-lg sm:text-[22px] font-black text-white leading-none mb-1">
                                <svg class="w-4 h-4 flex-shrink-0" fill="none" stroke="#F4C467" stroke-width="2.5" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v11m0 0l-4-4m4 4l4-4M5 20h14"/>
                                </svg>
                                <span>2M+</span>
                            </div>
                            <div class="text-[11px] font-semibold tracking-wide" style="color: rgba(255,255,255,0.78);">Downloads</div>
                        </div>

                        <!-- Rank -->
                        <div class="rounded-2xl px-3 py-3.5 text-center transition-all hover:bg-white/10" style="background: rgba(58,2,14,0.58); border: 1px solid rgba(244,196,103,0.30); box-shadow: inset 0 1px 0 rgba(255,255,255,0.08);">
                            <div class="inline-flex items-center justify-center gap-1.5 text-lg sm:text-[22px] font-black text-white leading-none mb-1">
                                <svg class="w-4 h-4 flex-shrink-0" fill="#F4C467" viewBox="0 0 24 24">
                                    <path d="M19 5h-2V3H7v2H5c-1.1 0-2 .9-2 2v1c0 2.55 1.92 4.63 4.39 4.94A5.01 5.01 0 0011 15.9V18H9v2h6v-2h-2v-2.1c1.95-.37 3.5-1.85 3.93-3.76C19.33 11.88 21 9.8 21 7.2V7c0-1.1-.9-2-2-2z"/>
                                </svg>
                                <span>#1</span>
                            </div>
                            <div class="text-[11px] font-semibold tracking-wide" style="color: rgba(255,255,255,0.78);">Matrimony App</div>
                        </div>
                    </div>
                </div>

                <!-- Right Column: Large Smartphone Showcase + Glowing Golden Heart -->
                <div class="lg:col-span-6 relative flex items-center justify-center section-reveal" style="transition-delay: 0.15s">
                    <!-- Glowing Golden Heart Outline Vector -->
                    <div class="absolute inset-0 flex items-center justify-center pointer-events-none">
                        <svg class="w-[360px] h-[320px] sm:w-[480px] sm:h-[400px]" viewBox="0 0 320 260" fill="none" style="filter: drop-shadow(0 0 14px rgba(247,210,130,0.65));">
                            <path d="M160 232C160 232 36 160 36 86C36 48 66 22 102 22C127 22 148 36 160 56C172 36 193 22 218 22C254 22 284 48 284 86C284 160 160 232 160 232Z" stroke="#F7D58B" stroke-opacity="0.65" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/>
                        </svg>
                    </div>

                    <div class="relative w-full max-w-[580px] py-2 flex items-center justify-center">
                        <img src="{{ asset('assets/images/phone.webp') }}"
                             alt="BandhanHub Mobile App"
                             class="relative z-20 w-full max-w-[420px] sm:max-w-[500px] lg:max-w-[560px] drop-shadow-2xl transform hover:scale-[1.03] transition-transform duration-500"
                             loading="lazy" />
                    </div>
                </div>

            </div>
        </div>
    </section>


@endsection
