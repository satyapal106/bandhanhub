@extends(Auth::check() ? 'layouts.dashboard' : 'layouts.app')

@section('title', 'Search Verified Matrimony Profiles - BandhanHub')
@section('meta_description', 'Search verified Indian brides and grooms on BandhanHub by age, religion, community, city, education, and profession to find your ideal match.')
@section('meta_keywords', 'search matrimony profiles, Indian bride search, Indian groom search, community matrimony search, BandhanHub match finder')
@section('schema_type', 'SearchResultsPage')
@section('page-title', 'Search Profiles')
@section('page-subtitle', 'Find your perfect match using our advanced filters')

@section('styles')
<style>
    .filter-input { width:100%; padding:0.5rem 0.75rem; border:1px solid #e5e7eb; border-radius:0.625rem; background:white; font-size:0.8125rem; transition:all 0.2s; color: #1f2937; font-weight: 500; }
    .filter-input:focus { outline:none; border-color:#c89b3c; box-shadow:0 0 0 2px rgba(200,155,60,0.1); }
    .profile-card { transition: all 0.25s ease; }
    .profile-card:hover { transform: translateY(-4px); box-shadow: 0 15px 35px rgba(0,0,0,0.12); }
    .match-tag { font-size:0.65rem; padding:2px 8px; border-radius:9999px; font-weight:600; }
</style>
@endsection

@section('content')
<div class="animate-fadeIn {{ Auth::check() ? '' : 'max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-24 pb-16' }} space-y-6">
    @guest
    <div class="text-center sm:text-left">
        <h1 class="font-serif text-2xl sm:text-3xl font-bold text-maroon">Search Verified Matrimonial Profiles</h1>
        <p class="text-sm text-gray-600 mt-1">Filter Indian brides and grooms by age, religion, community, location, and education.</p>
    </div>
    @endguest

    {{-- ── Top Horizontal Filter Bar ──────────────────────────────────── --}}
    <form method="GET" action="{{ route('search') }}" id="filterForm" class="bg-white rounded-2xl border border-gold/20 shadow-xl p-5">
        <input type="hidden" name="sort" id="hiddenSortInput" value="{{ request('sort', 'newest') }}">
        <div class="flex items-center justify-between mb-4 pb-3 border-b border-gray-100">
            <div class="flex items-center gap-2">
                <span class="text-xl">🔍</span>
                <h3 class="font-serif font-bold text-darkgray text-lg">Search Filters</h3>
            </div>
            <a href="{{ route('search') }}" class="text-xs text-maroon hover:text-gold font-semibold transition-colors">Reset All</a>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 xl:grid-cols-5 gap-3.5">
            {{-- Looking For --}}
            @auth
            <div>
                <label class="block text-xs font-bold text-darkgray uppercase tracking-wide mb-1">Looking For</label>
                <div class="bg-maroon/5 border border-maroon/20 rounded-xl p-2 flex items-center justify-between text-xs font-bold text-maroon h-[38px]">
                    <span class="truncate">🔒 {{ auth()->user()->gender === 'male' ? 'Female' : 'Male' }} matches</span>
                </div>
            </div>
            @else
            <div>
                <label class="block text-xs font-bold text-darkgray uppercase tracking-wide mb-1">Looking For</label>
                <select name="looking_for" class="filter-input">
                    <option value="">Any / Opposite</option>
                    <option value="female" {{ request('looking_for') === 'female' ? 'selected' : '' }}>Female</option>
                    <option value="male" {{ request('looking_for') === 'male' ? 'selected' : '' }}>Male</option>
                </select>
            </div>
            @endauth

            {{-- Age Range --}}
            <div>
                <label class="block text-xs font-bold text-darkgray uppercase tracking-wide mb-1">Age Range</label>
                <div class="grid grid-cols-2 gap-1">
                    <select name="age_from" class="filter-input">
                        <option value="">From</option>
                        @foreach(range(18, 60) as $a)
                        <option value="{{ $a }}" {{ request('age_from') == $a ? 'selected' : '' }}>{{ $a }} Yrs</option>
                        @endforeach
                    </select>
                    <select name="age_to" class="filter-input">
                        <option value="">To</option>
                        @foreach(range(18, 65) as $a)
                        <option value="{{ $a }}" {{ request('age_to') == $a ? 'selected' : '' }}>{{ $a }} Yrs</option>
                        @endforeach
                    </select>
                </div>
            </div>

            {{-- Religion --}}
            <div>
                <label class="block text-xs font-bold text-darkgray uppercase tracking-wide mb-1">Religion</label>
                <select name="religion" id="religionSelect" class="filter-input">
                    <option value="all">Any Religion</option>
                    @if(isset($religions) && $religions->isNotEmpty())
                        @foreach($religions as $r)
                        <option value="{{ $r->name }}" data-religion-id="{{ $r->id }}" {{ request('religion') === $r->name || request('religion') == $r->id ? 'selected' : '' }}>{{ $r->name }}</option>
                        @endforeach
                    @else
                        @foreach(['Hindu','Muslim','Christian','Sikh','Buddhist','Jain'] as $r)
                        <option value="{{ $r }}" {{ request('religion') === $r ? 'selected' : '' }}>{{ $r }}</option>
                        @endforeach
                    @endif
                </select>
            </div>

            {{-- Community --}}
            <div>
                <label class="block text-xs font-bold text-darkgray uppercase tracking-wide mb-1">Community</label>
                <select name="community_id" id="communitySelect" class="filter-input">
                    <option value="">Any Community</option>
                    @php
                        $commList = isset($communities) && $communities->isNotEmpty()
                            ? $communities
                            : \App\Models\Community::where('is_active', true)->orderBy('name')->get();
                    @endphp
                    @foreach($commList as $comm)
                    <option value="{{ $comm->id }}" data-religion-id="{{ $comm->religion_id }}" {{ request('community_id') == $comm->id ? 'selected' : '' }}>{{ $comm->name }}</option>
                    @endforeach
                </select>
            </div>

            {{-- Marital Status --}}
            <div>
                <label class="block text-xs font-bold text-darkgray uppercase tracking-wide mb-1">Marital Status</label>
                <select name="marital_status" class="filter-input">
                    <option value="all">Any Status</option>
                    @php
                        $maritalStatusesList = (isset($maritalStatuses) && $maritalStatuses->isNotEmpty()) 
                            ? $maritalStatuses 
                            : \App\Models\MaritalStatus::active()->ordered()->get();
                    @endphp
                    @foreach($maritalStatusesList as $ms)
                        <option value="{{ $ms->name }}" {{ (request('marital_status') === $ms->name || request('marital_status') == $ms->id || request('marital_status') === \Illuminate\Support\Str::slug($ms->name, '_')) ? 'selected' : '' }}>{{ $ms->name }}</option>
                    @endforeach
                </select>
            </div>

            {{-- Mother Tongue --}}
            <div>
                <label class="block text-xs font-bold text-darkgray uppercase tracking-wide mb-1">Mother Tongue</label>
                <select name="mother_tongue" class="filter-input">
                    <option value="all">Any Tongue</option>
                    @if(isset($motherTongues) && $motherTongues->isNotEmpty())
                        @foreach($motherTongues as $mt)
                        <option value="{{ $mt->name }}" {{ request('mother_tongue') === $mt->name ? 'selected' : '' }}>{{ $mt->name }}</option>
                        @endforeach
                    @else
                        @foreach(['Hindi','Punjabi','Marathi','Bengali','Tamil','Telugu','Gujarati'] as $mt)
                        <option value="{{ $mt }}" {{ request('mother_tongue') === $mt ? 'selected' : '' }}>{{ $mt }}</option>
                        @endforeach
                    @endif
                </select>
            </div>

            {{-- Education --}}
            <div>
                <label class="block text-xs font-bold text-darkgray uppercase tracking-wide mb-1">Education</label>
                <select name="education" class="filter-input">
                    <option value="all">Any Level</option>
                    @if(isset($qualifications) && $qualifications->isNotEmpty())
                        @foreach($qualifications as $edu)
                        <option value="{{ $edu->id }}" {{ request('education') == $edu->id || request('education') === $edu->name ? 'selected' : '' }}>{{ $edu->name }}</option>
                        @endforeach
                    @else
                        @foreach(['Graduate','Post Graduate','Doctorate','MBA','MBBS/MD','Professional'] as $e)
                        <option value="{{ $e }}" {{ request('education') === $e ? 'selected' : '' }}>{{ $e }}</option>
                        @endforeach
                    @endif
                </select>
            </div>

            {{-- State --}}
            <div>
                <label class="block text-xs font-bold text-darkgray uppercase tracking-wide mb-1">State</label>
                @if(isset($states) && $states->isNotEmpty())
                <select name="state" class="filter-input">
                    <option value="all">Any State</option>
                    @foreach($states as $st)
                    <option value="{{ $st->id }}" {{ request('state') == $st->id || request('state') === $st->name ? 'selected' : '' }}>{{ $st->name }}</option>
                    @endforeach
                </select>
                @else
                <input type="text" name="state" value="{{ request('state') }}" placeholder="Enter state..." class="filter-input">
                @endif
            </div>

            {{-- City --}}
            <div>
                <label class="block text-xs font-bold text-darkgray uppercase tracking-wide mb-1">City</label>
                @if(isset($cities) && $cities->isNotEmpty())
                <select name="city" class="filter-input">
                    <option value="all">Any City</option>
                    @foreach($cities as $ct)
                    <option value="{{ $ct->id }}" {{ request('city') == $ct->id || request('city') === $ct->name ? 'selected' : '' }}>{{ $ct->name }}</option>
                    @endforeach
                </select>
                @else
                <input type="text" name="city" value="{{ request('city') }}" placeholder="Enter city..." class="filter-input">
                @endif
            </div>

            {{-- Keyword Search --}}
            <div>
                <label class="block text-xs font-bold text-darkgray uppercase tracking-wide mb-1">Keyword / Name</label>
                <input type="text" name="q" value="{{ request('q') }}" placeholder="Search name or bio..." class="filter-input">
            </div>
        </div>

        {{-- Submit Row --}}
        <div class="flex items-center justify-end gap-3 pt-4 mt-4 border-t border-gray-100">
            <a href="{{ route('search') }}" class="px-6 py-2.5 border border-gold/40 hover:border-maroon bg-cream/30 hover:bg-maroon/5 text-darkgray text-xs font-bold rounded-xl shadow-sm transition-all flex items-center gap-1.5">
                <svg class="w-4 h-4 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                </svg>
                <span>Reset Filters</span>
            </a>
            <button type="submit" class="px-8 bg-gradient-to-r from-maroon to-[#b5193a] text-white text-xs font-bold py-2.5 rounded-xl hover:opacity-90 shadow-lg transition-all transform hover:-translate-y-0.5">
                Apply Filters
            </button>
        </div>
    </form>

    {{-- ── Results ──────────────────────────────────────────────────────── --}}
    <div class="w-full">
        {{-- Sort + Count Bar --}}
        <div class="flex items-center justify-between mb-6 bg-white rounded-2xl border border-gold/20 shadow-sm p-4 flex-wrap gap-3">
            <div>
                <p class="text-sm text-gray-600 font-medium">
                    <span class="font-bold text-maroon text-lg">{{ $profiles->total() }}</span> profiles matching your criteria
                </p>
            </div>
            <div class="flex items-center gap-2">
                <label class="text-xs text-gray-500 font-bold uppercase tracking-wider">Sort By:</label>
                <select name="sort_select" onchange="document.getElementById('hiddenSortInput').value = this.value; document.getElementById('filterForm').submit();"
                        class="text-xs font-semibold border border-gold/30 rounded-lg px-3 py-2 bg-cream/30 focus:outline-none focus:border-maroon">
                    <option value="newest" {{ request('sort','newest') === 'newest' ? 'selected' : '' }}>Newest First</option>
                    <option value="completion" {{ request('sort') === 'completion' ? 'selected' : '' }}>Profile Completion</option>
                    <option value="oldest" {{ request('sort') === 'oldest' ? 'selected' : '' }}>Oldest First</option>
                </select>
            </div>
        </div>

        @if($profiles->isEmpty())
        <div class="bg-white rounded-3xl border border-gold/20 shadow-xl p-16 text-center">
            <div class="text-6xl mb-4">🔍</div>
            <h3 class="font-serif text-2xl font-bold text-darkgray mb-2">No Profiles Found</h3>
            <p class="text-gray-500 text-sm max-w-md mx-auto mb-6">We couldn't find any profiles matching all of your selected criteria. Try resetting or adjusting your filters to see more members.</p>
            <a href="{{ route('search') }}" class="inline-block bg-maroon text-white font-bold px-6 py-3 rounded-xl shadow hover:bg-gold transition-colors">
                Reset All Filters
            </a>
        </div>
        @else
        {{-- 4 Cards Per Row Grid --}}
        <div id="profileGrid" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
            @include('pages.partials.profile_cards', ['profiles' => $profiles])
        </div>

        {{-- Infinite Scroll Loading Indicator & Sentinel --}}
        <div id="infiniteScrollLoader"
             data-next-page="{{ $profiles->nextPageUrl() }}"
             data-has-more="{{ $profiles->hasMorePages() ? '1' : '0' }}"
             class="mt-10 py-6 flex flex-col items-center justify-center gap-2">
            @if($profiles->hasMorePages())
                <div id="scrollSpinner" class="flex items-center gap-3 bg-white px-5 py-2.5 rounded-full border border-gold/20 shadow-md text-maroon text-xs font-bold">
                    <svg class="animate-spin h-5 w-5 text-maroon" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                    </svg>
                    <span>Loading more profiles...</span>
                </div>
            @else
                <p id="endOfResultsText" class="text-xs font-semibold text-gray-500 bg-cream/50 px-4 py-1.5 rounded-full border border-gold/20">
                    ✨ You've viewed all matching profiles
                </p>
            @endif
        </div>
        @endif
    </div>
</div>
@endsection

@section('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const religionSelect = document.getElementById('religionSelect');
        const communitySelect = document.getElementById('communitySelect');

        if (religionSelect && communitySelect) {
            // Save initial communities list on page load
            const initialCommunityOptions = Array.from(communitySelect.options).map(opt => ({
                value: opt.value,
                text: opt.textContent,
                religionId: opt.getAttribute('data-religion-id'),
                selected: opt.selected
            }));

            const initialCommVal = communitySelect.value;

            function filterCommunities(isUserChange = false) {
                const selectedOpt = religionSelect.options[religionSelect.selectedIndex];
                const selectedReligionId = selectedOpt ? selectedOpt.getAttribute('data-religion-id') : null;
                const selectedVal = religionSelect.value;
                const currentVal = isUserChange ? '' : (communitySelect.value || initialCommVal);

                // Rebuild option list dynamically
                communitySelect.innerHTML = '';

                initialCommunityOptions.forEach(opt => {
                    if (!opt.value) {
                        const el = document.createElement('option');
                        el.value = opt.value;
                        el.textContent = opt.text;
                        communitySelect.appendChild(el);
                    } else {
                        const matches = (!selectedVal || selectedVal === 'all') ||
                            (selectedReligionId && String(opt.religionId) === String(selectedReligionId));

                        if (matches) {
                            const el = document.createElement('option');
                            el.value = opt.value;
                            el.textContent = opt.text;
                            if (opt.religionId) el.setAttribute('data-religion-id', opt.religionId);
                            if (String(opt.value) === String(currentVal)) {
                                el.selected = true;
                            }
                            communitySelect.appendChild(el);
                        }
                    }
                });
            }

            religionSelect.addEventListener('change', function() {
                filterCommunities(true);
            });

            // Run initial filtering on page load to sync with selected religion
            filterCommunities(false);
        }

        // ── Infinite Scroll Observer ─────────────────────────────────────
        const loader = document.getElementById('infiniteScrollLoader');
        const grid = document.getElementById('profileGrid');

        if (loader && grid) {
            let isLoading = false;

            function loadNextPage() {
                const hasMore = loader.getAttribute('data-has-more') === '1';
                const nextPageUrl = loader.getAttribute('data-next-page');

                if (!hasMore || !nextPageUrl || isLoading) return;

                isLoading = true;

                const url = new URL(nextPageUrl, window.location.origin);
                url.searchParams.set('ajax', '1');

                fetch(url.toString(), {
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json'
                    }
                })
                .then(res => res.json())
                .then(data => {
                    if (data.html && data.html.trim() !== '') {
                        grid.insertAdjacentHTML('beforeend', data.html);
                    }

                    loader.setAttribute('data-has-more', data.hasMorePages ? '1' : '0');
                    if (data.nextPageUrl) {
                        loader.setAttribute('data-next-page', data.nextPageUrl);
                    } else {
                        loader.removeAttribute('data-next-page');
                    }

                    if (!data.hasMorePages) {
                        loader.innerHTML = '<p class="text-xs font-semibold text-gray-500 bg-cream/50 px-4 py-1.5 rounded-full border border-gold/20">✨ You\'ve viewed all matching profiles</p>';
                    }

                    isLoading = false;
                })
                .catch(err => {
                    console.error('Error loading next page:', err);
                    isLoading = false;
                });
            }

            const observer = new IntersectionObserver((entries) => {
                if (entries[0].isIntersecting) {
                    loadNextPage();
                }
            }, { rootMargin: '250px' });

            observer.observe(loader);
        }
    });
</script>
@endsection
