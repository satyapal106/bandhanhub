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
        Schema::create('payment_logs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->nullable()->index();
            $table->unsignedBigInteger('subscription_id')->nullable()->index();
            $table->string('gateway', 40)->default('paytm')->index();
            $table->string('event', 80)->index();
            $table->string('status', 30)->default('success')->index();
            $table->string('order_id', 100)->nullable()->index();
            $table->string('transaction_id', 100)->nullable()->index();
            $table->decimal('amount', 10, 2)->nullable();
            $table->string('currency', 10)->default('INR');
            $table->string('payment_method', 80)->nullable();
            $table->string('payment_mode', 40)->nullable();
            $table->string('bank_name', 150)->nullable();
            $table->string('bank_txn_id', 100)->nullable();
            $table->string('response_code', 50)->nullable();
            $table->text('error_message')->nullable();
            $table->json('request_data')->nullable();
            $table->json('response_data')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->unsignedInteger('duration_ms')->nullable();
            $table->timestamps();

            $table->index(['created_at', 'gateway', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('payment_logs');
    }
};

