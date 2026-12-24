<?php

namespace App\Http\Controllers;

use App\Models\SupportTicket;
use App\Models\UserNotification;
use App\Constants\TicketStatus;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class SupportTicketController extends Controller
{
    public function index()
    {
        $tickets = SupportTicket::where('user_id', Auth::id())
            ->orderBy('id', 'desc')
            ->get();

        return view('support.index', compact('tickets'));
    }

    public function create()
    {
        return view('support.create');
    }

    public function store(Request $request)
    {
        $request->validate([
            'subject'  => 'required|string|max:255',
            'category' => 'required|in:billing,verification,technical,account,general',
            'priority' => 'required|in:low,medium,high,urgent',
            'message'  => 'required|string|max:2000',
        ]);

        $ticket = SupportTicket::create([
            'user_id'  => Auth::id(),
            'subject'  => $request->subject,
            'category' => $request->category,
            'priority' => $request->priority,
            'message'  => $request->message,
            'status'   => TicketStatus::OPEN,
        ]);

        // Send confirmation notification with deep link
        UserNotification::send(
            Auth::id(),
            'ticket_created',
            'Support Ticket Raised 🎫',
            "Your ticket #{$ticket->ticket_number} has been received. Our support team will review and reply shortly.",
            null,
            route('support.tickets.show', $ticket->id)
        );

        app(\App\Services\EmailNotificationService::class)->sendSupportTicketCreated(Auth::user(), $ticket);

        return redirect()->route('support.tickets.show', $ticket->id)
            ->with('success', "Ticket #{$ticket->ticket_number} raised successfully.");
    }

    public function show(int $id)
    {
        $ticket = SupportTicket::findOrFail($id);

        if ($ticket->user_id !== Auth::id()) {
            abort(403, 'Unauthorized access to this ticket.');
        }

        return view('support.show', compact('ticket'));
    }
}
