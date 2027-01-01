<?php

namespace App\Http\Controllers;

use App\Models\FamilyDetail;
use App\Models\PartnerPreference;
use App\Models\Photo;
use App\Models\Profile;
use App\Models\ProfileVisitor;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;

class ProfileController extends Controller
{


    // ─── Show public profile ─────────────────────────────────────────────
    public function show(string $publicId)
    {
        $profileUser = \App\Models\User::whereNull('deleted_at')
            ->where('public_id', $publicId)
            ->with(['profile', 'photos', 'familyDetail', 'partnerPreference', 'primaryPhoto'])
            ->firstOrFail();

        $targetUserId = $profileUser->id;

        if ($profileUser->isAdmin() && (!Auth::check() || (Auth::id() !== $targetUserId && !Auth::user()->isAdmin()))) {
            abort(404);
        }

        if (Auth::check()) {
            $authUser = Auth::user();

            // Prevent viewing own profile or redirect to edit
            if ($authUser->id === $targetUserId) {
                return redirect()->route('profile.edit');
            }

            // Server-Side Security Enforcement: Prevent viewing same gender profiles
            if (!empty($authUser->gender) && !empty($profileUser->gender)) {
                $userIsMale = in_array(strtolower($authUser->gender), ['male', 'man']);
                $targetIsMale = in_array(strtolower($profileUser->gender), ['male', 'man']);

                if ($userIsMale === $targetIsMale) {
                    return redirect()->route('search')
                        ->with('error', 'Profile visibility is restricted to compatible opposite-gender matches only.');
                }
            }

            // Check if blocked
            if ($authUser->hasBlockedUser($targetUserId) || $profileUser->hasBlockedUser($authUser->id)) {
                return redirect()->route('dashboard')
                    ->with('error', 'You cannot view this profile.');
            }

            // Record visit (only for non-admin viewers)
            if (!$authUser->isAdmin()) {
                ProfileVisitor::updateOrCreate(
                    ['visitor_id' => $authUser->id, 'profile_owner_id' => $targetUserId],
                    ['visited_at' => now()]
                );

                // Notify profile owner
                $alreadyNotified = \App\Models\UserNotification::where('user_id', $targetUserId)
                    ->where('from_user_id', Auth::id())
                    ->where('type', 'profile_viewed')
                    ->where('created_at', '>', now()->subHours(24))
                    ->exists();

                if (!$alreadyNotified) {
                    \App\Models\UserNotification::send(
                        $targetUserId, 'profile_viewed',
                        'Profile Viewed',
                        "{$authUser->name} viewed your profile.",
                        Auth::id(),
                        route('profile.show', $authUser->public_id)
                    );
                }
            }
        }

        // Similar profiles
        $similarProfilesQuery = \App\Models\User::activeAndApproved()
            ->where('id', '!=', $profileUser->id)
            ->with(['profile', 'primaryPhoto']);

        if (Auth::check()) {
            $similarProfilesQuery->oppositeGenderOf(Auth::user())->excludeUserAndBlocked(Auth::user());
        } else {
            $similarProfilesQuery->where('gender', $profileUser->gender);
        }

        $similarProfiles = $similarProfilesQuery
            ->whereHas('profile', function ($q) use ($profileUser) {
                $q->when($profileUser->profile?->religion, fn($r, $v) => $r->where('religion', $v));
            })
            ->take(4)
            ->get();

        $interestStatus = null;
        $isFavorited    = false;
        $isBlocked      = false;
        $matchScore     = null;
        $matchReasons   = [];

        if (Auth::check()) {
            $interest       = Auth::user()->interestWith($targetUserId);
            $interestStatus = $interest?->status;
            $isFavorited    = Auth::user()->hasFavorited($targetUserId);
            $isBlocked      = Auth::user()->hasBlockedUser($targetUserId);
            $details        = Auth::user()->calculateMatchDetails($profileUser);
            $matchScore     = $details['score'];
            $matchReasons   = $details['reasons'];
        }

        $dto = \App\DTOs\ProfileViewDTO::fromUser($profileUser, Auth::user());

        return view('pages.profile-view', compact(
            'profileUser', 'dto', 'similarProfiles', 'interestStatus', 'isFavorited', 'isBlocked', 'matchScore', 'matchReasons'
        ));
    }

