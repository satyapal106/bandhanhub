<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\AuthNextAction;
use App\Http\Controllers\Controller;
use App\Models\FamilyDetail;
use App\Models\HoroscopeDetail;
use App\Models\LoginHistory;
use App\Models\PartnerPreference;
use App\Models\Photo;
use App\Models\Profile;
use App\Models\User;
use App\Services\Account\ModerationRestrictionService;
use App\Services\Account\UnifiedOtpAuthService;
use App\Services\MediaSecurityService;
use App\Services\OtpService;
use App\Services\UserLifecycleService;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use App\Traits\NormalizesProfileInput;
use Illuminate\Support\Facades\Validator;

class AuthController extends Controller
{
    use NormalizesProfileInput;

    protected UserLifecycleService $userLifecycleService;
    protected OtpService $otpService;
    protected UnifiedOtpAuthService $unifiedOtpAuthService;
    protected ModerationRestrictionService $moderationService;

    public function __construct(
        UserLifecycleService $userLifecycleService,
        OtpService $otpService,
        ?UnifiedOtpAuthService $unifiedOtpAuthService = null,
        ?ModerationRestrictionService $moderationService = null
    ) {
        $this->userLifecycleService = $userLifecycleService;
        $this->otpService = $otpService;
        $this->unifiedOtpAuthService = $unifiedOtpAuthService ?? app(UnifiedOtpAuthService::class);
        $this->moderationService = $moderationService ?? app(ModerationRestrictionService::class);
    }

    /**
     * Mobile App Full User Registration API
     * POST /api/v1/auth/register
     */
    public function register(Request $request): JsonResponse
    {
        $request->merge($this->normalizeProfileInput($request));

        $cleanPhone = $this->otpService->normalizePhone((string) ($request->input('phone') ?? $request->input('mobile')));
        if (strlen($cleanPhone) === 10) {
            $request->merge(['phone' => $cleanPhone]);
        }

        if ($this->moderationService->isPhoneBanned($cleanPhone)) {
            return response()->json([
                'status'      => false,
                'next_action' => AuthNextAction::ACCOUNT_BANNED->value,
                'message'     => 'Registration with this mobile number is restricted due to policy violations. Please contact support.',
            ], 403);
        }

        $validator = Validator::make($request->all(), [
            // Account & Security
            'name'                  => 'required|string|max:150',
            'email'                 => ['required', 'email', 'max:200', Rule::unique('users', 'email')->whereNull('deleted_at')],
            'phone'                 => ['required', 'string', 'max:15', Rule::unique('users', 'active_phone')],
            'gender'                => 'required|in:male,female',
            'device_name'           => 'nullable|string|max:100',
            'referral_code'         => 'nullable|string|max:20',
            'ref_code'              => 'nullable|string|max:20',
            'device_fingerprint'    => 'nullable|string|max:128',
            'device_id'             => 'nullable|string|max:128',
            'photo'                 => 'nullable|image|mimes:jpeg,jpg,png,webp|max:5120',

            // Step 1: Basic Information
            'profile_for'           => 'required|string|max:50',
            'dob'                   => 'required|date|before:-18 years',
            'marital_status'        => 'required|string|max:50',
            'have_children'         => 'nullable|boolean',
            'religion'              => 'required|string|max:100',
            'community_id'          => ['nullable', 'exists:communities,id', new \App\Rules\CommunityBelongsToReligion($request->input('religion'))],
            'mother_tongue'         => 'nullable|string|max:100',
            'height'                => 'nullable|string|max:50',
            'diet'                  => 'nullable|string|max:50',
            'weight'                => 'nullable|string|max:50',
            'body_type'             => 'nullable|string|max:50',
            'complexion'            => 'nullable|string|max:50',

            // Step 2: Education & Career
            'education'             => 'required|string|max:100',
            'education_field'       => 'nullable|string|max:100',
            'college'               => 'nullable|string|max:200',
            'occupation'            => 'required|string|max:100',
            'work_status'           => 'nullable|string|max:50',
            'work_experience'       => 'nullable|string|max:50',
            'company'               => 'nullable|string|max:200',
            'income'                => 'nullable|string|max:50',
            'country'               => 'required|string|max:100',
            'state'                 => 'required|string|max:100',
            'city'                  => 'required|string|max:100',

            // Step 3: Family Details
            'family_type'           => 'nullable|string|max:50',
            'family_values'         => 'nullable|string|max:50',
            'family_status'         => 'nullable|string|max:50',
            'father_occupation'     => 'nullable|string|max:100',
            'mother_occupation'     => 'nullable|string|max:100',
            'brothers_count'        => 'nullable|integer|min:0|max:20',
            'married_brothers'       => 'nullable|integer|min:0|max:20',
            'sisters_count'         => 'nullable|integer|min:0|max:20',
            'married_sisters'        => 'nullable|integer|min:0|max:20',
            'native_place'          => 'nullable|string|max:150',
            'family_location'       => 'nullable|string|max:150',
            'family_about'          => 'nullable|string|max:500',

            // Step 4: Lifestyle & About Yourself
            'smoking'               => 'nullable|string|max:50',
            'drinking'              => 'nullable|string|max:50',
            'hobbies'               => 'nullable', // array or string
            'about'                 => 'nullable|string|max:1000',

            // Optional Horoscope Details
            'birth_time'            => 'nullable|string|max:20',
            'birth_place'           => 'nullable|string|max:150',
            'rashi'                 => 'nullable|string|max:50',
            'nakshatra'             => 'nullable|string|max:50',
            'manglik'               => 'nullable|string|max:30',
            'gotra'                 => 'nullable|string|max:100',

            // Optional Partner Preferences
            'pref_age_min'          => 'nullable|integer|min:18|max:80',
            'pref_age_max'          => 'nullable|integer|min:18|max:80',
            'pref_height_min'       => 'nullable|string|max:20',
            'pref_height_max'       => 'nullable|string|max:20',
            'pref_marital_status'   => 'nullable|array',
            'pref_religion'         => 'nullable|array',
            'pref_community_ids'    => 'nullable|array',
            'pref_mother_tongue'    => 'nullable|array',
            'pref_education'        => 'nullable|array',
            'pref_occupation'       => 'nullable|array',
            'pref_industry'         => 'nullable|array',
            'pref_countries'        => 'nullable|array',
            'pref_states'           => 'nullable|array',
            'pref_cities'           => 'nullable|array',
            'pref_diet'             => 'nullable|string|max:50',
            'pref_smoking'          => 'nullable|string|max:50',
            'pref_drinking'         => 'nullable|string|max:50',
            'pref_family_type'      => 'nullable|string|max:50',
            'pref_family_values'    => 'nullable|string|max:50',
            'contact_visibility'    => 'nullable|in:public,accepted_interest,premium,private',
        ], [
            'dob.before'           => 'You must be at least 18 years old to register.',
            'email.unique'         => 'This email address is already registered.',
            'phone.unique'         => 'This phone number is already registered.',
            'profile_for.required' => 'Please select who you are creating this profile for.',
            'religion.required'    => 'Please select your religion.',
            'education.required'   => 'Please select your highest education.',
            'occupation.required'  => 'Please select your occupation.',
            'country.required'     => 'Please select your country.',
            'state.required'       => 'Please select your state.',
            'city.required'        => 'Please select your city.',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status'  => false,
                'message' => 'Validation Error',
                'errors'  => $validator->errors(),
            ], 422);
        }

