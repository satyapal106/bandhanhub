<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('coupons', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->enum('type', ['percentage', 'flat'])->default('percentage');
            $table->decimal('discount', 10, 2);
            
            $table->decimal('minimum_order_amount', 10, 2)->default(0);
            $table->decimal('maximum_discount', 10, 2)->nullable();
            
            $table->integer('per_user_limit')->default(1);
            $table->integer('total_usage_limit')->nullable();
            $table->integer('used_count')->default(0);
            
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            
            $table->json('applicable_plans')->nullable(); // Array of plan IDs or null for all
            $table->json('applicable_users')->nullable(); // Array of user IDs or null for all
            
            $table->boolean('first_purchase_only')->default(false);
            $table->boolean('is_active')->default(true);
            
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('coupons');
    }
};
