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

class ExpressInterestAcceptedMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public User $sender,
        public User $accepter,
        public Interest $interest
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "🎉 {$this->accepter->name} Accepted Your Interest! - BandhanHub",
            replyTo: [
                new Address(config('mail.support_address', 'info@bandhanhub.in'), 'BandhanHub Support'),
            ],
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.interest-accepted',
            with: [
                'sender'   => $this->sender,
                'accepter' => $this->accepter,
                'interest' => $this->interest,
            ],
        );
    }
}
