@extends('layouts.app')

@section('title', 'Login - BandhanHub Matrimony')
@section('meta_description', 'Sign in to your BandhanHub account to view verified matches, manage interests, chat securely, and update your matrimonial profile.')
@section('meta_keywords', 'BandhanHub login, matrimony sign in, member login BandhanHub, OTP login matrimony')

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

        .checkbox-custom {
            accent-color: #8d1329;
            width: 16px;
            height: 16px;
            cursor: pointer;
            border-radius: 0 !important;
        }

        .tab-btn {
            transition: all 0.2s ease;
        }
        .tab-btn.active {
            border-bottom: 2px solid #8d1329;
            color: #8d1329;
            font-weight: 700;
        }
        .tab-btn:not(.active) {
            border-bottom: 2px solid transparent;
            color: #6b7280;
            font-weight: 500;
        }
        .tab-btn:not(.active):hover {
            color: #8d1329;
        }
    </style>
@endsection

@section('content')
    <!-- Main Login Container with reduced outer section padding -->
    <section class="pt-20 lg:pt-24 pb-8 lg:pb-12 px-4 sm:px-6 lg:px-8 max-w-6xl mx-auto min-h-[calc(100vh-80px)] flex items-center justify-center">
        <div class="w-full bg-white border border-gray-200 overflow-hidden grid grid-cols-1 lg:grid-cols-12 min-h-[480px] lg:min-h-[520px]">
            
            <!-- ===== LEFT PANEL: Dulha Dulhan Wedding Couple Photo ===== -->
            <div class="lg:col-span-6 xl:col-span-7 relative min-h-[280px] lg:min-h-full overflow-hidden group">
                <!-- Authentic Indian Dulha & Dulhan Wedding Couple Photo -->
                <div class="absolute inset-0 bg-cover bg-center transition-transform duration-700 group-hover:scale-105"
                     style="background-image: url('{{ asset('assets/images/dulha_dulhan_login.png') }}'), url('https://images.unsplash.com/photo-1610030469983-98e550d6193c?w=1200&q=80'), url('https://images.unsplash.com/photo-1583939003579-83039848e31e?w=1200&q=80');">
                </div>
            </div>

            <!-- ===== RIGHT PANEL: Compact Login Form ===== -->
            <div class="lg:col-span-6 xl:col-span-5 p-5 sm:p-6 lg:p-8 xl:p-10 flex flex-col justify-center bg-cream/30 relative">
                
                <!-- Heading -->
                <div class="mb-4">
                    <span class="text-xs font-bold text-gold tracking-widest uppercase mb-0.5 block">Account Access</span>
                    <h2 class="font-serif text-2xl sm:text-3xl font-bold text-maroon">Welcome Back</h2>
                    <p class="text-gray-500 text-xs sm:text-sm mt-1">
                        Sign in via Instant Mobile OTP or Password to access your BandhanHub account.
                    </p>
                </div>

                <!-- Auth Method Tabs: OTP (Default) vs Password -->
                <div class="flex border-b border-gray-200 mb-4">
                    <button type="button" id="tabOtpBtn" class="tab-btn active flex-1 py-2.5 text-xs sm:text-sm text-center flex items-center justify-center gap-1.5 focus:outline-none">
                        <svg class="w-4 h-4 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 18h.01M8 21h8a2 2 0 002-2V5a2 2 0 00-2-2H8a2 2 0 00-2 2v14a2 2 0 002 2z"/>
                        </svg>
                        <span>Login via OTP</span>
                    </button>
                    <button type="button" id="tabPasswordBtn" class="tab-btn flex-1 py-2.5 text-xs sm:text-sm text-center flex items-center justify-center gap-1.5 focus:outline-none">
                        <svg class="w-4 h-4 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
                        </svg>
                        <span>Password</span>
                    </button>
                </div>

                <!-- Global / Session Alerts -->
                @if(session('success'))
                    <div class="bg-emerald-50 text-emerald-700 text-xs sm:text-sm p-3 mb-4 border border-emerald-100 flex items-start gap-2.5">
                        <svg class="w-4 h-4 text-emerald-500 flex-shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                        <span>{{ session('success') }}</span>
                    </div>
                @endif

                @if($errors->any())
                    <div class="bg-red-50 text-red-600 text-xs sm:text-sm p-3 mb-4 border border-red-100 flex items-start gap-2.5">
                        <svg class="w-4 h-4 text-red-500 flex-shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                        <span>{{ $errors->first() }}</span>
                    </div>
                @endif

                <!-- ========================================================================= -->
                <!-- PANE 1: MOBILE OTP LOGIN & AUTO-REGISTRATION (DEFAULT)                    -->
                <!-- ========================================================================= -->
                <div id="otpPane" class="space-y-4">
                    <!-- Inline Dynamic Alert Box for OTP Flow -->
                    <div id="otpStatusAlert" class="hidden text-xs sm:text-sm p-3 border flex items-start gap-2.5">
                        <span id="otpStatusIcon" class="flex-shrink-0 mt-0.5"></span>
                        <span id="otpStatusMsg"></span>
                    </div>

                    <!-- STEP 1: Mobile Number Input -->
                    <div id="otpStepPhone">
                        <label for="otpPhone" class="block text-xs font-semibold text-darkgray mb-1.5">
                            Mobile Number <span class="text-red-500">*</span>
                        </label>
                        <div class="relative flex">
                            <!-- Country Code Prefix -->
                            <div class="inline-flex items-center px-3 border border-r-0 border-gray-200 bg-gray-50 text-darkgray text-xs sm:text-sm font-semibold select-none">
                                <span class="mr-1">🇮🇳</span> +91
                            </div>
                            <input type="tel" id="otpPhone" name="phone" maxlength="10" inputmode="numeric"
                                placeholder="10-digit mobile number"
                                class="input-field flex-1 pl-3 pr-4 py-2.5 border border-gray-200 text-darkgray placeholder-gray-400 text-xs sm:text-sm gold-border"
                                autocomplete="tel" />
                        </div>
                        <p class="text-[11px] text-gray-500 mt-1.5 flex items-center gap-1">
                            <svg class="w-3.5 h-3.5 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                            </svg>
                            We will send a 6-digit verification OTP to this number.
                        </p>

                        <!-- Send OTP Button -->
                        <button type="button" id="btnSendOtp" class="login-btn w-full text-white font-bold py-3 text-sm sm:text-base flex items-center justify-center gap-2 mt-3">
                            <span id="btnSendOtpText">Get OTP</span>
                            <svg id="btnSendOtpArrow" class="w-4 h-4 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"/>
                            </svg>
                            <svg id="btnSendOtpSpinner" class="w-4 h-4 animate-spin hidden flex-shrink-0" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                            </svg>
                        </button>
                    </div>

                    <!-- STEP 2: OTP Verification Input (Revealed after Send OTP) -->
                    <div id="otpStepVerify" class="hidden space-y-3.5">
                        <!-- Sent Details Header & Change Number Option -->
                        <div class="p-3 bg-amber-50/70 border border-amber-200/60 flex items-center justify-between text-xs">
                            <div class="flex items-center gap-2">
                                <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
                                <span class="text-gray-700">OTP sent to: <strong id="sentPhoneLabel" class="text-maroon font-bold font-mono">+91 </strong></span>
                            </div>
                            <button type="button" id="btnChangePhone" class="text-maroon font-bold hover:underline hover:text-gold text-[11px]">
                                Change
                            </button>
                        </div>

                        <!-- OTP Digits Field -->
                        <div>
                            <div class="flex items-center justify-between mb-1.5">
                                <label for="otpCode" class="block text-xs font-semibold text-darkgray">
                                    Enter 6-Digit OTP <span class="text-red-500">*</span>
                                </label>
                                <span id="otpTimerText" class="text-xs text-gray-500 font-medium"></span>
                            </div>
                            <input type="text" id="otpCode" maxlength="6" inputmode="numeric" autocomplete="one-time-code"
                                placeholder="••••••"
                                class="input-field w-full py-2.5 px-3 border border-gray-200 text-center font-mono font-bold text-lg sm:text-xl tracking-[0.5em] text-maroon placeholder-gray-300 gold-border" />
                        </div>

                        <!-- Resend OTP Link -->
                        <div class="flex items-center justify-between text-xs pt-0.5">
                            <span class="text-gray-500">Didn't receive OTP?</span>
                            <button type="button" id="btnResendOtp" class="font-bold text-maroon hover:text-gold transition-colors hover:underline disabled:opacity-50 disabled:cursor-not-allowed" disabled>
                                Resend OTP
                            </button>
                        </div>

                        <!-- Verify OTP Button -->
                        <button type="button" id="btnVerifyOtp" class="login-btn w-full text-white font-bold py-3 text-sm sm:text-base flex items-center justify-center gap-2 mt-2">
                            <span id="btnVerifyOtpText">Verify & Continue</span>
                            <svg id="btnVerifyOtpArrow" class="w-4 h-4 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                            </svg>
                            <span id="btnVerifyOtpSpinner" class="w-4 h-4 animate-spin hidden flex-shrink-0" fill="none" viewBox="0 0 24 24">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24">
                                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                                </svg>
                            </span>
                        </button>
                    </div>

                    <!-- STEP 3: Explicit Account Reactivation Prompt (Shown ONLY after OTP verify for deactivated account) -->
                    <div id="otpStepReactivate" class="hidden space-y-4 p-4 bg-amber-50 border border-amber-200 rounded-xl">
                        <div class="text-xs sm:text-sm text-gray-800 font-semibold" id="reactivationPromptText">
                            Your account is currently deactivated. Would you like to reactivate your account?
                        </div>
                        <div class="flex gap-2.5">
                            <button type="button" id="btnCancelReactivate" class="flex-1 py-2.5 border border-gray-300 bg-white text-gray-700 font-bold text-xs sm:text-sm rounded-lg hover:bg-gray-50">
                                Cancel
                            </button>
                            <button type="button" id="btnConfirmReactivate" class="flex-1 login-btn text-white font-bold py-2.5 text-xs sm:text-sm rounded-lg">
                                Reactivate Account
                            </button>
                        </div>
                    </div>
                </div>

                <!-- ========================================================================= -->
                <!-- PANE 2: PASSWORD LOGIN FORM (OPTIONAL TAB)                                -->
                <!-- ========================================================================= -->
                <form id="passwordPane" action="{{ route('login.post') }}" method="POST" class="space-y-4 hidden">
                    @csrf

                    <!-- Email or Mobile Field -->
                    <div>
                        <label for="login" class="block text-xs font-semibold text-darkgray mb-1.5">
                            Email Address or Mobile Number <span class="text-red-500">*</span>
                        </label>
                        <div class="relative">
                            <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-gray-400">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                                </svg>
                            </div>
                            <input type="text" id="login" name="login" value="{{ old('login', old('email')) }}" placeholder="Enter Email or Mobile Number"
                                class="input-field w-full pl-10 pr-4 py-2.5 border border-gray-200 text-darkgray placeholder-gray-400 text-xs sm:text-sm gold-border @error('login') border-red-500 @enderror @error('email') border-red-500 @enderror"
                                autocomplete="username" />
                        </div>
                    </div>

                    <!-- Password Field -->
                    <div>
                        <div class="flex items-center justify-between mb-1.5">
                            <label for="password" class="block text-xs font-semibold text-darkgray">
                                Password <span class="text-red-500">*</span>
                            </label>
                            @if(Route::has('password.request'))
                                <a href="{{ route('password.request') }}" class="text-xs font-semibold text-maroon hover:text-gold transition-colors hover:underline">
                                    Forgot Password?
                                </a>
                            @endif
                        </div>
                        <div class="relative">
                            <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-gray-400">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
                                </svg>
                            </div>
                            <input type="password" id="password" name="password" placeholder="••••••••"
                                class="input-field w-full pl-10 pr-10 py-2.5 border border-gray-200 text-darkgray placeholder-gray-400 text-xs sm:text-sm gold-border @error('password') border-red-500 @enderror"
                                autocomplete="current-password" />
                            <button type="button" id="togglePassword" class="password-toggle absolute inset-y-0 right-0 pr-3.5 flex items-center text-gray-400" aria-label="Toggle password visibility">
                                <svg id="eyeOff" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.542 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21"/>
                                </svg>
                                <svg id="eyeOn" class="w-4 h-4 hidden" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                </svg>
                            </button>
                        </div>
                    </div>

                    <!-- Remember Me -->
                    <div class="flex items-center justify-between pt-0.5">
                        <label class="flex items-center gap-2 cursor-pointer group">
                            <input type="checkbox" id="rememberMe" name="remember" class="checkbox-custom" />
                            <span class="text-xs text-gray-600 group-hover:text-maroon transition-colors select-none">
                                Remember me on this device
                            </span>
                        </label>
                    </div>

                    <!-- Submit Button -->
                    <button type="submit" id="loginBtn" class="login-btn w-full text-white font-bold py-3 text-sm sm:text-base flex items-center justify-center gap-2 mt-1">
                        <span id="btnText">Sign In with Password</span>
                        <svg id="btnArrow" class="w-4 h-4 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"/>
                        </svg>
                        <svg id="btnSpinner" class="w-4 h-4 animate-spin hidden flex-shrink-0" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                        </svg>
                    </button>
                </form>

                <!-- Divider -->
                <div class="relative flex items-center justify-center py-2">
                    <div class="border-t border-gray-200 w-full"></div>
                    <span class="bg-cream/30 px-3 text-[11px] text-gray-400 uppercase tracking-wider font-semibold absolute">Or</span>
                </div>

                <!-- Register CTA Box -->
                <div class="text-center bg-white p-3 border border-gray-200">
                    <p class="text-xs text-gray-600">
                        New to BandhanHub? 
                        <a href="{{ route('register') }}" class="font-bold text-maroon hover:text-gold transition-colors underline ml-1">
                            Sign Up Free (5-Step Profile)
                        </a>
                    </p>
                </div>

                <!-- Security Assurance -->
                <div class="mt-3 text-center">
                    <span class="inline-flex items-center gap-1.5 text-[11px] text-gray-400">
                        <svg class="w-3.5 h-3.5 text-emerald-600" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M2.166 4.999A11.954 11.954 0 0010 1.944 11.954 11.954 0 0017.834 5c.11.65.166 1.32.166 2.001 0 5.225-3.34 9.67-8 11.317C5.34 16.67 2 12.225 2 7c0-.682.057-1.35.166-2.001zm11.541 3.708a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
                        </svg>
                        100% Verified Profiles & Bank-Grade Security
                    </span>
                </div>
            </div>
        </div>
    </section>
