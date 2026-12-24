<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('subscriptions', function (Blueprint $table) {
            if (!Schema::hasColumn('subscriptions', 'gateway_order_id')) {
                $table->string('gateway_order_id')->nullable()->index()->after('gateway_payment_id');
            }
        });

        Schema::table('subscription_payments', function (Blueprint $table) {
            if (!Schema::hasColumn('subscription_payments', 'webhook_event_id')) {
                $table->string('webhook_event_id')->nullable()->unique()->after('transaction_id');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('subscriptions', function (Blueprint $table) {
            $table->dropColumn('gateway_order_id');
        });

        Schema::table('subscription_payments', function (Blueprint $table) {
            $table->dropColumn('webhook_event_id');
        });
    }
};
