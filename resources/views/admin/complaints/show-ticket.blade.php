@extends('layouts.admin')

@section('title', 'Resolve Ticket #' . $ticket->ticket_number)

@section('content')
<div class="space-y-6 max-w-5xl mx-auto">
    {{-- Top Bar --}}
    <div class="bg-white p-6 rounded-2xl shadow-sm border border-gray-100 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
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
                <span class="inline-block px-2.5 py-0.5 rounded-full text-xs font-bold border {{ $statusBadge }} uppercase">
                    {{ \App\Constants\TicketStatus::labels()[$ticket->status] ?? ucfirst(str_replace('_', ' ', $ticket->status)) }}
                </span>
            </div>
            <h1 class="font-serif text-xl font-bold text-darkgray">{{ $ticket->subject }}</h1>
            <p class="text-xs text-gray-400 mt-0.5">
                Category: <span class="font-semibold text-gray-600 capitalize">{{ str_replace('_', ' ', $ticket->category) }}</span> • 
                Priority: <span class="font-semibold text-gray-600 capitalize">{{ $ticket->priority }}</span> • 
                Created on {{ $ticket->created_at->format('F d, Y at h:i A') }}
            </p>
        </div>

        <a href="{{ route('admin.complaints.index', ['tab' => 'tickets']) }}"
           class="inline-flex items-center gap-1.5 px-4 py-2 bg-gray-100 rounded-xl text-xs font-semibold text-gray-600 hover:bg-gray-200 transition-colors flex-shrink-0">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
            <span>Back to All Tickets</span>
        </a>
    </div>

    {{-- User Profile & Subscription Context Card --}}
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6">
        <h3 class="text-xs font-bold text-gray-400 uppercase tracking-wider mb-4">Ticket Owner & Account Overview</h3>
        @if($ticket->user)
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div class="flex items-center gap-4">
                <img src="{{ $ticket->user->photo_url }}" alt="{{ $ticket->user->name }}" class="w-14 h-14 rounded-2xl object-cover border-2 border-gold/30 flex-shrink-0">
                <div>
                    <h4 class="font-serif font-bold text-lg text-darkgray">{{ $ticket->user->name }}</h4>
                    <p class="text-xs text-gray-500">{{ $ticket->user->email }} • {{ $ticket->user->phone ?? 'No Phone' }}</p>
                    <p class="text-xs text-gray-400 mt-0.5">Profile ID: <span class="font-semibold text-darkgray">{{ $ticket->user->profile_id }}</span> • Account Status: <span class="font-bold uppercase {{ $ticket->user->status === 'suspended' ? 'text-red-600' : 'text-green-600' }}">{{ $ticket->user->status }}</span></p>
                </div>
            </div>

            <div class="flex items-center gap-3">
                <div class="p-3 bg-amber-50 rounded-xl border border-amber-100 text-right">
                    <p class="text-[10px] font-bold text-amber-800 uppercase tracking-wider">Active Subscription</p>
                    <p class="text-xs font-bold text-darkgray">
                        {{ $ticket->user->subscription ? ucfirst($ticket->user->subscription->plan) . ' Plan' : 'Free / No Active Plan' }}
                    </p>
                </div>
                <a href="{{ route('admin.users.show', $ticket->user_id) }}" target="_blank"
                   class="px-4 py-2 bg-maroon/10 text-maroon rounded-xl text-xs font-bold hover:bg-maroon hover:text-white transition-all">
                    Open User Details ↗
                </a>
            </div>
        </div>
        @else
        <p class="text-sm text-gray-400 italic">This user account has been deleted.</p>
        @endif
    </div>

    {{-- User's Ticket Message Box --}}
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
        <div class="bg-gray-50 border-b border-gray-100 px-6 py-3.5 flex items-center justify-between">
            <span class="text-xs font-bold text-gray-600 uppercase tracking-wider">Original Complaint / Inquiry Message</span>
            <span class="text-xs text-gray-400">{{ $ticket->created_at->diffForHumans() }}</span>
        </div>
        <div class="p-6 text-sm text-gray-800 font-medium leading-relaxed whitespace-pre-line">
            {{ $ticket->message }}
        </div>
    </div>

    {{-- Resolution & Reply Form --}}
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6 sm:p-8">
        <h2 class="font-serif text-xl font-bold text-darkgray mb-2">Resolution & Official Reply</h2>
        <p class="text-xs text-gray-500 mb-6">Updating the ticket or sending a reply will automatically push an in-app notification with a deep link right to {{ $ticket->user?->name ?? 'the user' }}'s dashboard.</p>

        <form action="{{ route('admin.complaints.tickets.update', $ticket->id) }}" method="POST" class="space-y-6">
            @csrf
            @method('PUT')

            {{-- Controlled Status Transitions --}}
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                <div>
                    <label class="block text-xs font-bold text-darkgray uppercase tracking-wider mb-2">Update Ticket Status <span class="text-red-500">*</span></label>
                    <select name="status" required class="w-full px-4 py-3 rounded-xl border border-gray-200 bg-gray-50 text-sm font-semibold focus:outline-none focus:border-maroon focus:bg-white">
                        @foreach(\App\Constants\TicketStatus::validTransitions($ticket->status) as $validStatus)
                        <option value="{{ $validStatus }}" {{ $ticket->status === $validStatus ? 'selected' : '' }}>
                            {{ \App\Constants\TicketStatus::labels()[$validStatus] }}
                        </option>
                        @endforeach
                    </select>
                    <p class="text-[11px] text-gray-400 mt-1">Transitions controlled per enterprise workflow rules.</p>
                </div>

                @if($ticket->resolver)
                <div class="flex items-center gap-3 p-3.5 bg-green-50 rounded-xl border border-green-200 text-xs text-green-800 self-start mt-auto">
                    <span class="font-bold">✓ Last Handled By:</span>
                    <span>{{ $ticket->resolver->name }} on {{ $ticket->resolved_at?->format('M d, Y h:i A') ?? 'Recent' }}</span>
                </div>
                @endif
            </div>

            {{-- Admin Reply to User --}}
            <div>
                <label class="block text-xs font-bold text-darkgray uppercase tracking-wider mb-2">Official Reply to User (Pushed via In-App Notification)</label>
                <textarea name="admin_reply" rows="5" placeholder="e.g. Hello, we have verified your payment transaction and extended your Gold Plan validity by 30 days. Thank you for reaching out!"
                          class="w-full px-4 py-3 rounded-xl border border-gray-200 bg-gray-50 text-sm font-medium focus:outline-none focus:border-maroon focus:bg-white">{{ old('admin_reply', $ticket->admin_reply) }}</textarea>
            </div>

            {{-- Internal Staff Notes --}}
            <div>
                <label class="block text-xs font-bold text-darkgray uppercase tracking-wider mb-2">Internal Staff Notes (Private — Not Visible to User)</label>
                <textarea name="admin_notes" rows="3" placeholder="e.g. Verified with Stripe gateway ID #TX_9812. Customer was double charged."
                          class="w-full px-4 py-3 rounded-xl border border-gray-200 bg-gray-50 text-sm font-medium focus:outline-none focus:border-maroon focus:bg-white">{{ old('admin_notes', $ticket->admin_notes) }}</textarea>
            </div>

            {{-- Submit --}}
            <div class="pt-4 border-t border-gray-100 flex items-center justify-end gap-3">
                <button type="submit" class="bg-maroon text-white px-8 py-3 rounded-xl text-sm font-bold shadow-lg hover:bg-gold hover:text-darkgray transition-all">
                    Save Resolution & Notify User →
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
