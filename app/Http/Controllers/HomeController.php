<?php

namespace App\Http\Controllers;

use App\Models\SuccessStory;
use App\Models\SiteSetting;
use App\Models\Religion;
use Illuminate\Support\Facades\Cache;
use Illuminate\Http\Request;

class HomeController extends Controller
{
    public function index()
    {
        $featuredStories = SuccessStory::published()->featured()->with(['userOne', 'userTwo'])->take(3)->get();
        $hero = SiteSetting::group('hero')['hero_settings'] ?? SiteSetting::getDefaultHeroSettings();
        $religions = Cache::remember('religions', now()->addDay(), fn() => Religion::active()->ordered()->select('id', 'name')->get());
        $authUser = auth()->user();
        $isGuest  = !$authUser;

        if ($isGuest) {
            // Guest User: Interleave Female and Male profiles dynamically on refresh
            $featuredFemales = \App\Models\User::activeAndApproved()
                                ->where('gender', 'female')
                                ->whereHas('profile')
                                ->with(['profile', 'primaryPhoto'])
                                ->inRandomOrder()
                                ->take(4)
                                ->get();

            $featuredMales   = \App\Models\User::activeAndApproved()
                                ->where('gender', 'male')
                                ->whereHas('profile')
                                ->with(['profile', 'primaryPhoto'])
                                ->inRandomOrder()
                                ->take(4)
                                ->get();

            $discoverProfiles = collect();
            $maxCount = max($featuredFemales->count(), $featuredMales->count());
            for ($i = 0; $i < $maxCount; $i++) {
                if (isset($featuredFemales[$i])) $discoverProfiles->push($featuredFemales[$i]);
                if (isset($featuredMales[$i])) $discoverProfiles->push($featuredMales[$i]);
            }

            $handpickedMatches = collect();
        } else {
            // Logged-in User: Show random pool of opposite gender handpicked matches with match percentages
            $discoverProfiles  = collect();

            $handpickedMatches = \App\Models\User::activeAndApproved()
                                ->oppositeGenderOf($authUser)
                                ->excludeUserAndBlocked($authUser)
                                ->whereHas('profile')
                                ->with(['profile', 'primaryPhoto', 'partnerPreference'])
                                ->inRandomOrder()
                                ->take(16)
                                ->get()
                                ->each(function ($targetUser) use ($authUser) {
                                     $details = $authUser->calculateMatchDetails($targetUser);
                                     $targetUser->match_percentage = $details['score'];
                                     $targetUser->match_reasons    = $details['reasons'];
                                     $targetUser->is_mutual_match  = $details['is_mutual'];
                                 })
                                ->sortByDesc('match_percentage')
                                ->take(8)
                                ->values();
        }

        return view('pages.index', compact(
            'featuredStories', 'hero', 'religions', 'isGuest',
            'discoverProfiles', 'handpickedMatches'
        ));
    }

    public function about()      { return view('pages.about'); }
    public function contact()    { return view('pages.contact'); }

    public function successStories()
    {
        $stories = SuccessStory::published()->with(['userOne', 'userTwo'])->latest()->paginate(9);
        return view('pages.success-stories', compact('stories'));
    }

    public function faq()         { return view('pages.faq'); }
    public function privacy()     { return view('pages.privacy'); }
    public function terms()       { return view('pages.terms'); }
    public function childSafety() { return view('pages.child-safety'); }
    public function help()        { return view('pages.help'); }
}
