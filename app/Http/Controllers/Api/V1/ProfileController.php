<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\FamilyDetail;
use App\Models\HoroscopeDetail;
use App\Models\PartnerPreference;
use App\Models\Photo;
use App\Models\Profile;
use App\Models\User;
use App\Services\MatchingService;
use App\Services\MediaSecurityService;
use App\Services\ProfileVisibilityService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use App\Services\UserLifecycleService;

use App\Traits\NormalizesProfileInput;

class ProfileController extends Controller
{
    use NormalizesProfileInput;

    protected MatchingService $matchingService;

    public function __construct(MatchingService $matchingService)
    {
        $this->matchingService = $matchingService;
    }

    /**
     * Get Current User Full Profile ("My Profile")
     * GET /api/v1/profile
     * GET /api/v1/profile/me
     */
    public function me(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user()->load([
            'profile.community',
            'familyDetail',
            'horoscopeDetail',
            'partnerPreference',
            'photos',
            'subscription',
        ]);

        $completion = app(\App\Services\ProfileCompletionService::class)->calculate($user);

        return response()->json([
            'status' => true,
            'data'   => [
                'user' => [
                    'id'                  => $user->id,
                    'public_id'           => $user->public_id,
                    'profile_id'          => $user->profile_id,
                    'name'                => $user->name,
                    'email'               => $user->email,
                    'phone'               => $user->phone,
                    'gender'              => $user->gender,
                    'role'                => $user->role,
                    'status'              => $user->status,
                    'is_active'           => (bool) $user->is_active,
                    'is_profile_paused'   => (bool) $user->is_profile_paused,
                    'phone_verified'      => (bool) $user->phone_verified,
                    'is_verified_profile' => (bool) $user->is_verified_profile,
                    'verification_status' => is_string($user->verification_status)
                        ? $user->verification_status
                        : ($user->verification_status?->value ?? 'pending'),
                    'photo_url'           => $user->photo_url,
                    'last_seen_at'        => $user->last_seen_at?->toIso8601String(),
                    'created_at'          => $user->created_at?->toIso8601String(),
                ],
                'profile'             => $user->profile,
                'family_detail'       => $user->familyDetail,
                'horoscope_detail'    => $user->horoscopeDetail,
                'partner_preference'  => $user->partnerPreference,
                'photos'              => $user->photos,
                'subscription'        => $user->subscription,
                'completion'          => [
                    'percentage'         => $completion['percentage'] ?? 0,
                    'completed_sections' => $completion['completed_sections'] ?? [],
                    'missing_sections'   => $completion['missing_sections'] ?? [],
                ],
                'counts'              => [
                    'unread_notifications' => $user->unreadNotificationsCount(),
                    'unread_messages'      => $user->unreadMessagesCount(),
                    'received_interests'   => $user->receivedInterests()->where('status', 'pending')->count(),
                    'favorites'            => $user->favorites()->count(),
                    'profile_visitors'     => $user->profileVisits()->count(),
                ],
            ],
        ]);
    }

    /**
     * Show Another User Profile
     * GET /api/v1/profiles/{id}
     */
    public function show(Request $request, int $id): JsonResponse
    {
        /** @var User $authUser */
        $authUser = $request->user();

        $targetUser = User::with([
            'profile.community',
            'familyDetail',
            'horoscopeDetail',
            'partnerPreference',
            'photos' => fn($q) => $q->where('is_approved', true)->orderBy('sort_order'),
        ])->find($id);

        if (!$targetUser || !$targetUser->isOperable() || ($targetUser->isAdmin() && $authUser->id !== $targetUser->id && !$authUser->isAdmin())) {
            return response()->json([
                'status'  => false,
                'message' => 'Profile not found or is no longer active.',
            ], 404);
        }

        $isSelfOrAdmin = ($authUser->id === $targetUser->id) || $authUser->isAdmin();
        $isMutuallyAccepted = $isSelfOrAdmin || $authUser->hasMutualAcceptanceWith($targetUser->id);

        if ($targetUser->is_profile_paused && !$isSelfOrAdmin && !$authUser->hasMutualAcceptanceWith($targetUser->id)) {
            return response()->json([
                'status'  => false,
                'message' => 'This profile is currently paused by the member.',
            ], 404);
        }

        // Check if blocked
        if ($authUser->hasBlockedUser($targetUser->id) || $targetUser->hasBlockedUser($authUser->id)) {
            return response()->json([
                'status'  => false,
                'message' => 'Profile is unavailable.',
            ], 403);
        }

        // Calculate Match Score
        $matchDetails = $this->matchingService->evaluateMatch($authUser, $targetUser);

        // Check relationship status (both directions for mutual acceptance)
        $sentInterest = \App\Models\Interest::where('sender_id', $authUser->id)
            ->where('receiver_id', $targetUser->id)
            ->first();
        $receivedInterest = \App\Models\Interest::where('sender_id', $targetUser->id)
            ->where('receiver_id', $authUser->id)
            ->first();
        $interest = $sentInterest ?? $receivedInterest;
        $isFavorited = $authUser->hasFavorited($targetUser->id);

        // Record profile visit if not self and viewer is not an admin
        if ($authUser->id !== $targetUser->id && !$authUser->isAdmin()) {
            DB::table('profile_visitors')->updateOrInsert(
                ['profile_owner_id' => $targetUser->id, 'visitor_id' => $authUser->id],
                ['updated_at' => now(), 'created_at' => now()]
            );

            // In-app Notification & Email for Profile View (Debounced to once per 6 hours)
            try {
                $recentNotif = \App\Models\UserNotification::where('user_id', $targetUser->id)
                    ->where('from_user_id', $authUser->id)
                    ->where('type', 'profile_viewed')
                    ->where('created_at', '>=', now()->subHours(6))
                    ->first();

                if (!$recentNotif) {
                    \App\Models\UserNotification::create([
                        'user_id'      => $targetUser->id,
                        'from_user_id' => $authUser->id,
                        'type'         => 'profile_viewed',
                        'title'        => 'Profile Viewed',
                        'message'      => "{$authUser->name} viewed your profile.",
                        'link'         => '/profile/' . ($authUser->public_id ?? $authUser->id),
                    ]);

                    // Defer email + push notification until after response is sent so profile screen opens instantly
                    $targetIdForNotify = $targetUser->id;
                    $viewerIdForNotify = $authUser->id;
                    dispatch(function () use ($targetIdForNotify, $viewerIdForNotify) {
                        $tUser = User::find($targetIdForNotify);
                        $vUser = User::find($viewerIdForNotify);
                        if (!$tUser || !$vUser) {
                            return;
                        }
                        if (!empty($tUser->email)) {
                            try {
                                \Illuminate\Support\Facades\Mail::to($tUser->email)->send(
                                    new \App\Mail\ProfileViewedMail($tUser, $vUser)
                                );
                            } catch (\Throwable $e) {
                                \Illuminate\Support\Facades\Log::warning('ProfileViewedMail error: ' . $e->getMessage());
                            }
                        }
                        try {
                            \App\Services\FirebaseNotificationService::sendProfileView($tUser->id, $vUser);
                        } catch (\Throwable $e) {
                            \Illuminate\Support\Facades\Log::warning('FCM profile_view push failed: ' . $e->getMessage());
                        }
                    })->afterResponse();
                }
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::warning('Profile visit notification/mail error: ' . $e->getMessage());
            }
        }

        $visibilityService = app(ProfileVisibilityService::class);
        $contactFields = $visibilityService->getVisibleContactFields($authUser, $targetUser);
        $canViewContact = $contactFields['can_view'];
        $canViewFamily = $isMutuallyAccepted && $visibilityService->canViewFamilyDetails($authUser, $targetUser);
        $canViewHoroscope = $isMutuallyAccepted && $visibilityService->canViewHoroscope($authUser, $targetUser);
        $photoAccess = $visibilityService->getPhotoAccess($authUser, $targetUser);
        $privacyFlags = $visibilityService->getPrivacyFlagsForViewer($authUser, $targetUser);
        $messageAccess = $isSelfOrAdmin ? ['allowed' => true] : $visibilityService->canMessageTarget($authUser, $targetUser);

        $targetUser->makeHidden(['fcm_token']);
        if (!$canViewContact) {
            $targetUser->makeHidden(['phone', 'email']);
        } else {
            if ($contactFields['phone'] === null) {
                $targetUser->makeHidden(['phone']);
            }
            if ($contactFields['email'] === null) {
                $targetUser->makeHidden(['email']);
            }
        }

        // Before mutual acceptance, expose only basic profile details (hide family, horoscope, preferences, extra gallery)
        if (!$canViewFamily) {
            $targetUser->setRelation('familyDetail', null);
        }
        if (!$canViewHoroscope) {
            $targetUser->setRelation('horoscopeDetail', null);
        }
        if (!$isMutuallyAccepted) {
            $targetUser->setRelation('partnerPreference', null);
            $primaryPhotos = $targetUser->photos->where('is_primary', true)->values();
            $targetUser->setRelation('photos', $primaryPhotos);
        }
        if ($photoAccess['is_photo_hidden']) {
            $targetUser->setRelation('photos', collect());
        }

        $userPayload = $targetUser->toArray();
        $userPayload['photo_url'] = $visibilityService->getViewerPhotoUrl($authUser, $targetUser);
        $userPayload['profile'] = $visibilityService->maskProfileFields($authUser, $targetUser, $userPayload['profile'] ?? null);
        $userPayload = array_merge($userPayload, $privacyFlags);

        $photosPayload = collect($userPayload['photos'] ?? [])->map(function ($photoItem) use ($visibilityService, $authUser, $targetUser, $photoAccess) {
            if ($photoAccess['is_photo_hidden']) {
                return null;
            }
            if (!empty($photoItem['url'])) {
                $photoItem['url'] = $visibilityService->signStreamUrl($photoItem['url'], $authUser, $targetUser);
            }
            return $photoItem;
        })->filter()->values();
        $userPayload['photos'] = $photosPayload->all();

        return response()->json([
            'status' => true,
            'data'   => array_merge([
                'user'                  => $userPayload,
                'photos'                => $photosPayload,
                'match_score'           => $matchDetails['score'],
                'match_details'         => $matchDetails,
                'is_favorited'          => $isFavorited,
                'is_mutually_accepted'  => $isMutuallyAccepted,
                'can_view_full_profile' => $isMutuallyAccepted,
                'can_message'           => (bool) ($messageAccess['allowed'] ?? false),
                'message_block_code'    => $messageAccess['code'] ?? null,
                'message_block_reason'  => $messageAccess['message'] ?? null,
                'sent_interest'         => $sentInterest ? [
                    'id'      => $sentInterest->id,
                    'status'  => $sentInterest->status,
                    'sent_at' => $sentInterest->created_at?->toIso8601String(),
                ] : null,
                'received_interest'     => $receivedInterest ? [
                    'id'      => $receivedInterest->id,
                    'status'  => $receivedInterest->status,
                    'sent_at' => $receivedInterest->created_at?->toIso8601String(),
                ] : null,
                'interest'              => $interest ? [
                    'id'          => $interest->id,
                    'status'      => $interest->status,
                    'is_sender'   => $interest->sender_id === $authUser->id,
                    'sent_at'     => $interest->created_at?->toIso8601String(),
                ] : null,
            ], $privacyFlags),
        ]);
    }

