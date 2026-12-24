@extends('layouts.admin')

@section('title', 'Complaints & Helpdesk Center')

@section('content')
<div class="space-y-6">
    {{-- Page Header --}}
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 bg-white p-6 rounded-2xl shadow-sm border border-gray-100">
        <div>
            <h1 class="font-serif text-2xl font-bold text-darkgray flex items-center gap-2">
                <span>Complaints & Helpdesk Center</span>
                <span class="text-xs bg-maroon/10 text-maroon px-2.5 py-0.5 rounded-full font-sans font-semibold">Enterprise v2</span>
            </h1>
            <p class="text-sm text-gray-500 mt-1">Manage profile harassment reports, enforce disciplinary actions, and resolve user support tickets.</p>
        </div>
    </div>

    {{-- KPI Summary Cards --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white p-5 rounded-2xl shadow-sm border border-gray-100 flex items-center gap-4">
            <div class="w-12 h-12 rounded-xl bg-red-100 text-red-600 flex items-center justify-center flex-shrink-0">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
            </div>
            <div>
                <p class="text-xs font-semibold text-gray-400 uppercase tracking-wider">Pending Reports</p>
                <h3 class="text-2xl font-bold text-darkgray mt-0.5">{{ number_format($openReportsCount) }}</h3>
            </div>
        </div>

        <div class="bg-white p-5 rounded-2xl shadow-sm border border-gray-100 flex items-center gap-4">
            <div class="w-12 h-12 rounded-xl bg-amber-100 text-amber-600 flex items-center justify-center flex-shrink-0">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 5.636l-3.536 3.536m0 5.656l3.536 3.536M9.172 9.172L5.636 5.636m3.536 9.192l-3.536 3.536M21 12a9 9 0 11-18 0 9 9 0 0118 0zm-5 0a4 4 0 11-8 0 4 4 0 018 0z"/></svg>
            </div>
            <div>
                <p class="text-xs font-semibold text-gray-400 uppercase tracking-wider">Open Support Tickets</p>
                <h3 class="text-2xl font-bold text-darkgray mt-0.5">{{ number_format($openTicketsCount) }}</h3>
            </div>
        </div>

        <div class="bg-white p-5 rounded-2xl shadow-sm border border-gray-100 flex items-center gap-4">
            <div class="w-12 h-12 rounded-xl bg-orange-100 text-orange-600 flex items-center justify-center flex-shrink-0">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
            </div>
            <div>
                <p class="text-xs font-semibold text-gray-400 uppercase tracking-wider">Urgent Tickets</p>
                <h3 class="text-2xl font-bold text-orange-600 mt-0.5">{{ number_format($urgentTicketsCount) }}</h3>
            </div>
        </div>

        <div class="bg-white p-5 rounded-2xl shadow-sm border border-gray-100 flex items-center gap-4">
            <div class="w-12 h-12 rounded-xl bg-green-100 text-green-600 flex items-center justify-center flex-shrink-0">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            </div>
            <div>
                <p class="text-xs font-semibold text-gray-400 uppercase tracking-wider">Resolved Today</p>
                <h3 class="text-2xl font-bold text-green-700 mt-0.5">{{ number_format($resolvedTodayCount) }}</h3>
            </div>
        </div>
    </div>

    {{-- Tabs & Filters Bar --}}
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
        <div class="border-b border-gray-100 px-6 py-4 flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div class="flex items-center gap-2">
                <a href="{{ route('admin.complaints.index', ['tab' => 'reports']) }}"
                   class="px-5 py-2.5 rounded-xl text-sm font-bold transition-all {{ $tab === 'reports' ? 'bg-maroon text-white shadow-md' : 'bg-gray-100 text-gray-600 hover:bg-gray-200' }}">
                    Profile Harassment Reports
                    @if($openReportsCount > 0)
                    <span class="ml-1.5 px-2 py-0.5 text-xs rounded-full {{ $tab === 'reports' ? 'bg-white/20 text-white' : 'bg-red-500 text-white' }}">{{ $openReportsCount }}</span>
                    @endif
                </a>
                <a href="{{ route('admin.complaints.index', ['tab' => 'tickets']) }}"
                   class="px-5 py-2.5 rounded-xl text-sm font-bold transition-all {{ $tab === 'tickets' ? 'bg-maroon text-white shadow-md' : 'bg-gray-100 text-gray-600 hover:bg-gray-200' }}">
                    Support Tickets
                    @if($openTicketsCount > 0)
                    <span class="ml-1.5 px-2 py-0.5 text-xs rounded-full {{ $tab === 'tickets' ? 'bg-white/20 text-white' : 'bg-amber-500 text-white' }}">{{ $openTicketsCount }}</span>
                    @endif
                </a>
            </div>

            {{-- Filters --}}
            <form method="GET" action="{{ route('admin.complaints.index') }}" class="flex flex-wrap items-center gap-2.5">
                <input type="hidden" name="tab" value="{{ $tab }}">
                
                @if($tab === 'reports')
                <select name="status" onchange="this.form.submit()" class="px-3.5 py-2 rounded-xl border border-gray-200 text-xs font-semibold text-gray-700 focus:outline-none focus:border-maroon">
                    <option value="">All Statuses</option>
                    <option value="pending" {{ request('status') === 'pending' ? 'selected' : '' }}>Pending Review</option>
                    <option value="reviewed" {{ request('status') === 'reviewed' ? 'selected' : '' }}>Reviewed / Warned</option>
                    <option value="resolved" {{ request('status') === 'resolved' ? 'selected' : '' }}>Resolved</option>
                </select>
                @else
                <select name="status" onchange="this.form.submit()" class="px-3.5 py-2 rounded-xl border border-gray-200 text-xs font-semibold text-gray-700 focus:outline-none focus:border-maroon">
                    <option value="">All Statuses</option>
                    <option value="open" {{ request('status') === 'open' ? 'selected' : '' }}>Open</option>
                    <option value="in_progress" {{ request('status') === 'in_progress' ? 'selected' : '' }}>In Progress</option>
                    <option value="resolved" {{ request('status') === 'resolved' ? 'selected' : '' }}>Resolved</option>
                    <option value="closed" {{ request('status') === 'closed' ? 'selected' : '' }}>Closed</option>
                </select>

                <select name="priority" onchange="this.form.submit()" class="px-3.5 py-2 rounded-xl border border-gray-200 text-xs font-semibold text-gray-700 focus:outline-none focus:border-maroon">
                    <option value="">All Priorities</option>
                    <option value="urgent" {{ request('priority') === 'urgent' ? 'selected' : '' }}>Urgent</option>
                    <option value="high" {{ request('priority') === 'high' ? 'selected' : '' }}>High</option>
                    <option value="medium" {{ request('priority') === 'medium' ? 'selected' : '' }}>Medium</option>
                    <option value="low" {{ request('priority') === 'low' ? 'selected' : '' }}>Low</option>
                </select>
                @endif

                @if(request()->hasAny(['status', 'priority', 'category']))
                <a href="{{ route('admin.complaints.index', ['tab' => $tab]) }}" class="px-3 py-2 text-xs font-bold text-red-600 hover:underline">Clear</a>
                @endif
            </form>
        </div>

        {{-- Table Section --}}
        <div class="overflow-x-auto">
            @if($tab === 'reports')
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-gray-50/80 border-b border-gray-100 text-xs font-bold text-gray-500 uppercase tracking-wider">
                        <th class="py-3.5 px-6">Report ID</th>
                        <th class="py-3.5 px-6">Reporter</th>
                        <th class="py-3.5 px-6">Reported User</th>
                        <th class="py-3.5 px-6">Reason</th>
                        <th class="py-3.5 px-6">Status</th>
                        <th class="py-3.5 px-6">Action Taken</th>
                        <th class="py-3.5 px-6">Date</th>
                        <th class="py-3.5 px-6 text-right">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 text-sm">
                    @forelse($reports as $report)
                    <tr class="hover:bg-amber-50/30 transition-colors">
                        <td class="py-4 px-6 font-mono text-xs font-bold text-gray-500">#REP-{{ $report->id }}</td>
                        <td class="py-4 px-6 font-medium text-darkgray">
                            @if($report->reporter)
                            <a href="{{ route('admin.users.show', $report->reporter_id) }}" class="hover:text-maroon underline">
                                {{ $report->reporter->name }}
                            </a>
                            <p class="text-xs text-gray-400">{{ $report->reporter->profile_id }}</p>
                            @else
                            <span class="text-gray-400">System/Deleted</span>
                            @endif
                        </td>
                        <td class="py-4 px-6 font-semibold text-darkgray">
                            @if($report->reported)
                            <div class="flex items-center gap-2">
                                <a href="{{ route('admin.users.show', $report->reported_id) }}" class="hover:text-maroon underline">
                                    {{ $report->reported->name }}
                                </a>
                                @if($report->reported->warning_count > 0)
                                <span class="bg-amber-100 text-amber-800 text-[10px] font-bold px-1.5 py-0.5 rounded-full" title="Total warnings">
                                    ⚠️ {{ $report->reported->warning_count }}
                                </span>
                                @endif
                                @if($report->reported->is_fake)
                                <span class="bg-red-100 text-red-700 text-[10px] font-bold px-1.5 py-0.5 rounded-full">FAKE</span>
                                @endif
                            </div>
                            <p class="text-xs text-gray-400">{{ $report->reported->profile_id }}</p>
                            @else
                            <span class="text-gray-400">Deleted User</span>
                            @endif
                        </td>
                        <td class="py-4 px-6 font-medium text-maroon">
                            {{ $report->reason }}
                        </td>
                        <td class="py-4 px-6">
                            @php
                                $badge = match($report->status) {
                                    'pending'  => 'bg-red-100 text-red-700 border-red-200',
                                    'reviewed' => 'bg-amber-100 text-amber-800 border-amber-200',
                                    'resolved' => 'bg-green-100 text-green-800 border-green-200',
                                    default    => 'bg-gray-100 text-gray-600 border-gray-200',
                                };
                            @endphp
                            <span class="inline-block px-2.5 py-0.5 rounded-full text-xs font-bold border {{ $badge }} uppercase">
                                {{ $report->status }}
                            </span>
                        </td>
                        <td class="py-4 px-6 text-xs font-semibold text-gray-600">
                            {{ \App\Constants\ReportAction::labels()[$report->action_taken] ?? ($report->action_taken ?: 'None yet') }}
                        </td>
                        <td class="py-4 px-6 text-xs text-gray-400">
                            {{ $report->created_at->format('M d, Y h:i A') }}
                        </td>
                        <td class="py-4 px-6 text-right">
                            <a href="{{ route('admin.complaints.reports.show', $report->id) }}"
                               class="bg-maroon/10 text-maroon hover:bg-maroon hover:text-white px-3.5 py-1.5 rounded-xl text-xs font-bold transition-all inline-block">
                                Inspect & Action →
                            </a>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="8" class="text-center py-12 text-gray-400">No profile reports found matching filters.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
            <div class="p-4 border-t border-gray-100">{{ $reports->links() }}</div>
            @else
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-gray-50/80 border-b border-gray-100 text-xs font-bold text-gray-500 uppercase tracking-wider">
                        <th class="py-3.5 px-6">Ticket #</th>
                        <th class="py-3.5 px-6">User</th>
                        <th class="py-3.5 px-6">Subject</th>
                        <th class="py-3.5 px-6">Category</th>
                        <th class="py-3.5 px-6">Priority</th>
                        <th class="py-3.5 px-6">Status</th>
                        <th class="py-3.5 px-6">Created</th>
                        <th class="py-3.5 px-6 text-right">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 text-sm">
                    @forelse($tickets as $ticket)
                    <tr class="hover:bg-amber-50/30 transition-colors">
                        <td class="py-4 px-6 font-mono text-xs font-bold text-maroon">{{ $ticket->ticket_number }}</td>
                        <td class="py-4 px-6 font-medium text-darkgray">
                            @if($ticket->user)
                            <a href="{{ route('admin.users.show', $ticket->user_id) }}" class="hover:text-maroon underline">
                                {{ $ticket->user->name }}
                            </a>
                            <p class="text-xs text-gray-400">{{ $ticket->user->profile_id }}</p>
                            @else
                            <span class="text-gray-400">Deleted User</span>
                            @endif
                        </td>
                        <td class="py-4 px-6 font-semibold text-darkgray max-w-xs truncate">{{ $ticket->subject }}</td>
                        <td class="py-4 px-6 text-xs font-semibold text-gray-500 capitalize">{{ str_replace('_', ' ', $ticket->category) }}</td>
                        <td class="py-4 px-6">
                            @php
                                $priorityBadge = match($ticket->priority) {
                                    'urgent' => 'bg-red-100 text-red-700 border-red-200',
                                    'high'   => 'bg-orange-100 text-orange-700 border-orange-200',
                                    'medium' => 'bg-blue-100 text-blue-700 border-blue-200',
                                    default  => 'bg-gray-100 text-gray-700 border-gray-200',
                                };
                            @endphp
                            <span class="inline-block px-2.5 py-0.5 rounded-full text-xs font-bold border {{ $priorityBadge }} uppercase">
                                {{ $ticket->priority }}
                            </span>
                        </td>
                        <td class="py-4 px-6">
                            @php
                                $statusBadge = match($ticket->status) {
                                    'open'        => 'bg-amber-100 text-amber-800 border-amber-200',
                                    'in_progress' => 'bg-indigo-100 text-indigo-800 border-indigo-200',
                                    'resolved'    => 'bg-green-100 text-green-800 border-green-200',
                                    'closed'      => 'bg-gray-100 text-gray-600 border-gray-200',
                                    default       => 'bg-gray-100 text-gray-600 border-gray-200',
                                };
                            @endphp
                            <span class="inline-block px-2.5 py-0.5 rounded-full text-xs font-bold border {{ $statusBadge }}">
                                {{ \App\Constants\TicketStatus::labels()[$ticket->status] ?? ucfirst(str_replace('_', ' ', $ticket->status)) }}
                            </span>
                        </td>
                        <td class="py-4 px-6 text-xs text-gray-400">{{ $ticket->created_at->format('M d, Y h:i A') }}</td>
                        <td class="py-4 px-6 text-right">
                            <a href="{{ route('admin.complaints.tickets.show', $ticket->id) }}"
                               class="bg-maroon/10 text-maroon hover:bg-maroon hover:text-white px-3.5 py-1.5 rounded-xl text-xs font-bold transition-all inline-block">
                                Resolve →
                            </a>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="8" class="text-center py-12 text-gray-400">No support tickets found matching filters.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
            <div class="p-4 border-t border-gray-100">{{ $tickets->links() }}</div>
            @endif
        </div>
    </div>
</div>
@endsection
