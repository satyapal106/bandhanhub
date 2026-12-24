@extends('layouts.app')

@section('title', 'Forgot Password - BandhanHub Account Recovery')
@section('meta_description', 'Reset your BandhanHub account password quickly and securely using your registered email address or mobile number.')
@section('meta_keywords', 'BandhanHub forgot password, account recovery, reset matrimony password')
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
    <!-- Forgot Password Container -->
    <section class="pt-20 lg:pt-24 pb-8 lg:pb-12 px-4 sm:px-6 lg:px-8 max-w-6xl mx-auto min-h-[calc(100vh-80px)] flex items-center justify-center">
        <div class="w-full bg-white border border-gray-200 overflow-hidden grid grid-cols-1 lg:grid-cols-12 min-h-[480px] lg:min-h-[520px]">
            
            <!-- ===== LEFT PANEL: Dulha Dulhan Wedding Couple Photo ===== -->
            <div class="lg:col-span-6 xl:col-span-7 relative min-h-[280px] lg:min-h-full overflow-hidden group">
                <div class="absolute inset-0 bg-cover bg-center transition-transform duration-700 group-hover:scale-105"
                     style="background-image: url('{{ asset('assets/images/dulha_dulhan_login.png') }}'), url('https://images.unsplash.com/photo-1610030469983-98e550d6193c?w=1200&q=80'), url('https://images.unsplash.com/photo-1583939003579-83039848e31e?w=1200&q=80');">
                </div>
            </div>

            <!-- ===== RIGHT PANEL: Forgot Password Form ===== -->
            <div class="lg:col-span-6 xl:col-span-5 p-5 sm:p-6 lg:p-8 xl:p-10 flex flex-col justify-center bg-cream/30 relative">
                
                <!-- Heading -->
                <div class="mb-5">
                    <span class="text-xs font-bold text-gold tracking-widest uppercase mb-0.5 block">Password Recovery</span>
                    <h2 class="font-serif text-2xl sm:text-3xl font-bold text-maroon">Forgot Password?</h2>
                    <p class="text-gray-500 text-xs sm:text-sm mt-1">
                        No worries! Enter your registered email address and we will send you a password reset link.
                    </p>
                </div>

                <!-- Session Status / Validation Alerts -->
                @if (session('status'))
                    <div class="bg-emerald-50 text-emerald-700 text-xs sm:text-sm p-3 mb-4 border border-emerald-200 flex items-start gap-2.5">
                        <svg class="w-5 h-5 text-emerald-500 flex-shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                        <div>
                            <span class="font-semibold block mb-0.5">Reset Link Sent!</span>
                            <span>{{ session('status') }}</span>
                        </div>
                    </div>
                @endif

                @if(isset($errors) && $errors->any())
                    <div class="bg-red-50 text-red-600 text-xs sm:text-sm p-3 mb-4 border border-red-100 flex items-start gap-2.5">
                        <svg class="w-4 h-4 text-red-500 flex-shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                        <span>{{ $errors->first() }}</span>
                    </div>
                @endif

                <!-- Form -->
                <form action="{{ route('password.email') }}" method="POST" class="space-y-4">
                    @csrf

                    <!-- Email Field -->
                    <div>
                        <label for="email" class="block text-xs font-semibold text-darkgray mb-1.5">
                            Registered Email Address <span class="text-red-500">*</span>
                        </label>
                        <div class="relative">
                            <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-gray-400">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
                                </svg>
                            </div>
                            <input type="email" id="email" name="email" value="{{ old('email') }}" placeholder="name@example.com"
                                class="input-field w-full pl-10 pr-4 py-2.5 border border-gray-200 text-darkgray placeholder-gray-400 text-xs sm:text-sm gold-border @error('email') border-red-500 @enderror"
                                required autofocus autocomplete="email" />
                        </div>
                        @error('email')
                            <p class="text-xs text-red-500 mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Submit Button -->
                    <button type="submit" id="resetBtn" class="login-btn w-full text-white font-bold py-3 text-sm sm:text-base flex items-center justify-center gap-2 mt-2">
                        <span id="btnText">Send Password Reset Link</span>
                        <svg id="btnArrow" class="w-4 h-4 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"/>
                        </svg>
                        <svg id="btnSpinner" class="w-4 h-4 animate-spin hidden flex-shrink-0" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                        </svg>
                    </button>

                    <!-- Divider -->
                    <div class="relative flex items-center justify-center py-2">
                        <div class="border-t border-gray-200 w-full"></div>
                        <span class="bg-cream/30 px-3 text-[11px] text-gray-400 uppercase tracking-wider font-semibold absolute">Or</span>
                    </div>

                    <!-- Back to Login Box -->
                    <div class="text-center bg-white p-3 border border-gray-200">
                        <p class="text-xs text-gray-600">
                            Remembered your password? 
                            <a href="{{ route('login') }}" class="font-bold text-maroon hover:text-gold transition-colors underline ml-1">
                                Back to Sign In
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
        const form = document.querySelector('form');
        const resetBtn = document.getElementById('resetBtn');
        const btnText = document.getElementById('btnText');
        const btnArrow = document.getElementById('btnArrow');
        const btnSpinner = document.getElementById('btnSpinner');

        if (form && resetBtn) {
            form.addEventListener('submit', function() {
                if (btnText) btnText.textContent = 'Sending Link...';
                if (btnArrow) btnArrow.classList.add('hidden');
                if (btnSpinner) btnSpinner.classList.remove('hidden');
                resetBtn.disabled = true;
            });
        }
    </script>
@endsection
