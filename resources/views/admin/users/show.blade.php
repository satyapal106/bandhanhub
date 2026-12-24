@extends('layouts.admin')

@section('title', 'User Profile: ' . $user->name)
@section('page-title', 'User Details')

@section('scripts')
<script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
@endsection

@section('content')
<div class="space-y-8 max-w-7xl mx-auto pb-12" x-data="{ activeTab: 'overview' }">

    <!-- Premium Profile Header & Quick Actions -->
    <div class="bg-white rounded-[2rem] border border-slate-100 shadow-2xl shadow-slate-200/50 overflow-hidden">
        <!-- Banner -->
        <div class="h-40 bg-gradient-to-r from-maroon via-red-800 to-maroon relative overflow-hidden">
            <!-- Subtle pattern overlay -->
            <div class="absolute inset-0 opacity-10 bg-[url('data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iMjAiIGhlaWdodD0iMjAiIHhtbG5zPSJodHRwOi8vd3d3LnczLm9yZy8yMDAwL3N2ZyI+PGNpcmNsZSBjeD0iMiIgY3k9IjIiIHI9IjIiIGZpbGw9IiNmZmYiIGZpbGwtb3BhY2l0eT0iMSIvPjwvc3ZnPg==')]"></div>
            <!-- Glow effect -->
            <div class="absolute -bottom-24 -right-24 w-64 h-64 bg-red-500 rounded-full mix-blend-multiply filter blur-3xl opacity-50 animate-pulse"></div>
        </div>
        
        <!-- Profile Info -->
        <div class="px-6 sm:px-10 pb-8 relative -mt-10 flex flex-col sm:flex-row items-center sm:items-end sm:justify-between gap-6">
            <div class="flex flex-col sm:flex-row items-center gap-6">
                <!-- Avatar -->
                <div class="relative group">
                    <img src="{{ $user->photo_url ?: 'https://ui-avatars.com/api/?name='.urlencode($user->name).'&color=8d1329&background=faf7f2' }}" alt="" class="w-20 h-20 sm:w-24 sm:h-24 rounded-full ring-4 ring-white border border-slate-100 shadow-2xl shadow-maroon/20 object-cover bg-white relative z-10 transition-transform duration-300 group-hover:scale-105">
                    @if($user->is_verified_profile)
                        <div class="absolute bottom-0 right-0 bg-white rounded-full p-0.5 z-20 shadow-md">
                            <svg class="w-5 h-5 text-emerald-500" fill="currentColor" viewBox="0 0 24 24" title="Verified Profile"><path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm-2 15l-5-5 1.41-1.41L10 14.17l7.59-7.59L19 8l-9 9z"/></svg>
                        </div>
                    @endif
                </div>
                
                <!-- Text Details -->
                <div class="text-center sm:text-left sm:mt-14 mb-2">
                    <h1 class="text-2xl font-extrabold text-slate-800 tracking-tight flex items-center justify-center sm:justify-start gap-3">
                        {{ $user->name }}
                        @if($user->is_fake)
                            <span class="px-3 py-1 bg-red-100 text-red-700 text-xs rounded-full uppercase tracking-widest font-black shadow-sm border border-red-200">FAKE</span>
                        @endif
                    </h1>
                    <p class="text-sm font-medium text-slate-500 mt-1 flex items-center justify-center sm:justify-start gap-2">
                        <span class="bg-slate-100 px-2.5 py-0.5 rounded-md text-slate-600 font-bold border border-slate-200">{{ $user->profile_id }}</span>
                        <span>•</span>
                        <span>{{ ucfirst($user->gender) }}</span>
                        <span>•</span>
                        <span>Joined {{ $user->created_at->format('M d, Y') }}</span>
                    </p>
                    <div class="mt-3 flex justify-center sm:justify-start gap-2">
                        <span class="px-3 py-1 rounded-full text-xs font-bold uppercase shadow-sm border {{ $user->status === 'active' ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : ($user->status === 'blocked' ? 'bg-red-50 text-red-700 border-red-200' : 'bg-slate-50 text-slate-700 border-slate-200') }}">
                            <span class="w-1.5 h-1.5 inline-block rounded-full mr-1.5 {{ $user->status === 'active' ? 'bg-emerald-500' : ($user->status === 'blocked' ? 'bg-red-500' : 'bg-slate-500') }}"></span>
                            {{ $user->status }}
                        </span>
                    </div>
                </div>
            </div>
            
            <!-- Actions -->
            <div class="flex flex-wrap justify-center sm:justify-end gap-3 w-full sm:w-auto mb-2">
                <a href="{{ route('admin.users.edit', $user->id) }}" class="bg-slate-800 text-white font-bold py-2.5 px-5 rounded-xl text-sm transition-all duration-300 shadow-lg shadow-slate-800/20 flex items-center gap-2 hover:bg-slate-700 hover:shadow-xl active:scale-95">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                    Edit Profile
                </a>

                <form action="{{ route('admin.users.change-status', $user->id) }}" method="POST">
                    @csrf @method('PATCH')
                    <select name="status" onchange="this.form.submit()" class="bg-slate-50 border border-slate-200 text-slate-700 py-2.5 px-4 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-maroon/20 focus:border-maroon font-bold shadow-sm transition-all cursor-pointer">
                        <option value="active" {{ $user->status === 'active' ? 'selected' : '' }}>Active Status</option>
                        <option value="suspended" {{ $user->status === 'suspended' ? 'selected' : '' }}>Suspended</option>
                        <option value="blocked" {{ $user->status === 'blocked' ? 'selected' : '' }}>Blocked</option>
                    </select>
                </form>

                <form action="{{ route('admin.users.toggle-fake', $user->id) }}" method="POST">
                    @csrf @method('PATCH')
                    <input type="hidden" name="reason" value="Flagged by Admin">
                    <button type="submit" class="{{ $user->is_fake ? 'bg-slate-100 text-slate-700 border-slate-200 hover:bg-slate-200' : 'bg-red-50 text-red-600 border-red-100 hover:bg-red-100' }} font-bold py-2.5 px-5 rounded-xl text-sm transition-all duration-300 shadow-sm border active:scale-95">
                        {{ $user->is_fake ? 'Unmark Fake' : 'Mark as Fake' }}
                    </button>
                </form>
            </div>
        </div>

        <!-- Premium Navigation Tabs -->
        <div class="border-t border-slate-100 bg-slate-50/50 px-4 sm:px-10">
            <nav class="flex overflow-x-auto hide-scrollbar space-x-8 text-sm font-bold text-slate-500">
                <button @click="activeTab = 'overview'" :class="{'text-maroon border-maroon': activeTab === 'overview', 'border-transparent hover:text-slate-800 hover:border-slate-300': activeTab !== 'overview'}" class="border-b-[3px] py-4 whitespace-nowrap transition-all duration-300">Overview</button>
                <button @click="activeTab = 'media'" :class="{'text-maroon border-maroon': activeTab === 'media', 'border-transparent hover:text-slate-800 hover:border-slate-300': activeTab !== 'media'}" class="border-b-[3px] py-4 whitespace-nowrap transition-all duration-300">Photos & Media</button>
                <button @click="activeTab = 'interaction'" :class="{'text-maroon border-maroon': activeTab === 'interaction', 'border-transparent hover:text-slate-800 hover:border-slate-300': activeTab !== 'interaction'}" class="border-b-[3px] py-4 whitespace-nowrap transition-all duration-300">User Interactions</button>
                <button @click="activeTab = 'admin'" :class="{'text-maroon border-maroon': activeTab === 'admin', 'border-transparent hover:text-slate-800 hover:border-slate-300': activeTab !== 'admin'}" class="border-b-[3px] py-4 whitespace-nowrap transition-all duration-300 flex items-center gap-2">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                    Admin Logs
                </button>
            </nav>
        </div>
    </div>

    <!-- Tab Contents -->
    <div class="mt-8 relative min-h-[400px]">
        
        <!-- OVERVIEW TAB -->
        <div x-show="activeTab === 'overview'" x-transition:enter="transition ease-out duration-300" x-transition:enter-start="opacity-0 translate-y-4" x-transition:enter-end="opacity-100 translate-y-0" class="space-y-6" x-cloak>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <!-- Personal Info Card -->
                <div class="bg-white rounded-[1.5rem] border border-slate-100 p-8 shadow-xl shadow-slate-200/40 relative overflow-hidden group hover:shadow-2xl hover:shadow-slate-200/50 transition-all duration-300">
                    <div class="absolute top-0 right-0 p-4 opacity-5 group-hover:opacity-10 transition-opacity duration-300">
                        <svg class="w-24 h-24 text-maroon" fill="currentColor" viewBox="0 0 24 24"><path d="M12 12c2.21 0 4-1.79 4-4s-1.79-4-4-4-4 1.79-4 4 1.79 4 4 4zm0 2c-2.67 0-8 1.34-8 4v2h16v-2c0-2.66-5.33-4-8-4z"/></svg>
                    </div>
                    
                    <h3 class="text-xl font-extrabold text-slate-800 tracking-tight mb-6 flex items-center gap-3">
                        <div class="p-2 bg-maroon/10 rounded-lg text-maroon">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                        </div>
                        Personal Information
                    </h3>
                    <div class="space-y-4 text-sm relative z-10">
                        <div class="flex justify-between items-center border-b border-slate-100 pb-3">
                            <span class="text-slate-500 font-medium">Email Address</span>
                            <span class="font-bold text-slate-900 bg-slate-50 px-3 py-1 rounded-lg border border-slate-100">{{ $user->email }}</span>
                        </div>
                        <div class="flex justify-between items-center border-b border-slate-100 pb-3">
                            <span class="text-slate-500 font-medium">Phone Number</span>
                            <span class="font-bold text-slate-900">{{ $user->phone ?? 'N/A' }}</span>
                        </div>
                        <div class="flex justify-between items-center border-b border-slate-100 pb-3">
                            <span class="text-slate-500 font-medium">Date of Birth</span>
                            <span class="font-bold text-slate-900">{{ $user->profile?->date_of_birth ? \Carbon\Carbon::parse($user->profile->date_of_birth)->format('M d, Y') : 'N/A' }}</span>
                        </div>
                        <div class="flex justify-between items-center border-b border-slate-100 pb-3">
                            <span class="text-slate-500 font-medium">Religion</span>
                            <span class="font-bold text-slate-900">{{ $user->profile?->religion ?? 'N/A' }}</span>
                        </div>
                        <div class="flex justify-between items-center pb-1">
                            <span class="text-slate-500 font-medium">Marital Status</span>
                            <span class="font-bold text-slate-900">{{ $user->profile?->marital_status ?? 'N/A' }}</span>
                        </div>
                    </div>
                </div>

                <!-- Family & Location Card -->
                <div class="bg-white rounded-[1.5rem] border border-slate-100 p-8 shadow-xl shadow-slate-200/40 relative overflow-hidden group hover:shadow-2xl hover:shadow-slate-200/50 transition-all duration-300">
                    <div class="absolute top-0 right-0 p-4 opacity-5 group-hover:opacity-10 transition-opacity duration-300">
                        <svg class="w-24 h-24 text-maroon" fill="currentColor" viewBox="0 0 24 24"><path d="M12 2C8.13 2 5 5.13 5 9c0 5.25 7 13 7 13s7-7.75 7-13c0-3.87-3.13-7-7-7zm0 9.5c-1.38 0-2.5-1.12-2.5-2.5s1.12-2.5 2.5-2.5 2.5 1.12 2.5 2.5-1.12 2.5-2.5 2.5z"/></svg>
                    </div>

                    <h3 class="text-xl font-extrabold text-slate-800 tracking-tight mb-6 flex items-center gap-3">
                        <div class="p-2 bg-maroon/10 rounded-lg text-maroon">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg>
                        </div>
                        Location & Background
                    </h3>
                    <div class="space-y-4 text-sm relative z-10">
                        <div class="flex justify-between items-center border-b border-slate-100 pb-3">
                            <span class="text-slate-500 font-medium">City, State</span>
                            <span class="font-bold text-slate-900">{{ $user->profile?->city ?? 'N/A' }}, {{ $user->profile?->state ?? 'N/A' }}</span>
                        </div>
                        <div class="flex justify-between items-center border-b border-slate-100 pb-3">
                            <span class="text-slate-500 font-medium">Country</span>
                            <span class="font-bold text-slate-900 bg-slate-50 px-3 py-1 rounded-lg border border-slate-100">{{ $user->profile?->country ?? 'N/A' }}</span>
                        </div>
                        <div class="flex justify-between items-center border-b border-slate-100 pb-3">
                            <span class="text-slate-500 font-medium">Education Level</span>
                            <span class="font-bold text-slate-900">{{ $user->profile?->education_level ?? 'N/A' }}</span>
                        </div>
                        <div class="flex justify-between items-center border-b border-slate-100 pb-3">
                            <span class="text-slate-500 font-medium">Profession</span>
                            <span class="font-bold text-slate-900">{{ $user->profile?->profession ?? 'N/A' }}</span>
                        </div>
                        <div class="flex justify-between items-center pb-1">
                            <span class="text-slate-500 font-medium">Annual Income</span>
                            <span class="font-bold text-emerald-600">{{ $user->profile?->annual_income ?? 'N/A' }}</span>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Bio Card -->
            <div class="bg-white rounded-[1.5rem] border border-slate-100 p-8 shadow-xl shadow-slate-200/40 mb-6">
                <h3 class="text-xl font-extrabold text-slate-800 tracking-tight mb-4 flex items-center gap-3">
                    <div class="p-2 bg-slate-100 rounded-lg text-slate-600">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    </div>
                    About {{ explode(' ', $user->name)[0] }}
                </h3>
                <div class="bg-slate-50 border border-slate-100 rounded-xl p-6">
                    <p class="text-sm text-slate-600 leading-relaxed font-medium">{{ $user->profile?->bio ?: 'No bio provided for this profile.' }}</p>
                </div>
            </div>

            <!-- Partner Preferences & Family Details Grid -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <!-- Partner Preferences -->
                <div class="bg-white rounded-[1.5rem] border border-slate-100 p-8 shadow-xl shadow-slate-200/40">
                    <h3 class="text-xl font-extrabold text-slate-800 tracking-tight mb-6 flex items-center gap-3">
                        <div class="p-2 bg-maroon/10 rounded-lg text-maroon">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z"/></svg>
                        </div>
                        Partner Preferences
                    </h3>
                    @if($user->partnerPreference)
                        <div class="space-y-3 text-sm">
                            <div class="flex justify-between py-2 border-b border-slate-100">
                                <span class="text-slate-500 font-medium">Age Range</span>
                                <span class="font-bold text-slate-900">{{ $user->partnerPreference->age_from }} - {{ $user->partnerPreference->age_to }} Yrs</span>
                            </div>
                            <div class="flex justify-between py-2 border-b border-slate-100">
                                <span class="text-slate-500 font-medium">Religion</span>
                                <span class="font-bold text-slate-900">{{ !empty($user->partnerPreference->religion) ? implode(', ', (array)$user->partnerPreference->religion) : 'Any Religion' }}</span>
                            </div>
                            <div class="flex justify-between py-2 border-b border-slate-100">
                                <span class="text-slate-500 font-medium">Marital Status</span>
                                <span class="font-bold text-slate-900">{{ !empty($user->partnerPreference->marital_status) ? implode(', ', (array)$user->partnerPreference->marital_status) : 'Any Status' }}</span>
                            </div>
                            <div class="flex justify-between py-2 border-b border-slate-100">
                                <span class="text-slate-500 font-medium">Diet</span>
                                <span class="font-bold text-slate-900">{{ $user->partnerPreference->diet ?: 'Doesn\'t Matter' }}</span>
                            </div>
                        </div>
                    @else
                        <p class="text-sm text-slate-500 font-medium">No partner preferences saved.</p>
                    @endif
                </div>

                <!-- Family & Horoscope Details -->
                <div class="bg-white rounded-[1.5rem] border border-slate-100 p-8 shadow-xl shadow-slate-200/40">
                    <h3 class="text-xl font-extrabold text-slate-800 tracking-tight mb-6 flex items-center gap-3">
                        <div class="p-2 bg-amber-100 rounded-lg text-amber-700">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg>
                        </div>
                        Family & Horoscope
                    </h3>
                    <div class="space-y-3 text-sm">
                        <div class="flex justify-between py-2 border-b border-slate-100">
                            <span class="text-slate-500 font-medium">Family Type</span>
                            <span class="font-bold text-slate-900">{{ $user->familyDetail?->family_type ?? 'N/A' }}</span>
                        </div>
                        <div class="flex justify-between py-2 border-b border-slate-100">
                            <span class="text-slate-500 font-medium">Family Values</span>
                            <span class="font-bold text-slate-900">{{ $user->familyDetail?->family_values ?? 'N/A' }}</span>
                        </div>
                        <div class="flex justify-between py-2 border-b border-slate-100">
                            <span class="text-slate-500 font-medium">Rashi / Nakshatra</span>
                            <span class="font-bold text-slate-900">{{ $user->horoscopeDetail?->rashi ?? 'N/A' }} / {{ $user->horoscopeDetail?->nakshatra ?? 'N/A' }}</span>
                        </div>
                        <div class="flex justify-between py-2">
                            <span class="text-slate-500 font-medium">Manglik Status</span>
                            <span class="font-bold text-slate-900">{{ $user->horoscopeDetail?->manglik ?? 'N/A' }}</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- MEDIA TAB -->
        <div x-show="activeTab === 'media'" x-transition:enter="transition ease-out duration-300" x-transition:enter-start="opacity-0 translate-y-4" x-transition:enter-end="opacity-100 translate-y-0" class="bg-white rounded-[1.5rem] border border-slate-100 p-8 shadow-xl shadow-slate-200/40" x-cloak>
            <div class="flex justify-between items-center mb-6">
                <h3 class="text-xl font-extrabold text-slate-800 tracking-tight">Photos Gallery</h3>
                <span class="bg-slate-100 text-slate-600 px-3 py-1 rounded-full text-xs font-bold">{{ $user->photos ? $user->photos->count() : 0 }} Photos</span>
            </div>
            
            @if($user->photos && $user->photos->count() > 0)
                <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-5 gap-4">
                    @foreach($user->photos as $photo)
                        <div class="relative group aspect-square rounded-2xl overflow-hidden border-2 border-transparent hover:border-maroon transition-all duration-300 shadow-md">
                            <img src="{{ asset('storage/'.$photo->photo_path) }}" class="w-full h-full object-cover transition-transform duration-500 group-hover:scale-110">
                            @if($photo->is_primary)
                                <div class="absolute top-2 left-2 bg-gradient-to-r from-maroon to-red-800 text-white text-[10px] font-black px-2.5 py-1 rounded-full shadow-lg border border-red-900/50">PRIMARY</div>
                            @endif
                            <div class="absolute inset-0 bg-black/40 opacity-0 group-hover:opacity-100 transition-opacity duration-300 flex items-center justify-center">
                                <a href="{{ asset('storage/'.$photo->photo_path) }}" target="_blank" class="p-2 bg-white rounded-full text-slate-800 hover:text-maroon transform hover:scale-110 transition-transform">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                </a>
                            </div>
                        </div>
                    @endforeach
                </div>
            @else
                <div class="text-center py-16 bg-slate-50 border-2 border-dashed border-slate-200 rounded-2xl flex flex-col items-center justify-center">
                    <svg class="w-16 h-16 text-slate-300 mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                    <p class="text-slate-500 font-semibold">No photos uploaded yet.</p>
                </div>
            @endif
        </div>



        <!-- INTERACTION TAB -->
        <div x-show="activeTab === 'interaction'" x-transition:enter="transition ease-out duration-300" x-transition:enter-start="opacity-0 translate-y-4" x-transition:enter-end="opacity-100 translate-y-0" class="space-y-6" x-cloak>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <!-- Interests Sent -->
                <div class="bg-white rounded-[1.5rem] border border-slate-100 p-8 shadow-xl shadow-slate-200/40">
                    <h3 class="text-xl font-extrabold text-slate-800 tracking-tight mb-6 flex items-center justify-between">
                        <div class="flex items-center gap-3">
                            <div class="p-2 bg-blue-100 rounded-lg text-blue-600">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8"/></svg>
                            </div>
                            Interests Sent
                        </div>
                        <span class="bg-slate-100 text-slate-600 px-3 py-1 rounded-full text-xs font-bold">{{ $user->sentInterests ? $user->sentInterests->count() : 0 }}</span>
                    </h3>
                    @if($user->sentInterests && $user->sentInterests->count() > 0)
                        <ul class="space-y-4">
                            @foreach($user->sentInterests->take(5) as $interest)
                                <li class="flex items-center justify-between p-4 bg-slate-50 rounded-xl border border-slate-100 hover:border-blue-200 transition-colors">
                                    <div class="font-bold text-sm text-slate-700">To User #{{ $interest->receiver_id }}</div>
                                    <span class="px-2.5 py-1 rounded-md text-[10px] font-black uppercase tracking-wider bg-white shadow-sm border border-slate-200 text-slate-600">{{ $interest->status }}</span>
                                </li>
                            @endforeach
                        </ul>
                    @else
                        <div class="text-center py-10 bg-slate-50 rounded-xl border border-slate-100">
                            <p class="text-sm font-semibold text-slate-500">No interests sent yet.</p>
                        </div>
                    @endif
                </div>

                <!-- Interests Received -->
                <div class="bg-white rounded-[1.5rem] border border-slate-100 p-8 shadow-xl shadow-slate-200/40">
                    <h3 class="text-xl font-extrabold text-slate-800 tracking-tight mb-6 flex items-center justify-between">
                        <div class="flex items-center gap-3">
                            <div class="p-2 bg-pink-100 rounded-lg text-pink-600">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z"/></svg>
                            </div>
                            Interests Received
                        </div>
                        <span class="bg-slate-100 text-slate-600 px-3 py-1 rounded-full text-xs font-bold">{{ $user->receivedInterests ? $user->receivedInterests->count() : 0 }}</span>
                    </h3>
                    @if($user->receivedInterests && $user->receivedInterests->count() > 0)
                        <ul class="space-y-4">
                            @foreach($user->receivedInterests->take(5) as $interest)
                                <li class="flex items-center justify-between p-4 bg-slate-50 rounded-xl border border-slate-100 hover:border-pink-200 transition-colors">
                                    <div class="font-bold text-sm text-slate-700">From User #{{ $interest->sender_id }}</div>
                                    <span class="px-2.5 py-1 rounded-md text-[10px] font-black uppercase tracking-wider bg-white shadow-sm border border-slate-200 text-slate-600">{{ $interest->status }}</span>
                                </li>
                            @endforeach
                        </ul>
                    @else
                        <div class="text-center py-10 bg-slate-50 rounded-xl border border-slate-100">
                            <p class="text-sm font-semibold text-slate-500">No interests received yet.</p>
                        </div>
                    @endif
                </div>
            </div>
        </div>

        <!-- ADMIN TOOLS & LOGS TAB -->
        <div x-show="activeTab === 'admin'" x-transition:enter="transition ease-out duration-300" x-transition:enter-start="opacity-0 translate-y-4" x-transition:enter-end="opacity-100 translate-y-0" class="space-y-6" x-cloak>
            
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                
                <!-- Admin Notes -->
                <div class="lg:col-span-1 bg-white rounded-[1.5rem] border border-slate-100 shadow-xl shadow-slate-200/40 p-8 flex flex-col h-[550px]">
                    <h3 class="text-xl font-extrabold text-slate-800 tracking-tight mb-6 flex items-center gap-3">
                        <div class="p-2 bg-amber-100 rounded-lg text-amber-600">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                        </div>
                        Private Notes
                    </h3>
                    
                    <div class="flex-1 overflow-y-auto space-y-4 mb-6 pr-2 custom-scrollbar">
                        @forelse($user->adminNotes as $note)
                            <div class="bg-amber-50/50 p-4 rounded-xl border border-amber-100/50">
                                <div class="flex justify-between items-center text-xs mb-3 border-b border-amber-100 pb-2">
                                    <span class="font-black text-amber-700 uppercase tracking-wider">{{ $note->creator->name ?? 'Admin' }}</span>
                                    <span class="text-amber-600/70 font-semibold">{{ $note->created_at->format('M d, g:i A') }}</span>
                                </div>
                                <p class="text-sm text-slate-700 whitespace-pre-wrap font-medium leading-relaxed">{{ $note->note }}</p>
                            </div>
                        @empty
                            <div class="h-full flex flex-col items-center justify-center opacity-50">
                                <svg class="w-12 h-12 text-slate-400 mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"/></svg>
                                <p class="text-sm font-semibold text-slate-500">No private notes.</p>
                            </div>
                        @endforelse
                    </div>

                    <form action="{{ route('admin.users.add-note', $user->id) }}" method="POST" class="mt-auto pt-4 bg-white relative">
                        @csrf
                        <textarea name="note" rows="3" class="w-full bg-slate-50 border border-slate-200 rounded-xl text-sm focus:ring-4 focus:ring-amber-500/20 focus:border-amber-500 placeholder-slate-400 p-4 font-medium resize-none transition-all" placeholder="Write a secure private note..."></textarea>
                        <button type="submit" class="mt-3 w-full bg-slate-800 text-white font-bold py-3 rounded-xl text-sm hover:bg-slate-700 transition-all shadow-lg shadow-slate-800/20 active:scale-95">Save Note</button>
                    </form>
                </div>

                <!-- Activity Logs Timeline -->
                <div class="lg:col-span-2 bg-white rounded-[1.5rem] border border-slate-100 shadow-xl shadow-slate-200/40 p-8 h-[550px] flex flex-col">
                    <h3 class="text-xl font-extrabold text-slate-800 tracking-tight mb-8 flex items-center gap-3">
                        <div class="p-2 bg-purple-100 rounded-lg text-purple-600">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        </div>
                        Activity History
                    </h3>
                    
                    <div class="flex-1 overflow-y-auto pr-4 space-y-8 relative before:absolute before:inset-0 before:ml-5 before:-translate-x-px md:before:mx-auto md:before:translate-x-0 before:h-full before:w-0.5 before:bg-slate-200 custom-scrollbar">
                        @forelse($activityLogs as $log)
                            <div class="relative flex items-center justify-between md:justify-normal md:odd:flex-row-reverse group">
                                <!-- Marker -->
                                <div class="flex items-center justify-center w-10 h-10 rounded-full border-4 border-white bg-slate-200 text-slate-500 shrink-0 md:order-1 md:group-odd:-translate-x-1/2 md:group-even:translate-x-1/2 shadow-md relative z-10">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
                                </div>
                                <!-- Content -->
                                <div class="w-[calc(100%-4rem)] md:w-[calc(50%-2.5rem)] bg-slate-50 border border-slate-100 p-4 rounded-2xl shadow-sm hover:shadow-md hover:border-slate-300 transition-all">
                                    <div class="flex justify-between items-start mb-2">
                                        <div class="font-extrabold text-slate-800 text-sm capitalize">{{ $log->description }}</div>
                                        <time class="text-[10px] font-black uppercase tracking-wider text-slate-400 bg-white px-2 py-1 rounded shadow-sm border border-slate-100">{{ $log->created_at->diffForHumans() }}</time>
                                    </div>
                                    <div class="text-xs font-semibold text-slate-500 flex items-center gap-1.5">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                                        {{ $log->causer ? $log->causer->name : 'System Action' }}
                                    </div>
                                </div>
                            </div>
                        @empty
                            <div class="h-full flex flex-col items-center justify-center opacity-50 w-full relative z-10 bg-white">
                                <svg class="w-16 h-16 text-slate-300 mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                <p class="text-sm font-bold text-slate-500">No activity logs recorded yet.</p>
                            </div>
                        @endforelse
                    </div>
                </div>

            </div>
        </div>

    </div>
</div>

<style>
    /* Custom Scrollbar for inner scrolling containers */
    .custom-scrollbar::-webkit-scrollbar {
        width: 6px;
    }
    .custom-scrollbar::-webkit-scrollbar-track {
        background: transparent; 
    }
    .custom-scrollbar::-webkit-scrollbar-thumb {
        background: #cbd5e1; 
        border-radius: 10px;
    }
    .custom-scrollbar::-webkit-scrollbar-thumb:hover {
        background: #94a3b8; 
    }
</style>
@endsection
