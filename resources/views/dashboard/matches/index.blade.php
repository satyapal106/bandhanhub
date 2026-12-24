@extends('layouts.dashboard')

@section('title', 'My Matches')
@section('page-title', 'My Matches')
@section('page-subtitle', 'Handpicked profiles matching your partner preferences & compatibility score.')

@section('styles')
<style>
    /* Hide scrollbars cleanly on tab strip */
    .no-scrollbar::-webkit-scrollbar { display: none; }
    .no-scrollbar { -ms-overflow-style: none; scrollbar-width: none; }

    .match-card {
        background: white;
        border-radius: 1.25rem;
        border: 1px solid rgba(200, 155, 60, 0.15);
        overflow: hidden;
        transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        position: relative;
    }
    .match-card:hover {
        transform: translateY(-4px);
        box-shadow: 0 16px 35px rgba(141, 19, 41, 0.12);
        border-color: rgba(141, 19, 41, 0.3);
    }

    .match-score-badge {
        background: linear-gradient(135deg, #8d1329 0%, #b5193a 50%, #c89b3c 100%);
        color: white;
        font-weight: 700;
        box-shadow: 0 4px 14px rgba(141, 19, 41, 0.3);
    }

    .reason-pill {
        background: #faf7f2;
        border: 1px solid #f0ead9;
        color: #7a6850;
        font-size: 0.75rem;
        font-weight: 600;
        padding: 4px 10px;
        border-radius: 9999px;
        display: inline-flex;
        align-items: center;
        gap: 5px;
        transition: background-color 0.2s ease;
    }
    .reason-pill:hover {
        background: #f0ead9;
    }

    .tab-pill {
        transition: all 0.2s ease;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        white-space: nowrap;
    }
    .tab-pill.active {
        background: linear-gradient(135deg, #8d1329 0%, #b5193a 100%);
        color: #ffffff;
        box-shadow: 0 4px 14px rgba(141, 19, 41, 0.25);
    }
    .tab-pill.inactive {
        color: #555555;
    }
    .tab-pill.inactive:hover {
        background: #ffffff;
        color: #8d1329;
    }
</style>
@endsection

@section('content')
<div x-data="{ 
    showSearchModal: {{ ($filter === 'search' || request()->has('search_mode')) ? 'true' : 'false' }}, 
    searchTab: '{{ request('search_mode', 'criteria') }}'
}" class="space-y-6 animate-fadeIn">

    {{-- ── Banner & Stats Summary ────────────────────────────────────────── --}}
    <div class="bg-gradient-to-r from-maroon via-[#a01630] to-gold/90 rounded-3xl p-6 sm:p-8 text-white relative overflow-hidden shadow-xl">
        <div class="absolute right-0 top-0 w-64 h-64 bg-white/5 rounded-full -translate-y-16 translate-x-16 pointer-events-none"></div>
        <div class="relative z-10 flex flex-col lg:flex-row items-start lg:items-center justify-between gap-6">
            <div>
                <div class="inline-flex items-center gap-2 bg-white/15 backdrop-blur-md border border-white/20 text-yellow-300 text-xs font-semibold uppercase tracking-wider px-3.5 py-1 rounded-full mb-3">
                    <svg class="w-3.5 h-3.5 text-yellow-300" fill="currentColor" viewBox="0 0 24 24">
                        <path d="M12 21.35l-1.45-1.32C5.4 15.36 2 12.28 2 8.5 2 5.42 4.42 3 7.5 3c1.74 0 3.41.81 4.5 2.09C13.09 3.81 14.76 3 16.5 3 19.58 3 22 5.42 22 8.5c0 3.78-3.4 6.86-8.55 11.54L12 21.35z"/>
                    </svg>
                    <span>AI Powered Compatibility Engine</span>
                </div>
                <h2 class="font-serif text-2xl sm:text-3xl font-bold text-white mb-2">
                    Recommended <span class="text-yellow-300">Matches</span> For You
                </h2>
                <p class="text-white/85 text-xs sm:text-sm max-w-xl leading-relaxed">
                    Based on your religion, location, age range, education, and partner preferences.
                </p>
            </div>

            {{-- Summary Stats Pills --}}
            <div class="flex flex-wrap gap-3 w-full sm:w-auto">
                <div class="flex-1 sm:flex-initial bg-white/10 backdrop-blur-md border border-white/20 rounded-2xl p-3 px-4 text-center min-w-[110px]">
                    <span class="block text-2xl font-black text-yellow-300">{{ $stats['my_matches'] }}</span>
                    <span class="text-[11px] uppercase font-bold text-white/80 tracking-wider">My Matches</span>
                </div>
                <div class="flex-1 sm:flex-initial bg-white/10 backdrop-blur-md border border-white/20 rounded-2xl p-3 px-4 text-center min-w-[110px]">
                    <span class="block text-2xl font-black text-green-300">{{ $stats['near_me'] }}</span>
                    <span class="text-[11px] uppercase font-bold text-white/80 tracking-wider">Near Me</span>
                </div>
                <div class="flex-1 sm:flex-initial bg-white/10 backdrop-blur-md border border-white/20 rounded-2xl p-3 px-4 text-center min-w-[110px]">
                    <span class="block text-2xl font-black text-yellow-200">{{ $stats['daily'] }}</span>
                    <span class="text-[11px] uppercase font-bold text-white/80 tracking-wider">Daily Picks</span>
                </div>
            </div>
        </div>
    </div>

    {{-- ── Filter Tabs & Sorting Bar ───────────────────────────────────── --}}
    <div class="bg-white rounded-2xl p-3 sm:p-4 border border-gold/15 shadow-sm flex flex-col lg:flex-row items-stretch lg:items-center justify-between gap-4">
        
        {{-- Segmented Tab Pills Container (Search, My Matches, New, Daily, Near Me, More Matches) --}}
        <div class="bg-cream/80 p-1.5 rounded-2xl border border-gold/15 flex items-center gap-1.5 overflow-x-auto no-scrollbar max-w-full">
            
            {{-- 1. Search --}}
            <a href="{{ route('matches.index', ['filter' => 'search']) }}"
               @click.prevent="showSearchModal = true"
               class="tab-pill px-3.5 py-2 rounded-xl text-xs sm:text-sm font-semibold {{ $filter === 'search' ? 'active' : 'inactive' }}">
                <svg class="w-4 h-4 {{ $filter === 'search' ? 'text-white' : 'text-maroon' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                <span>Search</span>
                @if(isset($stats['search']) && $filter === 'search')
                <span class="px-2 py-0.5 rounded-full text-[11px] font-bold bg-white/20 text-white">
                    {{ $stats['search'] }}
                </span>
                @endif
            </a>

            {{-- 2. My Matches --}}
            <a href="{{ route('matches.index', ['filter' => 'my_matches', 'sort' => $sort]) }}"
               class="tab-pill px-3.5 py-2 rounded-xl text-xs sm:text-sm font-semibold {{ $filter === 'my_matches' ? 'active' : 'inactive' }}">
               <span>💍 My Matches</span>
               <span class="px-2 py-0.5 rounded-full text-[11px] font-bold {{ $filter === 'my_matches' ? 'bg-white/20 text-white' : 'bg-gray-200/80 text-gray-700' }}">
                   {{ $stats['my_matches'] }}
               </span>
            </a>

            {{-- 3. New --}}
            <a href="{{ route('matches.index', ['filter' => 'new', 'sort' => $sort]) }}"
               class="tab-pill px-3.5 py-2 rounded-xl text-xs sm:text-sm font-semibold {{ $filter === 'new' ? 'active' : 'inactive' }}">
               <span>✨ New</span>
               <span class="px-2 py-0.5 rounded-full text-[11px] font-bold {{ $filter === 'new' ? 'bg-white/20 text-white' : 'bg-gray-200/80 text-gray-700' }}">
                   {{ $stats['new'] }}
               </span>
            </a>

            {{-- 4. Daily --}}
            <a href="{{ route('matches.index', ['filter' => 'daily', 'sort' => $sort]) }}"
               class="tab-pill px-3.5 py-2 rounded-xl text-xs sm:text-sm font-semibold {{ $filter === 'daily' ? 'active' : 'inactive' }}">
               <span>⚡ Daily</span>
               <span class="px-2 py-0.5 rounded-full text-[11px] font-bold {{ $filter === 'daily' ? 'bg-white/20 text-white' : 'bg-gray-200/80 text-gray-700' }}">
                   {{ $stats['daily'] }}
               </span>
            </a>

            {{-- 5. Near Me --}}
            <a href="{{ route('matches.index', ['filter' => 'near_me', 'sort' => $sort]) }}"
               class="tab-pill px-3.5 py-2 rounded-xl text-xs sm:text-sm font-semibold {{ $filter === 'near_me' ? 'active' : 'inactive' }}">
               <span>📍 Near Me</span>
               <span class="px-2 py-0.5 rounded-full text-[11px] font-bold {{ $filter === 'near_me' ? 'bg-white/20 text-white' : 'bg-gray-200/80 text-gray-700' }}">
                   {{ $stats['near_me'] }}
               </span>
            </a>

            {{-- 6. More Matches --}}
            <a href="{{ route('matches.index', ['filter' => 'more_matches', 'sort' => $sort]) }}"
               class="tab-pill px-3.5 py-2 rounded-xl text-xs sm:text-sm font-semibold {{ $filter === 'more_matches' ? 'active' : 'inactive' }}">
               <span>🔥 More Matches</span>
               <span class="px-2 py-0.5 rounded-full text-[11px] font-bold {{ $filter === 'more_matches' ? 'bg-white/20 text-white' : 'bg-gray-200/80 text-gray-700' }}">
                   {{ $stats['more_matches'] }}
               </span>
            </a>
        </div>

        {{-- Sorting & Edit Preferences Link --}}
        <div class="flex items-center gap-3 justify-between lg:justify-end flex-wrap">
            <div class="flex items-center gap-2">
                <span class="text-xs font-bold text-gray-500 uppercase tracking-wider flex items-center gap-1">
                    <svg class="w-3.5 h-3.5 text-maroon" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4h13M3 8h9m-9 4h9m5-4v12m0 0l-3-3m3 3l3-3"/></svg>
                    Sort:
                </span>
                <select id="matchSort" onchange="location = this.value;"
                        class="bg-white border border-gold/25 text-xs sm:text-sm font-semibold text-darkgray rounded-xl px-3 py-2 focus:outline-none focus:ring-2 focus:ring-maroon/20 focus:border-maroon shadow-sm cursor-pointer">
                    <option value="{{ route('matches.index', array_merge(request()->query(), ['sort' => 'match_desc'])) }}" {{ $sort === 'match_desc' ? 'selected' : '' }}>Highest Match %</option>
                    <option value="{{ route('matches.index', array_merge(request()->query(), ['sort' => 'latest'])) }}" {{ $sort === 'latest' ? 'selected' : '' }}>Newest Profiles</option>
                    <option value="{{ route('matches.index', array_merge(request()->query(), ['sort' => 'age_asc'])) }}" {{ $sort === 'age_asc' ? 'selected' : '' }}>Age: Youngest</option>
                    <option value="{{ route('matches.index', array_merge(request()->query(), ['sort' => 'age_desc'])) }}" {{ $sort === 'age_desc' ? 'selected' : '' }}>Age: Oldest</option>
                </select>
            </div>

            <a href="{{ route('profile.edit') }}#partner-pref"
               class="inline-flex items-center gap-1.5 bg-cream hover:bg-maroon hover:text-white border border-gold/30 text-maroon font-bold px-3.5 py-2 rounded-xl text-xs transition-all shadow-sm">
                <span>Edit Preferences</span>
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"/></svg>
            </a>
        </div>
    </div>

    {{-- Active Custom Search Banner --}}
    @if($hasCustomSearch || $filter === 'search')
    <div class="bg-amber-50 border border-gold/30 rounded-2xl p-4 flex items-center justify-between flex-wrap gap-3">
        <div class="flex items-center gap-2 text-xs sm:text-sm text-darkgray font-medium">
            <span class="bg-maroon text-white font-bold px-2.5 py-1 rounded-lg text-xs">Active Search</span>
            <span>Showing profiles matching your custom search criteria.</span>
        </div>
        <div class="flex items-center gap-2">
            <button @click="showSearchModal = true" class="bg-cream hover:bg-gold/20 border border-gold/30 text-maroon text-xs font-bold px-3.5 py-1.5 rounded-xl transition-colors">
                ✏️ Modify Criteria
            </button>
            <a href="{{ route('matches.index', ['filter' => 'my_matches']) }}" class="text-xs text-gray-500 hover:text-red-600 underline">
                Clear Filters
            </a>
        </div>
    </div>
    @endif

    {{-- ── Matches Grid ────────────────────────────────────────────────── --}}
    @if($matches->count() > 0)
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-6">
        @foreach($matches as $match)
        @php
            $profile = $match->profile;
            $details = $match->match_details ?? [];
            $reasons = $details['reasons'] ?? [];
            $isMutual = $details['is_mutual'] ?? false;
            $isFavorite = $user->hasFavorited($match->id);
            $existingInterest = $user->interestWith($match->id);
        @endphp
        <div class="match-card flex flex-col justify-between">

            {{-- Top Image & Overlay Badges --}}
            <div class="relative h-64 w-full overflow-hidden bg-gray-100">
                <img src="{{ $match->photo_url }}" alt="{{ $match->name }}"
                     class="w-full h-full object-cover transition-transform duration-500 hover:scale-105"
                     onerror="this.onerror=null; this.src='{{ \App\Models\User::defaultPhotoUrl($match->gender) }}';">
                
                {{-- Gradient Overlay --}}
                <div class="absolute inset-0 bg-gradient-to-t from-black/85 via-black/25 to-transparent"></div>

                {{-- Match Score Badge (Top Right) --}}
                <div class="absolute top-3 right-3 match-score-badge text-xs px-3 py-1.5 rounded-full flex items-center gap-1">
                    <svg class="w-3.5 h-3.5 text-yellow-300 fill-current" viewBox="0 0 24 24">
                        <path d="M12 17.27L18.18 21l-1.64-7.03L22 9.24l-7.19-.61L12 2 9.19 8.63 2 9.24l5.46 4.73L5.82 21z"/>
                    </svg>
                    <span>{{ $match->match_percentage }}% Match</span>
                </div>

                {{-- Mutual / Verified Badges (Top Left) --}}
                @if($isMutual)
                <div class="absolute top-3 left-3 bg-emerald-600 text-white text-[10px] font-extrabold uppercase tracking-wider px-2.5 py-1 rounded-full flex items-center gap-1 shadow-md">
                    <span>🤝 Mutual Match</span>
                </div>
                @elseif($match->is_verified_profile)
                <div class="absolute top-3 left-3 bg-maroon/90 backdrop-blur-md text-white text-[10px] font-extrabold uppercase tracking-wider px-2.5 py-1 rounded-full flex items-center gap-1 shadow-md">
                    <svg class="w-3 h-3 text-gold" fill="currentColor" viewBox="0 0 24 24"><path d="M9 16.17L4.83 12l-1.42 1.41L9 19 21 7l-1.41-1.41z"/></svg>
                    <span>Verified</span>
                </div>
                @endif

                {{-- Bottom Overlay Info --}}
                <div class="absolute bottom-3 left-3 right-3 text-white">
                    <h3 class="font-serif text-lg font-bold truncate leading-tight">
                        {{ $match->short_name }}
                    </h3>
                    <p class="text-xs text-white/90 flex items-center gap-2 mt-0.5">
                        <span class="font-medium text-gold">{{ $match->profile_id }}</span>
                        <span>•</span>
                        <span>{{ optional($profile)->age ? $profile->age . ' yrs' : 'N/A' }}</span>
                        @if(optional($profile)->height)
                            <span>•</span>
                            <span>{{ $profile->height }}</span>
                        @endif
                    </p>
                </div>
            </div>

            {{-- Card Body --}}
            <div class="p-4 space-y-3 flex-1 flex flex-col justify-between">
                
                <div class="space-y-2">
                    {{-- Key Metadata Details --}}
                    <div class="text-xs text-gray-600 space-y-1.5">
                        @if(optional($profile)->religion)
                        <div class="flex items-center gap-2">
                            <span class="text-gray-400 font-medium w-16 flex-shrink-0">Religion:</span>
                            <span class="font-semibold text-darkgray truncate">{{ $profile->religion }}{{ optional($profile->community)->name ? ' (' . $profile->community->name . ')' : '' }}</span>
                        </div>
                        @endif

                        @if(optional($profile)->profession || optional($profile)->education_level)
                        <div class="flex items-center gap-2">
                            <span class="text-gray-400 font-medium w-16 flex-shrink-0">Career:</span>
                            <span class="font-semibold text-darkgray truncate">{{ $profile->profession ?? $profile->education_level }}</span>
                        </div>
                        @endif

                        @if(optional($profile)->city || optional($profile)->state)
                        <div class="flex items-center gap-2">
                            <span class="text-gray-400 font-medium w-16 flex-shrink-0">Location:</span>
                            <span class="font-semibold text-darkgray truncate">{{ implode(', ', array_filter([$profile->city, $profile->state])) }}</span>
                        </div>
                        @endif

                        @if(optional($profile)->annual_income)
                        <div class="flex items-center gap-2">
                            <span class="text-gray-400 font-medium w-16 flex-shrink-0">Income:</span>
                            <span class="font-semibold text-emerald-700 truncate">{{ $profile->annual_income }}</span>
                        </div>
                        @endif
                    </div>

                    {{-- Match Reasons Pills --}}
                    @if(!empty($reasons))
                    <div class="pt-2 border-t border-gray-100 flex flex-wrap gap-1.5">
                        @foreach(array_slice($reasons, 0, 3) as $reason)
                        <span class="reason-pill">
                            <span class="text-gold">✦</span>
                            <span>{{ $reason }}</span>
                        </span>
                        @endforeach
                    </div>
                    @endif
                </div>

                {{-- Action Buttons --}}
                <div class="pt-3 border-t border-gray-100 flex items-center gap-2">
                    
                    {{-- Interest / Connect Button --}}
                    @if($existingInterest)
                        @if($existingInterest->status === 'accepted')
                            <a href="{{ route('chat.conversation', $match->id) }}"
                               class="flex-1 bg-emerald-600 hover:bg-emerald-700 text-white font-semibold py-2 px-3 rounded-xl text-xs text-center flex items-center justify-center gap-1.5 transition-colors">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"/></svg>
                                <span>Message</span>
                            </a>
                        @else
                            <button disabled class="flex-1 bg-gray-100 text-gray-500 font-semibold py-2 px-3 rounded-xl text-xs cursor-not-allowed text-center">
                                {{ ucfirst($existingInterest->status) }}
                            </button>
                        @endif
                    @else
                        <form method="POST" action="{{ route('interests.send', $match->id) }}" class="flex-1">
                            @csrf
                            <button type="submit"
                                    class="w-full bg-gradient-to-r from-maroon to-[#b5193a] hover:from-[#b5193a] hover:to-maroon text-white font-bold py-2 px-3 rounded-xl text-xs flex items-center justify-center gap-1.5 transition-all shadow-sm">
                                <svg class="w-3.5 h-3.5 text-gold" fill="currentColor" viewBox="0 0 24 24">
                                    <path d="M12 21.35l-1.45-1.32C5.4 15.36 2 12.28 2 8.5 2 5.42 4.42 3 7.5 3c1.74 0 3.41.81 4.5 2.09C13.09 3.81 14.76 3 16.5 3 19.58 3 22 5.42 22 8.5c0 3.78-3.4 6.86-8.55 11.54L12 21.35z"/>
                                </svg>
                                <span>Connect</span>
                            </button>
                        </form>
                    @endif

                    {{-- Favorite Toggle Button --}}
                    <form method="POST" action="{{ route('favorites.toggle', $match->id) }}">
                        @csrf
                        <button type="submit"
                                title="{{ $isFavorite ? 'Remove from favorites' : 'Add to favorites' }}"
                                class="p-2 rounded-xl border transition-colors {{ $isFavorite ? 'bg-red-50 border-red-200 text-red-600' : 'bg-cream border-gold/20 text-gray-400 hover:text-maroon' }}">
                            <svg class="w-4 h-4 {{ $isFavorite ? 'fill-current' : 'none' }}" fill="{{ $isFavorite ? 'currentColor' : 'none' }}" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z"/>
                            </svg>
                        </button>
                    </form>

                    {{-- View Profile Link --}}
                    <a href="{{ route('profile.show', $match->public_id) }}"
                       title="View Full Profile"
                       class="p-2 bg-cream border border-gold/20 text-darkgray hover:text-maroon rounded-xl transition-colors">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                        </svg>
                    </a>

                </div>

            </div>
        </div>
        @endforeach
    </div>

    {{-- Pagination --}}
    <div class="mt-6 flex justify-center">
        {{ $matches->links() }}
    </div>

    @else
    {{-- Empty State --}}
    <div class="bg-white rounded-3xl p-12 text-center border border-gold/15 shadow-sm max-w-xl mx-auto my-8">
        <div class="w-20 h-20 bg-cream border border-gold/30 rounded-full flex items-center justify-center mx-auto mb-4 text-maroon">
            <svg class="w-10 h-10" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z"/>
            </svg>
        </div>
        <h3 class="font-serif text-xl font-bold text-darkgray mb-2">No Matches Found</h3>
        <p class="text-sm text-gray-500 mb-6">
            We couldn't find matches under the selected filter criteria. Try expanding your search criteria or switching tabs.
        </p>
        <div class="flex flex-wrap items-center justify-center gap-3">
            <button @click="showSearchModal = true" class="bg-maroon text-white font-semibold px-5 py-2.5 rounded-xl text-xs hover:bg-[#b5193a] transition-colors shadow-md">
                🔍 Open Search Filters
            </button>
            <a href="{{ route('matches.index', ['filter' => 'my_matches']) }}" class="bg-cream border border-gold/30 text-darkgray font-semibold px-5 py-2.5 rounded-xl text-xs hover:bg-gold/10 transition-colors">
                Reset All Filters
            </a>
        </div>
    </div>
    @endif

    {{-- ── Search Modal / Side Drawer ───────────────── --}}
    <div x-show="showSearchModal"
         x-transition:enter="transition ease-out duration-300"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="transition ease-in duration-200"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0"
         class="fixed inset-0 z-50 overflow-hidden bg-black/60 backdrop-blur-xs flex justify-end"
         style="display: none;"
         @keydown.escape.window="showSearchModal = false">

        {{-- Backdrop click dismiss --}}
        <div class="fixed inset-0" @click="showSearchModal = false"></div>

        <div x-show="showSearchModal"
             x-transition:enter="transform transition ease-in-out duration-300"
             x-transition:enter-start="translate-x-full"
             x-transition:enter-end="translate-x-0"
             x-transition:leave="transform transition ease-in-out duration-300"
             x-transition:leave-start="translate-x-0"
             x-transition:leave-end="translate-x-full"
             class="relative w-full max-w-md sm:max-w-lg bg-white h-full shadow-2xl flex flex-col overflow-hidden z-10">
            
            {{-- 1. Sticky Top Header --}}
            <div class="flex-none bg-white border-b border-gray-200 px-4 sm:px-5 py-3 flex items-center justify-between z-40 shadow-xs">
                <div class="flex items-center gap-1.5 bg-cream p-1 rounded-xl border border-gold/20">
                    <button type="button" @click="searchTab = 'criteria'"
                            :class="searchTab === 'criteria' 
                                ? 'bg-maroon text-white font-bold shadow-xs' 
                                : 'text-gray-600 hover:text-maroon font-semibold'"
                            class="px-3.5 py-1.5 rounded-lg text-xs sm:text-sm transition-all duration-200 flex items-center gap-1.5">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z"/></svg>
                        <span>Search Criteria</span>
                    </button>

                    <button type="button" @click="searchTab = 'profile_id'"
                            :class="searchTab === 'profile_id' 
                                ? 'bg-maroon text-white font-bold shadow-xs' 
                                : 'text-gray-600 hover:text-maroon font-semibold'"
                            class="px-3.5 py-1.5 rounded-lg text-xs sm:text-sm transition-all duration-200 flex items-center gap-1.5">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V8a2 2 0 00-2-2h-5m-4 0V5a2 2 0 114 0v1m-4 0a2 2 0 104 0m-5 8a2 2 0 100-4 2 2 0 000 4zm0 0c1.306 0 2.417.835 2.83 2M9 14a3.001 3.001 0 00-2.83 2"/></svg>
                        <span>By Profile ID</span>
                    </button>
                </div>

                <button type="button" @click="showSearchModal = false"
                        class="w-8 h-8 rounded-full bg-gray-100 hover:bg-maroon hover:text-white text-gray-500 flex items-center justify-center transition-colors">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>

            {{-- TAB 1: Search by Criteria Form --}}
            <form x-show="searchTab === 'criteria'" method="GET" action="{{ route('matches.index') }}" class="flex flex-col flex-1 overflow-hidden">
                <input type="hidden" name="filter" value="search">
                <input type="hidden" name="search_mode" value="criteria">

                {{-- 2. Scrollable Body --}}
                <div class="flex-1 overflow-y-auto p-4 sm:p-5 space-y-4 bg-gray-50/70">

                    {{-- Section 1: Basic Details Card --}}
                    <div class="bg-white rounded-2xl border border-gray-200 shadow-sm overflow-visible relative">
                        <div class="p-3.5 sm:p-4 bg-white flex items-center justify-between border-b border-gray-100 rounded-t-2xl">
                            <span class="font-bold text-gray-900 text-sm flex items-center gap-2">
                                <span class="text-maroon">👤</span> Basic Details
                            </span>
                            <a href="{{ route('matches.index', ['filter' => 'search']) }}" class="text-xs font-semibold text-maroon hover:text-maroon/80 flex items-center gap-1">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                                <span>Reset All</span>
                            </a>
                        </div>

                        <div class="divide-y divide-gray-100 text-xs sm:text-sm">
                            
                            {{-- Age Range --}}
                            <div class="p-4 space-y-2">
                                <div class="flex items-center justify-between text-gray-800 font-semibold">
                                    <span class="flex items-center gap-1.5 text-gray-700">🎂 Age</span>
                                    <span class="text-xs text-maroon font-bold bg-cream px-2.5 py-0.5 rounded-full border border-gold/20">
                                        {{ request('age_min', 22) }} Yrs - {{ request('age_max', 35) }} Yrs
                                    </span>
                                </div>
                                <div class="grid grid-cols-2 gap-3 pt-1">
                                    <div>
                                        <label class="text-[11px] text-gray-400 font-medium block mb-1">From Age</label>
                                        <select name="age_min" class="w-full bg-gray-50 border border-gray-200 rounded-xl px-3 py-2 text-xs font-semibold text-darkgray focus:ring-2 focus:ring-maroon/20 focus:border-maroon">
                                            @for($a = 18; $a <= 70; $a++)
                                                <option value="{{ $a }}" {{ request('age_min', 22) == $a ? 'selected' : '' }}>{{ $a }} Years</option>
                                            @endfor
                                        </select>
                                    </div>
                                    <div>
                                        <label class="text-[11px] text-gray-400 font-medium block mb-1">To Age</label>
                                        <select name="age_max" class="w-full bg-gray-50 border border-gray-200 rounded-xl px-3 py-2 text-xs font-semibold text-darkgray focus:ring-2 focus:ring-maroon/20 focus:border-maroon">
                                            @for($a = 18; $a <= 70; $a++)
                                                <option value="{{ $a }}" {{ request('age_max', 35) == $a ? 'selected' : '' }}>{{ $a }} Years</option>
                                            @endfor
                                        </select>
                                    </div>
                                </div>
                            </div>

                            {{-- Height Range --}}
                            <div class="p-4 space-y-2">
                                <div class="flex items-center justify-between text-gray-800 font-semibold">
                                    <span class="flex items-center gap-1.5 text-gray-700">📏 Height</span>
                                </div>
                                <select name="height_min" class="w-full bg-gray-50 border border-gray-200 rounded-xl px-3 py-2.5 text-xs font-semibold text-darkgray focus:ring-2 focus:ring-maroon/20 focus:border-maroon">
                                    <option value="">Doesn't Matter (Any Height)</option>
                                    @foreach($heights as $h)
                                        <option value="{{ $h->name }}" {{ request('height_min') == $h->name ? 'selected' : '' }}>{{ $h->name }}</option>
                                    @endforeach
                                </select>
                            </div>

                            {{-- Marital Status Multi-Select --}}
                            <div class="p-4 space-y-2"
                                 x-data="{ 
                                     open: false, 
                                     selectedMarital: {{ json_encode((array)request('marital_status', [])) }},
                                     toggle(value) {
                                         if (this.selectedMarital.includes(value)) {
                                             this.selectedMarital = this.selectedMarital.filter(item => item !== value);
                                         } else {
                                             this.selectedMarital.push(value);
                                         }
                                     }
                                 }"
                                 @click.outside="open = false">
                                
                                <div class="flex items-center justify-between text-gray-800 font-semibold mb-1">
                                    <span class="flex items-center gap-1.5 text-gray-700">💍 Marital Status</span>
                                    <button type="button" @click="selectedMarital = []" x-show="selectedMarital.length > 0" class="text-[11px] text-maroon font-bold hover:underline">Clear</button>
                                </div>

                                <template x-for="item in selectedMarital" :key="item">
                                    <input type="hidden" name="marital_status[]" :value="item">
                                </template>

                                <div :class="open ? 'relative z-50' : 'relative z-10'">
                                    <button type="button" @click="open = !open" 
                                            class="w-full bg-gray-50 border border-gray-200 rounded-xl px-3.5 py-2.5 text-xs font-semibold text-darkgray flex items-center justify-between shadow-xs hover:bg-gray-100/80 transition-colors focus:outline-none focus:ring-2 focus:ring-maroon/20 focus:border-maroon">
                                        <div class="truncate flex flex-wrap gap-1 items-center pr-2">
                                            <template x-if="selectedMarital.length === 0">
                                                <span class="text-gray-400 font-normal">Doesn't Matter (All Marital Statuses)</span>
                                            </template>
                                            <template x-if="selectedMarital.length > 0">
                                                <div class="flex flex-wrap gap-1">
                                                    <template x-for="ms in selectedMarital" :key="ms">
                                                        <span class="inline-flex items-center gap-1 bg-maroon/10 text-maroon border border-maroon/20 text-[11px] font-semibold px-2 py-0.5 rounded-lg">
                                                            <span x-text="ms"></span>
                                                            <span @click.stop="toggle(ms)" class="hover:text-red-700 cursor-pointer font-bold ml-0.5">×</span>
                                                        </span>
                                                    </template>
                                                </div>
                                            </template>
                                        </div>
                                        <svg class="w-4 h-4 text-gray-400 flex-shrink-0 transition-transform duration-200" :class="open ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                                    </button>

                                    <div x-show="open" 
                                         x-transition:enter="transition ease-out duration-100"
                                         x-transition:enter-start="transform opacity-0 scale-95"
                                         x-transition:enter-end="transform opacity-100 scale-100"
                                         x-transition:leave="transition ease-in duration-75"
                                         x-transition:leave-start="transform opacity-100 scale-100"
                                         x-transition:leave-end="transform opacity-0 scale-95"
                                         class="absolute left-0 right-0 mt-1.5 bg-white border border-gray-200 rounded-xl shadow-2xl z-50 overflow-hidden py-1 divide-y divide-gray-50 max-h-56 overflow-y-auto"
                                         style="display: none;">
                                        @foreach($maritalStatuses as $ms)
                                        <div @click="toggle('{{ $ms->name }}')" 
                                             class="px-3.5 py-2 text-xs font-semibold text-gray-700 hover:bg-cream hover:text-maroon cursor-pointer flex items-center justify-between transition-colors">
                                            <span>{{ $ms->name }}</span>
                                            <span x-show="selectedMarital.includes('{{ $ms->name }}')" class="text-maroon font-bold">✓</span>
                                        </div>
                                        @endforeach
                                    </div>
                                </div>
                            </div>

                            {{-- Mother Tongue Multi-Select with Search --}}
                            <div class="p-4 space-y-2"
                                 x-data="{ 
                                     open: false, 
                                     searchTerm: '',
                                     selectedMT: {{ json_encode((array)request('mother_tongue', [])) }},
                                     toggle(value) {
                                         if (this.selectedMT.includes(value)) {
                                             this.selectedMT = this.selectedMT.filter(item => item !== value);
                                         } else {
                                             this.selectedMT.push(value);
                                         }
                                     }
                                 }"
                                 @click.outside="open = false">
                                
                                <div class="flex items-center justify-between text-gray-800 font-semibold mb-1">
                                    <span class="flex items-center gap-1.5 text-gray-700">🗣️ Mother Tongue</span>
                                    <button type="button" @click="selectedMT = []" x-show="selectedMT.length > 0" class="text-[11px] text-maroon font-bold hover:underline">Clear</button>
                                </div>

                                <template x-for="item in selectedMT" :key="item">
                                    <input type="hidden" name="mother_tongue[]" :value="item">
                                </template>

                                <div :class="open ? 'relative z-50' : 'relative z-10'">
                                    <button type="button" @click="open = !open" 
                                            class="w-full bg-gray-50 border border-gray-200 rounded-xl px-3.5 py-2.5 text-xs font-semibold text-darkgray flex items-center justify-between shadow-xs hover:bg-gray-100/80 transition-colors focus:outline-none focus:ring-2 focus:ring-maroon/20 focus:border-maroon">
                                        <div class="truncate flex flex-wrap gap-1 items-center pr-2">
                                            <template x-if="selectedMT.length === 0">
                                                <span class="text-gray-400 font-normal">Doesn't Matter (All Languages)</span>
                                            </template>
                                            <template x-if="selectedMT.length > 0">
                                                <div class="flex flex-wrap gap-1">
                                                    <template x-for="mt in selectedMT" :key="mt">
                                                        <span class="inline-flex items-center gap-1 bg-maroon/10 text-maroon border border-maroon/20 text-[11px] font-semibold px-2 py-0.5 rounded-lg">
                                                            <span x-text="mt"></span>
                                                            <span @click.stop="toggle(mt)" class="hover:text-red-700 cursor-pointer font-bold ml-0.5">×</span>
                                                        </span>
                                                    </template>
                                                </div>
                                            </template>
                                        </div>
                                        <svg class="w-4 h-4 text-gray-400 flex-shrink-0 transition-transform duration-200" :class="open ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                                    </button>

                                    <div x-show="open" 
                                         x-transition:enter="transition ease-out duration-100"
                                         x-transition:enter-start="transform opacity-0 scale-95"
                                         x-transition:enter-end="transform opacity-100 scale-100"
                                         x-transition:leave="transition ease-in duration-75"
                                         x-transition:leave-start="transform opacity-100 scale-100"
                                         x-transition:leave-end="transform opacity-0 scale-95"
                                         class="absolute left-0 right-0 mt-1.5 bg-white border border-gray-200 rounded-xl shadow-2xl z-50 overflow-hidden py-1 divide-y divide-gray-100 max-h-60 overflow-y-auto"
                                         style="display: none;">
                                        
                                        <div class="p-2 sticky top-0 bg-white z-10 border-b border-gray-100">
                                            <input type="text" x-model="searchTerm" placeholder="Search language..." 
                                                   class="w-full bg-gray-50 border border-gray-200 rounded-lg px-2.5 py-1.5 text-xs text-darkgray focus:outline-none focus:ring-1 focus:ring-maroon">
                                        </div>

                                        <div class="py-1 max-h-48 overflow-y-auto">
                                            @foreach($motherTongues as $mt)
                                            <div x-show="'{{ strtolower(addslashes($mt->name)) }}'.includes(searchTerm.toLowerCase())"
                                                 @click="toggle('{{ $mt->name }}')" 
                                                 class="px-3.5 py-2 text-xs font-semibold text-gray-700 hover:bg-cream hover:text-maroon cursor-pointer flex items-center justify-between transition-colors">
                                                <span>{{ $mt->name }}</span>
                                                <span x-show="selectedMT.includes('{{ $mt->name }}')" class="text-maroon font-bold">✓</span>
                                            </div>
                                            @endforeach
                                        </div>
                                    </div>
                                </div>
                            </div>

                            {{-- Religion Multi-Select with Search --}}
                            <div class="p-4 space-y-2"
                                 x-data="{ 
                                     open: false, 
                                     searchTerm: '',
                                     selectedRel: {{ json_encode((array)request('religion', [])) }},
                                     toggle(value) {
                                         if (this.selectedRel.includes(value)) {
                                             this.selectedRel = this.selectedRel.filter(item => item !== value);
                                         } else {
                                             this.selectedRel.push(value);
                                         }
                                     }
                                 }"
                                 @click.outside="open = false">
                                
                                <div class="flex items-center justify-between text-gray-800 font-semibold mb-1">
                                    <span class="flex items-center gap-1.5 text-gray-700">📖 Religion</span>
                                    <button type="button" @click="selectedRel = []" x-show="selectedRel.length > 0" class="text-[11px] text-maroon font-bold hover:underline">Clear</button>
                                </div>

                                <template x-for="item in selectedRel" :key="item">
                                    <input type="hidden" name="religion[]" :value="item">
                                </template>

                                <div :class="open ? 'relative z-50' : 'relative z-10'">
                                    <button type="button" @click="open = !open" 
                                            class="w-full bg-gray-50 border border-gray-200 rounded-xl px-3.5 py-2.5 text-xs font-semibold text-darkgray flex items-center justify-between shadow-xs hover:bg-gray-100/80 transition-colors focus:outline-none focus:ring-2 focus:ring-maroon/20 focus:border-maroon">
                                        <div class="truncate flex flex-wrap gap-1 items-center pr-2">
                                            <template x-if="selectedRel.length === 0">
                                                <span class="text-gray-400 font-normal">Doesn't Matter (All Religions)</span>
                                            </template>
                                            <template x-if="selectedRel.length > 0">
                                                <div class="flex flex-wrap gap-1">
                                                    <template x-for="rel in selectedRel" :key="rel">
                                                        <span class="inline-flex items-center gap-1 bg-maroon/10 text-maroon border border-maroon/20 text-[11px] font-semibold px-2 py-0.5 rounded-lg">
                                                            <span x-text="rel"></span>
                                                            <span @click.stop="toggle(rel)" class="hover:text-red-700 cursor-pointer font-bold ml-0.5">×</span>
                                                        </span>
                                                    </template>
                                                </div>
                                            </template>
                                        </div>
                                        <svg class="w-4 h-4 text-gray-400 flex-shrink-0 transition-transform duration-200" :class="open ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                                    </button>

                                    <div x-show="open" 
                                         x-transition:enter="transition ease-out duration-100"
                                         x-transition:enter-start="transform opacity-0 scale-95"
                                         x-transition:enter-end="transform opacity-100 scale-100"
                                         x-transition:leave="transition ease-in duration-75"
                                         x-transition:leave-start="transform opacity-100 scale-100"
                                         x-transition:leave-end="transform opacity-0 scale-95"
                                         class="absolute left-0 right-0 mt-1.5 bg-white border border-gray-200 rounded-xl shadow-2xl z-50 overflow-hidden py-1 divide-y divide-gray-100 max-h-60 overflow-y-auto"
                                         style="display: none;">
                                        
                                        <div class="p-2 sticky top-0 bg-white z-10 border-b border-gray-100">
                                            <input type="text" x-model="searchTerm" placeholder="Search religion..." 
                                                   class="w-full bg-gray-50 border border-gray-200 rounded-lg px-2.5 py-1.5 text-xs text-darkgray focus:outline-none focus:ring-1 focus:ring-maroon">
                                        </div>

                                        <div class="py-1 max-h-48 overflow-y-auto">
                                            @foreach($religions as $rel)
                                            <div x-show="'{{ strtolower(addslashes($rel->name)) }}'.includes(searchTerm.toLowerCase())"
                                                 @click="toggle('{{ $rel->name }}')" 
                                                 class="px-3.5 py-2 text-xs font-semibold text-gray-700 hover:bg-cream hover:text-maroon cursor-pointer flex items-center justify-between transition-colors">
                                                <span>{{ $rel->name }}</span>
                                                <span x-show="selectedRel.includes('{{ $rel->name }}')" class="text-maroon font-bold">✓</span>
                                            </div>
                                            @endforeach
                                        </div>
                                    </div>
                                </div>
                            </div>

                            {{-- Community / Caste Multi-Select with Search --}}
                            <div class="p-4 space-y-2"
                                 x-data="{ 
                                     open: false, 
                                     searchTerm: '',
                                     selectedComm: {{ json_encode(array_map('strval', (array)request('community_id', []))) }},
                                     commMap: {
                                         @foreach($communities as $comm)
                                         '{{ $comm->id }}': '{{ addslashes($comm->name) }}',
                                         @endforeach
                                     },
                                     toggle(id) {
                                         const strId = String(id);
                                         if (this.selectedComm.includes(strId)) {
                                             this.selectedComm = this.selectedComm.filter(item => item !== strId);
                                         } else {
                                             this.selectedComm.push(strId);
                                         }
                                     }
                                 }"
                                 @click.outside="open = false">
                                
                                <div class="flex items-center justify-between text-gray-800 font-semibold mb-1">
                                    <span class="flex items-center gap-1.5 text-gray-700">👥 Community / Caste</span>
                                    <button type="button" @click="selectedComm = []" x-show="selectedComm.length > 0" class="text-[11px] text-maroon font-bold hover:underline">Clear</button>
                                </div>

                                <template x-for="item in selectedComm" :key="item">
                                    <input type="hidden" name="community_id[]" :value="item">
                                </template>

                                <div :class="open ? 'relative z-50' : 'relative z-10'">
                                    <button type="button" @click="open = !open" 
                                            class="w-full bg-gray-50 border border-gray-200 rounded-xl px-3.5 py-2.5 text-xs font-semibold text-darkgray flex items-center justify-between shadow-xs hover:bg-gray-100/80 transition-colors focus:outline-none focus:ring-2 focus:ring-maroon/20 focus:border-maroon">
                                        <div class="truncate flex flex-wrap gap-1 items-center pr-2">
                                            <template x-if="selectedComm.length === 0">
                                                <span class="text-gray-400 font-normal">Doesn't Matter (All Communities)</span>
                                            </template>
                                            <template x-if="selectedComm.length > 0">
                                                <div class="flex flex-wrap gap-1">
                                                    <template x-for="id in selectedComm" :key="id">
                                                        <span class="inline-flex items-center gap-1 bg-maroon/10 text-maroon border border-maroon/20 text-[11px] font-semibold px-2 py-0.5 rounded-lg">
                                                            <span x-text="commMap[id] || id"></span>
                                                            <span @click.stop="toggle(id)" class="hover:text-red-700 cursor-pointer font-bold ml-0.5">×</span>
                                                        </span>
                                                    </template>
                                                </div>
                                            </template>
                                        </div>
                                        <svg class="w-4 h-4 text-gray-400 flex-shrink-0 transition-transform duration-200" :class="open ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                                    </button>

                                    <div x-show="open" 
                                         x-transition:enter="transition ease-out duration-100"
                                         x-transition:enter-start="transform opacity-0 scale-95"
                                         x-transition:enter-end="transform opacity-100 scale-100"
                                         x-transition:leave="transition ease-in duration-75"
                                         x-transition:leave-start="transform opacity-100 scale-100"
                                         x-transition:leave-end="transform opacity-0 scale-95"
                                         class="absolute left-0 right-0 mt-1.5 bg-white border border-gray-200 rounded-xl shadow-2xl z-50 overflow-hidden py-1 divide-y divide-gray-100 max-h-60 overflow-y-auto"
                                         style="display: none;">
                                        
                                        <div class="p-2 sticky top-0 bg-white z-10 border-b border-gray-100">
                                            <input type="text" x-model="searchTerm" placeholder="Search community..." 
                                                   class="w-full bg-gray-50 border border-gray-200 rounded-lg px-2.5 py-1.5 text-xs text-darkgray focus:outline-none focus:ring-1 focus:ring-maroon">
                                        </div>

                                        <div class="py-1 max-h-48 overflow-y-auto">
                                            @foreach($communities as $comm)
                                            <div x-show="'{{ strtolower(addslashes($comm->name)) }}'.includes(searchTerm.toLowerCase())"
                                                 @click="toggle('{{ $comm->id }}')" 
                                                 class="px-3.5 py-2 text-xs font-semibold text-gray-700 hover:bg-cream hover:text-maroon cursor-pointer flex items-center justify-between transition-colors">
                                                <span>{{ $comm->name }}</span>
                                                <span x-show="selectedComm.includes('{{ $comm->id }}')" class="text-maroon font-bold">✓</span>
                                            </div>
                                            @endforeach
                                        </div>
                                    </div>
                                </div>
                            </div>

                        </div>
                    </div>

                    {{-- Section 2: Location Details Card --}}
                    <div class="bg-white rounded-2xl border border-gray-200 shadow-sm overflow-visible relative">
                        <div class="p-3.5 sm:p-4 bg-white font-bold text-gray-900 text-sm border-b border-gray-100 rounded-t-2xl flex items-center gap-2">
                            <span class="text-maroon">📍</span> Location Details
                        </div>

                        <div class="p-4 space-y-3.5 text-xs sm:text-sm">
                            <div>
                                <label class="font-semibold text-gray-700 block mb-1">Country</label>
                                <input type="text" name="country" value="{{ request('country', 'India') }}" placeholder="Country"
                                       class="w-full bg-gray-50 border border-gray-200 rounded-xl px-3.5 py-2 text-xs font-semibold text-darkgray focus:ring-2 focus:ring-maroon/20 focus:border-maroon">
                            </div>

                            {{-- State Multi-Select with Search --}}
                            <div class="space-y-2"
                                 x-data="{ 
                                     open: false, 
                                     searchTerm: '',
                                     selectedSt: {{ json_encode((array)request('state', [])) }},
                                     toggle(value) {
                                         if (this.selectedSt.includes(value)) {
                                             this.selectedSt = this.selectedSt.filter(item => item !== value);
                                         } else {
                                             this.selectedSt.push(value);
                                         }
                                     }
                                 }"
                                 @click.outside="open = false">
                                
                                <div class="flex items-center justify-between font-semibold text-gray-700">
                                    <label class="block">State</label>
                                    <button type="button" @click="selectedSt = []" x-show="selectedSt.length > 0" class="text-[11px] text-maroon font-bold hover:underline">Clear</button>
                                </div>

                                <template x-for="item in selectedSt" :key="item">
                                    <input type="hidden" name="state[]" :value="item">
                                </template>

                                <div :class="open ? 'relative z-50' : 'relative z-10'">
                                    <button type="button" @click="open = !open" 
                                            class="w-full bg-gray-50 border border-gray-200 rounded-xl px-3.5 py-2.5 text-xs font-semibold text-darkgray flex items-center justify-between shadow-xs hover:bg-gray-100/80 transition-colors focus:outline-none focus:ring-2 focus:ring-maroon/20 focus:border-maroon">
                                        <div class="truncate flex flex-wrap gap-1 items-center pr-2">
                                            <template x-if="selectedSt.length === 0">
                                                <span class="text-gray-400 font-normal">Doesn't Matter (All States)</span>
                                            </template>
                                            <template x-if="selectedSt.length > 0">
                                                <div class="flex flex-wrap gap-1">
                                                    <template x-for="st in selectedSt" :key="st">
                                                        <span class="inline-flex items-center gap-1 bg-maroon/10 text-maroon border border-maroon/20 text-[11px] font-semibold px-2 py-0.5 rounded-lg">
                                                            <span x-text="st"></span>
                                                            <span @click.stop="toggle(st)" class="hover:text-red-700 cursor-pointer font-bold ml-0.5">×</span>
                                                        </span>
                                                    </template>
                                                </div>
                                            </template>
                                        </div>
                                        <svg class="w-4 h-4 text-gray-400 flex-shrink-0 transition-transform duration-200" :class="open ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                                    </button>

                                    <div x-show="open" 
                                         x-transition:enter="transition ease-out duration-100"
                                         x-transition:enter-start="transform opacity-0 scale-95"
                                         x-transition:enter-end="transform opacity-100 scale-100"
                                         x-transition:leave="transition ease-in duration-75"
                                         x-transition:leave-start="transform opacity-100 scale-100"
                                         x-transition:leave-end="transform opacity-0 scale-95"
                                         class="absolute left-0 right-0 mt-1.5 bg-white border border-gray-200 rounded-xl shadow-2xl z-50 overflow-hidden py-1 divide-y divide-gray-100 max-h-60 overflow-y-auto"
                                         style="display: none;">
                                        
                                        <div class="p-2 sticky top-0 bg-white z-10 border-b border-gray-100">
                                            <input type="text" x-model="searchTerm" placeholder="Search state..." 
                                                   class="w-full bg-gray-50 border border-gray-200 rounded-lg px-2.5 py-1.5 text-xs text-darkgray focus:outline-none focus:ring-1 focus:ring-maroon">
                                        </div>

                                        <div class="py-1 max-h-48 overflow-y-auto">
                                            @foreach($states as $st)
                                            <div x-show="'{{ strtolower(addslashes($st->name)) }}'.includes(searchTerm.toLowerCase())"
                                                 @click="toggle('{{ $st->name }}')" 
                                                 class="px-3.5 py-2 text-xs font-semibold text-gray-700 hover:bg-cream hover:text-maroon cursor-pointer flex items-center justify-between transition-colors">
                                                <span>{{ $st->name }}</span>
                                                <span x-show="selectedSt.includes('{{ $st->name }}')" class="text-maroon font-bold">✓</span>
                                            </div>
                                            @endforeach
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div>
                                <label class="font-semibold text-gray-700 block mb-1">City</label>
                                <input type="text" name="city" value="{{ request('city') }}" placeholder="Enter City Name..."
                                       class="w-full bg-gray-50 border border-gray-200 rounded-xl px-3.5 py-2 text-xs font-semibold text-darkgray focus:ring-2 focus:ring-maroon/20 focus:border-maroon">
                            </div>
                        </div>
                    </div>

                    {{-- Section 3: Educational & Professional Details Card --}}
                    <div class="bg-white rounded-2xl border border-gray-200 shadow-sm overflow-visible relative">
                        <div class="p-3.5 sm:p-4 bg-white font-bold text-gray-900 text-sm border-b border-gray-100 rounded-t-2xl flex items-center gap-2">
                            <span class="text-maroon">🎓</span> Education & Professional Details
                        </div>

                        <div class="p-4 space-y-3.5 text-xs sm:text-sm">
                            {{-- Education Multi-Select with Search --}}
                            <div class="space-y-2"
                                 x-data="{ 
                                     open: false, 
                                     searchTerm: '',
                                     selectedEdu: {{ json_encode((array)request('education', [])) }},
                                     toggle(value) {
                                         if (this.selectedEdu.includes(value)) {
                                             this.selectedEdu = this.selectedEdu.filter(item => item !== value);
                                         } else {
                                             this.selectedEdu.push(value);
                                         }
                                     }
                                 }"
                                 @click.outside="open = false">
                                
                                <div class="flex items-center justify-between font-semibold text-gray-700">
                                    <label class="block">Education</label>
                                    <button type="button" @click="selectedEdu = []" x-show="selectedEdu.length > 0" class="text-[11px] text-maroon font-bold hover:underline">Clear</button>
                                </div>

                                <template x-for="item in selectedEdu" :key="item">
                                    <input type="hidden" name="education[]" :value="item">
                                </template>

                                <div :class="open ? 'relative z-50' : 'relative z-10'">
                                    <button type="button" @click="open = !open" 
                                            class="w-full bg-gray-50 border border-gray-200 rounded-xl px-3.5 py-2.5 text-xs font-semibold text-darkgray flex items-center justify-between shadow-xs hover:bg-gray-100/80 transition-colors focus:outline-none focus:ring-2 focus:ring-maroon/20 focus:border-maroon">
                                        <div class="truncate flex flex-wrap gap-1 items-center pr-2">
                                            <template x-if="selectedEdu.length === 0">
                                                <span class="text-gray-400 font-normal">Doesn't Matter (All Qualifications)</span>
                                            </template>
                                            <template x-if="selectedEdu.length > 0">
                                                <div class="flex flex-wrap gap-1">
                                                    <template x-for="q in selectedEdu" :key="q">
                                                        <span class="inline-flex items-center gap-1 bg-maroon/10 text-maroon border border-maroon/20 text-[11px] font-semibold px-2 py-0.5 rounded-lg">
                                                            <span x-text="q"></span>
                                                            <span @click.stop="toggle(q)" class="hover:text-red-700 cursor-pointer font-bold ml-0.5">×</span>
                                                        </span>
                                                    </template>
                                                </div>
                                            </template>
                                        </div>
                                        <svg class="w-4 h-4 text-gray-400 flex-shrink-0 transition-transform duration-200" :class="open ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                                    </button>

                                    <div x-show="open" 
                                         x-transition:enter="transition ease-out duration-100"
                                         x-transition:enter-start="transform opacity-0 scale-95"
                                         x-transition:enter-end="transform opacity-100 scale-100"
                                         x-transition:leave="transition ease-in duration-75"
                                         x-transition:leave-start="transform opacity-100 scale-100"
                                         x-transition:leave-end="transform opacity-0 scale-95"
                                         class="absolute left-0 right-0 mt-1.5 bg-white border border-gray-200 rounded-xl shadow-2xl z-50 overflow-hidden py-1 divide-y divide-gray-100 max-h-60 overflow-y-auto"
                                         style="display: none;">
                                        
                                        <div class="p-2 sticky top-0 bg-white z-10 border-b border-gray-100">
                                            <input type="text" x-model="searchTerm" placeholder="Search qualification..." 
                                                   class="w-full bg-gray-50 border border-gray-200 rounded-lg px-2.5 py-1.5 text-xs text-darkgray focus:outline-none focus:ring-1 focus:ring-maroon">
                                        </div>

                                        <div class="py-1 max-h-48 overflow-y-auto">
                                            @foreach($qualifications as $q)
                                            <div x-show="'{{ strtolower(addslashes($q->name)) }}'.includes(searchTerm.toLowerCase())"
                                                 @click="toggle('{{ $q->name }}')" 
                                                 class="px-3.5 py-2 text-xs font-semibold text-gray-700 hover:bg-cream hover:text-maroon cursor-pointer flex items-center justify-between transition-colors">
                                                <span>{{ $q->name }}</span>
                                                <span x-show="selectedEdu.includes('{{ $q->name }}')" class="text-maroon font-bold">✓</span>
                                            </div>
                                            @endforeach
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div>
                                <label class="font-semibold text-gray-700 block mb-1">Working For / Profession</label>
                                <input type="text" name="occupation" value="{{ request('occupation') }}" placeholder="Doesn't Matter (e.g. Software Engineer)"
                                       class="w-full bg-gray-50 border border-gray-200 rounded-xl px-3.5 py-2 text-xs font-semibold text-darkgray focus:ring-2 focus:ring-maroon/20 focus:border-maroon">
                            </div>

                            <div>
                                <label class="font-semibold text-gray-700 block mb-1">Annual Income</label>
                                <select name="income" class="w-full bg-gray-50 border border-gray-200 rounded-xl px-3.5 py-2 text-xs font-semibold text-darkgray focus:ring-2 focus:ring-maroon/20 focus:border-maroon">
                                    <option value="">Doesn't Matter (Any Income)</option>
                                    @foreach($incomeRanges as $inc)
                                        @php $val = $inc->name ?? $inc->range_text ?? ''; @endphp
                                        <option value="{{ $val }}" {{ request('income') == $val ? 'selected' : '' }}>{{ $val }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="pt-1">
                                <label class="flex items-center gap-2 cursor-pointer text-xs text-gray-600 font-medium">
                                    <input type="checkbox" name="include_unspecified_income" value="1" {{ request('include_unspecified_income') ? 'checked' : '' }} class="rounded border-gray-300 text-maroon focus:ring-maroon">
                                    <span>Include Profiles who have not specified their income</span>
                                </label>
                            </div>
                        </div>
                    </div>

                    {{-- Section 4: Show Me Toggles Card --}}
                    <div class="bg-white rounded-2xl border border-gray-200 shadow-sm overflow-hidden">
                        <div class="p-3.5 sm:p-4 bg-white font-bold text-gray-900 text-sm border-b border-gray-100 flex items-center gap-2">
                            <span class="text-maroon">⚡</span> Show Me Options
                        </div>

                        <div class="p-4 space-y-3.5">
                            {{-- Toggle 1 --}}
                            <label class="flex items-center justify-between cursor-pointer group">
                                <span class="text-xs sm:text-sm font-semibold text-gray-700 group-hover:text-darkgray">Only Profile With Photos</span>
                                <div class="relative inline-flex items-center">
                                    <input type="checkbox" name="with_photo" value="1" {{ request('with_photo') ? 'checked' : '' }} class="sr-only peer">
                                    <div class="w-9 h-5 bg-gray-200 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-4 after:w-4 after:transition-all peer-checked:bg-maroon"></div>
                                </div>
                            </label>

                            {{-- Toggle 2 --}}
                            <label class="flex items-center justify-between cursor-pointer group">
                                <span class="text-xs sm:text-sm font-semibold text-gray-700 group-hover:text-darkgray">Only Verified Profiles</span>
                                <div class="relative inline-flex items-center">
                                    <input type="checkbox" name="verified_only" value="1" {{ request('verified_only') ? 'checked' : '' }} class="sr-only peer">
                                    <div class="w-9 h-5 bg-gray-200 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-4 after:w-4 after:transition-all peer-checked:bg-maroon"></div>
                                </div>
                            </label>

                            {{-- Toggle 3 --}}
                            <label class="flex items-center justify-between cursor-pointer group">
                                <span class="text-xs sm:text-sm font-semibold text-gray-700 group-hover:text-darkgray">Only Premium Profiles</span>
                                <div class="relative inline-flex items-center">
                                    <input type="checkbox" name="premium_only" value="1" {{ request('premium_only') ? 'checked' : '' }} class="sr-only peer">
                                    <div class="w-9 h-5 bg-gray-200 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-4 after:w-4 after:transition-all peer-checked:bg-maroon"></div>
                                </div>
                            </label>

                            {{-- Toggle 4 --}}
                            <label class="flex items-center justify-between cursor-pointer group">
                                <span class="text-xs sm:text-sm font-semibold text-gray-700 group-hover:text-darkgray">Only Online Profiles</span>
                                <div class="relative inline-flex items-center">
                                    <input type="checkbox" name="online_only" value="1" {{ request('online_only') ? 'checked' : '' }} class="sr-only peer">
                                    <div class="w-9 h-5 bg-gray-200 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-4 after:w-4 after:transition-all peer-checked:bg-maroon"></div>
                                </div>
                            </label>
                        </div>
                    </div>

                </div>

                {{-- 3. Sticky Bottom Footer Action Bar --}}
                <div class="flex-none bg-white border-t border-gray-200 p-4 shadow-xl z-40 flex items-center justify-between gap-3">
                    <a href="{{ route('matches.index', ['filter' => 'search']) }}" 
                       class="px-4 py-3 rounded-xl border border-gray-200 bg-gray-50 hover:bg-gray-100 text-gray-700 font-semibold text-xs transition-colors flex items-center gap-1.5 flex-shrink-0">
                        <svg class="w-3.5 h-3.5 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                        <span>Reset</span>
                    </a>

                    <button type="submit"
                            class="flex-1 bg-gradient-to-r from-maroon via-[#a01630] to-maroon text-white font-bold py-3.5 px-6 rounded-xl text-xs sm:text-sm shadow-md hover:shadow-lg hover:brightness-110 transition-all flex items-center justify-center gap-2">
                        <svg class="w-4 h-4 text-gold" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                        <span>Search Matches</span>
                    </button>
                </div>

            </form>

            {{-- TAB 2: Search by Profile Id --}}
            <form x-show="searchTab === 'profile_id'" method="GET" action="{{ route('matches.index') }}" class="flex flex-col flex-1 overflow-y-auto p-4 sm:p-6 bg-gray-50/70">
                <input type="hidden" name="filter" value="search">
                <input type="hidden" name="search_mode" value="profile_id">

                <div class="bg-white rounded-2xl border border-gray-200 shadow-sm p-6 space-y-5 my-auto">
                    <div class="text-center">
                        <div class="w-14 h-14 bg-cream text-maroon rounded-2xl flex items-center justify-center mx-auto mb-3 font-bold text-2xl border border-gold/30 shadow-xs">
                            🆔
                        </div>
                        <h4 class="font-serif font-bold text-darkgray text-lg">Lookup by Profile ID</h4>
                        <p class="text-xs text-gray-500 mt-1 max-w-xs mx-auto">Directly find a member by entering their unique Profile ID (e.g. BHM00033)</p>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-2">Profile ID</label>
                        <input type="text" name="profile_id_search" value="{{ request('profile_id_search') }}" placeholder="e.g. BHM00033" required
                               class="w-full bg-gray-50 border border-gray-200 rounded-xl px-4 py-3.5 text-sm font-semibold text-darkgray focus:ring-2 focus:ring-maroon/20 focus:border-maroon uppercase tracking-wider">
                    </div>

                    <button type="submit"
                            class="w-full bg-gradient-to-r from-maroon via-[#a01630] to-maroon text-white font-bold py-3.5 px-6 rounded-xl text-sm shadow-md hover:shadow-lg hover:brightness-110 transition-all flex items-center justify-center gap-2">
                        <svg class="w-4 h-4 text-gold" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                        <span>Search Profile</span>
                    </button>
                </div>
            </form>

        </div>

    </div>

</div>
@endsection
