@extends('layouts.app')

@section('title', 'Create Free Matrimony Profile - Register on BandhanHub')
@section('meta_description', 'Register free on BandhanHub to create your matrimonial profile, set partner preferences, and connect with verified brides and grooms across India.')
@section('meta_keywords', 'BandhanHub register, free matrimony registration, create biodata profile, Indian matrimony signup')

@section('styles')
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    <style>
        :root {
            --maroon: #8d1329;
            --maroon-light: #b5193a;
            --gold: #c89b3c;
            --gold-light: #e0bc6a;
            --cream: #faf7f2;
            --cream-dark: #f0ead9;
            --ink: #2f2f2f;
        }

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            font-family: 'DM Sans', sans-serif;
            background: var(--cream);
            color: var(--ink);
            min-height: 100dvh;
        }

        ::-webkit-scrollbar {
            width: 5px
        }

        ::-webkit-scrollbar-thumb {
            background: var(--maroon);
            border-radius: 0
        }

        .font-serif {
            font-family: 'Playfair Display', serif;
        }

        .step-track {
            position: relative;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0;
        }

        .step-dot {
            position: relative;
            z-index: 1;
            width: 44px;
            height: 44px;
            border-radius: 50%;
            border: 2px solid #e5e7eb;
            background: #ffffff;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #9ca3af;
            transition: all .3s cubic-bezier(0.4, 0, 0.2, 1);
            flex-shrink: 0;
            font-weight: 700;
            font-size: 0.875rem;
        }

        .step-dot.done {
            background: var(--gold);
            border-color: var(--gold);
            color: #ffffff;
            cursor: pointer;
        }

        .step-dot.done:hover {
            transform: scale(1.08);
            box-shadow: 0 4px 12px rgba(200, 155, 60, 0.3);
        }

        .step-dot.active {
            background: var(--maroon);
            border-color: var(--maroon);
            color: #ffffff;
            box-shadow: 0 4px 14px rgba(141, 19, 41, 0.3);
        }

        .form-card {
            background: #fff;
            border: 1px solid #e5e7eb;
            border-radius: 1rem !important;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.04) !important;
        }

        .field-wrap {
            position: relative;
        }

        .field-icon {
            position: absolute;
            left: 14px;
            top: 50%;
            transform: translateY(-50%);
            color: #aaa;
            pointer-events: none;
            z-index: 10;
        }

        .field-input {
            width: 100%;
            padding: 12px 14px 12px 40px;
            border: 1px solid #e5e7eb;
            border-radius: 0.75rem !important;
            background: #ffffff;
            color: var(--ink);
            font-size: .875rem;
            font-family: 'DM Sans', sans-serif;
            transition: border-color .25s, box-shadow .25s;
            min-height: 46px;
        }

        .field-input:focus {
            outline: none;
            border-color: var(--gold) !important;
            box-shadow: 0 0 0 3px rgba(200, 155, 60, 0.15) !important;
        }

        select.field-input {
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='16' height='16' viewBox='0 0 24 24' fill='none' stroke='%23aaa' stroke-width='2'%3E%3Cpath d='M6 9l6 6 6-6'/%3E%3C/svg%3E");
            background-repeat: no-repeat;
            background-position: right 12px center;
            padding-right: 36px;
            appearance: none;
        }

        .field-input.no-icon {
            padding-left: 14px;
        }

        label.field-label {
            display: flex;
            align-items: center;
            justify-content: space-between;
            font-size: .75rem;
            font-weight: 600;
            color: #7a6850;
            margin-bottom: 6px;
            letter-spacing: .03em;
            text-transform: uppercase;
        }

        .btn-primary {
            background: linear-gradient(135deg, var(--maroon) 0%, var(--maroon-light) 100%);
            color: #fff;
            font-weight: 600;
            border-radius: 0.75rem !important;
            padding: 12px 26px;
            font-size: .9rem;
            border: none;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            transition: transform .2s, background .2s, box-shadow .2s;
            min-height: 46px;
        }

        .btn-primary:hover {
            transform: translateY(-1px);
            background: linear-gradient(135deg, var(--maroon-light) 0%, #d4254f 100%);
            box-shadow: 0 4px 12px rgba(141, 19, 41, 0.25);
        }

        .btn-primary:disabled {
            opacity: 0.7;
            cursor: not-allowed;
            transform: none;
        }

        .btn-outline {
            background: transparent;
            color: var(--maroon);
            border: 1px solid rgba(141, 19, 41, .4);
            font-weight: 600;
            border-radius: 0.75rem !important;
            padding: 11px 22px;
            font-size: .9rem;
            transition: all .2s;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            min-height: 46px;
        }

        .btn-outline:hover {
            border-color: var(--maroon);
            background: rgba(141, 19, 41, .05);
        }

        .upload-zone {
            border: 2px dashed rgba(200, 155, 60, .4);
            border-radius: 1rem !important;
            background: #ffffff;
            cursor: pointer;
            position: relative;
            overflow: hidden;
            transition: all .25s;
        }

        .upload-zone:hover {
            border-color: var(--gold);
            background: rgba(200, 155, 60, .04);
        }

        .upload-zone input[type=file] {
            position: absolute;
            inset: 0;
            opacity: 0;
            cursor: pointer;
            z-index: 10;
        }

        .priority-pill input[type=radio] {
            display: none;
        }

        .priority-pill label {
            padding: 4px 12px;
            border-radius: 9999px;
            border: 1px solid #e5e7eb;
            cursor: pointer;
            font-size: .75rem;
            font-weight: 600;
            color: #6b7280;
            background: #f9fafb;
            transition: all .2s;
        }

        .priority-pill input:checked+label {
            background: var(--maroon);
            color: #fff;
            border-color: var(--maroon);
        }

        .hobby-chip input[type=checkbox] {
            display: none;
        }

        .hobby-chip label {
            display: inline-block;
            padding: 6px 14px;
            border-radius: 9999px;
            border: 1px solid #e5e7eb;
            cursor: pointer;
            font-size: .8rem;
            font-weight: 500;
            color: #4b5563;
            background: #ffffff;
            transition: all .2s;
            margin-bottom: 6px;
            margin-right: 4px;
        }

        .hobby-chip input:checked+label {
            background: var(--gold);
            color: #ffffff;
            border-color: var(--gold);
            font-weight: 600;
        }

        .strength-bar {
            height: 4px;
            border-radius: 2px;
            background: #e8e0d4;
            overflow: hidden;
        }

        .strength-fill {
            height: 100%;
            width: 0;
            transition: width .4s ease, background .4s ease;
        }

        @keyframes fadeSlideIn {
            from {
                opacity: 0;
                transform: translateY(10px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .step-panel {
            animation: fadeSlideIn .3s ease both;
        }

        .ornament {
            display: flex;
            align-items: center;
            gap: 12px;
            color: rgba(200, 155, 60, .8);
            font-size: .7rem;
            letter-spacing: .15em;
            text-transform: uppercase;
        }

        .ornament::before,
        .ornament::after {
            content: '';
            flex: 1;
            height: 1px;
            background: linear-gradient(90deg, transparent, rgba(200, 155, 60, .4), transparent);
        }

        /* Spinner animation */
        .spinner-sm {
            width: 14px;
            height: 14px;
            border: 2px solid rgba(141, 19, 41, 0.2);
            border-top-color: var(--maroon);
            border-radius: 50%;
            animation: spin 0.8s linear infinite;
            display: inline-block;
            vertical-align: middle;
        }

        @keyframes spin {
            to {
                transform: rotate(360deg);
            }
        }

        /* ══ SELECT2 CUSTOM STYLING ══ */
        .select2-container {
            width: 100% !important;
        }

        .select2-container--default .select2-selection--single {
            background-color: #ffffff !important;
            border: 1px solid #e5e7eb !important;
            border-radius: 0.75rem !important;
            height: 46px !important;
            display: flex !important;
            align-items: center !important;
            padding-left: 0.75rem !important;
            padding-right: 0.75rem !important;
            transition: border-color .25s, box-shadow .25s;
        }

        .field-icon~.select2-container .select2-selection--single {
            padding-left: 38px !important;
        }

        .select2-container--default .select2-selection--single .select2-selection__rendered {
            color: #2f2f2f !important;
            font-family: 'DM Sans', sans-serif !important;
            font-size: 0.875rem !important;
            padding-left: 0 !important;
            padding-right: 20px !important;
            line-height: 44px !important;
        }

        .select2-container--default .select2-selection--single .select2-selection__placeholder {
            color: #9ca3af !important;
        }

        .select2-container--default .select2-selection--single .select2-selection__arrow {
            height: 44px !important;
            right: 10px !important;
        }

        .select2-container--default.select2-container--focus .select2-selection--single,
        .select2-container--default.select2-container--open .select2-selection--single,
        .select2-container--default.select2-container--focus .select2-selection--multiple,
        .select2-container--default.select2-container--open .select2-selection--multiple {
            border-color: #c89b3c !important;
            box-shadow: 0 0 0 3px rgba(200, 155, 60, 0.15) !important;
            outline: none !important;
        }

        .select2-container--default .select2-selection--multiple {
            background-color: #ffffff !important;
            border: 1px solid #e5e7eb !important;
            border-radius: 0.75rem !important;
            min-height: 46px !important;
            display: flex !important;
            flex-wrap: wrap !important;
            align-items: center !important;
            padding: 4px 8px !important;
            transition: border-color .25s, box-shadow .25s;
        }

        .select2-container--default .select2-selection--multiple .select2-selection__choice {
            background-color: #8d1329 !important;
            color: #ffffff !important;
            border: none !important;
            border-radius: 9999px !important;
            padding: 4px 10px !important;
            margin: 3px 4px !important;
            font-size: 0.75rem !important;
            font-weight: 600 !important;
            display: inline-flex !important;
            align-items: center !important;
        }

        .select2-container--default .select2-selection--multiple .select2-selection__choice__remove {
            color: #ffffff !important;
            margin-right: 6px !important;
            border-right: none !important;
            font-weight: bold !important;
        }

        .select2-container--default .select2-selection--multiple .select2-selection__choice__remove:hover {
            color: #fca5a5 !important;
            background: transparent !important;
        }

        .select2-dropdown {
            border: 1px solid #e5e7eb !important;
            border-radius: 0.75rem !important;
            box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.1), 0 8px 10px -6px rgba(0, 0, 0, 0.1) !important;
            z-index: 9999 !important;
            overflow: hidden !important;
            background-color: #ffffff !important;
        }

        .select2-search--dropdown {
            padding: 8px !important;
        }

        .select2-search--dropdown .select2-search__field {
            border: 1px solid #e5e7eb !important;
            border-radius: 0.5rem !important;
            padding: 6px 10px !important;
            font-family: 'DM Sans', sans-serif !important;
            font-size: 0.875rem !important;
            outline: none !important;
        }

        .select2-search--dropdown .select2-search__field:focus {
            border-color: #8d1329 !important;
        }

        .select2-results__option {
            padding: 8px 12px !important;
            font-size: 0.875rem !important;
            font-family: 'DM Sans', sans-serif !important;
        }

        .select2-container--default .select2-results__option--highlighted[aria-selected] {
            background-color: #8d1329 !important;
            color: #ffffff !important;
        }

        .select2-container--default .select2-results__option[aria-selected=true] {
            background-color: #faf7f2 !important;
            color: #8d1329 !important;
            font-weight: 600 !important;
        }
    </style>
@endsection

@section('content')
    <!-- ══ HERO BANNER ══ -->
    <div class="relative w-full overflow-hidden bg-maroon pt-20 lg:pt-24 min-h-[200px] flex items-center">
        <div class="absolute inset-0 z-0">
            <img src="{{ asset('assets/images/dulha_dulhan_login.png') }}"
                onerror="this.onerror=null; this.src='{{ asset('assets/images/register-banner.png') }}';"
                class="w-full h-full object-cover" alt="Banner">
            <div class="absolute inset-0 bg-gradient-to-r from-black/90 via-maroon/85 to-maroon/50"></div>
        </div>

        <div class="relative z-10 max-w-5xl mx-auto px-4 sm:px-6 py-6 text-white w-full">
            <div
                class="inline-flex items-center gap-2 bg-yellow-400/20 backdrop-blur-md border border-yellow-400/40 text-yellow-300 px-3.5 py-1 text-xs font-semibold uppercase tracking-wider mb-2 rounded-full">
                <span>Free Matrimonial Registration</span>
            </div>
            <h1 class="font-serif text-2xl sm:text-4xl font-bold text-white leading-tight mb-1">
                Find Your Perfect <span class="text-yellow-400">Soulmate</span>
            </h1>
            <p class="text-white/85 text-xs sm:text-sm max-w-xl leading-relaxed">
                Join BandhanHub today. Create a detailed profile to discover compatible and verified matrimonial matches.
            </p>
        </div>
    </div>

    <!-- ══ MAIN CONTAINER ══ -->
    <div class="max-w-4xl mx-auto px-4 sm:px-6 py-6 sm:py-8">

        <!-- ── Step Progress Track ── -->
        <div class="mb-6 max-w-2xl mx-auto">
            <div class="relative w-full" id="stepTrack"></div>
        </div>

        <!-- ── Form Card ── -->
        <form method="POST" action="{{ route('register.post') }}" enctype="multipart/form-data" id="registerForm">
            @csrf
            <div class="form-card p-6 sm:p-8" id="formCard">

                @if ($errors->any())
                    <div class="mb-6 p-4 bg-red-50 border border-red-200 rounded-xl text-red-600 text-sm">
                        <div class="font-bold mb-1">Please fix the following issues:</div>
                        <ul class="list-disc pl-5 space-y-1 text-xs sm:text-sm">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <!-- ════════════════ STEP 1 — ACCOUNT & MOBILE VERIFICATION ════════════════ -->
                <div id="step1" class="step-panel">
                    <div class="mb-6">
                        <div class="ornament mb-2"><span>Step 1 of 5</span></div>
                        <h2 class="font-serif text-2xl sm:text-3xl font-bold text-maroon">Account & Mobile Verification</h2>
                        <p class="text-ink/60 text-xs sm:text-sm mt-1">Verify your 10-digit mobile number via OTP and set
                            your login account credentials</p>
                    </div>

                    <!-- Mobile Verified Notification Banner (from OTP flow) -->
                    @if(session('reg_mobile_verified') || request('verified'))
                        <div class="mb-5 p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs sm:text-sm flex items-start gap-3 shadow-sm">
                            <div class="w-8 h-8 rounded-full bg-emerald-100 flex items-center justify-center flex-shrink-0 text-emerald-600 font-bold mt-0.5">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                                </svg>
                            </div>
                            <div>
                                <h4 class="font-bold text-emerald-900 text-sm">Mobile Number Verified (+91 {{ session('reg_verified_phone') ?? request('phone') }})</h4>
                                <p class="text-xs text-emerald-700 mt-0.5">Your mobile number is verified! Please set your login credentials and continue through the 5-step process to complete your profile.</p>
                            </div>
                        </div>
                    @endif

                    <!-- Mobile OTP Verification Section -->
                    <div id="otpSection"
                        class="mb-6 p-5 rounded-2xl bg-gradient-to-r from-rose-50/70 to-amber-50/70 border border-maroon/20 shadow-sm transition-all duration-300">
                        <div class="flex items-center gap-3 mb-3">
                            <div
                                class="w-10 h-10 rounded-xl bg-maroon/10 text-maroon flex items-center justify-center flex-shrink-0 font-bold">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M12 18h.01M8 21h8a2 2 0 002-2V5a2 2 0 00-2-2H8a2 2 0 00-2 2v14a2 2 0 002 2z" />
                                </svg>
                            </div>
                            <div>
                                <h3 class="font-serif font-bold text-lg text-maroon">Mobile Number Verification</h3>
                                <p class="text-xs text-ink/70">Verify mobile number with OTP to unlock registration steps.
                                </p>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="field-label">Mobile Number <span class="text-red-500">*</span></label>
                            <div class="flex flex-col sm:flex-row gap-3">
                                <div class="field-wrap flex-1">
                                    <span class="field-icon"><svg class="w-4 h-4" fill="none" stroke="currentColor"
                                            viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z" />
                                        </svg></span>
                                    <input type="tel" name="phone" id="mobile" inputmode="numeric"
                                        value="{{ old('phone', session('reg_verified_phone') ?? request('phone')) }}"
                                        placeholder="10-digit mobile number" class="field-input" maxlength="10"
                                        {{ (session('reg_mobile_verified') || request('verified')) ? 'readonly' : '' }} />
                                </div>
                                <button type="button" id="btnSendOtp"
                                    class="px-5 py-2.5 bg-maroon text-white font-semibold text-sm rounded-xl hover:bg-maroon/90 transition-all shadow-md flex items-center justify-center gap-2 whitespace-nowrap min-h-[46px] {{ (session('reg_mobile_verified') || request('verified')) ? 'hidden' : '' }}">
                                    <span id="btnSendOtpText">Send OTP</span>
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M14 5l7 7m0 0l-7 7m7-7H3" />
                                    </svg>
                                </button>
                                <button type="button" id="btnChangeMobile"
                                    class="px-4 py-2.5 bg-gray-200 text-ink text-xs font-semibold rounded-xl hover:bg-gray-300 transition-all min-h-[46px] {{ (session('reg_mobile_verified') || request('verified')) ? '' : 'hidden' }}">
                                    Change Number
                                </button>
                            </div>
                            <p class="text-red-500 text-xs mt-1.5 hidden" id="err_mobile">Please enter a valid 10-digit
                                mobile number.</p>
                        </div>

                        <!-- OTP Input Group -->
                        <div id="otpInputGroup" class="mt-4 pt-4 border-t border-maroon/15 hidden">
                            <label class="block text-xs font-semibold text-ink/80 mb-1">Enter 6-Digit Verification
                                Code</label>
                            <div class="flex flex-col sm:flex-row gap-3">
                                <input type="text" id="otp_code" inputmode="numeric" autocomplete="one-time-code"
                                    placeholder="Enter OTP (e.g. 123456)" maxlength="6"
                                    class="field-input flex-1 font-mono tracking-widest text-center font-bold text-lg py-2.5 rounded-xl border-maroon/20 focus:border-maroon" />
                                <button type="button" id="btnVerifyOtp"
                                    class="px-6 py-2.5 bg-emerald-600 text-white font-semibold text-sm rounded-xl hover:bg-emerald-700 transition-all shadow-md flex items-center justify-center gap-2 min-h-[46px]">
                                    <span id="btnVerifyOtpText">Verify OTP</span>
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M5 13l4 4L19 7" />
                                    </svg>
                                </button>
                            </div>
                            <div class="flex items-center justify-between mt-2.5">
                                <span id="otpTimerText" class="text-xs text-ink/60 font-medium"></span>
                                <button type="button" id="btnResendOtp"
                                    class="text-xs text-maroon font-bold hover:underline hidden">Resend OTP</button>
                            </div>
                        </div>

                        <!-- Status Message Alert -->
                        <div id="otpAlert" class="mt-3 hidden p-3 rounded-xl text-xs sm:text-sm font-medium"></div>

                        <!-- Verified Badge -->
                        <div id="otpVerifiedBadge"
                            class="mt-2 inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full bg-emerald-100 text-emerald-800 text-xs font-bold {{ (session('reg_mobile_verified') || request('verified')) ? '' : 'hidden' }}">
                            <svg class="w-4 h-4 text-emerald-600" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd"
                                    d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z"
                                    clip-rule="evenodd" />
                            </svg>
                            <span>Mobile Verified ✓</span>
                        </div>
                    </div>

                    <!-- Email Address Section (Passwordless OTP Registration) -->
                    <div class="p-5 rounded-2xl bg-cream/80 border border-gold/30 mb-6">
                        <h3 class="font-serif font-bold text-lg text-maroon mb-1 flex items-center gap-2">
                            <svg class="w-5 h-5 text-gold" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                            </svg>
                            Email Address
                        </h3>
                        <p class="text-xs text-ink/70 mb-4">Enter your email address to receive profile notifications, match alerts, and communication (Login will be via instant Mobile OTP).</p>

                        <!-- Email Address -->
                        <div>
                            <label class="field-label">Email Address <span class="text-red-500">*</span></label>
                            <div class="field-wrap">
                                <span class="field-icon"><svg class="w-4 h-4" fill="none" stroke="currentColor"
                                        viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                                    </svg></span>
                                <input type="email" name="email" id="email" value="{{ old('email') }}"
                                    placeholder="your@email.com" class="field-input" autocomplete="email" />
                            </div>
                            <p class="text-red-400 text-xs mt-1 hidden" id="err_email">Please enter a valid email address.</p>
                        </div>
                    </div>

                    <div class="flex justify-end mt-6">
                        <button type="button" class="btn-primary flex items-center gap-2" onclick="nextStep(1)">
                            <span>Continue to Basic Details</span>
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M17 8l4 4m0 0l-4 4m4-4H3" />
                            </svg>
                        </button>
                    </div>
                </div>

                <!-- ════════════════ STEP 2 — BASIC INFORMATION ════════════════ -->
                <div id="step2" class="step-panel hidden">
                    <div class="mb-6">
                        <div class="ornament mb-2"><span>Step 2 of 5</span></div>
                        <h2 class="font-serif text-2xl sm:text-3xl font-bold text-maroon">Basic Profile Information</h2>
                        <p class="text-ink/60 text-xs sm:text-sm mt-1">Start by telling us basic personal details for
                            profile creation</p>
                    </div>

                    <!-- Profile Creating For & Full Name -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mb-4">
                        <div>
                            <label class="field-label">Profile Creating For <span class="text-red-500">*</span></label>
                            <div class="field-wrap">
                                <span class="field-icon"><svg class="w-4 h-4" fill="none" stroke="currentColor"
                                        viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z" />
                                    </svg></span>
                                <select name="profile_for" id="profile_for" class="field-input select2-searchable"
                                    data-placeholder="Select Option" onchange="onProfileForChange()">
                                    <option value="">Select Option</option>
                                    <option value="self" {{ old('profile_for') == 'self' ? 'selected' : '' }}>Myself
                                    </option>
                                    <option value="son" {{ old('profile_for') == 'son' ? 'selected' : '' }}>Son
                                    </option>
                                    <option value="daughter" {{ old('profile_for') == 'daughter' ? 'selected' : '' }}>
                                        Daughter</option>
                                    <option value="brother" {{ old('profile_for') == 'brother' ? 'selected' : '' }}>
                                        Brother</option>
                                    <option value="sister" {{ old('profile_for') == 'sister' ? 'selected' : '' }}>Sister
                                    </option>
                                    <option value="relative" {{ old('profile_for') == 'relative' ? 'selected' : '' }}>
                                        Relative</option>
                                    <option value="friend" {{ old('profile_for') == 'friend' ? 'selected' : '' }}>Friend
                                    </option>
                                </select>
                            </div>
                            <p class="text-red-400 text-xs mt-1 hidden" id="err_profile_for">Please select who this
                                profile is for.</p>
                        </div>

                        <div>
                            <label class="field-label">Full Name <span class="text-red-500">*</span></label>
                            <div class="field-wrap">
                                <span class="field-icon"><svg class="w-4 h-4" fill="none" stroke="currentColor"
                                        viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                                    </svg></span>
                                <input type="text" name="name" id="fullName" value="{{ old('name') }}"
                                    placeholder="e.g. Rahul Sharma" class="field-input" />
                            </div>
                            <p class="text-red-400 text-xs mt-1 hidden" id="err_fullName">Please enter full name.</p>
                        </div>
                    </div>

                    <!-- Gender & Date of Birth -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mb-4">
                        <div>
                            <label class="field-label">Gender <span class="text-red-500">*</span></label>
                            <div class="field-wrap">
                                <span class="field-icon"><svg class="w-4 h-4" fill="none" stroke="currentColor"
                                        viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                                    </svg></span>
                                <select name="gender" id="gender" class="field-input select2-searchable"
                                    data-placeholder="Select Gender">
                                    <option value="">Select Gender</option>
                                    <option value="male" {{ old('gender') == 'male' ? 'selected' : '' }}>Male</option>
                                    <option value="female" {{ old('gender') == 'female' ? 'selected' : '' }}>Female
                                    </option>
                                </select>
                            </div>
                            <p class="text-red-400 text-xs mt-1 hidden" id="err_gender">Please select gender.</p>
                        </div>

                        <div>
                            <label class="field-label">
                                <span>Date of Birth <span class="text-red-500">*</span></span>
                                <span id="ageBadge"
                                    class="text-xs font-bold text-maroon bg-rose-100 px-2.5 py-0.5 rounded-full hidden"></span>
                            </label>
                            <div class="field-wrap">
                                <span class="field-icon"><svg class="w-4 h-4" fill="none" stroke="currentColor"
                                        viewBox="0 0 24 24">
                                        <rect x="3" y="4" width="18" height="18" rx="2" ry="2" />
                                        <path d="M16 2v4M8 2v4M3 10h18" />
                                    </svg></span>
                                <input type="date" name="dob" id="dob" value="{{ old('dob') }}"
                                    max="{{ \Carbon\Carbon::now()->subYears(18)->format('Y-m-d') }}" class="field-input"
                                    onchange="calculateLiveAge(this.value)" oninput="calculateLiveAge(this.value)" />
                            </div>
                            <p class="text-red-400 text-xs mt-1 hidden" id="err_dob">Must be at least 18 years old.</p>
                        </div>
                    </div>

                    <!-- Marital Status & Religion -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mb-4">
                        <div>
                            <label class="field-label">Marital Status <span class="text-red-500">*</span></label>
                            <div class="field-wrap">
                                <span class="field-icon"><svg class="w-4 h-4" fill="none" stroke="currentColor"
                                        viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z" />
                                    </svg></span>
                                <select name="marital_status" id="marital_status" class="field-input select2-searchable"
                                    data-placeholder="Select Status">
                                    <option value="">Select Status</option>
                                    @php
                                        $maritalStatusesList =
                                            isset($maritalStatuses) && count($maritalStatuses) > 0
                                                ? $maritalStatuses
                                                : \App\Models\MaritalStatus::where('is_active', true)
                                                    ->orderBy('sort_order')
                                                    ->get();
                                    @endphp
                                    @foreach ($maritalStatusesList as $ms)
                                        <option value="{{ $ms->name }}"
                                            {{ old('marital_status') == $ms->name ? 'selected' : '' }}>{{ $ms->name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <p class="text-red-400 text-xs mt-1 hidden" id="err_marital_status">Please select marital
                                status.</p>
                        </div>

                        <div>
                            <label class="field-label">Religion <span class="text-red-500">*</span></label>
                            <div class="field-wrap">
                                <span class="field-icon"><svg class="w-4 h-4" fill="none" stroke="currentColor"
                                        viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M12 3a9 9 0 110 18A9 9 0 0112 3z" />
                                    </svg></span>
                                <select name="religion" id="religion" class="field-input select2-searchable"
                                    data-placeholder="Select Religion">
                                    <option value="">Select Religion</option>
                                    @php
                                        $religionsList =
                                            isset($religions) && count($religions) > 0
                                                ? $religions
                                                : \App\Models\Religion::where('is_active', true)
                                                    ->orderBy('sort_order')
                                                    ->get();
                                    @endphp
                                    @foreach ($religionsList as $r)
                                        <option value="{{ $r->name }}"
                                            {{ old('religion') == $r->name ? 'selected' : '' }}>{{ $r->name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <p class="text-red-400 text-xs mt-1 hidden" id="err_religion">Please select religion.</p>
                        </div>
                    </div>

                    <!-- Community & Mother Tongue -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mb-4">
                        <div>
                            <label class="field-label">Community <span
                                    class="text-ink/40 font-normal">(Optional)</span></label>
                            <div class="field-wrap">
                                <span class="field-icon"><svg class="w-4 h-4" fill="none" stroke="currentColor"
                                        viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.768-.231-1.48-.634-2.07M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.768.231-1.48.634-2.07m0 0A5.978 5.978 0 0112 15c1.306 0 2.518.418 3.49 1.122M15 7a3 3 0 11-6 0 3 3 0 016 0z" />
                                    </svg></span>
                                <select name="community_id" id="communitySelect" class="field-input select2-searchable"
                                    data-placeholder="Select Religion First" data-selected="{{ old('community_id') }}">
                                    <option value="">Select Religion First</option>
                                </select>
                            </div>
                        </div>

                        <div>
                            <label class="field-label">Mother Tongue</label>
                            <div class="field-wrap">
                                <span class="field-icon"><svg class="w-4 h-4" fill="none" stroke="currentColor"
                                        viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M3 5h12M9 3v2m1.048 9.5A18.022 18.022 0 016.412 9m6.088 9h7M11 21l5-10 5 10M12.751 5C11.783 10.77 8.07 15.61 3 18.129" />
                                    </svg></span>
                                <select name="mother_tongue" id="motherTongue" class="field-input select2-searchable"
                                    data-placeholder="Select Language">
                                    <option value="">Select Language</option>
                                    @php
                                        $motherTonguesList =
                                            isset($motherTongues) && count($motherTongues) > 0
                                                ? $motherTongues
                                                : \App\Models\MotherTongue::where('is_active', true)
                                                    ->orderBy('name')
                                                    ->get();
                                    @endphp
                                    @foreach ($motherTonguesList as $mt)
                                        <option value="{{ $mt->name }}"
                                            {{ old('mother_tongue') == $mt->name ? 'selected' : '' }}>{{ $mt->name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    </div>

                    <!-- Height & Diet -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mb-4">
                        <div>
                            <label class="field-label">Height</label>
                            <div class="field-wrap">
                                <span class="field-icon"><svg class="w-4 h-4" fill="none" stroke="currentColor"
                                        viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M8 7l4-4m0 0l4 4m-4-4v18" />
                                    </svg></span>
                                <select name="height" id="height" class="field-input select2-searchable"
                                    data-placeholder="Select Height">
                                    <option value="">Select Height</option>
                                    @php $heightsList = \App\Models\Height::where('is_active', true)->orderBy('sort_order')->get(); @endphp
                                    @foreach ($heightsList as $h)
                                        <option value="{{ $h->name }}"
                                            {{ old('height') == $h->name ? 'selected' : '' }}>{{ $h->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <div>
                            <label class="field-label">Diet</label>
                            <div class="field-wrap">
                                <span class="field-icon"><svg class="w-4 h-4" fill="none" stroke="currentColor"
                                        viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" />
                                    </svg></span>
                                <select name="diet" id="diet" class="field-input select2-searchable"
                                    data-placeholder="Select Diet">
                                    <option value="">Select Diet</option>
                                    @php
                                        $dietTypesList =
                                            isset($dietTypes) && count($dietTypes) > 0
                                                ? $dietTypes
                                                : \App\Models\DietType::where('is_active', true)
                                                    ->orderBy('sort_order')
                                                    ->get();
                                    @endphp
                                    @foreach ($dietTypesList as $d)
                                        <option value="{{ $d->name }}"
                                            {{ old('diet') == $d->name ? 'selected' : '' }}>{{ $d->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    </div>

                    <!-- Optional: Weight & Body Type -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mb-6">
                        <div>
                            <label class="field-label">Weight <span
                                    class="text-ink/40 font-normal">(Optional)</span></label>
                            <div class="field-wrap">
                                <select name="weight" id="weight" class="field-input no-icon select2-searchable"
                                    data-placeholder="Select Weight">
                                    <option value="">Select Weight</option>
                                    @php
                                        $weightsList =
                                            isset($weights) && count($weights) > 0
                                                ? $weights
                                                : \App\Models\Weight::where('is_active', true)
                                                    ->orderBy('sort_order')
                                                    ->get();
                                    @endphp
                                    @foreach ($weightsList as $w)
                                        <option value="{{ $w->name }}"
                                            {{ old('weight') == $w->name ? 'selected' : '' }}>{{ $w->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div>
                            <label class="field-label">Body Type <span
                                    class="text-ink/40 font-normal">(Optional)</span></label>
                            <select name="body_type" id="body_type" class="field-input no-icon select2-searchable"
                                data-placeholder="Select Body Type">
                                <option value="">Select Body Type</option>
                                @php
                                    $bodyTypesList =
                                        isset($bodyTypes) && count($bodyTypes) > 0
                                            ? $bodyTypes
                                            : \App\Models\BodyType::where('is_active', true)
                                                ->orderBy('sort_order')
                                                ->get();
                                @endphp
                                @foreach ($bodyTypesList as $bt)
                                    <option value="{{ $bt->name }}"
                                        {{ old('body_type') == $bt->name ? 'selected' : '' }}>{{ $bt->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="flex justify-between">
                        <button type="button" class="btn-outline" onclick="prevStep(2)"><svg class="w-4 h-4"
                                fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M7 16l-4-4m0 0l4-4m-4 4h18" />
                            </svg> Back</button>
                        <button type="button" class="btn-primary" onclick="nextStep(2)">
                            Continue <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M17 8l4 4m0 0l-4 4m4-4H3" />
                            </svg>
                        </button>
                    </div>
                </div>

                <!-- ════════════════ STEP 3 — EDUCATION, CAREER & LOCATION ════════════════ -->
                <div id="step3" class="step-panel hidden">
                    <div class="mb-6">
                        <div class="ornament mb-2"><span>Step 3 of 5</span></div>
                        <h2 class="font-serif text-2xl sm:text-3xl font-bold text-maroon">Education, Career & Location</h2>
                        <p class="text-ink/60 text-xs sm:text-sm mt-1">Tell us about your professional background and
                            location</p>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mb-4">
                        <div>
                            <label class="field-label">Highest Education <span class="text-red-500">*</span></label>
                            <div class="field-wrap">
                                <span class="field-icon"><svg class="w-4 h-4" fill="none" stroke="currentColor"
                                        viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M12 14l9-5-9-5-9 5 9 5z" />
                                    </svg></span>
                                <select name="education" id="education" class="field-input select2-searchable"
                                    data-placeholder="Select Qualification" onchange="updateEducationStreams()">
                                    <option value="">Select Qualification</option>
                                    @php
                                        $qualificationsList =
                                            isset($qualifications) && count($qualifications) > 0
                                                ? $qualifications
                                                : \App\Models\Qualification::where('is_active', true)
                                                    ->orderBy('sort_order')
                                                    ->get();
                                    @endphp
                                    @foreach ($qualificationsList as $q)
                                        <option value="{{ $q->name }}"
                                            {{ old('education') == $q->name ? 'selected' : '' }}>{{ $q->name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <p class="text-red-400 text-xs mt-1 hidden" id="err_education">Please select highest
                                education.</p>
                        </div>

                        <div>
                            <label class="field-label">Education Stream <span
                                    class="text-ink/40 font-normal">(Optional)</span></label>
                            <div class="field-wrap">
                                <select name="education_field" id="educationStreamSelect"
                                    class="field-input no-icon select2-searchable"
                                    data-placeholder="Select Education Stream"
                                    data-selected="{{ old('education_field') }}" onchange="onEducationStreamChange()">
                                    <option value="">Select Highest Education First</option>
                                </select>
                            </div>
                            <input type="text" id="educationFieldCustom" placeholder="Enter custom education stream"
                                class="field-input no-icon hidden mt-2" value="{{ old('education_field') }}" />
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mb-4">
                        <div>
                            <label class="field-label">College / University <span
                                    class="text-ink/40 font-normal">(Optional)</span></label>
                            <input type="text" name="college" id="college" value="{{ old('college') }}"
                                placeholder="e.g. IIT Delhi" class="field-input no-icon" />
                        </div>
                        <div>
                            <label class="field-label">Occupation <span class="text-red-500">*</span></label>
                            <div class="field-wrap">
                                <span class="field-icon"><svg class="w-4 h-4" fill="none" stroke="currentColor"
                                        viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M21 13.255A23.931 23.931 0 0112 15c-3.183 0-6.22-.62-9-1.745M16 6V4a2 2 0 00-2-2h-4a2 2 0 00-2 2v2m4 6h.01M5 20h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                                    </svg></span>
                                <select name="occupation" id="occupation" class="field-input select2-searchable"
                                    data-placeholder="Select Occupation">
                                    <option value="">Select Occupation</option>
                                    @php
                                        $occupationsList =
                                            isset($occupations) && count($occupations) > 0
                                                ? $occupations
                                                : \App\Models\Occupation::where('is_active', true)
                                                    ->orderBy('sort_order')
                                                    ->get();
                                    @endphp
                                    @foreach ($occupationsList as $occ)
                                        <option value="{{ $occ->name }}"
                                            {{ old('occupation') == $occ->name ? 'selected' : '' }}>{{ $occ->name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <p class="text-red-400 text-xs mt-1 hidden" id="err_occupation">Please select occupation.</p>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mb-4">
                        <div>
                            <label class="field-label">Work Status <span
                                    class="text-ink/40 font-normal">(Optional)</span></label>
                            <select name="work_status" id="work_status" class="field-input no-icon select2-searchable"
                                data-placeholder="Select Work Status">
                                <option value="">Select Work Status</option>
                                <option value="Working" {{ old('work_status') == 'Working' ? 'selected' : '' }}>Working
                                </option>
                                <option value="Self Employed"
                                    {{ old('work_status') == 'Self Employed' ? 'selected' : '' }}>Self Employed</option>
                                <option value="Business" {{ old('work_status') == 'Business' ? 'selected' : '' }}>Business
                                </option>
                                <option value="Student" {{ old('work_status') == 'Student' ? 'selected' : '' }}>Student
                                </option>
                                <option value="Not Working" {{ old('work_status') == 'Not Working' ? 'selected' : '' }}>
                                    Not Working</option>
                                <option value="Retired" {{ old('work_status') == 'Retired' ? 'selected' : '' }}>Retired
                                </option>
                            </select>
                        </div>
                        <div>
                            <label class="field-label">Work Experience <span
                                    class="text-ink/40 font-normal">(Optional)</span></label>
                            <select name="work_experience" id="work_experience"
                                class="field-input no-icon select2-searchable" data-placeholder="Select Experience">
                                <option value="">Select Experience</option>
                                <option value="0-2 Years" {{ old('work_experience') == '0-2 Years' ? 'selected' : '' }}>
                                    0–2 Years</option>
                                <option value="3-5 Years" {{ old('work_experience') == '3-5 Years' ? 'selected' : '' }}>
                                    3–5 Years</option>
                                <option value="6-10 Years" {{ old('work_experience') == '6-10 Years' ? 'selected' : '' }}>
                                    6–10 Years</option>
                                <option value="10+ Years" {{ old('work_experience') == '10+ Years' ? 'selected' : '' }}>
                                    10+ Years</option>
                            </select>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mb-4">
                        <div>
                            <label class="field-label">Company / Organisation <span
                                    class="text-ink/40 font-normal">(Optional)</span></label>
                            <input type="text" name="company" id="company" value="{{ old('company') }}"
                                placeholder="Company name" class="field-input no-icon" />
                        </div>
                        <div>
                            <label class="field-label">Annual Income <span
                                    class="text-ink/40 font-normal">(Optional)</span></label>
                            <select name="income" id="income" class="field-input no-icon select2-searchable"
                                data-placeholder="Select Income Range">
                                <option value="">Select Income Range</option>
                                @php $incomeRangesList = \App\Models\IncomeRange::where('is_active', true)->orderBy('sort_order')->get(); @endphp
                                @foreach ($incomeRangesList as $inc)
                                    <option value="{{ $inc->name }}"
                                        {{ old('income') == $inc->name ? 'selected' : '' }}>{{ $inc->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <!-- Work Location -->
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-6">
                        <div>
                            <label class="field-label">Country <span class="text-red-500">*</span></label>
                            <select name="country" id="country" class="field-input no-icon select2-searchable"
                                data-placeholder="Select Country" onchange="onCountryChange()">
                                <option value="">Select Country</option>
                                @php
                                    $allCountries =
                                        isset($countries) && count($countries) > 0
                                            ? $countries
                                            : \App\Models\Country::where('is_active', true)
                                                ->orderBy('sort_order')
                                                ->get();
                                @endphp
                                @foreach ($allCountries as $c)
                                    <option value="{{ $c->name }}"
                                        {{ old('country', 'India') == $c->name ? 'selected' : '' }}>{{ $c->name }}
                                    </option>
                                @endforeach
                                <option value="Other" {{ old('country') == 'Other' ? 'selected' : '' }}>Other</option>
                            </select>
                            <p class="text-red-400 text-xs mt-1 hidden" id="err_country">Please select country.</p>
                        </div>
                        <div>
                            <label class="field-label">
                                <span>State <span class="text-red-500">*</span></span>
                                <span id="stateSpinner" class="hidden"><span class="spinner-sm"></span></span>
                            </label>
                            <select name="state" id="state" class="field-input no-icon select2-searchable"
                                data-placeholder="Select State" data-selected="{{ old('state') }}"
                                onchange="onStateChange()">
                                <option value="">Select State</option>
                            </select>
                            <p class="text-red-400 text-xs mt-1 hidden" id="err_state">Please select state.</p>
                        </div>
                        <div>
                            <label class="field-label">
                                <span>City <span class="text-red-500">*</span></span>
                                <span id="citySpinner" class="hidden"><span class="spinner-sm"></span></span>
                            </label>
                            <select name="city" id="citySelect" class="field-input no-icon select2-searchable"
                                data-placeholder="Select City" data-selected="{{ old('city') }}"
                                onchange="onCityChange()">
                                <option value="">Select City</option>
                            </select>
                            <input type="text" id="cityInput" placeholder="Enter custom city"
                                class="field-input no-icon hidden mt-2" value="{{ old('city') }}" />
                            <p class="text-red-400 text-xs mt-1 hidden" id="err_city">Please select city.</p>
                        </div>
                    </div>

                    <div class="flex justify-between">
                        <button type="button" class="btn-outline" onclick="prevStep(3)"><svg class="w-4 h-4"
                                fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M7 16l-4-4m0 0l4-4m-4 4h18" />
                            </svg> Back</button>
                        <button type="button" class="btn-primary" onclick="nextStep(3)">Continue <svg class="w-4 h-4"
                                fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M17 8l4 4m0 0l-4 4m4-4H3" />
                            </svg></button>
                    </div>
                </div>

                <!-- ════════════════ STEP 4 — FAMILY, LIFESTYLE & ABOUT ME ════════════════ -->
                <div id="step4" class="step-panel hidden">
                    <div class="mb-6">
                        <div class="ornament mb-2"><span>Step 4 of 5</span></div>
                        <h2 class="font-serif text-2xl sm:text-3xl font-bold text-maroon">Family, Lifestyle & About
                            Yourself</h2>
                        <p class="text-ink/60 text-xs sm:text-sm mt-1">Share details about your background, lifestyle
                            habits, and personality</p>
                    </div>

                    <!-- Prominent About Yourself Section -->
                    <div class="mb-6 p-4 rounded-xl bg-amber-50/60 border border-amber-200/60">
                        <label class="field-label">
                            <span class="text-maroon font-bold text-xs uppercase tracking-wider flex items-center gap-1.5">
                                <svg class="w-4 h-4 text-gold" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                                </svg>
                                About Yourself <span class="text-ink/40 font-normal lowercase">(Recommended)</span>
                            </span>
                            <span id="aboutCharCount" class="text-xs text-ink/50 font-normal">0 / 500</span>
                        </label>
                        <textarea name="about" id="about" rows="3"
                            placeholder="Write a short summary about your personality, values, hobbies, and what you look for in a life partner..."
                            class="field-input no-icon bg-white" maxlength="500" oninput="updateCharCount('about', 'aboutCharCount')">{{ old('about') }}</textarea>
                    </div>

                    <h3 class="text-sm font-bold text-maroon uppercase tracking-wider mb-3 flex items-center gap-2">
                        <span>Family Details</span>
                        <span class="text-ink/40 text-xs font-normal lowercase">(all fields optional)</span>
                    </h3>
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-4">
                        <div>
                            <label class="field-label">Family Type</label>
                            <select name="family_type" id="family_type" class="field-input no-icon select2-searchable"
                                data-placeholder="Select Family Type">
                                <option value="">Select</option>
                                @php
                                    $familyTypesList =
                                        isset($familyTypes) && count($familyTypes) > 0
                                            ? $familyTypes
                                            : \App\Models\FamilyType::where('is_active', true)
                                                ->orderBy('sort_order')
                                                ->get();
                                @endphp
                                @foreach ($familyTypesList as $ft)
                                    <option value="{{ $ft->name }}"
                                        {{ old('family_type') == $ft->name ? 'selected' : '' }}>{{ $ft->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="field-label">Family Values</label>
                            <select name="family_values" id="family_values"
                                class="field-input no-icon select2-searchable" data-placeholder="Select Family Values">
                                <option value="">Select</option>
                                @php
                                    $familyValuesList =
                                        isset($familyValues) && count($familyValues) > 0
                                            ? $familyValues
                                            : \App\Models\FamilyValue::where('is_active', true)
                                                ->orderBy('sort_order')
                                                ->get();
                                @endphp
                                @foreach ($familyValuesList as $fv)
                                    <option value="{{ $fv->name }}"
                                        {{ old('family_values') == $fv->name ? 'selected' : '' }}>{{ $fv->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="field-label">Family Status</label>
                            <select name="family_status" id="family_status"
                                class="field-input no-icon select2-searchable" data-placeholder="Select Family Status">
                                <option value="">Select</option>
                                @foreach ($familyStatuses as $fs)
                                    <option value="{{ $fs->name }}"
                                        {{ old('family_status') == $fs->name ? 'selected' : '' }}>{{ $fs->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mb-4">
                        <div>
                            <label class="field-label">Father's Occupation</label>
                            <input type="text" name="father_occupation" value="{{ old('father_occupation') }}"
                                placeholder="Occupation" class="field-input no-icon" />
                        </div>
                        <div>
                            <label class="field-label">Mother's Occupation</label>
                            <input type="text" name="mother_occupation" value="{{ old('mother_occupation') }}"
                                placeholder="Occupation" class="field-input no-icon" />
                        </div>
                    </div>

                    <!-- Siblings & Sibling Validation -->
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-4 mb-2">
                        <div>
                            <label class="field-label">Brothers</label>
                            <input type="number" min="0" max="20" name="brothers_count"
                                id="brothers_count" inputmode="numeric" value="{{ old('brothers_count', 0) }}"
                                class="field-input no-icon" onchange="validateSiblings()" />
                        </div>
                        <div>
                            <label class="field-label">Married Brothers</label>
                            <input type="number" min="0" max="20" name="married_brothers"
                                id="married_brothers" inputmode="numeric" value="{{ old('married_brothers', 0) }}"
                                class="field-input no-icon" onchange="validateSiblings()" />
                        </div>
                        <div>
                            <label class="field-label">Sisters</label>
                            <input type="number" min="0" max="20" name="sisters_count" id="sisters_count"
                                inputmode="numeric" value="{{ old('sisters_count', 0) }}" class="field-input no-icon"
                                onchange="validateSiblings()" />
                        </div>
                        <div>
                            <label class="field-label">Married Sisters</label>
                            <input type="number" min="0" max="20" name="married_sisters"
                                id="married_sisters" inputmode="numeric" value="{{ old('married_sisters', 0) }}"
                                class="field-input no-icon" onchange="validateSiblings()" />
                        </div>
                    </div>
                    <p class="text-red-500 text-xs mb-4 hidden" id="err_siblings"></p>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mb-4">
                        <div>
                            <label class="field-label">Current Location</label>
                            <input type="text" name="native_place" value="{{ old('native_place') }}"
                                placeholder="e.g. Jaipur" class="field-input no-icon" />
                        </div>
                        <div>
                            <label class="field-label">Home Location</label>
                            <input type="text" name="family_location" value="{{ old('family_location') }}"
                                placeholder="e.g. Delhi NCR" class="field-input no-icon" />
                        </div>
                    </div>

                    <div class="mb-4">
                        <label class="field-label">Tell Us About Your Family <span
                                class="text-ink/40 font-normal">(Optional, max 500 chars)</span></label>
                        <textarea name="family_about" id="family_about" rows="3"
                            placeholder="e.g. We are a close-knit family based in Delhi. Father is a retired officer..."
                            class="field-input no-icon" maxlength="500">{{ old('family_about') }}</textarea>
                    </div>

                    <h3 class="text-sm font-bold text-maroon uppercase tracking-wider mb-3">Lifestyle Details <span
                            class="text-ink/40 text-xs font-normal lowercase">(all fields optional)</span></h3>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mb-4">
                        <div>
                            <label class="field-label">Smoking</label>
                            <select name="smoking" id="smoking" class="field-input no-icon select2-searchable"
                                data-placeholder="Select Smoking Habit">
                                <option value="">Select</option>
                                <option value="Never" {{ old('smoking') == 'Never' ? 'selected' : '' }}>Never</option>
                                <option value="Sometimes" {{ old('smoking') == 'Sometimes' ? 'selected' : '' }}>Sometimes
                                </option>
                                <option value="Often" {{ old('smoking') == 'Often' ? 'selected' : '' }}>Often</option>
                            </select>
                        </div>
                        <div>
                            <label class="field-label">Drinking</label>
                            <select name="drinking" id="drinking" class="field-input no-icon select2-searchable"
                                data-placeholder="Select Drinking Habit">
                                <option value="">Select</option>
                                <option value="Never" {{ old('drinking') == 'Never' ? 'selected' : '' }}>Never</option>
                                <option value="Sometimes" {{ old('drinking') == 'Sometimes' ? 'selected' : '' }}>Sometimes
                                </option>
                                <option value="Often" {{ old('drinking') == 'Often' ? 'selected' : '' }}>Often</option>
                            </select>
                        </div>
                    </div>

                    <div class="mb-6">
                        <label class="field-label mb-2">Hobbies & Interests <span class="text-ink/40 font-normal">(Select
                                multiple)</span></label>
                        <div class="flex flex-wrap">
                            @php
                                $hobbiesList =
                                    isset($hobbies) && count($hobbies) > 0
                                        ? $hobbies
                                        : \App\Models\Hobby::where('is_active', true)->orderBy('sort_order')->get();
                            @endphp
                            @foreach ($hobbiesList as $hb)
                                <div class="hobby-chip">
                                    <input type="checkbox" name="hobbies[]" id="hb_{{ Str::slug($hb->name) }}"
                                        value="{{ $hb->name }}"
                                        {{ is_array(old('hobbies')) && in_array($hb->name, old('hobbies')) ? 'checked' : '' }}>
                                    <label for="hb_{{ Str::slug($hb->name) }}">{{ $hb->name }}</label>
                                </div>
                            @endforeach
                        </div>
                    </div>

                    <!-- Optional Horoscope Collapsible -->
                    <div class="mb-6 border border-gold/30 rounded-xl p-4 bg-cream/60">
                        <div class="flex justify-between items-center cursor-pointer select-none"
                            onclick="document.getElementById('horoscopeSection').classList.toggle('hidden')">
                            <span class="text-sm font-bold text-maroon flex items-center gap-2">
                                <svg class="w-4 h-4 text-gold" fill="currentColor" viewBox="0 0 24 24">
                                    <path
                                        d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z" />
                                </svg>
                                Horoscope / Astrology Details <span
                                    class="text-xs font-normal text-ink/60">(Optional)</span>
                            </span>
                            <span class="text-xs text-maroon font-semibold underline">Toggle Details</span>
                        </div>
                        <div id="horoscopeSection"
                            class="hidden mt-4 grid grid-cols-1 sm:grid-cols-3 gap-4 pt-3 border-t border-gold/20">
                            <div>
                                <label class="field-label">Birth Time</label>
                                <input type="time" name="birth_time" value="{{ old('birth_time') }}"
                                    class="field-input no-icon" />
                            </div>
                            <div>
                                <label class="field-label">Birth Place</label>
                                <input type="text" name="birth_place" value="{{ old('birth_place') }}"
                                    placeholder="Birth City" class="field-input no-icon" />
                            </div>
                            <div>
                                <label class="field-label">Rashi</label>
                                <input type="text" name="rashi" value="{{ old('rashi') }}" placeholder="Rashi"
                                    class="field-input no-icon" />
                            </div>
                            <div>
                                <label class="field-label">Nakshatra</label>
                                <input type="text" name="nakshatra" value="{{ old('nakshatra') }}"
                                    placeholder="Nakshatra" class="field-input no-icon" />
                            </div>
                            <div>
                                <label class="field-label">Manglik Status</label>
                                <select name="manglik" id="manglik" class="field-input no-icon select2-searchable"
                                    data-placeholder="Select Manglik Status">
                                    <option value="">Select</option>
                                    <option value="No" {{ old('manglik') == 'No' ? 'selected' : '' }}>No</option>
                                    <option value="Yes" {{ old('manglik') == 'Yes' ? 'selected' : '' }}>Yes</option>
                                    <option value="Don't Know" {{ old('manglik') == "Don't Know" ? 'selected' : '' }}>
                                        Don't Know</option>
                                </select>
                            </div>
                            <div>
                                <label class="field-label">Gotra</label>
                                <input type="text" name="gotra" value="{{ old('gotra') }}" placeholder="Gotra"
                                    class="field-input no-icon" />
                            </div>
                        </div>
                    </div>

                    <div class="flex justify-between">
                        <button type="button" class="btn-outline" onclick="prevStep(4)"><svg class="w-4 h-4"
                                fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M7 16l-4-4m0 0l4-4m-4 4h18" />
                            </svg> Back</button>
                        <button type="button" class="btn-primary" onclick="nextStep(4)">Continue <svg class="w-4 h-4"
                                fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M17 8l4 4m0 0l-4 4m4-4H3" />
                            </svg></button>
                    </div>
                </div>

                <!-- ════════════════ STEP 5 — PARTNER PREFERENCES & PHOTO & TERMS ════════════════ -->
                <div id="step5" class="step-panel hidden">
                    <div class="mb-6">
                        <div class="ornament mb-2"><span>Step 5 of 5</span></div>
                        <h2 class="font-serif text-2xl sm:text-3xl font-bold text-maroon">Partner Preferences & Final Setup
                        </h2>
                        <p class="text-ink/60 text-xs sm:text-sm mt-1">Specify what you are looking for in a partner and
                            upload your profile photo</p>
                    </div>

                    <!-- Age & Height Preferences -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mb-4">
                        <div>
                            <div class="flex justify-between items-center mb-1">
                                <label class="field-label mb-0">Preferred Age Range</label>
                                <div class="flex gap-2 priority-pill">
                                    <input type="radio" name="priorities[age]" id="p_age_must" value="must_have"
                                        {{ old('priorities.age') == 'must_have' ? 'checked' : '' }}>
                                    <label for="p_age_must">Must Have</label>
                                    <input type="radio" name="priorities[age]" id="p_age_pref" value="preferred"
                                        {{ old('priorities.age', 'preferred') == 'preferred' ? 'checked' : '' }}>
                                    <label for="p_age_pref">Preferred</label>
                                </div>
                            </div>
                            <div class="grid grid-cols-2 gap-2">
                                <input type="number" min="18" max="80" name="pref_age_min"
                                    id="pref_age_min" inputmode="numeric" value="{{ old('pref_age_min', 21) }}"
                                    placeholder="Min Age" class="field-input no-icon" />
                                <input type="number" min="18" max="80" name="pref_age_max"
                                    id="pref_age_max" inputmode="numeric" value="{{ old('pref_age_max', 35) }}"
                                    placeholder="Max Age" class="field-input no-icon" />
                            </div>
                            <p class="text-red-400 text-xs mt-1 hidden" id="err_pref_age">Min age cannot exceed Max age.
                            </p>
                        </div>

                        <div>
                            <label class="field-label">Preferred Height</label>
                            <div class="grid grid-cols-2 gap-2">
                                <select name="pref_height_min" id="pref_height_min"
                                    class="field-input no-icon select2-searchable" data-placeholder="Min Height">
                                    <option value="">Min Height</option>
                                    @php $heightsList4 = isset($heights) && count($heights) > 0 ? $heights : \App\Models\Height::where('is_active', true)->orderBy('sort_order')->get(); @endphp
                                    @foreach ($heightsList4 as $h)
                                        <option value="{{ $h->name }}"
                                            {{ old('pref_height_min') == $h->name ? 'selected' : '' }}>
                                            {{ $h->name }}</option>
                                    @endforeach
                                </select>
                                <select name="pref_height_max" id="pref_height_max"
                                    class="field-input no-icon select2-searchable" data-placeholder="Max Height">
                                    <option value="">Max Height</option>
                                    @foreach ($heightsList4 as $h)
                                        <option value="{{ $h->name }}"
                                            {{ old('pref_height_max') == $h->name ? 'selected' : '' }}>
                                            {{ $h->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    </div>

                    <!-- Religion, Community & Mother Tongue Preferences -->
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-4">
                        <div>
                            <div class="flex justify-between items-center mb-1">
                                <label class="field-label mb-0">Preferred Religion</label>
                                <div class="flex gap-2 priority-pill">
                                    <input type="radio" name="priorities[religion]" id="p_rel_must" value="must_have"
                                        {{ old('priorities.religion') == 'must_have' ? 'checked' : '' }}>
                                    <label for="p_rel_must">Must Have</label>
                                    <input type="radio" name="priorities[religion]" id="p_rel_pref" value="preferred"
                                        {{ old('priorities.religion', 'preferred') == 'preferred' ? 'checked' : '' }}>
                                    <label for="p_rel_pref">Preferred</label>
                                </div>
                            </div>
                            <select name="pref_religion[]" id="pref_religion"
                                class="field-input no-icon select2-searchable" multiple data-placeholder="Any Religion"
                                onchange="updatePrefCommunities()">
                                @php
                                    $religionsPrefList =
                                        isset($religions) && count($religions) > 0
                                            ? $religions
                                            : \App\Models\Religion::where('is_active', true)
                                                ->orderBy('sort_order')
                                                ->get();
                                @endphp
                                @foreach ($religionsPrefList as $r)
                                    <option value="{{ $r->name }}"
                                        {{ is_array(old('pref_religion')) && in_array($r->name, old('pref_religion')) ? 'selected' : '' }}>
                                        {{ $r->name }}</option>
                                @endforeach
                            </select>
                            <p class="text-xs text-ink/50 mt-1">Leave empty for "Any Religion"</p>
                        </div>

                        <div>
                            <label class="field-label">Preferred Community</label>
                            <select name="pref_community_ids[]" id="pref_community_ids"
                                class="field-input no-icon select2-searchable" multiple data-placeholder="Any Community">
                                <!-- Populated dynamically based on preferred religions -->
                            </select>
                            <p class="text-xs text-ink/50 mt-1">Leave empty for "Any Community"</p>
                        </div>

                        <div>
                            <label class="field-label">Preferred Mother Tongue</label>
                            <select name="pref_mother_tongue[]" id="pref_mother_tongue"
                                class="field-input no-icon select2-searchable" multiple
                                data-placeholder="Any Mother Tongue">
                                @php
                                    $motherTonguesPrefList =
                                        isset($motherTongues) && count($motherTongues) > 0
                                            ? $motherTongues
                                            : \App\Models\MotherTongue::where('is_active', true)
                                                ->orderBy('name')
                                                ->get();
                                @endphp
                                @foreach ($motherTonguesPrefList as $mt)
                                    <option value="{{ $mt->name }}"
                                        {{ is_array(old('pref_mother_tongue')) && in_array($mt->name, old('pref_mother_tongue')) ? 'selected' : '' }}>
                                        {{ $mt->name }}</option>
                                @endforeach
                            </select>
                            <p class="text-xs text-ink/50 mt-1">Leave empty for "Any Mother Tongue"</p>
                        </div>
                    </div>

                    <!-- Marital Status & Education Preferences -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mb-4">
                        <div>
                            <div class="flex justify-between items-center mb-1">
                                <label class="field-label mb-0">Preferred Marital Status</label>
                                <div class="flex gap-2 priority-pill">
                                    <input type="radio" name="priorities[marital_status]" id="p_ms_must"
                                        value="must_have"
                                        {{ old('priorities.marital_status') == 'must_have' ? 'checked' : '' }}>
                                    <label for="p_ms_must">Must Have</label>
                                    <input type="radio" name="priorities[marital_status]" id="p_ms_pref"
                                        value="preferred"
                                        {{ old('priorities.marital_status', 'preferred') == 'preferred' ? 'checked' : '' }}>
                                    <label for="p_ms_pref">Preferred</label>
                                </div>
                            </div>
                            <select name="pref_marital_status[]" id="pref_marital_status"
                                class="field-input no-icon select2-searchable" multiple data-placeholder="Any Status">
                                @php
                                    $maritalStatusesPrefList =
                                        isset($maritalStatuses) && count($maritalStatuses) > 0
                                            ? $maritalStatuses
                                            : \App\Models\MaritalStatus::where('is_active', true)
                                                ->orderBy('sort_order')
                                                ->get();
                                @endphp
                                @foreach ($maritalStatusesPrefList as $ms)
                                    <option value="{{ $ms->name }}"
                                        {{ is_array(old('pref_marital_status')) && in_array($ms->name, old('pref_marital_status')) ? 'selected' : '' }}>
                                        {{ $ms->name }}</option>
                                @endforeach
                            </select>
                            <p class="text-xs text-ink/50 mt-1">Leave empty for "Any Status"</p>
                        </div>

                        <div>
                            <label class="field-label">Preferred Education Level</label>
                            <select name="pref_education[]" id="pref_education"
                                class="field-input no-icon select2-searchable" multiple
                                data-placeholder="Any Education">
                                @php
                                    $qualificationsPrefList =
                                        isset($qualifications) && count($qualifications) > 0
                                            ? $qualifications
                                            : \App\Models\Qualification::where('is_active', true)
                                                ->orderBy('sort_order')
                                                ->get();
                                @endphp
                                @foreach ($qualificationsPrefList as $edu)
                                    <option value="{{ $edu->name }}"
                                        {{ is_array(old('pref_education')) && in_array($edu->name, old('pref_education')) ? 'selected' : '' }}>
                                        {{ $edu->name }}</option>
                                @endforeach
                            </select>
                            <p class="text-xs text-ink/50 mt-1">Leave empty for "Any Education"</p>
                        </div>
                    </div>

                    <!-- Occupation & Industry Preferences -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mb-4">
                        <div>
                            <label class="field-label">Preferred Occupation</label>
                            <select name="pref_occupation[]" id="pref_occupation"
                                class="field-input no-icon select2-searchable" multiple
                                data-placeholder="Any Occupation">
                                @php
                                    $occupationsPrefList =
                                        isset($occupations) && count($occupations) > 0
                                            ? $occupations
                                            : \App\Models\Occupation::where('is_active', true)
                                                ->orderBy('sort_order')
                                                ->get();
                                @endphp
                                @foreach ($occupationsPrefList as $occ)
                                    <option value="{{ $occ->name }}"
                                        {{ is_array(old('pref_occupation')) && in_array($occ->name, old('pref_occupation')) ? 'selected' : '' }}>
                                        {{ $occ->name }}</option>
                                @endforeach
                            </select>
                            <p class="text-xs text-ink/50 mt-1">Leave empty for "Any Occupation"</p>
                        </div>

                        <div>
                            <label class="field-label">Preferred Industry</label>
                            <select name="pref_industry[]" id="pref_industry"
                                class="field-input no-icon select2-searchable" multiple data-placeholder="Any Industry">
                                @php
                                    $industriesPrefList =
                                        isset($industries) && count($industries) > 0
                                            ? $industries
                                            : \App\Models\Industry::where('is_active', true)
                                                ->orderBy('sort_order')
                                                ->orderBy('name')
                                                ->get();
                                @endphp
                                @foreach ($industriesPrefList as $ind)
                                    <option value="{{ $ind->name }}"
                                        {{ is_array(old('pref_industry')) && in_array($ind->name, old('pref_industry')) ? 'selected' : '' }}>
                                        {{ $ind->name }}</option>
                                @endforeach
                            </select>
                            <p class="text-xs text-ink/50 mt-1">Leave empty for "Any Industry"</p>
                        </div>
                    </div>

                    <!-- Lifestyle & Family Preferences -->
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-6">
                        <div>
                            <label class="field-label">Preferred Diet</label>
                            <select name="pref_diet" id="pref_diet" class="field-input no-icon select2-searchable"
                                data-placeholder="Doesn't Matter / Any">
                                <option value="">Doesn't Matter / Any</option>
                                @php
                                    $dietTypesPrefList =
                                        isset($dietTypes) && count($dietTypes) > 0
                                            ? $dietTypes
                                            : \App\Models\DietType::where('is_active', true)
                                                ->orderBy('sort_order')
                                                ->get();
                                @endphp
                                @foreach ($dietTypesPrefList as $d)
                                    <option value="{{ $d->name }}"
                                        {{ old('pref_diet') == $d->name ? 'selected' : '' }}>{{ $d->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="field-label">Preferred Smoking</label>
                            <select name="pref_smoking" id="pref_smoking"
                                class="field-input no-icon select2-searchable" data-placeholder="Doesn't Matter / Any">
                                <option value="">Doesn't Matter / Any</option>
                                <option value="Never" {{ old('pref_smoking') == 'Never' ? 'selected' : '' }}>Never
                                </option>
                                <option value="Sometimes" {{ old('pref_smoking') == 'Sometimes' ? 'selected' : '' }}>
                                    Sometimes</option>
                                <option value="Often" {{ old('pref_smoking') == 'Often' ? 'selected' : '' }}>Often
                                </option>
                            </select>
                        </div>
                        <div>
                            <label class="field-label">Preferred Drinking</label>
                            <select name="pref_drinking" id="pref_drinking"
                                class="field-input no-icon select2-searchable" data-placeholder="Doesn't Matter / Any">
                                <option value="">Doesn't Matter / Any</option>
                                <option value="Never" {{ old('pref_drinking') == 'Never' ? 'selected' : '' }}>Never
                                </option>
                                <option value="Sometimes" {{ old('pref_drinking') == 'Sometimes' ? 'selected' : '' }}>
                                    Sometimes</option>
                                <option value="Often" {{ old('pref_drinking') == 'Often' ? 'selected' : '' }}>Often
                                </option>
                            </select>
                        </div>
                    </div>

                    <!-- Photo & Account Security Section -->
                    <div class="mt-8 pt-6 border-t border-gold/30">
                        <h3 class="font-serif text-xl font-bold text-maroon mb-1">Profile Photo Upload</h3>
                        <p class="text-ink/60 text-xs sm:text-sm mb-4">Add a profile picture to make your profile stand
                            out and get 5x more responses</p>

                        <!-- Profile Photo Upload -->
                        <div class="mb-6">
                            <label class="field-label">Profile Photo <span
                                    class="text-ink/40 font-normal">(Optional)</span></label>
                            <div class="upload-zone p-6 text-center" id="uploadZone">
                                <input type="file" name="photo" id="photoInput"
                                    accept="image/jpeg,image/png,image/webp" onchange="previewPhoto(event)" />
                                <div id="previewContainer" class="hidden flex flex-col items-center gap-2">
                                    <img id="previewImg" alt="Preview"
                                        class="w-32 h-32 object-cover rounded-full border-4 border-gold/40 shadow-md mx-auto" />
                                    <button type="button" class="text-xs text-red-600 font-bold hover:underline"
                                        onclick="clearPhoto()">Remove Photo</button>
                                </div>
                                <div id="uploadPlaceholder" class="flex flex-col items-center gap-2">
                                    <div class="w-14 h-14 rounded-full bg-gold/10 flex items-center justify-center">
                                        <svg class="w-7 h-7 text-gold" fill="none" stroke="currentColor"
                                            viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                                                d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 16M14 8h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z" />
                                        </svg>
                                    </div>
                                    <p class="text-sm font-semibold text-ink/80">Click or drag photo here to upload</p>
                                    <p class="text-xs text-ink/50">JPG, PNG or WEBP · Max 5 MB</p>
                                    <p class="text-xs text-maroon font-medium mt-1">Verified profiles with photos receive
                                        up to 5x more interests.</p>
                                </div>
                            </div>
                            <p class="text-red-400 text-xs mt-1 hidden" id="err_photo">Invalid image file or file
                                exceeds 5MB limit.</p>
                        </div>

                        <!-- Terms Acceptance -->
                        <div class="flex items-start gap-3 mb-6 p-4 bg-maroon/5 rounded-xl border border-maroon/10">
                            <input type="checkbox" name="terms" id="terms"
                                class="mt-0.5 accent-maroon w-4 h-4 cursor-pointer" />
                            <label for="terms"
                                class="text-xs text-ink/80 leading-relaxed cursor-pointer select-none">
                                I agree to BandhanHub's <a href="{{ route('terms') }}" target="_blank"
                                    class="text-maroon font-semibold underline">Terms of Service</a> and <a
                                    href="{{ route('privacy') }}" target="_blank"
                                    class="text-maroon font-semibold underline">Privacy Policy</a>. I confirm that all
                                information provided is accurate and I am at least 18 years of age.
                            </label>
                        </div>
                        <p class="text-red-400 text-xs -mt-4 mb-4 hidden" id="err_terms">Please accept the Terms of
                            Service to complete registration.</p>
                    </div>

                    <div class="flex justify-between items-center">
                        <button type="button" class="btn-outline" onclick="prevStep(4)"><svg class="w-4 h-4"
                                fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M7 16l-4-4m0 0l4-4m-4 4h18" />
                            </svg> Back to Family Details</button>
                        <button type="button" class="btn-primary" onclick="submitForm()" id="submitBtn"
                            style="padding:14px 32px;">Create My Profile</button>
                    </div>
                </div>

            </div>
        </form>
    </div>

    <!-- ════════════════ OTP VERIFICATION MODAL POPUP ════════════════ -->
    <div id="otpModal"
        class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/60 backdrop-blur-sm hidden animate-fadeIn">
        <div
            class="bg-white rounded-3xl max-w-md w-full p-6 sm:p-8 shadow-2xl border border-gold/30 relative overflow-hidden transform transition-all">
            <!-- Close Button -->
            <button type="button" onclick="closeOtpModal()"
                class="absolute top-4 right-4 text-gray-400 hover:text-maroon p-2 rounded-full hover:bg-rose-50 transition-all">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>

            <!-- Header -->
            <div class="text-center mb-6">
                <div
                    class="w-14 h-14 rounded-2xl bg-rose-50 text-maroon flex items-center justify-center mx-auto mb-3 border border-maroon/20 shadow-sm">
                    <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M12 18h.01M8 21h8a2 2 0 002-2V5a2 2 0 00-2-2H8a2 2 0 00-2 2v14a2 2 0 002 2z" />
                    </svg>
                </div>
                <h3 class="font-serif font-bold text-2xl text-maroon">Mobile Number Verification</h3>
                <p class="text-xs sm:text-sm text-gray-600 mt-1">
                    Enter the 6-digit OTP code sent to<br>
                    <strong id="modalPhoneDisplay" class="text-maroon font-bold">+91 ----------</strong>
                    <button type="button" onclick="closeOtpModal(); changeMobileAction();"
                        class="text-xs text-gold underline ml-1 hover:text-maroon font-semibold">(Change)</button>
                </p>
            </div>

            <!-- Alert Notification -->
            <div id="modalOtpAlert" class="mb-4 hidden p-3 rounded-xl text-xs sm:text-sm font-medium text-center"></div>

            <!-- OTP Input -->
            <div class="mb-5">
                <label class="block text-xs font-semibold text-gray-700 uppercase tracking-wider mb-2 text-center">6-Digit
                    Verification Code</label>
                <input type="text" id="modal_otp_code" inputmode="numeric" autocomplete="one-time-code"
                    maxlength="6" placeholder="• • • • • •"
                    class="w-full text-center font-mono font-bold text-2xl tracking-[0.4em] py-3 px-4 rounded-xl border border-gray-300 focus:border-gold focus:ring-2 focus:ring-gold/20 outline-none transition-all shadow-inner text-maroon" />
            </div>

            <!-- Timer & Resend -->
            <div class="flex items-center justify-between text-xs text-gray-500 mb-6 px-1">
                <span id="modalOtpTimerText" class="font-medium"></span>
                <button type="button" id="btnModalResendOtp" onclick="sendOtpFromModal()"
                    class="text-maroon font-bold hover:underline hidden">Resend OTP</button>
            </div>

            <!-- Buttons -->
            <div class="space-y-3">
                <button type="button" id="btnModalVerifyOtp" onclick="verifyOtpFromModal()"
                    class="w-full py-3.5 bg-gradient-to-r from-maroon to-[#b5193a] text-white font-bold text-sm rounded-xl hover:from-[#b5193a] hover:to-maroon transition-all shadow-lg flex items-center justify-center gap-2">
                    <span id="btnModalVerifyText">Verify OTP & Continue</span>
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M14 5l7 7m0 0l-7 7m7-7H3" />
                    </svg>
                </button>
            </div>
        </div>
    </div>
@endsection

@section('scripts')
    <script src="https://cdn.jsdelivr.net/npm/jquery@3.7.1/dist/jquery.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

    <script>
        let currentStep = 1;
        const TOTAL_STEPS = 5;
        const LABELS = ['Account & OTP', 'Basic Profile', 'Education & Location', 'Family & Lifestyle',
            'Preferences & Photo'
        ];

        function buildProgress() {
            const track = document.getElementById('stepTrack');
            if (!track) return;
            track.innerHTML = '';

            const bgLine = document.createElement('div');
            bgLine.className = 'absolute top-[22px] left-[5%] right-[5%] h-[2px] bg-gold/20 z-0';

            const activeLine = document.createElement('div');
            activeLine.className =
                'absolute top-[22px] left-[5%] h-[2px] bg-gold z-0 transition-all duration-400 ease-in-out';
            activeLine.style.width = ((currentStep - 1) / (TOTAL_STEPS - 1) * 90) + '%';

            track.appendChild(bgLine);
            track.appendChild(activeLine);

            const stepsContainer = document.createElement('div');
            stepsContainer.className = 'relative z-10 flex justify-between w-full';

            for (let i = 1; i <= TOTAL_STEPS; i++) {
                const stepWrap = document.createElement('div');
                stepWrap.className = 'flex flex-col items-center';

                const dot = document.createElement('div');
                if (i < currentStep) {
                    dot.className = 'step-dot done';
                    dot.textContent = '✓';
                    dot.title = `Click to go back to Step ${i}: ${LABELS[i-1]}`;
                    dot.onclick = () => jumpToStep(i);
                } else if (i === currentStep) {
                    dot.className = 'step-dot active';
                    dot.textContent = i;
                } else {
                    dot.className = 'step-dot opacity-60 cursor-not-allowed';
                    dot.textContent = i;
                }

                const lbl = document.createElement('div');
                lbl.className = 'text-[11px] mt-1 font-semibold text-center ' + (i === currentStep ? 'text-maroon' : i <
                    currentStep ? 'text-gold cursor-pointer' : 'text-gray-400');
                lbl.textContent = LABELS[i - 1];
                if (i < currentStep) {
                    lbl.onclick = () => jumpToStep(i);
                }

                stepWrap.appendChild(dot);
                stepWrap.appendChild(lbl);
                stepsContainer.appendChild(stepWrap);
            }
            track.appendChild(stepsContainer);
        }

        function showStep(n) {
            for (let i = 1; i <= TOTAL_STEPS; i++) {
                const el = document.getElementById('step' + i);
                if (el) el.classList.add('hidden');
            }
            const el = document.getElementById('step' + n);
            if (el) {
                el.classList.remove('hidden');
                void el.offsetWidth;
                el.classList.add('step-panel');
            }
            currentStep = n;
            buildProgress();

            if (window.jQuery && $.fn.select2) {
                setTimeout(function() {
                    $('.select2-searchable').each(function() {
                        if (!$(this).data('select2')) {
                            var ph = $(this).attr('data-placeholder') || 'Select Option';
                            $(this).select2({
                                placeholder: ph,
                                allowClear: true,
                                width: '100%'
                            });
                        }
                    });
                }, 50);
            }
            window.scrollTo({
                top: 0,
                behavior: 'smooth'
            });
        }

        function jumpToStep(n) {
            if (n < currentStep) {
                showStep(n);
            }
        }

        function val(id) {
            return (document.getElementById(id)?.value || '').trim();
        }

        function show(id) {
            document.getElementById(id)?.classList.remove('hidden');
        }

        function hide(id) {
            document.getElementById(id)?.classList.add('hidden');
        }

        /* ── Modal OTP Helper Functions ── */
        let modalOtpTimer = null;

        function openOtpModal() {
            const phone = val('mobile');
            document.getElementById('modalPhoneDisplay').textContent = '+91 ' + phone;
            document.getElementById('modal_otp_code').value = '';
            hideModalOtpAlert();
            show('otpModal');
            setTimeout(() => {
                document.getElementById('modal_otp_code')?.focus();
            }, 100);
        }

        function closeOtpModal() {
            hide('otpModal');
            if (modalOtpTimer) clearInterval(modalOtpTimer);
        }

        function showModalOtpAlert(message, type = 'success') {
            const box = document.getElementById('modalOtpAlert');
            if (!box) return;
            box.classList.remove('hidden', 'bg-red-50', 'text-red-700', 'border-red-200', 'bg-emerald-50',
                'text-emerald-800', 'border-emerald-200');
            if (type === 'error') {
                box.classList.add('bg-red-50', 'text-red-700', 'border', 'border-red-200');
            } else {
                box.classList.add('bg-emerald-50', 'text-emerald-800', 'border', 'border-emerald-200');
            }
            box.innerHTML = message;
        }

        function hideModalOtpAlert() {
            const box = document.getElementById('modalOtpAlert');
            if (box) box.classList.add('hidden');
        }

        function startModalOtpCountdown(seconds = 60) {
            if (modalOtpTimer) clearInterval(modalOtpTimer);
            const timerText = document.getElementById('modalOtpTimerText');
            const resendBtn = document.getElementById('btnModalResendOtp');
            if (!timerText || !resendBtn) return;

            resendBtn.classList.add('hidden');
            let remaining = seconds;
            timerText.textContent = `Resend OTP available in ${remaining}s`;

            modalOtpTimer = setInterval(() => {
                remaining--;
                if (remaining <= 0) {
                    clearInterval(modalOtpTimer);
                    timerText.textContent = '';
                    resendBtn.classList.remove('hidden');
                } else {
                    timerText.textContent = `Resend OTP available in ${remaining}s`;
                }
            }, 1000);
        }

        async function sendOtpFromModal() {
            const phone = val('mobile');
            hideModalOtpAlert();

            if (!/^\d{10}$/.test(phone)) {
                showModalOtpAlert('Invalid 10-digit mobile number.', 'error');
                return;
            }

            const resendBtn = document.getElementById('btnModalResendOtp');
            if (resendBtn) resendBtn.classList.add('hidden');

            try {
                const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
                const res = await fetch('{{ route('register.send-otp') }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken || ''
                    },
                    body: JSON.stringify({
                        phone
                    })
                });
                const data = await res.json();

                if (res.ok && data.success) {
                    showModalOtpAlert(data.message || 'OTP sent successfully to +91 ' + phone, 'success');
                    startModalOtpCountdown(60);
                } else {
                    showModalOtpAlert(data.message || 'Failed to send OTP. Please try again.', 'error');
                }
            } catch (err) {
                showModalOtpAlert('Network error while sending OTP. Please try again.', 'error');
            }
        }

        async function verifyOtpFromModal() {
            const phone = val('mobile');
            const otp = (document.getElementById('modal_otp_code')?.value || '').trim();
            hideModalOtpAlert();

            if (!/^\d{6}$/.test(otp)) {
                showModalOtpAlert('Please enter valid 6-digit OTP code.', 'error');
                return;
            }

            const btnVerify = document.getElementById('btnModalVerifyOtp');
            const btnVerifyText = document.getElementById('btnModalVerifyText');
            if (btnVerify) btnVerify.disabled = true;
            if (btnVerifyText) btnVerifyText.textContent = 'Verifying...';

            try {
                const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
                const res = await fetch('{{ route('register.verify-otp') }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken || ''
                    },
                    body: JSON.stringify({
                        phone,
                        otp
                    })
                });
                const data = await res.json();

                if (res.ok && data.success) {
                    showModalOtpAlert('Mobile number verified successfully! 🎉', 'success');
                    show('otpVerifiedBadge');
                    hide('otpInputGroup');
                    hide('btnSendOtp');
                    show('btnChangeMobile');
                    const mobileInput = document.getElementById('mobile');
                    if (mobileInput) mobileInput.readOnly = true;

                    setTimeout(() => {
                        closeOtpModal();
                        showStep(2);
                    }, 700);
                } else {
                    showModalOtpAlert(data.message || 'Verification failed. Please enter correct OTP.', 'error');
                }
            } catch (err) {
                showModalOtpAlert('Network error while verifying OTP. Please try again.', 'error');
            } finally {
                if (btnVerify) btnVerify.disabled = false;
                if (btnVerifyText) btnVerifyText.textContent = 'Verify OTP & Continue';
            }
        }

        /* ── Inline OTP Functions ── */
        let otpTimer = null;

        function showOtpAlert(message, type = 'success') {
            const box = document.getElementById('otpAlert');
            if (!box) return;
            box.classList.remove('hidden', 'bg-red-50', 'text-red-700', 'border-red-200', 'bg-emerald-50',
                'text-emerald-800', 'border-emerald-200');
            if (type === 'error') {
                box.classList.add('bg-red-50', 'text-red-700', 'border', 'border-red-200');
            } else {
                box.classList.add('bg-emerald-50', 'text-emerald-800', 'border', 'border-emerald-200');
            }
            box.innerHTML = message;
        }

        function startOtpCountdown(seconds = 60) {
            if (otpTimer) clearInterval(otpTimer);
            const timerText = document.getElementById('otpTimerText');
            const resendBtn = document.getElementById('btnResendOtp');
            if (!timerText || !resendBtn) return;

            resendBtn.classList.add('hidden');
            let remaining = seconds;
            timerText.textContent = `Resend OTP available in ${remaining}s`;

            otpTimer = setInterval(() => {
                remaining--;
                if (remaining <= 0) {
                    clearInterval(otpTimer);
                    timerText.textContent = '';
                    resendBtn.classList.remove('hidden');
                } else {
                    timerText.textContent = `Resend OTP available in ${remaining}s`;
                }
            }, 1000);
        }

        async function sendOtpAction() {
            const mobileInput = document.getElementById('mobile');
            const phone = (mobileInput?.value || '').trim();
            hide('err_mobile');

            if (!/^\d{10}$/.test(phone)) {
                const errMobile = document.getElementById('err_mobile');
                if (errMobile) {
                    errMobile.textContent = 'Please enter a valid 10-digit mobile number.';
                    show('err_mobile');
                }
                return false;
            }

            const btnSend = document.getElementById('btnSendOtp');
            const btnSendText = document.getElementById('btnSendOtpText');
            const originalText = btnSendText ? btnSendText.textContent : 'Send OTP';

            if (btnSend) btnSend.disabled = true;
            if (btnSendText) btnSendText.textContent = 'Sending OTP...';

            try {
                const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
                const res = await fetch('{{ route('register.send-otp') }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken || ''
                    },
                    body: JSON.stringify({
                        phone
                    })
                });
                const data = await res.json();

                if (res.ok && data.success) {
                    hide('err_mobile');
                    openOtpModal();
                    showModalOtpAlert(data.message || 'OTP sent successfully to +91 ' + phone, 'success');
                    startModalOtpCountdown(60);
                    return true;
                } else {
                    // Mobile already registered or duplicate error -> DO NOT OPEN POPUP!
                    const errMobile = document.getElementById('err_mobile');
                    if (errMobile) {
                        errMobile.textContent = data.message ||
                            'This mobile number is already registered. Please login.';
                        show('err_mobile');
                    }
                    return false;
                }
            } catch (err) {
                console.error('Error sending OTP:', err);
                const errMobile = document.getElementById('err_mobile');
                if (errMobile) {
                    errMobile.textContent = 'Network error while sending OTP. Please try again.';
                    show('err_mobile');
                }
                return false;
            } finally {
                if (btnSend) btnSend.disabled = false;
                if (btnSendText) btnSendText.textContent = originalText;
            }
        }

        async function verifyOtpAction() {
            verifyOtpFromModal();
        }

        function changeMobileAction() {
            const mobileInput = document.getElementById('mobile');
            if (mobileInput) {
                mobileInput.readOnly = false;
                mobileInput.focus();
            }
            hide('otpInputGroup');
            hide('otpVerifiedBadge');
            hide('btnChangeMobile');
            show('btnSendOtp');
            const box = document.getElementById('otpAlert');
            if (box) box.classList.add('hidden');
        }

        /* ── Password Helpers ── */
        function togglePasswordVisibility(inputId, btnId) {
            const input = document.getElementById(inputId);
            const btn = document.getElementById(btnId);
            if (!input || !btn) return;
            if (input.type === 'password') {
                input.type = 'text';
                btn.innerHTML =
                    `<svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858-5.908a10.025 10.025 0 013.98.837c4.478 0 8.268 2.943 9.542 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21M3 3l18 18"/></svg>`;
            } else {
                input.type = 'password';
                btn.innerHTML =
                    `<svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>`;
            }
        }

        function checkPasswordStrength(pwd) {
            const fill = document.getElementById('strengthFill');
            const label = document.getElementById('strengthLabel');
            if (!fill || !label) return;
            let score = 0;
            if (pwd.length >= 8) score++;
            if (/[A-Z]/.test(pwd)) score++;
            if (/[0-9]/.test(pwd)) score++;
            if (/[^A-Za-z0-9]/.test(pwd)) score++;
            const levels = [{
                    w: '0%',
                    color: '#e8e0d4',
                    text: ''
                },
                {
                    w: '25%',
                    color: '#e74c3c',
                    text: 'Weak'
                },
                {
                    w: '50%',
                    color: '#e67e22',
                    text: 'Fair'
                },
                {
                    w: '75%',
                    color: '#f1c40f',
                    text: 'Good'
                },
                {
                    w: '100%',
                    color: '#27ae60',
                    text: 'Strong'
                },
            ];
            const lv = levels[score];
            fill.style.width = lv.w;
            fill.style.background = lv.color;
            label.textContent = lv.text;
            label.style.color = lv.color;
        }

        /* ── Smart Profile For Logic ── */
        function onProfileForChange() {
            const profileFor = val('profile_for');
            const genderSelect = document.getElementById('gender');
            if (!genderSelect) return;

            if (profileFor === 'son') {
                genderSelect.value = 'male';
                if (window.jQuery && $.fn.select2) $('#gender').trigger('change.select2');
            } else if (profileFor === 'daughter') {
                genderSelect.value = 'female';
                if (window.jQuery && $.fn.select2) $('#gender').trigger('change.select2');
            } else if (profileFor === 'brother' && !genderSelect.value) {
                genderSelect.value = 'male';
                if (window.jQuery && $.fn.select2) $('#gender').trigger('change.select2');
            } else if (profileFor === 'sister' && !genderSelect.value) {
                genderSelect.value = 'female';
                if (window.jQuery && $.fn.select2) $('#gender').trigger('change.select2');
            }
        }

        /* ── Live Age Calculator ── */
        function calculateLiveAge(dobVal) {
            const badge = document.getElementById('ageBadge');
            if (!badge) return;

            if (!dobVal) {
                badge.classList.add('hidden');
                return;
            }
            const dob = new Date(dobVal);
            const today = new Date();
            let age = today.getFullYear() - dob.getFullYear();
            const m = today.getMonth() - dob.getMonth();
            if (m < 0 || (m === 0 && today.getDate() < dob.getDate())) {
                age--;
            }

            if (isNaN(age) || age < 0) {
                badge.classList.add('hidden');
                return;
            }

            if (age < 18) {
                badge.textContent = `Age: ${age} Yrs (Under 18)`;
                badge.classList.remove('hidden', 'bg-emerald-100', 'text-emerald-800');
                badge.classList.add('bg-red-100', 'text-red-700');
            } else {
                badge.textContent = `Age: ${age} Years`;
                badge.classList.remove('hidden', 'bg-red-100', 'text-red-700');
                badge.classList.add('bg-emerald-100', 'text-emerald-800');
            }
        }

        /* ── Sibling Validation ── */
        function validateSiblings() {
            const brothers = parseInt(val('brothers_count') || '0', 10);
            const marriedBrothers = parseInt(val('married_brothers') || '0', 10);
            const sisters = parseInt(val('sisters_count') || '0', 10);
            const marriedSisters = parseInt(val('married_sisters') || '0', 10);
            const errBox = document.getElementById('err_siblings');
            if (!errBox) return true;

            let errors = [];
            if (marriedBrothers > brothers) {
                errors.push('Married brothers cannot exceed total brothers.');
            }
            if (marriedSisters > sisters) {
                errors.push('Married sisters cannot exceed total sisters.');
            }

            if (errors.length > 0) {
                errBox.textContent = errors.join(' ');
                errBox.classList.remove('hidden');
                return false;
            } else {
                errBox.classList.add('hidden');
                return true;
            }
        }

        /* ── Character Count Helper ── */
        function updateCharCount(inputId, labelId) {
            const input = document.getElementById(inputId);
            const label = document.getElementById(labelId);
            if (input && label) {
                label.textContent = `${input.value.length} / ${input.maxLength || 500}`;
            }
        }

        /* ── Step Validation Functions ── */
        function validateStep1Credentials() {
            hide('err_mobile');
            hide('err_email');
            let ok = true;

            if (!/^\d{10}$/.test(val('mobile'))) {
                const errMobile = document.getElementById('err_mobile');
                if (errMobile) {
                    errMobile.textContent = 'Please enter a valid 10-digit mobile number.';
                    show('err_mobile');
                }
                ok = false;
            }
            if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(val('email'))) {
                show('err_email');
                ok = false;
            }

            return ok;
        }

        async function validateStep1() {
            if (!validateStep1Credentials()) return false;

            const isVerified = document.getElementById('otpVerifiedBadge') && !document.getElementById(
                'otpVerifiedBadge').classList.contains('hidden');
            const isSessionVerified = "{{ (session('reg_mobile_verified') || request('verified')) ? '1' : '0' }}" === '1' || val('mobile') ===
                "{{ session('reg_verified_phone') ?? request('phone') }}";

            if (!isVerified && !isSessionVerified) {
                const ok = await sendOtpAction();
                return false;
            }

            return true;
        }

        function validateStep2() {
            hide('err_profile_for');
            hide('err_fullName');
            hide('err_gender');
            hide('err_dob');
            hide('err_marital_status');
            hide('err_religion');
            let ok = true;
            if (!val('profile_for')) {
                show('err_profile_for');
                ok = false;
            }
            if (!val('fullName')) {
                show('err_fullName');
                ok = false;
            }
            if (!val('gender')) {
                show('err_gender');
                ok = false;
            }
            if (!val('dob')) {
                document.getElementById('err_dob').textContent = 'Please select date of birth.';
                show('err_dob');
                ok = false;
            } else {
                const selectedDob = new Date(val('dob'));
                const today = new Date();
                const cutoff = new Date(today.getFullYear() - 18, today.getMonth(), today.getDate());
                if (selectedDob > cutoff) {
                    document.getElementById('err_dob').textContent = 'Must be at least 18 years old to register.';
                    show('err_dob');
                    ok = false;
                }
            }
            if (!val('marital_status')) {
                show('err_marital_status');
                ok = false;
            }
            if (!val('religion')) {
                show('err_religion');
                ok = false;
            }
            return ok;
        }

        function validateStep3() {
            hide('err_education');
            hide('err_occupation');
            hide('err_country');
            hide('err_state');
            hide('err_city');
            let ok = true;
            if (!val('education')) {
                show('err_education');
                ok = false;
            }
            if (!val('occupation')) {
                show('err_occupation');
                ok = false;
            }
            if (!val('country')) {
                show('err_country');
                ok = false;
            }
            if (!val('state')) {
                show('err_state');
                ok = false;
            }

            const cityVal = (document.getElementById('citySelect')?.value === 'Other') ?
                val('cityInput') :
                val('citySelect');
            if (!cityVal) {
                show('err_city');
                ok = false;
            }
            return ok;
        }

        function validateStep4() {
            return validateSiblings();
        }

        function validateStep5() {
            hide('err_pref_age');
            hide('err_terms');
            let ok = true;
            const minAge = parseInt(val('pref_age_min') || '18', 10);
            const maxAge = parseInt(val('pref_age_max') || '80', 10);
            if (minAge > maxAge) {
                show('err_pref_age');
                ok = false;
            }

            if (!document.getElementById('terms')?.checked) {
                show('err_terms');
                ok = false;
            }
            return ok;
        }

        async function nextStep(from) {
            if (from === 1) {
                if (!validateStep1Credentials()) return;

                const isVerified = document.getElementById('otpVerifiedBadge') && !document.getElementById(
                    'otpVerifiedBadge').classList.contains('hidden');
                const isSessionVerified = "{{ session('reg_mobile_verified') ? '1' : '0' }}" === '1' || val(
                    'mobile') === "{{ session('reg_verified_phone') }}";

                if (!isVerified && !isSessionVerified) {
                    await sendOtpAction();
                    return;
                }

                showStep(2);
                return;
            }

            const v = {
                2: validateStep2,
                3: validateStep3,
                4: validateStep4
            };
            if (v[from] && !v[from]()) return;
            showStep(from + 1);
        }

        function prevStep(from) {
            showStep(from - 1);
        }

        function submitForm() {
            if (!validateStep5()) return;
            const btn = document.getElementById('submitBtn');
            btn.disabled = true;
            btn.innerHTML = 'Creating Profile…';
            document.getElementById('registerForm').submit();
        }

        /* ── Photo Preview & Drag-and-Drop ── */
        function previewPhoto(e) {
            const file = e.target?.files?.[0] || e.dataTransfer?.files?.[0];
            hide('err_photo');
            if (!file) return;

            if (!['image/jpeg', 'image/png', 'image/webp'].includes(file.type)) {
                show('err_photo');
                document.getElementById('photoInput').value = '';
                return;
            }
            if (file.size > 5 * 1024 * 1024) { // 5MB
                show('err_photo');
                document.getElementById('photoInput').value = '';
                return;
            }

            const reader = new FileReader();
            reader.onload = ev => {
                const img = document.getElementById('previewImg');
                img.src = ev.target.result;
                show('previewContainer');
                hide('uploadPlaceholder');
            };
            reader.readAsDataURL(file);
        }

        function clearPhoto() {
            document.getElementById('photoInput').value = '';
            document.getElementById('previewImg').src = '';
            hide('previewContainer');
            show('uploadPlaceholder');
            hide('err_photo');
        }

        /* ── Location Cascades with Spinners & Loading States ── */
        async function onCountryChange() {
            const country = document.getElementById('country')?.value;
            const stateSelect = document.getElementById('state');
            const stateSpinner = document.getElementById('stateSpinner');
            if (!stateSelect) return;

            const selectedState = stateSelect.getAttribute('data-selected') || stateSelect.value ||
                "{{ old('state') }}";
            stateSelect.disabled = true;
            stateSelect.innerHTML = '<option value="">Loading States...</option>';
            if (stateSpinner) stateSpinner.classList.remove('hidden');

            if (!country) {
                stateSelect.innerHTML = '<option value="">Select Country First</option>';
                stateSelect.disabled = true;
                if (stateSpinner) stateSpinner.classList.add('hidden');
                await onStateChange();
                if (window.jQuery && $.fn.select2) {
                    $('#state').trigger('change.select2');
                }
                return;
            }

            try {
                const res = await fetch(`/locations/states/${encodeURIComponent(country)}`);
                const data = await res.json();
                stateSelect.innerHTML = '<option value="">Select State</option>';
                let matchFound = false;

                if (data.success && data.data && data.data.length > 0) {
                    data.data.forEach(st => {
                        const opt = document.createElement('option');
                        opt.value = st.name;
                        opt.textContent = st.name;
                        if (selectedState && selectedState.toLowerCase() === st.name.toLowerCase()) {
                            opt.selected = true;
                            matchFound = true;
                        }
                        stateSelect.appendChild(opt);
                    });
                }
                const otherOpt = document.createElement('option');
                otherOpt.value = 'Other';
                otherOpt.textContent = 'Other';
                if (selectedState && (selectedState === 'Other' || (!matchFound && selectedState !== ''))) {
                    otherOpt.selected = true;
                }
                stateSelect.appendChild(otherOpt);
            } catch (err) {
                console.error("Error fetching states:", err);
                stateSelect.innerHTML = '<option value="">Select State</option>';
                const otherOpt = document.createElement('option');
                otherOpt.value = 'Other';
                otherOpt.textContent = 'Other';
                stateSelect.appendChild(otherOpt);
            } finally {
                stateSelect.disabled = false;
                if (stateSpinner) stateSpinner.classList.add('hidden');
            }

            if (window.jQuery && $.fn.select2) {
                $('#state').trigger('change.select2');
            }
            await onStateChange();
        }

        async function onStateChange() {
            const state = document.getElementById('state')?.value;
            const citySelect = document.getElementById('citySelect');
            const citySpinner = document.getElementById('citySpinner');
            if (!citySelect) return;

            const selectedCity = citySelect.getAttribute('data-selected') || citySelect.value ||
            "{{ old('city') }}";
            citySelect.disabled = true;
            citySelect.innerHTML = '<option value="">Loading Cities...</option>';
            if (citySpinner) citySpinner.classList.remove('hidden');

            if (!state) {
                citySelect.innerHTML = '<option value="">Select State First</option>';
                citySelect.disabled = true;
                if (citySpinner) citySpinner.classList.add('hidden');
                onCityChange();
                if (window.jQuery && $.fn.select2) {
                    $('#citySelect').trigger('change.select2');
                }
                return;
            }

            try {
                const res = await fetch(`/locations/cities/${encodeURIComponent(state)}`);
                const data = await res.json();
                citySelect.innerHTML = '<option value="">Select City</option>';
                const seenCities = new Set();
                let matchFound = false;

                if (data.success && data.data && data.data.length > 0) {
                    data.data.forEach(c => {
                        const cityName = (c.name || '').trim();
                        if (cityName && !seenCities.has(cityName.toLowerCase())) {
                            seenCities.add(cityName.toLowerCase());
                            const opt = document.createElement('option');
                            opt.value = cityName;
                            opt.textContent = cityName;
                            if (selectedCity && selectedCity.toLowerCase() === cityName.toLowerCase()) {
                                opt.selected = true;
                                matchFound = true;
                            }
                            citySelect.appendChild(opt);
                        }
                    });
                }
                const otherOpt = document.createElement('option');
                otherOpt.value = 'Other';
                otherOpt.textContent = 'Other';
                if (selectedCity && (selectedCity === 'Other' || (!matchFound && selectedCity !== ''))) {
                    otherOpt.selected = true;
                }
                citySelect.appendChild(otherOpt);
            } catch (err) {
                console.error("Error fetching cities:", err);
                citySelect.innerHTML = '<option value="">Select City</option>';
                const otherOpt = document.createElement('option');
                otherOpt.value = 'Other';
                otherOpt.textContent = 'Other';
                citySelect.appendChild(otherOpt);
            } finally {
                citySelect.disabled = false;
                if (citySpinner) citySpinner.classList.add('hidden');
            }

            if (window.jQuery && $.fn.select2) {
                $('#citySelect').trigger('change.select2');
            }
            onCityChange();
        }

        function onCityChange() {
            const citySelect = document.getElementById('citySelect');
            const cityInput = document.getElementById('cityInput');
            if (citySelect.value === 'Other') {
                cityInput.classList.remove('hidden');
                cityInput.name = 'city';
                citySelect.name = 'city_select';
            } else {
                cityInput.classList.add('hidden');
                cityInput.name = 'city_custom';
                citySelect.name = 'city';
            }
        }

        const allCommunitiesData = @json($communities->map(fn($c) => ['id' => $c->id, 'name' => $c->name, 'religion' => $c->religion ? $c->religion->name : '']));

        function updateCommunities() {
            const religionSelect = document.getElementById('religion');
            const communitySelect = document.getElementById('communitySelect');
            if (!religionSelect || !communitySelect) return;

            const selectedReligion = religionSelect.value;
            const selectedCommunityId = communitySelect.getAttribute('data-selected') || "{{ old('community_id') }}";

            communitySelect.innerHTML = '';

            if (!selectedReligion) {
                const opt = document.createElement('option');
                opt.value = '';
                opt.textContent = 'Select Religion First';
                communitySelect.appendChild(opt);
                if (window.jQuery && $.fn.select2) {
                    $('#communitySelect').trigger('change.select2');
                }
                return;
            }

            const defaultOpt = document.createElement('option');
            defaultOpt.value = '';
            defaultOpt.textContent = 'Select Community';
            communitySelect.appendChild(defaultOpt);

            const filtered = allCommunitiesData.filter(c => c.religion && c.religion.toLowerCase() === selectedReligion
                .toLowerCase());

            if (filtered.length > 0) {
                filtered.forEach(c => {
                    const opt = document.createElement('option');
                    opt.value = c.id;
                    opt.textContent = c.name;
                    if (String(c.id) === String(selectedCommunityId)) {
                        opt.selected = true;
                    }
                    communitySelect.appendChild(opt);
                });
            } else {
                const otherOpt = document.createElement('option');
                otherOpt.value = '';
                otherOpt.textContent = 'Other / Not Specified';
                communitySelect.appendChild(otherOpt);
            }

            if (window.jQuery && $.fn.select2) {
                $('#communitySelect').trigger('change.select2');
            }
        }

        function updatePrefCommunities() {
            const prefRel = $('#pref_religion').val() || [];
            const prefCommSelect = document.getElementById('pref_community_ids');
            if (!prefCommSelect) return;

            const oldSelected = $(prefCommSelect).val() || [];
            prefCommSelect.innerHTML = '';

            let filtered = allCommunitiesData;
            if (prefRel.length > 0) {
                const lowerRels = prefRel.map(r => r.toLowerCase());
                filtered = allCommunitiesData.filter(c => c.religion && lowerRels.includes(c.religion.toLowerCase()));
            }

            filtered.forEach(c => {
                const opt = document.createElement('option');
                opt.value = c.id;
                opt.textContent = `${c.name} (${c.religion || 'General'})`;
                if (oldSelected.includes(String(c.id))) {
                    opt.selected = true;
                }
                prefCommSelect.appendChild(opt);
            });

            if (window.jQuery && $.fn.select2) {
                $('#pref_community_ids').trigger('change.select2');
            }
        }

        @php
            $eduFieldsJson = isset($educationFields) && count($educationFields) > 0 ? $educationFields->map(fn($ef) => ['id' => $ef->id, 'name' => $ef->name, 'qualification' => $ef->qualification ? $ef->qualification->name : '']) : \App\Models\EducationField::with('qualification')->where('is_active', true)->orderBy('sort_order')->orderBy('name')->get()->map(fn($ef) => ['id' => $ef->id, 'name' => $ef->name, 'qualification' => $ef->qualification ? $ef->qualification->name : '']);
        @endphp
        const allEducationFieldsData = @json($eduFieldsJson);

        function updateEducationStreams() {
            const eduSelect = document.getElementById('education');
            const streamSelect = document.getElementById('educationStreamSelect');
            if (!eduSelect || !streamSelect) return;

            const selectedEdu = eduSelect.value;
            const oldFieldValue = streamSelect.getAttribute('data-selected') || "{{ old('education_field') }}";

            streamSelect.innerHTML = '';

            if (!selectedEdu) {
                const opt = document.createElement('option');
                opt.value = '';
                opt.textContent = 'Select Highest Education First';
                streamSelect.appendChild(opt);
                if (window.jQuery && $.fn.select2) {
                    $('#educationStreamSelect').trigger('change.select2');
                }
                onEducationStreamChange();
                return;
            }

            const defaultOpt = document.createElement('option');
            defaultOpt.value = '';
            defaultOpt.textContent = 'Select Education Stream / Field';
            streamSelect.appendChild(defaultOpt);

            let matchedFields = allEducationFieldsData.filter(ef => ef.qualification && ef.qualification.toLowerCase() ===
                selectedEdu.toLowerCase());

            if (matchedFields.length === 0) {
                matchedFields = allEducationFieldsData.filter(ef => ef.qualification && (
                    selectedEdu.toLowerCase().includes(ef.qualification.toLowerCase()) ||
                    ef.qualification.toLowerCase().includes(selectedEdu.toLowerCase())
                ));
            }

            if (matchedFields.length === 0) {
                matchedFields = allEducationFieldsData;
            }

            let matchFound = false;
            const seenStreams = new Set();

            matchedFields.forEach(ef => {
                const streamName = ef.name.trim();
                if (streamName && !seenStreams.has(streamName.toLowerCase())) {
                    seenStreams.add(streamName.toLowerCase());
                    const opt = document.createElement('option');
                    opt.value = streamName;
                    opt.textContent = streamName;
                    if (oldFieldValue && (oldFieldValue === streamName || oldFieldValue === String(ef.id))) {
                        opt.selected = true;
                        matchFound = true;
                    }
                    streamSelect.appendChild(opt);
                }
            });

            const otherOpt = document.createElement('option');
            otherOpt.value = 'Other';
            otherOpt.textContent = 'Other Stream';
            if (oldFieldValue && (!matchFound && oldFieldValue !== '' && oldFieldValue !== 'Other')) {
                otherOpt.selected = true;
                const customInput = document.getElementById('educationFieldCustom');
                if (customInput) customInput.value = oldFieldValue;
            } else if (oldFieldValue === 'Other') {
                otherOpt.selected = true;
            }
            streamSelect.appendChild(otherOpt);

            if (window.jQuery && $.fn.select2) {
                $('#educationStreamSelect').trigger('change.select2');
            }
            onEducationStreamChange();
        }

        function onEducationStreamChange() {
            const streamSelect = document.getElementById('educationStreamSelect');
            const customInput = document.getElementById('educationFieldCustom');
            if (!streamSelect || !customInput) return;

            if (streamSelect.value === 'Other') {
                customInput.classList.remove('hidden');
                customInput.name = 'education_field';
                streamSelect.name = 'education_field_select';
            } else {
                customInput.classList.add('hidden');
                customInput.name = 'education_field_custom';
                streamSelect.name = 'education_field';
            }
        }

        /* ── Drag & Drop Event Listeners for Upload Zone ── */
        document.addEventListener('DOMContentLoaded', function() {
            const dropZone = document.getElementById('uploadZone');
            if (dropZone) {
                ['dragenter', 'dragover'].forEach(eventName => {
                    dropZone.addEventListener(eventName, e => {
                        e.preventDefault();
                        e.stopPropagation();
                        dropZone.classList.add('border-gold', 'bg-gold/10');
                    }, false);
                });
                ['dragleave', 'drop'].forEach(eventName => {
                    dropZone.addEventListener(eventName, e => {
                        e.preventDefault();
                        e.stopPropagation();
                        dropZone.classList.remove('border-gold', 'bg-gold/10');
                    }, false);
                });
                dropZone.addEventListener('drop', e => {
                    const dt = e.dataTransfer;
                    const files = dt.files;
                    if (files && files.length > 0) {
                        const input = document.getElementById('photoInput');
                        if (input) {
                            input.files = files;
                            previewPhoto({
                                target: input
                            });
                        }
                    }
                });
            }
        });

        $(document).ready(function() {
            // Initialize Select2 on all .select2-searchable elements
            $('.select2-searchable').each(function() {
                var ph = $(this).attr('data-placeholder') || 'Select Option';
                $(this).select2({
                    placeholder: ph,
                    allowClear: true,
                    width: '100%'
                });
            });

            // Bind change events to sync Select2 with dependent dropdowns
            $('#religion').on('change', function() {
                document.getElementById('communitySelect')?.removeAttribute('data-selected');
                updateCommunities();
            });

            $('#education').on('change', function() {
                document.getElementById('educationStreamSelect')?.removeAttribute('data-selected');
                updateEducationStreams();
            });

            $('#educationStreamSelect').on('change', function() {
                onEducationStreamChange();
            });

            $('#country').on('change', function() {
                onCountryChange();
            });

            $('#state').on('change', function() {
                onStateChange();
            });

            $('#citySelect').on('change', function() {
                onCityChange();
            });

            $('#btnSendOtp, #btnResendOtp').on('click', function(e) {
                e.preventDefault();
                sendOtpAction();
            });

            $('#btnVerifyOtp').on('click', function(e) {
                e.preventDefault();
                verifyOtpAction();
            });

            $('#btnChangeMobile').on('click', function(e) {
                e.preventDefault();
                changeMobileAction();
            });

            /* Live Age Trigger on Page Load if DOB set */
            if (val('dob')) {
                calculateLiveAge(val('dob'));
            }

            updatePrefCommunities();
        });

        buildProgress();
        @if ($errors->any())
            @if (
                $errors->hasAny([
                    'pref_age_min',
                    'pref_age_max',
                    'pref_height_min',
                    'pref_height_max',
                    'pref_marital_status',
                    'pref_religion',
                    'pref_mother_tongue',
                    'pref_education',
                    'pref_occupation',
                    'pref_industry',
                    'pref_diet',
                    'pref_smoking',
                    'pref_drinking',
                    'pref_family_type',
                    'pref_family_values',
                    'photo',
                    'terms',
                ]))
                showStep(5);
            @elseif (
                $errors->hasAny([
                    'family_type',
                    'family_values',
                    'family_status',
                    'father_occupation',
                    'mother_occupation',
                    'brothers_count',
                    'married_brothers',
                    'sisters_count',
                    'married_sisters',
                    'native_place',
                    'family_location',
                    'smoking',
                    'drinking',
                    'hobbies',
                    'about',
                    'rashi',
                    'gotra',
                ]))
                showStep(4);
            @elseif (
                $errors->hasAny([
                    'education',
                    'education_field',
                    'college',
                    'occupation',
                    'work_status',
                    'work_experience',
                    'company',
                    'income',
                    'country',
                    'state',
                    'city',
                ]))
                showStep(3);
            @elseif (
                $errors->hasAny([
                    'profile_for',
                    'name',
                    'gender',
                    'dob',
                    'marital_status',
                    'religion',
                    'community_id',
                    'mother_tongue',
                    'height',
                    'weight',
                    'body_type',
                    'diet',
                ]))
                showStep(2);
            @else
                showStep(1);
            @endif
        @else
            showStep(1);
        @endif
        onCountryChange();
        updateCommunities();
        updateEducationStreams();
    </script>
@endsection
