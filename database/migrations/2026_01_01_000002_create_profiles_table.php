<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');

            // Basic Info
            $table->date('date_of_birth')->nullable();
            $table->string('religion', 50)->nullable();
            $table->string('caste', 100)->nullable();
            $table->string('sub_caste', 100)->nullable();
            $table->string('mother_tongue', 50)->nullable();
            $table->string('marital_status', 30)->default('never_married'); // never_married, divorced, widowed, separated
            $table->boolean('have_children')->default(false);
            $table->tinyInteger('children_count')->default(0);

            // Physical Attributes
            $table->string('height', 20)->nullable(); // e.g. "5'7\""
            $table->string('weight', 20)->nullable();
            $table->string('body_type', 30)->nullable(); // slim, average, athletic, heavy
            $table->string('complexion', 30)->nullable(); // fair, wheatish, dark

            // Lifestyle
            $table->string('diet', 20)->nullable(); // vegetarian, non-vegetarian, eggetarian, vegan
            $table->string('smoking', 20)->nullable(); // never, occasionally, regularly
            $table->string('drinking', 20)->nullable(); // never, occasionally, social
            $table->string('exercise', 20)->nullable(); // daily, sometimes, rarely, never

            // Education & Career
            $table->string('education_level', 100)->nullable(); // Graduate, Post Graduate etc
            $table->string('education_field', 150)->nullable();  // Engineering, Medicine etc
            $table->string('college', 200)->nullable();
            $table->string('profession', 100)->nullable();
            $table->string('company', 200)->nullable();
            $table->string('job_title', 200)->nullable();
            $table->string('annual_income', 50)->nullable(); // range string like "10-15 LPA"
            $table->boolean('employed_in_govt')->default(false);

            // Location
            $table->string('city', 100)->nullable();
            $table->string('state', 100)->nullable();
            $table->string('country', 100)->default('India');
            $table->string('pincode', 10)->nullable();
            $table->boolean('willing_to_relocate')->default(true);

            // About
            $table->text('bio')->nullable();
            $table->text('hobbies')->nullable();
            $table->text('languages_known')->nullable(); // comma separated

            // Profile Completion
            $table->unsignedTinyInteger('profile_completion')->default(0); // 0-100

            // Status
            $table->boolean('is_premium')->default(false);
            $table->string('membership_type', 20)->default('free'); // free, gold, platinum

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('profiles');
    }
};
