<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\BlockedUser;
use App\Models\Community;
use App\Models\DietType;
use App\Models\Favorite;
use App\Models\IncomeRange;
use App\Models\Interest;
use App\Models\MaritalStatus;
use App\Models\MotherTongue;
use App\Models\Occupation;
use App\Models\Qualification;
use App\Models\Religion;
use App\Models\User;
use App\Services\MatchingService;
use App\Services\ProfileVisibilityService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MatchController extends Controller
{
    protected MatchingService $matchingService;

    public function __construct(MatchingService $matchingService)
    {
        $this->matchingService = $matchingService;
    }

    /**
     * Get Smart Matches / Recommendations for Logged-In User
     * GET /api/v1/matches
     */
    public function index(Request $request): JsonResponse
    {
        /** @var User $authUser */
        $authUser = $request->user()->load(['profile', 'partnerPreference']);

        $query = User::with(['profile', 'partnerPreference', 'primaryPhoto', 'photos', 'profile.community'])
            ->activeAndApproved()
            ->oppositeGenderOf($authUser)
            ->excludeUserAndBlocked($authUser);

        // Match Type Filter
        $type = strtolower((string) $request->input('type', 'smart'));

        if (in_array($type, ['new', 'newly_joined', 'recent'])) {
            $query->where('created_at', '>=', now()->subDays(30))->latest();
        } elseif (in_array($type, ['near_me', 'location', 'nearby'])) {
            if ($authUser->profile && (!empty($authUser->profile->city) || !empty($authUser->profile->state))) {
                $query->whereHas('profile', function ($pq) use ($authUser) {
                    $pq->where(function ($q) use ($authUser) {
                        if (!empty($authUser->profile->city)) {
                            $q->where('city', $authUser->profile->city);
                        }
                        if (!empty($authUser->profile->state)) {
                            $q->orWhere('state', $authUser->profile->state);
                        }
                    });
                });
            }
        } elseif ($type === 'verified') {
            $query->where('is_verified_profile', true);
        } elseif ($type === 'premium') {
            $query->whereHas('subscription', fn($sq) => $sq->where('status', 'active'));
        } elseif ($type === 'my_matches' || $type === 'preferences') {
            $pref = $authUser->partnerPreference;
            if ($pref) {
                $query->whereHas('profile', function ($pq) use ($pref) {
                    // Religion preference (if explicitly set and not 'Any')
                    $religions = array_filter((array) ($pref->religion ?? []));
                    $religions = array_filter($religions, fn($r) => !in_array(strtolower(trim($r)), ['any', 'all', 'any religion', "doesn't matter"]));
                    if (!empty($religions)) {
                        $pq->whereIn('religion', $religions);
                    }

                    // Community / Caste preference
                    $commIds = $pref->preferredCommunities()->pluck('communities.id')->toArray();
                    if (!empty($commIds)) {
                        $pq->whereIn('community_id', $commIds);
                    }

                    // State preference
                    $states = array_filter((array) ($pref->preferred_states ?? ($pref->state ? [$pref->state] : [])));
                    $states = array_filter($states, fn($s) => !in_array(strtolower(trim($s)), ['any', 'all', 'any state', '']));
                    if (!empty($states)) {
                        $pq->where(function ($sq) use ($states) {
                            foreach ($states as $st) {
                                $sq->orWhere('state', 'like', "%{$st}%");
                            }
                        });
                    }

                    // City preference
                    $cities = array_filter((array) ($pref->preferred_cities ?? ($pref->city ? [$pref->city] : [])));
                    $cities = array_filter($cities, fn($c) => !in_array(strtolower(trim($c)), ['any', 'all', 'any city', '']));
                    if (!empty($cities)) {
                        $pq->where(function ($cq) use ($cities) {
                            foreach ($cities as $ct) {
                                $cq->orWhere('city', 'like', "%{$ct}%");
                            }
                        });
                    }

                    // Age preference
                    $minAge = (int) ($pref->age_from ?? $pref->age_min ?? 0);
                    $maxAge = (int) ($pref->age_to ?? $pref->age_max ?? 0);
                    if ($minAge > 18) {
                        $pq->where('date_of_birth', '<=', now()->subYears($minAge)->toDateString());
                    }
                    if ($maxAge > 0 && $maxAge < 70) {
                        $pq->where('date_of_birth', '>=', now()->subYears($maxAge + 1)->toDateString());
                    }

                    // Marital status
                    $marital = array_filter((array) ($pref->marital_status ?? []));
                    $marital = array_filter($marital, fn($m) => !in_array(strtolower(trim($m)), ['any', 'all', 'open to all', "doesn't matter"]));
                    if (!empty($marital)) {
                        $pq->whereIn('marital_status', $marital);
                    }
                });
            }
        }

        // Additional Filters
        if ($request->boolean('photo_only')) {
            $query->where(function ($q) {
                $q->whereNotNull('profile_photo')
                  ->orWhereHas('photos', fn($pq) => $pq->where('is_approved', true));
            });
        }

        if ($request->boolean('verified_only')) {
            $query->where('is_verified_profile', true);
        }

        // Filter by Explicit Profile Attributes if passed in request
        $hasCustomFilters = $request->filled('age_from') || $request->filled('min_age') ||
                            $request->filled('age_to') || $request->filled('max_age') ||
                            $request->filled('religion') || $request->filled('marital_status') ||
                            $request->filled('city') || $request->filled('state') ||
                            $request->filled('community') || $request->filled('caste');

        if ($hasCustomFilters) {
            $query->whereHas('profile', function ($pq) use ($request) {
                if ($request->filled('age_from') || $request->filled('min_age')) {
                    $minAge = (int) ($request->age_from ?? $request->min_age);
                    if ($minAge > 18) {
                        $maxDob = now()->subYears($minAge)->toDateString();
                        $pq->where('date_of_birth', '<=', $maxDob);
                    }
                }
                if ($request->filled('age_to') || $request->filled('max_age')) {
                    $maxAge = (int) ($request->age_to ?? $request->max_age);
                    if ($maxAge > 0 && $maxAge < 70) {
                        $minDob = now()->subYears($maxAge + 1)->toDateString();
                        $pq->where('date_of_birth', '>=', $minDob);
                    }
                }
                if ($request->filled('religion')) {
                    $rel = trim((string) $request->religion);
                    if (!in_array(strtolower($rel), ['any', 'all', 'any religion', "doesn't matter"])) {
                        $pq->where('religion', $rel);
                    }
                }
                if ($request->filled('marital_status')) {
                    $ms = trim((string) $request->marital_status);
                    if (!in_array(strtolower($ms), ['any', 'all', 'open to all', "doesn't matter"])) {
                        $pq->where('marital_status', $ms);
                    }
                }
                if ($request->filled('city')) {
                    $city = trim((string) $request->city);
                    if (!in_array(strtolower($city), ['any', 'all', 'any city', ''])) {
                        $pq->where('city', 'like', '%' . $city . '%');
                    }
                }
                if ($request->filled('state')) {
                    $state = trim((string) $request->state);
                    if (!in_array(strtolower($state), ['any', 'all', 'any state', ''])) {
                        $pq->where('state', 'like', '%' . $state . '%');
                    }
                }
                if ($request->filled('community') || $request->filled('caste')) {
                    $comm = trim((string) ($request->community ?? $request->caste));
                    if (!in_array(strtolower($comm), ['any', 'all', 'open to all castes', "doesn't matter"])) {
                        $pq->where(function ($subQ) use ($comm) {
                            $subQ->where('caste', 'like', '%' . $comm . '%')
                                 ->orWhereHas('community', fn($cq) => $cq->where('name', 'like', '%' . $comm . '%'));
                        });
                    }
                }
            });
        }

        $perPage = min((int) ($request->per_page ?? 15), 50);
        $candidates = $query->paginate($perPage);

        // Calculate match score for each candidate profile using batched viewer context
        $visibilityService = app(ProfileVisibilityService::class);
        $viewerCtx = $this->preloadViewerContext($authUser, $candidates->items());
        $matches = collect($candidates->items())->map(function (User $target) use ($authUser, $visibilityService, $viewerCtx) {
            return $this->formatCandidateCard($authUser, $target, $visibilityService, $viewerCtx);
        });

        // If default smart matches, sort items by match score descending
        if ($type === 'smart') {
            $matches = $matches->sortByDesc('match_score')->values();
        }

        return response()->json([
            'status' => true,
            'data'   => [
                'type'         => $type,
                'matches'      => $matches,
                'current_page' => $candidates->currentPage(),
                'last_page'    => $candidates->lastPage(),
                'per_page'     => $candidates->perPage(),
                'total'        => $candidates->total(),
            ],
        ]);
    }

    /**
     * Get New / Recently Joined Matches
     * GET /api/v1/matches/new
     */
    public function newMatches(Request $request): JsonResponse
    {
        $request->merge(['type' => 'new']);
        return $this->index($request);
    }

    /**
     * Get Nearby Matches (Same City / State)
     * GET /api/v1/matches/near-me
     */
    public function nearMe(Request $request): JsonResponse
    {
        $request->merge(['type' => 'near_me']);
        return $this->index($request);
    }

    /**
     * Get Verified Profile Matches
     * GET /api/v1/matches/verified
     */
    public function verifiedMatches(Request $request): JsonResponse
    {
        $request->merge(['type' => 'verified']);
        return $this->index($request);
    }

    /**
     * Get Mutual Preference Matches
     * GET /api/v1/matches/mutual
     */
    public function mutualMatches(Request $request): JsonResponse
    {
        $request->merge(['type' => 'mutual']);
        return $this->index($request);
    }

    /**
     * Get Premium Member Matches
     * GET /api/v1/matches/premium
     */
    public function premiumMatches(Request $request): JsonResponse
    {
        $request->merge(['type' => 'premium']);
        return $this->index($request);
    }

    /**
     * Search Profiles with Advanced Filters & Keyword/ID Search
     * GET /api/v1/search
     * POST /api/v1/search
     */
    public function search(Request $request): JsonResponse
    {
        /** @var User $authUser */
        $authUser = $request->user()->load(['profile', 'partnerPreference']);

        $query = User::with(['profile', 'partnerPreference', 'primaryPhoto', 'photos', 'profile.community'])
            ->activeAndApproved()
            ->excludeUserAndBlocked($authUser);

        // Gender filter: default to opposite gender of logged-in user unless explicitly requested (or 'any')
        if ($request->filled('gender') && strtolower((string) $request->gender) !== 'any') {
            $query->where('gender', strtolower((string) $request->gender));
        } else {
            $query->oppositeGenderOf($authUser);
        }

        // Profile ID filter (explicit profile_id, profile_id_search, or id parameter)
        $profileIdInput = $request->input('profile_id') ?? $request->input('profile_id_search') ?? $request->input('id');
        $hasExplicitProfileId = false;

        if (!empty($profileIdInput)) {
            $hasExplicitProfileId = true;
            $parsedId = $this->parseProfileId((string) $profileIdInput);
            if ($parsedId) {
                $query->where('id', $parsedId);
            } else {
                $query->where('public_id', (string) $profileIdInput);
            }
        }

        // Keyword Search (if passed in keyword or q and no explicit profile ID provided)
        $keyword = trim((string) ($request->input('keyword') ?? $request->input('q') ?? ''));
        if (!$hasExplicitProfileId && $keyword !== '') {
            $parsedKeywordId = $this->parseProfileId($keyword);
            if ($parsedKeywordId) {
                $query->where('id', $parsedKeywordId);
            } else {
                $query->where(function ($q) use ($keyword) {
                    $q->where('name', 'like', "%{$keyword}%")
                      ->orWhere('email', 'like', "%{$keyword}%")
                      ->orWhere('public_id', 'like', "%{$keyword}%")
                      ->orWhereHas('profile', function ($pq) use ($keyword) {
                          $pq->where('profession', 'like', "%{$keyword}%")
                            ->orWhere('education_level', 'like', "%{$keyword}%")
                            ->orWhere('education_field', 'like', "%{$keyword}%")
                            ->orWhere('city', 'like', "%{$keyword}%")
                            ->orWhere('state', 'like', "%{$keyword}%")
                            ->orWhere('country', 'like', "%{$keyword}%")
                            ->orWhere('religion', 'like', "%{$keyword}%")
                            ->orWhere('mother_tongue', 'like', "%{$keyword}%")
                            ->orWhere('hobbies', 'like', "%{$keyword}%")
                            ->orWhere('bio', 'like', "%{$keyword}%");
                      });
                });
            }
        }

        // Filter by Profile Attributes
        $query->whereHas('profile', function ($pq) use ($request) {
            // Age Range
            if ($request->filled('age_from') || $request->filled('min_age')) {
                $minAge = (int) ($request->age_from ?? $request->min_age);
                $maxDob = now()->subYears($minAge)->toDateString();
                $pq->where('date_of_birth', '<=', $maxDob);
            }
            if ($request->filled('age_to') || $request->filled('max_age')) {
                $maxAge = (int) ($request->age_to ?? $request->max_age);
                $minDob = now()->subYears($maxAge + 1)->toDateString();
                $pq->where('date_of_birth', '>=', $minDob);
            }

            // Religion
            $religions = $this->resolveLookupNames($request->input('religion') ?? $request->input('religion_id'), Religion::class);
            if (!empty($religions)) {
                $pq->whereIn('religion', $religions);
            }

            // Community / Caste
            $commInput = $request->input('community') ?? $request->input('community_id') ?? $request->input('caste');
            $communities = $this->resolveCommunityIds($commInput);
            if (!empty($communities)) {
                $pq->whereIn('community_id', $communities);
            } elseif (is_string($commInput) && !in_array(strtolower(trim($commInput)), ['any', 'all', 'open to all', 'open to all castes', "doesn't matter"])) {
                $commStr = trim($commInput);
                $pq->where(function ($subQ) use ($commStr) {
                    $subQ->where('caste', 'like', '%' . $commStr . '%')
                         ->orWhereHas('community', fn($cq) => $cq->where('name', 'like', '%' . $commStr . '%'));
                });
            }

            // Marital Status
            $maritalStatuses = $this->resolveLookupNames($request->input('marital_status') ?? $request->input('marital_status_id'), MaritalStatus::class);
            if (!empty($maritalStatuses)) {
                $pq->whereIn('marital_status', $maritalStatuses);
            }

            // Mother Tongue / Language
            $motherTongues = $this->resolveLookupNames($request->input('mother_tongue') ?? $request->input('mother_tongue_id') ?? $request->input('language'), MotherTongue::class);
            if (!empty($motherTongues)) {
                $pq->whereIn('mother_tongue', $motherTongues);
            }

            // Education Level / Qualification
            $educations = $this->resolveLookupNames($request->input('education') ?? $request->input('education_level') ?? $request->input('qualification_id'), Qualification::class);
            if (!empty($educations)) {
                $pq->where(function ($q) use ($educations) {
                    foreach ($educations as $edu) {
                        $q->orWhere('education_level', 'like', "%{$edu}%");
                    }
                });
            }

            // Occupation / Profession
            $occupations = $this->resolveLookupNames($request->input('occupation') ?? $request->input('profession') ?? $request->input('occupation_id'), Occupation::class);
            if (!empty($occupations)) {
                $pq->where(function ($q) use ($occupations) {
                    foreach ($occupations as $occ) {
                        $q->orWhere('profession', 'like', "%{$occ}%");
                    }
                });
            }

            // Income Range
            $incomes = $this->resolveLookupNames($request->input('annual_income') ?? $request->input('income') ?? $request->input('income_range_id'), IncomeRange::class);
            if (!empty($incomes)) {
                $pq->whereIn('annual_income', $incomes);
            }

            // Diet
            $diets = $this->resolveLookupNames($request->input('diet') ?? $request->input('diet_type_id'), DietType::class);
            if (!empty($diets)) {
                $pq->whereIn('diet', $diets);
            }

            // Manglik Status
            if ($request->filled('manglik') || $request->filled('manglik_status')) {
                $manglik = (string) ($request->input('manglik') ?? $request->input('manglik_status'));
                $pq->where('manglik_status', 'like', "%{$manglik}%");
            }

            // Location Filters
            if ($request->filled('city')) {
                $city = trim((string) $request->input('city'));
                if (!in_array(strtolower($city), ['any', 'all', 'any city', ''])) {
                    $pq->where('city', 'like', '%' . $city . '%');
                }
            }
            if ($request->filled('state')) {
                $state = trim((string) $request->input('state'));
                if (!in_array(strtolower($state), ['any', 'all', 'any state', ''])) {
                    $pq->where('state', 'like', '%' . $state . '%');
                }
            }
            if ($request->filled('country')) {
                $country = trim((string) $request->input('country'));
                if (!in_array(strtolower($country), ['any', 'all', 'any country', ''])) {
                    $pq->where('country', 'like', '%' . $country . '%');
                }
            }
        });

        // Photo Only Filter
        if ($request->boolean('photo_only')) {
            $query->where(function ($q) {
                $q->whereNotNull('profile_photo')
                  ->orWhereHas('photos', fn($pq) => $pq->where('is_approved', true));
            });
        }

        // Verified Profile Only Filter
        if ($request->boolean('verified_only')) {
            $query->where('is_verified_profile', true);
        }

        // Sorting
        $sortBy = strtolower((string) ($request->input('sort_by') ?? $request->input('sort') ?? 'relevance'));

        switch ($sortBy) {
            case 'recent':
            case 'newest':
            case 'latest':
                $query->latest();
                break;
            case 'last_active':
            case 'last_seen':
                $query->orderBy('last_seen_at', 'desc');
                break;
            default:
                $query->latest();
                break;
        }

        $perPage = min((int) ($request->input('per_page', 15)), 50);
        $results = $query->paginate($perPage);

        $visibilityService = app(ProfileVisibilityService::class);
        $viewerCtx = $this->preloadViewerContext($authUser, $results->items());
        $items = collect($results->items())->map(function (User $target) use ($authUser, $visibilityService, $viewerCtx) {
            return $this->formatCandidateCard($authUser, $target, $visibilityService, $viewerCtx);
        });

        // Default relevance / match score sorting
        if (in_array($sortBy, ['relevance', 'smart', 'match_score'])) {
            $items = $items->sortByDesc('match_score')->values();
        }

        return response()->json([
            'status'  => true,
            'message' => 'Search results retrieved successfully.',
            'data'    => [
                'results'      => $items,
                'current_page' => $results->currentPage(),
                'last_page'    => $results->lastPage(),
                'per_page'     => $results->perPage(),
                'total'        => $results->total(),
            ],
        ]);
    }

    /**
     * Batch-preload favorites, interests, block pairs, and subscription status for candidate lists.
     */
    protected function preloadViewerContext(User $authUser, array $targets): array
    {
        $targetIds = collect($targets)->pluck('id')->filter()->unique()->values()->all();
        $hasActiveSub = $authUser->hasActiveSubscription();
        $isAdmin = $authUser->isAdmin();

        if (empty($targetIds)) {
            return [
                'has_active_sub' => $hasActiveSub,
                'is_admin'       => $isAdmin,
                'favorites'      => [],
                'blocked'        => [],
                'accepted'       => [],
                'interests'      => [],
            ];
        }

        $favSet = array_fill_keys(
            Favorite::where('user_id', $authUser->id)
                ->whereIn('favorite_user_id', $targetIds)
                ->pluck('favorite_user_id')
                ->all(),
            true
        );

        $blockedSet = [];
        $blockedRows = BlockedUser::where(function ($q) use ($authUser, $targetIds) {
            $q->where('user_id', $authUser->id)->whereIn('blocked_id', $targetIds);
        })->orWhere(function ($q) use ($authUser, $targetIds) {
            $q->whereIn('user_id', $targetIds)->where('blocked_id', $authUser->id);
        })->get(['user_id', 'blocked_id']);

        foreach ($blockedRows as $row) {
            $uid = $row->user_id === $authUser->id ? (int) $row->blocked_id : (int) $row->user_id;
            $blockedSet[$uid] = true;
        }

        $acceptedSet = [];
        $interestsMap = [];
        $interestRows = Interest::where(function ($q) use ($authUser, $targetIds) {
            $q->where('sender_id', $authUser->id)->whereIn('receiver_id', $targetIds);
        })->orWhere(function ($q) use ($authUser, $targetIds) {
            $q->whereIn('sender_id', $targetIds)->where('receiver_id', $authUser->id);
        })->get();

        foreach ($interestRows as $row) {
            $uid = $row->sender_id === $authUser->id ? (int) $row->receiver_id : (int) $row->sender_id;
            if (!isset($interestsMap[$uid])) {
                $interestsMap[$uid] = $row;
            }
            if ($row->status === 'accepted') {
                $acceptedSet[$uid] = true;
            }
        }

        return [
            'has_active_sub' => $hasActiveSub,
            'is_admin'       => $isAdmin,
            'favorites'      => $favSet,
            'blocked'        => $blockedSet,
            'accepted'       => $acceptedSet,
            'interests'      => $interestsMap,
        ];
    }

    /**
     * Format a match/search candidate card respecting all privacy settings.
     */
    protected function formatCandidateCard(
        User $authUser,
        User $target,
        ProfileVisibilityService $visibilityService,
        ?array $viewerCtx = null
    ): array {
        $matchDetails = $this->matchingService->evaluateMatch($authUser, $target);
        $targetId = (int) $target->id;

        if ($viewerCtx !== null) {
            $hasActiveSub = $viewerCtx['has_active_sub'];
            $isSelfOrAdmin = $authUser->id === $targetId || $viewerCtx['is_admin'];
            $isBlocked = !$isSelfOrAdmin && isset($viewerCtx['blocked'][$targetId]);
            $isMutuallyAccepted = isset($viewerCtx['accepted'][$targetId]);
            $isFavorited = isset($viewerCtx['favorites'][$targetId]);
            $interest = $viewerCtx['interests'][$targetId] ?? null;

            $photoVis = $target->photo_visibility ?? 'public';
            $canViewPhoto = $isSelfOrAdmin || (!$isBlocked && match ($photoVis) {
                'public', 'members'            => true,
                'accepted_interest', 'private' => $isMutuallyAccepted,
                'premium'                      => $hasActiveSub,
                default                        => true,
            });
            $isPhotoBlurred = !$canViewPhoto && !$isBlocked && $photoVis === 'private';
            $isPhotoHidden = !$canViewPhoto && ($isBlocked || $photoVis !== 'private');

            $dobAccess = $visibilityService->getDobAccess($authUser, $target);
            $incomeVis = $target->income_visibility ?? 'public';
            $canIncome = $isSelfOrAdmin || (!$isBlocked && match ($incomeVis) {
                'private' => false,
                'premium' => $hasActiveSub,
                default   => true,
            });
            $contactVis = $target->contact_visibility ?? 'accepted_interest';
            $canContact = $isSelfOrAdmin || (!$isBlocked && match ($contactVis) {
                'private' => false,
                'public'  => true,
                'premium' => $hasActiveSub,
                default   => $isMutuallyAccepted && $hasActiveSub,
            });

            $privacyFlags = [
                'can_view_photo'             => $canViewPhoto,
                'is_photo_blurred'           => $isPhotoBlurred,
                'is_photo_hidden'            => $isPhotoHidden,
                'photo_visibility'           => $photoVis,
                'show_age'                   => $dobAccess['show_age'],
                'show_dob'                   => $dobAccess['show_dob'],
                'dob_visibility'             => $dobAccess['dob_visibility'],
                'can_view_income'            => $canIncome,
                'income_visibility'          => $incomeVis,
                'can_view_contact'           => $canContact,
                'contact_visibility'         => $contactVis,
                'contact_details_visibility' => $target->contact_details_visibility ?? 'both',
                'message_privacy'            => $target->message_privacy ?? 'accepted_interest',
            ];
            $rawPhoto = !$isPhotoHidden ? $target->photo_url : null;
            $viewerPhotoUrl = $rawPhoto ? $visibilityService->signStreamUrl($rawPhoto, $authUser, $target) : null;
        } else {
            $interest = $authUser->interestWith($targetId);
            $isMutuallyAccepted = $authUser->hasMutualAcceptanceWith($targetId);
            $isFavorited = $authUser->hasFavorited($targetId);
            $privacyFlags = $visibilityService->getPrivacyFlagsForViewer($authUser, $target);
            $viewerPhotoUrl = $visibilityService->getViewerPhotoUrl($authUser, $target);
        }

        $rawProfile = $target->profile ? [
            'age'             => $target->profile->age,
            'date_of_birth'   => $target->profile->date_of_birth?->toDateString(),
            'height'          => $target->profile->height,
            'weight'          => $target->profile->weight,
            'religion'        => $target->profile->religion,
            'mother_tongue'   => $target->profile->mother_tongue,
            'marital_status'  => $target->profile->marital_status,
            'profession'      => $target->profile->profession,
            'education_level' => $target->profile->education_level,
            'annual_income'   => $target->profile->annual_income,
            'diet'            => $target->profile->diet,
            'city'            => $target->profile->city,
            'state'           => $target->profile->state,
            'country'         => $target->profile->country,
            'bio'             => $target->profile->bio,
            'hobbies'         => $target->profile->hobbies,
            'community'       => $target->profile->community?->name ?? $target->profile->caste,
            'caste'           => $target->profile->caste ?? $target->profile->community?->name,
        ] : null;

        if ($rawProfile) {
            if (!$privacyFlags['show_age']) {
                $rawProfile['age'] = null;
            }
            if (!$privacyFlags['show_dob']) {
                $rawProfile['date_of_birth'] = null;
            }
            if (!$privacyFlags['can_view_income']) {
                $rawProfile['annual_income'] = null;
            }
        }

        return array_merge([
            'user' => array_merge([
                'id'                  => $target->id,
                'public_id'           => $target->public_id,
                'profile_id'          => $target->profile_id,
                'name'                => $target->name,
                'gender'              => $target->gender,
                'photo_url'           => $viewerPhotoUrl,
                'is_verified_profile' => (bool) $target->is_verified_profile,
                'last_seen_at'        => $target->last_seen_at?->toIso8601String(),
                'created_at'          => $target->created_at?->toIso8601String(),
                'profile'             => $rawProfile,
            ], $privacyFlags),
            'match_score'          => $matchDetails['score'],
            'match_reasons'        => array_slice($matchDetails['reasons'] ?? [], 0, 5),
            'is_favorited'         => $isFavorited,
            'is_mutually_accepted' => $isMutuallyAccepted,
            'interest'             => $interest ? [
                'id'        => $interest->id,
                'status'    => $interest->status,
                'is_sender' => $interest->sender_id === $authUser->id,
                'sent_at'   => $interest->created_at?->toIso8601String(),
            ] : null,
        ], $privacyFlags);
    }

    /**
     * Parse profile ID string into numeric User ID.
     * Supports formats like "BHM00012", "BHF00005", "BH00002", "00012", "12".
     */
    protected function parseProfileId(string $input): ?int
    {
        $input = trim($input);
        if (preg_match('/^(BHM|BHF|BH)?\s*[-_]?\s*(\d+)$/i', $input, $matches)) {
            return (int) $matches[2];
        }
        return null;
    }

    /**
     * Resolve single string/numeric or array of lookup IDs/names into string names.
     */
    protected function resolveLookupNames(mixed $values, string $modelClass): array
    {
        if (empty($values)) {
            return [];
        }
        $values = is_array($values) ? $values : [$values];
        $resolved = [];
        $idsToFetch = [];

        foreach ($values as $val) {
            if (is_numeric($val)) {
                $idsToFetch[] = (int) $val;
            } elseif (is_string($val) && trim($val) !== '') {
                $resolved[] = trim($val);
            }
        }

        if (!empty($idsToFetch)) {
            $names = $modelClass::whereIn('id', $idsToFetch)->pluck('name')->toArray();
            $resolved = array_merge($resolved, $names);
        }

        $ignoredTerms = ['any', 'all', 'any religion', "doesn't matter", 'open to all', 'any language', 'any state', 'any city', 'any profession', 'any occupation', 'open to all castes', 'any age', 'any height'];
        $resolved = array_values(array_filter(array_unique($resolved), function ($term) use ($ignoredTerms) {
            return !in_array(strtolower(trim($term)), $ignoredTerms);
        }));

        return $resolved;
    }

    /**
     * Resolve community names or IDs into array of community IDs.
     */
    protected function resolveCommunityIds(mixed $values): array
    {
        if (empty($values)) {
            return [];
        }
        $values = is_array($values) ? $values : [$values];
        $ids = [];
        $names = [];

        $ignoredTerms = ['any', 'all', 'open to all', 'open to all castes', "doesn't matter"];

        foreach ($values as $val) {
            if (is_numeric($val)) {
                $ids[] = (int) $val;
            } elseif (is_string($val) && trim($val) !== '') {
                if (!in_array(strtolower(trim($val)), $ignoredTerms)) {
                    $names[] = trim($val);
                }
            }
        }

        if (!empty($names)) {
            $foundIds = Community::whereIn('name', $names)->pluck('id')->toArray();
            $ids = array_merge($ids, $foundIds);
        }

        return array_values(array_unique($ids));
    }
}
