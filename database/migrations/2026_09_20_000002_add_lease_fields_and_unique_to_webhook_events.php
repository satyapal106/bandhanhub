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
        Schema::table('webhook_events', function (Blueprint $table) {
            if (!Schema::hasColumn('webhook_events', 'processing_token')) {
                $table->string('processing_token', 36)->nullable()->after('status');
            }
            if (!Schema::hasColumn('webhook_events', 'processing_at')) {
                $table->timestamp('processing_at')->nullable()->after('processing_token');
            }
            if (!Schema::hasColumn('webhook_events', 'locked_until')) {
                $table->timestamp('locked_until')->nullable()->after('processing_at');
            }
            if (!Schema::hasColumn('webhook_events', 'attempt_count')) {
                $table->unsignedInteger('attempt_count')->default(0)->after('locked_until');
            }
            if (!Schema::hasColumn('webhook_events', 'last_error')) {
                $table->text('last_error')->nullable()->after('attempt_count');
            }
            if (!Schema::hasColumn('webhook_events', 'next_retry_at')) {
                $table->timestamp('next_retry_at')->nullable()->after('last_error');
            }
        });

        // Add UNIQUE constraint on event_id if not already unique
        try {
            Schema::table('webhook_events', function (Blueprint $table) {
                $table->unique('event_id', 'webhook_events_event_id_unique');
            });
        } catch (\Throwable $e) {
            // Index may already exist
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('webhook_events', function (Blueprint $table) {
            $table->dropUnique('webhook_events_event_id_unique');
            $table->dropColumn([
                'processing_token', 'processing_at', 'locked_until',
                'attempt_count', 'last_error', 'next_retry_at'
            ]);
        });
    }
};
