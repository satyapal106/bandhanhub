<?php

namespace App\Mail;

use App\Models\User;
use App\Models\Subscription;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class SubscriptionSuccessMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public User $user, public Subscription $subscription)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Membership Plan Activated! - BandhanHub',
            replyTo: [
                new Address(config('mail.support_address', 'info@bandhanhub.in'), 'BandhanHub Support'),
            ],
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.subscription-success',
            with: [
                'user'         => $this->user,
                'subscription' => $this->subscription,
            ],
        );
    }
}
