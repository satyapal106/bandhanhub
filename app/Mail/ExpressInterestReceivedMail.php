<?php

namespace App\Mail;

use App\Models\User;
use App\Models\Interest;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class ExpressInterestReceivedMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public User $receiver,
        public User $sender,
        public Interest $interest
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "New Express Interest from {$this->sender->name} - BandhanHub",
            replyTo: [
                new Address(config('mail.support_address', 'info@bandhanhub.in'), 'BandhanHub Support'),
            ],
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.interest-received',
            with: [
                'receiver' => $this->receiver,
                'sender'   => $this->sender,
                'interest' => $this->interest,
            ],
        );
    }
}