    /**
     * Update Profile Details
     * PUT /api/v1/profile
     */
    public function update(Request $request): JsonResponse
    {
        $request->merge($this->normalizeProfileInput($request));

        /** @var User $user */
        $user = $request->user();
        $effectiveReligion = $request->input('religion') ?? $user->profile?->religion;

        $validator = Validator::make($request->all(), [
            'name'              => 'sometimes|required|string|max:150',
            'phone'             => 'sometimes|required|string|max:15|unique:users,phone,' . $user->id,
            'profile_for'       => 'sometimes|nullable|string|max:50',
            'dob'               => 'sometimes|nullable|date|before:-18 years',
            'religion'          => 'sometimes|nullable|string|max:100',
            'community_id'      => ['sometimes', 'nullable', 'exists:communities,id', new \App\Rules\CommunityBelongsToReligion($effectiveReligion)],
            'mother_tongue'     => 'sometimes|nullable|string|max:100',
            'education'         => 'sometimes|nullable|string|max:100',
            'education_field'   => 'sometimes|nullable|string|max:150',
            'college'           => 'sometimes|nullable|string|max:200',
            'occupation'        => 'sometimes|nullable|string|max:100',
            'work_status'       => 'sometimes|nullable|string|max:50',
            'work_experience'   => 'sometimes|nullable|string|max:50',
            'company'           => 'sometimes|nullable|string|max:200',
            'job_title'         => 'sometimes|nullable|string|max:200',
            'income'            => 'sometimes|nullable|string|max:50',
            'country'           => 'sometimes|nullable|string|max:100',
            'state'             => 'sometimes|nullable|string|max:100',
            'city'              => 'sometimes|nullable|string|max:100',
            'pincode'           => 'sometimes|nullable|string|max:20',
            'height'            => 'sometimes|nullable|string|max:50',
            'weight'            => 'sometimes|nullable|string|max:50',
            'body_type'         => 'sometimes|nullable|string|max:50',
            'complexion'        => 'sometimes|nullable|string|max:50',
            'diet'              => 'sometimes|nullable|string|max:50',
            'smoking'           => 'sometimes|nullable|string|max:50',
            'drinking'          => 'sometimes|nullable|string|max:50',
            'about'             => 'sometimes|nullable|string|max:1000',
            'marital_status'    => 'sometimes|nullable|string|max:50',
            'have_children'     => 'sometimes|nullable|boolean',
            'hobbies'           => 'sometimes|nullable',
            'family_type'       => 'sometimes|nullable|string|max:50',
            'family_values'     => 'sometimes|nullable|string|max:50',
            'family_status'     => 'sometimes|nullable|string|max:50',
            'father_occupation' => 'sometimes|nullable|string|max:100',
            'mother_occupation' => 'sometimes|nullable|string|max:100',
            'brothers_count'    => 'sometimes|nullable|integer|min:0|max:20',
            'married_brothers'  => 'sometimes|nullable|integer|min:0|max:20',
            'sisters_count'     => 'sometimes|nullable|integer|min:0|max:20',
            'married_sisters'   => 'sometimes|nullable|integer|min:0|max:20',
            'native_place'      => 'sometimes|nullable|string|max:150',
            'family_location'   => 'sometimes|nullable|string|max:150',
            'family_about'      => 'sometimes|nullable|string|max:500',
            'rashi'             => 'sometimes|nullable|string|max:100',
            'nakshatra'         => 'sometimes|nullable|string|max:100',
            'manglik'           => 'sometimes|nullable|string|max:50',
            'gotra'             => 'sometimes|nullable|string|max:100',
            'birth_place'       => 'sometimes|nullable|string|max:150',
            'birth_time'        => 'sometimes|nullable|string|max:50',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status'  => false,
                'message' => 'Validation Error',
                'errors'  => $validator->errors(),
            ], 422);
        }

