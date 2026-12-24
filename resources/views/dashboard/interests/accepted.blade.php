@extends('layouts.dashboard')
@section('title', 'Accepted Connections')
@section('page-title', 'Connections')
@section('page-subtitle', 'Your accepted interests — you can now chat with these people')

@section('content')
<div class="animate-fadeIn">
    {{-- Shared Inbox Sub-Navigation Tabs Strip --}}
    @include('dashboard.inbox._tabs')

    @if($interests->isEmpty())
    <div class="bg-white rounded-3xl border border-gold/15 p-10 sm:p-16 text-center max-w-2xl mx-auto shadow-sm my-6">
        <div class="w-20 h-20 mx-auto mb-5 bg-cream rounded-full flex items-center justify-center border border-gold/30 shadow-inner">
            <svg class="w-10 h-10 text-maroon" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
        </div>
        <h3 class="font-serif text-2xl font-bold text-darkgray mb-2">No Connections Yet</h3>
        <p class="text-gray-500 text-sm sm:text-base max-w-md mx-auto mb-6 leading-relaxed">
            When someone accepts your interest or you accept theirs, your connected profiles will appear here.
        </p>
        <a href="{{ route('matches.index') }}" class="inline-flex items-center justify-center bg-maroon hover:bg-gold text-white px-8 py-3 rounded-full text-sm font-bold shadow-md transition-all">
            <span>Find Matches</span>
            <svg class="w-4 h-4 ml-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"/></svg>
        </a>
    </div>
    @else
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4 sm:gap-6">
        @foreach($interests as $interest)
        @php
            $other = $interest->sender_id === auth()->id() ? $interest->receiver : $interest->sender;
        @endphp
        <div class="bg-white rounded-3xl border border-gold/15 overflow-hidden hover:shadow-xl transition-all duration-300 flex flex-col justify-between group">
            <div class="relative">
                <img src="{{ $other->photo_url }}" alt="{{ $other->name }}" class="w-full h-48 sm:h-52 object-cover object-top group-hover:scale-105 transition-transform duration-500">
                <div class="absolute inset-0 bg-gradient-to-t from-black/80 via-black/30 to-transparent"></div>
                <div class="absolute bottom-3 left-4 right-4">
                    <h3 class="font-serif text-white font-bold text-lg sm:text-xl drop-shadow-sm">{{ $other->name }}</h3>
                    <p class="text-white/80 text-xs sm:text-sm flex items-center gap-1 mt-0.5">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                        {{ $other->profile?->city ?? 'Location not set' }}
                    </p>
                </div>
                <div class="absolute top-3 right-3 bg-green-600 text-white text-[11px] font-bold px-3 py-1 rounded-full shadow-md flex items-center gap-1">
                    <span class="w-1.5 h-1.5 rounded-full bg-white animate-pulse"></span>
                    Connected
                </div>
            </div>
            <div class="p-4 flex gap-2 bg-white">
                <a href="{{ route('chat.index') }}" class="flex-1 text-center bg-maroon hover:bg-gold text-white font-bold py-2.5 rounded-xl text-xs sm:text-sm transition-all shadow-xs">
                    💬 Chat
                </a>
                <a href="{{ route('profile.show', $other->public_id ?? $other->id) }}" class="flex-1 text-center border border-gold/30 hover:border-maroon text-maroon font-bold py-2.5 rounded-xl text-xs sm:text-sm transition-all">
                    View Profile
                </a>
            </div>
        </div>
        @endforeach
    </div>
    <div class="mt-6">{{ $interests->links() }}</div>
    @endif
</div>
@endsection
