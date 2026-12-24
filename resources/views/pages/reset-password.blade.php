@extends('layouts.app')

@section('title', 'Reset Password - BandhanHub Matrimony')
@section('meta_description', 'Create a new password for your BandhanHub matrimonial account and resume connecting with verified matches.')
@section('meta_keywords', 'BandhanHub reset password, new password matrimony account')
@section('robots', 'noindex, nofollow')

@section('styles')
    <style>
        .gold-border {
            border: 1px solid rgba(200, 155, 60, 0.25);
        }

        .input-field {
            transition: all 0.3s ease;
            background: #ffffff;
            border-radius: 0 !important;
        }

        .input-field:focus {
            border-color: #c89b3c !important;
            box-shadow: none !important;
            outline: none;
        }

        .password-toggle {
            cursor: pointer;
            transition: color 0.2s ease;
        }

        .password-toggle:hover {
            color: #c89b3c;
        }

        .login-btn {
            background: linear-gradient(135deg, #8d1329 0%, #b5193a 100%);
            transition: all 0.3s ease;
            border-radius: 0 !important;
            box-shadow: none !important;
        }

        .login-btn:hover {
            background: linear-gradient(135deg, #b5193a 0%, #d4254f 100%);
            transform: translateY(-1px);
            box-shadow: none !important;
        }

        .login-btn:active {
            transform: translateY(0);
        }

        .login-btn:disabled {
            opacity: 0.75;
            transform: none;
            cursor: not-allowed;
        }
    </style>
@endsection

@section('content')
    <!-- Reset Password Container -->
    <section class="pt-20 lg:pt-24 pb-8 lg:pb-12 px-4 sm:px-6 lg:px-8 max-w-6xl mx-auto min-h-[calc(100vh-80px)] flex items-center justify-center">
        <div class="w-full bg-white border border-gray-200 overflow-hidden grid grid-cols-1 lg:grid-cols-12 min-h-[480px] lg:min-h-[520px]">
            
            <!-- ===== LEFT PANEL: Dulha Dulhan Wedding Couple Photo ===== -->
            <div class="lg:col-span-6 xl:col-span-7 relative min-h-[280px] lg:min-h-full overflow-hidden group">
                <div class="absolute inset-0 bg-cover bg-center transition-transform duration-700 group-hover:scale-105"
                     style="background-image: url('{{ asset('assets/images/dulha_dulhan_login.png') }}'), url('https://images.unsplash.com/photo-1610030469983-98e550d6193c?w=1200&q=80'), url('https://images.unsplash.com/photo-1583939003579-83039848e31e?w=1200&q=80');">
                </div>
            </div>

            <!-- ===== RIGHT PANEL: Reset Password Form ===== -->
            <div class="lg:col-span-6 xl:col-span-5 p-5 sm:p-6 lg:p-8 xl:p-10 flex flex-col justify-center bg-cream/30 relative">
                
                <!-- Heading -->
                <div class="mb-5">
                    <span class="text-xs font-bold text-gold tracking-widest uppercase mb-0.5 block">Security</span>
                    <h2 class="font-serif text-2xl sm:text-3xl font-bold text-maroon">Set New Password</h2>
                    <p class="text-gray-500 text-xs sm:text-sm mt-1">
                        Enter your email address and choose a strong new password for your account.
                    </p>
                </div>

                <!-- Validation Errors -->
                @if(isset($errors) && $errors->any())
                    <div class="bg-red-50 text-red-600 text-xs sm:text-sm p-3 mb-4 border border-red-100 flex items-start gap-2.5">
                        <svg class="w-4 h-4 text-red-500 flex-shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                        <span>{{ $errors->first() }}</span>
                    </div>
                @endif

                <!-- Form -->
                <form action="{{ route('password.update') }}" method="POST" class="space-y-4">
                    @csrf

                    <!-- Password Reset Token -->
                    <input type="hidden" name="token" value="{{ $token }}">

                    <!-- Email Field -->
                    <div>
                        <label for="email" class="block text-xs font-semibold text-darkgray mb-1.5">
                            Email Address <span class="text-red-500">*</span>
                        </label>
                        <div class="relative">
                            <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-gray-400">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
                                </svg>
                            </div>
                            <input type="email" id="email" name="email" value="{{ old('email', $email) }}" placeholder="name@example.com"
                                class="input-field w-full pl-10 pr-4 py-2.5 border border-gray-200 text-darkgray placeholder-gray-400 text-xs sm:text-sm gold-border @error('email') border-red-500 @enderror"
                                required autocomplete="email" />
                        </div>
                        @error('email')
                            <p class="text-xs text-red-500 mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- New Password Field -->
                    <div>
                        <label for="password" class="block text-xs font-semibold text-darkgray mb-1.5">
                            New Password <span class="text-red-500">*</span>
                        </label>
                        <div class="relative">
                            <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-gray-400">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
                                </svg>
                            </div>
                            <input type="password" id="password" name="password" placeholder="Min 8 characters"
                                class="input-field w-full pl-10 pr-10 py-2.5 border border-gray-200 text-darkgray placeholder-gray-400 text-xs sm:text-sm gold-border @error('password') border-red-500 @enderror"
                                required autocomplete="new-password" />
                            <button type="button" id="togglePassword" class="password-toggle absolute inset-y-0 right-0 pr-3.5 flex items-center text-gray-400" aria-label="Toggle password visibility">
                                <svg id="eyeOff1" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21"/>
                                </svg>
                                <svg id="eyeOn1" class="w-4 h-4 hidden" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                </svg>
                            </button>
                        </div>
                        @error('password')
                            <p class="text-xs text-red-500 mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Confirm Password Field -->
                    <div>
                        <label for="password_confirmation" class="block text-xs font-semibold text-darkgray mb-1.5">
                            Confirm New Password <span class="text-red-500">*</span>
                        </label>
                        <div class="relative">
                            <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-gray-400">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
                                </svg>
                            </div>
                            <input type="password" id="password_confirmation" name="password_confirmation" placeholder="Re-enter new password"
                                class="input-field w-full pl-10 pr-10 py-2.5 border border-gray-200 text-darkgray placeholder-gray-400 text-xs sm:text-sm gold-border"
                                required autocomplete="new-password" />
                            <button type="button" id="toggleConfirmPassword" class="password-toggle absolute inset-y-0 right-0 pr-3.5 flex items-center text-gray-400" aria-label="Toggle confirm password visibility">
                                <svg id="eyeOff2" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21"/>
                                </svg>
                                <svg id="eyeOn2" class="w-4 h-4 hidden" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                </svg>
                            </button>
                        </div>
                    </div>

                    <!-- Submit Button -->
                    <button type="submit" id="resetBtn" class="login-btn w-full text-white font-bold py-3 text-sm sm:text-base flex items-center justify-center gap-2 mt-2">
                        <span id="btnText">Reset Password</span>
                        <svg id="btnArrow" class="w-4 h-4 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"/>
                        </svg>
                        <svg id="btnSpinner" class="w-4 h-4 animate-spin hidden flex-shrink-0" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                        </svg>
                    </button>

                    <!-- Back to Login Box -->
                    <div class="text-center bg-white p-3 border border-gray-200 mt-2">
                        <p class="text-xs text-gray-600">
                            Back to 
                            <a href="{{ route('login') }}" class="font-bold text-maroon hover:text-gold transition-colors underline ml-1">
                                Sign In
                            </a>
                        </p>
                    </div>
                </form>
            </div>
        </div>
    </section>
@endsection

@section('scripts')
    <script>
        // Password Visibility Toggle for New Password
        const togglePassword = document.getElementById("togglePassword");
        const passwordInput = document.getElementById("password");
        const eyeOff1 = document.getElementById("eyeOff1");
        const eyeOn1 = document.getElementById("eyeOn1");

        if (togglePassword && passwordInput) {
            togglePassword.addEventListener("click", function() {
                const isPassword = passwordInput.getAttribute("type") === "password";
                passwordInput.setAttribute("type", isPassword ? "text" : "password");
                eyeOff1.classList.toggle("hidden");
                eyeOn1.classList.toggle("hidden");
            });
        }

        // Password Visibility Toggle for Confirm Password
        const toggleConfirmPassword = document.getElementById("toggleConfirmPassword");
        const confirmPasswordInput = document.getElementById("password_confirmation");
        const eyeOff2 = document.getElementById("eyeOff2");
        const eyeOn2 = document.getElementById("eyeOn2");

        if (toggleConfirmPassword && confirmPasswordInput) {
            toggleConfirmPassword.addEventListener("click", function() {
                const isPassword = confirmPasswordInput.getAttribute("type") === "password";
                confirmPasswordInput.setAttribute("type", isPassword ? "text" : "password");
                eyeOff2.classList.toggle("hidden");
                eyeOn2.classList.toggle("hidden");
            });
        }

        // Form Submit Loading State
        const form = document.querySelector('form');
        const resetBtn = document.getElementById('resetBtn');
        const btnText = document.getElementById('btnText');
        const btnArrow = document.getElementById('btnArrow');
        const btnSpinner = document.getElementById('btnSpinner');

        if (form && resetBtn) {
            form.addEventListener('submit', function() {
                if (btnText) btnText.textContent = 'Updating Password...';
                if (btnArrow) btnArrow.classList.add('hidden');
                if (btnSpinner) btnSpinner.classList.remove('hidden');
                resetBtn.disabled = true;
            });
        }
    </script>
@endsection
