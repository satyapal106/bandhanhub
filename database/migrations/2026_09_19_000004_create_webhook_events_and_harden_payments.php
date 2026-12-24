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
        // 1. Create webhook_events table
        if (!Schema::hasTable('webhook_events')) {
            Schema::create('webhook_events', function (Blueprint $table) {
                $table->id();
                $table->string('provider', 32)->default('razorpay')->index();
                $table->string('event_id', 128)->unique();
                $table->string('event_type', 128)->index();
                $table->string('payload_hash', 64)->index();
                $table->json('payload')->nullable();
                $table->string('status', 32)->default('received')->index(); // received, processed, failed, ignored
                $table->text('error')->nullable();
                $table->timestamp('received_at')->useCurrent();
                $table->timestamp('processed_at')->nullable();
                $table->timestamps();
            });
        }

        // 2. Add unique constraint on subscription_payments.transaction_id if not present
        Schema::table('subscription_payments', function (Blueprint $table) {
            try {
                $table->unique('transaction_id', 'sub_payments_transaction_id_unique');
            } catch (\Throwable $e) {
                // Ignore if unique index already exists
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('webhook_events');

        Schema::table('subscription_payments', function (Blueprint $table) {
            try {
                $table->dropUnique('sub_payments_transaction_id_unique');
            } catch (\Throwable $e) {
                // Ignore
            }
        });
    }
};
