<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('otp_challenges', function (Blueprint $table) {
            $table->id();
            $table->uuid('challenge_id')->unique();
            $table->string('phone', 20)->index();
            $table->string('purpose', 32)->index();
            $table->unsignedBigInteger('user_id')->nullable()->index();
            $table->string('otp_hash', 128);
            $table->unsignedTinyInteger('attempts')->default(0);
            $table->unsignedTinyInteger('max_attempts')->default(5);
            $table->dateTime('expires_at')->index();
            $table->dateTime('resend_available_at');
            $table->dateTime('consumed_at')->nullable()->index();
            $table->dateTime('invalidated_at')->nullable()->index();
            $table->string('verified_token_hash', 128)->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->string('user_agent', 255)->nullable();
            $table->timestamps();

            $table->index(['phone', 'purpose', 'consumed_at', 'invalidated_at'], 'otp_challenges_lookup_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('otp_challenges');
    }
};
