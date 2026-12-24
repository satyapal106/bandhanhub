<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Alter subscriptions table to add new columns
        Schema::table('subscriptions', function (Blueprint $table) {
            $table->foreignId('plan_id')->nullable()->after('user_id')->constrained('plans')->onDelete('set null');
            $table->boolean('auto_renew')->default(false)->after('expires_at');
            $table->date('next_billing_date')->nullable()->after('auto_renew');
            $table->enum('payment_status', ['pending', 'paid', 'failed', 'refunded'])->default('pending')->after('status');
            $table->string('transaction_id')->nullable()->after('gateway_payment_id');
            // We'll also update the ENUM of status to support new types
            // Since altering ENUMs in SQLite or some MySQL configs can be tricky, we'll keep the existing ENUM and just add new ones if we could, 
            // but standard Laravel migration for altering enum requires doctrine/dbal.
            // As this is a fresh setup with existing dummy data, we will alter it via raw SQL for safety if needed, 
            // or just change the string type if we were using string. 
            // The existing status is: enum('active', 'expired', 'cancelled', 'pending')
        });

        // Add 'refunded', 'trial' to subscription status if DB is MySQL
        if (DB::connection()->getDriverName() !== 'sqlite') {
            DB::statement("ALTER TABLE subscriptions MODIFY COLUMN status ENUM('active', 'expired', 'cancelled', 'pending', 'trial', 'refunded') DEFAULT 'pending'");
        }

        // 2. Create basic plans
        $defaultFeatures = json_encode([
            "view_contact" => ["enabled" => true, "limit" => 10, "unlimited" => false],
            "send_interest" => ["enabled" => true, "limit" => 50, "unlimited" => false],
            "chat" => ["enabled" => true, "limit" => 0, "unlimited" => true],
            "whatsapp" => ["enabled" => false, "limit" => 0, "unlimited" => false],
            "hide_details" => ["enabled" => false, "limit" => 0, "unlimited" => false],
            "profile_boost" => ["enabled" => false, "limit" => 0, "unlimited" => false],
            "featured_profile" => ["enabled" => false, "limit" => 0, "unlimited" => false],
            "trusted_badge" => ["enabled" => false, "limit" => 0, "unlimited" => false],
            "priority_search" => ["enabled" => false, "limit" => 0, "unlimited" => false],
            "premium_badge" => ["enabled" => false, "limit" => 0, "unlimited" => false]
        ]);

        $premiumFeatures = json_encode([
            "view_contact" => ["enabled" => true, "limit" => 100, "unlimited" => false],
            "send_interest" => ["enabled" => true, "limit" => 0, "unlimited" => true],
            "chat" => ["enabled" => true, "limit" => 0, "unlimited" => true],
            "whatsapp" => ["enabled" => true, "limit" => 0, "unlimited" => true],
            "hide_details" => ["enabled" => true, "limit" => 0, "unlimited" => true],
            "profile_boost" => ["enabled" => true, "limit" => 0, "unlimited" => true],
            "featured_profile" => ["enabled" => true, "limit" => 0, "unlimited" => true],
            "trusted_badge" => ["enabled" => true, "limit" => 0, "unlimited" => true],
            "priority_search" => ["enabled" => true, "limit" => 0, "unlimited" => true],
            "premium_badge" => ["enabled" => true, "limit" => 0, "unlimited" => true]
        ]);

        $now = now();
        $plans = [
            [
                'uuid' => Str::uuid(), 'name' => 'Free', 'slug' => 'free', 'description' => 'Basic membership',
                'monthly_price' => 0, 'yearly_price' => 0, 'trial_days' => 0, 'sort_order' => 1,
                'is_active' => true, 'features' => $defaultFeatures, 'created_at' => $now, 'updated_at' => $now
            ],
            [
                'uuid' => Str::uuid(), 'name' => 'Silver', 'slug' => 'silver', 'description' => 'Standard membership',
                'monthly_price' => 499, 'yearly_price' => 4990, 'trial_days' => 0, 'sort_order' => 2,
                'is_active' => true, 'features' => $premiumFeatures, 'created_at' => $now, 'updated_at' => $now
            ],
            [
                'uuid' => Str::uuid(), 'name' => 'Gold', 'slug' => 'gold', 'description' => 'Premium membership',
                'monthly_price' => 999, 'yearly_price' => 9990, 'trial_days' => 0, 'sort_order' => 3,
                'is_active' => true, 'features' => $premiumFeatures, 'created_at' => $now, 'updated_at' => $now
            ],
            [
                'uuid' => Str::uuid(), 'name' => 'Platinum', 'slug' => 'platinum', 'description' => 'VIP membership',
                'monthly_price' => 1999, 'yearly_price' => 19990, 'trial_days' => 0, 'sort_order' => 4,
                'is_active' => true, 'features' => $premiumFeatures, 'created_at' => $now, 'updated_at' => $now
            ]
        ];

        DB::table('plans')->insert($plans);

        // 3. Migrate existing subscriptions data
        $existingPlans = DB::table('plans')->get();
        foreach ($existingPlans as $p) {
            DB::table('subscriptions')
                ->where('plan', $p->slug)
                ->update(['plan_id' => $p->id]);
        }
    }

    public function down(): void
    {
        Schema::table('subscriptions', function (Blueprint $table) {
            $table->dropForeign(['plan_id']);
            $table->dropColumn(['plan_id', 'auto_renew', 'next_billing_date', 'payment_status', 'transaction_id']);
        });
    }
};
