@extends('layouts.dashboard')

@section('title', 'Help & Support Tickets')
@section('page-title', 'Help & Support')
@section('page-subtitle', 'Track your support tickets and billing inquiries')

@section('content')
<div class="space-y-6 animate-fadeIn">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 bg-white p-5 rounded-2xl border border-gold/10 shadow-sm">
        <div>
            <h2 class="font-serif text-lg font-bold text-darkgray">Need Assistance?</h2>
            <p class="text-xs text-gray-500 mt-1">Raise a support ticket for billing issues, technical glitches, or account verification help.</p>
        </div>
        <a href="{{ route('support.tickets.create') }}"
           class="inline-flex items-center gap-2 bg-maroon text-white px-5 py-2.5 rounded-full text-sm font-semibold hover:bg-gold hover:text-darkgray transition-all shadow-md flex-shrink-0">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
            </svg>
            <span>Raise New Ticket</span>
        </a>
    </div>

    @if($tickets->isEmpty())
    <div class="bg-white rounded-2xl border border-gold/10 p-12 text-center">
        <div class="w-16 h-16 mx-auto mb-4 bg-cream rounded-full flex items-center justify-center">
            <svg class="w-8 h-8 text-gray-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M18.364 5.636l-3.536 3.536m0 5.656l3.536 3.536M9.172 9.172L5.636 5.636m3.536 9.192l-3.536 3.536M21 12a9 9 0 11-18 0 9 9 0 0118 0zm-5 0a4 4 0 11-8 0 4 4 0 018 0z"/>
            </svg>
        </div>
        <h3 class="font-serif text-lg font-bold text-darkgray mb-2">No Tickets Raised</h3>
        <p class="text-gray-500 text-sm mb-4">You haven't raised any support tickets yet.</p>
        <a href="{{ route('support.tickets.create') }}" class="inline-block bg-maroon text-white px-5 py-2.5 rounded-full text-sm font-semibold hover:bg-gold hover:text-darkgray transition-colors">Create First Ticket</a>
    </div>
    @else
    <div class="bg-white rounded-2xl border border-gold/10 overflow-hidden shadow-sm">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-cream/60 border-b border-gold/10 text-xs font-semibold text-gray-500 uppercase tracking-wider">
                        <th class="py-3.5 px-5">Ticket #</th>
                        <th class="py-3.5 px-5">Subject</th>
                        <th class="py-3.5 px-5">Category</th>
                        <th class="py-3.5 px-5">Priority</th>
                        <th class="py-3.5 px-5">Status</th>
                        <th class="py-3.5 px-5">Created</th>
                        <th class="py-3.5 px-5 text-right">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 text-sm">
                    @foreach($tickets as $ticket)
                    <tr class="hover:bg-cream/40 transition-colors">
                        <td class="py-4 px-5 font-mono text-xs font-bold text-maroon">
                            {{ $ticket->ticket_number }}
                        </td>
                        <td class="py-4 px-5 font-semibold text-darkgray">
                            {{ $ticket->subject }}
                        </td>
                        <td class="py-4 px-5 text-gray-500 capitalize">
                            {{ str_replace('_', ' ', $ticket->category) }}
                        </td>
                        <td class="py-4 px-5">
                            @php
                                $priorityBadge = match($ticket->priority) {
                                    'urgent' => 'bg-red-100 text-red-700 border-red-200',
                                    'high'   => 'bg-orange-100 text-orange-700 border-orange-200',
                                    'medium' => 'bg-blue-100 text-blue-700 border-blue-200',
                                    default  => 'bg-gray-100 text-gray-700 border-gray-200',
                                };
                            @endphp
                            <span class="inline-block px-2.5 py-0.5 rounded-full text-xs font-semibold border {{ $priorityBadge }} capitalize">
                                {{ $ticket->priority }}
                            </span>
                        </td>
                        <td class="py-4 px-5">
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
                        </td>
                        <td class="py-4 px-5 text-xs text-gray-400">
                            {{ $ticket->created_at->format('M d, Y') }}
                        </td>
                        <td class="py-4 px-5 text-right">
                            <a href="{{ route('support.tickets.show', $ticket->id) }}"
                               class="inline-flex items-center gap-1 text-xs font-bold text-maroon hover:text-gold transition-colors">
                                <span>View</span>
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                                </svg>
                            </a>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
    @endif
</div>
@endsection