        try {
            DB::transaction(function () use ($user, $request) {
                // Update User table fields
                $userUpdates = array_filter([
                    'name'   => $request->name,
                    'phone'  => $request->phone,
                    'gender' => $request->filled('gender') ? strtolower((string) $request->gender) : null,
                ], fn($val) => !is_null($val) && $val !== '');
                if (!empty($userUpdates)) {
                    $user->update($userUpdates);
                }

                // Update Profile
                $hobbiesFormatted = is_array($request->hobbies)
                    ? implode(', ', array_filter($request->hobbies))
                    : $request->hobbies;

                $profileData = array_filter([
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
                    'pincode'         => $request->pincode,
                    'height'          => $request->height,
                    'weight'          => $request->weight,
                    'body_type'       => $request->body_type,
                    'complexion'      => $request->complexion,
                    'diet'            => $request->diet,
                    'smoking'         => $request->smoking,
                    'drinking'        => $request->drinking,
                    'marital_status'  => $request->marital_status,
                    'bio'             => $request->about,
                    'hobbies'         => $hobbiesFormatted,
                ], fn($val) => !is_null($val));

                if ($request->has('have_children')) {
                    $rawHc = $request->input('have_children');
                    $profileData['have_children'] = ($rawHc === null || $rawHc === '') ? false : $request->boolean('have_children');
                }
                if (!empty($profileData)) {
                    $profile = Profile::updateOrCreate(['user_id' => $user->id], $profileData);
                    $profile->updateCompletion();
                }

                // Update Family Detail if provided
                if ($request->hasAny([
                    'family_type', 'family_values', 'family_status', 'father_occupation',
                    'mother_occupation', 'brothers_count', 'married_brothers',
                    'sisters_count', 'married_sisters', 'native_place',
                    'family_location', 'family_about',
                ])) {
                    FamilyDetail::updateOrCreate(['user_id' => $user->id], array_filter([
                        'family_type'       => $request->family_type,
                        'family_values'     => $request->family_values,
                        'family_status'     => $request->family_status,
                        'father_occupation' => $request->father_occupation,
                        'mother_occupation' => $request->mother_occupation,
                        'brothers_count'    => $request->brothers_count,
                        'married_brothers'  => $request->married_brothers,
                        'sisters_count'     => $request->sisters_count,
                        'married_sisters'   => $request->married_sisters,
                        'native_place'      => $request->native_place,
                        'family_location'   => $request->family_location,
                        'family_about'      => $request->family_about,
                    ], fn($v) => !is_null($v)));
                }

                // Update Horoscope Detail if provided
                if ($request->hasAny(['rashi', 'nakshatra', 'manglik', 'gotra', 'birth_place', 'birth_time'])) {
                    HoroscopeDetail::updateOrCreate(['user_id' => $user->id], array_filter([
                        'rashi'       => $request->rashi,
                        'nakshatra'   => $request->nakshatra,
                        'manglik'     => $request->manglik,
                        'gotra'       => $request->gotra,
                        'birth_place' => $request->birth_place,
                        'birth_time'  => $request->birth_time,
                    ], fn($v) => !is_null($v)));
                }

                // Update Partner Preferences if provided
                if ($request->hasAny(['pref_age_min', 'pref_age_max', 'pref_religion', 'pref_education', 'pref_occupation'])) {
                    PartnerPreference::updateOrCreate(['user_id' => $user->id], array_filter([
                        'age_from'       => $request->pref_age_min,
                        'age_to'         => $request->pref_age_max,
                        'height_from'    => $request->pref_height_min,
                        'height_to'      => $request->pref_height_max,
                        'religion'       => $request->pref_religion,
                        'education'      => $request->pref_education,
                        'profession'     => $request->pref_occupation,
                        'industry'       => $request->pref_industry,
                        'diet'           => $request->pref_diet,
                        'family_type'    => $request->pref_family_type,
                        'family_values'  => $request->pref_family_values,
                    ], fn($v) => !is_null($v)));
                }
            });

            $user->touch();
            \Illuminate\Support\Facades\Cache::forget("user_profile_{$user->id}");
            \Illuminate\Support\Facades\Cache::forget("user_photos_{$user->id}");

            return response()->json([
                'status'  => true,
                'message' => 'Profile updated successfully.',
                'data'    => [
                    'user' => $user->fresh(['profile.community', 'familyDetail', 'horoscopeDetail', 'partnerPreference']),
                ],
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status'  => false,
                'message' => 'Failed to update profile: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Upload Photo to User Gallery
     * POST /api/v1/profile/photos
     */
    /**
     * Upload Photo to User Gallery (Supports file upload & base64, multiple input keys)
     * POST /api/v1/profile/photos
     */
    public function uploadPhoto(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        // Check max 10 photos
        if ($user->photos()->count() >= 10) {
            return response()->json([
                'status'  => false,
                'message' => 'You can upload a maximum of 10 photos in your gallery.',
            ], 400);
        }

        // 1. Detect file from various standard mobile keys
        $file = $request->file('profile_photo')
            ?? $request->file('profile_image')
            ?? $request->file('photo')
            ?? $request->file('image')
            ?? $request->file('file')
            ?? $request->file('avatar')
            ?? $request->file('picture');

        $base64Input = $request->input('base64')
            ?? $request->input('image_base64')
            ?? $request->input('profile_photo_base64')
            ?? ($request->isJson() ? ($request->input('profile_photo') ?? $request->input('photo') ?? $request->input('image') ?? $request->input('avatar')) : null);

        $photoPath = null;
        $originalName = 'mobile_upload_' . time() . '.jpg';

        if ($file instanceof \Illuminate\Http\UploadedFile) {
            $validator = Validator::make(['file' => $file], [
                'file' => 'required|file|mimes:jpeg,jpg,png,webp,gif,heic,heif,bmp|max:15360',
            ], [
                'file.max'   => 'Photo size cannot exceed 15MB.',
                'file.mimes' => 'Photo must be an image (JPEG, PNG, WEBP, GIF, HEIC, or BMP).',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'status'  => false,
                    'message' => 'Validation Error',
                    'errors'  => $validator->errors(),
                ], 422);
            }

            $cropData = null;
            if ($request->has('crop_data')) {
                $rawCrop = $request->input('crop_data');
                $cropData = is_array($rawCrop) ? $rawCrop : json_decode($rawCrop, true);
            }

            $originalName = preg_replace('/[^a-zA-Z0-9._-]/', '', $file->getClientOriginalName() ?: $originalName);
            $photoPath = app(MediaSecurityService::class)->sanitizeAndStorePhoto($file, $user->id, $cropData);
        } elseif (is_string($base64Input) && strlen($base64Input) > 100) {
            $photoPath = app(MediaSecurityService::class)->sanitizeAndStoreFromBase64($base64Input, $user->id);
        } else {
            return response()->json([
                'status'  => false,
                'message' => 'No valid photo provided. Please send a photo file (multipart/form-data with key "photo" or "image") or a base64 string.',
                'errors'  => ['photo' => ['Please select an image file to upload.']],
            ], 422);
        }

        if (!$photoPath) {
            return response()->json([
                'status'  => false,
                'message' => 'The uploaded photo could not be processed. Please try another image format.',
            ], 400);
        }

        $isPrimary = $request->boolean('is_primary') || $user->photos()->count() === 0;

        if ($isPrimary) {
            $user->photos()->update(['is_primary' => false]);
            $user->update(['profile_photo' => $photoPath]);
        }

        $photo = Photo::create([
            'user_id'       => $user->id,
            'path'          => $photoPath,
            'original_name' => $originalName,
            'is_primary'    => $isPrimary,
            'is_approved'   => true,
            'sort_order'    => $user->photos()->count(),
        ]);

        return response()->json([
            'status'  => true,
            'message' => 'Photo uploaded successfully.',
            'data'    => [
                'photo'     => $photo->fresh(),
                'photo_url' => $photo->url,
                'user'      => [
                    'id'            => $user->id,
                    'profile_photo' => $user->fresh()->profile_photo,
                    'photo_url'     => $user->fresh()->photo_url,
                ],
            ],
        ], 201);
    }

    /**
     * Directly Upload and Update Profile Image / Avatar
     * POST /api/v1/profile/photo
     * POST /api/v1/profile/photo/update
     * POST /api/v1/profile/avatar
     * POST /api/v1/profile/image
     */
    public function uploadAvatar(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        if (!$user) {
            return response()->json([
                'status'  => false,
                'success' => false,
                'message' => 'Unauthenticated.',
            ], 401);
        }

        $file = $request->file('profile_photo')
            ?? $request->file('profile_image')
            ?? $request->file('photo')
            ?? $request->file('image')
            ?? $request->file('avatar')
            ?? $request->file('file')
            ?? $request->file('picture');

        $base64Input = $request->input('base64')
            ?? $request->input('image_base64')
            ?? $request->input('profile_photo_base64')
            ?? ($request->isJson() ? ($request->input('profile_photo') ?? $request->input('photo') ?? $request->input('image') ?? $request->input('avatar')) : null);

        $photoPath = null;
        $originalName = 'profile_photo_' . time() . '.jpg';

        if ($file instanceof \Illuminate\Http\UploadedFile) {
            $validator = Validator::make(['file' => $file], [
                'file' => 'required|file|mimes:jpeg,jpg,png,webp,gif,heic,heif,bmp|max:15360',
            ], [
                'file.max'   => 'Photo size cannot exceed 15MB.',
                'file.mimes' => 'Photo must be an image (JPEG, PNG, WEBP, GIF, HEIC, or BMP).',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'status'  => false,
                    'success' => false,
                    'message' => 'Validation Error',
                    'errors'  => $validator->errors(),
                ], 422);
            }

            $cropData = null;
            if ($request->has('crop_data')) {
                $rawCrop = $request->input('crop_data');
                $cropData = is_array($rawCrop) ? $rawCrop : json_decode($rawCrop, true);
            }

            $originalName = preg_replace('/[^a-zA-Z0-9._-]/', '', $file->getClientOriginalName() ?: $originalName);
            $photoPath = app(MediaSecurityService::class)->sanitizeAndStorePhoto($file, $user->id, $cropData);
        } elseif (is_string($base64Input) && strlen($base64Input) > 100) {
            $photoPath = app(MediaSecurityService::class)->sanitizeAndStoreFromBase64($base64Input, $user->id);
        } else {
            return response()->json([
                'status'  => false,
                'success' => false,
                'message' => 'No valid photo provided. Please send a photo file (multipart/form-data with key "profile_photo", "photo", "image", or "avatar") or a base64 string.',
                'errors'  => ['profile_photo' => ['Please select an image file to upload.']],
            ], 422);
        }

        if (!$photoPath) {
            return response()->json([
                'status'  => false,
                'success' => false,
                'message' => 'The uploaded photo could not be processed. Please try another image format.',
            ], 400);
        }

        // If gallery already has 10 photos, replace current primary or remove oldest
        if ($user->photos()->count() >= 10) {
            $oldPrimary = $user->photos()->where('is_primary', true)->first();
            if ($oldPrimary) {
                Storage::disk('local')->delete($oldPrimary->path);
                Storage::disk('public')->delete($oldPrimary->path);
                $oldPrimary->delete();
            } else {
                $oldest = $user->photos()->oldest()->first();
                if ($oldest) {
                    Storage::disk('local')->delete($oldest->path);
                    Storage::disk('public')->delete($oldest->path);
                    $oldest->delete();
                }
            }
        }

        $user->photos()->update(['is_primary' => false]);

        $photo = Photo::create([
            'user_id'       => $user->id,
            'path'          => $photoPath,
            'original_name' => $originalName,
            'is_primary'    => true,
            'is_approved'   => true,
            'sort_order'    => 0,
        ]);

        $user->update(['profile_photo' => $photoPath]);
        $user->touch();
        $user->profile?->updateCompletion();

        return response()->json([
            'status'  => true,
            'success' => true,
            'message' => 'Profile image updated successfully.',
            'data'    => [
                'photo_id'           => $photo->id,
                'profile_photo'      => $photoPath,
                'photo_url'          => $user->fresh()->photo_url,
                'profile_completion' => $user->fresh()->profile?->profile_completion ?? 0,
                'user'               => [
                    'id'                 => $user->id,
                    'name'               => $user->name,
                    'profile_photo'      => $user->fresh()->profile_photo,
                    'photo_url'          => $user->fresh()->photo_url,
                    'profile_completion' => $user->fresh()->profile?->profile_completion ?? 0,
                ],
            ],
        ], 200);
    }

    /**
     * Remove / Delete Current Profile Avatar
     * DELETE /api/v1/profile/photo
     * DELETE /api/v1/profile/avatar
     * DELETE /api/v1/profile/image
     */
    public function removeAvatar(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        if (!$user) {
            return response()->json([
                'status'  => false,
                'success' => false,
                'message' => 'Unauthenticated.',
            ], 401);
        }

        $user->update(['profile_photo' => null]);
        $user->photos()->where('is_primary', true)->update(['is_primary' => false]);

        $nextPhoto = $user->photos()->first();
        if ($nextPhoto) {
            $nextPhoto->update(['is_primary' => true]);
            $user->update(['profile_photo' => $nextPhoto->path]);
        }

        $user->profile?->updateCompletion();

        return response()->json([
            'status'  => true,
            'success' => true,
            'message' => 'Profile image removed successfully. Default avatar will be shown.',
            'data'    => [
                'profile_photo'      => $user->fresh()->profile_photo,
                'photo_url'          => $user->fresh()->photo_url,
                'profile_completion' => $user->fresh()->profile?->profile_completion ?? 0,
            ],
        ], 200);
    }

    /**
     * Batch Upload Multiple Photos at Once
     * POST /api/v1/profile/photos/batch
     */
    public function batchUploadPhotos(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $files = $request->file('photos') ?? $request->file('images') ?? [];
        if (!is_array($files) || empty($files)) {
            return response()->json([
                'status'  => false,
                'message' => 'Please provide an array of photos (e.g. photos[]).',
            ], 422);
        }

        $currentCount = $user->photos()->count();
        if ($currentCount + count($files) > 10) {
            return response()->json([
                'status'  => false,
                'message' => 'You can upload a maximum of 10 photos in total. Currently you have ' . $currentCount . ' photos.',
            ], 400);
        }

        $uploaded = [];
        $securityService = app(MediaSecurityService::class);

        foreach ($files as $file) {
            if ($file instanceof \Illuminate\Http\UploadedFile) {
                $path = $securityService->sanitizeAndStorePhoto($file, $user->id);
                if ($path) {
                    $isPrimary = ($user->photos()->count() === 0 && empty($uploaded));
                    $photo = Photo::create([
                        'user_id'       => $user->id,
                        'path'          => $path,
                        'original_name' => preg_replace('/[^a-zA-Z0-9._-]/', '', $file->getClientOriginalName()),
                        'is_primary'    => $isPrimary,
                        'is_approved'   => true,
                        'sort_order'    => $currentCount + count($uploaded),
                    ]);

                    if ($isPrimary) {
                        $user->update(['profile_photo' => $path]);
                    }

                    $uploaded[] = $photo;
                }
            }
        }

        return response()->json([
            'status'  => true,
            'message' => count($uploaded) . ' photo(s) uploaded successfully.',
            'data'    => [
                'count'  => count($uploaded),
                'photos' => $uploaded,
            ],
        ], 201);
    }

    /**
     * Delete Photo from User Gallery
     * DELETE /api/v1/profile/photos/{id}
     */
    public function deletePhoto(Request $request, int $id): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $photo = $user->photos()->find($id);

        if (!$photo) {
            return response()->json([
                'status'  => false,
                'message' => 'Photo not found.',
            ], 404);
        }

        if (Storage::disk('public')->exists($photo->path)) {
            Storage::disk('public')->delete($photo->path);
        }

        $photo->delete();

        // If primary photo was deleted, set next photo as primary
        if ($photo->is_primary) {
            $nextPhoto = $user->photos()->first();
            if ($nextPhoto) {
                $nextPhoto->update(['is_primary' => true]);
                $user->update(['profile_photo' => $nextPhoto->path]);
            } else {
                $user->update(['profile_photo' => null]);
            }
        }

        return response()->json([
            'status'  => true,
            'message' => 'Photo deleted successfully.',
        ]);
    }

