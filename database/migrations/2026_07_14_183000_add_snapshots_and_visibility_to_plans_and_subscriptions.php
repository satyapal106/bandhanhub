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
        // 1. Alter plans table
        Schema::table('plans', function (Blueprint $table) {
            $table->string('plan_family')->nullable()->after('slug');
            $table->string('version')->default('V1')->after('plan_family');
            $table->boolean('is_visible')->default(true)->after('is_active');
            $table->index('plan_family');
            $table->unique(['plan_family', 'version']);
        });

        // 2. Alter subscriptions table
        Schema::table('subscriptions', function (Blueprint $table) {
            $table->string('plan_name')->nullable()->after('plan_id');
            $table->string('plan_version')->default('V1')->after('plan_name');
            $table->integer('duration_days')->nullable()->after('billing_cycle');
            $table->json('features_snapshot')->nullable()->after('duration_days');
        });

        // 3. Create subscription_payments table
        Schema::create('subscription_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('subscription_id')->constrained()->onDelete('cascade');
            $table->decimal('price_paid', 10, 2)->default(0);
            $table->string('currency', 10)->default('INR');
            $table->decimal('subtotal', 10, 2)->default(0);
            $table->decimal('discount', 10, 2)->default(0);
            $table->decimal('tax', 10, 2)->default(0);
            $table->decimal('grand_total', 10, 2)->default(0);
            $table->string('payment_gateway', 30)->nullable();
            $table->string('transaction_id')->nullable();
            $table->string('invoice_number')->unique();
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();

            $table->index(['subscription_id', 'paid_at']);
        });

        // 4. Backfill existing data
        $plans = DB::table('plans')->get();
        foreach ($plans as $p) {
            $family = !empty($p->slug) ? $p->slug : Str::slug($p->name);
            DB::table('plans')->where('id', $p->id)->update([
                'plan_family' => $family,
                'version' => 'V1',
                'is_visible' => $p->is_active ?? true,
            ]);
        }

        $subscriptions = DB::table('subscriptions')->get();
        foreach ($subscriptions as $sub) {
            $plan = null;
            if (!empty($sub->plan_id)) {
                $plan = DB::table('plans')->where('id', $sub->plan_id)->first();
            }
            if (!$plan && !empty($sub->plan)) {
                $plan = DB::table('plans')->where('slug', $sub->plan)->first();
            }

            $planName = $plan ? $plan->name : ucfirst($sub->plan ?? 'Free');
            $planVersion = $plan->version ?? 'V1';
            $featuresSnapshot = $plan ? $plan->features : null;

            $durationDays = 30;
            if ($sub->billing_cycle === 'yearly') $durationDays = 365;
            elseif ($sub->billing_cycle === 'half_yearly') $durationDays = 180;
            elseif ($sub->billing_cycle === 'quarterly') $durationDays = 90;
            elseif ($sub->billing_cycle === 'lifetime') $durationDays = 36500;

            DB::table('subscriptions')->where('id', $sub->id)->update([
                'plan_name' => $planName,
                'plan_version' => $planVersion,
                'duration_days' => $durationDays,
                'features_snapshot' => $featuresSnapshot,
            ]);

            // Create initial payment record if subscription has amount > 0 or is active/paid
            if ($sub->amount > 0 || in_array($sub->status, ['active', 'expired'])) {
                $paidAt = $sub->starts_at ?? $sub->created_at ?? now();
                $invNum = 'INV-' . date('Ymd', strtotime($paidAt)) . '-' . str_pad($sub->id, 5, '0', STR_PAD_LEFT);
                
                // Check if invoice_number already exists
                if (!DB::table('subscription_payments')->where('invoice_number', $invNum)->exists()) {
                    DB::table('subscription_payments')->insert([
                        'subscription_id' => $sub->id,
                        'price_paid' => $sub->amount,
                        'currency' => $sub->currency ?? 'INR',
                        'subtotal' => $sub->amount,
                        'discount' => 0,
                        'tax' => 0,
                        'grand_total' => $sub->amount,
                        'payment_gateway' => $sub->payment_gateway ?? 'manual',
                        'transaction_id' => $sub->transaction_id ?? $sub->gateway_payment_id ?? ('MANUAL_' . $sub->id),
                        'invoice_number' => $invNum,
                        'paid_at' => $paidAt,
                        'created_at' => $sub->created_at ?? now(),
                        'updated_at' => $sub->updated_at ?? now(),
                    ]);
                }
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('subscription_payments');

        Schema::table('subscriptions', function (Blueprint $table) {
            $table->dropColumn(['plan_name', 'plan_version', 'duration_days', 'features_snapshot']);
        });

        Schema::table('plans', function (Blueprint $table) {
            $table->dropUnique(['plan_family', 'version']);
            $table->dropIndex(['plan_family']);
            $table->dropColumn(['plan_family', 'version', 'is_visible']);
        });
    }
};
