@extends('layouts.app')

@section('title', 'Real Matrimony Success Stories - BandhanHub')
@section('meta_description', 'Read inspiring wedding and engagement stories of couples who found their trusted life partner through BandhanHub verified matchmaking.')
@section('meta_keywords', 'BandhanHub success stories, real marriage stories, happy couples matrimony India, BandhanHub reviews')
@section('schema_type', 'CollectionPage')

@section('content')
    <!-- Banner Header -->
    <section class="relative py-16 lg:py-24 bg-gradient-to-b from-[#FFF7F4] via-[#FDF3F0] to-[#FFF7F4] overflow-hidden">
        <!-- Background Floral Watermarks -->
        <div class="absolute top-0 left-0 w-72 h-72 pointer-events-none opacity-25">
            <svg class="w-full h-full text-rose-300" viewBox="0 0 200 200" fill="none" stroke="currentColor">
                <circle cx="40" cy="40" r="30" stroke-width="0.8" stroke-dasharray="2 2"/>
                <path d="M 0 60 C 50 60 80 100 100 160 M 20 0 C 80 40 100 100 120 180" stroke-width="0.8"/>
            </svg>
        </div>
        <div class="absolute bottom-0 right-0 w-72 h-72 pointer-events-none opacity-25 transform scale-x-[-1] scale-y-[-1]">
            <svg class="w-full h-full text-rose-300" viewBox="0 0 200 200" fill="none" stroke="currentColor">
                <circle cx="40" cy="40" r="30" stroke-width="0.8" stroke-dasharray="2 2"/>
                <path d="M 0 60 C 50 60 80 100 100 160 M 20 0 C 80 40 100 100 120 180" stroke-width="0.8"/>
            </svg>
        </div>

        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 text-center relative z-10">
            <div class="flex items-center justify-center gap-2 mb-2">
                <span class="w-8 h-[1px] bg-gold/60"></span>
                <svg class="w-4 h-4 text-gold fill-current" viewBox="0 0 24 24">
                    <path d="M12 21.35l-1.45-1.32C5.4 15.36 2 12.28 2 8.5 2 5.42 4.42 3 7.5 3c1.74 0 3.41.81 4.5 2.09C13.09 3.81 14.76 3 16.5 3 19.58 3 22 5.42 22 8.5c0 3.78-3.4 6.86-8.55 11.54L12 21.35z"/>
                </svg>
                <span class="w-8 h-[1px] bg-gold/60"></span>
            </div>
            <h1 class="font-serif text-4xl sm:text-5xl lg:text-6xl font-bold text-maroon mb-4 tracking-tight">
                Success Stories
            </h1>
            <p class="text-gray-600 text-base sm:text-lg max-w-2xl mx-auto font-medium">
                Read inspiring journeys of couples who found their soulmates through BandhanHub.
            </p>
        </div>
    </section>

    <!-- Success Stories Grid Section -->
    <section class="py-16 lg:py-20 bg-cream">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">

            @if($stories && $stories->count() > 0)
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8">
                    @foreach($stories as $story)
                        <div class="bg-white rounded-xl overflow-hidden shadow-sm border-t-[3px] border-b-[3px] border-gold border-x-transparent flex flex-col justify-between">
                            <div class="relative">
                                @if($story->image)
                                    <img src="{{ asset('storage/' . $story->image) }}" alt="{{ $story->title ?? 'Couple' }}" class="w-full h-72 object-cover object-top" />
                                @else
                                    <img src="https://image.qwenlm.ai/public_source/ebbee6ce-badb-4b0e-9604-651a7aa143a3/126ff8f7a-d0eb-44cd-a39b-3a4f5536aeff.png" alt="Success Story" class="w-full h-72 object-cover object-top" />
                                @endif
                                
                                <svg class="absolute -bottom-1 inset-x-0 w-full h-6 text-white fill-current" viewBox="0 0 100 20" preserveAspectRatio="none">
                                    <path d="M0 0 Q50 20 100 0 L100 20 L0 20 Z"/>
                                </svg>

                                <div class="absolute top-0 left-5 z-20">
                                    <div class="w-8 h-11 bg-maroon text-white flex items-center justify-center shadow-md relative" style="clip-path: polygon(0 0, 100% 0, 100% 100%, 50% 85%, 0 100%);">
                                        <svg class="w-4 h-4 text-white fill-current" viewBox="0 0 24 24">
                                            <path d="M12 21.35l-1.45-1.32C5.4 15.36 2 12.28 2 8.5 2 5.42 4.42 3 7.5 3c1.74 0 3.41.81 4.5 2.09C13.09 3.81 14.76 3 16.5 3 19.58 3 22 5.42 22 8.5c0 3.78-3.4 6.86-8.55 11.54L12 21.35z"/>
                                        </svg>
                                    </div>
                                </div>
                            </div>

                            <div class="relative z-10 -mt-6 mx-auto w-12 h-12 rounded-full bg-maroon border-2 border-white shadow-md flex items-center justify-center text-white">
                                <svg class="w-5 h-5 text-white fill-current" viewBox="0 0 24 24">
                                    <path d="M14.017 21v-7.391c0-5.704 3.731-9.57 8.983-10.609l.995 2.151c-2.432.917-3.995 3.638-3.995 5.849h4v10h-9.983zm-14.017 0v-7.391c0-5.704 3.748-9.57 9-10.609l.996 2.151c-2.433.917-3.996 3.638-3.996 5.849h3.983v10h-9.983z"/>
                                </svg>
                            </div>

                            <div class="p-6 pt-3 text-center flex-1 flex flex-col justify-between">
                                <div>
                                    <h3 class="font-serif text-xl font-bold text-maroon mb-1">
                                        {{ $story->title ?? 'Happy Couple' }}
                                    </h3>
                                    @if($story->wedding_date)
                                        <p class="text-xs text-gold font-semibold mb-3">
                                            Married on {{ \Carbon\Carbon::parse($story->wedding_date)->format('M d, Y') }}
                                        </p>
                                    @endif
                                    <p class="text-xs sm:text-sm text-gray-600 italic leading-relaxed px-2 mb-4">
                                        "{{ Str::limit($story->story ?? $story->content ?? 'We found our dream partner through BandhanHub. Truly grateful!', 180) }}"
                                    </p>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>

                <div class="mt-12">
                    {{ $stories->links() }}
                </div>
            @else
                <!-- Fallback Mock Stories Grid when database has no stories -->
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8">
                    <!-- Story 1 -->
                    <div class="bg-white rounded-xl overflow-hidden shadow-sm border-t-[3px] border-b-[3px] border-gold border-x-transparent flex flex-col justify-between">
                        <div class="relative">
                            <img src="https://image.qwenlm.ai/public_source/ebbee6ce-badb-4b0e-9604-651a7aa143a3/126ff8f7a-d0eb-44cd-a39b-3a4f5536aeff.png" alt="Priya & Rahul" class="w-full h-72 object-cover object-top" />
                            <svg class="absolute -bottom-1 inset-x-0 w-full h-6 text-white fill-current" viewBox="0 0 100 20" preserveAspectRatio="none">
                                <path d="M0 0 Q50 20 100 0 L100 20 L0 20 Z"/>
                            </svg>
                            <div class="absolute top-0 left-5 z-20">
                                <div class="w-8 h-11 bg-maroon text-white flex items-center justify-center shadow-md relative" style="clip-path: polygon(0 0, 100% 0, 100% 100%, 50% 85%, 0 100%);">
                                    <svg class="w-4 h-4 text-white fill-current" viewBox="0 0 24 24">
                                        <path d="M12 21.35l-1.45-1.32C5.4 15.36 2 12.28 2 8.5 2 5.42 4.42 3 7.5 3c1.74 0 3.41.81 4.5 2.09C13.09 3.81 14.76 3 16.5 3 19.58 3 22 5.42 22 8.5c0 3.78-3.4 6.86-8.55 11.54L12 21.35z"/>
                                    </svg>
                                </div>
                            </div>
                        </div>
                        <div class="relative z-10 -mt-6 mx-auto w-12 h-12 rounded-full bg-maroon border-2 border-white shadow-md flex items-center justify-center text-white">
                            <svg class="w-5 h-5 text-white fill-current" viewBox="0 0 24 24">
                                <path d="M14.017 21v-7.391c0-5.704 3.731-9.57 8.983-10.609l.995 2.151c-2.432.917-3.995 3.638-3.995 5.849h4v10h-9.983zm-14.017 0v-7.391c0-5.704 3.748-9.57 9-10.609l.996 2.151c-2.433.917-3.996 3.638-3.996 5.849h3.983v10h-9.983z"/>
                            </svg>
                        </div>
                        <div class="p-6 pt-3 text-center flex-1 flex flex-col justify-between">
                            <div>
                                <h3 class="font-serif text-xl font-bold text-maroon mb-1">Priya & Rahul</h3>
                                <div class="flex items-center justify-center gap-1 text-xs text-gray-500 font-medium mb-3">
                                    <span>Mumbai, Maharashtra</span>
                                </div>
                                <p class="text-xs sm:text-sm text-gray-600 italic leading-relaxed px-2 mb-4">
                                    "We connected on BandhanHub in 2024 and instantly knew we were meant for each other. The platform's horoscope matching feature confirmed our compatibility."
                                </p>
                            </div>
                        </div>
                    </div>

                    <!-- Story 2 -->
                    <div class="bg-white rounded-xl overflow-hidden shadow-sm border-t-[3px] border-b-[3px] border-gold border-x-transparent flex flex-col justify-between">
                        <div class="relative">
                            <img src="https://image.qwenlm.ai/public_source/ebbee6ce-badb-4b0e-9604-651a7aa143a3/133a7e25e-b545-41cd-8cfc-e7a96daf953b.png" alt="Sneha & Arjun" class="w-full h-72 object-cover object-top" />
                            <svg class="absolute -bottom-1 inset-x-0 w-full h-6 text-white fill-current" viewBox="0 0 100 20" preserveAspectRatio="none">
                                <path d="M0 0 Q50 20 100 0 L100 20 L0 20 Z"/>
                            </svg>
                            <div class="absolute top-0 left-5 z-20">
                                <div class="w-8 h-11 bg-maroon text-white flex items-center justify-center shadow-md relative" style="clip-path: polygon(0 0, 100% 0, 100% 100%, 50% 85%, 0 100%);">
                                    <svg class="w-4 h-4 text-white fill-current" viewBox="0 0 24 24">
                                        <path d="M12 21.35l-1.45-1.32C5.4 15.36 2 12.28 2 8.5 2 5.42 4.42 3 7.5 3c1.74 0 3.41.81 4.5 2.09C13.09 3.81 14.76 3 16.5 3 19.58 3 22 5.42 22 8.5c0 3.78-3.4 6.86-8.55 11.54L12 21.35z"/>
                                    </svg>
                                </div>
                            </div>
                        </div>
                        <div class="relative z-10 -mt-6 mx-auto w-12 h-12 rounded-full bg-maroon border-2 border-white shadow-md flex items-center justify-center text-white">
                            <svg class="w-5 h-5 text-white fill-current" viewBox="0 0 24 24">
                                <path d="M14.017 21v-7.391c0-5.704 3.731-9.57 8.983-10.609l.995 2.151c-2.432.917-3.995 3.638-3.995 5.849h4v10h-9.983zm-14.017 0v-7.391c0-5.704 3.748-9.57 9-10.609l.996 2.151c-2.433.917-3.996 3.638-3.996 5.849h3.983v10h-9.983z"/>
                            </svg>
                        </div>
                        <div class="p-6 pt-3 text-center flex-1 flex flex-col justify-between">
                            <div>
                                <h3 class="font-serif text-xl font-bold text-maroon mb-1">Sneha & Arjun</h3>
                                <div class="flex items-center justify-center gap-1 text-xs text-gray-500 font-medium mb-3">
                                    <span>Bangalore, Karnataka</span>
                                </div>
                                <p class="text-xs sm:text-sm text-gray-600 italic leading-relaxed px-2 mb-4">
                                    "BandhanHub's personalized matchmaking was a game-changer. Our relationship manager understood exactly what we were looking for."
                                </p>
                            </div>
                        </div>
                    </div>

                    <!-- Story 3 -->
                    <div class="bg-white rounded-xl overflow-hidden shadow-sm border-t-[3px] border-b-[3px] border-gold border-x-transparent flex flex-col justify-between">
                        <div class="relative">
                            <img src="https://image.qwenlm.ai/public_source/ebbee6ce-badb-4b0e-9604-651a7aa143a3/13710790a-5003-4afc-b074-b68676579e6a.png" alt="Divya & Karthik" class="w-full h-72 object-cover object-top" />
                            <svg class="absolute -bottom-1 inset-x-0 w-full h-6 text-white fill-current" viewBox="0 0 100 20" preserveAspectRatio="none">
                                <path d="M0 0 Q50 20 100 0 L100 20 L0 20 Z"/>
                            </svg>
                            <div class="absolute top-0 left-5 z-20">
                                <div class="w-8 h-11 bg-maroon text-white flex items-center justify-center shadow-md relative" style="clip-path: polygon(0 0, 100% 0, 100% 100%, 50% 85%, 0 100%);">
                                    <svg class="w-4 h-4 text-white fill-current" viewBox="0 0 24 24">
                                        <path d="M12 21.35l-1.45-1.32C5.4 15.36 2 12.28 2 8.5 2 5.42 4.42 3 7.5 3c1.74 0 3.41.81 4.5 2.09C13.09 3.81 14.76 3 16.5 3 19.58 3 22 5.42 22 8.5c0 3.78-3.4 6.86-8.55 11.54L12 21.35z"/>
                                    </svg>
                                </div>
                            </div>
                        </div>
                        <div class="relative z-10 -mt-6 mx-auto w-12 h-12 rounded-full bg-maroon border-2 border-white shadow-md flex items-center justify-center text-white">
                            <svg class="w-5 h-5 text-white fill-current" viewBox="0 0 24 24">
                                <path d="M14.017 21v-7.391c0-5.704 3.731-9.57 8.983-10.609l.995 2.151c-2.432.917-3.995 3.638-3.995 5.849h4v10h-9.983zm-14.017 0v-7.391c0-5.704 3.748-9.57 9-10.609l.996 2.151c-2.433.917-3.996 3.638-3.996 5.849h3.983v10h-9.983z"/>
                            </svg>
                        </div>
                        <div class="p-6 pt-3 text-center flex-1 flex flex-col justify-between">
                            <div>
                                <h3 class="font-serif text-xl font-bold text-maroon mb-1">Divya & Karthik</h3>
                                <div class="flex items-center justify-center gap-1 text-xs text-gray-500 font-medium mb-3">
                                    <span>Delhi, India</span>
                                </div>
                                <p class="text-xs sm:text-sm text-gray-600 italic leading-relaxed px-2 mb-4">
                                    "From the first conversation to our grand wedding, everything was magical. BandhanHub's verified profiles gave us confidence from day one."
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
            @endif

        </div>
    </section>
@endsection
