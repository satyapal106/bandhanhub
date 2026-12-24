<?php

namespace App\Http\Controllers;

use App\Http\Requests\SearchRequest;
use App\Services\SearchService;
use App\Models\Religion;
use App\Models\Community;
use App\Models\Qualification;
use App\Models\State;
use App\Models\City;
use App\Models\MaritalStatus;
use App\Models\MotherTongue;
use Illuminate\Support\Facades\Cache;

class SearchController extends Controller
{
    protected SearchService $searchService;

    public function __construct(SearchService $searchService)
    {
        $this->searchService = $searchService;
    }

    /**
     * Display the search and filter profiles page.
     */
    public function index(SearchRequest $request)
    {
        // 1. Validate request parameters
        $filters = $request->validated();

        // 2. Fetch paginated filtered profiles via SearchService
        $profiles = $this->searchService->filter($filters, 12);

        // 3. Handle AJAX request for Infinite Scroll
        if ($request->ajax() || $request->has('ajax') || $request->wantsJson()) {
            $html = view('pages.partials.profile_cards', compact('profiles'))->render();
            return response()->json([
                'html'         => $html,
                'hasMorePages' => $profiles->hasMorePages(),
                'nextPageUrl'  => $profiles->nextPageUrl(),
                'total'        => $profiles->total(),
            ]);
        }

        // 3. Cache and fetch master data for sidebar filters (24 hours TTL)
        $religions = Cache::remember('religions', now()->addDay(), fn () => Religion::active()->ordered()->select('id', 'name')->get());
        $communities = Cache::remember('communities', now()->addDay(), fn () => Community::where('is_active', true)->orderBy('name')->select('id', 'name', 'religion_id', 'slug')->get());
        $qualifications = Cache::remember('qualifications', now()->addDay(), fn () => Qualification::active()->ordered()->select('id', 'name')->get());
        $states = Cache::remember('states', now()->addDay(), fn () => State::active()->ordered()->select('id', 'name', 'country_id')->get());
        $cities = Cache::remember('cities', now()->addDay(), fn () => City::active()->ordered()->select('id', 'name', 'state_id')->get());
        $maritalStatuses = Cache::remember('marital_statuses', now()->addDay(), fn () => MaritalStatus::active()->ordered()->select('id', 'name')->get());
        $motherTongues = Cache::remember('mother_tongues', now()->addDay(), fn () => MotherTongue::active()->ordered()->select('id', 'name')->get());

        return view('pages.search', compact(
            'profiles',
            'religions',
            'communities',
            'qualifications',
            'states',
            'cities',
            'maritalStatuses',
            'motherTongues'
        ));
    }
}