    // ─── Edit Own Profile ────────────────────────────────────────────────
    public function edit()
    {
        $user = Auth::user()->load(['profile', 'familyDetail', 'partnerPreference', 'photos', 'horoscopeDetail']);

        $religions       = \App\Models\Religion::where('is_active', true)->orderBy('sort_order')->get();
        $communities     = \App\Models\Community::with('religion')->where('is_active', true)->orderBy('name')->get();
        $motherTongues   = \App\Models\MotherTongue::where('is_active', true)->orderBy('name')->get();
        $maritalStatuses = \App\Models\MaritalStatus::where('is_active', true)->orderBy('sort_order')->get();
        $heights         = \App\Models\Height::where('is_active', true)->orderBy('sort_order')->get();
        $weights         = \App\Models\Weight::where('is_active', true)->orderBy('sort_order')->get();
        $qualifications  = \App\Models\Qualification::where('is_active', true)->orderBy('sort_order')->get();
        $occupations     = \App\Models\Occupation::where('is_active', true)->orderBy('sort_order')->get();
        $incomeRanges    = \App\Models\IncomeRange::where('is_active', true)->orderBy('sort_order')->get();
        $dietTypes       = \App\Models\DietType::where('is_active', true)->orderBy('sort_order')->get();
        $familyTypes     = \App\Models\FamilyType::where('is_active', true)->orderBy('sort_order')->get();
        $familyValues    = \App\Models\FamilyValue::where('is_active', true)->orderBy('sort_order')->get();
        $familyStatuses  = \App\Models\FamilyStatus::where('is_active', true)->orderBy('sort_order')->get();
        $hobbies         = \App\Models\Hobby::where('is_active', true)->orderBy('sort_order')->get();

        return view('dashboard.profile.index', compact(
            'user', 'religions', 'communities', 'motherTongues', 'maritalStatuses', 
            'heights', 'weights', 'qualifications', 'occupations', 'incomeRanges', 'dietTypes', 
            'familyTypes', 'familyValues', 'familyStatuses', 'hobbies'
        ));
    }

    public function updateProfilePhoto(Request $request)
    {
        $request->validate([
            'profile_photo' => 'nullable|image|mimes:jpeg,jpg,png,webp|max:5120',
            'photo'         => 'nullable|image|mimes:jpeg,jpg,png,webp|max:5120',
        ]);

        $file = $request->file('profile_photo') ?? $request->file('photo');
        if (!$file) {
            if ($request->wantsJson()) {
                return response()->json(['success' => false, 'message' => 'Please select a valid image file.'], 422);
            }
            return back()->with('tab', 'photos')->withErrors(['profile_photo' => 'Please select a valid image file.']);
        }

        $user = Auth::user();
        $relativePath = app(\App\Services\MediaSecurityService::class)->sanitizeAndStorePhoto($file, $user->id);

        if (!$relativePath) {
            if ($request->wantsJson()) {
                return response()->json(['success' => false, 'message' => 'The uploaded photo could not be securely verified or processed.'], 422);
            }
            return back()->with('tab', 'photos')->withErrors(['profile_photo' => 'The uploaded photo could not be securely verified or processed.']);
        }

        \Illuminate\Support\Facades\DB::transaction(function () use ($user, $file, $relativePath) {
            $user->photos()->update(['is_primary' => false]);

            Photo::create([
                'user_id'       => $user->id,
                'path'          => $relativePath,
                'original_name' => preg_replace('/[^a-zA-Z0-9._-]/', '', $file->getClientOriginalName()),
                'is_primary'    => true,
                'is_approved'   => true,
                'sort_order'    => 0,
            ]);

            $user->update(['profile_photo' => $relativePath]);
        });

        $user->profile?->updateCompletion();

        if ($request->wantsJson()) {
            return response()->json([
                'success'   => true,
                'message'   => 'Profile picture updated successfully!',
                'photo_url' => $user->fresh()->photo_url,
            ]);
        }

        return redirect()->route('profile.edit')
            ->with('tab', $request->input('redirect_tab', 'basic'))
            ->with('success', 'Profile photo updated successfully!');
    }

