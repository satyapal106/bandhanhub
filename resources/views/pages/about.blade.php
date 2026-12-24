@extends('layouts.app')

@section('title', 'About BandhanHub - Trusted Indian Matrimony by Sai Group')
@section('meta_description', 'Learn about BandhanHub by Sai Group and our mission to connect families across India with verified matrimonial profiles and privacy-first matchmaking.')
@section('meta_keywords', 'About BandhanHub, Sai Group matrimony, trusted marriage platform India, verified matchmaking, Indian shaadi company')
@section('schema_type', 'AboutPage')

@section('styles')
<style>
    /* Pure CSS Jharokha Arch Shape Styles with Dual-Tone Drop Shadow */
    .css-jharokha-container {
        position: relative;
        width: 100%;
        max-width: 400px;
        margin: 0 auto;
        filter: drop-shadow(0 20px 25px rgba(107, 5, 24, 0.22)) drop-shadow(0 10px 15px rgba(212, 175, 55, 0.35));
        transition: filter 0.5s ease;
    }
    
    .css-jharokha-container:hover {
        filter: drop-shadow(0 25px 35px rgba(107, 5, 24, 0.32)) drop-shadow(0 15px 25px rgba(212, 175, 55, 0.5));
    }

    .css-jharokha-frame {
        position: relative;
        width: 100%;
        height: 480px;
        background: linear-gradient(135deg, #F5D061 0%, #D4AF37 35%, #FFF3A8 70%, #B8860B 100%);
        clip-path: path('M 200,14 C 220,36 250,70 295,115 C 335,135 360,165 360,205 C 360,255 340,295 355,415 L 305,415 L 305,470 L 95,470 L 95,415 L 45,415 C 60,295 40,255 40,205 C 40,165 65,135 105,115 C 150,70 180,36 200,14 Z');
        padding: 5px;
    }

    .css-jharokha-inner {
        width: 100%;
        height: 100%;
        background: #ffffff;
        clip-path: path('M 200,18 C 218,39 247,72 291,116 C 330,136 354,165 354,204 C 354,253 335,292 350,411 L 301,411 L 301,465 L 99,465 L 99,411 L 50,411 C 65,292 46,253 46,204 C 48,165 72,136 111,116 C 158,72 187,39 200,18 Z');
        position: relative;
        overflow: hidden;
    }

    .css-jharokha-image {
        width: 100%;
        height: 100%;
        object-fit: cover;
        object-position: center;
        transition: transform 0.7s ease;
    }

    .css-jharokha-container:hover .css-jharokha-image {
        transform: scale(1.06);
    }
</style>
@endsection
@section('content')
    <!-- Hero Section -->
    <section class="relative bg-gradient-to-b from-[#FFFDF9] via-[#FFF9F2] to-[#FFF5EC] pt-24 lg:pt-28 pb-20 overflow-hidden">
        {{-- Delicate Floral Accents & Decorative Swirl Lines --}}
        <div class="absolute top-0 right-0 w-64 sm:w-96 h-64 sm:h-96 pointer-events-none opacity-40 mix-blend-multiply">
            <svg class="w-full h-full" viewBox="0 0 200 200" fill="none">
                <path d="M150,0 Q180,50 200,100 Q150,150 100,200" stroke="#D4AF37" stroke-width="0.5" stroke-dasharray="2 2"/>
                <circle cx="170" cy="40" r="25" fill="#FCE4EC" opacity="0.5"/>
                <circle cx="185" cy="70" r="18" fill="#FFF0F3" opacity="0.6"/>
                <path d="M160,20 Q140,40 150,70" stroke="#8C001C" stroke-width="1" stroke-linecap="round"/>
            </svg>
        </div>
        <div class="absolute bottom-12 left-0 w-64 sm:w-80 h-64 sm:h-80 pointer-events-none opacity-40">
            <svg class="w-full h-full" viewBox="0 0 200 200" fill="none">
                <circle cx="30" cy="170" r="35" fill="#FCE4EC" opacity="0.4"/>
                <path d="M0,150 Q50,160 80,200" stroke="#D4AF37" stroke-width="0.75"/>
            </svg>
        </div>

        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 relative z-10">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-12 items-center">
                
                {{-- Left Text & Action Column (col-span-7) --}}
                <div class="lg:col-span-7 text-left space-y-6">
                    
                    {{-- Top Pill Badge --}}
                    <div>
                        <span class="inline-flex items-center gap-1.5 bg-[#FFF8EA] border border-[#E6C665]/60 text-[#B8860B] font-bold text-xs tracking-wider uppercase px-4 py-1.5 rounded-full shadow-sm">
                            <svg class="w-3.5 h-3.5 text-[#B8860B] fill-current" viewBox="0 0 24 24">
                                <path d="M12 21.35l-1.45-1.32C5.4 15.36 2 12.28 2 8.5 2 5.42 4.42 3 7.5 3c1.74 0 3.41.81 4.5 2.09C13.09 3.81 14.76 3 16.5 3 19.58 3 22 5.42 22 8.5c0 3.78-3.4 6.86-8.55 11.54L12 21.35z"/>
                            </svg>
                            <span>Your Journey Starts Here</span>
                        </span>
                    </div>

                    {{-- Main Headline --}}
                    <h1 class="font-serif text-3xl sm:text-4xl lg:text-[48px] lg:leading-[60px] font-bold tracking-tight text-[#6B0518]">
                        Connecting Hearts,<br />
                        Creating <br />
                        <span class="font-serif text-[#D4AF37]">Forever Bonds</span>
                    </h1>

                    {{-- Gold Heart Flourish Divider Line --}}
                    <div class="flex items-center gap-3 pt-1">
                        <span class="w-16 sm:w-24 h-[1.5px] bg-gradient-to-r from-transparent to-[#D4AF37]"></span>
                        <svg class="w-4 h-4 text-[#D4AF37] fill-current filter drop-shadow-sm" viewBox="0 0 24 24">
                            <path d="M12 21.35l-1.45-1.32C5.4 15.36 2 12.28 2 8.5 2 5.42 4.42 3 7.5 3c1.74 0 3.41.81 4.5 2.09C13.09 3.81 14.76 3 16.5 3 19.58 3 22 5.42 22 8.5c0 3.78-3.4 6.86-8.55 11.54L12 21.35z"/>
                        </svg>
                        <span class="w-16 sm:w-24 h-[1.5px] bg-gradient-to-l from-transparent to-[#D4AF37]"></span>
                    </div>

                    {{-- Sub-description Paragraph --}}
                    <p class="text-gray-700 text-base sm:text-lg max-w-xl font-normal leading-relaxed">
                        BandhanHub is a trusted matrimonial platform dedicated to helping you find a life partner and build a beautiful future together.
                    </p>

                    {{-- Action Buttons --}}
                    <div class="pt-3 flex flex-wrap items-center gap-4">
                        <a href="{{ route('register') }}" class="bg-gradient-to-r from-[#6B0518] to-[#8C001C] hover:from-[#8C001C] hover:to-[#A80727] text-white font-bold text-sm px-6 py-3 rounded-xl shadow-sm flex items-center gap-2 transition-all">
                            <svg class="w-4 h-4 text-white fill-current" viewBox="0 0 24 24">
                                <path d="M12 21.35l-1.45-1.32C5.4 15.36 2 12.28 2 8.5 2 5.42 4.42 3 7.5 3c1.74 0 3.41.81 4.5 2.09C13.09 3.81 14.76 3 16.5 3 19.58 3 22 5.42 22 8.5c0 3.78-3.4 6.86-8.55 11.54L12 21.35z"/>
                            </svg>
                            <span>Start Your Journey</span>
                        </a>
                        <a href="{{ route('contact') }}" class="bg-white hover:bg-[#FFF0F3] text-[#6B0518] border border-[#6B0518] font-bold text-sm px-6 py-3 rounded-xl shadow-sm flex items-center gap-2 transition-all">
                            <svg class="w-4 h-4 text-[#6B0518] fill-current" viewBox="0 0 24 24">
                                <path d="M20 2H4c-1.1 0-1.99.9-1.99 2L2 22l4-4h14c1.1 0 2-.9 2-2V4c0-1.1-.9-2-2-2z"/>
                            </svg>
                            <span>Contact Us</span>
                        </a>
                    </div>
                </div>

                {{-- Right Jharokha Arch Photo Column (col-span-5) --}}
                <div class="lg:col-span-5 relative flex justify-center lg:justify-end">
                    
                    {{-- Ornate 4-Pointed Scalloped Indian Arch Container --}}
                    <div class="relative w-full max-w-md sm:max-w-lg lg:max-w-md py-2">
                        <svg viewBox="0 0 400 500" class="w-full h-auto drop-shadow-2xl overflow-visible">
                            <defs>
                                {{-- ClipPath for image matching 4-Pointed Scalloped Arch Silhouette --}}
                                <clipPath id="ornateIndianArchClip">
                                    <path d="M 200,42 
                                             C 215,62 235,82 258,92 
                                             C 280,103 312,118 335,148 
                                             C 352,175 352,205 325,240 
                                             C 355,275 365,315 340,355 
                                             C 312,390 260,420 200,458 
                                             C 140,420 88,390 60,355 
                                             C 35,315 45,275 75,240 
                                             C 48,205 48,175 65,148 
                                             C 88,118 120,103 142,92 
                                             C 165,82 185,62 200,42 Z" />
                                </clipPath>

                                {{-- Metallic 3D Gold Gradient --}}
                                <linearGradient id="ornateGoldGrad" x1="0%" y1="0%" x2="100%" y2="100%">
                                    <stop offset="0%" stop-color="#FFE79A" />
                                    <stop offset="25%" stop-color="#F5D061" />
                                    <stop offset="50%" stop-color="#D4AF37" />
                                    <stop offset="75%" stop-color="#FFF3A8" />
                                    <stop offset="100%" stop-color="#B8860B" />
                                </linearGradient>

                                {{-- Maroon Ribbon Accent Gradient --}}
                                <linearGradient id="maroonRibbonGrad" x1="0%" y1="0%" x2="100%" y2="100%">
                                    <stop offset="0%" stop-color="#8C001C" />
                                    <stop offset="100%" stop-color="#5C0012" />
                                </linearGradient>

                                {{-- Soft Outer Glow Halo Filter --}}
                                <filter id="softOuterGlow" x="-30%" y="-30%" width="160%" height="160%">
                                    <feGaussianBlur stdDeviation="12" result="blur" />
                                    <feComposite in="SourceGraphic" in2="blur" operator="over" />
                                </filter>
                            </defs>

                            {{-- Background Soft Halo Atmosphere --}}
                            <path d="M 200,42 C 215,62 235,82 258,92 C 280,103 312,118 335,148 C 352,175 352,205 325,240 C 355,275 365,315 340,355 C 312,390 260,420 200,458 C 140,420 88,390 60,355 C 35,315 45,275 75,240 C 48,205 48,175 65,148 C 88,118 120,103 142,92 C 165,82 185,62 200,42 Z"
                                  fill="none" stroke="#D4AF37" stroke-width="24" opacity="0.2" filter="url(#softOuterGlow)" />

                            {{-- Background Dots Motif --}}
                            <g fill="#D4AF37" opacity="0.45">
                                <circle cx="20" cy="310" r="2.5"/><circle cx="35" cy="325" r="2"/><circle cx="15" cy="340" r="3"/>
                                <circle cx="30" cy="355" r="2"/><circle cx="45" cy="370" r="2.5"/>
                                <circle cx="380" cy="180" r="2"/><circle cx="390" cy="195" r="2.5"/><circle cx="370" cy="210" r="1.5"/>
                            </g>

                            {{-- Inner Dark Maroon Accent Ribbon Border --}}
                            <path d="M 200,42 C 215,62 235,82 258,92 C 280,103 312,118 335,148 C 352,175 352,205 325,240 C 355,275 365,315 340,355 C 312,390 260,420 200,458 C 140,420 88,390 60,355 C 35,315 45,275 75,240 C 48,205 48,175 65,148 C 88,118 120,103 142,92 C 165,82 185,62 200,42 Z"
                                  fill="none" stroke="url(#maroonRibbonGrad)" stroke-width="16" stroke-linejoin="round" />

                            {{-- Clipped Photo inside Arch --}}
                            <image href="{{ asset('assets/images/wedding_hands_holding.jpg') }}" 
                                   x="0" y="0" width="400" height="500" 
                                   preserveAspectRatio="xMidYMid slice" 
                                   clip-path="url(#ornateIndianArchClip)" />

                            {{-- Outer Metallic Gold Frame Border --}}
                            <path d="M 200,42 C 215,62 235,82 258,92 C 280,103 312,118 335,148 C 352,175 352,205 325,240 C 355,275 365,315 340,355 C 312,390 260,420 200,458 C 140,420 88,390 60,355 C 35,315 45,275 75,240 C 48,205 48,175 65,148 C 88,118 120,103 142,92 C 165,82 185,62 200,42 Z"
                                  fill="none" stroke="url(#ornateGoldGrad)" stroke-width="7" stroke-linejoin="round" />



                            {{-- Top Peak Gold & Maroon Heart Crown Badge --}}
                            <g transform="translate(200, 36)">
                                <circle cx="0" cy="-6" r="4" fill="url(#ornateGoldGrad)"/>
                                <path d="M 0,-15 C -8,-25 -16,-12 0,0 C 16,-12 8,-25 0,-15 Z" fill="url(#ornateGoldGrad)"/>
                                <path d="M 0,-13 C -6,-21 -12,-10 0,-2 C 12,-10 6,-21 0,-13 Z" fill="#8C001C"/>
                            </g>

                            {{-- Bottom Center Maroon Diamond Drop Motif --}}
                            <g transform="translate(200, 475)">
                                <polygon points="0,0 5,7 0,14 -5,7" fill="#8C001C" stroke="url(#ornateGoldGrad)" stroke-width="1"/>
                            </g>


                        </svg>
                    </div>
                </div>

            </div>



        </div>


    </section>

    <!-- Company Introduction -->
    <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-16">
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-12 items-center">
            <div class="animate-fadeInUp">
                <span class="text-xs font-bold text-gold uppercase tracking-widest mb-2 block">Our Story</span>
                <h2 class="font-serif text-3xl sm:text-4xl font-bold text-maroon mb-6">
                    A Journey Built on Trust & Love
                </h2>
                <div class="space-y-4 text-gray-600 leading-relaxed">
                    <p>
                        Founded in 2010, BandhanHub began as a small initiative to help
                        families find suitable matches for their children through
                        verified profiles and traditional values. What started as a
                        local service in Mumbai quickly grew into India's most trusted
                        matrimonial platform.
                    </p>
                    <p>
                        Today, we serve over
                        <span class="font-semibold text-maroon">5 million registered users</span>
                        across 150+ countries, with a success rate of 98% in finding
                        compatible matches. Our AI-powered matchmaking engine, combined
                        with our team of dedicated relationship managers, ensures that
                        every profile gets the personal attention it deserves.
                    </p>
                    <p>
                        We believe that marriage is not just a union of two individuals,
                        but a sacred bond between two families. That's why we go beyond
                        algorithms to understand cultural nuances, family values, and
                        individual preferences.
                    </p>
                </div>
            </div>
            <div class="animate-fadeInUp" style="animation-delay: 0.2s">
                <div class="relative">
                    <div class="bg-gradient-to-br from-maroon/5 to-gold/10 rounded-3xl p-2">
                        <img src="https://images.unsplash.com/photo-1519741497674-611481863552?w=800&h=600&fit=crop"
                            alt="Wedding" class="w-full h-80 lg:h-96 object-cover rounded-2xl shadow-lg" />
                    </div>
                    <div class="absolute -bottom-6 -right-6 bg-white rounded-2xl shadow-xl p-4 border border-gold/10">
                        <div class="flex items-center gap-3">
                            <div class="w-12 h-12 rounded-full bg-gold/10 flex items-center justify-center">
                                <svg class="w-6 h-6 text-gold" fill="currentColor" viewBox="0 0 24 24">
                                    <path
                                        d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z" />
                                </svg>
                            </div>
                            <div>
                                <p class="text-2xl font-bold text-maroon">25K+</p>
                                <p class="text-xs text-gray-500">Successful Marriages</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Mission & Vision -->
    <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-16">
        <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
            <!-- Mission -->
            <div
                class="bg-gradient-to-br from-maroon to-darkgray rounded-2xl p-8 lg:p-10 relative overflow-hidden card-hover animate-fadeInUp">
                <div class="pattern-overlay absolute inset-0 opacity-20"></div>
                <div class="relative z-10">
                    <div class="w-14 h-14 rounded-full bg-white/10 flex items-center justify-center mb-6">
                        <svg class="w-7 h-7 text-gold" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                                d="M13 10V3L4 14h7v7l9-11h-7z" />
                        </svg>
                    </div>
                    <h3 class="font-serif text-2xl font-bold text-white mb-4">
                        Our Mission
                    </h3>
                    <p class="text-white/80 leading-relaxed">
                        To create a safe, trustworthy, and premium matrimonial platform
                        where tradition meets modern technology. We are committed to
                        helping every individual find their perfect life partner through
                        verified profiles, AI-powered compatibility matching, and
                        personalized relationship management.
                    </p>
                </div>
            </div>
            <!-- Vision -->
            <div class="bg-gradient-to-br from-gold to-gold-light rounded-2xl p-8 lg:p-10 relative overflow-hidden card-hover animate-fadeInUp"
                style="animation-delay: 0.15s">
                <div class="pattern-overlay absolute inset-0 opacity-10"></div>
                <div class="relative z-10">
                    <div class="w-14 h-14 rounded-full bg-maroon/20 flex items-center justify-center mb-6">
                        <svg class="w-7 h-7 text-maroon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                                d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                                d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                        </svg>
                    </div>
                    <h3 class="font-serif text-2xl font-bold text-maroon mb-4">
                        Our Vision
                    </h3>
                    <p class="text-maroon/80 leading-relaxed">
                        To become the world's most loved and trusted matrimonial
                        service, setting new standards in privacy, verification, and
                        matchmaking excellence. We envision a future where every
                        individual, regardless of location or background, can find their
                        soulmate with ease and confidence.
                    </p>
                </div>
            </div>
        </div>
    </section>

    <!-- Why Choose Us -->
    <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-16">
        <div class="text-center mb-16">
            <span class="text-xs font-bold text-gold uppercase tracking-widest mb-2 block">Why Choose Us</span>
            <h2 class="font-serif text-3xl sm:text-4xl font-bold text-maroon mb-4">
                What Makes Us Different
            </h2>
            <p class="text-gray-500 max-w-lg mx-auto">
                We combine decades of matrimonial expertise with cutting-edge
                technology to deliver unmatched matchmaking experiences.
            </p>
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-8">
            <div class="card-hover bg-white rounded-2xl p-8 shadow-sm border border-gold/5 animate-fadeInUp">
                <div class="w-16 h-16 mx-auto mb-6 rounded-2xl bg-maroon/10 flex items-center justify-center">
                    <svg class="w-8 h-8 text-maroon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                            d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                    </svg>
                </div>
                <h3 class="font-serif text-xl font-bold text-maroon mb-3 text-center">
                    100% Verified Profiles
                </h3>
                <p class="text-gray-500 text-sm text-center leading-relaxed">
                    Every profile undergoes rigorous 3-step verification including ID,
                    education, and employment checks for your absolute safety and
                    peace of mind.
                </p>
            </div>
            <div class="card-hover bg-white rounded-2xl p-8 shadow-sm border border-gold/5 animate-fadeInUp"
                style="animation-delay: 0.1s">
                <div class="w-16 h-16 mx-auto mb-6 rounded-2xl bg-gold/10 flex items-center justify-center">
                    <svg class="w-8 h-8 text-gold" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                            d="M9.75 17L9 20l-1 1h8l-1-1-.75-3M3 13h18M5 17h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                    </svg>
                </div>
                <h3 class="font-serif text-xl font-bold text-maroon mb-3 text-center">
                    AI-Powered Matching
                </h3>
                <p class="text-gray-500 text-sm text-center leading-relaxed">
                    Our proprietary AI engine analyzes 150+ compatibility factors to
                    suggest the most suitable matches tailored specifically to your
                    preferences.
                </p>
            </div>
            <div class="card-hover bg-white rounded-2xl p-8 shadow-sm border border-gold/5 animate-fadeInUp"
                style="animation-delay: 0.2s">
                <div class="w-16 h-16 mx-auto mb-6 rounded-2xl bg-maroon/10 flex items-center justify-center">
                    <svg class="w-8 h-8 text-maroon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                            d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                    </svg>
                </div>
                <h3 class="font-serif text-xl font-bold text-maroon mb-3 text-center">
                    Privacy Protected
                </h3>
                <p class="text-gray-500 text-sm text-center leading-relaxed">
                    Your personal information is encrypted with 256-bit SSL. Control
                    who sees your profile and photos with our advanced privacy
                    settings.
                </p>
            </div>
            <div class="card-hover bg-white rounded-2xl p-8 shadow-sm border border-gold/5 animate-fadeInUp"
                style="animation-delay: 0.3s">
                <div class="w-16 h-16 mx-auto mb-6 rounded-2xl bg-gold/10 flex items-center justify-center">
                    <svg class="w-8 h-8 text-gold" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                            d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z" />
                    </svg>
                </div>
                <h3 class="font-serif text-xl font-bold text-maroon mb-3 text-center">
                    24/7 Support
                </h3>
                <p class="text-gray-500 text-sm text-center leading-relaxed">
                    Our dedicated relationship managers are available round the clock
                    to guide you through every step of your matrimonial journey.
                </p>
            </div>
            <div class="card-hover bg-white rounded-2xl p-8 shadow-sm border border-gold/5 animate-fadeInUp"
                style="animation-delay: 0.4s">
                <div class="w-16 h-16 mx-auto mb-6 rounded-2xl bg-maroon/10 flex items-center justify-center">
                    <svg class="w-8 h-8 text-maroon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                            d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z" />
                    </svg>
                </div>
                <h3 class="font-serif text-xl font-bold text-maroon mb-3 text-center">
                    Horoscope Matching
                </h3>
                <p class="text-gray-500 text-sm text-center leading-relaxed">
                    Traditional Kundali matching by expert astrologers combined with
                    modern compatibility algorithms for the perfect balance.
                </p>
            </div>
            <div class="card-hover bg-white rounded-2xl p-8 shadow-sm border border-gold/5 animate-fadeInUp"
                style="animation-delay: 0.5s">
                <div class="w-16 h-16 mx-auto mb-6 rounded-2xl bg-gold/10 flex items-center justify-center">
                    <svg class="w-8 h-8 text-gold" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                            d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z" />
                    </svg>
                </div>
                <h3 class="font-serif text-xl font-bold text-maroon mb-3 text-center">
                    Family Involvement
                </h3>
                <p class="text-gray-500 text-sm text-center leading-relaxed">
                    Special features for parents and family members to participate in
                    the matchmaking process, respecting Indian traditions.
                </p>
            </div>
        </div>
    </section>

    <!-- Trusted Statistics -->
    <section class="py-16 lg:py-20 bg-gradient-to-br from-maroon to-darkgray relative overflow-hidden">
        <div class="pattern-overlay absolute inset-0 opacity-10"></div>
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 relative z-10">
            <div class="text-center mb-12">
                <h2 class="font-serif text-3xl sm:text-4xl font-bold text-white mb-4">
                    Trusted by Millions
                </h2>
                <p class="text-white/70 max-w-lg mx-auto">
                    Our numbers speak for themselves. Join the community that's
                    creating lasting bonds across the world.
                </p>
            </div>
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-8">
                <div class="text-center animate-fadeInUp">
                    <div class="text-4xl lg:text-5xl font-bold gold-gradient-text mb-2" data-count="5">
                        0
                    </div>
                    <div class="text-white/60 text-sm font-medium">
                        Million+ Profiles
                    </div>
                </div>
                <div class="text-center animate-fadeInUp" style="animation-delay: 0.1s">
                    <div class="text-4xl lg:text-5xl font-bold gold-gradient-text mb-2" data-count="25">
                        0
                    </div>
                    <div class="text-white/60 text-sm font-medium">
                        Thousand+ Weddings
                    </div>
                </div>
                <div class="text-center animate-fadeInUp" style="animation-delay: 0.2s">
                    <div class="text-4xl lg:text-5xl font-bold gold-gradient-text mb-2" data-count="150">
                        0
                    </div>
                    <div class="text-white/60 text-sm font-medium">
                        Countries Covered
                    </div>
                </div>
                <div class="text-center animate-fadeInUp" style="animation-delay: 0.3s">
                    <div class="text-4xl lg:text-5xl font-bold gold-gradient-text mb-2" data-count="98">
                        0
                    </div>
                    <div class="text-white/60 text-sm font-medium">
                        Satisfaction Rate %
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection
