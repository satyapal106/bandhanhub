@extends('layouts.dashboard')

@section('title', 'Ticket #' . $ticket->ticket_number)
@section('page-title', 'Ticket #' . $ticket->ticket_number)
@section('page-subtitle', $ticket->subject)

@section('content')
<div class="max-w-3xl mx-auto space-y-6 animate-fadeIn">
    {{-- Top Action & Status Card --}}
    <div class="bg-white rounded-2xl border border-gold/10 p-6 shadow-sm flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <div class="flex items-center gap-2 mb-1">
                <span class="font-mono text-xs font-bold text-maroon bg-maroon/10 px-2.5 py-1 rounded-md">{{ $ticket->ticket_number }}</span>
                @php
                    $statusBadge = match($ticket->status) {
                        'open'        => 'bg-amber-100 text-amber-800 border-amber-200',
                        'in_progress' => 'bg-indigo-100 text-indigo-800 border-indigo-200',
                        'resolved'    => 'bg-green-100 text-green-800 border-green-200',
                        'closed'      => 'bg-gray-100 text-gray-600 border-gray-200',
                        default       => 'bg-gray-100 text-gray-600 border-gray-200',
                    };
                @endphp
                <span class="inline-block px-2.5 py-0.5 rounded-full text-xs font-semibold border {{ $statusBadge }}">
                    {{ \App\Constants\TicketStatus::labels()[$ticket->status] ?? ucfirst(str_replace('_', ' ', $ticket->status)) }}
                </span>
            </div>
            <h2 class="font-serif text-xl font-bold text-darkgray">{{ $ticket->subject }}</h2>
            <p class="text-xs text-gray-400 mt-1">
                Category: <span class="font-semibold text-gray-600 capitalize">{{ str_replace('_', ' ', $ticket->category) }}</span> • 
                Priority: <span class="font-semibold text-gray-600 capitalize">{{ $ticket->priority }}</span> • 
                Created on {{ $ticket->created_at->format('M d, Y at h:i A') }}
            </p>
        </div>

        <a href="{{ route('support.tickets.index') }}"
           class="inline-flex items-center gap-1.5 px-4 py-2 bg-cream rounded-xl text-xs font-semibold text-gray-600 hover:bg-gold/10 transition-colors flex-shrink-0">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
            </svg>
            <span>All Tickets</span>
        </a>
    </div>

    {{-- User Original Message Box --}}
    <div class="bg-white rounded-2xl border border-gold/10 overflow-hidden shadow-sm">
        <div class="bg-cream/60 border-b border-gold/10 px-6 py-3.5 flex items-center justify-between">
            <div class="flex items-center gap-2.5">
                <img src="{{ auth()->user()->photo_url }}" alt="{{ auth()->user()->name }}" class="w-7 h-7 rounded-full object-cover border border-gold/30" onerror="this.onerror=null; this.src='{{ \App\Models\User::defaultPhotoUrl(auth()->user()->gender) }}';">
                <span class="text-xs font-bold text-darkgray">You wrote:</span>
            </div>
            <span class="text-xs text-gray-400">{{ $ticket->created_at->diffForHumans() }}</span>
        </div>
        <div class="p-6 text-sm text-gray-700 leading-relaxed whitespace-pre-line font-medium">
            {{ $ticket->message }}
        </div>
    </div>

    {{-- Admin Reply Box --}}
    @if($ticket->admin_reply)
    <div class="bg-gradient-to-br from-[#faf7f2] to-[#fffcf7] rounded-2xl border-2 border-gold/40 overflow-hidden shadow-md">
        <div class="bg-gradient-to-r from-maroon to-[#b5193a] text-white px-6 py-3.5 flex items-center justify-between">
            <div class="flex items-center gap-2.5">
                <div class="w-7 h-7 rounded-full bg-gold/30 flex items-center justify-center font-bold text-xs">🛠️</div>
                <span class="text-xs font-bold tracking-wide uppercase">Official Support Resolution & Reply</span>
            </div>
            @if($ticket->resolved_at)
            <span class="text-xs text-white/80">{{ $ticket->resolved_at->format('M d, Y at h:i A') }}</span>
            @endif
        </div>
        <div class="p-6 text-sm text-darkgray leading-relaxed whitespace-pre-line font-semibold">
            {{ $ticket->admin_reply }}
        </div>
        @if($ticket->resolver)
        <div class="px-6 py-3 bg-gold/10 border-t border-gold/20 flex items-center justify-between text-xs text-gray-600">
            <span>Resolved by BandhanHub Support Team ({{ $ticket->resolver->name }})</span>
            <span class="font-bold text-green-700">✓ Official Support</span>
        </div>
        @endif
    </div>
    @else
    <div class="bg-white rounded-2xl border border-dashed border-gold/30 p-8 text-center">
        <div class="w-12 h-12 mx-auto mb-3 bg-amber-50 text-amber-600 rounded-full flex items-center justify-center">
            <svg class="w-6 h-6 animate-spin" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
            </svg>
        </div>
        <h4 class="font-serif text-md font-bold text-darkgray">Our Team is Reviewing Your Ticket</h4>
        <p class="text-xs text-gray-500 max-w-md mx-auto mt-1">We typically reply within 2 to 6 business hours. You will receive an instant notification right here once our staff reviews your request.</p>
    </div>
    @endif
</div>
@endsection