    public function removeProfilePhoto(Request $request)
    {
        $user = Auth::user();

        \Illuminate\Support\Facades\DB::transaction(function () use ($user) {
            $user->update(['profile_photo' => null]);
            $user->photos()->where('is_primary', true)->update(['is_primary' => false]);
            $nextPhoto = $user->photos()->first();
            if ($nextPhoto) {
                $nextPhoto->update(['is_primary' => true]);
                $user->update(['profile_photo' => $nextPhoto->path]);
            }
        });

        $user->profile?->updateCompletion();

        if ($request->wantsJson()) {
            return response()->json([
                'success'   => true,
                'message'   => 'Profile picture removed. Default avatar will be shown.',
                'photo_url' => $user->fresh()->photo_url,
            ]);
        }

        return back()->with('tab', 'basic')->with('success', 'Profile picture removed. Default avatar will be shown.');
    }

    public function updateBasic(Request $request)
    {
        $validated = $request->validate([
            'name'           => 'required|string|max:150',
            'date_of_birth'  => 'nullable|date|before:today',
            'gender'         => 'nullable|string|in:male,female,other,Male,Female,Other',
            'religion'       => 'nullable|string|max:50',
            'community_id'   => 'nullable|exists:communities,id',
            'mother_tongue'  => 'nullable|string|max:50',
            'marital_status' => 'nullable|string|max:30',
            'height'         => 'nullable|string|max:20',
            'weight'         => 'nullable|string|max:20',
            'diet'           => 'nullable|string|max:20',
            'city'           => 'nullable|string|max:100',
            'state'          => 'nullable|string|max:100',
            'country'        => 'nullable|string|max:100',
            'pincode'        => 'nullable|string|max:20',
            'bio'            => 'nullable|string|max:1000',
            'hobbies'        => 'nullable|array|max:7',
            'hobbies.*'      => 'string|max:100',
        ]);

        $user = Auth::user();
        $userUpdates = ['name' => $validated['name']];
        if (!empty($validated['gender']) && empty($user->gender)) {
            $userUpdates['gender'] = strtolower($validated['gender']);
        }
        $user->update($userUpdates);

        $profile = $user->profile ?? Profile::create(['user_id' => $user->id]);
        $profileData = array_diff_key($validated, array_flip(['name', 'phone', 'gender']));
        if (isset($request->hobbies)) {
            $profileData['hobbies'] = is_array($request->hobbies) ? implode(', ', $request->hobbies) : $request->hobbies;
        }
        $profile->update($profileData);
        $profile->updateCompletion();

        return redirect()->route('profile.edit')->with('tab', 'basic')->with('success', 'Basic information updated successfully!');
    }

    public function updateEducation(Request $request)
    {
        $validated = $request->validate([
            'education_level' => 'nullable|string|max:100',
            'education_field' => 'nullable|string|max:150',
            'college'         => 'nullable|string|max:200',
            'profession'      => 'nullable|string|max:100',
            'company'         => 'nullable|string|max:200',
            'job_title'       => 'nullable|string|max:200',
            'annual_income'   => 'nullable|string|max:50',
            'work_status'     => 'nullable|string|max:50',
        ]);

        $profile = Auth::user()->profile ?? Profile::create(['user_id' => Auth::id()]);
        $profile->update($validated);
        $profile->updateCompletion();

        return redirect()->route('profile.edit')->with('tab', 'education')->with('success', 'Education & career details updated!');
    }

