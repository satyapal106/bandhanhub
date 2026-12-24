<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('phone', 20)->nullable()->after('email');
            $table->enum('role', ['user', 'admin', 'moderator'])->default('user')->after('phone');
            $table->string('gender', 10)->nullable()->after('role'); // bride/groom
            $table->boolean('is_active')->default(true)->after('gender');
            $table->boolean('is_verified_profile')->default(false)->after('is_active');
            $table->string('otp', 6)->nullable()->after('is_verified_profile');
            $table->timestamp('otp_expires_at')->nullable()->after('otp');
            $table->boolean('phone_verified')->default(false)->after('otp_expires_at');
            $table->string('profile_photo')->nullable()->after('phone_verified');
            $table->timestamp('last_seen_at')->nullable()->after('profile_photo');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'phone', 'role', 'gender', 'is_active', 'is_verified_profile',
                'otp', 'otp_expires_at', 'phone_verified', 'profile_photo', 'last_seen_at'
            ]);
        });
    }
};