        $rawReferralCode = trim((string) ($request->input('referral_code') ?? $request->input('ref_code') ?? ''));
        if ($rawReferralCode !== '' && !app(\App\Services\ReferralService::class)->resolveReferrerByCode($rawReferralCode)) {
            return response()->json([
                'status'  => false,
                'message' => 'Invalid or inactive referral code.',
                'errors'  => ['referral_code' => ['Invalid or inactive referral code.']],
            ], 422);
        }

        try {
            // Internal secure random password to satisfy database constraint (Login is strictly via Mobile OTP)
            $internalPassword = \Illuminate\Support\Str::random(32);

            $user = DB::transaction(function () use ($request, $internalPassword) {
                $cleanPhone = $this->otpService->normalizePhone((string) $request->phone);

                // Check server-side OTP verification proof (fresh registration or resume)
                $proofToken = $request->input('verification_token') ?? $request->input('registration_token') ?? $request->input('resume_token');
                $challengeId = $request->input('challenge_id');
                $proofConsumed = $this->otpService->consumePurposeToken($cleanPhone, 'registration', $proofToken, $challengeId) !== null
                    || $this->otpService->consumePurposeToken($cleanPhone, 'resume_registration', $proofToken, $challengeId) !== null;

                // 1. Create Base User (new user ID always generated; contact details hidden by default)
                $user = $this->userLifecycleService->registerUser([
                    'name'               => $request->name,
                    'email'              => $request->email,
                    'phone'              => $cleanPhone,
                    'password'           => $internalPassword,
                    'gender'             => $request->gender,
                    'contact_visibility' => $request->input('contact_visibility', 'private'),
                ]);

                $user->update([
                    'registration_step'         => 14,
                    'registration_completed_at' => now(),
                    'phone_verified'            => $proofConsumed,
                ]);

                // Photo Upload Handling
                if ($request->hasFile('photo')) {
                    $photoPath = app(MediaSecurityService::class)->sanitizeAndStorePhoto($request->file('photo'), $user->id);
                    if ($photoPath) {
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
                }

                $hobbiesFormatted = is_array($request->hobbies) ? implode(', ', $request->hobbies) : $request->hobbies;

                // 2. Create Profile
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
                    'country'         => $request->country ?? 'India',
                    'height'          => $request->height,
                    'weight'          => $request->weight,
                    'body_type'       => $request->body_type,
                    'complexion'      => $request->complexion,
                    'diet'            => $request->diet,
                    'smoking'         => $request->smoking,
                    'drinking'        => $request->drinking,
                    'marital_status'  => $request->marital_status,
                    'have_children'   => ($request->has('have_children') && $request->input('have_children') !== null && $request->input('have_children') !== '') ? $request->boolean('have_children') : false,
                    'bio'             => $request->about,
                    'hobbies'         => $hobbiesFormatted,
                ]);

                // 3. Create Family Detail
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

                // 4. Create Partner Preference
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
                ]);

