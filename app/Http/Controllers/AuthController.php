<?php

namespace App\Http\Controllers;

use App\Models\FamilyDetail;
use App\Models\HoroscopeDetail;
use App\Models\PartnerPreference;
use App\Models\Photo;
use App\Models\Profile;
use App\Models\User;
use App\Services\OtpService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Auth\Events\Registered;
use App\Traits\NormalizesProfileInput;

class AuthController extends Controller
{
    use NormalizesProfileInput;

    // ─── Show Forms ──────────────────────────────────────────────────────

    public function showLogin()
    {
        if (Auth::check()) {
            return Auth::user()->isAdmin() ? redirect()->route('admin.dashboard') : redirect()->route('dashboard');
        }
        return view('pages.login');
    }

    public function referralLanding(string $code)
    {
        $cleanCode = strtoupper(trim($code));
        if ($cleanCode !== '') {
            session(['pending_referral_code' => $cleanCode]);
        }

        if (Auth::check()) {
            return redirect()->route('subscription.index');
        }

        return redirect()->route('register', ['ref' => $cleanCode]);
    }

    public function showRegister(Request $request)
    {
        if (Auth::check()) {
            return Auth::user()->isAdmin() ? redirect()->route('admin.dashboard') : redirect()->route('dashboard');
        }

        if ($request->filled('ref')) {
            session(['pending_referral_code' => strtoupper(trim((string) $request->query('ref')))]);
        } elseif ($request->filled('referral_code')) {
            session(['pending_referral_code' => strtoupper(trim((string) $request->query('referral_code')))]);
        }

        if ($request->filled('phone')) {
            $cleanPhone = $this->cleanPhoneNumber($request->phone);
            if ($request->boolean('verified') || session('reg_verified_phone') === $cleanPhone) {
                session([
                    'reg_mobile_verified' => true,
                    'reg_verified_phone'  => $cleanPhone,
                ]);
            }
        }

        $religions       = \App\Models\Religion::where('is_active', true)->orderBy('sort_order')->get();
        $communities     = \App\Models\Community::with('religion')->where('is_active', true)->orderBy('name')->get();
        $motherTongues   = \App\Models\MotherTongue::where('is_active', true)->orderBy('name')->get();
        $maritalStatuses = \App\Models\MaritalStatus::where('is_active', true)->orderBy('sort_order')->get();
        $heights         = \App\Models\Height::where('is_active', true)->orderBy('sort_order')->get();
        $weights         = \App\Models\Weight::where('is_active', true)->orderBy('sort_order')->get();
        $bodyTypes       = \App\Models\BodyType::where('is_active', true)->orderBy('sort_order')->get();
        $qualifications  = \App\Models\Qualification::where('is_active', true)->orderBy('sort_order')->get();
        $occupations     = \App\Models\Occupation::where('is_active', true)->orderBy('sort_order')->get();
        $incomeRanges    = \App\Models\IncomeRange::where('is_active', true)->orderBy('sort_order')->get();
        $dietTypes       = \App\Models\DietType::where('is_active', true)->orderBy('sort_order')->get();
        $familyTypes     = \App\Models\FamilyType::where('is_active', true)->orderBy('sort_order')->get();
        $familyValues    = \App\Models\FamilyValue::where('is_active', true)->orderBy('sort_order')->get();
        $familyStatuses  = \App\Models\FamilyStatus::where('is_active', true)->orderBy('sort_order')->get();
        $hobbies         = \App\Models\Hobby::where('is_active', true)->orderBy('sort_order')->get();
        $countries       = \App\Models\Country::where('is_active', true)->orderBy('sort_order')->orderBy('name')->get();
        $industries      = \App\Models\Industry::where('is_active', true)->orderBy('sort_order')->orderBy('name')->get();
        $educationFields = \App\Models\EducationField::with('qualification')->where('is_active', true)->orderBy('sort_order')->orderBy('name')->get();

        return view('pages.register', compact(
            'religions', 'communities', 'motherTongues', 'maritalStatuses',
            'heights', 'weights', 'bodyTypes', 'qualifications', 'occupations', 'incomeRanges',
            'dietTypes', 'familyTypes', 'familyValues', 'familyStatuses', 'hobbies', 'countries',
            'industries', 'educationFields'
        ));
    }

    public function showForgotPassword()
    {
        return view('pages.forgot-password');
    }

