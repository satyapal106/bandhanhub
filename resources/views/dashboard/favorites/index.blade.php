@extends('layouts.dashboard')

@section('title', 'My Favorites')
@section('page-title', 'My Favorites')
@section('page-subtitle', 'Profiles you have shortlisted')

@section('styles')
<style>
    .profile-card-dash {
        background: white;
        border-radius: 1rem;
        border: 1px solid rgba(200,155,60,0.1);
        overflow: hidden;
        transition: all 0.2s ease;
    }
    .profile-card-dash:hover { transform: translateY(-3px); box-shadow: 0 12px 30px rgba(0,0,0,0.1); }
    .verified-badge-sm {
        background: linear-gradient(135deg, #8d1329, #c89b3c);
        color: white;
        font-size: 0.65rem;
        padding: 2px 6px;
        border-radius: 9999px;
        font-weight: 600;
    }
</style>
@endsection

@section('content')
<div class="space-y-6 animate-fadeIn">
    @if($favorites->isEmpty())
        <div class="bg-white rounded-2xl border border-gold/10 p-12 text-center">
            <div class="w-16 h-16 mx-auto mb-4 bg-cream rounded-full flex items-center justify-center">
                <svg class="w-8 h-8 text-gold" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z"/>
                </svg>
            </div>
            <h3 class="font-serif text-xl font-bold text-darkgray mb-2">No Favorites Yet</h3>
            <p class="text-gray-500 text-sm mb-6">Start exploring profiles and shortlist the ones you like.</p>
            <a href="{{ route('search') }}" class="inline-block bg-maroon text-white px-6 py-3 rounded-full text-sm font-bold hover:bg-gold transition-colors shadow-lg">Browse Profiles</a>
        </div>
    @else
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-6">
            @foreach($favorites as $favorite)
                @php $match = $favorite->favoriteUser; @endphp
                <div class="profile-card-dash relative group">
                    <div class="relative">
                        <img src="{{ $match->photo_url }}" alt="{{ $match->name }}" class="w-full h-48 object-cover object-top">
                        <div class="absolute top-2 left-2 flex items-center gap-1 bg-white/90 backdrop-blur-sm px-2 py-0.5 rounded-full">
                            <span class="w-1.5 h-1.5 {{ $match->isOnline() ? 'bg-green-500' : 'bg-gray-400' }} rounded-full"></span>
                            <span class="text-xs font-medium {{ $match->isOnline() ? 'text-green-600' : 'text-gray-500' }}">
                                {{ $match->isOnline() ? 'Online' : 'Offline' }}
                            </span>
                        </div>
                        @if($match->is_verified_profile)
                        <div class="absolute top-2 right-2">
                            <span class="verified-badge-sm">✓ Verified</span>
                        </div>
                        @endif
                        
                        {{-- Remove Favorite Button --}}
                        <form action="{{ route('favorites.toggle', $match->id) }}" method="POST" class="absolute bottom-2 right-2 opacity-0 group-hover:opacity-100 transition-opacity">
                            @csrf
                            <button type="submit" class="w-8 h-8 bg-white/90 backdrop-blur-sm rounded-full flex items-center justify-center text-maroon hover:text-white hover:bg-maroon transition-colors shadow-sm" title="Remove from Favorites">
                                <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24">
                                    <path d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z"/>
                                </svg>
                            </button>
                        </form>
                    </div>
                    <div class="p-4">
                        <h3 class="font-serif text-lg font-bold text-darkgray truncate">{{ $match->name }}</h3>
                        <p class="text-sm text-gray-500 mt-1 truncate">
                            {{ $match->profile?->age ? $match->profile->age . ' yrs' : '' }}
                            {{ $match->profile?->city ? '• ' . $match->profile->city : '' }}
                        </p>
                        <div class="mt-4 flex items-center gap-2">
                            <a href="{{ route('profile.show', $match->public_id ?? $match->id) }}" class="flex-1 text-center bg-cream text-maroon text-sm font-bold py-2 rounded-xl border border-gold/20 hover:bg-gold/10 transition-colors">
                                View Profile
                            </a>
                            <form action="{{ route('interests.send', $match->id) }}" method="POST" class="flex-shrink-0">
                                @csrf
                                <button type="submit" class="w-10 h-10 bg-maroon text-white rounded-xl flex items-center justify-center hover:bg-gold transition-colors" title="Send Interest">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8"/>
                                    </svg>
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
        
        <div class="mt-8">
            {{ $favorites->links() }}
        </div>
    @endif
</div>
@endsection
