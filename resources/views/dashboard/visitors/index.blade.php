@extends('layouts.dashboard')

@section('title', 'Profile Visitors')
@section('page-title', 'Profile Visitors')
@section('page-subtitle', "People who have recently viewed your profile.")

@section('content')
<div class="space-y-6 animate-fadeIn">
    {{-- Shared Inbox Sub-Navigation Tabs Strip --}}
    @include('dashboard.inbox._tabs')

    @if($visitors->isEmpty())
        <div class="bg-white rounded-3xl border border-gold/15 p-10 sm:p-16 text-center max-w-2xl mx-auto shadow-sm my-6">
            <div class="w-20 h-20 mx-auto mb-5 bg-cream rounded-full flex items-center justify-center border border-gold/30 shadow-inner">
                <svg class="w-10 h-10 text-maroon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                </svg>
            </div>
            <h3 class="font-serif text-2xl font-bold text-darkgray mb-2">No Contacts Viewed Yet</h3>
            <p class="text-gray-500 text-sm sm:text-base max-w-md mx-auto mb-6 leading-relaxed">
                Complete your profile details and photos to increase your visibility and get profile views.
            </p>
            <a href="{{ route('profile.edit') }}" class="inline-flex items-center justify-center bg-maroon hover:bg-gold text-white px-8 py-3 rounded-full text-sm font-bold shadow-md transition-all">
                <span>Improve Profile</span>
                <svg class="w-4 h-4 ml-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"/></svg>
            </a>
        </div>
    @else
        <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4">
            @foreach($visitors as $visit)
                @php $visitor = $visit->visitor; @endphp
                <div class="bg-white rounded-2xl border border-gold/15 p-4 flex items-center gap-4 hover:shadow-md transition-all">
                    <a href="{{ route('profile.show', $visitor->public_id ?? $visitor->id) }}" class="flex-shrink-0 relative group">
                        <img src="{{ $visitor->photo_url }}" alt="{{ $visitor->name }}" class="w-16 h-16 rounded-full object-cover border-2 border-gold/30">
                        @if($visitor->isOnline())
                            <span class="absolute bottom-0 right-0 w-3.5 h-3.5 bg-green-500 border-2 border-white rounded-full"></span>
                        @endif
                    </a>
                    <div class="flex-1 min-w-0">
                        <div class="flex items-center justify-between">
                            <a href="{{ route('profile.show', $visitor->public_id ?? $visitor->id) }}" class="font-serif font-bold text-darkgray text-base truncate hover:text-maroon transition-colors">
                                {{ $visitor->name }}
                                @if($visitor->is_verified_profile)
                                    <svg class="w-4 h-4 text-maroon inline-block ml-1" fill="currentColor" viewBox="0 0 24 24"><path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm-2 15l-5-5 1.41-1.41L10 14.17l7.59-7.59L19 8l-9 9z"/></svg>
                                @endif
                            </a>
                        </div>
                        <p class="text-xs text-gray-500 mt-0.5 truncate">
                            {{ $visitor->profile?->age ? $visitor->profile->age . ' yrs' : '' }}
                            {{ $visitor->profile?->city ? ' • ' . $visitor->profile->city : '' }}
                        </p>
                        <p class="text-[11px] text-gray-400 mt-1 flex items-center gap-1">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                            {{ $visit->created_at->diffForHumans() }}
                        </p>
                    </div>
                    <div class="flex-shrink-0 flex flex-col gap-2">
                        <a href="{{ route('profile.show', $visitor->public_id ?? $visitor->id) }}" class="px-3 py-1.5 bg-cream text-maroon text-xs font-bold rounded-lg border border-gold/20 hover:bg-gold/10 transition-all text-center">
                            View Profile
                        </a>
                        <form action="{{ route('interests.send', $visitor->id) }}" method="POST">
                            @csrf
                            <button type="submit" class="w-full px-3 py-1.5 bg-maroon text-white text-xs font-bold rounded-lg hover:bg-gold transition-all text-center shadow-xs">
                                Connect
                            </button>
                        </form>
                    </div>
                </div>
            @endforeach
        </div>

        <div class="mt-8">
            {{ $visitors->links() }}
        </div>
    @endif
</div>
@endsection