@endsection

@section('scripts')
    <script>
        // ─── TAB SWITCHING (OTP vs Password) ───────────────────────────────────
        const tabOtpBtn      = document.getElementById('tabOtpBtn');
        const tabPasswordBtn = document.getElementById('tabPasswordBtn');
        const otpPane        = document.getElementById('otpPane');
        const passwordPane   = document.getElementById('passwordPane');

        function switchTab(to) {
            if (to === 'otp') {
                tabOtpBtn.classList.add('active');
                tabPasswordBtn.classList.remove('active');
                otpPane.classList.remove('hidden');
                passwordPane.classList.add('hidden');
                document.getElementById('otpPhone').focus();
            } else {
                tabPasswordBtn.classList.add('active');
                tabOtpBtn.classList.remove('active');
                passwordPane.classList.remove('hidden');
                otpPane.classList.add('hidden');
                document.getElementById('login').focus();
            }
        }

        tabOtpBtn.addEventListener('click', () => switchTab('otp'));
        tabPasswordBtn.addEventListener('click', () => switchTab('password'));

        // If validation errors exist on password fields, activate password tab automatically
        @if($errors->has('login') || $errors->has('email') || $errors->has('password'))
            switchTab('password');
        @endif

        // ─── OTP FLOW LOGIC ───────────────────────────────────────────────────
        const otpPhoneInput     = document.getElementById('otpPhone');
        const btnSendOtp        = document.getElementById('btnSendOtp');
        const btnSendOtpText    = document.getElementById('btnSendOtpText');
        const btnSendOtpArrow   = document.getElementById('btnSendOtpArrow');
        const btnSendOtpSpinner = document.getElementById('btnSendOtpSpinner');

        const otpStepPhone      = document.getElementById('otpStepPhone');
        const otpStepVerify     = document.getElementById('otpStepVerify');
        const sentPhoneLabel    = document.getElementById('sentPhoneLabel');
        const btnChangePhone    = document.getElementById('btnChangePhone');

        const otpCodeInput      = document.getElementById('otpCode');
        const btnVerifyOtp      = document.getElementById('btnVerifyOtp');
        const btnVerifyOtpText  = document.getElementById('btnVerifyOtpText');
        const btnVerifyOtpArrow = document.getElementById('btnVerifyOtpArrow');
        const btnVerifyOtpSpinner = document.getElementById('btnVerifyOtpSpinner');

        const btnResendOtp      = document.getElementById('btnResendOtp');
        const otpTimerText      = document.getElementById('otpTimerText');
        const otpStatusAlert    = document.getElementById('otpStatusAlert');
        const otpStatusIcon     = document.getElementById('otpStatusIcon');
        const otpStatusMsg      = document.getElementById('otpStatusMsg');

        let resendCountdown = 60;
        let countdownTimer  = null;
        let activeChallengeId = null;
        let reactivationPayload = null;
        const csrfToken     = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
        const otpStepReactivate = document.getElementById('otpStepReactivate');
        const btnConfirmReactivate = document.getElementById('btnConfirmReactivate');
        const btnCancelReactivate  = document.getElementById('btnCancelReactivate');

        function showOtpAlert(message, type = 'error') {
            otpStatusAlert.classList.remove('hidden', 'bg-red-50', 'text-red-700', 'border-red-200', 'bg-emerald-50', 'text-emerald-700', 'border-emerald-200', 'bg-blue-50', 'text-blue-700', 'border-blue-200');
            
            if (type === 'success') {
                otpStatusAlert.classList.add('bg-emerald-50', 'text-emerald-700', 'border-emerald-200');
                otpStatusIcon.innerHTML = `<svg class="w-4 h-4 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>`;
            } else if (type === 'info') {
                otpStatusAlert.classList.add('bg-blue-50', 'text-blue-700', 'border-blue-200');
                otpStatusIcon.innerHTML = `<svg class="w-4 h-4 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>`;
            } else {
                otpStatusAlert.classList.add('bg-red-50', 'text-red-700', 'border-red-200');
                otpStatusIcon.innerHTML = `<svg class="w-4 h-4 text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>`;
            }
            otpStatusMsg.textContent = message;
        }

        function hideOtpAlert() {
            otpStatusAlert.classList.add('hidden');
        }

        function startResendTimer(seconds = 60) {
            clearInterval(countdownTimer);
            resendCountdown = Math.max(60, Number(seconds) || 60);
            btnResendOtp.disabled = true;
            otpTimerText.textContent = `(Resend in ${resendCountdown}s)`;

            countdownTimer = setInterval(() => {
                resendCountdown--;
                if (resendCountdown <= 0) {
                    clearInterval(countdownTimer);
                    otpTimerText.textContent = '';
                    btnResendOtp.disabled = false;
                } else {
                    otpTimerText.textContent = `(Resend in ${resendCountdown}s)`;
                }
            }, 1000);
        }

        // Send OTP Action
        async function handleSendOtp() {
            hideOtpAlert();
            const phone = otpPhoneInput.value.trim().replace(/\D/g, '');

            if (phone.length !== 10) {
                showOtpAlert('Please enter a valid 10-digit Indian mobile number.', 'error');
                otpPhoneInput.focus();
                return;
            }

            btnSendOtp.disabled = true;
            btnSendOtpText.textContent = 'Sending OTP...';
            btnSendOtpArrow.classList.add('hidden');
            btnSendOtpSpinner.classList.remove('hidden');

            try {
                const response = await fetch("{{ route('login.send-otp') }}", {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({ phone: phone })
                });

                const data = await response.json();

                if (!response.ok || !data.success) {
                    showOtpAlert(data.message || 'Failed to send OTP. Please try again.', 'error');
                    btnSendOtp.disabled = false;
                    btnSendOtpText.textContent = 'Get OTP';
                    btnSendOtpArrow.classList.remove('hidden');
                    btnSendOtpSpinner.classList.add('hidden');
                    return;
                }

                activeChallengeId = data.challenge_id || null;
                reactivationPayload = null;
                if (otpStepReactivate) otpStepReactivate.classList.add('hidden');

                // Show step 2
                otpStepPhone.classList.add('hidden');
                otpStepVerify.classList.remove('hidden');
                sentPhoneLabel.textContent = '+91 ' + phone;

                showOtpAlert(data.message || 'OTP sent successfully to your mobile! Please enter the 6-digit code.', 'success');
                startResendTimer(data.resend_cooldown_seconds || 60);
                otpCodeInput.value = '';
                otpCodeInput.focus();

            } catch (err) {
                showOtpAlert('Network error occurred. Please check your connection and try again.', 'error');
            } finally {
                btnSendOtp.disabled = false;
                btnSendOtpText.textContent = 'Get OTP';
                btnSendOtpArrow.classList.remove('hidden');
                btnSendOtpSpinner.classList.add('hidden');
            }
        }

        btnSendOtp.addEventListener('click', handleSendOtp);
        otpPhoneInput.addEventListener('keydown', (e) => {
            if (e.key === 'Enter') {
                e.preventDefault();
                handleSendOtp();
            }
        });

        // Change Phone Number Action
        btnChangePhone.addEventListener('click', () => {
            hideOtpAlert();
            clearInterval(countdownTimer);
            activeChallengeId = null;
            reactivationPayload = null;
            otpStepVerify.classList.add('hidden');
            if (otpStepReactivate) otpStepReactivate.classList.add('hidden');
            otpStepPhone.classList.remove('hidden');
            otpPhoneInput.focus();
        });

        // Resend OTP Action
        btnResendOtp.addEventListener('click', handleSendOtp);

        // Verify OTP Action
        async function handleVerifyOtp() {
            hideOtpAlert();
            const phone = otpPhoneInput.value.trim().replace(/\D/g, '');
            const otp   = otpCodeInput.value.trim();

            if (otp.length !== 6) {
                showOtpAlert('Please enter the full 6-digit OTP code.', 'error');
                otpCodeInput.focus();
                return;
            }

            btnVerifyOtp.disabled = true;
            btnVerifyOtpText.textContent = 'Verifying...';
            btnVerifyOtpArrow.classList.add('hidden');
            btnVerifyOtpSpinner.classList.remove('hidden');

            try {
                const response = await fetch("{{ route('login.verify-otp') }}", {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({ phone: phone, otp: otp, challenge_id: activeChallengeId })
                });

                const data = await response.json();

                if (!response.ok || !data.success) {
                    showOtpAlert(data.message || 'Invalid verification code. Please try again.', 'error');
                    btnVerifyOtp.disabled = false;
                    btnVerifyOtpText.textContent = 'Verify & Continue';
                    btnVerifyOtpArrow.classList.remove('hidden');
                    btnVerifyOtpSpinner.classList.add('hidden');
                    otpCodeInput.select();
                    return;
                }

                if (data.next_action === 'REACTIVATION_REQUIRED') {
                    reactivationPayload = {
                        phone: phone,
                        reactivation_token: data.reactivation_token,
                        challenge_id: data.challenge_id,
                    };
                    otpStepVerify.classList.add('hidden');
                    if (otpStepReactivate) {
                        const promptEl = document.getElementById('reactivationPromptText');
                        if (promptEl) promptEl.textContent = data.message || 'Your account is currently deactivated. Would you like to reactivate your account?';
                        otpStepReactivate.classList.remove('hidden');
                    }
                    showOtpAlert('Verification successful. Confirmation required to reactivate.', 'info');
                    return;
                }

                // Success! Either existing user login OR new/deleted user registration redirect
                showOtpAlert(data.message || 'Verification successful! Redirecting...', 'success');
                btnVerifyOtpText.textContent = 'Redirecting...';

                setTimeout(() => {
                    window.location.href = data.redirect_url;
                }, 600);

            } catch (err) {
                showOtpAlert('Network error occurred. Please try again.', 'error');
                btnVerifyOtp.disabled = false;
                btnVerifyOtpText.textContent = 'Verify & Continue';
                btnVerifyOtpArrow.classList.remove('hidden');
                btnVerifyOtpSpinner.classList.add('hidden');
            }
        }

        if (btnCancelReactivate) {
            btnCancelReactivate.addEventListener('click', () => {
                reactivationPayload = null;
                if (otpStepReactivate) otpStepReactivate.classList.add('hidden');
                otpStepPhone.classList.remove('hidden');
                showOtpAlert('Account reactivation cancelled.', 'info');
            });
        }

        if (btnConfirmReactivate) {
            btnConfirmReactivate.addEventListener('click', async () => {
                if (!reactivationPayload) return;
                btnConfirmReactivate.disabled = true;
                btnConfirmReactivate.textContent = 'Reactivating...';
                try {
                    const res = await fetch("{{ route('login.reactivate') }}", {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': csrfToken,
                            'Accept': 'application/json'
                        },
                        body: JSON.stringify({ ...reactivationPayload, confirm: true })
                    });
                    const data = await res.json();
                    if (!res.ok || !data.success) {
                        showOtpAlert(data.message || 'Could not reactivate account.', 'error');
                        btnConfirmReactivate.disabled = false;
                        btnConfirmReactivate.textContent = 'Reactivate Account';
                        return;
                    }
                    showOtpAlert(data.message || 'Account reactivated! Redirecting...', 'success');
                    setTimeout(() => {
                        window.location.href = data.redirect_url;
                    }, 500);
                } catch (err) {
                    showOtpAlert('Network error occurred. Please try again.', 'error');
                    btnConfirmReactivate.disabled = false;
                    btnConfirmReactivate.textContent = 'Reactivate Account';
                }
            });
        }

        btnVerifyOtp.addEventListener('click', handleVerifyOtp);
        otpCodeInput.addEventListener('keydown', (e) => {
            if (e.key === 'Enter') {
                e.preventDefault();
                handleVerifyOtp();
            }
        });

        // ─── PASSWORD FORM LOGIC ──────────────────────────────────────────────
        const togglePassword = document.getElementById("togglePassword");
        const passwordInput   = document.getElementById("password");
        const eyeOff          = document.getElementById("eyeOff");
        const eyeOn           = document.getElementById("eyeOn");

        if (togglePassword && passwordInput) {
            togglePassword.addEventListener("click", function() {
                const isPassword = passwordInput.getAttribute("type") === "password";
                passwordInput.setAttribute("type", isPassword ? "text" : "password");
                eyeOff.classList.toggle("hidden");
                eyeOn.classList.toggle("hidden");
            });
        }

        const passwordForm = document.getElementById('passwordPane');
        const loginBtn     = document.getElementById("loginBtn");
        const btnText      = document.getElementById("btnText");
        const btnArrow     = document.getElementById("btnArrow");
        const btnSpinner   = document.getElementById("btnSpinner");

        if (passwordForm && loginBtn) {
            passwordForm.addEventListener("submit", function() {
                if (btnText) btnText.textContent = "Signing in...";
                if (btnArrow) btnArrow.classList.add("hidden");
                if (btnSpinner) btnSpinner.classList.remove("hidden");
                loginBtn.disabled = true;
            });
        }
    </script>
@endsection
