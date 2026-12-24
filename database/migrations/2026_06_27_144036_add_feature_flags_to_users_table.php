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
            $table->timestamp('featured_until')->nullable()->after('is_verified_profile');
            $table->foreignId('featured_by')->nullable()->constrained('users')->nullOnDelete()->after('featured_until');
            $table->timestamp('trusted_until')->nullable()->after('featured_by');
            $table->foreignId('trusted_by')->nullable()->constrained('users')->nullOnDelete()->after('trusted_until');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['featured_by']);
            $table->dropForeign(['trusted_by']);
            $table->dropColumn(['featured_until', 'featured_by', 'trusted_until', 'trusted_by']);
        });
    }
};
