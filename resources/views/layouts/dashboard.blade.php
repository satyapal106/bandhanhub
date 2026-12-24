<!doctype html>
<html lang="en">

<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, height=device-height, initial-scale=1.0, maximum-scale=1.0" />
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="icon" type="image/png" href="{{ asset('assets/favicon.png') }}">
    <link rel="shortcut icon" type="image/png" href="{{ asset('assets/favicon.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('assets/favicon.png') }}">
    <title>@yield('title', 'Dashboard') — BandhanHub</title>
    <meta name="description" content="@yield('meta_description', 'Manage your BandhanHub matrimonial profile, matches, interests, chats, and membership settings.')">
    <meta name="robots" content="noindex, nofollow">
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;500;600;700&family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        maroon: "#8d1329",
                        gold: "#c89b3c",
                        cream: "#faf7f2",
                        darkgray: "#2f2f2f",
                    },
                    fontFamily: {
                        serif: ["Playfair Display", "serif"],
                        sans: ["Inter", "sans-serif"],
                    },
                },
            },
        };
    </script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <style>
        * { box-sizing: border-box; }
        body { font-family: "Inter", sans-serif; background: #faf7f2; }
        .font-serif { font-family: "Playfair Display", serif; }
        ::-webkit-scrollbar { width: 5px; }
        ::-webkit-scrollbar-track { background: #faf7f2; }
        ::-webkit-scrollbar-thumb { background: #8d1329; border-radius: 3px; }

        /* Sidebar */
        .sidebar { transition: transform 0.3s ease; }
        @media(max-width:1023px) {
            .sidebar { transform: translateX(-100%); position: fixed; z-index: 40; }
            .sidebar.open { transform: translateX(0); }
        }
        .sidebar-overlay { display: none; }
        .sidebar-overlay.active { display: block; }

        /* Nav items */
        .nav-item { transition: all 0.2s ease; }
        .nav-item:hover, .nav-item.active {
            background: rgba(141,19,41,0.1);
            color: #8d1329;
            border-left-color: #8d1329;
        }
        .nav-item.active { font-weight: 600; }

        /* Cards */
        .dash-card { transition: all 0.2s ease; }
        .dash-card:hover { transform: translateY(-2px); box-shadow: 0 8px 25px rgba(0,0,0,0.1); }

        /* Top bar */
        .topbar { backdrop-filter: blur(10px); }

        /* Alerts */
        .alert-success { background: linear-gradient(135deg, #f0fdf4, #dcfce7); border-color: #86efac; }
        .alert-error   { background: linear-gradient(135deg, #fef2f2, #fee2e2); border-color: #fca5a5; }

        /* Profile completion ring */
        .completion-ring { transform: rotate(-90deg); }
        .completion-fill { transition: stroke-dashoffset 1s ease; }

        @keyframes fadeIn { from { opacity:0; } to { opacity:1; } }
        @keyframes slideIn { from { transform:translateY(-10px); opacity:0; } to { transform:translateY(0); opacity:1; } }
        .animate-fadeIn { animation: fadeIn 0.4s ease; }
        .animate-slideIn { animation: slideIn 0.3s ease; }
    </style>
    @yield('styles')
</head>

<body class="bg-cream">
    <div class="flex h-screen overflow-hidden">

        {{-- ── Sidebar ───────────────────────────────────────────────────── --}}
        <aside id="sidebar" class="sidebar w-64 bg-white border-r border-gold/10 flex flex-col shadow-sm h-full overflow-y-auto flex-shrink-0">
            {{-- Logo --}}
            <div class="p-6 border-b border-cream">
                <a href="{{ auth()->check() ? route('dashboard') : route('home') }}" class="flex items-center gap-2">
                    <img src="{{ asset('assets/logo.png') }}" alt="BandhanHub" class="w-36 h-auto">
                </a>
            </div>

            {{-- User Info --}}
            <div class="p-4 border-b border-cream hover:bg-cream/40 transition-colors group">
                <div class="flex items-center gap-3">
                    <div class="relative flex-shrink-0 group/avatar">
                        <img id="sidebarUserAvatar" src="{{ auth()->user()->photo_url }}" alt="{{ auth()->user()->name }}"
                             class="w-12 h-12 rounded-full object-cover border-2 border-gold/30 group-hover/avatar:border-maroon transition-colors"
                             onerror="this.onerror=null; this.src='{{ \App\Models\User::defaultPhotoUrl(auth()->user()->gender) }}';">
                        <a href="{{ route('profile.edit') }}#photos" title="Change Profile Photo"
                           class="absolute inset-0 bg-black/40 rounded-full flex items-center justify-center opacity-0 group-hover/avatar:opacity-100 transition-opacity text-white text-xs font-semibold">
                            📷
                        </a>
                        @if(auth()->user()->is_verified_profile)
                        <div class="absolute -bottom-0.5 -right-0.5 w-4 h-4 bg-maroon rounded-full flex items-center justify-center">
                            <svg class="w-2.5 h-2.5 text-white" fill="currentColor" viewBox="0 0 24 24">
                                <path d="M9 16.17L4.83 12l-1.42 1.41L9 19 21 7l-1.41-1.41z"/>
                            </svg>
                        </div>
                        @endif
                    </div>
                    <div class="min-w-0 flex-1">
                        <a href="{{ route('profile.edit') }}" class="block">
                            <p class="text-sm font-semibold text-darkgray hover:text-maroon transition-colors truncate">{{ auth()->user()->name }}</p>
                            <p class="text-xs text-gray-400">{{ auth()->user()->profile_id }}</p>
                        </a>
                    </div>
                </div>
                {{-- Completion bar --}}
                @php $completion = auth()->user()->profile?->profile_completion ?? 0; @endphp
                <div class="mt-3">
                    <div class="flex justify-between text-xs text-gray-500 mb-1">
                        <span>Profile</span><span class="font-semibold text-maroon">{{ $completion }}%</span>
                    </div>
                    <div class="h-1.5 bg-cream rounded-full overflow-hidden">
                        <div class="h-full bg-gradient-to-r from-maroon to-gold rounded-full transition-all duration-500" style="width: {{ $completion }}%"></div>
                    </div>
                </div>
            </div>

            {{-- Navigation --}}
            <nav class="flex-1 p-3 space-y-0.5">
                @php
                    $currentRoute = request()->route()->getName();
                    $navItems = [
                        ['route' => 'dashboard',              'icon' => 'M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6', 'label' => 'Dashboard'],
                        ['route' => 'profile.edit',           'icon' => 'M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z', 'label' => 'My Profile'],
                        ['route' => 'profile.photos',         'icon' => 'M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z', 'label' => 'My Photos'],
                        ['route' => 'matches.index',          'icon' => 'M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z', 'label' => 'My Matches'],
                        ['route' => 'search',                 'icon' => 'M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z', 'label' => 'Search Profiles'],
                        ['route' => 'interests.received',     'icon' => 'M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z', 'label' => 'Interests'],
                        ['route' => 'chat.index',             'icon' => 'M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z', 'label' => 'Chat'],
                        ['route' => 'favorites.index',        'icon' => 'M5 5a2 2 0 012-2h10a2 2 0 012 2v16l-7-3.5L5 21V5z', 'label' => 'Favorites'],
                        ['route' => 'visitors.index',         'icon' => 'M15 12a3 3 0 11-6 0 3 3 0 016 0z M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z', 'label' => 'Profile Visitors'],
                        ['route' => 'notifications.index',    'icon' => 'M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9', 'label' => 'Notifications'],
                        ['route' => 'support.tickets.index',  'icon' => 'M18.364 5.636l-3.536 3.536m0 5.656l3.536 3.536M9.172 9.172L5.636 5.636m3.536 9.192l-3.536 3.536M21 12a9 9 0 11-18 0 9 9 0 0118 0zm-5 0a4 4 0 11-8 0 4 4 0 018 0z', 'label' => 'Help & Support'],
                        ['route' => 'subscription.index',     'icon' => 'M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z', 'label' => 'Subscription'],
                        ['route' => 'subscription.status.check', 'icon' => 'M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4', 'label' => 'Payment Status'],
                    ];
                @endphp

                @foreach($navItems as $item)
                @php
                    $isActive = false;

                    if ($item['route'] === 'profile.photos') {
                        $isActive = ($currentRoute === 'profile.photos' || str_starts_with($currentRoute, 'profile.photos.'));
                    } elseif ($item['route'] === 'profile.edit') {
                        $isActive = ($currentRoute === 'profile.edit' || str_starts_with($currentRoute, 'profile.update.'));
                    } elseif ($item['route'] === 'subscription.status.check') {
                        $isActive = ($currentRoute === 'subscription.status.check' || str_starts_with($currentRoute, 'subscription.paytm.status') || str_starts_with($currentRoute, 'subscription.razorpay.status'));
                    } elseif ($item['route'] === 'subscription.index') {
                        $isActive = in_array($currentRoute, ['subscription.index', 'subscription.checkout', 'subscription.plans']);
                    } elseif ($item['route'] === 'dashboard') {
                        $isActive = ($currentRoute === 'dashboard');
                    } else {
                        $prefix = explode('.', $item['route'])[0];
                        $isActive = ($currentRoute === $item['route']) || str_starts_with($currentRoute, $prefix . '.');
                    }
                @endphp
                <a href="{{ route($item['route']) }}"
                   class="nav-item flex items-center gap-3 px-3 py-2.5 rounded-lg border-l-2 border-transparent text-sm text-gray-600 {{ $isActive ? 'active' : '' }}">
                    <svg class="w-4 h-4 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="{{ $item['icon'] }}"/>
                    </svg>
                    <span>{{ $item['label'] }}</span>
                    @if($item['route'] === 'chat.index')
                        @php $unreadMessages = auth()->user()->unreadMessagesCount(); @endphp
                        <span id="sidebarChatUnreadBadge" class="ml-auto bg-maroon text-white text-xs font-bold px-1.5 py-0.5 rounded-full {{ $unreadMessages > 0 ? '' : 'hidden' }}">{{ $unreadMessages }}</span>
                    @endif
                    @if($item['route'] === 'notifications.index')
                        @php $unreadCount = auth()->user()->unreadNotificationsCount(); @endphp
                        <span id="sidebarNotificationBadge" class="ml-auto bg-maroon text-white text-xs font-bold px-1.5 py-0.5 rounded-full {{ $unreadCount > 0 ? '' : 'hidden' }}">{{ $unreadCount }}</span>
                    @endif
                    @if($item['route'] === 'interests.received')
                        @php $pendingCount = auth()->user()->receivedInterests()->where('status','pending')->count(); @endphp
                        @if($pendingCount > 0)
                        <span class="ml-auto bg-gold text-white text-xs font-bold px-1.5 py-0.5 rounded-full">{{ $pendingCount }}</span>
                        @endif
                    @endif
                </a>
                @endforeach

                @if(auth()->user()->isAdmin())
                <div class="pt-3 mt-3 border-t border-cream">
                    <p class="text-xs font-semibold text-gray-400 px-3 mb-2 uppercase tracking-widest">Admin</p>
                    <a href="{{ route('admin.dashboard') }}"
                       class="nav-item flex items-center gap-3 px-3 py-2.5 rounded-lg border-l-2 border-transparent text-sm text-gray-600 {{ str_starts_with($currentRoute, 'admin') ? 'active' : '' }}">
                        <svg class="w-4 h-4 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17V7m0 10a2 2 0 01-2 2H5a2 2 0 01-2-2V7a2 2 0 012-2h2a2 2 0 012 2m0 10a2 2 0 002 2h2a2 2 0 002-2M9 7a2 2 0 012-2h2a2 2 0 012 2m0 0v10m0-10a2 2 0 012 2h2a2 2 0 012-2V7"/>
                        </svg>
                        Admin Panel
                    </a>
                </div>
                @endif
            </nav>


        </aside>

        {{-- Sidebar overlay (mobile) --}}
        <div id="sidebarOverlay" class="sidebar-overlay fixed inset-0 bg-black/50 z-30 lg:hidden" onclick="closeSidebar()"></div>

        {{-- ── Main Content ─────────────────────────────────────────────── --}}
        <div class="flex-1 flex flex-col overflow-hidden">

            {{-- Top Bar --}}
            <header class="relative z-30 topbar bg-white/90 border-b border-gold/10 px-4 sm:px-6 py-4 flex items-center justify-between flex-shrink-0 shadow-sm">
                <div class="flex items-center gap-4">
                    {{-- Mobile menu toggle --}}
                    <button onclick="toggleSidebar()" class="lg:hidden p-2 rounded-lg hover:bg-cream transition-colors">
                        <svg class="w-5 h-5 text-darkgray" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/>
                        </svg>
                    </button>
                    <div>
                        <h1 class="font-serif text-lg font-bold text-darkgray">@yield('page-title', 'Dashboard')</h1>
                        <p class="text-xs text-gray-400 hidden sm:block">@yield('page-subtitle', 'Welcome back, ' . auth()->user()->name)</p>
                    </div>
                </div>

                <div class="flex items-center gap-3">
                    {{-- Notification Bell --}}
                    <div class="relative" x-data="{ open: false }" @click.outside="open = false">
                        <button @click="open = !open" class="relative p-2 rounded-xl hover:bg-cream transition-colors">
                            <svg class="w-5 h-5 text-darkgray" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/>
                            </svg>
                            @php $unreadCount = auth()->user()->unreadNotificationsCount(); @endphp
                            <span id="topBellNotificationPulse" class="absolute top-1 right-1 w-2 h-2 bg-maroon rounded-full animate-pulse {{ $unreadCount > 0 ? '' : 'hidden' }}"></span>
                        </button>
                    </div>


                    {{-- User Avatar Dropdown --}}
                    <div class="relative" x-data="{ profileMenuOpen: false }" @click.outside="profileMenuOpen = false">
                        <button @click="profileMenuOpen = !profileMenuOpen" class="flex items-center gap-2 focus:outline-none px-2 py-1 rounded-xl hover:bg-cream transition-colors">
                            <span class="text-sm font-semibold text-darkgray hidden sm:inline-block">{{ auth()->user()->name }}</span>
                            <img src="{{ auth()->user()->photo_url }}" alt="{{ auth()->user()->name }}"
                                 class="w-8 h-8 rounded-full object-cover border-2 border-gold/30"
                                 onerror="this.onerror=null; this.src='{{ \App\Models\User::defaultPhotoUrl(auth()->user()->gender) }}';">
                            <svg class="w-3.5 h-3.5 text-gray-500 transition-transform duration-200" :class="profileMenuOpen ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                            </svg>
                        </button>
                        <div x-show="profileMenuOpen" 
                             x-transition:enter="transition ease-out duration-100"
                             x-transition:enter-start="transform opacity-0 scale-95"
                             x-transition:enter-end="transform opacity-100 scale-100"
                             x-transition:leave="transition ease-in duration-75"
                             x-transition:leave-start="transform opacity-100 scale-100"
                             x-transition:leave-end="transform opacity-0 scale-95"
                             class="absolute right-0 mt-2 w-52 bg-white rounded-xl shadow-xl border border-gray-100 py-2 z-50 divide-y divide-gray-100"
                             style="display: none;">
                            <div class="py-1">
                                <a href="{{ route('profile.edit') }}" class="flex items-center gap-2.5 px-4 py-2 text-sm text-gray-700 hover:bg-cream hover:text-maroon font-semibold transition-colors">
                                    <svg class="w-4 h-4 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                                    My Profile
                                </a>
                                <a href="{{ route('subscription.status.check') }}" class="flex items-center gap-2.5 px-4 py-2 text-sm text-gray-700 hover:bg-cream hover:text-maroon font-semibold transition-colors">
                                    <svg class="w-4 h-4 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>
                                    Payment Status
                                </a>
                            </div>
                            <div class="py-1">
                                <form method="POST" action="{{ route('logout') }}">
                                    @csrf
                                    <button type="submit" class="w-full flex items-center gap-2.5 px-4 py-2 text-sm font-semibold text-red-600 hover:bg-cream transition-colors">
                                        <svg class="w-4 h-4 text-red-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/></svg>
                                        Logout
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </header>

            {{-- Flash Messages --}}
            @if(session('success'))
            <div class="mx-4 sm:mx-6 mt-4 p-3 alert-success border rounded-xl flex items-center gap-3 animate-slideIn">
                <svg class="w-5 h-5 text-green-600 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
                <p class="text-sm text-green-800 font-medium">{{ session('success') }}</p>
            </div>
            @endif
            @if($errors->any())
            <div class="mx-4 sm:mx-6 mt-4 p-3 alert-error border rounded-xl flex items-start gap-3 animate-slideIn">
                <svg class="w-5 h-5 text-red-600 flex-shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
                <div><p class="text-sm text-red-800 font-medium">{{ $errors->first() }}</p></div>
            </div>
            @endif

            {{-- Page Content --}}
            <main class="flex-1 overflow-y-auto p-4 sm:p-6">
                @yield('content')
            </main>
        </div>
    </div>

    <script>
        function toggleSidebar() {
            const sidebar = document.getElementById('sidebar');
            const overlay = document.getElementById('sidebarOverlay');
            sidebar.classList.toggle('open');
            overlay.classList.toggle('active');
        }
        function closeSidebar() {
            const sidebar = document.getElementById('sidebar');
            const overlay = document.getElementById('sidebarOverlay');
            sidebar.classList.remove('open');
            overlay.classList.remove('active');
        }
    </script>

    @auth
    <script>
        (function() {
            const unreadUrl = "{{ route('notifications.unread') }}";
            function updateGlobalBadges() {
                if (document.hidden) return;
                fetch(unreadUrl, {
                    headers: { "X-Requested-With": "XMLHttpRequest", "Accept": "application/json" }
                })
                .then(res => res.json())
                .then(data => {
                    if (!data) return;
                    // Update Messages sidebar badge
                    const msgBadge = document.getElementById('sidebarChatUnreadBadge');
                    if (msgBadge && typeof data.unread_messages !== 'undefined') {
                        if (data.unread_messages > 0) {
                            msgBadge.textContent = data.unread_messages;
                            msgBadge.classList.remove('hidden');
                        } else {
                            msgBadge.classList.add('hidden');
                        }
                    }
                    // Update Notifications sidebar badge
                    const notifBadge = document.getElementById('sidebarNotificationBadge');
                    if (notifBadge && typeof data.count !== 'undefined') {
                        if (data.count > 0) {
                            notifBadge.textContent = data.count;
                            notifBadge.classList.remove('hidden');
                        } else {
                            notifBadge.classList.add('hidden');
                        }
                    }
                    // Update header bell dot
                    const bellDot = document.getElementById('topBellNotificationPulse');
                    if (bellDot && typeof data.count !== 'undefined') {
                        if (data.count > 0) {
                            bellDot.classList.remove('hidden');
                        } else {
                            bellDot.classList.add('hidden');
                        }
                    }
                })
                .catch(() => {});
            }

            // Poll every 4 seconds
            setInterval(updateGlobalBadges, 4000);
        })();
    </script>
    @endauth

    @yield('scripts')
</body>

</html>