    /**
     * Delete / Deactivate Profile (Marks non-active, does NOT delete permanently)
     * DELETE /api/v1/profile
     * POST /api/v1/profile/delete
     */
    /**
     * Legacy destroy proxy: permanently deletes only with dedicated deletion OTP & explicit confirmation.
     * DELETE /api/v1/profile
     * POST /api/v1/profile/delete
     */
    public function destroy(Request $request): JsonResponse
    {
        $lifecycleRequest = \App\Http\Requests\Account\PermanentDeleteAccountRequest::createFrom($request);
        $lifecycleRequest->setContainer(app())->setRedirector(app('redirect'));
        $lifecycleRequest->validateResolved();

        return app(AccountLifecycleController::class)->deleteAccount($lifecycleRequest);
    }

    /**
     * Set Existing Photo as Primary
     * PATCH /api/v1/profile/photos/{id}/primary
     * POST /api/v1/profile/photos/{id}/primary
     */
    public function setPrimaryPhoto(Request $request, int $id): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $photo = $user->photos()->find($id);
        if (!$photo) {
            return response()->json([
                'status'  => false,
                'message' => 'Photo not found in your gallery.',
            ], 404);
        }

        DB::transaction(function () use ($user, $photo) {
            $user->photos()->update(['is_primary' => false]);
            $photo->update(['is_primary' => true]);
            $user->update(['profile_photo' => $photo->path]);
        });

