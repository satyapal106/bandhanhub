<?php

namespace App\Console\Commands;

use App\Models\WebhookEvent;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class RecoverStaleWebhooks extends Command
{
    /**
     * The name and signature of the console command.
     */
    protected $signature = 'webhooks:recover-stale';

    /**
     * The console command description.
     */
    protected $description = 'Recover stuck processing webhook events where processing lease lock has expired.';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $staleEvents = WebhookEvent::where('status', 'processing')
            ->where('locked_until', '<', now())
            ->get();

        $recovered = 0;
        foreach ($staleEvents as $event) {
            $event->update([
                'status'           => 'retryable',
                'processing_token' => null,
                'last_error'       => 'Stale processing lease lock expired (auto-recovered).',
            ]);
            $recovered++;

            Log::warning("Stale webhook event auto-recovered: {$event->event_id}");
        }

        $this->info("Recovered {$recovered} stale webhook event(s).");
        return Command::SUCCESS;
    }
}
