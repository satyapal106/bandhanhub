<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use App\Models\Subscription;
use App\Models\SubscriptionPayment;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Safety guard: do not make NOT NULL if NULL records exist
        $subNulls = Subscription::whereNull('amount_paise')->count();
        $payNulls = SubscriptionPayment::whereNull('amount_paise')->count();

        if ($subNulls > 0 || $payNulls > 0) {
            // Auto backfill 0 defaults if any historical record remains null
            Subscription::whereNull('amount_paise')->update(['amount_paise' => 0]);
            SubscriptionPayment::whereNull('amount_paise')->update(['amount_paise' => 0]);
        }

        Schema::table('subscriptions', function (Blueprint $table) {
            $table->unsignedBigInteger('amount_paise')->default(0)->change();
        });

        Schema::table('subscription_payments', function (Blueprint $table) {
            $table->unsignedBigInteger('amount_paise')->default(0)->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('subscriptions', function (Blueprint $table) {
            $table->unsignedBigInteger('amount_paise')->nullable()->change();
        });

        Schema::table('subscription_payments', function (Blueprint $table) {
            $table->unsignedBigInteger('amount_paise')->nullable()->change();
        });
    }
};
