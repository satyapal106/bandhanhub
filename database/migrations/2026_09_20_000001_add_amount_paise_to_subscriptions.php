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
            if (!Schema::hasColumn('subscriptions', 'amount_paise')) {
                $table->unsignedBigInteger('amount_paise')->nullable()->after('amount');
            }
        });

        Schema::table('subscription_payments', function (Blueprint $table) {
            if (!Schema::hasColumn('subscription_payments', 'amount_paise')) {
                $table->unsignedBigInteger('amount_paise')->nullable()->after('price_paid');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('subscriptions', function (Blueprint $table) {
            if (Schema::hasColumn('subscriptions', 'amount_paise')) {
                $table->dropColumn('amount_paise');
            }
        });

        Schema::table('subscription_payments', function (Blueprint $table) {
            if (Schema::hasColumn('subscription_payments', 'amount_paise')) {
                $table->dropColumn('amount_paise');
            }
        });
    }
};