        return response()->json([
            'status'  => true,
            'message' => 'Primary profile photo updated successfully.',
            'data'    => [
                'photo'     => $photo->fresh(),
                'photo_url' => $user->fresh()->photo_url,
            ],
        ]);
    }

    /**
     * Format PartnerPreference model into both raw model and mobile-friendly key map.
     */
    protected function formatPreferencesResponse(PartnerPreference $pref): array
    {
        $pref->loadMissing('preferredCommunities');
        $priorities = is_array($pref->priorities) ? $pref->priorities : [];
        $firstOrDefault = function (mixed $val, string $fallback): string {
            if (is_array($val)) {
                $first = reset($val);
                return $first ? (string) $first : $fallback;
            }
            return $val ? (string) $val : $fallback;
        };

        $ageRange = ($pref->age_from && $pref->age_to)
            ? "{$pref->age_from} - {$pref->age_to} Yrs"
            : 'Any Age';

        $heightRange = ($pref->height_from && $pref->height_to)
            ? "{$pref->height_from} - {$pref->height_to}"
            : ($pref->height_from ?: 'Any Height');

        $casteName = $pref->preferredCommunities->first()?->name
            ?? ($priorities['caste'] ?? 'Open to All Castes');

        return [
            'partner_preference' => $pref,
            'preferences'        => [
                'ageRange'       => $ageRange,
                'height'         => $heightRange,
                'maritalStatus'  => $firstOrDefault($pref->marital_status, 'Open to All'),
                'motherTongue'   => $firstOrDefault($pref->mother_tongue, 'Any Language'),
                'physicalStatus' => (string) ($priorities['physicalStatus'] ?? "Doesn't Matter"),
                'religion'       => $firstOrDefault($pref->religion, 'Any Religion'),
                'caste'          => (string) $casteName,
                'manglik'        => (string) ($priorities['manglik'] ?? "Doesn't Matter"),
                'country'        => $pref->country ?: $firstOrDefault($pref->preferred_countries, 'India'),
                'state'          => $pref->state ?: $firstOrDefault($pref->preferred_states, 'Any State'),
                'city'           => $pref->city ?: $firstOrDefault($pref->preferred_cities, 'Any City'),
                'citizenship'    => (string) ($priorities['citizenship'] ?? "Doesn't Matter"),
                'education'      => $firstOrDefault($pref->education, "Doesn't Matter"),
                'workingWith'    => $firstOrDefault($pref->industry, 'Any'),
                'profession'     => $firstOrDefault($pref->profession, 'Any Profession'),
                'annualIncome'   => $pref->annual_income ?: "Doesn't Matter",
                'diet'           => $pref->diet ?: "Doesn't Matter",
                'smoking'        => $pref->smoking ?: "Doesn't Matter",
                'drinking'       => $pref->drinking ?: "Doesn't Matter",
                'managedBy'      => (string) ($priorities['managedBy'] ?? 'Self'),
            ],
        ];
    }

    /**
     * Get Partner Preferences
     * GET /api/v1/profile/preferences
     */
    public function getPreferences(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $pref = $user->partnerPreference()->firstOrCreate(['user_id' => $user->id]);

        return response()->json([
            'status' => true,
            'data'   => $this->formatPreferencesResponse($pref),
        ]);
    }

    /**
     * Update Partner Preferences
     * PUT /api/v1/profile/preferences
     */
    public function updatePreferences(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $pref = $user->partnerPreference()->firstOrCreate(['user_id' => $user->id]);
        $existingPriorities = is_array($pref->priorities) ? $pref->priorities : [];

        // Normalize camelCase inputs from mobile app alongside snake_case inputs
        $ageFrom = $request->input('age_from');
        $ageTo = $request->input('age_to');
        if (is_null($ageFrom) && is_null($ageTo) && $request->filled('ageRange')) {
            $ageStr = (string) $request->input('ageRange');
            if (preg_match('/(\d{2})\s*[-to]+\s*(\d{2})/i', $ageStr, $m)) {
                $ageFrom = (int) $m[1];
                $ageTo = (int) $m[2];
            } elseif (stripos($ageStr, 'any') !== false) {
                $ageFrom = null;
                $ageTo = null;
            }
        }

        $heightFrom = $request->input('height_from');
        $heightTo = $request->input('height_to');
        if (is_null($heightFrom) && is_null($heightTo) && $request->filled('height')) {
            $hStr = (string) $request->input('height');
            if (str_contains($hStr, '-')) {
                $parts = array_map('trim', explode('-', $hStr, 2));
                $heightFrom = $parts[0] ?? null;
                $heightTo = $parts[1] ?? null;
            } elseif (stripos($hStr, 'any') !== false) {
                $heightFrom = null;
                $heightTo = null;
            }
        }

        $wrapArray = function (mixed $val): ?array {
            if (is_null($val)) {
                return null;
            }
            if (is_array($val)) {
                return array_values(array_filter($val, fn ($v) => $v !== null && $v !== ''));
            }
            $str = trim((string) $val);
            return $str !== '' ? [$str] : [];
        };

        $maritalInput = $request->input('marital_status') ?? $request->input('maritalStatus');
        $religionInput = $request->input('religion');
        $motherTongueInput = $request->input('mother_tongue') ?? $request->input('motherTongue');
        $educationInput = $request->input('education');
        $industryInput = $request->input('industry') ?? $request->input('workingWith');
        $professionInput = $request->input('profession');
        $countryInput = $request->input('country');
        $stateInput = $request->input('state');
        $cityInput = $request->input('city');
        $incomeInput = $request->input('annual_income') ?? $request->input('annualIncome');

        foreach (['physicalStatus', 'manglik', 'citizenship', 'managedBy', 'caste'] as $extraKey) {
            if ($request->filled($extraKey)) {
                $existingPriorities[$extraKey] = (string) $request->input($extraKey);
            }
        }

        $validator = Validator::make([
            'age_from'      => $ageFrom,
            'age_to'        => $ageTo,
            'height_from'   => $heightFrom,
            'height_to'     => $heightTo,
            'community_id'  => $request->input('community_id'),
            'annual_income' => is_array($incomeInput) ? null : $incomeInput,
            'country'       => is_array($countryInput) ? null : $countryInput,
            'state'         => is_array($stateInput) ? null : $stateInput,
            'city'          => is_array($cityInput) ? null : $cityInput,
            'diet'          => $request->input('diet'),
            'smoking'       => $request->input('smoking'),
            'drinking'      => $request->input('drinking'),
            'family_type'   => $request->input('family_type'),
            'family_values' => $request->input('family_values'),
        ], [
            'age_from'      => 'nullable|integer|min:18|max:80',
            'age_to'        => 'nullable|integer|min:18|max:80',
            'height_from'   => 'nullable|string|max:50',
            'height_to'     => 'nullable|string|max:50',
            'community_id'  => 'nullable|exists:communities,id',
            'annual_income' => 'nullable|string|max:50',
            'country'       => 'nullable|string|max:100',
            'state'         => 'nullable|string|max:100',
            'city'          => 'nullable|string|max:100',
            'diet'          => 'nullable|string|max:50',
            'smoking'       => 'nullable|string|max:50',
            'drinking'      => 'nullable|string|max:50',
            'family_type'   => 'nullable|string|max:50',
            'family_values' => 'nullable|string|max:50',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status'  => false,
                'message' => 'Validation Error',
                'errors'  => $validator->errors(),
            ], 422);
        }

        $updateData = [
            'priorities' => $existingPriorities,
        ];

        if ($request->hasAny(['age_from', 'age_to', 'ageRange'])) {
            $updateData['age_from'] = $ageFrom;
            $updateData['age_to'] = ($ageFrom && $ageTo && $ageTo < $ageFrom) ? $ageFrom : $ageTo;
        }
        if ($request->hasAny(['height_from', 'height_to', 'height'])) {
            $updateData['height_from'] = $heightFrom;
            $updateData['height_to'] = $heightTo;
        }
        if (!is_null($maritalInput)) {
            $updateData['marital_status'] = $wrapArray($maritalInput);
        }
        if (!is_null($religionInput)) {
            $updateData['religion'] = $wrapArray($religionInput);
        }
        if (!is_null($motherTongueInput)) {
            $updateData['mother_tongue'] = $wrapArray($motherTongueInput);
        }
        if (!is_null($educationInput)) {
            $updateData['education'] = $wrapArray($educationInput);
        }
        if (!is_null($industryInput)) {
            $updateData['industry'] = $wrapArray($industryInput);
        }
        if (!is_null($professionInput)) {
            $updateData['profession'] = $wrapArray($professionInput);
        }
        if (!is_null($countryInput)) {
            $updateData['country'] = is_array($countryInput) ? reset($countryInput) : $countryInput;
            $updateData['preferred_countries'] = $wrapArray($countryInput);
        }
        if (!is_null($stateInput)) {
            $updateData['state'] = is_array($stateInput) ? reset($stateInput) : $stateInput;
            $updateData['preferred_states'] = $wrapArray($stateInput);
        }
        if (!is_null($cityInput)) {
            $updateData['city'] = is_array($cityInput) ? reset($cityInput) : $cityInput;
            $updateData['preferred_cities'] = $wrapArray($cityInput);
        }
        if (!is_null($incomeInput)) {
            $updateData['annual_income'] = (string) $incomeInput;
        }
        foreach (['diet', 'smoking', 'drinking', 'family_type', 'family_values'] as $scalarCol) {
            if ($request->has($scalarCol)) {
                $updateData[$scalarCol] = $request->input($scalarCol);
            }
        }

        $pref->update($updateData);

        if ($request->filled('community_id')) {
            $pref->preferredCommunities()->sync([(int) $request->input('community_id')]);
        } elseif ($request->filled('caste')) {
            $casteVal = trim((string) $request->input('caste'));
            if (in_array(strtolower($casteVal), ['open to all castes', 'any', 'all', "doesn't matter"], true)) {
                $pref->preferredCommunities()->sync([]);
            } else {
                $matchedComm = \App\Models\Community::where('name', 'like', "%{$casteVal}%")->first();
                if ($matchedComm) {
                    $pref->preferredCommunities()->sync([$matchedComm->id]);
                }
            }
        }

        $pref->refresh();

        return response()->json([
            'status'  => true,
            'message' => 'Partner preferences updated successfully.',
            'data'    => $this->formatPreferencesResponse($pref),
        ]);
    }

    /**
     * Get Horoscope / Kundli Details
     * GET /api/v1/profile/horoscope
     */
    public function getHoroscope(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $horoscope = $user->horoscopeDetail()->firstOrCreate(['user_id' => $user->id]);

        return response()->json([
            'status' => true,
            'data'   => [
                'horoscope_detail' => $horoscope,
            ],
        ]);
    }

    /**
     * Update Horoscope / Kundli Details
     * PUT /api/v1/profile/horoscope
     */
    public function updateHoroscope(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $validator = Validator::make($request->all(), [
            'rashi'        => 'nullable|string|max:100',
            'nakshatra'    => 'nullable|string|max:100',
            'manglik'      => 'nullable|string|max:50',
            'gotra'        => 'nullable|string|max:100',
            'birth_place'  => 'nullable|string|max:150',
            'birth_time'   => 'nullable|string|max:50',
            'sun_sign'     => 'nullable|string|max:50',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status'  => false,
                'message' => 'Validation Error',
                'errors'  => $validator->errors(),
            ], 422);
        }

        $fields = $request->only(['rashi', 'nakshatra', 'manglik', 'gotra', 'birth_place', 'birth_time', 'sun_sign']);

        $horoscope = HoroscopeDetail::updateOrCreate(
            ['user_id' => $user->id],
            array_filter($fields, fn($v) => !is_null($v))
        );

        return response()->json([
            'status'  => true,
            'message' => 'Horoscope details updated successfully.',
            'data'    => [
                'horoscope_detail' => $horoscope,
            ],
        ]);
    }

    /**
     * Get Family Details
     * GET /api/v1/profile/family
     */
    public function getFamily(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $family = $user->familyDetail()->firstOrCreate(['user_id' => $user->id]);

        return response()->json([
            'status' => true,
            'data'   => [
                'family_detail' => $family,
            ],
        ]);
    }

    /**
     * Update Family Details
     * PUT /api/v1/profile/family
     */
    public function updateFamily(Request $request): JsonResponse
    {
        $request->merge($this->normalizeProfileInput($request));

        /** @var User $user */
        $user = $request->user();

        $validator = Validator::make($request->all(), [
            'family_type'       => 'nullable|string|max:50',
            'family_values'     => 'nullable|string|max:50',
            'family_status'     => 'nullable|string|max:50',
            'father_name'       => 'nullable|string|max:100',
            'father_occupation' => 'nullable|string|max:100',
            'mother_name'       => 'nullable|string|max:100',
            'mother_occupation' => 'nullable|string|max:100',
            'brothers_count'    => 'nullable|integer|min:0|max:20',
            'married_brothers'  => 'nullable|integer|min:0|max:20',
            'sisters_count'     => 'nullable|integer|min:0|max:20',
            'married_sisters'   => 'nullable|integer|min:0|max:20',
            'native_place'      => 'nullable|string|max:150',
            'family_location'   => 'nullable|string|max:150',
            'family_about'      => 'nullable|string|max:1000',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status'  => false,
                'message' => 'Validation Error',
                'errors'  => $validator->errors(),
            ], 422);
        }

        $fields = $request->only([
            'family_type', 'family_values', 'family_status', 'father_name', 'father_occupation',
            'mother_name', 'mother_occupation', 'brothers_count', 'married_brothers',
            'sisters_count', 'married_sisters', 'native_place', 'family_location', 'family_about'
        ]);

        $family = FamilyDetail::updateOrCreate(
            ['user_id' => $user->id],
            array_filter($fields, fn($v) => !is_null($v))
        );

        return response()->json([
            'status'  => true,
            'message' => 'Family details updated successfully.',
            'data'    => [
                'family_detail' => $family,
            ],
        ]);
    }

    /**
     * Get Privacy Settings
     * GET /api/v1/profile/privacy
     */
    public function getPrivacy(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        return response()->json([
            'status' => true,
            'data'   => $this->formatPrivacyPayload($user),
        ]);
    }

    protected function formatPrivacyPayload(User $user): array
    {
        $isPaused = (bool) ($user->is_profile_paused ?? false);

        return [
            'contact_visibility'         => $user->contact_visibility ?? 'private',
            'photo_visibility'           => $user->photo_visibility ?? 'public',
            'horoscope_visibility'       => $user->horoscope_visibility ?? 'public',
            'family_visibility'          => $user->family_visibility ?? 'public',
            'dob_visibility'             => $user->dob_visibility ?? 'age_only',
            'income_visibility'          => $user->income_visibility ?? 'public',
            'contact_details_visibility' => $user->contact_details_visibility ?? 'both',
            'notification_preference'    => $user->notification_preference ?? 'all',
            'message_privacy'            => $user->message_privacy ?? 'accepted_interest',
            'is_profile_paused'          => $isPaused,
            'profile_status'             => $isPaused ? 'Paused' : 'Active',
        ];
    }

    /**
     * Update Privacy Settings
     * PUT /api/v1/profile/privacy
     */
    public function updatePrivacy(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $rawContactVisibility = $request->input('contact_visibility') ?? $request->input('contactVisibility');
        $rawPhotoVisibility = $request->input('photo_visibility') ?? $request->input('photoAlbum');
        $rawDobVisibility = $request->input('dob_visibility') ?? $request->input('dateOfBirth') ?? $request->input('date_of_birth_visibility');
        $rawIncomeVisibility = $request->input('income_visibility') ?? $request->input('annualIncome') ?? $request->input('annual_income_visibility');
        $rawContactDetails = $request->input('contact_details_visibility') ?? $request->input('contactDetails') ?? $request->input('contact_details');
        $rawNotifications = $request->input('notification_preference') ?? $request->input('notifications');
        $rawMessagePrivacy = $request->input('message_privacy') ?? $request->input('messages');
        $rawPaused = $request->input('is_profile_paused');
        $rawProfileStatus = $request->input('profile_status') ?? $request->input('profileStatus');

        $normalizedInput = [];
        if (!is_null($rawContactVisibility)) {
            $contactKey = strtolower(trim((string) $rawContactVisibility));
            $normalizedInput['contact_visibility'] = match ($contactKey) {
                'keep hidden', 'hidden', 'private', 'no one', 'none' => 'private',
                'only accepted members', 'accepted', 'accepted_interest', 'accepted_only' => 'accepted_interest',
                'all registered members', 'all', 'public', 'everyone', 'visible to all' => 'public',
                'premium', 'vip', 'premium_only', 'visible to premium only' => 'premium',
                default => $rawContactVisibility,
            };
        }
        if (!is_null($rawPhotoVisibility)) {
            $photoKey = strtolower(trim((string) $rawPhotoVisibility));
            $normalizedInput['photo_visibility'] = match ($photoKey) {
                'visible to all', 'all', 'public' => 'public',
                'accepted members only', 'accepted', 'accepted_interest', 'only accepted members' => 'accepted_interest',
                'blurred on request', 'blurred', 'private', 'hidden', 'keep hidden' => 'private',
                'members', 'all registered members' => 'members',
                'premium', 'vip' => 'premium',
                default => $rawPhotoVisibility,
            };
        }
        if (!is_null($rawDobVisibility)) {
            $dobKey = strtolower(trim((string) $rawDobVisibility));
            $normalizedInput['dob_visibility'] = match ($dobKey) {
                'show age only', 'age_only', 'age', 'only age' => 'age_only',
                'show full date & age', 'show full date and age', 'full', 'both', 'public', 'all' => 'full',
                'hide both', 'hidden', 'private', 'none' => 'hidden',
                default => $rawDobVisibility,
            };
        }
        if (!is_null($rawIncomeVisibility)) {
            $incomeKey = strtolower(trim((string) $rawIncomeVisibility));
            $normalizedInput['income_visibility'] = match ($incomeKey) {
                'visible to all', 'all', 'public', 'everyone' => 'public',
                'visible to premium only', 'premium', 'vip', 'premium_only' => 'premium',
                'keep private', 'private', 'hidden', 'hide' => 'private',
                default => $rawIncomeVisibility,
            };
        }
        if (!is_null($rawContactDetails)) {
            $cdKey = strtolower(trim((string) $rawContactDetails));
            $normalizedInput['contact_details_visibility'] = match ($cdKey) {
                'phone & email', 'phone and email', 'both', 'all' => 'both',
                'phone number only', 'phone_only', 'phone' => 'phone_only',
                'email address only', 'email_only', 'email' => 'email_only',
                default => $rawContactDetails,
            };
        }
        if (!is_null($rawNotifications)) {
            $notifKey = strtolower(trim((string) $rawNotifications));
            $normalizedInput['notification_preference'] = match ($notifKey) {
                'all notifications', 'all' => 'all',
                'messages only', 'messages_only', 'messages' => 'messages_only',
                'mute all', 'mute', 'muted', 'off', 'none' => 'mute',
                default => $rawNotifications,
            };
        }
        if (!is_null($rawMessagePrivacy)) {
            $msgKey = strtolower(trim((string) $rawMessagePrivacy));
            $normalizedInput['message_privacy'] = match ($msgKey) {
                'accepted interests only', 'accepted_interest', 'accepted', 'only accepted' => 'accepted_interest',
                'allow all matches', 'all_matches', 'all', 'everyone' => 'all_matches',
                'verified profiles only', 'verified_only', 'verified' => 'verified_only',
                default => $rawMessagePrivacy,
            };
        }
        if (!is_null($rawPaused)) {
            $normalizedInput['is_profile_paused'] = filter_var($rawPaused, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
        } elseif (!is_null($rawProfileStatus)) {
            $statusKey = strtolower(trim((string) $rawProfileStatus));
            if (in_array($statusKey, ['paused', 'pause', 'hidden', 'inactive', '1', 'true'], true)) {
                $normalizedInput['is_profile_paused'] = true;
            } elseif (in_array($statusKey, ['active', 'unpaused', 'resume', '0', 'false'], true)) {
                $normalizedInput['is_profile_paused'] = false;
            }
        }

        if (!empty($normalizedInput)) {
            $request->merge($normalizedInput);
        }

        $validator = Validator::make($request->all(), [
            'contact_visibility'         => 'nullable|in:public,accepted_interest,premium,private',
            'photo_visibility'           => 'nullable|in:public,members,accepted_interest,premium,private',
            'horoscope_visibility'       => 'nullable|in:public,members,accepted_interest,premium,private',
            'family_visibility'          => 'nullable|in:public,members,accepted_interest,premium,private',
            'dob_visibility'             => 'nullable|in:age_only,full,hidden',
            'income_visibility'          => 'nullable|in:public,premium,private',
            'contact_details_visibility' => 'nullable|in:both,phone_only,email_only',
            'notification_preference'    => 'nullable|in:all,messages_only,mute',
            'message_privacy'            => 'nullable|in:accepted_interest,all_matches,verified_only',
            'is_profile_paused'          => 'nullable|boolean',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status'  => false,
                'message' => 'Validation Error',
                'errors'  => $validator->errors(),
            ], 422);
        }

        $fields = array_filter($request->only([
            'contact_visibility',
            'photo_visibility',
            'horoscope_visibility',
            'family_visibility',
            'dob_visibility',
            'income_visibility',
            'contact_details_visibility',
            'notification_preference',
            'message_privacy',
            'is_profile_paused',
        ]), fn($v) => !is_null($v));

        if (!empty($fields)) {
            $user->update($fields);
            $user->refresh();
        }

        return response()->json([
            'status'  => true,
            'message' => 'Privacy settings updated successfully.',
            'data'    => $this->formatPrivacyPayload($user),
        ]);
    }

    /**
     * Get Contact Details of a User (Protected by Privacy & Subscription rules)
     * GET /api/v1/profiles/{id}/contact
     */
    public function getContact(Request $request, int $id): JsonResponse
    {
        /** @var User $authUser */
        $authUser = $request->user();

        $targetUser = User::find($id);
        if (!$targetUser || !$targetUser->isOperable() || ($targetUser->isAdmin() && $authUser->id !== $targetUser->id && !$authUser->isAdmin())) {
            return response()->json([
                'status'  => false,
                'message' => 'Profile not found or is no longer active.',
            ], 404);
        }

        $visibilityService = app(ProfileVisibilityService::class);
        $contactFields = $visibilityService->getVisibleContactFields($authUser, $targetUser);

        if (!$contactFields['can_view']) {
            $reason = 'You do not have permission to view contact details for this member.';
            $requiresSubscription = false;
            $requiresMutual = false;
            if ($targetUser->contact_visibility === 'private') {
                $reason = 'This member has kept their contact details hidden.';
            } elseif ($targetUser->contact_visibility === 'premium' && !$authUser->hasActiveSubscription()) {
                $reason = 'An active subscription plan is required to view contact details.';
                $requiresSubscription = true;
            } elseif (!$authUser->hasMutualAcceptanceWith($targetUser->id)) {
                $reason = 'Both members must accept each other\'s requests before contact details are unlocked.';
                $requiresMutual = true;
            } elseif (!$authUser->hasActiveSubscription()) {
                $reason = 'An active subscription plan is required to view contact details.';
                $requiresSubscription = true;
            }

            return response()->json([
                'status'                     => false,
                'can_view'                   => false,
                'requires_subscription'      => $requiresSubscription,
                'requires_mutual_acceptance' => $requiresMutual,
                'message'                    => $reason,
                'hint'                       => $requiresMutual
                    ? 'Both members must accept each other\'s requests first.'
                    : 'Upgrade your membership to view contact details.',
            ], 403);
        }

        return response()->json([
            'status'   => true,
            'can_view' => true,
            'data'     => [
                'user_id'                    => $targetUser->id,
                'name'                       => $targetUser->name,
                'phone'                      => $contactFields['phone'],
                'email'                      => $contactFields['email'],
                'contact_visibility'         => $contactFields['contact_visibility'],
                'contact_details_visibility' => $contactFields['contact_details_visibility'],
            ],
        ]);
    }

    /**
     * Stream a Photo File by Photo ID
     * GET /api/v1/photos/{id}/stream
     */
    public function streamPhoto(Request $request, int $id)
    {
        $photo = Photo::with('user')->find($id);
        if (!$photo || !$photo->user) {
            return response()->json(['status' => false, 'message' => 'Photo not found.'], 404);
        }

        $targetUser = $photo->user;
        $visibilityService = app(ProfileVisibilityService::class);
        $viewer = $visibilityService->resolveViewerFromStreamRequest($request, $targetUser);
        if ($targetUser->isAdmin() && (!$viewer || ($viewer->id !== $targetUser->id && !$viewer->isAdmin()))) {
            return response()->json(['status' => false, 'message' => 'Photo not found.'], 404);
        }
        $canView = $visibilityService->canViewPhotos($viewer, $targetUser);
        $photoAccess = $visibilityService->getPhotoAccess($viewer, $targetUser);

        if (!$canView && !$photoAccess['is_photo_blurred']) {
            return response()->json(['status' => false, 'message' => 'You do not have permission to view this photo.'], 403);
        }

        $path = $photo->path;
        $resolvedFile = null;
        if (Storage::disk('public')->exists($path)) {
            $resolvedFile = Storage::disk('public')->path($path);
        } elseif (Storage::disk('local')->exists($path)) {
            $resolvedFile = Storage::disk('local')->path($path);
        } else {
            $privatePath = storage_path('app/private/' . $path);
            if (file_exists($privatePath)) {
                $resolvedFile = $privatePath;
            }
        }

        if (!$resolvedFile) {
            return response()->json(['status' => false, 'message' => 'Photo file not found on server.'], 404);
        }

        if (!$canView && $photoAccess['is_photo_blurred']) {
            $blurred = $visibilityService->generateBlurredPhotoBytes($resolvedFile);
            if ($blurred) {
                return response($blurred, 200)
                    ->header('Content-Type', 'image/jpeg')
                    ->header('Cache-Control', 'private, max-age=300');
            }
            return response()->json(['status' => false, 'message' => 'Photo is blurred on request.'], 403);
        }

        return response()->file($resolvedFile, ['Cache-Control' => 'private, no-cache, must-revalidate']);
    }

    /**
     * Stream Primary Profile Photo by User ID
     * GET /api/v1/users/{id}/profile-photo
     */
    public function streamProfilePhoto(Request $request, int $id)
    {
        $targetUser = User::with('primaryPhoto')->find($id);
        if (!$targetUser) {
            return response()->json(['status' => false, 'message' => 'User not found.'], 404);
        }

        $visibilityService = app(ProfileVisibilityService::class);
        $viewer = $visibilityService->resolveViewerFromStreamRequest($request, $targetUser);
        if ($targetUser->isAdmin() && (!$viewer || ($viewer->id !== $targetUser->id && !$viewer->isAdmin()))) {
            return response()->json(['status' => false, 'message' => 'User not found.'], 404);
        }
        $canView = $visibilityService->canViewPhotos($viewer, $targetUser);
        $photoAccess = $visibilityService->getPhotoAccess($viewer, $targetUser);

        if (!$canView && !$photoAccess['is_photo_blurred']) {
            return response()->json(['status' => false, 'message' => 'You do not have permission to view this photo.'], 403);
        }

        $photoPath = $targetUser->profile_photo ?? $targetUser->primaryPhoto?->path;
        if (!$photoPath) {
            return redirect(\App\Models\User::defaultPhotoUrl($targetUser->gender));
        }

        $resolvedFile = null;
        if (Storage::disk('public')->exists($photoPath)) {
            $resolvedFile = Storage::disk('public')->path($photoPath);
        } else {
            $privatePath = storage_path('app/private/' . $photoPath);
            if (file_exists($privatePath)) {
                $resolvedFile = $privatePath;
            }
        }

        if (!$resolvedFile) {
            return response()->json(['status' => false, 'message' => 'Profile photo file not found.'], 404);
        }

        if (!$canView && $photoAccess['is_photo_blurred']) {
            $blurred = $visibilityService->generateBlurredPhotoBytes($resolvedFile);
            if ($blurred) {
                return response($blurred, 200)
                    ->header('Content-Type', 'image/jpeg')
                    ->header('Cache-Control', 'private, max-age=300');
            }
            return response()->json(['status' => false, 'message' => 'Photo is blurred on request.'], 403);
        }

        return response()->file($resolvedFile, ['Cache-Control' => 'private, no-cache, must-revalidate']);
    }
}
