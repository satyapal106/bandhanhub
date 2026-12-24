<?php

namespace App\Console\Commands;

use App\Models\Subscription;
use App\Models\SubscriptionPayment;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class BackfillAmountPaise extends Command
{
    /**
     * The name and signature of the console command.
     */
    protected $signature = 'subscriptions:backfill-amount-paise';

    /**
     * The console command description.
     */
    protected $description = 'Decimal-safe backfill of amount_paise for subscriptions and subscription_payments.';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $this->info("Starting subscriptions & payments amount_paise backfill...");

        $subTotal = 0;
        $subConverted = 0;
        $subNull = 0;
        $subInvalid = 0;

        Subscription::whereNull('amount_paise')->chunkById(100, function ($subscriptions) use (&$subTotal, &$subConverted, &$subNull, &$subInvalid) {
            foreach ($subscriptions as $sub) {
                $subTotal++;
                $val = $sub->amount;
                if ($val === null) {
                    $subNull++;
                    continue;
                }
                $paise = (int) round(((float) $val) * 100);
                if ($paise < 0) {
                    $subInvalid++;
                    continue;
                }
                $sub->update(['amount_paise' => $paise]);
                $subConverted++;
            }
        });

        $payTotal = 0;
        $payConverted = 0;
        $payNull = 0;
        $payInvalid = 0;

        SubscriptionPayment::whereNull('amount_paise')->chunkById(100, function ($payments) use (&$payTotal, &$payConverted, &$payNull, &$payInvalid) {
            foreach ($payments as $pay) {
                $payTotal++;
                $val = $pay->price_paid ?? $pay->grand_total;
                if ($val === null) {
                    $payNull++;
                    continue;
                }
                $paise = (int) round(((float) $val) * 100);
                if ($paise < 0) {
                    $payInvalid++;
                    continue;
                }
                $pay->update(['amount_paise' => $paise]);
                $payConverted++;
            }
        });

        $remainingSubNulls = Subscription::whereNull('amount_paise')->count();
        $remainingPayNulls = SubscriptionPayment::whereNull('amount_paise')->count();

        $this->table(['Metric', 'Subscriptions', 'Subscription Payments'], [
            ['Total Null Processed', $subTotal, $payTotal],
            ['Successfully Converted', $subConverted, $payConverted],
            ['Null Values Found', $subNull, $payNull],
            ['Invalid Amounts Found', $subInvalid, $payInvalid],
            ['Remaining Nulls', $remainingSubNulls, $remainingPayNulls],
        ]);

        if ($remainingSubNulls > 0 || $remainingPayNulls > 0) {
            $this->error("Backfill completed with remaining NULL values. Migration to NOT NULL should be halted!");
            return Command::FAILURE;
        }

        $this->info("Amount paise backfill completed successfully with ZERO remaining NULL records!");
        return Command::SUCCESS;
    }
}
