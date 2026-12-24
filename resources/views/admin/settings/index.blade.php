@extends('layouts.admin')

@section('title', 'Site Settings & Enterprise CMS')
@section('page-title', 'Site Settings & CMS')

@section('content')
<div class="mb-6 flex flex-col md:flex-row md:items-center justify-between gap-4">
    <div>
        <p class="text-sm text-gray-400">Manage BandhanHub's homepage hero banner, SEO configurations, contact details, and general branding from a single centralized suite.</p>
    </div>
</div>

@if($errors->any())
<div class="mb-6 p-4 bg-red-500/10 border border-red-500/20 text-red-400 rounded-xl text-sm">
    <p class="font-bold mb-1">Please fix the following validation errors:</p>
    <ul class="list-disc list-inside space-y-1 text-xs">
        @foreach($errors->all() as $error)
            <li>{{ $error }}</li>
        @endforeach
    </ul>
</div>
@endif

<!-- Tab Navigation -->
<div class="flex flex-wrap items-center gap-2 border-b border-[#333333] pb-4 mb-6">
    <a href="{{ route('admin.settings.index', ['tab' => 'hero']) }}"
       class="px-5 py-2.5 rounded-xl text-sm font-semibold transition flex items-center gap-2 {{ $activeTab === 'hero' ? 'bg-maroon text-white shadow-lg shadow-maroon/30' : 'bg-[#1c1c1c] text-gray-400 hover:text-white hover:bg-[#252525]' }}">
        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
        Hero Banner Section
    </a>
    <a href="{{ route('admin.settings.index', ['tab' => 'general']) }}"
       class="px-5 py-2.5 rounded-xl text-sm font-semibold transition flex items-center gap-2 {{ $activeTab === 'general' ? 'bg-maroon text-white shadow-lg shadow-maroon/30' : 'bg-[#1c1c1c] text-gray-400 hover:text-white hover:bg-[#252525]' }}">
        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
        General Branding
    </a>
    <a href="{{ route('admin.settings.index', ['tab' => 'seo']) }}"
       class="px-5 py-2.5 rounded-xl text-sm font-semibold transition flex items-center gap-2 {{ $activeTab === 'seo' ? 'bg-maroon text-white shadow-lg shadow-maroon/30' : 'bg-[#1c1c1c] text-gray-400 hover:text-white hover:bg-[#252525]' }}">
        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
        SEO & Meta
    </a>
    <a href="{{ route('admin.settings.index', ['tab' => 'contact']) }}"
       class="px-5 py-2.5 rounded-xl text-sm font-semibold transition flex items-center gap-2 {{ $activeTab === 'contact' ? 'bg-maroon text-white shadow-lg shadow-maroon/30' : 'bg-[#1c1c1c] text-gray-400 hover:text-white hover:bg-[#252525]' }}">
        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
        Contact Information
    </a>
    <a href="{{ route('admin.settings.index', ['tab' => 'social']) }}"
       class="px-5 py-2.5 rounded-xl text-sm font-semibold transition flex items-center gap-2 {{ $activeTab === 'social' ? 'bg-maroon text-white shadow-lg shadow-maroon/30' : 'bg-[#1c1c1c] text-gray-400 hover:text-white hover:bg-[#252525]' }}">
        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.828 10.172a4 4 0 00-5.656 0l-4 4a4 4 0 105.656 5.656l1.102-1.101m-.758-4.899a4 4 0 005.656 0l4-4a4 4 0 00-5.656-5.656l-1.1 1.1"/></svg>
        Social Media Links
    </a>
    <a href="{{ route('admin.settings.index', ['tab' => 'footer']) }}"
       class="px-5 py-2.5 rounded-xl text-sm font-semibold transition flex items-center gap-2 {{ $activeTab === 'footer' ? 'bg-maroon text-white shadow-lg shadow-maroon/30' : 'bg-[#1c1c1c] text-gray-400 hover:text-white hover:bg-[#252525]' }}">
        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
        Footer & Copyright
    </a>
    <a href="{{ route('admin.settings.index', ['tab' => 'payment']) }}"
       class="px-5 py-2.5 rounded-xl text-sm font-semibold transition flex items-center gap-2 {{ $activeTab === 'payment' ? 'bg-maroon text-white shadow-lg shadow-maroon/30' : 'bg-[#1c1c1c] text-gray-400 hover:text-white hover:bg-[#252525]' }}">
        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"/></svg>
        Payment Gateway
        <span class="ml-1 text-[10px] px-1.5 py-0.5 rounded-full font-bold uppercase {{ ($activePaymentGateway ?? 'razorpay') === 'razorpay' ? 'bg-emerald-500/20 text-emerald-400 border border-emerald-500/30' : 'bg-blue-500/20 text-blue-400 border border-blue-500/30' }}">
            {{ strtoupper($activePaymentGateway ?? 'razorpay') }}
        </span>
    </a>
</div>

