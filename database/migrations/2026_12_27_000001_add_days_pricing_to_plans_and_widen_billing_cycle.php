<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('plans', function (Blueprint $table) {
            if (!Schema::hasColumn('plans', 'days_pricing')) {
                $table->json('days_pricing')->nullable()->after('lifetime_price');
            }
        });

        // Widen subscriptions.billing_cycle from restrictive enum('monthly','quarterly','yearly')
        // so half_yearly, lifetime, and dynamic days_<N> cycles (e.g. days_2, days_7) can be stored.
        if (DB::connection()->getDriverName() === 'sqlite') {
            Schema::table('subscriptions', function (Blueprint $table) {
                $table->string('billing_cycle', 50)->default('monthly')->change();
            });
        } else {
            DB::statement("ALTER TABLE subscriptions MODIFY COLUMN billing_cycle VARCHAR(50) NOT NULL DEFAULT 'monthly'");
        }
    }

    public function down(): void
    {
        Schema::table('plans', function (Blueprint $table) {
            if (Schema::hasColumn('plans', 'days_pricing')) {
                $table->dropColumn('days_pricing');
            }
        });
    }
};
