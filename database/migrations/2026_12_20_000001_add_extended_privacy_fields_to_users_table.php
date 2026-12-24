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
        Schema::table('users', function (Blueprint $table) {
            if (!Schema::hasColumn('users', 'dob_visibility')) {
                $table->string('dob_visibility', 32)->default('age_only')->after('family_visibility');
            }
            if (!Schema::hasColumn('users', 'income_visibility')) {
                $table->string('income_visibility', 32)->default('public')->after('dob_visibility');
            }
            if (!Schema::hasColumn('users', 'contact_details_visibility')) {
                $table->string('contact_details_visibility', 32)->default('both')->after('income_visibility');
            }
            if (!Schema::hasColumn('users', 'notification_preference')) {
                $table->string('notification_preference', 32)->default('all')->after('contact_details_visibility');
            }
            if (!Schema::hasColumn('users', 'message_privacy')) {
                $table->string('message_privacy', 32)->default('accepted_interest')->after('notification_preference');
            }
            if (!Schema::hasColumn('users', 'is_profile_paused')) {
                $table->boolean('is_profile_paused')->default(false)->index()->after('message_privacy');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $columns = array_filter([
                'dob_visibility',
                'income_visibility',
                'contact_details_visibility',
                'notification_preference',
                'message_privacy',
                'is_profile_paused',
            ], fn (string $col) => Schema::hasColumn('users', $col));

            if (!empty($columns)) {
                $table->dropColumn($columns);
            }
        });
    }
};