    public function showResetPassword(Request $request, string $token)
    {
        return view('pages.reset-password', ['token' => $token, 'email' => $request->email]);
    }

    // ─── Phone & OTP Helper Utilities ─────────────────────────────────────

    /**
     * Clean and normalize Indian mobile number to 10 digits.
     */
    protected function cleanPhoneNumber(string $phone): string
    {
        $clean = preg_replace('/[^0-9]/', '', $phone);
        if (strlen($clean) === 12 && str_starts_with($clean, '91')) {
            $clean = substr($clean, 2);
        } elseif (strlen($clean) === 11 && str_starts_with($clean, '0')) {
            $clean = substr($clean, 1);
        }
        return $clean;
    }

    /**
     * Find user across multiple phone formats (+91, 91, 0, or bare 10 digits).
     */
    protected function findUserByPhone(string $phone): ?User
    {
        return User::byActivePhone($phone)->first();
    }

    // ─── Unified Mobile OTP Auth & Auto-Registration Handlers ───────────────────

    /**
     * Send OTP for Mobile Login (never exposes account existence or status before OTP verify).
     */
    public function sendLoginOtp(Request $request)
    {
        $validator = \Illuminate\Support\Facades\Validator::make($request->all(), [
            'phone' => 'required|string',
        ], [
            'phone.required' => 'Please enter your 10-digit mobile number.',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => $validator->errors()->first(),
            ], 422);
        }

        $issued = app(\App\Services\Account\UnifiedOtpAuthService::class)->sendOtp(
            (string) $request->phone,
            $request->ip(),
            $request->userAgent(),
            'web_unified_auth'
        );

        if (!$issued['ok']) {
            return response()->json([
                'success'     => false,
                'retry_after' => $issued['retry_after'] ?? null,
                'message'     => $issued['message'],
            ], $issued['status']);
        }

        session([
            'login_phone'        => $issued['phone'],
            'login_challenge_id' => $issued['challenge_id'],
        ]);

