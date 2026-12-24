<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Religion;
use App\Models\Community;
use App\Models\Qualification;
use App\Models\State;
use App\Models\City;
use App\Models\MaritalStatus;
use App\Models\MotherTongue;
use App\Models\Height;
use App\Models\IncomeRange;
use App\Services\MatchingService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Pagination\LengthAwarePaginator;

class MatchController extends Controller
{
    protected MatchingService $matchingService;

    public function __construct(MatchingService $matchingService)
    {
        $this->matchingService = $matchingService;
    }

    /**
     * Display the My Matches page with dynamic Search Modal criteria filtering & profile ID lookup.
     */
    public function index(Request $request)
    {
        /** @var User $user */
        $user = Auth::user();

        if ($user->isAdmin()) {
            return redirect()->route('admin.dashboard');
        }

        $user->load(['profile', 'partnerPreference']);

        $filter = $request->get('filter', 'my_matches'); // 'search', 'my_matches', 'new', 'daily', 'near_me', 'more_matches'
        if ($filter === 'all') {
            $filter = 'my_matches';
        }
        $sort = $request->get('sort', 'match_desc'); // 'match_desc', 'age_asc', 'age_desc', 'latest'

        $query = User::activeAndApproved()
            ->oppositeGenderOf($user)
            ->excludeUserAndBlocked($user)
            ->with(['profile', 'primaryPhoto', 'familyDetail', 'partnerPreference']);

        $candidates = $query->get();

        // Evaluate match score for every candidate
        $evaluatedMatches = $candidates->map(function (User $candidate) use ($user) {
            $matchDetails = $this->matchingService->evaluateMatch($user, $candidate);
            $candidate->match_percentage = $matchDetails['score'];
            $candidate->match_details    = $matchDetails;
            return $candidate;
        });

        $userCity  = strtolower(trim($user->profile?->city ?? ''));
        $userState = strtolower(trim($user->profile?->state ?? ''));

        // Sub-lists for standard tabs
        $myMatchesList = $evaluatedMatches->filter(fn($m) => $m->match_percentage >= 40 || !empty($m->match_details['matched']));
        $newList       = $evaluatedMatches->filter(fn($m) => $m->created_at >= now()->subDays(30));
        $dailyList     = $evaluatedMatches->sortByDesc('match_percentage')->take(10)->values();
        $nearMeList    = $evaluatedMatches->filter(function($m) use ($userCity, $userState) {
            $cCity  = strtolower(trim($m->profile?->city ?? ''));
            $cState = strtolower(trim($m->profile?->state ?? ''));
            return ($userCity && $cCity === $userCity) || ($userState && $cState === $userState);
        })->values();
        $moreList      = $evaluatedMatches;

        // Custom Search Criteria / Profile ID lookup filtering
        $searchMode      = $request->get('search_mode', 'criteria'); // 'criteria' or 'profile_id'
        $profileIdInput  = trim((string) $request->get('profile_id_search', ''));
        $hasCustomSearch = $request->has('search_mode') || $filter === 'search';

        $searchList = $evaluatedMatches;

        if ($hasCustomSearch) {
            $filter = 'search';

            if ($searchMode === 'profile_id' && !empty($profileIdInput)) {
                $cleanId = strtoupper(preg_replace('/[^a-zA-Z0-9]/', '', $profileIdInput));
                $searchList = $evaluatedMatches->filter(function($m) use ($cleanId) {
                    $mProfId = strtoupper($m->profile_id);
                    return str_contains($mProfId, $cleanId) || (string)$m->id === $cleanId;
                });
            } else {
                // Criteria filtering
                if ($request->filled('age_min')) {
                    $minAge = (int) $request->age_min;
                    $searchList = $searchList->filter(fn($m) => ($m->profile?->age ?? 0) >= $minAge);
                }
                if ($request->filled('age_max')) {
                    $maxAge = (int) $request->age_max;
                    $searchList = $searchList->filter(fn($m) => ($m->profile?->age ?? 99) <= $maxAge);
                }
                if ($request->filled('height_min')) {
                    $hVal = (string) $request->height_min;
                    $searchList = $searchList->filter(fn($m) => strcasecmp((string)$m->profile?->height, $hVal) === 0 || str_contains(strtolower((string)$m->profile?->height), strtolower($hVal)));
                }
                if ($request->filled('marital_status')) {

                    $ms = (array) $request->marital_status;
                    $searchList = $searchList->filter(fn($m) => in_array($m->profile?->marital_status, $ms));
                }
                if ($request->filled('religion')) {
                    $relArr = (array) $request->religion;
                    $searchList = $searchList->filter(function($m) use ($relArr) {
                        $userRel = (string)$m->profile?->religion;
                        foreach ($relArr as $r) {
                            if (strcasecmp($userRel, (string)$r) === 0) return true;
                        }
                        return false;
                    });
                }
                if ($request->filled('community_id')) {
                    $commIds = array_map('intval', (array) $request->community_id);
                    $searchList = $searchList->filter(fn($m) => in_array((int)$m->profile?->community_id, $commIds, true));
                }
                if ($request->filled('mother_tongue')) {
                    $mtArr = (array) $request->mother_tongue;
                    $searchList = $searchList->filter(function($m) use ($mtArr) {
                        $userMt = (string)$m->profile?->mother_tongue;
                        foreach ($mtArr as $t) {
                            if (strcasecmp($userMt, (string)$t) === 0) return true;
                        }
                        return false;
                    });
                }

                if ($request->filled('country')) {
                    $country = (string) $request->country;
                    $searchList = $searchList->filter(fn($m) => strcasecmp((string)$m->profile?->country, $country) === 0);
                }
                if ($request->filled('state')) {
                    $stArr = (array) $request->state;
                    $searchList = $searchList->filter(function($m) use ($stArr) {
                        $userSt = (string)$m->profile?->state;
                        foreach ($stArr as $s) {
                            if (strcasecmp($userSt, (string)$s) === 0) return true;
                        }
                        return false;
                    });
                }
                if ($request->filled('city')) {
                    $ct = (string) $request->city;
                    $searchList = $searchList->filter(fn($m) => strcasecmp((string)$m->profile?->city, $ct) === 0);
                }
                if ($request->filled('education')) {
                    $eduArr = (array) $request->education;
                    $searchList = $searchList->filter(function($m) use ($eduArr) {
                        $userEdu = (string)$m->profile?->education_level;
                        foreach ($eduArr as $e) {
                            if (strcasecmp($userEdu, (string)$e) === 0) return true;
                        }
                        return false;
                    });
                }

                if ($request->filled('occupation')) {
                    $occ = (string) $request->occupation;
                    $searchList = $searchList->filter(fn($m) => strcasecmp((string)$m->profile?->profession, $occ) === 0);
                }
                if ($request->filled('income')) {
                    $incVal = (string) $request->income;
                    $searchList = $searchList->filter(function($m) use ($incVal, $request) {
                        $pInc = (string) $m->profile?->annual_income;
                        if (empty($pInc)) {
                            return $request->boolean('include_unspecified_income');
                        }
                        return strcasecmp($pInc, $incVal) === 0 || str_contains(strtolower($pInc), strtolower($incVal));
                    });
                }
                if ($request->boolean('with_photo')) {
                    $searchList = $searchList->filter(fn($m) => !empty($m->profile_photo) || $m->primaryPhoto !== null);
                }
                if ($request->boolean('verified_only')) {
                    $searchList = $searchList->filter(fn($m) => $m->is_verified_profile === true);
                }
                if ($request->boolean('premium_only')) {
                    $searchList = $searchList->filter(fn($m) => $m->isPremium());
                }
                if ($request->boolean('online_only')) {
                    $searchList = $searchList->filter(fn($m) => $m->isOnline());
                }
            }
        }

        // Statistics for tab badges
        $stats = [
            'search'       => $searchList->count(),
            'my_matches'   => $myMatchesList->count(),
            'new'          => $newList->count(),
            'daily'        => $dailyList->count(),
            'near_me'      => $nearMeList->count(),
            'more_matches' => $moreList->count(),
        ];

        // Filter current result set based on selected tab
        $filteredMatches = match ($filter) {
            'search'       => $searchList,
            'new'          => $newList,
            'daily'        => $dailyList,
            'near_me'      => $nearMeList,
            'more_matches' => $moreList,
            default        => $myMatchesList,
        };

        // Apply Sorting
        $sortedMatches = match ($sort) {
            'age_asc'   => $filteredMatches->sortBy(fn($m) => optional($m->profile)->age ?? 999),
            'age_desc'  => $filteredMatches->sortByDesc(fn($m) => optional($m->profile)->age ?? 0),
            'latest'    => $filteredMatches->sortByDesc('created_at'),
            default     => $filteredMatches->sortByDesc('match_percentage'),
        };
        $sortedMatches = $sortedMatches->values();

        // Manual Pagination (12 per page)
        $page    = (int) $request->get('page', 1);
        $perPage = 12;
        $total   = $sortedMatches->count();
        $items   = $sortedMatches->slice(($page - 1) * $perPage, $perPage)->values();

        $matches = new LengthAwarePaginator(
            $items,
            $total,
            $perPage,
            $page,
            ['path' => $request->url(), 'query' => $request->query()]
        );

        // Fetch master data for search modal dropdowns
        $religions       = Cache::remember('religions', now()->addDay(), fn () => Religion::where('is_active', true)->orderBy('sort_order')->select('id', 'name')->get());
        $communities     = Cache::remember('communities', now()->addDay(), fn () => Community::where('is_active', true)->orderBy('name')->select('id', 'name', 'religion_id', 'slug')->get());
        $qualifications  = Cache::remember('qualifications', now()->addDay(), fn () => Qualification::where('is_active', true)->orderBy('sort_order')->select('id', 'name')->get());
        $states          = Cache::remember('states', now()->addDay(), fn () => State::where('is_active', true)->orderBy('name')->select('id', 'name', 'country_id')->get());
        $maritalStatuses = Cache::remember('marital_statuses', now()->addDay(), fn () => MaritalStatus::where('is_active', true)->orderBy('sort_order')->select('id', 'name')->get());
        $motherTongues   = Cache::remember('mother_tongues', now()->addDay(), fn () => MotherTongue::where('is_active', true)->orderBy('name')->select('id', 'name')->get());
        $heights         = Cache::remember('heights', now()->addDay(), fn () => Height::where('is_active', true)->orderBy('sort_order')->select('id', 'name')->get());
        $incomeRanges    = Cache::remember('income_ranges', now()->addDay(), fn () => IncomeRange::where('is_active', true)->where('name', 'not like', '%$%')->where('name', 'not like', '%USD%')->orderBy('sort_order')->select('id', 'name')->get());

        return view('dashboard.matches.index', compact(
            'matches', 'filter', 'sort', 'stats', 'user',
            'religions', 'communities', 'qualifications', 'states',
            'maritalStatuses', 'motherTongues', 'heights', 'incomeRanges',
            'hasCustomSearch', 'searchMode', 'profileIdInput'
        ));
    }
}
