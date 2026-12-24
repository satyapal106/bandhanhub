@extends('layouts.admin')

@section('title', 'Inspect Report #REP-' . $report->id)

@section('content')
<div class="space-y-6 max-w-6xl mx-auto">
    {{-- Top Action Bar --}}
    <div class="bg-white p-6 rounded-2xl shadow-sm border border-gray-100 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <div class="flex items-center gap-2 mb-1">
                <span class="font-mono text-xs font-bold text-gray-500 bg-gray-100 px-2.5 py-1 rounded-md">#REP-{{ $report->id }}</span>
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
            </div>
            <h1 class="font-serif text-xl font-bold text-darkgray">Profile Report Inspection</h1>
            <p class="text-xs text-gray-400 mt-0.5">Submitted on {{ $report->created_at->format('F d, Y at h:i A') }} ({{ $report->created_at->diffForHumans() }})</p>
        </div>

        <a href="{{ route('admin.complaints.index', ['tab' => 'reports']) }}"
           class="inline-flex items-center gap-1.5 px-4 py-2 bg-gray-100 rounded-xl text-xs font-semibold text-gray-600 hover:bg-gray-200 transition-colors flex-shrink-0">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
            <span>Back to All Reports</span>
        </a>
    </div>

    {{-- Reporter vs Reported User Side-by-Side --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        {{-- Left: Reporter Details --}}
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6 flex flex-col justify-between">
            <div>
                <div class="flex items-center justify-between pb-4 mb-4 border-b border-gray-100">
                    <span class="text-xs font-bold text-gray-400 uppercase tracking-wider">Reporter (Submitted By)</span>
                    <span class="text-xs font-semibold text-gray-500">ID: {{ $report->reporter?->profile_id ?? 'N/A' }}</span>
                </div>

                @if($report->reporter)
                <div class="flex items-start gap-4">
                    <img src="{{ $report->reporter->photo_url }}" alt="{{ $report->reporter->name }}"
                         class="w-16 h-16 rounded-2xl object-cover border-2 border-gold/30 flex-shrink-0">
                    <div class="min-w-0">
                        <h3 class="font-serif font-bold text-lg text-darkgray truncate">{{ $report->reporter->name }}</h3>
                        <p class="text-xs text-gray-500 mt-0.5">{{ $report->reporter->email }} • {{ $report->reporter->phone ?? 'No Phone' }}</p>
                        <p class="text-xs text-gray-400 mt-1">Status: <span class="font-semibold capitalize text-gray-700">{{ $report->reporter->status }}</span></p>
                        <a href="{{ route('admin.users.show', $report->reporter->id) }}" target="_blank"
                           class="mt-3 inline-block text-xs font-bold text-maroon hover:underline">
                            Open Reporter Profile ↗
                        </a>
                    </div>
                </div>
                @else
                <p class="text-sm text-gray-400 italic py-4">This reporter account has been deleted.</p>
                @endif
            </div>

            <div class="mt-6 pt-4 border-t border-gray-100 bg-amber-50/40 p-4 rounded-xl">
                <p class="text-xs font-bold text-darkgray uppercase tracking-wider mb-1">Reason for Reporting</p>
                <p class="text-sm font-bold text-maroon">{{ $report->reason }}</p>
                <p class="text-xs font-semibold text-gray-500 uppercase tracking-wider mt-3 mb-1">Detailed Explanation</p>
                <p class="text-sm text-gray-700 leading-relaxed font-medium whitespace-pre-line">{{ $report->details ?: 'No additional details provided by reporter.' }}</p>
            </div>
        </div>

        {{-- Right: Reported User Details & History Badge --}}
        <div class="bg-white rounded-2xl shadow-sm border border-red-200 p-6 flex flex-col justify-between relative overflow-hidden">
            <div class="absolute top-0 right-0 w-24 h-24 bg-red-50 rounded-bl-full pointer-events-none"></div>
            <div>
                <div class="flex items-center justify-between pb-4 mb-4 border-b border-gray-100 relative z-10">
                    <span class="text-xs font-bold text-red-600 uppercase tracking-wider flex items-center gap-1.5">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                        Reported Target User
                    </span>
                    <span class="text-xs font-semibold text-gray-500">ID: {{ $report->reported?->profile_id ?? 'N/A' }}</span>
                </div>

                @if($report->reported)
                <div class="flex items-start gap-4 relative z-10">
                    <img src="{{ $report->reported->photo_url }}" alt="{{ $report->reported->name }}"
                         class="w-16 h-16 rounded-2xl object-cover border-2 border-red-300 flex-shrink-0">
                    <div class="min-w-0">
                        <div class="flex items-center gap-2">
                            <h3 class="font-serif font-bold text-lg text-darkgray truncate">{{ $report->reported->name }}</h3>
                            @if($report->reported->is_fake)
                            <span class="bg-red-600 text-white text-[10px] font-bold px-1.5 py-0.5 rounded">FAKE</span>
                            @endif
                        </div>
                        <p class="text-xs text-gray-500 mt-0.5">{{ $report->reported->email }} • {{ $report->reported->phone ?? 'No Phone' }}</p>
                        <p class="text-xs text-gray-400 mt-1">Current Status: 
                            <span class="font-bold {{ $report->reported->status === 'suspended' ? 'text-red-600' : 'text-green-600' }} uppercase">
                                {{ $report->reported->status }}
                            </span>
                            • Warnings: <span class="font-bold text-amber-600">{{ $report->reported->warning_count }}</span>
                        </p>
                        <a href="{{ route('admin.users.show', $report->reported->id) }}" target="_blank"
                           class="mt-3 inline-block text-xs font-bold text-red-600 hover:underline">
                            Inspect Target User Profile ↗
                        </a>
                    </div>
                </div>

                {{-- Complaint History Breakdown --}}
                <div class="mt-5 p-4 bg-red-50/60 rounded-xl border border-red-100">
                    <p class="text-xs font-bold text-red-800 uppercase tracking-wider mb-2 flex items-center justify-between">
                        <span>Report History Breakdown</span>
                        <span class="bg-red-200 text-red-800 px-2 py-0.5 rounded-full text-[10px]">Total Reports: {{ $previousReports['total'] }}</span>
                    </p>
                    <div class="grid grid-cols-2 gap-3 text-xs">
                        <div class="bg-white p-2.5 rounded-lg border border-red-100 flex justify-between">
                            <span class="text-gray-500">Resolved Reports:</span>
                            <span class="font-bold text-green-700">{{ $previousReports['resolved'] }}</span>
                        </div>
                        <div class="bg-white p-2.5 rounded-lg border border-red-100 flex justify-between">
                            <span class="text-gray-500">Pending Reports:</span>
                            <span class="font-bold text-red-600">{{ $previousReports['pending'] }}</span>
                        </div>
                    </div>
                </div>
                @else
                <p class="text-sm text-gray-400 italic py-4">This reported target account has already been deleted or suspended.</p>
                @endif
            </div>
        </div>
    </div>

    {{-- Resolution & Disciplinary Action Form --}}
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6 sm:p-8">
        <h2 class="font-serif text-xl font-bold text-darkgray mb-2">Resolution & Disciplinary Action</h2>
        <p class="text-xs text-gray-500 mb-6">Select an enforcement action below. The appropriate warning or suspension notification will be pushed automatically to the target user.</p>

        <form action="{{ route('admin.complaints.reports.update', $report->id) }}" method="POST" class="space-y-6">
            @csrf
            @method('PUT')

            {{-- Action Selector --}}
            <div>
                <label class="block text-xs font-bold text-darkgray uppercase tracking-wider mb-3">Enforcement Action (1-Click Trigger)</label>
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
                    @foreach(\App\Constants\ReportAction::all() as $action)
                    <label class="relative flex items-start gap-3 p-4 rounded-xl border-2 cursor-pointer transition-all hover:bg-gray-50 {{ $report->action_taken === $action ? 'border-maroon bg-maroon/5 font-semibold' : 'border-gray-200' }}">
                        <input type="radio" name="action_taken" value="{{ $action }}" required {{ ($report->action_taken ?: \App\Constants\ReportAction::NONE) === $action ? 'checked' : '' }} class="mt-0.5 text-maroon focus:ring-maroon">
                        <div class="text-xs">
                            <p class="font-bold text-darkgray">{{ \App\Constants\ReportAction::labels()[$action] }}</p>
                            @if($action === \App\Constants\ReportAction::WARN)
                            <p class="text-[11px] text-amber-700 mt-0.5">Increments warning count & sends official warning alert.</p>
                            @elseif($action === \App\Constants\ReportAction::SUSPEND)
                            <p class="text-[11px] text-red-700 mt-0.5">Disables target user account immediately.</p>
                            @elseif($action === \App\Constants\ReportAction::MARK_FAKE)
                            <p class="text-[11px] text-red-700 mt-0.5">Flags target profile as FAKE and requires mandatory KYC.</p>
                            @elseif($action === \App\Constants\ReportAction::REMOVE_PHOTO)
                            <p class="text-[11px] text-orange-700 mt-0.5">Deletes primary profile picture immediately.</p>
                            @else
                            <p class="text-[11px] text-gray-500 mt-0.5">Only records reply without punishing target user.</p>
                            @endif
                        </div>
                    </label>
                    @endforeach
                </div>
                @error('action_taken') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
            </div>

            {{-- Status --}}
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-5">
                <div>
                    <label class="block text-xs font-bold text-darkgray uppercase tracking-wider mb-2">Report Status <span class="text-red-500">*</span></label>
                    <select name="status" required class="w-full px-4 py-3 rounded-xl border border-gray-200 bg-gray-50 text-sm font-semibold focus:outline-none focus:border-maroon focus:bg-white">
                        <option value="pending" {{ $report->status === 'pending' ? 'selected' : '' }}>Pending Review</option>
                        <option value="reviewed" {{ $report->status === 'reviewed' ? 'selected' : '' }}>Reviewed / Action Underway</option>
                        <option value="resolved" {{ $report->status === 'resolved' ? 'selected' : '' }}>Resolved (Closed)</option>
                    </select>
                </div>

                @if($report->resolver)
                <div class="sm:col-span-2 flex items-center gap-3 p-3 bg-green-50 rounded-xl border border-green-200 text-xs text-green-800 self-end">
                    <span class="font-bold">✓ Last Action By:</span>
                    <span>{{ $report->resolver->name }} on {{ $report->resolved_at?->format('M d, Y h:i A') ?? 'Recent' }}</span>
                </div>
                @endif
            </div>

            {{-- Admin Reply to Reporter --}}
            <div>
                <label class="block text-xs font-bold text-darkgray uppercase tracking-wider mb-2">Reply / Explanation to Reporter (Sent via In-App Notification)</label>
                <textarea name="admin_reply" rows="4" placeholder="e.g. Thank you for making BandhanHub safer. We have verified your report and issued an official warning/suspension to this user."
                          class="w-full px-4 py-3 rounded-xl border border-gray-200 bg-gray-50 text-sm font-medium focus:outline-none focus:border-maroon focus:bg-white">{{ old('admin_reply', $report->admin_reply) }}</textarea>
                <p class="text-[11px] text-gray-400 mt-1">If set to 'Resolved', this text will be sent straight to {{ $report->reporter?->name ?? 'the reporter' }}'s notification drawer.</p>
            </div>

            {{-- Internal Staff Notes --}}
            <div>
                <label class="block text-xs font-bold text-darkgray uppercase tracking-wider mb-2">Internal Staff Notes (Private — Not Visible to Users)</label>
                <textarea name="admin_notes" rows="3" placeholder="e.g. Verified cross-platform complaint. User had 2 previous warnings."
                          class="w-full px-4 py-3 rounded-xl border border-gray-200 bg-gray-50 text-sm font-medium focus:outline-none focus:border-maroon focus:bg-white">{{ old('admin_notes', $report->admin_notes) }}</textarea>
            </div>

            {{-- Submit --}}
            <div class="pt-4 border-t border-gray-100 flex items-center justify-end gap-3">
                <button type="submit" class="bg-maroon text-white px-8 py-3 rounded-xl text-sm font-bold shadow-lg hover:bg-gold hover:text-darkgray transition-all">
                    Save Resolution & Execute Action →
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
