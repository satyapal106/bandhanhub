@extends('layouts.dashboard')
@section('title', request('tab') === 'filtered' ? 'Filtered Out Requests' : 'Received Interests')
@section('page-title', request('tab') === 'filtered' ? 'Filtered Out Requests' : 'Interests Received')
@section('page-subtitle', request('tab') === 'filtered' ? 'Requests filtered based on your criteria' : 'People who have shown interest in your profile')

@section('content')
<div class="animate-fadeIn">
    {{-- Shared Inbox Sub-Navigation Tabs Strip --}}
    @include('dashboard.inbox._tabs')

    @if($interests->isEmpty())
    <div class="bg-white rounded-3xl border border-gold/15 p-10 sm:p-16 text-center max-w-2xl mx-auto shadow-sm my-6">
        <div class="w-20 h-20 mx-auto mb-5 bg-cream rounded-full flex items-center justify-center border border-gold/30 shadow-inner">
            @if(request('tab') === 'filtered')
            <svg class="w-10 h-10 text-maroon" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z"/></svg>
            @else
            <svg class="w-10 h-10 text-maroon" fill="currentColor" viewBox="0 0 24 24"><path d="M12 21.35l-1.45-1.32C5.4 15.36 2 12.28 2 8.5 2 5.42 4.42 3 7.5 3c1.74 0 3.41.81 4.5 2.09C13.09 3.81 14.76 3 16.5 3 19.58 3 22 5.42 22 8.5c0 3.78-3.4 6.86-8.55 11.54L12 21.35z"/></svg>
            @endif
        </div>
        <h3 class="font-serif text-2xl font-bold text-darkgray mb-2">
            {{ request('tab') === 'filtered' ? 'No Filtered Out Requests' : 'No Interests Yet' }}
        </h3>
        <p class="text-gray-500 text-sm sm:text-base max-w-md mx-auto mb-6 leading-relaxed">
            {{ request('tab') === 'filtered' ? 'You have no interests filtered out by your partner preferences.' : 'Complete your profile and upload photos to start receiving interest requests from compatible matches.' }}
        </p>
        <a href="{{ route('profile.edit') }}" 
           class="inline-flex items-center justify-center bg-maroon hover:bg-gold text-white px-8 py-3 rounded-full text-sm font-bold shadow-md transition-all">
            <span>{{ request('tab') === 'filtered' ? 'Update Preferences' : 'Complete Profile' }}</span>
            <svg class="w-4 h-4 ml-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"/></svg>
        </a>
    </div>
    @else
    <div class="space-y-4">
        @foreach($interests as $interest)
        @php $sender = $interest->sender; @endphp
        <div class="bg-white rounded-2xl border border-gold/15 p-4 sm:p-5 flex flex-col sm:flex-row items-start sm:items-center gap-4 hover:shadow-md transition-all">
            <a href="{{ route('profile.show', $sender->public_id ?? $sender->id) }}" class="flex-shrink-0 relative group">
                <img src="{{ $sender->photo_url }}" alt="{{ $sender->name }}" class="w-16 h-16 rounded-2xl object-cover border-2 border-gold/30">
                @if($sender->isOnline())
                <span class="absolute -bottom-1 -right-1 w-4 h-4 bg-green-500 border-2 border-white rounded-full"></span>
                @endif
            </a>
            <div class="flex-1 min-w-0">
                <div class="flex flex-wrap items-center gap-2">
                    <a href="{{ route('profile.show', $sender->public_id ?? $sender->id) }}" class="font-serif text-lg font-bold text-darkgray hover:text-maroon transition-colors">{{ $sender->name }}</a>
                    @if($sender->is_verified_profile)
                    <span class="text-xs bg-maroon/10 text-maroon font-bold px-2.5 py-0.5 rounded-full border border-maroon/20">✓ Verified</span>
                    @endif
                    <span class="text-xs {{ $interest->status === 'pending' ? 'bg-amber-100 text-amber-800' : ($interest->status === 'accepted' ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800') }} font-bold px-2.5 py-0.5 rounded-full">
                        {{ ucfirst($interest->status) }}
                    </span>
                </div>
                <p class="text-xs sm:text-sm text-gray-500 mt-1">
                    {{ $sender->profile?->age ? $sender->profile->age . ' yrs' : '' }}
                    {{ $sender->profile?->height_formatted ? ' • ' . $sender->profile->height_formatted : '' }}
                    {{ $sender->profile?->city ? ' • ' . $sender->profile->city : '' }}
                    {{ $sender->profile?->profession ? ' • ' . $sender->profile->profession : '' }}
                </p>
                @if($interest->message)
                <p class="mt-2 text-xs sm:text-sm text-darkgray italic bg-cream rounded-xl p-3 border border-gold/15">"{{ $interest->message }}"</p>
                @endif
                <p class="text-[11px] text-gray-400 mt-1 flex items-center gap-1">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    Received {{ $interest->created_at->diffForHumans() }}
                </p>
            </div>
            @if($interest->status === 'pending')
            <div class="flex gap-2 flex-shrink-0 w-full sm:w-auto justify-end mt-2 sm:mt-0">
                <form method="POST" action="{{ route('interests.accept', $interest->id) }}">
                    @csrf @method('PATCH')
                    <button type="submit" class="bg-maroon hover:bg-gold text-white font-bold px-5 py-2 rounded-xl text-xs sm:text-sm transition-all shadow-xs">Accept</button>
                </form>
                <form method="POST" action="{{ route('interests.reject', $interest->id) }}">
                    @csrf @method('PATCH')
                    <button type="submit" class="bg-cream hover:bg-red-100 text-darkgray hover:text-red-700 font-bold px-5 py-2 rounded-xl text-xs sm:text-sm transition-all border border-gold/20">Decline</button>
                </form>
            </div>
            @elseif($interest->status === 'accepted')
            <a href="{{ route('chat.index') }}" class="flex-shrink-0 bg-maroon hover:bg-gold text-white font-bold px-5 py-2 rounded-xl text-xs sm:text-sm transition-all shadow-xs">Chat Now</a>
            @endif
        </div>
        @endforeach
    </div>
    <div class="mt-6">{{ $interests->links() }}</div>
    @endif
</div>
@endsection
