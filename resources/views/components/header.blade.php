    <header id="navbar"
        class="fixed top-0 left-0 right-0 z-50 transition-all duration-300 bg-white/95 backdrop-blur-md shadow-sm">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex items-center justify-between h-16 lg:h-20">
                <a href="{{ auth()->check() ? route('dashboard') : route('home') }}" class="flex items-center gap-2">
                    <img src="{{ asset('assets/logo.png') }}" alt="BandhanHub Logo" class="w-48 h-auto">
                </a>
                <nav class="hidden lg:flex items-center gap-7">
                    <a href="{{ route('home') }}"
                        class="nav-link text-base font-bold transition-colors relative py-1 {{ request()->routeIs('home') ? 'text-[#8C001C] after:content-[\'\'] after:absolute after:-bottom-1 after:left-0 after:w-full after:h-[2.5px] after:bg-[#8C001C] after:rounded-full' : 'text-gray-800 hover:text-maroon' }}">Home</a>
                    <a href="{{ route('about') }}"
                        class="nav-link text-base font-bold transition-colors relative py-1 {{ request()->routeIs('about') ? 'text-[#8C001C] after:content-[\'\'] after:absolute after:-bottom-1 after:left-0 after:w-full after:h-[2.5px] after:bg-[#8C001C] after:rounded-full' : 'text-gray-800 hover:text-maroon' }}">About</a>
                    <a href="{{ auth()->check() ? route('subscription.index') : route('membership') }}"
                        class="nav-link text-base font-bold transition-colors relative py-1 {{ request()->routeIs('membership') ? 'text-[#8C001C] after:content-[\'\'] after:absolute after:-bottom-1 after:left-0 after:w-full after:h-[2.5px] after:bg-[#8C001C] after:rounded-full' : 'text-gray-800 hover:text-maroon' }}">Membership</a>
                    <a href="{{ route('success-stories') }}"
                        class="nav-link text-base font-bold transition-colors relative py-1 {{ request()->routeIs('success-stories') ? 'text-[#8C001C] after:content-[\'\'] after:absolute after:-bottom-1 after:left-0 after:w-full after:h-[2.5px] after:bg-[#8C001C] after:rounded-full' : 'text-gray-800 hover:text-maroon' }}">Success Stories</a>
                    
                </nav>
                <div class="hidden lg:flex items-center gap-4">
                    @auth
                        <div class="relative" x-data="{ userMenuOpen: false }" @mouseenter="userMenuOpen = true" @mouseleave="userMenuOpen = false" @click.outside="userMenuOpen = false">
                            <button @click="userMenuOpen = !userMenuOpen" class="flex items-center gap-2 focus:outline-none py-2 cursor-pointer">
                                <img src="{{ auth()->user()->photo_url }}" alt="{{ auth()->user()->name }}" class="w-10 h-10 rounded-full object-cover border-2 border-gold/30" onerror="this.onerror=null; this.src='{{ \App\Models\User::defaultPhotoUrl(auth()->user()->gender) }}';">
                                <span class="text-base font-bold text-gray-800">{{ auth()->user()->name }}</span>
                                <svg class="w-4 h-4 text-gray-500 transition-transform duration-200" :class="userMenuOpen ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path></svg>
                            </button>
                            <div x-show="userMenuOpen"
                                 x-transition:enter="transition ease-out duration-100"
                                 x-transition:enter-start="transform opacity-0 scale-95"
                                 x-transition:enter-end="transform opacity-100 scale-100"
                                 x-transition:leave="transition ease-in duration-75"
                                 x-transition:leave-start="transform opacity-100 scale-100"
                                 x-transition:leave-end="transform opacity-0 scale-95"
                                 class="absolute right-0 top-full pt-1 w-52 z-50"
                                 style="display: none;">
                                <div class="bg-white rounded-xl shadow-xl border border-gray-100 py-2 divide-y divide-gray-100">
                                    <div class="px-4 py-2 bg-cream/60">
                                        <p class="text-sm font-bold text-darkgray truncate">{{ auth()->user()->name }}</p>
                                        <p class="text-xs text-gray-500">{{ auth()->user()->profile_id }}</p>
                                    </div>
                                    <div class="py-1">
                                        <a href="{{ auth()->user()->isAdmin() ? route('admin.dashboard') : route('dashboard') }}" class="flex items-center gap-2.5 px-4 py-2 text-sm font-semibold text-gray-700 hover:bg-cream hover:text-maroon transition-colors">
                                            <svg class="w-4 h-4 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg>
                                            {{ auth()->user()->isAdmin() ? 'Admin Panel' : 'Dashboard' }}
                                        </a>
                                        <a href="{{ route('profile.edit') }}" class="flex items-center gap-2.5 px-4 py-2 text-sm font-semibold text-gray-700 hover:bg-cream hover:text-maroon transition-colors">
                                            <svg class="w-4 h-4 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                                            My Profile
                                        </a>
                                    </div>
                                    <div class="py-1">
                                        <form method="POST" action="{{ route('logout') }}">
                                            @csrf
                                            <button type="submit" class="w-full flex items-center gap-2.5 text-left px-4 py-2 text-sm font-semibold text-red-600 hover:bg-cream transition-colors">
                                                <svg class="w-4 h-4 text-red-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/></svg>
                                                Logout
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        </div>
                    @else
                        <a href="{{ route('login') }}"
                            class="text-base font-bold text-maroon hover:text-gold transition-colors px-5 py-2 border border-maroon rounded-full hover:bg-maroon hover:text-white transition-all">
                            Login
                        </a>
                        <a href="{{ route('register') }}"
                            class="btn-premium text-white text-base font-bold px-6 py-2.5 rounded-full shadow-lg">
                            Register Now
                        </a>
                    @endauth
                </div>
                <button id="mobileMenuBtn" class="lg:hidden p-2 rounded-lg hover:bg-cream transition-colors">
                    <svg class="w-6 h-6 text-maroon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M4 6h16M4 12h16M4 18h16" />
                    </svg>
                </button>
            </div>
        </div>
        <!-- Mobile Menu -->
        <div id="mobileMenu" class="mobile-menu fixed top-0 right-0 w-72 h-full bg-white shadow-2xl z-50 lg:hidden">
            <div class="p-6">
                <button id="closeMobileMenu" class="absolute top-4 right-4 p-2 rounded-lg hover:bg-cream">
                    <svg class="w-6 h-6 text-darkgray" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
                <div class="mt-12 flex flex-col gap-4">
                    <a href="{{ route('home') }}"
                        class="py-2 border-b border-cream transition-colors {{ request()->routeIs('home') ? 'text-[#8C001C] font-bold pl-2 border-l-4 border-l-[#8C001C]' : 'text-darkgray hover:text-maroon font-medium' }}">Home</a>
                    <a href="{{ route('about') }}"
                        class="py-2 border-b border-cream transition-colors {{ request()->routeIs('about') ? 'text-[#8C001C] font-bold pl-2 border-l-4 border-l-[#8C001C]' : 'text-darkgray hover:text-maroon font-medium' }}">About</a>
                    <a href="{{ auth()->check() ? route('subscription.index') : route('membership') }}"
                        class="py-2 border-b border-cream transition-colors {{ request()->routeIs('membership') ? 'text-[#8C001C] font-bold pl-2 border-l-4 border-l-[#8C001C]' : 'text-darkgray hover:text-maroon font-medium' }}">Membership</a>
                    <a href="{{ route('success-stories') }}"
                        class="py-2 border-b border-cream transition-colors {{ request()->routeIs('success-stories') ? 'text-[#8C001C] font-bold pl-2 border-l-4 border-l-[#8C001C]' : 'text-darkgray hover:text-maroon font-medium' }}">Success Stories</a>
                    <a href="{{ route('contact') }}"
                        class="py-2 border-b border-cream transition-colors {{ request()->routeIs('contact') ? 'text-[#8C001C] font-bold pl-2 border-l-4 border-l-[#8C001C]' : 'text-darkgray hover:text-maroon font-medium' }}">Contact</a>
                    <div class="flex flex-col gap-3 mt-4">
                        @auth
                            <div class="flex items-center gap-3 py-3 border-b border-cream">
                                <img src="{{ auth()->user()->photo_url }}" alt="{{ auth()->user()->name }}" class="w-12 h-12 rounded-full object-cover border-2 border-gold/30" onerror="this.onerror=null; this.src='{{ \App\Models\User::defaultPhotoUrl(auth()->user()->gender) }}';">
                                <div>
                                    <p class="font-semibold text-darkgray">{{ auth()->user()->name }}</p>
                                    <p class="text-xs text-gray-500">{{ auth()->user()->profile_id }}</p>
                                </div>
                            </div>
                            <a href="{{ auth()->user()->isAdmin() ? route('admin.dashboard') : route('dashboard') }}" class="flex items-center gap-2 text-darkgray hover:text-maroon font-medium py-2 border-b border-cream">
                                <svg class="w-4 h-4 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg>
                                {{ auth()->user()->isAdmin() ? 'Admin Panel' : 'Dashboard' }}
                            </a>
                            <a href="{{ route('profile.edit') }}" class="flex items-center gap-2 text-darkgray hover:text-maroon font-medium py-2 border-b border-cream">
                                <svg class="w-4 h-4 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                                My Profile
                            </a>
                            <form method="POST" action="{{ route('logout') }}" class="w-full">
                                @csrf
                                <button type="submit" class="w-full flex items-center gap-2 text-left text-red-600 hover:text-red-700 font-medium py-2">
                                    <svg class="w-4 h-4 text-red-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/></svg>
                                    Logout
                                </button>
                            </form>
                        @else
                            <div class="flex gap-3">
                                <a href="{{ route('login') }}" class="flex-1 text-center text-sm font-medium text-maroon py-2.5 border-2 border-maroon rounded-full">Login</a>
                                <a href="{{ route('register') }}" class="flex-1 text-center btn-premium text-white text-sm font-semibold py-2.5 rounded-full">Register Now</a>
                            </div>
                        @endauth
                    </div>
                </div>
            </div>
        </div>
        <div id="mobileOverlay" class="fixed inset-0 bg-black/50 z-40 hidden lg:hidden"></div>
    </header>