                if (!empty($request->pref_community_ids) && is_array($request->pref_community_ids)) {
                    $pref->preferredCommunities()->sync($request->pref_community_ids);
                }

                // 5. Create Horoscope Details if any provided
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

            if ($rawReferralCode !== '') {
                app(\App\Services\ReferralService::class)->registerReferral($user, $rawReferralCode, [
                    'ip_address'         => $request->ip(),
                    'device_fingerprint' => $request->input('device_fingerprint') ?? $request->input('device_id'),
                    'source'             => 'api_registration',
                ]);
                $user->refresh();
            }

            // Send Welcome Email (Passwordless, OTP based login)
            try {
                \Illuminate\Support\Facades\Mail::to($user->email)->send(new \App\Mail\RegistrationWelcomeMail($user, null));
            } catch (\Throwable $mailEx) {
                \Illuminate\Support\Facades\Log::error('Registration welcome mail failed: ' . $mailEx->getMessage());
            }

            // Issue Sanctum Token for immediate login session
            $deviceName = $request->device_name ?? $request->header('User-Agent', 'mobile_app');
            $token = $user->createToken($deviceName)->plainTextToken;

            // Log Login History
            $this->recordLoginHistory($user, $request, 'register');

            return response()->json([
                'status'  => true,
                'message' => 'Registration successful! You can now login anytime using your mobile number and OTP.',
                'data'    => [
                    'next_action' => AuthNextAction::LOGIN_SUCCESS->value,
                    'token'       => $token,
                    'token_type'  => 'Bearer',
                    'login_type'  => 'otp',
                    'user'        => $this->formatUserResponse($user, true),
                ],
            ], 201);
        } catch (UniqueConstraintViolationException $e) {
            return response()->json([
                'status'  => false,
                'message' => 'This mobile number or email is already registered.',
            ], 422);
        } catch (\Exception $e) {
            return response()->json([
                'status'  => false,
                'message' => 'Registration failed: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Mobile App User Login (Supports Password or OTP Login)
     * POST /api/v1/auth/login
     */
    public function login(Request $request): JsonResponse
    {
        // If OTP is supplied or password is not provided with phone/mobile/login, route directly to OTP login
        if ($request->filled('otp') || (!$request->filled('password') && ($request->filled('phone') || $request->filled('mobile')))) {
            return $this->loginWithOtp($request);
        }

        $validator = Validator::make($request->all(), [
            'login'       => 'required|string', // Email or Phone
            'password'    => 'required|string',
            'device_name' => 'nullable|string|max:100',
        ], [
            'login.required'    => 'Please enter your registered email address or phone number.',
            'password.required' => 'Please enter your password.',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status'  => false,
                'message' => 'Validation Error',
                'errors'  => $validator->errors(),
            ], 422);
        }

        $rawReferralCode = trim((string) ($request->input('referral_code') ?? $request->input('ref_code') ?? ''));
        if ($rawReferralCode !== '' && !app(\App\Services\ReferralService::class)->resolveReferrerByCode($rawReferralCode)) {
            return response()->json([
                'status'  => false,
                'message' => 'Invalid or inactive referral code.',
                'errors'  => ['referral_code' => ['Invalid or inactive referral code.']],
            ], 422);
        }

        $loginInput = trim($request->login);

        // Find user by email or phone
        $user = User::where('email', strtolower($loginInput))
            ->orWhere('phone', $loginInput)
            ->first();

        // Security check: Invalid credentials
        if (!$user || !Hash::check($request->password, $user->password)) {
            return response()->json([
                'status'  => false,
                'message' => 'Invalid email/phone or password.',
            ], 401);
        }

        // Security check: Check if user account is operable & active
        if (!$user->isOperable()) {
            $statusStr = is_string($user->status) ? $user->status : ($user->status?->value ?? 'inactive');
            $message = match (strtolower($statusStr)) {
                'suspended' => 'Your account has been suspended. Please contact support.',
                'blocked'   => 'Your account has been blocked due to security or policy violations.',
                'deleted'   => 'This account has been deleted.',
                'rejected'  => 'Your profile registration was rejected. Please contact support.',
                default     => 'Your account is currently inactive.',
            };

            return response()->json([
                'status'         => false,
                'account_status' => $statusStr,
                'message'        => $message,
            ], 403);
        }

        // Generate Sanctum Token
        $deviceName = $request->device_name ?? $request->header('User-Agent', 'mobile_app');
        $token = $user->createToken($deviceName)->plainTextToken;

        // Update last seen
        $user->update(['last_seen_at' => now()]);

        // Record Login History
        $this->recordLoginHistory($user, $request, 'login');

        return response()->json([
            'status'  => true,
            'message' => 'Login successful.',
            'data'    => [
                'token'      => $token,
                'token_type' => 'Bearer',
                'user'       => $this->formatUserResponse($user, true),
            ],
        ], 200);
    }

    /**
     * Send Unified OTP for Phone Authentication (never leaks account existence or status before OTP verify).
     * POST /api/v1/auth/otp/send
     * POST /api/v1/auth/send-otp
     */
    public function sendOtp(Request $request): JsonResponse
    {
        $type = strtolower((string) ($request->input('type') ?? $request->input('purpose') ?? $request->input('mode') ?? $request->input('action') ?? $request->input('intent') ?? ''));
        if (in_array($type, ['register', 'registration', 'signup']) || $request->boolean('is_registration') || $request->boolean('is_register')) {
            return $this->sendRegistrationOtp($request);
        }

        $validator = Validator::make($request->all(), [
            'phone'  => 'required_without_all:mobile,login|nullable|string|max:20',
            'mobile' => 'required_without_all:phone,login|nullable|string|max:20',
            'login'  => 'required_without_all:phone,mobile|nullable|string|max:20',
        ], [
            'phone.required_without_all' => 'Please enter your mobile number.',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status'  => false,
                'message' => 'Validation Error',
                'errors'  => $validator->errors(),
            ], 422);
        }

        $rawReferralCode = trim((string) ($request->input('referral_code') ?? $request->input('ref_code') ?? ''));
        if ($rawReferralCode !== '' && !app(\App\Services\ReferralService::class)->resolveReferrerByCode($rawReferralCode)) {
            return response()->json([
                'status'  => false,
                'message' => 'Invalid or inactive referral code.',
                'errors'  => ['referral_code' => ['Invalid or inactive referral code.']],
            ], 422);
        }

        $phoneInput = trim((string) ($request->input('phone') ?? $request->input('mobile') ?? $request->input('login')));
        $issued = $this->unifiedOtpAuthService->sendOtp(
            $phoneInput,
            $request->ip(),
            $request->userAgent(),
            'unified_auth'
        );

        if (!$issued['ok']) {
            return response()->json([
                'status'      => false,
                'retry_after' => $issued['retry_after'] ?? null,
                'message'     => $issued['message'],
            ], $issued['status']);
        }

        return response()->json([
            'status'  => true,
            'message' => 'OTP has been sent successfully.',
            'data'    => [
                'challenge_id'            => $issued['challenge_id'],
                'phone'                   => $issued['phone'],
                'purpose'                 => $issued['purpose'],
                'expires_in_seconds'      => $issued['expires_in_seconds'],
                'expires_in_minutes'      => $issued['expires_in_minutes'],
                'resend_cooldown_seconds' => $issued['resend_cooldown_seconds'],
                'sms_status'              => $issued['sms_status'],
            ],
        ], 200);
    }

    /**
     * Resend OTP for Phone Authentication / Verification
     * POST /api/v1/auth/resend-otp
     */
    public function resendOtp(Request $request): JsonResponse
    {
        return $this->sendOtp($request);
    }

    /**
     * Send OTP for New User Registration (respects live active accounts and ban restrictions)
     * POST /api/v1/auth/send-registration-otp
     */
    public function sendRegistrationOtp(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'phone'  => 'required_without:mobile|nullable|string|max:20',
            'mobile' => 'required_without:phone|nullable|string|max:20',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status'  => false,
                'message' => 'Validation Error',
                'errors'  => $validator->errors(),
            ], 422);
        }

        $rawReferralCode = trim((string) ($request->input('referral_code') ?? $request->input('ref_code') ?? ''));
        if ($rawReferralCode !== '' && !app(\App\Services\ReferralService::class)->resolveReferrerByCode($rawReferralCode)) {
            return response()->json([
                'status'  => false,
                'message' => 'Invalid or inactive referral code.',
                'errors'  => ['referral_code' => ['Invalid or inactive referral code.']],
            ], 422);
        }

        $phoneInput = trim((string) ($request->input('phone') ?? $request->input('mobile')));
        $cleanPhone = $this->otpService->normalizePhone($phoneInput);

        if (strlen($cleanPhone) !== 10) {
            return response()->json([
                'status'  => false,
                'message' => 'Please enter a valid 10-digit mobile number.',
            ], 422);
        }

        if ($this->moderationService->isPhoneBanned($cleanPhone)) {
            return response()->json([
                'status'      => false,
                'next_action' => AuthNextAction::ACCOUNT_BANNED->value,
                'message'     => 'Registration with this mobile number is restricted due to policy violations. Please contact support.',
            ], 403);
        }

        // Only live non-deleted users block registration; permanently deleted accounts have released active_phone
        $existingUser = User::byActivePhone($cleanPhone)->first();
        if ($existingUser) {
            return response()->json([
                'status'         => false,
                'already_exists' => true,
                'message'        => 'This mobile number is already registered. Please login.',
            ], 422);
        }

        $issued = $this->otpService->issueChallenge(
            $cleanPhone,
            'registration',
            null,
            $request->ip(),
            $request->userAgent()
        );

        if (!$issued['ok']) {
            return response()->json([
                'status'      => false,
                'retry_after' => $issued['retry_after'] ?? null,
                'message'     => $issued['message'],
            ], $issued['status']);
        }

        return response()->json([
            'status'  => true,
            'message' => 'OTP has been sent successfully for registration.',
            'data'    => [
                'challenge_id'            => $issued['challenge_id'],
                'phone'                   => $issued['phone'],
                'purpose'                 => 'registration',
                'expires_in_seconds'      => $issued['expires_in_seconds'],
                'expires_in_minutes'      => $issued['expires_in_minutes'],
                'resend_cooldown_seconds' => $issued['resend_cooldown_seconds'],
                'sms_status'              => $issued['sms_status'],
            ],
        ], 200);
    }

    /**
     * Verify Registration OTP
     * POST /api/v1/auth/verify-registration-otp
     */
    public function verifyRegistrationOtp(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'phone'        => 'required_without:mobile|nullable|string|max:20',
            'mobile'       => 'required_without:phone|nullable|string|max:20',
            'otp'          => 'required|string|size:6',
            'challenge_id' => 'nullable|uuid',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status'  => false,
                'message' => 'Validation Error',
                'errors'  => $validator->errors(),
            ], 422);
        }

        $rawReferralCode = trim((string) ($request->input('referral_code') ?? $request->input('ref_code') ?? ''));
        if ($rawReferralCode !== '' && !app(\App\Services\ReferralService::class)->resolveReferrerByCode($rawReferralCode)) {
            return response()->json([
                'status'  => false,
                'message' => 'Invalid or inactive referral code.',
                'errors'  => ['referral_code' => ['Invalid or inactive referral code.']],
            ], 422);
        }

        $phoneInput = trim((string) ($request->input('phone') ?? $request->input('mobile')));
        $cleanPhone = $this->otpService->normalizePhone($phoneInput);

        $verified = $this->otpService->verifyChallenge(
            $cleanPhone,
            (string) $request->otp,
            'registration',
            $request->input('challenge_id')
        );

        if (!$verified['ok']) {
            return response()->json([
                'status'             => false,
                'attempts_remaining' => $verified['attempts_remaining'] ?? null,
                'message'            => $verified['message'],
            ], $verified['status']);
        }

        return response()->json([
            'status'  => true,
            'message' => 'Mobile number verified successfully for registration.',
            'data'    => [
                'phone'              => $cleanPhone,
                'phone_verified'     => true,
                'challenge_id'       => $verified['challenge_id'],
                'verification_token' => $verified['verification_token'],
            ],
        ], 200);
    }

    /**
     * Unified OTP Verification & Action Resolution
     * POST /api/v1/auth/otp/verify | /api/v1/auth/verify-otp | /api/v1/auth/login-with-otp
     */
    public function loginWithOtp(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'phone'        => 'required_without_all:login,mobile|nullable|string|max:20',
            'login'        => 'required_without_all:phone,mobile|nullable|string|max:20',
            'mobile'       => 'required_without_all:phone,login|nullable|string|max:20',
            'otp'          => 'required|string|size:6',
            'challenge_id' => 'nullable|uuid',
            'device_name'  => 'nullable|string|max:100',
        ], [
            'phone.required_without_all' => 'Please enter your mobile number.',
            'otp.required'               => 'Please enter the 6-digit OTP.',
            'otp.size'                   => 'OTP must be exactly 6 digits.',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status'  => false,
                'message' => 'Validation Error',
                'errors'  => $validator->errors(),
            ], 422);
        }

        $rawReferralCode = trim((string) ($request->input('referral_code') ?? $request->input('ref_code') ?? ''));
        if ($rawReferralCode !== '' && !app(\App\Services\ReferralService::class)->resolveReferrerByCode($rawReferralCode)) {
            return response()->json([
                'status'  => false,
                'message' => 'Invalid or inactive referral code.',
                'errors'  => ['referral_code' => ['Invalid or inactive referral code.']],
            ], 422);
        }

        $phoneInput = trim((string) ($request->input('phone') ?? $request->input('login') ?? $request->input('mobile')));
        $deviceName = (string) ($request->device_name ?? $request->header('User-Agent', 'mobile_app'));
        $challengeId = $request->input('challenge_id');

        // Only allow unified_auth (or legacy login) purposes; explicitly forbid deletion/password_reset reuse
        $purpose = 'unified_auth';
        if (!empty($challengeId)) {
            $chPurpose = \App\Models\OtpChallenge::where('challenge_id', $challengeId)->value('purpose');
            if ($chPurpose === 'login') {
                $purpose = 'login';
            }
        }

        $resolved = $this->unifiedOtpAuthService->verifyOtpAndResolveAction(
            $phoneInput,
            (string) $request->otp,
            $challengeId,
            $purpose,
            $deviceName,
            true
        );

        if (!$resolved['ok']) {
            return response()->json([
                'status'             => false,
                'next_action'        => $resolved['next_action'] ?? null,
                'attempts_remaining' => $resolved['attempts_remaining'] ?? null,
                'message'            => $resolved['message'],
            ], $resolved['status']);
        }

        if ($resolved['next_action'] === AuthNextAction::LOGIN_SUCCESS->value) {
            /** @var User $user */
            $user = $resolved['user'];
            $this->recordLoginHistory($user, $request, 'otp');

            return response()->json([
                'status'  => true,
                'message' => $resolved['message'],
                'data'    => [
                    'next_action' => AuthNextAction::LOGIN_SUCCESS->value,
                    'token'       => $resolved['token'],
                    'token_type'  => 'Bearer',
                    'user'        => $this->formatUserResponse($user, true),
                ],
            ], 200);
        }

        return response()->json([
            'status'  => true,
            'message' => $resolved['message'],
            'data'    => array_filter([
                'next_action'        => $resolved['next_action'],
                'is_registered'      => $resolved['is_registered'] ?? null,
                'phone'              => $resolved['phone'] ?? null,
                'challenge_id'       => $resolved['challenge_id'] ?? null,
                'registration_token' => $resolved['registration_token'] ?? null,
                'verification_token' => $resolved['verification_token'] ?? null,
                'resume_token'       => $resolved['resume_token'] ?? null,
                'reactivation_token' => $resolved['reactivation_token'] ?? null,
                'registration_step'  => $resolved['registration_step'] ?? null,
            ], fn ($v) => $v !== null),
        ], 200);
    }

    /**
     * Verify OTP & Login (Alias for loginWithOtp)
     * POST /api/v1/auth/verify-otp
     */
    public function verifyOtp(Request $request): JsonResponse
    {
        return $this->loginWithOtp($request);
    }

    /**
     * Get Current Authenticated User Profile
     * GET /api/v1/auth/me
     */
    public function me(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user()->load(['profile', 'primaryPhoto', 'subscription', 'familyDetail', 'horoscopeDetail', 'partnerPreference']);

        return response()->json([
            'status' => true,
            'data'   => [
                'user' => $this->formatUserResponse($user, true),
            ],
        ], 200);
    }

    /**
     * Mobile App User Logout (Revoke Current Token)
     * POST /api/v1/auth/logout
     */
    public function logout(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        if ($user && $user->currentAccessToken()) {
            $user->currentAccessToken()->delete();
        }

        return response()->json([
            'status'  => true,
            'message' => 'Logged out successfully.',
        ], 200);
    }

    /**
     * Logout from All Devices (Revoke All Tokens)
     * POST /api/v1/auth/logout-all
     */
    public function logoutAll(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        if ($user) {
            $user->tokens()->delete();
        }

        return response()->json([
            'status'  => true,
            'message' => 'Logged out from all devices successfully.',
        ], 200);
    }

    /**
     * Change Password
     * POST /api/v1/auth/change-password
     */
    public function changePassword(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'current_password' => 'required|string',
            'new_password'     => 'required|string|min:8|confirmed',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status'  => false,
                'message' => 'Validation Error',
                'errors'  => $validator->errors(),
            ], 422);
        }

        $rawReferralCode = trim((string) ($request->input('referral_code') ?? $request->input('ref_code') ?? ''));
        if ($rawReferralCode !== '' && !app(\App\Services\ReferralService::class)->resolveReferrerByCode($rawReferralCode)) {
            return response()->json([
                'status'  => false,
                'message' => 'Invalid or inactive referral code.',
                'errors'  => ['referral_code' => ['Invalid or inactive referral code.']],
            ], 422);
        }

        /** @var User $user */
        $user = $request->user();

        if (!Hash::check($request->current_password, $user->password)) {
            return response()->json([
                'status'  => false,
                'message' => 'Your current password is incorrect.',
            ], 400);
        }

        $user->update([
            'password' => Hash::make($request->new_password),
        ]);

        return response()->json([
            'status'  => true,
            'message' => 'Password changed successfully.',
        ], 200);
    }

    /**
     * Format User Object for Standardized API Response
     */
    public function formatUserResponse(User $user, bool $fullProfile = false): array
    {
        $hasActiveSub = $user->hasActiveSubscription();
        $activeSub = ($user->subscription && $user->subscription->isActive() && $hasActiveSub)
            ? $user->subscription
            : null;

        $data = [
            'id'                      => $user->id,
            'public_id'               => $user->public_id,
            'referral_code'           => $user->referral_code,
            'referred_by_code'        => $user->referred_by_code,
            'profile_id'              => $user->profile_id,
            'name'                    => $user->name,
            'email'                   => $user->email,
            'phone'                   => $user->phone,
            'gender'                  => $user->gender,
            'role'                    => $user->role,
            'status'                  => $user->status,
            'is_active'               => (bool) $user->is_active,
            'is_premium'              => $hasActiveSub,
            'has_active_subscription' => $hasActiveSub,
            'phone_verified'          => (bool) $user->phone_verified,
            'is_verified_profile'     => (bool) $user->is_verified_profile,
            'verification_status'     => is_string($user->verification_status)
                ? $user->verification_status
                : ($user->verification_status?->value ?? 'pending'),
            'photo_url'               => $user->photo_url,
            'last_seen_at'            => $user->last_seen_at?->toIso8601String(),
            'created_at'              => $user->created_at?->toIso8601String(),
        ];

        if ($fullProfile) {
            $profileData = $user->profile ? $user->profile->toArray() : null;
            if ($profileData !== null) {
                $profileData['is_premium'] = $hasActiveSub;
            }
            $data['profile']            = $profileData;
            $data['family_detail']      = $user->familyDetail;
            $data['horoscope_detail']   = $user->horoscopeDetail;
            $data['partner_preference'] = $user->partnerPreference;
            $data['subscription']       = $activeSub;
        }

        return $data;
    }

    /**
     * Helper to Record User Login History
     */
    private function recordLoginHistory(User $user, Request $request, string $method = 'password'): void
    {
        try {
            $userAgent = $request->userAgent() ?? '';
            $platform = 'mobile';
            if (str_contains(strtolower($userAgent), 'android')) {
                $platform = 'android';
            } elseif (str_contains(strtolower($userAgent), 'iphone') || str_contains(strtolower($userAgent), 'ipad') || str_contains(strtolower($userAgent), 'ios')) {
                $platform = 'ios';
            }

            LoginHistory::create([
                'user_id'      => $user->id,
                'ip_address'   => $request->ip() ?? '127.0.0.1',
                'device_type'  => 'mobile',
                'platform'     => $platform,
                'browser'      => 'Mobile App',
                'user_agent'   => $userAgent,
                'login_method' => $method,
                'status'       => 'success',
            ]);
        } catch (\Throwable $e) {
            // Ignore login history logging failures
        }
    }

    /**
     * Send Password Reset Link / OTP
     * POST /api/v1/auth/forgot-password
     */
    public function forgotPassword(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'login' => 'required_without_all:phone,email|nullable|string',
            'phone' => 'required_without_all:login,email|nullable|string',
            'email' => 'required_without_all:login,phone|nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status'  => false,
                'message' => 'Please provide your registered mobile number or email address.',
                'errors'  => $validator->errors(),
            ], 422);
        }

        $input = trim((string) ($request->input('phone') ?? $request->input('email') ?? $request->input('login')));

        $isEmail = filter_var($input, FILTER_VALIDATE_EMAIL);

        if ($isEmail) {
            $user = User::where('email', $input)->first();
            if (!$user) {
                return response()->json([
                    'status'  => false,
                    'message' => 'No user found with the provided email address.',
                ], 404);
            }

            $status = Password::sendResetLink(['email' => $user->email]);

            return response()->json([
                'status'  => $status === Password::RESET_LINK_SENT,
                'message' => $status === Password::RESET_LINK_SENT
                    ? 'Password reset link has been emailed to your address.'
                    : __($status),
                'data'    => [
                    'type'  => 'email',
                    'email' => $user->email,
                ],
            ], $status === Password::RESET_LINK_SENT ? 200 : 400);
        } else {
            $cleanPhone = preg_replace('/[^0-9]/', '', $input);
            if (strlen($cleanPhone) === 12 && str_starts_with($cleanPhone, '91')) {
                $cleanPhone = substr($cleanPhone, 2);
            } elseif (strlen($cleanPhone) === 11 && str_starts_with($cleanPhone, '0')) {
                $cleanPhone = substr($cleanPhone, 1);
            }

            $user = User::byActivePhone($cleanPhone)->first();

            if (!$user) {
                return response()->json([
                    'status'  => false,
                    'message' => 'No account found with the provided mobile number.',
                ], 404);
            }

            $issued = $this->otpService->issueChallenge(
                $cleanPhone,
                'password_reset',
                $user,
                $request->ip(),
                $request->userAgent()
            );

            if (!$issued['ok']) {
                return response()->json([
                    'status'      => false,
                    'retry_after' => $issued['retry_after'] ?? null,
                    'message'     => $issued['message'],
                ], $issued['status']);
            }

            return response()->json([
                'status'  => true,
                'message' => 'Password reset OTP has been sent to your mobile number.',
                'data'    => [
                    'type'                    => 'phone',
                    'challenge_id'            => $issued['challenge_id'],
                    'phone'                   => $issued['phone'],
                    'expires_in_seconds'      => $issued['expires_in_seconds'],
                    'expires_in_minutes'      => $issued['expires_in_minutes'],
                    'resend_cooldown_seconds' => $issued['resend_cooldown_seconds'],
                    'sms_status'              => $issued['sms_status'],
                ],
            ]);
        }
    }

    /**
     * Reset Password via Token or Mobile OTP
     * POST /api/v1/auth/reset-password
     */
    public function resetPassword(Request $request): JsonResponse
    {
        $hasToken = $request->filled('token') && $request->filled('email');

        if ($hasToken) {
            $validator = Validator::make($request->all(), [
                'token'    => 'required|string',
                'email'    => 'required|email|exists:users,email',
                'password' => 'required|string|min:8|confirmed',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'status'  => false,
                    'message' => 'Validation Error',
                    'errors'  => $validator->errors(),
                ], 422);
            }

            $status = Password::reset(
                $request->only('email', 'password', 'password_confirmation', 'token'),
                function (User $user, string $password) {
                    $user->forceFill([
                        'password'       => Hash::make($password),
                        'remember_token' => Str::random(60),
                    ])->save();
                    app(\App\Services\EmailNotificationService::class)->sendPasswordChanged($user);
                }
            );

            if ($status === Password::PASSWORD_RESET) {
                return response()->json([
                    'status'  => true,
                    'message' => 'Your password has been reset successfully. You can now log in.',
                ]);
            }

            return response()->json([
                'status'  => false,
                'message' => __($status),
            ], 400);
        } else {
            $validator = Validator::make($request->all(), [
                'phone'        => 'required|string',
                'otp'          => 'required|string|size:6',
                'challenge_id' => 'nullable|uuid',
                'password'     => 'required|string|min:8|confirmed',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'status'  => false,
                    'message' => 'Validation Error',
                    'errors'  => $validator->errors(),
                ], 422);
            }

            $phoneInput = trim($request->phone);
            $cleanPhone = $this->otpService->normalizePhone($phoneInput);

            $user = User::byActivePhone($cleanPhone)->first();

            if (!$user) {
                return response()->json([
                    'status'  => false,
                    'message' => 'User not found with the provided mobile number.',
                ], 404);
            }

            $verified = $this->otpService->verifyChallenge(
                $cleanPhone,
                (string) $request->otp,
                'password_reset',
                $request->input('challenge_id')
            );

            if (!$verified['ok']) {
                return response()->json([
                    'status'             => false,
                    'attempts_remaining' => $verified['attempts_remaining'] ?? null,
                    'message'            => $verified['message'],
                    'errors'             => ['otp' => [$verified['message']]],
                ], $verified['status'] === 429 ? 429 : 422);
            }

            $user->update([
                'password'       => Hash::make($request->password),
                'otp'            => null,
                'otp_expires_at' => null,
            ]);

            $user->tokens()->delete();

            return response()->json([
                'status'  => true,
                'message' => 'Password reset successfully. You can now log in with your new password.',
            ]);
        }
    }
}
