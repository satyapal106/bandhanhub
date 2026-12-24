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
            if (!Schema::hasColumn('subscriptions', 'payment_method')) {
                $table->string('payment_method', 50)->nullable()->after('payment_gateway');
            }
            if (!Schema::hasColumn('subscriptions', 'payment_mode')) {
                $table->string('payment_mode', 30)->nullable()->after('payment_method');
            }
            if (!Schema::hasColumn('subscriptions', 'bank_name')) {
                $table->string('bank_name', 100)->nullable()->after('payment_mode');
            }
            if (!Schema::hasColumn('subscriptions', 'bank_txn_id')) {
                $table->string('bank_txn_id', 100)->nullable()->after('bank_name');
            }
            if (!Schema::hasColumn('subscriptions', 'payment_details')) {
                $table->json('payment_details')->nullable()->after('bank_txn_id');
            }
        });

        Schema::table('subscription_payments', function (Blueprint $table) {
            if (!Schema::hasColumn('subscription_payments', 'payment_method')) {
                $table->string('payment_method', 50)->nullable()->after('payment_gateway');
            }
            if (!Schema::hasColumn('subscription_payments', 'payment_mode')) {
                $table->string('payment_mode', 30)->nullable()->after('payment_method');
            }
            if (!Schema::hasColumn('subscription_payments', 'bank_name')) {
                $table->string('bank_name', 100)->nullable()->after('payment_mode');
            }
            if (!Schema::hasColumn('subscription_payments', 'bank_txn_id')) {
                $table->string('bank_txn_id', 100)->nullable()->after('bank_name');
            }
            if (!Schema::hasColumn('subscription_payments', 'payment_details')) {
                $table->json('payment_details')->nullable()->after('bank_txn_id');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('subscriptions', function (Blueprint $table) {
            $columns = ['payment_method', 'payment_mode', 'bank_name', 'bank_txn_id', 'payment_details'];
            foreach ($columns as $column) {
                if (Schema::hasColumn('subscriptions', $column)) {
                    $table->dropColumn($column);
                }
            }
        });

        Schema::table('subscription_payments', function (Blueprint $table) {
            $columns = ['payment_method', 'payment_mode', 'bank_name', 'bank_txn_id', 'payment_details'];
            foreach ($columns as $column) {
                if (Schema::hasColumn('subscription_payments', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};

