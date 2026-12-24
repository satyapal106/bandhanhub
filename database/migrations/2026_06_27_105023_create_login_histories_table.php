<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('login_histories', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->string('ip_address')->nullable();
            $table->string('device_type')->nullable(); // mobile, desktop, tablet
            $table->string('platform')->nullable(); // windows, ios, android
            $table->string('browser')->nullable(); // chrome, safari
            $table->text('user_agent')->nullable();
            $table->string('login_method')->default('password'); // password, otp, google
            $table->string('session_id')->nullable();
            $table->string('status')->default('success'); // success, failed
            $table->timestamp('logout_at')->nullable();
            $table->timestamps(); // created_at serves as login_at

            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('login_histories');
    }
};
