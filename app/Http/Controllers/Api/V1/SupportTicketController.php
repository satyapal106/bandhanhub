<?php

namespace App\Http\Controllers\Api\V1;

use App\Constants\TicketStatus;
use App\Http\Controllers\Controller;
use App\Models\SupportTicket;
use App\Models\User;
use App\Models\UserNotification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class SupportTicketController extends Controller
{
    /**
     * Get User Support Tickets
     * GET /api/v1/support-tickets
     */
    public function index(Request $request): JsonResponse
    {
        /** @var User $authUser */
        $authUser = $request->user();

        $tickets = SupportTicket::where('user_id', $authUser->id)
            ->latest()
            ->paginate(15);

        return response()->json([
            'status' => true,
            'data'   => [
                'tickets'      => $tickets->items(),
                'current_page' => $tickets->currentPage(),
                'last_page'    => $tickets->lastPage(),
                'total'        => $tickets->total(),
            ],
        ]);
    }

    /**
     * Create Support Ticket
     * POST /api/v1/support-tickets
     */
    public function store(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'subject'  => 'required|string|max:255',
            'category' => 'required|in:billing,verification,technical,account,general',
            'priority' => 'required|in:low,medium,high,urgent',
            'message'  => 'required|string|max:2000',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status'  => false,
                'message' => 'Validation Error',
                'errors'  => $validator->errors(),
            ], 422);
        }

        /** @var User $authUser */
        $authUser = $request->user();

        $ticket = SupportTicket::create([
            'user_id'  => $authUser->id,
            'subject'  => $request->subject,
            'category' => $request->category,
            'priority' => $request->priority,
            'message'  => $request->message,
            'status'   => class_exists(TicketStatus::class) && defined(TicketStatus::class . '::OPEN') ? TicketStatus::OPEN : 'open',
        ]);

        // Send confirmation notification
        UserNotification::create([
            'user_id' => $authUser->id,
            'type'    => 'ticket_created',
            'title'   => 'Support Ticket Raised 🎫',
            'message' => "Your ticket #{$ticket->ticket_number} has been received. Our support team will review and reply shortly.",
            'data'    => json_encode(['ticket_id' => $ticket->id]),
        ]);

        return response()->json([
            'status'  => true,
            'message' => "Ticket #{$ticket->ticket_number} raised successfully.",
            'data'    => [
                'ticket' => $ticket,
            ],
        ], 201);
    }

    /**
     * View Support Ticket Details
     * GET /api/v1/support-tickets/{id}
     */
    public function show(Request $request, int $id): JsonResponse
    {
        /** @var User $authUser */
        $authUser = $request->user();

        $ticket = SupportTicket::where('id', $id)
            ->where('user_id', $authUser->id)
            ->first();

        if (!$ticket) {
            return response()->json([
                'status'  => false,
                'message' => 'Support ticket not found.',
            ], 404);
        }

        return response()->json([
            'status' => true,
            'data'   => [
                'ticket' => $ticket,
            ],
        ]);
    }

    /**
     * Reply to Support Ticket
     * POST /api/v1/support-tickets/{id}/reply
     */
    public function reply(Request $request, int $id): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'message' => 'required|string|max:2000',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status'  => false,
                'message' => 'Validation Error',
                'errors'  => $validator->errors(),
            ], 422);
        }

        /** @var User $authUser */
        $authUser = $request->user();

        $ticket = SupportTicket::where('id', $id)
            ->where('user_id', $authUser->id)
            ->first();

        if (!$ticket) {
            return response()->json([
                'status'  => false,
                'message' => 'Support ticket not found.',
            ], 404);
        }

        $timestamp = now()->toDateTimeString();
        $updatedMessage = $ticket->message . "\n\n--- [User Follow-up at {$timestamp}] ---\n" . trim($request->message);

        $ticket->update([
            'message' => $updatedMessage,
            'status'  => class_exists(TicketStatus::class) && defined(TicketStatus::class . '::OPEN') ? TicketStatus::OPEN : 'open',
        ]);

        return response()->json([
            'status'  => true,
            'message' => 'Reply submitted successfully.',
            'data'    => [
                'ticket' => $ticket->fresh(),
            ],
        ]);
    }

    /**
     * Close Support Ticket
     * PATCH /api/v1/support-tickets/{id}/close
     * POST /api/v1/support-tickets/{id}/close
     */
    public function close(Request $request, int $id): JsonResponse
    {
        /** @var User $authUser */
        $authUser = $request->user();

        $ticket = SupportTicket::where('id', $id)
            ->where('user_id', $authUser->id)
            ->first();

        if (!$ticket) {
            return response()->json([
                'status'  => false,
                'message' => 'Support ticket not found.',
            ], 404);
        }

        $ticket->update([
            'status'      => class_exists(TicketStatus::class) && defined(TicketStatus::class . '::CLOSED') ? TicketStatus::CLOSED : 'closed',
            'resolved_at' => now(),
        ]);

        return response()->json([
            'status'  => true,
            'message' => 'Support ticket closed successfully.',
            'data'    => [
                'ticket' => $ticket->fresh(),
            ],
        ]);
    }
}
