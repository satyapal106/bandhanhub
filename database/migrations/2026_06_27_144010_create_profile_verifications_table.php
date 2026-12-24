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
        Schema::create('profile_verifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            
            // The specific item being verified
            $table->string('verification_type'); // e.g. email, mobile, govt_id, address_proof, selfie, profile_photos, horoscope, education, occupation, income
            
            // Status of verification
            $table->string('status')->default('pending'); // pending, under_review, approved, rejected, changes_requested, expired
            
            // Data payload (like file paths for govt_id, selfie)
            $table->json('document_path')->nullable(); 
            
            // Text inputs by admin during rejection or change request
            $table->text('rejection_reason')->nullable();
            $table->text('change_request_note')->nullable();
            
            // Who reviewed it
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            
            // Optional expiration (e.g. some proofs might expire)
            $table->timestamp('expires_at')->nullable();
            
            $table->timestamps();

            // A user can only have one ACTIVE verification record of a specific type (others could be archived or overwritten, but let's just make it unique per user and type, or we update existing rows)
            $table->unique(['user_id', 'verification_type']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('profile_verifications');
    }
};
