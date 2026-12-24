<?php

namespace App\Mail;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class ProfileViewedMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public User $profileOwner,
        public User $viewer
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "👀 {$this->viewer->name} viewed your profile - BandhanHub",
            replyTo: [
                new Address(config('mail.support_address', 'info@bandhanhub.in'), 'BandhanHub Support'),
            ],
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.profile-viewed',
            with: [
                'profileOwner' => $this->profileOwner,
                'viewer'       => $this->viewer,
            ],
        );
    }
}
