<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\UserReport;
use App\Models\SupportTicket;
use App\Models\UserNotification;
use App\Models\User;
use App\Constants\ReportAction;
use App\Constants\TicketStatus;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AdminComplaintController extends Controller
{
    public function index(Request $request)
    {
        $tab = $request->get('tab', 'reports');

        $openReportsCount = UserReport::where('status', 'pending')->count();
        $openTicketsCount = SupportTicket::whereIn('status', ['open', 'in_progress'])->count();
        $urgentTicketsCount = SupportTicket::where('priority', 'urgent')
            ->whereIn('status', ['open', 'in_progress'])
            ->count();
        $resolvedTodayCount = UserReport::whereDate('resolved_at', today())->count() 
            + SupportTicket::whereDate('resolved_at', today())->count();

        $reports = null;
        $tickets = null;

        if ($tab === 'reports') {
            $query = UserReport::with(['reporter', 'reported', 'resolver']);
            if ($request->filled('status')) {
                $query->where('status', $request->status);
            }
            $reports = $query->orderBy('id', 'desc')->paginate(15)->withQueryString();
        } else {
            $query = SupportTicket::with(['user', 'resolver']);
            if ($request->filled('status')) {
                $query->where('status', $request->status);
            }
            if ($request->filled('category')) {
                $query->where('category', $request->category);
            }
            if ($request->filled('priority')) {
                $query->where('priority', $request->priority);
            }
            $tickets = $query->orderBy('id', 'desc')->paginate(15)->withQueryString();
        }

        return view('admin.complaints.index', compact(
            'tab',
            'openReportsCount',
            'openTicketsCount',
            'urgentTicketsCount',
            'resolvedTodayCount',
            'reports',
            'tickets'
        ));
    }

    public function showReport(int $id)
    {
        $report = UserReport::with(['reporter.profile', 'reported.profile', 'reported.primaryPhoto', 'resolver'])->findOrFail($id);
        $previousReports = UserReport::previousReportsCount($report->reported_id);

        return view('admin.complaints.show-report', compact('report', 'previousReports'));
    }

    public function updateReport(Request $request, int $id)
    {
        $request->validate([
            'status'       => 'required|in:pending,reviewed,resolved',
            'admin_reply'  => 'nullable|string|max:2000',
            'admin_notes'  => 'nullable|string|max:2000',
            'action_taken' => 'required|in:none,warn,suspend,mark_fake,remove_photo',
        ]);

        $report = UserReport::with(['reporter', 'reported'])->findOrFail($id);

        $report->status       = $request->status;
        $report->admin_reply  = $request->admin_reply;
        $report->admin_notes  = $request->admin_notes;
        $report->action_taken = $request->action_taken;

        if ($request->status === 'resolved' && !$report->resolved_at) {
            $report->resolved_by = Auth::id();
            $report->resolved_at = now();
        } elseif ($request->status !== 'pending' && !$report->resolved_by) {
            $report->resolved_by = Auth::id();
        }

        $report->save();

        // 1-Click Disciplinary Action execution
        $reportedUser = $report->reported;
        if ($reportedUser && $request->action_taken !== ReportAction::NONE) {
            switch ($request->action_taken) {
                case ReportAction::WARN:
                    $reportedUser->increment('warning_count');
                    $freshCount = $reportedUser->fresh()->warning_count;
                    UserNotification::send(
                        $reportedUser->id,
                        'profile_warning',
                        '⚠️ Official Profile Warning (#'. $freshCount .')',
                        "Our moderation team reviewed a complaint regarding your profile. Please ensure all your details and photos adhere to BandhanHub guidelines. Note: Repeated warnings may result in account suspension.",
                        null,
                        route('profile.edit')
                    );
                    break;

                case ReportAction::SUSPEND:
                    $reportedUser->update(['status' => 'suspended', 'is_active' => false]);
                    UserNotification::send(
                        $reportedUser->id,
                        'account_suspended',
                        'Account Suspended 🚫',
                        "Your BandhanHub account has been suspended due to community guideline violations following a profile review.",
                        null,
                        null
                    );
                    break;

                case ReportAction::MARK_FAKE:
                    $reportedUser->update([
                        'is_fake' => true,
                        'fake_marked_at' => now(),
                        'fake_reason' => $report->reason . ': ' . ($request->admin_notes ?? 'Reported by user')
                    ]);
                    UserNotification::send(
                        $reportedUser->id,
                        'profile_flagged',
                        'Profile Flagged as Unverified/Fake ⚠️',
                        "Your profile has been flagged during review. Please update your profile information.",
                        null,
                        route('profile.edit')
                    );
                    break;

                case ReportAction::REMOVE_PHOTO:
                    if ($reportedUser->primaryPhoto) {
                        $reportedUser->primaryPhoto->delete();
                    }
                    UserNotification::send(
                        $reportedUser->id,
                        'photo_removed',
                        'Profile Photo Removed 🖼️',
                        "Your primary profile photo was removed by moderation for not meeting quality or guideline standards. Please upload a clear photo.",
                        null,
                        route('profile.photos')
                    );
                    break;
            }
        }

        // Notify Reporter of action taken
        if ($report->reporter && $request->status === 'resolved') {
            UserNotification::send(
                $report->reporter_id,
                'report_reviewed',
                'Profile Report Reviewed ✅',
                "We have reviewed your report against {$report->reported->name}. " . ($request->admin_reply ?: 'Appropriate action has been taken to keep BandhanHub safe.'),
                null,
                null
            );
        }

        if (function_exists('activity')) {
            activity()
                ->performedOn($report)
                ->causedBy(Auth::user())
                ->log("Admin updated report #{$report->id} with action: {$request->action_taken}");
        }

        return redirect()->route('admin.complaints.reports.show', $report->id)
            ->with('success', 'Report resolution saved and action (' . (ReportAction::labels()[$request->action_taken] ?? $request->action_taken) . ') applied successfully.');
    }

    public function showTicket(int $id)
    {
        $ticket = SupportTicket::with(['user.profile', 'user.subscription', 'resolver'])->findOrFail($id);

        return view('admin.complaints.show-ticket', compact('ticket'));
    }

    public function updateTicket(Request $request, int $id)
    {
        $request->validate([
            'status'      => 'required|in:open,in_progress,resolved,closed',
            'admin_reply' => 'nullable|string|max:4000',
            'admin_notes' => 'nullable|string|max:4000',
        ]);

        $ticket = SupportTicket::with('user')->findOrFail($id);

        $ticket->status      = $request->status;
        $ticket->admin_reply = $request->admin_reply;
        $ticket->admin_notes = $request->admin_notes;

        if (in_array($request->status, [TicketStatus::RESOLVED, TicketStatus::CLOSED]) && !$ticket->resolved_at) {
            $ticket->resolved_by = Auth::id();
            $ticket->resolved_at = now();
        } elseif ($request->status !== TicketStatus::OPEN && !$ticket->resolved_by) {
            $ticket->resolved_by = Auth::id();
        }

        $ticket->save();

        // Notify Ticket Creator with deep link
        if ($ticket->user) {
            $statusLabel = TicketStatus::labels()[$ticket->status] ?? ucfirst(str_replace('_', ' ', $ticket->status));
            UserNotification::send(
                $ticket->user_id,
                'ticket_updated',
                "Support Ticket #{$ticket->ticket_number} Updated 🎫",
                "Your ticket status is now: {$statusLabel}. " . ($request->admin_reply ? "New reply received from official support." : ""),
                null,
                route('support.tickets.show', $ticket->id)
            );
        }

        if (function_exists('activity')) {
            activity()
                ->performedOn($ticket)
                ->causedBy(Auth::user())
                ->log("Admin updated support ticket #{$ticket->ticket_number} to status: {$request->status}");
        }

        return redirect()->route('admin.complaints.tickets.show', $ticket->id)
            ->with('success', "Ticket #{$ticket->ticket_number} resolution updated successfully.");
    }
}
