<?php

namespace App\Console\Commands;

use App\Models\Subscription;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class ExpireSubscriptions extends Command
{
    /**
     * The name and signature of the console command.
     */
    protected $signature = 'subscriptions:expire';

    /**
     * The console command description.
     */
    protected $description = 'Expire active subscriptions past their expires_at date and revoke premium entitlements.';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $expiredSubs = Subscription::where('status', 'active')
            ->where('expires_at', '<', now())
            ->get();

        $count = 0;
        foreach ($expiredSubs as $sub) {
            $sub->update(['status' => 'expired']);

            $hasActiveOther = Subscription::where('user_id', $sub->user_id)
                ->where('status', 'active')
                ->exists();

            if (!$hasActiveOther) {
                $user = User::find($sub->user_id);
                $user?->profile?->update([
                    'is_premium'      => false,
                    'membership_type' => null,
                ]);
            }
            $count++;
            Log::info("Expired subscription ID #{$sub->id} for User ID #{$sub->user_id}");
        }

        $this->info("Expired {$count} subscription(s).");
        return Command::SUCCESS;
    }
}