        return response()->json([
            'success'                 => true,
            'challenge_id'            => $issued['challenge_id'],
            'expires_in_minutes'      => $issued['expires_in_minutes'],
            'resend_cooldown_seconds' => $issued['resend_cooldown_seconds'],
            'message'                 => 'OTP sent successfully to +91 ' . $issued['phone'],
            'sms_status'              => $issued['sms_status'],
        ]);
    }

    /**
     * Verify OTP and resolve account lifecycle action on web.
     */
    public function verifyLoginOtp(Request $request)
    {
        $validator = \Illuminate\Support\Facades\Validator::make($request->all(), [
            'phone' => 'required|string',
            'otp'   => 'required|string|size:6',
        ], [
            'phone.required' => 'Please enter your mobile number.',
            'otp.required'   => 'Please enter the 6-digit OTP code.',
            'otp.size'       => 'OTP must be exactly 6 digits.',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => $validator->errors()->first(),
            ], 422);
        }

        $cleanPhone   = $this->cleanPhoneNumber($request->phone);
        $sessionPhone = session('login_phone');
        $challengeId  = $request->input('challenge_id') ?: session('login_challenge_id');

        if (!$sessionPhone || $sessionPhone !== $cleanPhone) {
            return response()->json([
                'success' => false,
                'message' => 'Mobile number mismatch. Please click Send OTP again.',
            ], 422);
        }

        $resolved = app(\App\Services\Account\UnifiedOtpAuthService::class)->verifyOtpAndResolveAction(
            $cleanPhone,
            (string) $request->otp,
            $challengeId,
            'web_unified_auth',
            'web_browser',
            false
        );

        if (!$resolved['ok']) {
            return response()->json([
                'success'     => false,
                'next_action' => $resolved['next_action'] ?? null,
                'message'     => $resolved['message'],
            ], $resolved['status'] === 429 ? 429 : ($resolved['status'] === 403 ? 403 : 422));
        }

        session()->forget(['login_phone', 'login_challenge_id']);

        $nextAction = $resolved['next_action'];

        if ($nextAction === \App\Enums\AuthNextAction::LOGIN_SUCCESS->value) {
            /** @var User $user */
            $user = $resolved['user'];
            Auth::login($user, remember: true);
            $request->session()->regenerate();

            $redirectUrl = $user->isAdmin() ? route('admin.dashboard') : route('dashboard');

            return response()->json([
                'success'       => true,
                'next_action'   => $nextAction,
                'is_registered' => true,
                'user_name'     => $user->name,
                'redirect_url'  => $redirectUrl,
                'message'       => 'Welcome back, ' . $user->name . '! Logging into your account...',
            ]);
        }

        if ($nextAction === \App\Enums\AuthNextAction::REACTIVATION_REQUIRED->value) {
            session([
                'web_reactivation_phone'        => $cleanPhone,
                'web_reactivation_token'        => $resolved['reactivation_token'],
                'web_reactivation_challenge_id' => $resolved['challenge_id'],
            ]);

            return response()->json([
                'success'            => true,
                'next_action'        => $nextAction,
                'is_registered'      => true,
                'reactivation_token' => $resolved['reactivation_token'],
                'challenge_id'       => $resolved['challenge_id'],
                'message'            => $resolved['message'],
            ]);
        }

        // START_REGISTRATION or RESUME_REGISTRATION -> proceed cleanly to registration
        session([
            'reg_mobile_verified'    => true,
            'reg_verified_phone'     => $cleanPhone,
            'reg_verification_token' => $resolved['registration_token'] ?? null,
            'reg_challenge_id'       => $resolved['challenge_id'] ?? null,
        ]);

        return response()->json([
            'success'       => true,
            'next_action'   => $nextAction,
            'is_registered' => false,
            'redirect_url'  => route('register', ['phone' => $cleanPhone, 'verified' => 1]),
            'message'       => 'Mobile number verified! Proceeding to complete your profile registration...',
        ]);
    }

    /**
     * Confirm and reactivate a temporarily deactivated web account.
     */
    public function reactivateLoginAccount(Request $request)
    {
        $request->validate([
            'confirm' => 'required|accepted',
        ]);

        $phone = $this->cleanPhoneNumber((string) ($request->input('phone') ?: session('web_reactivation_phone')));
        $token = (string) ($request->input('reactivation_token') ?: session('web_reactivation_token'));
        $challengeId = $request->input('challenge_id') ?: session('web_reactivation_challenge_id');

        $res = app(\App\Services\Account\AccountReactivationService::class)->reactivate(
            $phone,
            $token,
            $challengeId,
            'web_browser'
        );

        if (!$res['ok']) {
            return response()->json([
                'success' => false,
                'message' => $res['message'],
            ], $res['status']);
        }

        /** @var User $user */
        $user = $res['user'];
        $user->tokens()->latest('id')->first()?->delete();
        session()->forget(['web_reactivation_phone', 'web_reactivation_token', 'web_reactivation_challenge_id']);

        if ($referralCodeToApply !== '') {
            app(\App\Services\ReferralService::class)->registerReferral($user, $referralCodeToApply, [
                'ip_address' => $request->ip(),
                'source'     => 'web_registration',
            ]);
            session()->forget('pending_referral_code');
        }

        Auth::login($user, remember: true);
        $request->session()->regenerate();

        return response()->json([
            'success'      => true,
            'next_action'  => \App\Enums\AuthNextAction::LOGIN_SUCCESS->value,
            'redirect_url' => route('dashboard'),
            'message'      => $res['message'],
        ]);
    }

    // ─── Registration OTP ────────────────────────────────────────────────
    public function sendRegistrationOtp(Request $request)
    {
        $validator = \Illuminate\Support\Facades\Validator::make($request->all(), [
            'phone' => 'required|digits:10',
        ], [
            'phone.required' => 'Please enter a 10-digit mobile number.',
            'phone.digits'   => 'Mobile number must be exactly 10 digits.',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => $validator->errors()->first(),
            ], 422);
        }

        $phoneInput = trim($request->phone);
        $cleanPhone = preg_replace('/[^0-9]/', '', $phoneInput);
        if (strlen($cleanPhone) === 12 && str_starts_with($cleanPhone, '91')) {
            $cleanPhone = substr($cleanPhone, 2);
        }

        if (app(\App\Services\Account\ModerationRestrictionService::class)->isPhoneBanned($cleanPhone)) {
            return response()->json([
                'success' => false,
                'message' => 'Registration with this mobile number is restricted due to policy violations. Please contact support.',
            ], 403);
        }

        // Check if a live non-deleted account is already registered with this phone
        if (User::byActivePhone($cleanPhone)->exists()) {
            return response()->json([
                'success'        => false,
                'already_exists' => true,
                'message'        => 'This mobile number is already registered. Please login.',
            ], 422);
        }

        $issued = app(OtpService::class)->issueChallenge(
            $cleanPhone,
            'web_registration',
            null,
            $request->ip(),
            $request->userAgent()
        );

        if (!$issued['ok']) {
            return response()->json([
                'success'     => false,
                'retry_after' => $issued['retry_after'] ?? null,
                'message'     => $issued['message'],
            ], $issued['status']);
        }

        session([
            'reg_phone'        => $cleanPhone,
            'reg_challenge_id' => $issued['challenge_id'],
        ]);

        return response()->json([
            'success'      => true,
            'challenge_id' => $issued['challenge_id'],
            'message'      => 'OTP sent successfully to +91 ' . $cleanPhone,
            'sms_status'   => $issued['sms_status'],
        ]);
    }

    public function verifyRegistrationOtp(Request $request)
    {
        $validator = \Illuminate\Support\Facades\Validator::make($request->all(), [
            'phone' => 'required|digits:10',
            'otp'   => 'required|string|size:6',
        ], [
            'phone.required' => 'Please enter a 10-digit mobile number.',
            'phone.digits'   => 'Mobile number must be exactly 10 digits.',
            'otp.required'   => 'Please enter the 6-digit OTP.',
            'otp.size'       => 'OTP must be exactly 6 digits.',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => $validator->errors()->first(),
            ], 422);
        }

        $cleanPhone   = $this->cleanPhoneNumber($request->phone);
        $sessionPhone = session('reg_phone');
        $challengeId  = $request->input('challenge_id') ?: session('reg_challenge_id');

        if ($sessionPhone !== $cleanPhone) {
            return response()->json([
                'success' => false,
                'message' => 'Mobile number mismatch. Please click Send OTP again.',
            ], 422);
        }

        $verified = app(OtpService::class)->verifyChallenge(
            $cleanPhone,
            (string) $request->otp,
            'web_registration',
            $challengeId
        );

        if (!$verified['ok']) {
            return response()->json([
                'success' => false,
                'message' => $verified['message'],
            ], $verified['status'] === 429 ? 429 : 422);
        }

        session()->forget(['reg_phone', 'reg_challenge_id']);
        session([
            'reg_mobile_verified' => true,
            'reg_verified_phone'  => $cleanPhone,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Mobile number verified successfully!',
        ]);
    }

    // ─── Register (5-Step Process) ────────────────────────────────────────

    public function register(Request $request)
    {
        $cleanRegPhone = $this->cleanPhoneNumber((string) $request->phone);
        if (strlen($cleanRegPhone) === 10) {
            $request->merge(['phone' => $cleanRegPhone]);
        }

        if (app(\App\Services\Account\ModerationRestrictionService::class)->isPhoneBanned($cleanRegPhone)) {
            return back()->withErrors(['phone' => 'Registration with this mobile number is restricted due to policy violations.'])->withInput();
        }

        $request->merge($this->normalizeProfileInput($request));

        $request->validate([
            // Step 1: Basic Information
            'profile_for'     => 'required|string|max:50',
            'name'            => 'required|string|max:150',
            'gender'          => 'required|in:male,female',
            'dob'             => 'required|date|before:-18 years',
            'marital_status'  => 'required|string|max:50',
            'religion'        => 'required|string|max:100',
            'community_id'    => ['nullable', 'exists:communities,id', new \App\Rules\CommunityBelongsToReligion($request->input('religion'))],
            'mother_tongue'   => 'nullable|string|max:100',
            'height'          => 'nullable|string|max:50',
            'weight'          => 'nullable|string|max:50',
            'body_type'       => 'nullable|string|max:50',
            'diet'            => 'nullable|string|max:50',

            // Step 2: Education & Career
            'education'       => 'required|string|max:100',
            'education_field' => 'nullable|string|max:100',
            'college'         => 'nullable|string|max:200',
            'occupation'      => 'required|string|max:100',
            'industry'        => 'nullable|string|max:100',
            'job_title'       => 'nullable|string|max:200',
            'company'         => 'nullable|string|max:200',
            'income'          => 'nullable|string|max:50',
            'country'         => 'required|string|max:100',
            'state'           => 'required|string|max:100',
            'city'            => 'required|string|max:100',

            // Step 3: Family & Lifestyle
            'family_type'       => 'nullable|string|max:50',
            'family_values'     => 'nullable|string|max:50',
            'family_status'     => 'nullable|string|max:50',
            'father_occupation' => 'nullable|string|max:100',
            'mother_occupation' => 'nullable|string|max:100',
            'brothers_count'    => 'nullable|integer|min:0|max:20',
            'married_brothers'   => 'nullable|integer|min:0|max:20|lte:brothers_count',
            'sisters_count'     => 'nullable|integer|min:0|max:20',
            'married_sisters'    => 'nullable|integer|min:0|max:20|lte:sisters_count',
            'native_place'      => 'nullable|string|max:150',
            'family_location'   => 'nullable|string|max:150',
            'smoking'           => 'nullable|string|max:50',
            'drinking'          => 'nullable|string|max:50',
            'hobbies'           => 'nullable|array|max:7',
            'hobbies.*'         => 'string|max:100',
            'about'             => 'nullable|string|max:500',

            // Optional Horoscope
            'birth_time'        => 'nullable|string|max:20',
            'birth_place'       => 'nullable|string|max:150',
            'rashi'             => 'nullable|string|max:50',
            'nakshatra'         => 'nullable|string|max:50',
            'manglik'           => 'nullable|string|max:30',
            'gotra'             => 'nullable|string|max:100',

            // Step 4: Partner Preferences
            'pref_age_min'        => 'nullable|integer|min:18|max:80',
            'pref_age_max'        => 'nullable|integer|min:18|max:80',
            'pref_height_min'     => 'nullable|string|max:20',
            'pref_height_max'     => 'nullable|string|max:20',
            'pref_marital_status' => 'nullable|array',
            'pref_religion'       => 'nullable|array',
            'pref_community_ids'  => 'nullable|array',
            'pref_mother_tongue'  => 'nullable|array',
            'pref_education'      => 'nullable|array',
            'pref_occupation'     => 'nullable|array',
            'pref_industry'       => 'nullable|array',
            'pref_countries'      => 'nullable|array',
            'pref_states'         => 'nullable|array',
            'pref_cities'         => 'nullable|array',
            'pref_diet'           => 'nullable|string|max:50',
            'pref_smoking'        => 'nullable|string|max:50',
            'pref_drinking'       => 'nullable|string|max:50',
            'pref_family_type'    => 'nullable|string|max:50',
            'pref_family_values'  => 'nullable|string|max:50',
            'priorities'          => 'nullable|array',

            // Step 5: Contact, Photo & Security
            'phone'         => ['required', 'string', 'max:15', \Illuminate\Validation\Rule::unique('users', 'active_phone')],
            'email'         => ['required', 'email', \Illuminate\Validation\Rule::unique('users', 'email')->whereNull('deleted_at'), 'max:200'],
            'password'      => 'nullable|string|min:8',
            'photo'         => 'nullable|image|mimes:jpeg,jpg,png,webp|max:5120',
            'referral_code' => 'nullable|string|max:20',
            'terms'         => 'accepted',
        ], [
            'dob.before'           => 'You must be at least 18 years old to register.',
            'profile_for.required' => 'Please select who you are creating this profile for.',
            'married_brothers.lte' => 'Married brothers count cannot exceed total brothers count.',
            'married_sisters.lte'  => 'Married sisters count cannot exceed total sisters count.',
        ]);

        $explicitReferralCode = trim((string) $request->input('referral_code', ''));
        $referralCodeToApply = $explicitReferralCode !== '' ? $explicitReferralCode : (string) session('pending_referral_code', '');
        if ($explicitReferralCode !== '' && !app(\App\Services\ReferralService::class)->resolveReferrerByCode($explicitReferralCode)) {
            return back()->withErrors(['referral_code' => 'Invalid or inactive referral code.'])->withInput();
        }

        $generatedPassword = $request->input('password') ?: ('BH@' . \Illuminate\Support\Str::random(8));

        $user = DB::transaction(function () use ($request, $generatedPassword, $cleanRegPhone) {
            $user = app(\App\Services\UserLifecycleService::class)->registerUser([
                'name'     => $request->name,
                'email'    => $request->email,
                'phone'    => $cleanRegPhone ?: $request->phone,
                'password' => $generatedPassword,
                'gender'   => $request->gender,
            ]);

            $phoneVerified = session('reg_mobile_verified') && session('reg_verified_phone') === $cleanRegPhone;
            $user->update([
                'registration_step'         => 14,
                'registration_completed_at' => now(),
                'phone_verified'            => (bool) $phoneVerified,
            ]);

            if ($request->hasFile('photo')) {
                $photoPath = app(\App\Services\MediaSecurityService::class)->sanitizeAndStorePhoto($request->file('photo'), $user->id);
                if (!$photoPath) {
                    throw \Illuminate\Validation\ValidationException::withMessages([
                        'photo' => 'The uploaded photo could not be securely verified or processed.',
                    ]);
                }

                $user->update(['profile_photo' => $photoPath]);

                Photo::create([
                    'user_id'       => $user->id,
                    'path'          => $photoPath,
                    'original_name' => preg_replace('/[^a-zA-Z0-9._-]/', '', $request->file('photo')->getClientOriginalName()),
                    'is_primary'    => true,
                    'is_approved'   => true,
                    'sort_order'    => 0,
                ]);
            }

            $hobbiesFormatted = is_array($request->hobbies) ? implode(', ', $request->hobbies) : $request->hobbies;

            // 1. Create Profile
            $profile = Profile::create([
                'user_id'         => $user->id,
                'profile_for'     => $request->profile_for,
                'date_of_birth'   => $request->dob,
                'religion'        => $request->religion,
                'community_id'    => $request->community_id,
                'mother_tongue'   => $request->mother_tongue,
                'education_level' => $request->education,
                'education_field' => $request->education_field,
                'college'         => $request->college,
                'profession'      => $request->occupation,
                'work_status'     => $request->work_status,
                'work_experience' => $request->work_experience,
                'job_title'       => $request->job_title,
                'company'         => $request->company,
                'annual_income'   => $request->income,
                'city'            => $request->city,
                'state'           => $request->state,
                'country'         => $request->country,
                'height'          => $request->height,
                'weight'          => $request->weight,
                'body_type'       => $request->body_type,
                'diet'            => $request->diet,
                'smoking'         => $request->smoking,
                'drinking'        => $request->drinking,
                'marital_status'  => $request->marital_status,
                'bio'             => $request->about,
                'hobbies'         => $hobbiesFormatted,
            ]);

            // 2. Create Family Detail
            FamilyDetail::create([
                'user_id'           => $user->id,
                'family_type'       => $request->family_type,
                'family_values'     => $request->family_values,
                'family_status'     => $request->family_status,
                'father_occupation' => $request->father_occupation,
                'mother_occupation' => $request->mother_occupation,
                'brothers_count'    => $request->brothers_count ?? 0,
                'married_brothers'   => $request->married_brothers ?? 0,
                'sisters_count'     => $request->sisters_count ?? 0,
                'married_sisters'    => $request->married_sisters ?? 0,
                'native_place'      => $request->native_place,
                'family_location'   => $request->family_location,
                'family_about'      => $request->family_about,
            ]);

            // 3. Create Partner Preference
            $pref = PartnerPreference::create([
                'user_id'             => $user->id,
                'age_from'            => $request->pref_age_min ?? 18,
                'age_to'              => $request->pref_age_max ?? 80,
                'height_from'         => $request->pref_height_min,
                'height_to'           => $request->pref_height_max,
                'marital_status'      => array_values(array_filter((array) $request->pref_marital_status)),
                'religion'            => array_values(array_filter((array) $request->pref_religion)),
                'mother_tongue'       => array_values(array_filter((array) $request->pref_mother_tongue)),
                'education'           => array_values(array_filter((array) $request->pref_education)),
                'profession'          => array_values(array_filter((array) $request->pref_occupation)),
                'industry'            => array_values(array_filter((array) $request->pref_industry)),
                'preferred_countries' => array_values(array_filter((array) $request->pref_countries)),
                'preferred_states'    => array_values(array_filter((array) $request->pref_states)),
                'preferred_cities'    => array_values(array_filter((array) $request->pref_cities)),
                'diet'                => $request->pref_diet,
                'smoking'             => $request->pref_smoking,
                'drinking'            => $request->pref_drinking,
                'family_type'         => $request->pref_family_type,
                'family_values'       => $request->pref_family_values,
                'priorities'          => $request->priorities ?? [],
            ]);

            if (!empty($request->pref_community_ids) && is_array($request->pref_community_ids)) {
                $pref->preferredCommunities()->sync($request->pref_community_ids);
            }

            // 4. Create Horoscope Details if any provided
            if ($request->filled('birth_time') || $request->filled('birth_place') || $request->filled('rashi') || $request->filled('nakshatra') || $request->filled('manglik') || $request->filled('gotra')) {
                HoroscopeDetail::create([
                    'user_id'     => $user->id,
                    'birth_time'  => $request->birth_time,
                    'birth_place' => $request->birth_place,
                    'rashi'       => $request->rashi,
                    'nakshatra'   => $request->nakshatra,
                    'manglik'     => $request->manglik,
                    'gotra'       => $request->gotra,
                ]);
            }

            $profile->updateCompletion();

            return $user;
        });

        if ($referralCodeToApply !== '') {
            app(\App\Services\ReferralService::class)->registerReferral($user, $referralCodeToApply, [
                'ip_address' => $request->ip(),
                'source'     => 'web_registration',
            ]);
            session()->forget('pending_referral_code');
        }

        Auth::login($user, remember: true);

        event(new Registered($user));

        app(\App\Services\EmailNotificationService::class)->sendWelcome($user);

        return redirect()->route('dashboard')->with('success', 'Welcome to BandhanHub! Your profile has been created successfully.');
    }

    // ─── Login ───────────────────────────────────────────────────────────

    public function login(Request $request)
    {
        $request->validate([
            'login'    => 'required_without:email|nullable|string',
            'email'    => 'required_without:login|nullable|string',
            'password' => 'required|string',
        ]);

        $loginValue = trim($request->input('login') ?? $request->input('email'));
        $password   = $request->input('password');
        $remember   = $request->boolean('remember');

        $isEmail = filter_var($loginValue, FILTER_VALIDATE_EMAIL);

        $credentials = $isEmail
            ? ['email' => strtolower($loginValue), 'password' => $password]
            : ['phone' => $loginValue, 'password' => $password];

        if (!Auth::attempt($credentials, $remember)) {
            $altCredentials = $isEmail
                ? ['phone' => $loginValue, 'password' => $password]
                : ['email' => strtolower($loginValue), 'password' => $password];

            if (!Auth::attempt($altCredentials, $remember)) {
                return back()
                    ->withErrors(['login' => 'These credentials do not match our records.'])
                    ->withInput($request->only('login', 'email', 'remember'));
            }
        }

        $user = Auth::user();

        if (!$user->is_active) {
            Auth::logout();
            return back()->withErrors(['login' => 'Your account has been deactivated. Please contact support.']);
        }

        $user->update(['last_seen_at' => now()]);

        $request->session()->regenerate();

        if ($user->isAdmin()) {
            return redirect()->route('admin.dashboard');
        }

        return redirect()->route('dashboard');
    }

    // ─── Logout ──────────────────────────────────────────────────────────

    public function logout(Request $request)
    {
        if (Auth::check()) {
            Auth::user()->forceFill(['last_seen_at' => now()->subMinutes(10)])->save();
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('home')->with('success', 'You have been logged out successfully.');
    }

    // ─── Forgot Password ─────────────────────────────────────────────────

    public function sendResetLink(Request $request)
    {
        $request->validate(['email' => 'required|email']);

        $status = Password::sendResetLink($request->only('email'));

        return $status === Password::RESET_LINK_SENT
            ? back()->with('status', __($status))
            : back()->withErrors(['email' => __($status)]);
    }

    // ─── Reset Password ──────────────────────────────────────────────────

    public function resetPassword(Request $request)
    {
        $request->validate([
            'token'    => 'required',
            'email'    => 'required|email',
            'password' => 'required|string|min:8|confirmed',
        ]);

        $status = Password::reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function (User $user, string $password) {
                $user->forceFill(['password' => Hash::make($password), 'remember_token' => Str::random(60)])->save();
                app(\App\Services\EmailNotificationService::class)->sendPasswordChanged($user);
            }
        );

        return $status === Password::PASSWORD_RESET
            ? redirect()->route('login')->with('success', 'Password has been reset successfully. Please sign in.')
            : back()->withErrors(['email' => __($status)]);
    }
}