    public function updateFamily(Request $request)
    {
        $validated = $request->validate([
            'father_name'        => 'nullable|string|max:100',
            'father_occupation'  => 'nullable|string|max:100',
            'mother_name'        => 'nullable|string|max:100',
            'mother_occupation'  => 'nullable|string|max:100',
            'brothers_count'     => 'nullable|integer|min:0|max:20',
            'sisters_count'      => 'nullable|integer|min:0|max:20',
            'family_type'        => 'nullable|string|max:50',
            'family_values'      => 'nullable|string|max:50',
            'family_status'      => 'nullable|string|max:50',
            'native_place'       => 'nullable|string|max:100',
            'family_location'    => 'nullable|string|max:100',
            'family_about'       => 'nullable|string|max:1000',
            'about_family'       => 'nullable|string|max:1000',
        ]);

        if (isset($validated['about_family']) && !isset($validated['family_about'])) {
            $validated['family_about'] = $validated['about_family'];
        }
        unset($validated['about_family']);

        $fd = Auth::user()->familyDetail ?? FamilyDetail::create(['user_id' => Auth::id()]);
        $fd->update($validated);
        Auth::user()->profile?->updateCompletion();

        return redirect()->route('profile.edit')->with('tab', 'family')->with('success', 'Family details updated!');
    }

    public function updatePreferences(Request $request)
    {
        $input = $request->all();
        foreach (['marital_status', 'religion', 'education', 'profession', 'industry', 'mother_tongue'] as $field) {
            if (isset($input[$field]) && is_string($input[$field])) {
                $trimmed = trim($input[$field]);
                $input[$field] = $trimmed !== '' ? [$trimmed] : [];
                $request->merge([$field => $input[$field]]);
            }
        }

        $validated = $request->validate([
            'age_from'           => 'nullable|integer|min:18|max:100',
            'age_to'             => 'nullable|integer|min:18|max:100',
            'height_from'        => 'nullable|string|max:20',
            'height_to'          => 'nullable|string|max:20',
            'marital_status'     => 'nullable',
            'religion'           => 'nullable',
            'community_ids'      => ['nullable', 'array', new \App\Rules\CommunityBelongsToReligion($request->input('religion'))],
            'community_ids.*'    => 'integer|exists:communities,id',
            'education'          => 'nullable',
            'profession'         => 'nullable',
            'industry'           => 'nullable',
            'mother_tongue'      => 'nullable',
            'annual_income'      => 'nullable|string|max:50',
            'country'            => 'nullable|string|max:100',
            'state'              => 'nullable|string|max:100',
            'city'               => 'nullable|string|max:100',
            'preferred_countries'=> 'nullable|array',
            'preferred_states'   => 'nullable|array',
            'preferred_cities'   => 'nullable|array',
            'diet'               => 'nullable|string|max:20',
            'smoking'            => 'nullable|string|max:20',
            'drinking'           => 'nullable|string|max:20',
            'family_type'        => 'nullable|string|max:50',
            'family_values'      => 'nullable|string|max:50',
            'with_photo_only'    => 'nullable|boolean',
            'verified_only'      => 'nullable|boolean',
            'about_match'        => 'nullable|string|max:1000',
        ]);

        $pref = Auth::user()->partnerPreference ?? PartnerPreference::create(['user_id' => Auth::id()]);
        $pref->update($validated);
        Auth::user()->profile?->updateCompletion();

        return redirect()->route('profile.edit')->with('tab', 'preferences')->with('success', 'Partner preferences updated!');
    }

    public function updateHoroscope(Request $request)
    {
        $validated = $request->validate([
            'rashi'         => 'nullable|string|max:50',
            'nakshatra'     => 'nullable|string|max:50',
            'manglik'       => 'nullable|string|max:30',
            'gotra'         => 'nullable|string|max:100',
            'gothra'        => 'nullable|string|max:100',
            'birth_time'    => 'nullable|string|max:20',
            'birth_place'   => 'nullable|string|max:100',
        ]);

        if (isset($validated['gothra']) && !isset($validated['gotra'])) {
            $validated['gotra'] = $validated['gothra'];
        }
        unset($validated['gothra']);

        $h = Auth::user()->horoscopeDetail ?? \App\Models\HoroscopeDetail::create(['user_id' => Auth::id()]);
        $h->update($validated);
        Auth::user()->profile?->updateCompletion();

        return redirect()->route('profile.edit')->with('tab', 'horoscope')->with('success', 'Horoscope details updated!');
    }

