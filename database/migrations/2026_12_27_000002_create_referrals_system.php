<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (!Schema::hasColumn('users', 'referral_code')) {
                $table->string('referral_code', 20)->nullable()->unique()->after('public_id');
            }
            if (!Schema::hasColumn('users', 'referred_by_user_id')) {
                $table->foreignId('referred_by_user_id')->nullable()->after('referral_code')->constrained('users')->nullOnDelete();
            }
            if (!Schema::hasColumn('users', 'referred_by_code')) {
                $table->string('referred_by_code', 20)->nullable()->after('referred_by_user_id');
            }
        });

        if (!Schema::hasTable('referrals')) {
            Schema::create('referrals', function (Blueprint $table) {
                $table->id();
                $table->foreignId('referrer_id')->constrained('users')->cascadeOnDelete();
                $table->foreignId('referred_user_id')->unique()->constrained('users')->cascadeOnDelete();
                $table->string('referral_code', 20);
                $table->string('status', 30)->default('pending'); // pending, friend_rewarded, referrer_rewarded, completed, rejected
                $table->timestamp('friend_rewarded_at')->nullable();
                $table->integer('friend_reward_days')->default(0);
                $table->foreignId('friend_subscription_id')->nullable()->constrained('subscriptions')->nullOnDelete();
                $table->timestamp('referrer_rewarded_at')->nullable();
                $table->integer('referrer_reward_days')->default(0);
                $table->foreignId('referrer_subscription_id')->nullable()->constrained('subscriptions')->nullOnDelete();
                $table->string('qualification_reason', 100)->nullable();
                $table->string('rejection_reason', 255)->nullable();
                $table->string('device_fingerprint', 128)->nullable();
                $table->string('ip_address', 45)->nullable();
                $table->json('meta')->nullable();
                $table->timestamps();

                $table->index(['referrer_id', 'status']);
                $table->index(['referrer_id', 'referrer_rewarded_at']);
            });
        }

        // Backfill referral_code for existing users
        DB::table('users')->whereNull('referral_code')->orderBy('id')->chunkById(200, function ($users) {
            foreach ($users as $user) {
                do {
                    $code = 'BH' . strtoupper(Str::random(6));
                } while (DB::table('users')->where('referral_code', $code)->exists());

                DB::table('users')->where('id', $user->id)->update(['referral_code' => $code]);
            }
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('referrals');

        Schema::table('users', function (Blueprint $table) {
            if (Schema::hasColumn('users', 'referred_by_user_id')) {
                $table->dropForeign(['referred_by_user_id']);
            }
            $cols = array_filter(['referral_code', 'referred_by_user_id', 'referred_by_code'], fn ($c) => Schema::hasColumn('users', $c));
            if (!empty($cols)) {
                $table->dropColumn(array_values($cols));
            }
        });
    }
};
