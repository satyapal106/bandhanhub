<?php

namespace App\Services;

use App\Mail\RegistrationWelcomeMail;
use App\Mail\ResetPasswordMail;
use App\Mail\PasswordChangedMail;
use App\Mail\SubscriptionSuccessMail;
use App\Mail\ExpressInterestReceivedMail;
use App\Mail\ExpressInterestAcceptedMail;
use App\Mail\SupportTicketCreatedMail;
use App\Models\User;
use App\Models\Subscription;
use App\Models\Interest;
use App\Models\SupportTicket;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Log;

class EmailNotificationService
{
    /**
     * Send Welcome & Profile Details email after Registration.
     */
    public function sendWelcome(User $user): bool
    {
        if (empty($user->email)) {
            return false;
        }

        try {
            Mail::to($user->email)->send(new RegistrationWelcomeMail($user));
            Log::info("Welcome email sent to user ID: {$user->id} ({$user->email})");
            return true;
        } catch (\Throwable $e) {
            Log::error("Failed sending welcome email to user ID {$user->id}: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Send Forgot Password Reset Token link email.
     */
    public function sendResetPassword(User $user, string $token): bool
    {
        if (empty($user->email)) {
            return false;
        }

        try {
            Mail::to($user->email)->send(new ResetPasswordMail($user, $token));
            Log::info("Password reset email sent to user ID: {$user->id} ({$user->email})");
            return true;
        } catch (\Throwable $e) {
            Log::error("Failed sending password reset email to user ID {$user->id}: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Send Password Changed Security Alert email.
     */
    public function sendPasswordChanged(User $user): bool
    {
        if (empty($user->email)) {
            return false;
        }

        try {
            Mail::to($user->email)->send(new PasswordChangedMail($user));
            Log::info("Password changed alert sent to user ID: {$user->id} ({$user->email})");
            return true;
        } catch (\Throwable $e) {
            Log::error("Failed sending password changed email to user ID {$user->id}: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Send Subscription Payment Success & Invoice receipt email.
     */
    public function sendSubscriptionSuccess(User $user, Subscription $subscription): bool
    {
        if (empty($user->email)) {
            return false;
        }

        try {
            Mail::to($user->email)->send(new SubscriptionSuccessMail($user, $subscription));
            Log::info("Subscription success email sent to user ID: {$user->id} ({$user->email})");
            return true;
        } catch (\Throwable $e) {
            Log::error("Failed sending subscription email to user ID {$user->id}: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Send Express Interest proposal received notification email.
     */
    public function sendInterestReceived(User $receiver, User $sender, Interest $interest): bool
    {
        if (empty($receiver->email)) {
            return false;
        }

        try {
            Mail::to($receiver->email)->send(new ExpressInterestReceivedMail($receiver, $sender, $interest));
            Log::info("Interest received email sent to user ID: {$receiver->id} from sender ID: {$sender->id}");
            return true;
        } catch (\Throwable $e) {
            Log::error("Failed sending interest received email to user ID {$receiver->id}: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Send Express Interest accepted notification email.
     */
    public function sendInterestAccepted(User $sender, User $accepter, Interest $interest): bool
    {
        if (empty($sender->email)) {
            return false;
        }

        try {
            Mail::to($sender->email)->send(new ExpressInterestAcceptedMail($sender, $accepter, $interest));
            Log::info("Interest accepted email sent to user ID: {$sender->id} accepted by: {$accepter->id}");
            return true;
        } catch (\Throwable $e) {
            Log::error("Failed sending interest accepted email to user ID {$sender->id}: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Send Support Ticket Created confirmation email.
     */
    public function sendSupportTicketCreated(User $user, SupportTicket $ticket): bool
    {
        if (empty($user->email)) {
            return false;
        }

        try {
            Mail::to($user->email)->send(new SupportTicketCreatedMail($user, $ticket));
            Log::info("Support ticket created email sent to user ID: {$user->id} for ticket #{$ticket->ticket_number}");
            return true;
        } catch (\Throwable $e) {
            Log::error("Failed sending support ticket email to user ID {$user->id}: " . $e->getMessage());
            return false;
        }
    }
}