    // ─── Photo Management ────────────────────────────────────────────────
    public function photos()
    {
        $user = Auth::user()->load('photos');
        return view('dashboard.profile.photos', compact('user'));
    }

    public function uploadPhoto(Request $request)
    {
        $request->validate([
            'photo'      => 'required|image|mimes:jpeg,jpg,png,webp|max:5120',
            'is_primary' => 'nullable|boolean',
        ]);

        $user  = Auth::user();
        $count = $user->photos()->count();

        if ($count >= 10) {
            return back()->with('tab', 'photos')->withErrors(['photo' => 'You can upload a maximum of 10 photos.']);
        }

        $file = $request->file('photo');
        $relativePath = app(\App\Services\MediaSecurityService::class)->sanitizeAndStorePhoto($file, $user->id);

        if (!$relativePath) {
            return back()->with('tab', 'photos')->withErrors(['photo' => 'The uploaded photo could not be securely verified or processed.']);
        }

        $setAsPrimary = $request->boolean('is_primary') || $count === 0;

        \Illuminate\Support\Facades\DB::transaction(function () use ($user, $file, $relativePath, $count, $setAsPrimary) {
            if ($setAsPrimary) {
                $user->photos()->update(['is_primary' => false]);
            }

            Photo::create([
                'user_id'       => $user->id,
                'path'          => $relativePath,
                'original_name' => preg_replace('/[^a-zA-Z0-9._-]/', '', $file->getClientOriginalName()),
                'is_primary'    => $setAsPrimary,
                'is_approved'   => true,
                'sort_order'    => $count,
            ]);

            if ($setAsPrimary) {
                $user->update(['profile_photo' => $relativePath]);
            }
        });

        $user->profile?->updateCompletion();

        return redirect()->route('profile.edit')->with('tab', 'photos')->with('success', 'Photo uploaded successfully!');
    }

    public function deletePhoto(int $photoId)
    {
        $photo = Photo::where('user_id', Auth::id())->findOrFail($photoId);

        \Illuminate\Support\Facades\DB::transaction(function () use ($photo) {
            Storage::disk('local')->delete($photo->path);
            Storage::disk('public')->delete($photo->path);
            $wasPrimary = $photo->is_primary;
            $photo->delete();

            if ($wasPrimary) {
                $nextPhoto = Auth::user()->photos()->first();
                if ($nextPhoto) {
                    $nextPhoto->update(['is_primary' => true]);
                    Auth::user()->update(['profile_photo' => $nextPhoto->path]);
                } else {
                    Auth::user()->update(['profile_photo' => null]);
                }
            }
        });

        Auth::user()->profile?->updateCompletion();
        return redirect()->route('profile.edit')->with('tab', 'photos')->with('success', 'Photo deleted.');
    }

    public function setPrimaryPhoto(int $photoId)
    {
        $user  = Auth::user();
        $photo = Photo::where('user_id', $user->id)->findOrFail($photoId);

        \Illuminate\Support\Facades\DB::transaction(function () use ($user, $photo) {
            $user->photos()->update(['is_primary' => false]);
            $photo->update(['is_primary' => true]);
            $user->update(['profile_photo' => $photo->path]);
        });

        $user->profile?->updateCompletion();

        if (request()->wantsJson()) {
            return response()->json([
                'success'   => true,
                'message'   => 'Profile photo updated successfully!',
                'photo_url' => $user->fresh()->photo_url,
            ]);
        }

        return redirect()->route('profile.edit')->with('tab', 'photos')->with('success', 'Primary profile photo updated!');
    }

