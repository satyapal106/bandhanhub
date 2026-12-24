<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Rename reported_users table to user_reports if it exists
        if (Schema::hasTable('reported_users') && !Schema::hasTable('user_reports')) {
            Schema::rename('reported_users', 'user_reports');
        } elseif (!Schema::hasTable('user_reports')) {
            Schema::create('user_reports', function (Blueprint $table) {
                $table->id();
                $table->foreignId('reporter_id')->constrained('users')->onDelete('cascade');
                $table->foreignId('reported_id')->constrained('users')->onDelete('cascade');
                $table->string('reason', 100);
                $table->text('details')->nullable();
                $table->enum('status', ['pending', 'reviewed', 'resolved'])->default('pending');
                $table->timestamps();
            });
        }

        // 2. Add columns to user_reports
        Schema::table('user_reports', function (Blueprint $table) {
            $table->text('admin_reply')->nullable()->after('status');
            $table->text('admin_notes')->nullable()->after('admin_reply');
            $table->string('action_taken', 50)->nullable()->after('admin_notes');
            $table->foreignId('resolved_by')->nullable()->after('action_taken')->constrained('users')->onDelete('set null');
            $table->timestamp('resolved_at')->nullable()->after('resolved_by');
        });

        // 3. Add warning_count to users table
        Schema::table('users', function (Blueprint $table) {
            $table->integer('warning_count')->default(0)->after('fake_marked_at');
        });

        // 4. Create support_tickets table
        Schema::create('support_tickets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
            $table->string('ticket_number', 30)->unique();
            $table->string('subject', 255);
            $table->string('category', 50)->default('general');
            $table->string('priority', 20)->default('medium');
            $table->text('message');
            $table->string('status', 30)->default('open');
            $table->text('admin_reply')->nullable();
            $table->text('admin_notes')->nullable();
            $table->foreignId('resolved_by')->nullable()->constrained('users')->onDelete('set null');
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'status']);
            $table->index('ticket_number');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('support_tickets');

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('warning_count');
        });

        Schema::table('user_reports', function (Blueprint $table) {
            $table->dropForeign(['resolved_by']);
            $table->dropColumn(['admin_reply', 'admin_notes', 'action_taken', 'resolved_by', 'resolved_at']);
        });

        if (Schema::hasTable('user_reports') && !Schema::hasTable('reported_users')) {
            Schema::rename('user_reports', 'reported_users');
        }
    }
};
