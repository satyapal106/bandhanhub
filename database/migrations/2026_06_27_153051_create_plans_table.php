<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('plans', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('short_description')->nullable();
            $table->text('description')->nullable();
            
            // Pricing
            $table->decimal('monthly_price', 10, 2)->nullable();
            $table->decimal('quarterly_price', 10, 2)->nullable();
            $table->decimal('half_yearly_price', 10, 2)->nullable();
            $table->decimal('yearly_price', 10, 2)->nullable();
            $table->decimal('lifetime_price', 10, 2)->nullable();
            $table->decimal('joining_fee', 10, 2)->default(0);
            $table->decimal('renewal_price', 10, 2)->nullable();
            
            $table->integer('trial_days')->default(0);
            $table->integer('sort_order')->default(0);
            
            // UI enhancements
            $table->string('color')->nullable();
            $table->string('badge')->nullable();
            $table->string('icon')->nullable();
            
            // Flags
            $table->boolean('is_recommended')->default(false);
            $table->boolean('is_popular')->default(false);
            $table->boolean('is_active')->default(true);
            
            // Features Config
            $table->json('features')->nullable();
            
            // Audit trails
            $table->foreignId('created_by')->nullable()->constrained('users')->onDelete('set null');
            $table->foreignId('updated_by')->nullable()->constrained('users')->onDelete('set null');
            
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('plans');
    }
};
