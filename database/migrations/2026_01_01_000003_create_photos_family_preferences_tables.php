<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('photos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->string('path'); // relative storage path
            $table->string('original_name')->nullable();
            $table->boolean('is_primary')->default(false);
            $table->boolean('is_approved')->default(true); // admin can reject
            $table->integer('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('family_details', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->string('family_type', 30)->nullable();   // nuclear, joint, extended
            $table->string('family_values', 30)->nullable(); // traditional, moderate, liberal
            $table->string('family_status', 30)->nullable(); // middle, upper_middle, rich, affluent
            $table->string('father_name', 150)->nullable();
            $table->string('father_occupation', 100)->nullable();
            $table->string('mother_name', 150)->nullable();
            $table->string('mother_occupation', 100)->nullable();
            $table->tinyInteger('brothers_count')->default(0);
            $table->tinyInteger('married_brothers')->default(0);
            $table->tinyInteger('sisters_count')->default(0);
            $table->tinyInteger('married_sisters')->default(0);
            $table->string('native_place', 150)->nullable();
            $table->text('family_about')->nullable();
            $table->timestamps();
        });

        Schema::create('partner_preferences', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->tinyInteger('age_from')->default(21);
            $table->tinyInteger('age_to')->default(35);
            $table->string('height_from', 20)->nullable();
            $table->string('height_to', 20)->nullable();
            $table->string('marital_status', 100)->nullable(); // comma-separated values
            $table->string('religion', 200)->nullable();       // comma-separated
            $table->string('caste', 500)->nullable();          // comma-separated
            $table->string('education', 500)->nullable();      // comma-separated
            $table->string('profession', 500)->nullable();     // comma-separated
            $table->string('annual_income', 200)->nullable();  // comma-separated ranges
            $table->string('country', 200)->nullable();
            $table->string('state', 500)->nullable();
            $table->string('city', 500)->nullable();
            $table->string('diet', 100)->nullable();
            $table->string('smoking', 50)->nullable();
            $table->string('drinking', 50)->nullable();
            $table->boolean('with_photo_only')->default(true);
            $table->boolean('verified_only')->default(false);
            $table->text('about_match')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('partner_preferences');
        Schema::dropIfExists('family_details');
        Schema::dropIfExists('photos');
    }
};
