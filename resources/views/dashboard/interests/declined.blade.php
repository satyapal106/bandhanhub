@extends('layouts.dashboard')
@section('title', 'Declined Requests')
@section('page-title', 'Declined Requests')
@section('page-subtitle', 'Declined or cancelled interest requests')

@section('content')
<div class="animate-fadeIn">
    {{-- Shared Inbox Sub-Navigation Tabs Strip --}}
    @include('dashboard.inbox._tabs')

    @if($interests->isEmpty())
    <div class="bg-white rounded-3xl border border-gold/15 p-10 sm:p-16 text-center max-w-2xl mx-auto shadow-sm my-6">
        <div class="w-20 h-20 mx-auto mb-5 bg-cream rounded-full flex items-center justify-center border border-gold/30 shadow-inner">
            <svg class="w-10 h-10 text-maroon" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636"/></svg>
        </div>
        <h3 class="font-serif text-2xl font-bold text-darkgray mb-2">No Declined Requests</h3>
        <p class="text-gray-500 text-sm sm:text-base max-w-md mx-auto mb-6 leading-relaxed">
            You currently have no declined or cancelled interest requests.
        </p>
        <a href="{{ route('matches.index') }}" class="inline-flex items-center justify-center bg-maroon hover:bg-gold text-white px-8 py-3 rounded-full text-sm font-bold shadow-md transition-all">
            <span>Discover Matches</span>
            <svg class="w-4 h-4 ml-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"/></svg>
        </a>
    </div>
    @else
    <div class="space-y-4">
        @foreach($interests as $interest)
        @php
            $isSender = $interest->sender_id === auth()->id();
            $other = $isSender ? $interest->receiver : $interest->sender;
        @endphp
        <div class="bg-white rounded-2xl border border-gold/15 p-4 sm:p-5 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4 hover:shadow-md transition-all">
            <div class="flex items-center gap-3.5 min-w-0">
                <a href="{{ route('profile.show', $other->public_id ?? $other->id) }}" class="flex-shrink-0">
                    <img src="{{ $other->photo_url }}" alt="{{ $other->name }}" class="w-14 h-14 rounded-2xl object-cover border-2 border-gold/30">
                </a>
                <div class="min-w-0">
                    <div class="flex items-center gap-2">
                        <a href="{{ route('profile.show', $other->public_id ?? $other->id) }}" class="font-serif text-base font-bold text-darkgray hover:text-maroon transition-colors truncate">
                            {{ $other->name }}
                        </a>
                        <span class="text-xs bg-red-50 text-red-700 font-bold px-2.5 py-0.5 rounded-full border border-red-200">
                            {{ $isSender ? 'Declined by Profile' : 'Declined by You' }}
                        </span>
                    </div>
                    <p class="text-xs text-gray-500 mt-1">
                        {{ $other->profile?->age ? $other->profile->age . ' yrs' : '' }}
                        {{ $other->profile?->city ? ' • ' . $other->profile->city : '' }}
                    </p>
                    <p class="text-[11px] text-gray-400 mt-1 flex items-center gap-1">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        {{ $interest->responded_at ? 'Declined ' . $interest->responded_at->diffForHumans() : '' }}
                    </p>
                </div>
            </div>

            <div class="flex items-center gap-2 w-full sm:w-auto">
                <a href="{{ route('profile.show', $other->public_id ?? $other->id) }}"
                   class="w-full sm:w-auto text-center border border-gold/30 hover:border-maroon text-maroon font-bold px-4 py-2 rounded-xl text-xs transition-all">
                    View Profile
                </a>
            </div>
        </div>
        @endforeach
    </div>
    <div class="mt-6 flex justify-center">{{ $interests->links() }}</div>
    @endif
</div>
@endsection
