@extends('layouts.dashboard')

@section('title', 'Notifications')
@section('page-title', 'Notifications')
@section('page-subtitle', 'Stay updated with your profile activity.')

@section('content')
<div class="space-y-6 animate-fadeIn">
    @if($notifications->isEmpty())
        <div class="bg-white rounded-2xl border border-gold/10 p-12 text-center">
            <div class="w-16 h-16 mx-auto mb-4 bg-cream rounded-full flex items-center justify-center">
                <svg class="w-8 h-8 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/>
                </svg>
            </div>
            <h3 class="font-serif text-xl font-bold text-darkgray mb-2">No Notifications</h3>
            <p class="text-gray-500 text-sm">You're all caught up! New notifications will appear here.</p>
        </div>
    @else
        <div class="bg-white rounded-2xl border border-gold/10 overflow-hidden">
            <div class="p-4 border-b border-gray-100 flex justify-between items-center bg-gray-50/50">
                <span class="text-sm font-semibold text-darkgray">Recent Activity</span>
                <form action="{{ route('notifications.read.all') }}" method="POST">
                    @csrf @method('PATCH')
                    <button type="submit" class="text-xs font-semibold text-maroon hover:text-gold transition-colors flex items-center gap-1">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                        Mark all as read
                    </button>
                </form>
            </div>
            
            <div class="divide-y divide-gray-100">
                @foreach($notifications as $notification)
                    @php
                        // Determine visual style based on type
                        $iconBg = 'bg-gray-100';
                        $iconColor = 'text-gray-500';
                        $iconSvg = '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>';
                        
                        switch($notification->type) {
                            case 'interest_received':
                            case 'interest_accepted':
                                $iconBg = 'bg-pink-100';
                                $iconColor = 'text-pink-500';
                                $iconSvg = '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z"/>';
                                break;
                            case 'profile_visit':
                                $iconBg = 'bg-blue-100';
                                $iconColor = 'text-blue-500';
                                $iconSvg = '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>';
                                break;
                            case 'subscription':
                                $iconBg = 'bg-yellow-100';
                                $iconColor = 'text-yellow-600';
                                $iconSvg = '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4M7.835 4.697a3.42 3.42 0 001.946-.806 3.42 3.42 0 014.438 0 3.42 3.42 0 001.946.806 3.42 3.42 0 013.138 3.138 3.42 3.42 0 00.806 1.946 3.42 3.42 0 010 4.438 3.42 3.42 0 00-.806 1.946 3.42 3.42 0 01-3.138 3.138 3.42 3.42 0 00-1.946.806 3.42 3.42 0 01-4.438 0 3.42 3.42 0 00-1.946-.806 3.42 3.42 0 01-3.138-3.138 3.42 3.42 0 00-.806-1.946 3.42 3.42 0 010-4.438 3.42 3.42 0 00.806-1.946 3.42 3.42 0 013.138-3.138z"/>';
                                break;
                            case 'kyc':
                                $iconBg = 'bg-green-100';
                                $iconColor = 'text-green-600';
                                $iconSvg = '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>';
                                break;
                            case 'system':
                                $iconBg = 'bg-purple-100';
                                $iconColor = 'text-purple-600';
                                $iconSvg = '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>';
                                break;
                        }
                    @endphp
                    
                    <div class="p-4 flex gap-4 transition-colors {{ $notification->is_read ? 'bg-white' : 'bg-cream/50' }} hover:bg-gray-50 relative group">
                        @if(!$notification->is_read)
                            <div class="absolute left-0 top-0 bottom-0 w-1 bg-maroon"></div>
                        @endif
                        
                        <div class="flex-shrink-0 mt-1">
                            <div class="w-10 h-10 rounded-full {{ $iconBg }} {{ $iconColor }} flex items-center justify-center">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    {!! $iconSvg !!}
                                </svg>
                            </div>
                        </div>
                        
                        <div class="flex-1 min-w-0">
                            <h4 class="text-sm font-bold text-darkgray {{ !$notification->is_read ? 'text-black' : '' }}">
                                {{ $notification->title }}
                            </h4>
                            <p class="text-sm text-gray-600 mt-0.5">
                                {{ $notification->message }}
                            </p>
                            <p class="text-xs text-gray-400 mt-1.5 flex items-center gap-1">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                {{ $notification->created_at->diffForHumans() }}
                            </p>
                        </div>
                        
                        <div class="flex-shrink-0 flex items-start">
                            @if(!$notification->is_read)
                                <form action="{{ route('notifications.read', $notification->id) }}" method="POST">
                                    @csrf @method('PATCH')
                                    <button type="submit" class="w-8 h-8 rounded-full hover:bg-gray-200 text-gray-400 hover:text-maroon flex items-center justify-center transition-colors" title="Mark as read">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                                    </button>
                                </form>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
        
        <div class="mt-6">
            {{ $notifications->links() }}
        </div>
    @endif
</div>
@endsection
