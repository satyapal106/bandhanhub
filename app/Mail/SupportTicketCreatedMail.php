<?php

namespace App\Mail;

use App\Models\User;
use App\Models\SupportTicket;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class SupportTicketCreatedMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public User $user, public SupportTicket $ticket)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "Support Ticket #{$this->ticket->ticket_number} Received - BandhanHub",
            replyTo: [
                new Address(config('mail.support_address', 'info@bandhanhub.in'), 'BandhanHub Support'),
            ],
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.ticket-created',
            with: [
                'user'   => $this->user,
                'ticket' => $this->ticket,
            ],
        );
    }
}