    public function streamPhoto(Request $request, int $id)
    {
        if (!Auth::check() && !URL::hasValidRelativeSignature($request)) {
            return redirect()->guest(route('login'));
        }

        $photo = Photo::findOrFail($id);
        $targetUser = $photo->user;

        $viewer = Auth::user();
        if (!$targetUser || (!$targetUser->isOperable() && (!$viewer || ($viewer->id !== $targetUser->id && !$viewer->isAdmin())))) {
            abort(403, 'You do not have permission to view this photo.');
        }

        if (!$photo->is_approved && (!$viewer || ($viewer->id !== $photo->user_id && !$viewer->isAdmin()))) {
            abort(403, 'This photo is pending moderation approval.');
        }

        $visibilityService = app(\App\Services\ProfileVisibilityService::class);
        if (!$visibilityService->canViewPhotos($viewer, $targetUser)) {
            abort(403, 'You do not have permission to view this photo.');
        }

        if (str_starts_with($photo->path, 'http://') || str_starts_with($photo->path, 'https://')) {
            abort(404, 'External legacy URLs are not supported for stream.');
        }

        if (str_contains($photo->path, '..')) {
            abort(403, 'Invalid photo path.');
        }

        $fullStoragePath = realpath(storage_path('app/private/' . $photo->path));
        $baseStorage = realpath(storage_path('app/private'));

        if ($fullStoragePath && $baseStorage && str_starts_with($fullStoragePath, $baseStorage) && file_exists($fullStoragePath)) {
            return response()->file($fullStoragePath);
        }

        $fullPublicPath = realpath(storage_path('app/public/' . $photo->path));
        $basePublic = realpath(storage_path('app/public'));

        if ($fullPublicPath && $basePublic && str_starts_with($fullPublicPath, $basePublic) && file_exists($fullPublicPath)) {
            return response()->file($fullPublicPath);
        }

        abort(404, 'Photo not found.');
    }

    public function streamProfilePhoto(Request $request, int $userId)
    {
        if (!Auth::check() && !URL::hasValidRelativeSignature($request)) {
            return redirect()->guest(route('login'));
        }

        $targetUser = \App\Models\User::findOrFail($userId);
        $viewer = Auth::user();

        if (!$targetUser->isOperable() && (!$viewer || ($viewer->id !== $targetUser->id && !$viewer->isAdmin()))) {
            abort(403, 'You do not have permission to view this profile photo.');
        }

        $visibilityService = app(\App\Services\ProfileVisibilityService::class);
        if (!$visibilityService->canViewPhotos($viewer, $targetUser)) {
            abort(403, 'You do not have permission to view this profile photo.');
        }

        $photoPath = $targetUser->profile_photo;
        if (!$photoPath) {
            abort(404, 'No profile photo found.');
        }

        $primaryPhoto = $targetUser->relationLoaded('primaryPhoto') ? $targetUser->primaryPhoto : $targetUser->primaryPhoto()->first();
        if ($primaryPhoto && $primaryPhoto->path === $photoPath && !$primaryPhoto->is_approved && (!$viewer || ($viewer->id !== $targetUser->id && !$viewer->isAdmin()))) {
            abort(403, 'This profile photo is pending moderation approval.');
        }

        if (str_starts_with($photoPath, 'http://') || str_starts_with($photoPath, 'https://')) {
            abort(404, 'External legacy URLs are not supported for stream.');
        }

        if (str_contains($photoPath, '..')) {
            abort(403, 'Invalid photo path.');
        }

        if (str_starts_with($photoPath, 'assets/')) {
            $fullPublicPath = realpath(public_path($photoPath));
            $basePublic = realpath(public_path('assets'));
            if ($fullPublicPath && $basePublic && str_starts_with($fullPublicPath, $basePublic) && file_exists($fullPublicPath)) {
                return response()->file($fullPublicPath);
            }
            abort(403, 'Invalid asset photo path.');
        }

        $fullStoragePath = realpath(storage_path('app/private/' . $photoPath));
        $baseStorage = realpath(storage_path('app/private'));

        if ($fullStoragePath && $baseStorage && str_starts_with($fullStoragePath, $baseStorage) && file_exists($fullStoragePath)) {
            return response()->file($fullStoragePath);
        }

        $fullPublicPath = realpath(storage_path('app/public/' . $photoPath));
        $basePublic = realpath(storage_path('app/public'));

        if ($fullPublicPath && $basePublic && str_starts_with($fullPublicPath, $basePublic) && file_exists($fullPublicPath)) {
            return response()->file($fullPublicPath);
        }

        abort(404, 'Profile photo not found.');
    }