<form action="{{ route('admin.settings.update') }}" method="POST" enctype="multipart/form-data">
    @csrf
    <input type="hidden" name="tab" value="{{ $activeTab }}">

    @if($activeTab === 'hero')
    <!-- HERO SECTION TAB -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Left: Controls & Uploads (2 Columns) -->
        <div class="lg:col-span-2 space-y-6">
            
            <!-- Focal Point & Opacity Controls Card -->
            <div class="bg-[#1c1c1c] rounded-2xl border border-[#333333] p-6 shadow-xl">
                <h3 class="text-base font-bold text-white mb-1 flex items-center gap-2">
                    <span class="w-2 h-2 rounded-full bg-gold inline-block"></span>
                    Focal Point (`object-position`) & Opacity Coordinates
                </h3>
                <p class="text-xs text-gray-400 mb-6">Adjust exact X% and Y% numerical coordinates to position the couple's faces directly in view without getting cut off. Changes reflect live in the preview container below.</p>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-6 mb-6">
                    <div>
                        <div class="flex justify-between items-center mb-2">
                            <label class="text-xs font-bold text-gray-300 uppercase">Horizontal Alignment (X %)</label>
                            <span id="label_x" class="text-xs font-bold text-gold bg-gold/10 px-2 py-0.5 rounded">{{ $heroSettings['object_position']['x'] ?? 50 }}%</span>
                        </div>
                        <input type="range" name="object_x" id="slider_x" min="0" max="100" value="{{ $heroSettings['object_position']['x'] ?? 50 }}"
                               oninput="updateHeroPreview()" class="w-full h-2 bg-[#2d2d2d] rounded-lg appearance-none cursor-pointer accent-gold">
                        <div class="flex justify-between text-[10px] text-gray-500 mt-1">
                            <span>0% (Left)</span>
                            <span>50% (Center)</span>
                            <span>100% (Right)</span>
                        </div>
                    </div>

                    <div>
                        <div class="flex justify-between items-center mb-2">
                            <label class="text-xs font-bold text-gray-300 uppercase">Vertical Focal Point (Y %)</label>
                            <span id="label_y" class="text-xs font-bold text-gold bg-gold/10 px-2 py-0.5 rounded">{{ $heroSettings['object_position']['y'] ?? 35 }}%</span>
                        </div>
                        <input type="range" name="object_y" id="slider_y" min="0" max="100" value="{{ $heroSettings['object_position']['y'] ?? 35 }}"
                               oninput="updateHeroPreview()" class="w-full h-2 bg-[#2d2d2d] rounded-lg appearance-none cursor-pointer accent-gold">
                        <div class="flex justify-between text-[10px] text-gray-500 mt-1">
                            <span>0% (Top / Crowns)</span>
                            <span>35% (Upper-Middle)</span>
                            <span>100% (Bottom)</span>
                        </div>
                    </div>
                </div>

                <!-- Preset Quick Buttons -->
                <div class="flex flex-wrap items-center gap-2 mb-6 pt-3 border-t border-[#2d2d2d]">
                    <span class="text-xs text-gray-400 font-medium">Quick Positioning Presets:</span>
                    <button type="button" onclick="setPresetCoords(50, 0)" class="px-3 py-1 bg-[#252525] hover:bg-[#333333] text-gray-300 rounded text-xs transition">Top (50% 0%)</button>
                    <button type="button" onclick="setPresetCoords(50, 20)" class="px-3 py-1 bg-[#252525] hover:bg-[#333333] text-gray-300 rounded text-xs transition">Upper-Center (50% 20%)</button>
                    <button type="button" onclick="setPresetCoords(50, 35)" class="px-3 py-1 bg-gold/20 text-gold border border-gold/30 hover:bg-gold/30 rounded text-xs transition font-semibold">Recommended Mid-Center (50% 35%)</button>
                    <button type="button" onclick="setPresetCoords(50, 50)" class="px-3 py-1 bg-[#252525] hover:bg-[#333333] text-gray-300 rounded text-xs transition">Exact Center (50% 50%)</button>
                </div>

                <!-- Opacity Sliders -->
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 pt-4 border-t border-[#2d2d2d]">
                    <div>
                        <div class="flex justify-between items-center mb-1">
                            <label class="text-xs font-bold text-gray-300">Hero Overlay (%)</label>
                            <span id="label_overlay" class="text-xs font-bold text-gold">{{ $heroSettings['overlay'] ?? 60 }}%</span>
                        </div>
                        <input type="range" name="overlay" id="slider_overlay" min="0" max="100" value="{{ $heroSettings['overlay'] ?? 60 }}"
                               oninput="updateHeroPreview()" class="w-full h-1.5 bg-[#2d2d2d] rounded-lg appearance-none cursor-pointer accent-gold">
                    </div>

                    <div>
                        <div class="flex justify-between items-center mb-1">
                            <label class="text-xs font-bold text-gray-300">Bottom Shadow (%)</label>
                            <span id="label_bottom" class="text-xs font-bold text-gold">{{ $heroSettings['bottom_overlay'] ?? 75 }}%</span>
                        </div>
                        <input type="range" name="bottom_overlay" id="slider_bottom" min="0" max="100" value="{{ $heroSettings['bottom_overlay'] ?? 75 }}"
                               oninput="updateHeroPreview()" class="w-full h-1.5 bg-[#2d2d2d] rounded-lg appearance-none cursor-pointer accent-gold">
                    </div>

                    <div>
                        <div class="flex justify-between items-center mb-1">
                            <label class="text-xs font-bold text-gray-300">Pattern Overlay (%)</label>
                            <span id="label_pattern" class="text-xs font-bold text-gold">{{ $heroSettings['pattern'] ?? 25 }}%</span>
                        </div>
                        <input type="range" name="pattern" id="slider_pattern" min="0" max="100" value="{{ $heroSettings['pattern'] ?? 25 }}"
                               oninput="updateHeroPreview()" class="w-full h-1.5 bg-[#2d2d2d] rounded-lg appearance-none cursor-pointer accent-gold">
                    </div>
                </div>
            </div>

            <!-- Image Selection & Upload Card -->
            <div class="bg-[#1c1c1c] rounded-2xl border border-[#333333] p-6 shadow-xl">
                <h3 class="text-base font-bold text-white mb-4 flex items-center gap-2">
                    <span class="w-2 h-2 rounded-full bg-gold inline-block"></span>
                    Banner Images & Responsive Optimization
                </h3>

                <!-- Preset Banners Choice -->
                <div class="mb-6">
                    <label class="block text-xs font-bold text-gray-300 uppercase tracking-wider mb-3">Choose from Pre-Loaded High-Resolution Banners:</label>
                    <div class="grid grid-cols-2 sm:grid-cols-3 gap-3">
                        @foreach($presetBanners as $banner)
                        <label class="relative rounded-xl overflow-hidden border-2 cursor-pointer transition {{ ($heroSettings['desktop_image'] ?? '') === $banner ? 'border-gold ring-2 ring-gold/40' : 'border-[#333333] hover:border-gray-500' }}">
                            <input type="radio" name="preset_desktop_image" value="{{ $banner }}" class="sr-only" onchange="selectPresetBanner('{{ asset($banner) }}')" {{ ($heroSettings['desktop_image'] ?? '') === $banner ? 'checked' : '' }}>
                            <img src="{{ asset($banner) }}" alt="Preset Banner" class="w-full h-20 object-cover object-[center_35%]">
                            <div class="absolute inset-0 bg-darkgray/40 flex items-end p-1.5">
                                <span class="text-[10px] font-bold text-white bg-black/60 px-1.5 py-0.5 rounded truncate w-full">{{ basename($banner) }}</span>
                            </div>
                        </label>
                        @endforeach
                    </div>
                </div>

                <!-- Custom File Uploaders -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-6 pt-4 border-t border-[#2d2d2d]">
                    <div>
                        <label class="block text-xs font-bold text-gray-300 uppercase tracking-wider mb-2">Upload Custom Desktop Image (.webp, .png, .jpg)</label>
                        <input type="file" name="desktop_image_file" accept="image/*" onchange="previewUploadedImage(this, 'desktop')"
                               class="block w-full text-xs text-gray-400 file:mr-3 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-maroon file:text-white hover:file:bg-gold transition">
                        <p class="text-[10px] text-gray-500 mt-1.5">Recommended resolution: 1920 × 800px. Auto-converted to .webp.</p>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-gray-300 uppercase tracking-wider mb-2">Upload Mobile Fallback Image (Optional)</label>
                        <input type="file" name="mobile_image_file" accept="image/*"
                               class="block w-full text-xs text-gray-400 file:mr-3 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-[#252525] file:text-white hover:file:bg-[#333333] transition">
                        <p class="text-[10px] text-gray-500 mt-1.5">Recommended resolution: 768 × 1024px portrait fallback.</p>
                    </div>
                </div>
            </div>

            <!-- Hero Text & CTA Configuration -->
            <div class="bg-[#1c1c1c] rounded-2xl border border-[#333333] p-6 shadow-xl space-y-4">
                <h3 class="text-base font-bold text-white mb-2 flex items-center gap-2">
                    <span class="w-2 h-2 rounded-full bg-gold inline-block"></span>
                    Hero Copy, Call-to-Action & Trust Badges
                </h3>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold text-gray-300 uppercase mb-1">Title Heading</label>
                        <input type="text" name="title" value="{{ $heroSettings['title'] ?? '' }}" placeholder="Optional custom heading above banner"
                               class="w-full bg-[#252525] border border-[#3c3c3c] rounded-xl px-4 py-2 text-sm text-white focus:outline-none focus:border-gold">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-gray-300 uppercase mb-1">Subtitle / Tagline</label>
                        <input type="text" name="subtitle" value="{{ $heroSettings['subtitle'] ?? '' }}" placeholder="Optional secondary copy line"
                               class="w-full bg-[#252525] border border-[#3c3c3c] rounded-xl px-4 py-2 text-sm text-white focus:outline-none focus:border-gold">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold text-gray-300 uppercase mb-1">Primary Button Text</label>
                        <input type="text" name="primary_button_text" value="{{ $heroSettings['primary_button_text'] ?? '' }}" placeholder="e.g. Find Matches"
                               class="w-full bg-[#252525] border border-[#3c3c3c] rounded-xl px-4 py-2 text-sm text-white focus:outline-none focus:border-gold">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-gray-300 uppercase mb-1">Primary Button URL</label>
                        <input type="text" name="primary_button_url" value="{{ $heroSettings['primary_button_url'] ?? '' }}" placeholder="e.g. /search"
                               class="w-full bg-[#252525] border border-[#3c3c3c] rounded-xl px-4 py-2 text-sm text-white focus:outline-none focus:border-gold">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold text-gray-300 uppercase mb-1">Secondary Button Text</label>
                        <input type="text" name="secondary_button_text" value="{{ $heroSettings['secondary_button_text'] ?? '' }}" placeholder="e.g. Learn More"
                               class="w-full bg-[#252525] border border-[#3c3c3c] rounded-xl px-4 py-2 text-sm text-white focus:outline-none focus:border-gold">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-gray-300 uppercase mb-1">Secondary Button URL</label>
                        <input type="text" name="secondary_button_url" value="{{ $heroSettings['secondary_button_url'] ?? '' }}" placeholder="e.g. /about"
                               class="w-full bg-[#252525] border border-[#3c3c3c] rounded-xl px-4 py-2 text-sm text-white focus:outline-none focus:border-gold">
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-bold text-gray-300 uppercase mb-1">Trust Badges (One per line or comma separated)</label>
                    <textarea name="trust_badges_raw" rows="3" class="w-full bg-[#252525] border border-[#3c3c3c] rounded-xl px-4 py-2 text-sm text-white focus:outline-none focus:border-gold">{{ implode("\n", $heroSettings['trust_badges'] ?? ['Verified Profiles', 'Secure Platform', 'Privacy Protected']) }}</textarea>
                </div>
            </div>

        </div>

        <!-- Right: Real-time Interactive Preview Container -->
        <div class="lg:col-span-1">
            <div class="bg-[#1c1c1c] rounded-2xl border border-[#333333] p-5 shadow-xl sticky top-24">
                <h3 class="text-sm font-bold text-white uppercase tracking-wider mb-3 flex items-center justify-between">
                    <span>Real-time Hero Preview</span>
                    <span class="text-[10px] bg-green-500/20 text-green-400 px-2 py-0.5 rounded-full">Live Simulation</span>
                </h3>

                <!-- Simulated Banner Container -->
                <div class="relative w-full h-[240px] rounded-xl overflow-hidden bg-[#2a0810] border border-[#333333] shadow-inner mb-4">
                    <img id="preview_img" src="{{ asset($heroSettings['desktop_image'] ?? 'assets/images/bandhan_hero_perfect.png') }}"
                         alt="Hero Simulation" class="w-full h-full object-cover transition-all duration-150"
                         style="object-position: {{ $heroSettings['object_position']['x'] ?? 50 }}% {{ $heroSettings['object_position']['y'] ?? 35 }}%;">
                    
                    <div id="preview_overlay" class="hero-gradient absolute inset-0 pointer-events-none transition-opacity duration-150"
                         style="opacity: {{ ($heroSettings['overlay'] ?? 60) / 100 }};"></div>
                    <div id="preview_bottom" class="bg-gradient-to-t from-darkgray/90 via-transparent to-transparent absolute inset-0 pointer-events-none transition-opacity duration-150"
                         style="opacity: {{ ($heroSettings['bottom_overlay'] ?? 75) / 100 }};"></div>
                    <div id="preview_pattern" class="hero-pattern absolute inset-0 pointer-events-none transition-opacity duration-150"
                         style="opacity: {{ ($heroSettings['pattern'] ?? 25) / 100 }};"></div>

                    <!-- Simulated Search Box Cutout at Bottom -->
                    <div class="absolute bottom-2 inset-x-3 bg-white/95 backdrop-blur rounded-lg p-2.5 shadow-lg border border-gray-200">
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-bold text-maroon truncate">Find Your Ideal Match</span>
                            <span class="text-[9px] bg-maroon text-white font-semibold px-2 py-0.5 rounded">Search Box Simulation</span>
                        </div>
                    </div>
                </div>

                <div class="bg-[#252525] rounded-xl p-3 text-xs text-gray-300 space-y-1">
                    <div class="flex justify-between"><span>Current Alignment:</span> <strong id="preview_coord_text" class="text-gold">{{ $heroSettings['object_position']['x'] ?? 50 }}% {{ $heroSettings['object_position']['y'] ?? 35 }}%</strong></div>
                    <div class="flex justify-between"><span>Overlay Opacity:</span> <strong id="preview_overlay_text" class="text-white">{{ $heroSettings['overlay'] ?? 60 }}%</strong></div>
                    <div class="flex justify-between"><span>Bottom Shadow:</span> <strong id="preview_bottom_text" class="text-white">{{ $heroSettings['bottom_overlay'] ?? 75 }}%</strong></div>
                </div>

                <div class="mt-6">
                    <button type="submit" class="w-full py-3 bg-maroon hover:bg-gold text-white font-bold rounded-xl shadow-lg transition flex items-center justify-center gap-2">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                        Save & Apply Hero Settings
                    </button>
                </div>
            </div>
        </div>
    </div>

    @elseif($activeTab === 'general')
    <!-- GENERAL BRANDING TAB -->
    <div class="bg-[#1c1c1c] rounded-2xl border border-[#333333] p-6 shadow-xl max-w-2xl space-y-6">
        <h3 class="text-base font-bold text-white flex items-center gap-2">
            <span class="w-2 h-2 rounded-full bg-gold inline-block"></span>
            General Site Configuration & Branding
        </h3>

        <div>
            <label class="block text-xs font-bold text-gray-300 uppercase mb-2">Site Name</label>
            <input type="text" name="site_name" value="{{ $generalSettings['site_name'] ?? 'BandhanHub' }}" required
                   class="w-full bg-[#252525] border border-[#3c3c3c] rounded-xl px-4 py-2.5 text-sm text-white focus:outline-none focus:border-gold">
        </div>

        <div>
            <label class="block text-xs font-bold text-gray-300 uppercase mb-2">Tagline</label>
            <input type="text" name="site_tagline" value="{{ $generalSettings['site_tagline'] ?? 'India\'s Most Trusted Matrimonial Platform' }}"
                   class="w-full bg-[#252525] border border-[#3c3c3c] rounded-xl px-4 py-2.5 text-sm text-white focus:outline-none focus:border-gold">
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-6 pt-4 border-t border-[#2d2d2d]">
            <div>
                <label class="block text-xs font-bold text-gray-300 uppercase mb-2">Upload Site Logo</label>
                @if(!empty($generalSettings['site_logo']))
                    <img src="{{ asset($generalSettings['site_logo']) }}" alt="Current Logo" class="h-10 mb-2 object-contain bg-black/40 p-1 rounded">
                @endif
                <input type="file" name="site_logo_file" accept="image/*"
                       class="block w-full text-xs text-gray-400 file:mr-3 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-maroon file:text-white">
            </div>

            <div>
                <label class="block text-xs font-bold text-gray-300 uppercase mb-2">Upload Favicon (.png, .ico)</label>
                @if(!empty($generalSettings['site_favicon']))
                    <img src="{{ asset($generalSettings['site_favicon']) }}" alt="Current Favicon" class="h-8 mb-2 object-contain bg-black/40 p-1 rounded">
                @endif
                <input type="file" name="site_favicon_file" accept="image/*"
                       class="block w-full text-xs text-gray-400 file:mr-3 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-[#252525] file:text-white">
            </div>
        </div>

        <div class="pt-4 border-t border-[#2d2d2d]">
            <button type="submit" class="px-6 py-2.5 bg-maroon hover:bg-gold text-white font-bold rounded-xl shadow-lg transition">Save General Branding</button>
        </div>
    </div>

    @elseif($activeTab === 'seo')
    <!-- SEO & META TAB -->
    <div class="bg-[#1c1c1c] rounded-2xl border border-[#333333] p-6 shadow-xl max-w-2xl space-y-6">
        <h3 class="text-base font-bold text-white flex items-center gap-2">
            <span class="w-2 h-2 rounded-full bg-gold inline-block"></span>
            Global SEO & Meta Tag Defaults
        </h3>

        <div>
            <label class="block text-xs font-bold text-gray-300 uppercase mb-2">Default Meta Title</label>
            <input type="text" name="meta_title" value="{{ $seoSettings['meta_title'] ?? '' }}"
                   class="w-full bg-[#252525] border border-[#3c3c3c] rounded-xl px-4 py-2.5 text-sm text-white focus:outline-none focus:border-gold">
        </div>

        <div>
            <label class="block text-xs font-bold text-gray-300 uppercase mb-2">Default Meta Description</label>
            <textarea name="meta_description" rows="3"
                      class="w-full bg-[#252525] border border-[#3c3c3c] rounded-xl px-4 py-2 text-sm text-white focus:outline-none focus:border-gold">{{ $seoSettings['meta_description'] ?? '' }}</textarea>
        </div>

        <div>
            <label class="block text-xs font-bold text-gray-300 uppercase mb-2">Meta Keywords (Comma separated)</label>
            <input type="text" name="meta_keywords" value="{{ $seoSettings['meta_keywords'] ?? '' }}"
                   class="w-full bg-[#252525] border border-[#3c3c3c] rounded-xl px-4 py-2.5 text-sm text-white focus:outline-none focus:border-gold">
        </div>

        <div class="pt-4 border-t border-[#2d2d2d]">
            <button type="submit" class="px-6 py-2.5 bg-maroon hover:bg-gold text-white font-bold rounded-xl shadow-lg transition">Save SEO Settings</button>
        </div>
    </div>

    @elseif($activeTab === 'contact')
    <!-- CONTACT INFORMATION TAB -->
    <div class="bg-[#1c1c1c] rounded-2xl border border-[#333333] p-6 shadow-xl max-w-2xl space-y-6">
        <h3 class="text-base font-bold text-white flex items-center gap-2">
            <span class="w-2 h-2 rounded-full bg-gold inline-block"></span>
            Contact & Support Desk Details
        </h3>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
            <div>
                <label class="block text-xs font-bold text-gray-300 uppercase mb-2">Support Email</label>
                <input type="email" name="support_email" value="{{ $contactSettings['support_email'] ?? '' }}"
                       class="w-full bg-[#252525] border border-[#3c3c3c] rounded-xl px-4 py-2.5 text-sm text-white focus:outline-none focus:border-gold">
            </div>
            <div>
                <label class="block text-xs font-bold text-gray-300 uppercase mb-2">Contact Phone</label>
                <input type="text" name="phone" value="{{ $contactSettings['phone'] ?? '' }}"
                       class="w-full bg-[#252525] border border-[#3c3c3c] rounded-xl px-4 py-2.5 text-sm text-white focus:outline-none focus:border-gold">
            </div>
        </div>

        <div>
            <label class="block text-xs font-bold text-gray-300 uppercase mb-2">Office Address</label>
            <textarea name="address" rows="2"
                      class="w-full bg-[#252525] border border-[#3c3c3c] rounded-xl px-4 py-2 text-sm text-white focus:outline-none focus:border-gold">{{ $contactSettings['address'] ?? '' }}</textarea>
        </div>

        <div>
            <label class="block text-xs font-bold text-gray-300 uppercase mb-2">Working Hours</label>
            <input type="text" name="working_hours" value="{{ $contactSettings['working_hours'] ?? '' }}"
                   class="w-full bg-[#252525] border border-[#3c3c3c] rounded-xl px-4 py-2.5 text-sm text-white focus:outline-none focus:border-gold">
        </div>

        <div class="pt-4 border-t border-[#2d2d2d]">
            <button type="submit" class="px-6 py-2.5 bg-maroon hover:bg-gold text-white font-bold rounded-xl shadow-lg transition">Save Contact Info</button>
        </div>
    </div>

    @elseif($activeTab === 'social')
    <!-- SOCIAL MEDIA TAB -->
    <div class="bg-[#1c1c1c] rounded-2xl border border-[#333333] p-6 shadow-xl max-w-2xl space-y-6">
        <h3 class="text-base font-bold text-white flex items-center gap-2">
            <span class="w-2 h-2 rounded-full bg-gold inline-block"></span>
            Official Social Media URLs
        </h3>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
            <div>
                <label class="block text-xs font-bold text-gray-300 uppercase mb-2">Facebook URL</label>
                <input type="url" name="facebook" value="{{ $socialSettings['facebook'] ?? '' }}"
                       class="w-full bg-[#252525] border border-[#3c3c3c] rounded-xl px-4 py-2.5 text-sm text-white focus:outline-none focus:border-gold">
            </div>
            <div>
                <label class="block text-xs font-bold text-gray-300 uppercase mb-2">Instagram URL</label>
                <input type="url" name="instagram" value="{{ $socialSettings['instagram'] ?? '' }}"
                       class="w-full bg-[#252525] border border-[#3c3c3c] rounded-xl px-4 py-2.5 text-sm text-white focus:outline-none focus:border-gold">
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
            <div>
                <label class="block text-xs font-bold text-gray-300 uppercase mb-2">Twitter / X URL</label>
                <input type="url" name="twitter" value="{{ $socialSettings['twitter'] ?? '' }}"
                       class="w-full bg-[#252525] border border-[#3c3c3c] rounded-xl px-4 py-2.5 text-sm text-white focus:outline-none focus:border-gold">
            </div>
            <div>
                <label class="block text-xs font-bold text-gray-300 uppercase mb-2">YouTube URL</label>
                <input type="url" name="youtube" value="{{ $socialSettings['youtube'] ?? '' }}"
                       class="w-full bg-[#252525] border border-[#3c3c3c] rounded-xl px-4 py-2.5 text-sm text-white focus:outline-none focus:border-gold">
            </div>
        </div>

        <div class="pt-4 border-t border-[#2d2d2d]">
            <button type="submit" class="px-6 py-2.5 bg-maroon hover:bg-gold text-white font-bold rounded-xl shadow-lg transition">Save Social Links</button>
        </div>
    </div>

    @elseif($activeTab === 'footer')
    <!-- FOOTER TAB -->
    <div class="bg-[#1c1c1c] rounded-2xl border border-[#333333] p-6 shadow-xl max-w-2xl space-y-6">
        <h3 class="text-base font-bold text-white flex items-center gap-2">
            <span class="w-2 h-2 rounded-full bg-gold inline-block"></span>
            Footer Copy & Copyright Notice
        </h3>

        <div>
            <label class="block text-xs font-bold text-gray-300 uppercase mb-2">Copyright Text</label>
            <input type="text" name="copyright_text" value="{{ $footerSettings['copyright_text'] ?? '' }}"
                   class="w-full bg-[#252525] border border-[#3c3c3c] rounded-xl px-4 py-2.5 text-sm text-white focus:outline-none focus:border-gold">
        </div>

        <div>
            <label class="block text-xs font-bold text-gray-300 uppercase mb-2">Footer About Snippet</label>
            <textarea name="about_snippet" rows="3"
                      class="w-full bg-[#252525] border border-[#3c3c3c] rounded-xl px-4 py-2 text-sm text-white focus:outline-none focus:border-gold">{{ $footerSettings['about_snippet'] ?? '' }}</textarea>
        </div>

        <div class="pt-4 border-t border-[#2d2d2d]">
            <button type="submit" class="px-6 py-2.5 bg-maroon hover:bg-gold text-white font-bold rounded-xl shadow-lg transition">Save Footer Settings</button>
        </div>
    </div>
    @elseif($activeTab === 'payment')
    <!-- PAYMENT GATEWAY TAB -->
    <div class="space-y-6 max-w-5xl">
        
        <!-- Info Banner: Single Active Gateway Principle -->
        <div class="bg-gradient-to-r from-amber-500/10 via-amber-500/5 to-transparent border border-amber-500/30 rounded-2xl p-5 shadow-lg flex items-start gap-4">
            <div class="w-10 h-10 rounded-xl bg-amber-500/20 text-amber-400 flex items-center justify-center flex-shrink-0 mt-0.5">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            </div>
            <div class="flex-1 text-xs">
                <h4 class="text-sm font-bold text-amber-300 mb-1">Single Active Payment Gateway Policy</h4>
                <p class="text-gray-300 leading-relaxed">
                    Customer checkout experience ko smooth aur error-free rakhne ke liye ek samay mein <strong>sirf ek Payment Gateway active</strong> rahega. 
                    Aap yahan se jis gateway ko select karenge, subscriber ko membership purchase ke time par <strong>sirf wahi payment option dikhega</strong>.
                </p>
                <div class="flex flex-wrap items-center gap-3 mt-3">
                    <span class="text-gray-400">Current Active Gateway:</span>
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold {{ ($activePaymentGateway ?? 'razorpay') === 'razorpay' ? 'bg-emerald-500/20 text-emerald-300 border border-emerald-500/40' : 'bg-blue-500/20 text-blue-300 border border-blue-500/40' }}">
                        <span class="w-2 h-2 rounded-full {{ ($activePaymentGateway ?? 'razorpay') === 'razorpay' ? 'bg-emerald-400' : 'bg-blue-400' }} animate-pulse"></span>
                        {{ ($activePaymentGateway ?? 'razorpay') === 'razorpay' ? 'Razorpay is Active' : 'Paytm is Active' }}
                    </span>
                    <a href="{{ route('admin.subscriptions.status') }}" class="text-gold hover:underline text-xs ml-auto font-semibold flex items-center gap-1">
                        <span>Check API Status & Logs</span>
                        <span>→</span>
                    </a>
                </div>
            </div>
        </div>

        <!-- 1. Gateway Selector Radio Cards -->
        <div class="bg-[#1c1c1c] rounded-2xl border border-[#333333] p-6 shadow-xl">
            <h3 class="text-base font-bold text-white mb-2 flex items-center gap-2">
                <span class="w-2 h-2 rounded-full bg-gold inline-block"></span>
                Select Active Gateway (Only 1 Active at a time)
            </h3>
            <p class="text-xs text-gray-400 mb-6">Jis gateway ko active select karenge, checkout page par sirf wahi chalega aur dusra automatically deactivate rahega.</p>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                
                <!-- Razorpay Gateway Selection Card -->
                <label class="relative rounded-2xl p-5 border-2 transition cursor-pointer flex flex-col justify-between {{ ($activePaymentGateway ?? 'razorpay') === 'razorpay' ? 'border-emerald-500 bg-emerald-500/5 shadow-lg shadow-emerald-500/10' : 'border-[#333333] bg-[#222222] hover:border-gray-500' }}">
                    <div class="flex items-start justify-between gap-3 mb-4">
                        <div class="flex items-center gap-3">
                            <input type="radio" name="active_gateway" value="razorpay" {{ ($activePaymentGateway ?? 'razorpay') === 'razorpay' ? 'checked' : '' }}
                                   class="w-5 h-5 text-emerald-500 bg-[#2d2d2d] border-gray-600 focus:ring-emerald-500 focus:ring-offset-0">
                            <div>
                                <div class="flex items-center gap-2 flex-wrap">
                                    <span class="font-bold text-white text-base">Razorpay</span>
                                    <span class="bg-[#0C2340] text-white text-[10px] font-black px-2 py-0.5 rounded">RZP</span>
                                    <span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-amber-500/20 text-amber-300 border border-amber-500/30">Recommended</span>
                                </div>
                                <span class="text-xs text-gray-400 mt-0.5 block">UPI (GPay, PhonePe, Paytm), Credit/Debit Cards, NetBanking</span>
                            </div>
                        </div>

                        <!-- Active Badge -->
                        @if(($activePaymentGateway ?? 'razorpay') === 'razorpay')
                            <span class="text-[11px] font-extrabold uppercase px-2.5 py-1 rounded-full bg-emerald-500 text-black flex items-center gap-1 shadow-sm flex-shrink-0">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7"/></svg>
                                Active
                            </span>
                        @else
                            <span class="text-[11px] font-medium text-gray-400 bg-[#2c2c2c] px-2.5 py-1 rounded-full flex-shrink-0">
                                Inactive
                            </span>
                        @endif
                    </div>

                    <div class="pt-3 border-t border-[#333333] flex items-center justify-between text-xs">
                        <span class="text-gray-400">Status:</span>
                        @if($isRazorpayConfigured ?? false)
                            <span class="text-emerald-400 font-semibold flex items-center gap-1">
                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-400"></span>
                                Configured & Ready
                            </span>
                        @else
                            <span class="text-amber-400 font-semibold flex items-center gap-1">
                                <span class="w-1.5 h-1.5 rounded-full bg-amber-400"></span>
                                Missing Key / Secret
                            </span>
                        @endif
                    </div>
                </label>

                <!-- Paytm Gateway Selection Card -->
                <label class="relative rounded-2xl p-5 border-2 transition cursor-pointer flex flex-col justify-between {{ ($activePaymentGateway ?? 'razorpay') === 'paytm' ? 'border-blue-500 bg-blue-500/5 shadow-lg shadow-blue-500/10' : 'border-[#333333] bg-[#222222] hover:border-gray-500' }}">
                    <div class="flex items-start justify-between gap-3 mb-4">
                        <div class="flex items-center gap-3">
                            <input type="radio" name="active_gateway" value="paytm" {{ ($activePaymentGateway ?? 'razorpay') === 'paytm' ? 'checked' : '' }}
                                   class="w-5 h-5 text-blue-500 bg-[#2d2d2d] border-gray-600 focus:ring-blue-500 focus:ring-offset-0">
                            <div>
                                <div class="flex items-center gap-2 flex-wrap">
                                    <span class="font-bold text-white text-base">Paytm Payment Gateway</span>
                                    <span class="bg-white px-1.5 py-0.5 rounded text-[10px] font-black"><span class="text-[#002E6E]">Pay</span><span class="text-[#00BAF2]">tm</span></span>
                                </div>
                                <span class="text-xs text-gray-400 mt-0.5 block">Paytm Wallet, Paytm UPI, QR Code, NetBanking</span>
                            </div>
                        </div>

                        <!-- Active Badge -->
                        @if(($activePaymentGateway ?? 'razorpay') === 'paytm')
                            <span class="text-[11px] font-extrabold uppercase px-2.5 py-1 rounded-full bg-blue-500 text-white flex items-center gap-1 shadow-sm flex-shrink-0">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7"/></svg>
                                Active
                            </span>
                        @else
                            <span class="text-[11px] font-medium text-gray-400 bg-[#2c2c2c] px-2.5 py-1 rounded-full flex-shrink-0">
                                Inactive
                            </span>
                        @endif
                    </div>

                    <div class="pt-3 border-t border-[#333333] flex items-center justify-between text-xs">
                        <span class="text-gray-400">Status:</span>
                        @if($isPaytmConfigured ?? false)
                            <span class="text-emerald-400 font-semibold flex items-center gap-1">
                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-400"></span>
                                Configured & Ready
                            </span>
                        @else
                            <span class="text-amber-400 font-semibold flex items-center gap-1">
                                <span class="w-1.5 h-1.5 rounded-full bg-amber-400"></span>
                                Missing MID / Key
                            </span>
                        @endif
                    </div>
                </label>
            </div>
        </div>

        <!-- 2. Gateway API Credentials Configuration -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            
            <!-- Razorpay API Credentials Card -->
            <div class="bg-[#1c1c1c] rounded-2xl border border-[#333333] p-6 shadow-xl space-y-4">
                <div class="flex items-center justify-between pb-3 border-b border-[#333333]">
                    <div class="flex items-center gap-2">
                        <div class="w-7 h-7 rounded-lg bg-[#0C2340] text-white flex items-center justify-center font-black text-xs">RZP</div>
                        <h4 class="font-bold text-white text-sm">Razorpay Credentials</h4>
                    </div>
                    <span class="text-[10px] text-gray-400">api.razorpay.com/v1</span>
                </div>

                <div>
                    <label class="block text-xs font-bold text-gray-300 uppercase mb-1">Razorpay Key ID</label>
                    <input type="text" name="razorpay_key" value="{{ $paymentSettings['razorpay_key'] ?? '' }}" placeholder="rzp_test_..."
                           class="w-full bg-[#252525] border border-[#3c3c3c] rounded-xl px-4 py-2.5 text-sm text-white focus:outline-none focus:border-gold font-mono">
                    <span class="text-[10px] text-gray-500 mt-1 block">Client-side checkout modal & Orders API</span>
                </div>

                <div>
                    <label class="block text-xs font-bold text-gray-300 uppercase mb-1">Razorpay Key Secret</label>
                    <input type="password" name="razorpay_secret" value="{{ $paymentSettings['razorpay_secret'] ?? '' }}" placeholder="••••••••••••••••"
                           class="w-full bg-[#252525] border border-[#3c3c3c] rounded-xl px-4 py-2.5 text-sm text-white focus:outline-none focus:border-gold font-mono">
                    <span class="text-[10px] text-gray-500 mt-1 block">Used server-side for signatures, captures & refunds</span>
                </div>

                <div>
                    <label class="block text-xs font-bold text-gray-300 uppercase mb-1">Webhook Secret (Optional)</label>
                    <input type="text" name="razorpay_webhook_secret" value="{{ $paymentSettings['razorpay_webhook_secret'] ?? '' }}" placeholder="Webhook secret key"
                           class="w-full bg-[#252525] border border-[#3c3c3c] rounded-xl px-4 py-2.5 text-sm text-white focus:outline-none focus:border-gold font-mono">
                </div>

                <div>
                    <label class="block text-xs font-bold text-gray-300 uppercase mb-1">Environment Mode</label>
                    <select name="razorpay_mode" class="w-full bg-[#252525] border border-[#3c3c3c] rounded-xl px-4 py-2.5 text-sm text-white focus:outline-none focus:border-gold">
                        <option value="test" {{ ($paymentSettings['razorpay_mode'] ?? 'test') === 'test' ? 'selected' : '' }}>Test / Sandbox Mode</option>
                        <option value="live" {{ ($paymentSettings['razorpay_mode'] ?? '') === 'live' ? 'selected' : '' }}>Live / Production Mode</option>
                    </select>
                </div>
            </div>

            <!-- Paytm API Credentials Card -->
            <div class="bg-[#1c1c1c] rounded-2xl border border-[#333333] p-6 shadow-xl space-y-4">
                <div class="flex items-center justify-between pb-3 border-b border-[#333333]">
                    <div class="flex items-center gap-2">
                        <div class="w-7 h-7 rounded-lg bg-white flex items-center justify-center font-black text-[10px]"><span class="text-[#002E6E]">P</span><span class="text-[#00BAF2]">m</span></div>
                        <h4 class="font-bold text-white text-sm">Paytm Credentials</h4>
                    </div>
                    <span class="text-[10px] text-gray-400">securestage.paytmpayments.com</span>
                </div>

                <div>
                    <label class="block text-xs font-bold text-gray-300 uppercase mb-1">Merchant ID (MID)</label>
                    <input type="text" name="paytm_mid" value="{{ $paymentSettings['paytm_mid'] ?? '' }}" placeholder="e.g. TestMe1234567890"
                           class="w-full bg-[#252525] border border-[#3c3c3c] rounded-xl px-4 py-2.5 text-sm text-white focus:outline-none focus:border-gold font-mono">
                    <span class="text-[10px] text-gray-500 mt-1 block">Provided in Paytm Merchant Dashboard</span>
                </div>

                <div>
                    <label class="block text-xs font-bold text-gray-300 uppercase mb-1">Merchant Key</label>
                    <input type="password" name="paytm_merchant_key" value="{{ $paymentSettings['paytm_merchant_key'] ?? '' }}" placeholder="••••••••••••••••"
                           class="w-full bg-[#252525] border border-[#3c3c3c] rounded-xl px-4 py-2.5 text-sm text-white focus:outline-none focus:border-gold font-mono">
                    <span class="text-[10px] text-gray-500 mt-1 block">Used for Paytm checksum generation & verification</span>
                </div>

                <div>
                    <label class="block text-xs font-bold text-gray-300 uppercase mb-1">Website Name</label>
                    <input type="text" name="paytm_website" value="{{ $paymentSettings['paytm_website'] ?? 'WEBSTAGING' }}" placeholder="WEBSTAGING or DEFAULT"
                           class="w-full bg-[#252525] border border-[#3c3c3c] rounded-xl px-4 py-2.5 text-sm text-white focus:outline-none focus:border-gold font-mono">
                    <span class="text-[10px] text-gray-500 mt-1 block">WEBSTAGING for sandbox / DEFAULT for production</span>
                </div>

                <div>
                    <label class="block text-xs font-bold text-gray-300 uppercase mb-1">Environment</label>
                    <select name="paytm_environment" class="w-full bg-[#252525] border border-[#3c3c3c] rounded-xl px-4 py-2.5 text-sm text-white focus:outline-none focus:border-gold">
                        <option value="staging" {{ ($paymentSettings['paytm_environment'] ?? 'staging') === 'staging' ? 'selected' : '' }}>Staging (Sandbox)</option>
                        <option value="production" {{ ($paymentSettings['paytm_environment'] ?? '') === 'production' ? 'selected' : '' }}>Production (Live)</option>
                    </select>
                </div>
            </div>
        </div>

        <!-- Submit Button Card -->
        <div class="bg-[#1c1c1c] rounded-2xl border border-[#333333] p-5 shadow-xl flex flex-col sm:flex-row items-center justify-between gap-4">
            <div class="text-xs text-gray-400">
                <span>Selecting a gateway and saving will immediately activate it across all user checkouts.</span>
            </div>
            <button type="submit" class="w-full sm:w-auto px-8 py-3 bg-maroon hover:bg-gold text-white font-bold rounded-xl shadow-lg transition flex items-center justify-center gap-2 cursor-pointer">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                <span>Save Payment Gateway Settings</span>
            </button>
        </div>

    </div>
    @endif
</form>

<script>
function updateHeroPreview() {
    const sliderX = document.getElementById('slider_x')?.value || 50;
    const sliderY = document.getElementById('slider_y')?.value || 35;
    const overlayVal = document.getElementById('slider_overlay')?.value || 60;
    const bottomVal = document.getElementById('slider_bottom')?.value || 75;
    const patternVal = document.getElementById('slider_pattern')?.value || 25;

    // Update labels
    if(document.getElementById('label_x')) document.getElementById('label_x').innerText = sliderX + '%';
    if(document.getElementById('label_y')) document.getElementById('label_y').innerText = sliderY + '%';
    if(document.getElementById('label_overlay')) document.getElementById('label_overlay').innerText = overlayVal + '%';
    if(document.getElementById('label_bottom')) document.getElementById('label_bottom').innerText = bottomVal + '%';
    if(document.getElementById('label_pattern')) document.getElementById('label_pattern').innerText = patternVal + '%';

    // Update simulation summary
    if(document.getElementById('preview_coord_text')) document.getElementById('preview_coord_text').innerText = sliderX + '% ' + sliderY + '%';
    if(document.getElementById('preview_overlay_text')) document.getElementById('preview_overlay_text').innerText = overlayVal + '%';
    if(document.getElementById('preview_bottom_text')) document.getElementById('preview_bottom_text').innerText = bottomVal + '%';

    // Apply live styles to preview container
    const previewImg = document.getElementById('preview_img');
    if(previewImg) {
        previewImg.style.objectPosition = sliderX + '% ' + sliderY + '%';
    }
    const previewOverlay = document.getElementById('preview_overlay');
    if(previewOverlay) {
        previewOverlay.style.opacity = overlayVal / 100;
    }
    const previewBottom = document.getElementById('preview_bottom');
    if(previewBottom) {
        previewBottom.style.opacity = bottomVal / 100;
    }
    const previewPattern = document.getElementById('preview_pattern');
    if(previewPattern) {
        previewPattern.style.opacity = patternVal / 100;
    }
}

function setPresetCoords(x, y) {
    const sliderX = document.getElementById('slider_x');
    const sliderY = document.getElementById('slider_y');
    if(sliderX) sliderX.value = x;
    if(sliderY) sliderY.value = y;
    updateHeroPreview();
}

function selectPresetBanner(imgUrl) {
    const previewImg = document.getElementById('preview_img');
    if(previewImg) {
        previewImg.src = imgUrl;
    }
}

function previewUploadedImage(input, type) {
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = function (e) {
            if(type === 'desktop') {
                const previewImg = document.getElementById('preview_img');
                if(previewImg) {
                    previewImg.src = e.target.result;
                }
            }
        };
        reader.readAsDataURL(input.files[0]);
    }
}
</script>
@endsection
