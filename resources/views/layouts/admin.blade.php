<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/png" href="{{ asset('assets/favicon.png') }}">
    <link rel="shortcut icon" type="image/png" href="{{ asset('assets/favicon.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('assets/favicon.png') }}">
    <title>@yield('title', 'Admin Panel') - BandhanHub Admin</title>
    <meta name="description" content="@yield('meta_description', 'BandhanHub Admin Panel for managing profiles, subscriptions, master data, complaints, and site settings.')">
    <meta name="robots" content="noindex, nofollow">
    
    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Playfair+Display:ital,wght@0,600;0,700;1,600&display=swap" rel="stylesheet">
    
    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    
    <!-- jQuery, DataTables & SweetAlert2 -->
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script>window.jQuery || document.write('<script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.7.1/jquery.min.js"><\/script>')</script>
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/jquery.dataTables.min.css">
    <script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <meta name="csrf-token" content="{{ csrf_token() }}">
    <script>
        if (typeof $ !== 'undefined') {
            $.ajaxSetup({
                headers: {
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                }
            });
        }
    </script>

    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: { maroon: '#8d1329', gold: '#c89b3c', cream: '#faf7f2', darkgray: '#2f2f2f' },
                    fontFamily: { sans: ['Inter', 'sans-serif'], serif: ['Playfair Display', 'serif'] }
                }
            }
        }
    </script>
    <style>
        body { background-color: #f8f9fa; }
        .sidebar { 
            background-color: #333333; 
            color: #ffffff; 
            box-shadow: 4px 0 24px rgba(0,0,0,0.15);
        }
        .sidebar-link { 
            display: flex; align-items: center; padding: 0.55rem 0.85rem; border-radius: 0.65rem; 
            transition: all 0.25s cubic-bezier(0.4, 0, 0.2, 1); color: #cbd5e1; font-weight: 500;
            font-size: 0.9rem;
            margin-bottom: 0.1rem;
        }
        .sidebar-link:hover, .sidebar-link.active { 
            background: rgba(200, 155, 60, 0.15); 
            color: #c89b3c; 
            transform: translateX(3px);
        }
        .sidebar-link svg { width: 1.25rem; height: 1.25rem; margin-right: 0.65rem; transition: all 0.25s ease; flex-shrink: 0; }
        .sidebar-link:hover svg, .sidebar-link.active svg { transform: scale(1.1); color: #c89b3c; }
    </style>
    @yield('styles')
</head>
<body class="font-sans antialiased text-darkgray flex h-screen overflow-hidden">

    <!-- Sidebar -->
    <aside class="sidebar w-64 flex-shrink-0 hidden md:flex flex-col border-r border-[#444444] relative z-20">
        <div class="p-6 flex items-center justify-center border-b border-[#444444]">
            <div class="bg-white/95 px-4 py-2 rounded-xl shadow-lg">
                <img src="{{ asset('assets/logo.png') }}" alt="BandhanHub Admin" class="max-h-10 w-auto">
            </div>
        </div>
        <nav class="flex-1 overflow-y-auto p-3 space-y-0.5">
            <a href="{{ route('admin.dashboard') }}" class="sidebar-link {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg>
                Dashboard
            </a>
            <a href="{{ route('admin.users.index') }}" class="sidebar-link {{ request()->routeIs('admin.users.*') ? 'active' : '' }}">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/></svg>
                Users
            </a>

            <a href="{{ route('admin.subscriptions.index') }}" class="sidebar-link {{ request()->routeIs('admin.subscriptions.index', 'admin.subscriptions.show') ? 'active' : '' }}">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"/></svg>
                Subscriptions
            </a>
            <a href="{{ route('admin.payment-gateways.index') }}" class="sidebar-link {{ request()->routeIs('admin.payment-gateways.*') ? 'active' : '' }}">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
                <span>Payment Gateways</span>
                @php
                    $sidebarActiveGw = \App\Models\SiteSetting::getActivePaymentGateway();
                @endphp
                <span class="ml-auto text-[10px] font-bold px-1.5 py-0.5 rounded uppercase {{ $sidebarActiveGw === 'razorpay' ? 'bg-emerald-500/20 text-emerald-400' : 'bg-blue-500/20 text-blue-400' }}">
                    {{ $sidebarActiveGw === 'razorpay' ? 'RZP' : 'PAYTM' }}
                </span>
            </a>
            <a href="{{ route('admin.subscriptions.status') }}" class="sidebar-link {{ request()->routeIs('admin.subscriptions.status') ? 'active' : '' }}">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                Check Payment Status
            </a>
            <a href="{{ route('admin.subscriptions.logs') }}" class="sidebar-link {{ request()->routeIs('admin.subscriptions.logs') ? 'active' : '' }}">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                Gateway Activity Logs
            </a>
            <a href="{{ route('admin.plans.index') }}" class="sidebar-link {{ request()->routeIs('admin.plans.*') ? 'active' : '' }}">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>
                Plans & Pricing
            </a>
            <a href="{{ route('admin.coupons.index') }}" class="sidebar-link {{ request()->routeIs('admin.coupons.*') ? 'active' : '' }}">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 5v2m0 4v2m0 4v2M5 5a2 2 0 00-2 2v3a2 2 0 110 4v3a2 2 0 002 2h14a2 2 0 002-2v-3a2 2 0 110-4V7a2 2 0 00-2-2H5z"/></svg>
                Coupons
            </a>
            <a href="{{ route('admin.referrals.index') }}" class="sidebar-link {{ request()->routeIs('admin.referrals.*') ? 'active' : '' }}">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z"/></svg>
                Referrals
            </a>
            <a href="{{ route('admin.stories.index') }}" class="sidebar-link {{ request()->routeIs('admin.stories.*') ? 'active' : '' }}">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z"/></svg>
                Success Stories
            </a>
            <a href="{{ route('admin.complaints.index') }}" class="sidebar-link {{ request()->routeIs('admin.complaints.*') ? 'active' : '' }}">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 5.636l-3.536 3.536m0 5.656l3.536 3.536M9.172 9.172L5.636 5.636m3.536 9.192l-3.536 3.536M21 12a9 9 0 11-18 0 9 9 0 0118 0zm-5 0a4 4 0 11-8 0 4 4 0 018 0z"/></svg>
                Complaints & Helpdesk
            </a>
            <a href="{{ route('admin.reports.index') }}" class="sidebar-link {{ request()->routeIs('admin.reports.*') ? 'active' : '' }}">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/></svg>
                Analytics & Reports
            </a>
            <a href="{{ route('admin.roles.index') }}" class="sidebar-link {{ request()->routeIs('admin.roles.*') ? 'active' : '' }}">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                Roles & Permissions
            </a>
            <a href="{{ route('admin.settings.index') }}" class="sidebar-link {{ request()->routeIs('admin.settings.*') ? 'active' : '' }}">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                Site Settings / CMS
            </a>

            <!-- System Data Dropdown -->
            <div x-data="{ open: {{ request()->routeIs('admin.master.*') ? 'true' : 'false' }} }" class="mt-2 mb-1">
                <button @click="open = !open" type="button" class="w-full flex items-center justify-between px-4 py-2 text-gray-400 hover:text-gold transition-colors focus:outline-none">
                    <span class="text-xs font-semibold uppercase tracking-wider">Configurations</span>
                    <svg class="w-4 h-4 transition-transform duration-200" :class="{'rotate-180': open}" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>

                </button>
                
                <div x-show="open" x-transition class="space-y-1 border-l border-[#444444] ml-6 pl-2 mb-4 mt-2">
                    <a href="{{ route('admin.master.countries.index') }}" class="sidebar-link !py-1.5 !text-[13px] {{ request()->routeIs('admin.master.countries.*') ? 'active' : '' }}">
                
                Countries
            </a>
            <a href="{{ route('admin.master.states.index') }}" class="sidebar-link !py-1.5 !text-[13px] {{ request()->routeIs('admin.master.states.*') ? 'active' : '' }}">
                
                States
            </a>
            <a href="{{ route('admin.master.cities.index') }}" class="sidebar-link !py-1.5 !text-[13px] {{ request()->routeIs('admin.master.cities.*') ? 'active' : '' }}">
                
                Cities
            </a>

            <!-- Religion Data Section -->
            <a href="{{ route('admin.master.religions.index') }}" class="sidebar-link !py-1.5 !text-[13px] {{ request()->routeIs('admin.master.religions.*') ? 'active' : '' }}">
                
                Religions
            </a>

            <a href="{{ route('admin.master.communities.index') }}" class="sidebar-link !py-1.5 !text-[13px] {{ request()->routeIs('admin.master.communities.*') ? 'active' : '' }}">
                
                Communities
            </a>

            <!-- Personal Attributes -->
            <a href="{{ route('admin.master.marital-statuses.index') }}" class="sidebar-link !py-1.5 !text-[13px] {{ request()->routeIs('admin.master.marital-statuses.*') ? 'active' : '' }}">
                
                Marital Status
            </a>
            <a href="{{ route('admin.master.heights.index') }}" class="sidebar-link !py-1.5 !text-[13px] {{ request()->routeIs('admin.master.heights.*') ? 'active' : '' }}">
                
                Heights
            </a>
            <a href="{{ route('admin.master.weights.index') }}" class="sidebar-link !py-1.5 !text-[13px] {{ request()->routeIs('admin.master.weights.*') ? 'active' : '' }}">
                
                Weights
            </a>
            <a href="{{ route('admin.master.body-types.index') }}" class="sidebar-link !py-1.5 !text-[13px] {{ request()->routeIs('admin.master.body-types.*') ? 'active' : '' }}">
                
                Body Types
            </a>
            <a href="{{ route('admin.master.skin-tones.index') }}" class="sidebar-link !py-1.5 !text-[13px] {{ request()->routeIs('admin.master.skin-tones.*') ? 'active' : '' }}">
                
                Skin Tones
            </a>

            <a href="{{ route('admin.master.disabilities.index') }}" class="sidebar-link !py-1.5 !text-[13px] {{ request()->routeIs('admin.master.disabilities.*') ? 'active' : '' }}">
                
                Disabilities
            </a>
            <a href="{{ route('admin.master.manglik-statuses.index') }}" class="sidebar-link !py-1.5 !text-[13px] {{ request()->routeIs('admin.master.manglik-statuses.*') ? 'active' : '' }}">
                
                Manglik Status
            </a>
            <!-- Education & Career -->
            <a href="{{ route('admin.master.qualifications.index') }}" class="sidebar-link !py-1.5 !text-[13px] {{ request()->routeIs('admin.master.qualifications.*') ? 'active' : '' }}">
                
                Qualifications
            </a>
            <a href="{{ route('admin.master.education-fields.index') }}" class="sidebar-link !py-1.5 !text-[13px] {{ request()->routeIs('admin.master.education-fields.*') ? 'active' : '' }}">
                
                Education Fields
            </a>
            <a href="{{ route('admin.master.occupations.index') }}" class="sidebar-link !py-1.5 !text-[13px] {{ request()->routeIs('admin.master.occupations.*') ? 'active' : '' }}">
                
                Occupations
            </a>
            <a href="{{ route('admin.master.industries.index') }}" class="sidebar-link !py-1.5 !text-[13px] {{ request()->routeIs('admin.master.industries.*') ? 'active' : '' }}">
                
                Industries
            </a>
            <a href="{{ route('admin.master.income-ranges.index') }}" class="sidebar-link !py-1.5 !text-[13px] {{ request()->routeIs('admin.master.income-ranges.*') ? 'active' : '' }}">
                
                Income Ranges
            </a>
            <a href="{{ route('admin.master.employment-types.index') }}" class="sidebar-link !py-1.5 !text-[13px] {{ request()->routeIs('admin.master.employment-types.*') ? 'active' : '' }}">
                
                Employment Types
            </a>
            <!-- Lifestyle & Preferences -->
            <a href="{{ route('admin.master.diet-types.index') }}" class="sidebar-link !py-1.5 !text-[13px] {{ request()->routeIs('admin.master.diet-types.*') ? 'active' : '' }}">
                
                Diet Types
            </a>
            <a href="{{ route('admin.master.languages.index') }}" class="sidebar-link !py-1.5 !text-[13px] {{ request()->routeIs('admin.master.languages.*') ? 'active' : '' }}">
                
                Languages
            </a>
            <a href="{{ route('admin.master.mother-tongues.index') }}" class="sidebar-link !py-1.5 !text-[13px] {{ request()->routeIs('admin.master.mother-tongues.*') ? 'active' : '' }}">
                
                Mother Tongues
            </a>
            <a href="{{ route('admin.master.hobbies.index') }}" class="sidebar-link !py-1.5 !text-[13px] {{ request()->routeIs('admin.master.hobbies.*') ? 'active' : '' }}">
                
                Hobbies
            </a>
            <!-- Family & Astrological Master Data -->
            <a href="{{ route('admin.master.family-values.index') }}" class="sidebar-link !py-1.5 !text-[13px] {{ request()->routeIs('admin.master.family-values.*') ? 'active' : '' }}">
                
                Family Values
            </a>
            <a href="{{ route('admin.master.family-types.index') }}" class="sidebar-link !py-1.5 !text-[13px] {{ request()->routeIs('admin.master.family-types.*') ? 'active' : '' }}">
                
                Family Types
            </a>
            <a href="{{ route('admin.master.family-statuses.index') }}" class="sidebar-link !py-1.5 !text-[13px] {{ request()->routeIs('admin.master.family-statuses.*') ? 'active' : '' }}">
                
                Family Statuses
            </a>

            <a href="{{ route('admin.master.residential-statuses.index') }}" class="sidebar-link !py-1.5 !text-[13px] {{ request()->routeIs('admin.master.residential-statuses.*') ? 'active' : '' }}">
                
                Residential Status
            </a>
            <a href="{{ route('admin.master.citizenships.index') }}" class="sidebar-link !py-1.5 !text-[13px] {{ request()->routeIs('admin.master.citizenships.*') ? 'active' : '' }}">
                
                Citizenships
            </a>


                </div>
            </div>
</nav>

    </aside>

    <!-- Main Content -->
    <main class="flex-1 flex flex-col h-screen overflow-hidden">
        <!-- Top Header -->
        <header class="relative z-30 bg-white shadow-sm h-16 flex-shrink-0 flex items-center justify-between px-6">
            <div class="flex items-center gap-4">
                <button class="md:hidden text-gray-500 hover:text-maroon">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/></svg>
                </button>
                <h2 class="text-xl font-serif font-bold text-darkgray">@yield('page-title')</h2>
            </div>
            <div class="relative" x-data="{ userMenuOpen: false }">
                <button @click="userMenuOpen = !userMenuOpen" @click.outside="userMenuOpen = false" class="flex items-center gap-2.5 p-1.5 rounded-lg hover:bg-gray-100 transition-colors focus:outline-none">
                    <div class="w-8 h-8 bg-gold text-white rounded-full flex items-center justify-center font-bold text-sm shadow-sm">
                        {{ substr(auth()->user()->name, 0, 1) }}
                    </div>
                    <span class="text-sm font-semibold hidden sm:block text-darkgray">{{ auth()->user()->name }}</span>
                    <svg class="w-4 h-4 text-gray-500 transition-transform duration-200" :class="{'rotate-180': userMenuOpen}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                    </svg>
                </button>

                <!-- Dropdown Menu -->
                <div x-show="userMenuOpen" 
                     x-transition:enter="transition ease-out duration-100"
                     x-transition:enter-start="transform opacity-0 scale-95"
                     x-transition:enter-end="transform opacity-100 scale-100"
                     x-transition:leave="transition ease-in duration-75"
                     x-transition:leave-start="transform opacity-100 scale-100"
                     x-transition:leave-end="transform opacity-0 scale-95"
                     class="absolute right-0 mt-2 w-48 bg-white rounded-xl shadow-xl border border-gray-100 py-1.5 z-50 divide-y divide-gray-100"
                     style="display: none;">
                    
                    <div class="px-4 py-2.5">
                        <p class="text-xs font-medium text-gray-400">Signed in as</p>
                        <p class="text-sm font-bold text-darkgray truncate">{{ auth()->user()->name }}</p>
                    </div>

                    <div class="py-1">
                        <a href="{{ route('admin.profile.edit') }}" class="flex items-center gap-2.5 px-4 py-2 text-sm text-gray-700 hover:bg-cream hover:text-maroon transition-colors font-medium">
                            <svg class="w-4 h-4 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                            </svg>
                            Profile
                        </a>
                    </div>

                    <div class="py-1">
                        <form action="{{ route('logout') }}" method="POST">
                            @csrf
                            <button type="submit" class="w-full flex items-center gap-2.5 px-4 py-2 text-sm text-red-600 hover:bg-red-50 transition-colors font-medium">
                                <svg class="w-4 h-4 text-red-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/>
                                </svg>
                                Logout
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </header>

        <!-- Top-Right Floating Toast Notifications -->
        <div class="fixed top-5 right-5 z-50 flex flex-col gap-3 max-w-sm w-full pointer-events-none">
            @if(session('success'))
                <div x-data="{ show: true }" 
                     x-init="setTimeout(() => show = false, 4000)" 
                     x-show="show" 
                     x-transition:enter="transition ease-out duration-300 transform"
                     x-transition:enter-start="opacity-0 -translate-y-2 scale-95"
                     x-transition:enter-end="opacity-100 translate-y-0 scale-100"
                     x-transition:leave="transition ease-in duration-200 transform"
                     x-transition:leave-start="opacity-100 translate-y-0 scale-100"
                     x-transition:leave-end="opacity-0 -translate-y-2 scale-95"
                     class="pointer-events-auto bg-white border-l-4 border-green-500 rounded-xl shadow-2xl p-4 flex items-start gap-3 border border-gray-100">
                    <div class="w-8 h-8 rounded-full bg-green-100 text-green-600 flex items-center justify-center flex-shrink-0">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                        </svg>
                    </div>
                    <div class="flex-1 pt-0.5">
                        <p class="text-xs font-bold uppercase tracking-wider text-green-600">Success</p>
                        <p class="text-sm font-semibold text-darkgray mt-0.5">{{ session('success') }}</p>
                    </div>
                    <button @click="show = false" class="text-gray-400 hover:text-darkgray transition-colors">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                        </svg>
                    </button>
                </div>
            @endif

            @if(session('error'))
                <div x-data="{ show: true }" 
                     x-init="setTimeout(() => show = false, 5000)" 
                     x-show="show" 
                     x-transition:enter="transition ease-out duration-300 transform"
                     x-transition:enter-start="opacity-0 -translate-y-2 scale-95"
                     x-transition:enter-end="opacity-100 translate-y-0 scale-100"
                     x-transition:leave="transition ease-in duration-200 transform"
                     x-transition:leave-start="opacity-100 translate-y-0 scale-100"
                     x-transition:leave-end="opacity-0 -translate-y-2 scale-95"
                     class="pointer-events-auto bg-white border-l-4 border-red-500 rounded-xl shadow-2xl p-4 flex items-start gap-3 border border-gray-100">
                    <div class="w-8 h-8 rounded-full bg-red-100 text-red-600 flex items-center justify-center flex-shrink-0">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                    </div>
                    <div class="flex-1 pt-0.5">
                        <p class="text-xs font-bold uppercase tracking-wider text-red-600">Error</p>
                        <p class="text-sm font-semibold text-darkgray mt-0.5">{{ session('error') }}</p>
                    </div>
                    <button @click="show = false" class="text-gray-400 hover:text-darkgray transition-colors">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                        </svg>
                    </button>
                </div>
            @endif
        </div>

        <!-- Scrollable Content -->
        <div class="flex-1 overflow-y-auto p-6">
            @yield('content')
        </div>
    </main>

    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    @yield('scripts')

    <script>
        document.addEventListener("DOMContentLoaded", function() {
            const activeLink = document.querySelector('.sidebar-link.active');
            if (activeLink) {
                // Scroll the active link into view so it's centered in the sidebar
                activeLink.scrollIntoView({ behavior: 'smooth', block: 'center' });
            }
        });
    </script>
</body>
</html>