    // ─── Web Account Lifecycle Actions (Deactivate & Permanent Delete) ───

    public function deactivateAccount(Request $request)
    {
        $request->validate([
            'reason' => 'nullable|string|max:500',
        ]);

        /** @var \App\Models\User $user */
        $user = Auth::user();
        app(\App\Services\Account\AccountDeactivationService::class)->deactivate($user, $request->input('reason'));

        Auth::guard('web')->logout();
        if ($request->hasSession()) {
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }

        if ($request->wantsJson()) {
            return response()->json([
                'success'      => true,
                'redirect_url' => route('login'),
                'message'      => 'Your account has been temporarily deactivated.',
            ]);
        }

        return redirect()->route('login')->with('success', 'Your account has been temporarily deactivated.');
    }

    public function sendDeletionOtp(Request $request)
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();
        $phone = $user->active_phone ?: \App\Models\User::normalizePhoneValue($user->phone);

        if (strlen($phone) !== 10) {
            return response()->json([
                'success' => false,
                'message' => 'A valid registered mobile number is required to verify account deletion.',
            ], 422);
        }

        $issued = app(\App\Services\OtpService::class)->issueChallenge(
            $phone,
            'account_deletion',
            $user,
            $request->ip(),
            $request->userAgent(),
            true
        );

        if (!$issued['ok']) {
            return response()->json([
                'success'     => false,
                'retry_after' => $issued['retry_after'] ?? null,
                'message'     => $issued['message'],
            ], $issued['status']);
        }

        session([
            'web_delete_challenge_id' => $issued['challenge_id'],
        ]);

        return response()->json([
            'success'      => true,
            'challenge_id' => $issued['challenge_id'],
            'message'      => 'Deletion verification OTP sent to your registered mobile number.',
        ]);
    }

    public function deleteAccount(Request $request)
    {
        $request->validate([
            'otp'          => 'required|string|size:6',
            'confirm'      => 'required|accepted',
            'reason_code'  => 'nullable|string|max:64',
            'reason'       => 'nullable|string|max:500',
            'challenge_id' => 'nullable|uuid',
        ]);

        /** @var \App\Models\User $user */
        $user = Auth::user();
        $phone = $user->active_phone ?: \App\Models\User::normalizePhoneValue($user->phone);
        $challengeId = $request->input('challenge_id') ?: session('web_delete_challenge_id');

        $verified = app(\App\Services\OtpService::class)->verifyChallenge(
            $phone,
            (string) $request->input('otp'),
            'account_deletion',
            $challengeId,
            $user->id
        );

        if (!$verified['ok']) {
            if ($request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => $verified['message'],
                ], $verified['status'] === 429 ? 429 : 422);
            }
            return back()->with('tab', 'account')->withErrors(['otp' => $verified['message']]);
        }

        $res = app(\App\Services\Account\AccountDeletionService::class)->executePermanentDeletion(
            $user,
            $request->input('reason_code'),
            $request->input('reason'),
            $user
        );

        Auth::guard('web')->logout();
        if ($request->hasSession()) {
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }

        if ($request->wantsJson()) {
            return response()->json([
                'success'      => true,
                'redirect_url' => route('login'),
                'message'      => $res['message'],
            ]);
        }

        return redirect()->route('login')->with('success', $res['message']);
    }
}
