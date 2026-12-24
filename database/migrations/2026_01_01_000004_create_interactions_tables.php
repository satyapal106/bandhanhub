<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Interests (Send Interest feature)
        Schema::create('interests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sender_id')->constrained('users')->onDelete('cascade');
            $table->foreignId('receiver_id')->constrained('users')->onDelete('cascade');
            $table->enum('status', ['pending', 'accepted', 'rejected'])->default('pending');
            $table->text('message')->nullable(); // optional message with interest
            $table->timestamp('responded_at')->nullable();
            $table->timestamps();

            $table->unique(['sender_id', 'receiver_id']); // prevent duplicate interests
            $table->index(['receiver_id', 'status']);
            $table->index(['sender_id', 'status']);
        });

        // Favorites / Shortlists
        Schema::create('favorites', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->foreignId('favorite_user_id')->constrained('users')->onDelete('cascade');
            $table->timestamps();

            $table->unique(['user_id', 'favorite_user_id']);
        });

        // Profile Visitors
        Schema::create('profile_visitors', function (Blueprint $table) {
            $table->id();
            $table->foreignId('visitor_id')->constrained('users')->onDelete('cascade');
            $table->foreignId('profile_owner_id')->constrained('users')->onDelete('cascade');
            $table->timestamp('visited_at')->useCurrent();
            $table->timestamps();

            $table->index(['profile_owner_id', 'visited_at']);
        });

        // Blocked Users
        Schema::create('blocked_users', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');   // who blocked
            $table->foreignId('blocked_id')->constrained('users')->onDelete('cascade'); // who was blocked
            $table->timestamps();

            $table->unique(['user_id', 'blocked_id']);
        });

        // Reported Users
        Schema::create('reported_users', function (Blueprint $table) {
            $table->id();
            $table->foreignId('reporter_id')->constrained('users')->onDelete('cascade');
            $table->foreignId('reported_id')->constrained('users')->onDelete('cascade');
            $table->string('reason', 100);
            $table->text('details')->nullable();
            $table->enum('status', ['pending', 'reviewed', 'resolved'])->default('pending');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reported_users');
        Schema::dropIfExists('blocked_users');
        Schema::dropIfExists('profile_visitors');
        Schema::dropIfExists('favorites');
        Schema::dropIfExists('interests');
    }
};
