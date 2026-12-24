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
            if (!Schema::hasColumn('users', 'verification_status')) {
                $table->string('verification_status')->default('pending')->index()->after('is_verified_profile');
            }
            if (!Schema::hasColumn('users', 'profile_verified_at')) {
                $table->timestamp('profile_verified_at')->nullable()->after('verification_status');
            }
            if (!Schema::hasColumn('users', 'identity_verified_at')) {
                $table->timestamp('identity_verified_at')->nullable()->after('profile_verified_at');
            }
            if (!Schema::hasColumn('users', 'contact_visibility')) {
                $table->string('contact_visibility')->default('accepted_interest')->after('identity_verified_at');
            }
            if (!Schema::hasColumn('users', 'photo_visibility')) {
                $table->string('photo_visibility')->default('public')->after('contact_visibility');
            }
            if (!Schema::hasColumn('users', 'horoscope_visibility')) {
                $table->string('horoscope_visibility')->default('public')->after('photo_visibility');
            }
            if (!Schema::hasColumn('users', 'family_visibility')) {
                $table->string('family_visibility')->default('public')->after('horoscope_visibility');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'verification_status',
                'profile_verified_at',
                'identity_verified_at',
                'contact_visibility',
                'photo_visibility',
                'horoscope_visibility',
                'family_visibility',
            ]);
        });
    }
};
