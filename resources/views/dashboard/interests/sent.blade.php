@extends('layouts.dashboard')
@section('title', 'Sent Interests')
@section('page-title', 'Interests Sent')
@section('page-subtitle', 'Interest requests you have sent to other profiles')

@section('content')
<div class="animate-fadeIn">
    {{-- Shared Inbox Sub-Navigation Tabs Strip --}}
    @include('dashboard.inbox._tabs')

    @if($interests->isEmpty())
    <div class="bg-white rounded-3xl border border-gold/15 p-10 sm:p-16 text-center max-w-2xl mx-auto shadow-sm my-6">
        <div class="w-20 h-20 mx-auto mb-5 bg-cream rounded-full flex items-center justify-center border border-gold/30 shadow-inner">
            <svg class="w-10 h-10 text-maroon" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8"/></svg>
        </div>
        <h3 class="font-serif text-2xl font-bold text-darkgray mb-2">No Interests Sent Yet</h3>
        <p class="text-gray-500 text-sm sm:text-base max-w-md mx-auto mb-6 leading-relaxed">
            Browse compatible profiles and express interest to start meaningful conversations.
        </p>
        <a href="{{ route('matches.index') }}" class="inline-flex items-center justify-center bg-maroon hover:bg-gold text-white px-8 py-3 rounded-full text-sm font-bold shadow-md transition-all">
            <span>Discover Matches</span>
            <svg class="w-4 h-4 ml-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"/></svg>
        </a>
    </div>
    @else
    <div class="space-y-4">
        @foreach($interests as $interest)
        @php $receiver = $interest->receiver; @endphp
        <div class="bg-white rounded-2xl border border-gold/15 p-4 sm:p-5 flex flex-col sm:flex-row items-start sm:items-center gap-4 hover:shadow-md transition-all">
            <a href="{{ route('profile.show', $receiver->public_id ?? $receiver->id) }}" class="flex-shrink-0 relative group">
                <img src="{{ $receiver->photo_url }}" alt="{{ $receiver->name }}" class="w-16 h-16 rounded-2xl object-cover border-2 border-gold/30">
                @if($receiver->isOnline())
                <span class="absolute -bottom-1 -right-1 w-4 h-4 bg-green-500 border-2 border-white rounded-full"></span>
                @endif
            </a>
            <div class="flex-1 min-w-0">
                <div class="flex flex-wrap items-center gap-2">
                    <a href="{{ route('profile.show', $receiver->public_id ?? $receiver->id) }}" class="font-serif text-lg font-bold text-darkgray hover:text-maroon transition-colors">{{ $receiver->name }}</a>
                    <span class="text-xs {{ $interest->status === 'pending' ? 'bg-amber-100 text-amber-800' : ($interest->status === 'accepted' ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800') }} font-bold px-2.5 py-0.5 rounded-full">
                        {{ ucfirst($interest->status) }}
                    </span>
                </div>
                <p class="text-xs sm:text-sm text-gray-500 mt-1">
                    {{ $receiver->profile?->age ? $receiver->profile->age . ' yrs' : '' }}
                    {{ $receiver->profile?->city ? ' • ' . $receiver->profile->city : '' }}
                    {{ $receiver->profile?->profession ? ' • ' . $receiver->profile->profession : '' }}
                </p>
                <p class="text-[11px] text-gray-400 mt-1 flex items-center gap-1">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    Sent {{ $interest->created_at->diffForHumans() }}
                </p>
            </div>
            <div class="flex gap-2 flex-shrink-0 w-full sm:w-auto justify-end mt-2 sm:mt-0">
                @if($interest->status === 'accepted')
                <a href="{{ route('chat.index') }}" class="bg-maroon hover:bg-gold text-white font-bold px-5 py-2 rounded-xl text-xs sm:text-sm transition-all shadow-xs">Chat Now</a>
                @elseif($interest->status === 'pending')
                <form method="POST" action="{{ route('interests.withdraw', $interest->id) }}" onsubmit="return confirm('Withdraw this interest?')">
                    @csrf @method('DELETE')
                    <button type="submit" class="bg-cream hover:bg-red-100 text-darkgray hover:text-red-700 font-bold px-4 py-2 rounded-xl text-xs sm:text-sm transition-all border border-gold/20">Withdraw</button>
                </form>
                @endif
                <a href="{{ route('profile.show', $receiver->public_id ?? $receiver->id) }}" class="border border-gold/30 hover:border-maroon text-maroon font-bold px-4 py-2 rounded-xl text-xs sm:text-sm transition-all">View Profile</a>
            </div>
        </div>
        @endforeach
    </div>
    <div class="mt-6">{{ $interests->links() }}</div>
    @endif
</div>
@endsection
