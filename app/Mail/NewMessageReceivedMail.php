<?php

namespace App\Mail;

use App\Models\User;
use App\Models\Message;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class NewMessageReceivedMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public User $recipient,
        public User $sender,
        public Message $chatMessage
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "💬 New Message from {$this->sender->name} - BandhanHub",
            replyTo: [
                new Address(config('mail.support_address', 'info@bandhanhub.in'), 'BandhanHub Support'),
            ],
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.new-message',
            with: [
                'recipient'   => $this->recipient,
                'sender'      => $this->sender,
                'chatMessage' => $this->chatMessage,
            ],
        );
    }
}
