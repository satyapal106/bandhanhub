<?php

namespace Tests\Feature;

use App\Models\Coupon;
use App\Models\Plan;
use App\Models\Profile;
use App\Models\Subscription;
use App\Models\User;
use App\Services\PlanNotificationService;
use App\Services\SubscriptionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class DaysWisePlanTest extends TestCase
{
    use RefreshDatabase;

    protected User $superAdmin;
    protected User $member;

    protected function setUp(): void
    {
        parent::setUp();

        $this->artisan('db:seed', ['--class' => 'RolePermissionSeeder']);

        $this->superAdmin = User::factory()->create(['role' => 'admin', 'status' => 'active']);
        $this->superAdmin->assignRole('Super Admin');

        $this->member = User::factory()->create([
            'role'                    => 'user',
            'status'                  => 'active',
            'is_active'               => true,
            'is_fake'                 => false,
            'notification_preference' => 'all',
        ]);
        Profile::create(['user_id' => $this->member->id, 'is_premium' => false]);
    }

    public function test_admin_can_view_create_form_with_days_wise_section(): void
    {
        $response = $this->actingAs($this->superAdmin)->get(route('admin.plans.create'));

        $response->assertStatus(200);
        $response->assertSee('Days-Wise Subscription Pricing');
        $response->assertSee('+ 7 Days');
        $response->assertSee('+ 2 Days');
    }

    public function test_super_admin_can_create_days_only_plan_and_hybrid_plan(): void
    {
        // 1. Days-only plan (no monthly_price)
        $response = $this->actingAs($this->superAdmin)->post(route('admin.plans.store'), [
            'name'         => 'Quick Trial Pass',
            'trial_days'   => 0,
            'sort_order'   => 1,
            'is_active'    => 1,
            'is_visible'   => 1,
            'days_pricing' => [
                ['days' => 7, 'price' => 149, 'label' => '7 Days Pass'],
                ['days' => 2, 'price' => 49,  'label' => ''],
            ],
        ]);

        $response->assertRedirect(route('admin.plans.index'));

        $daysOnlyPlan = Plan::where('name', 'Quick Trial Pass')->first();
        $this->assertNotNull($daysOnlyPlan);
        $this->assertNull($daysOnlyPlan->monthly_price);
        $this->assertFalse($daysOnlyPlan->isFreePlan());
        $this->assertSame([
            ['days' => 2, 'price' => 49.0,  'cycle' => 'days_2', 'label' => '2 Days'],
            ['days' => 7, 'price' => 149.0, 'cycle' => 'days_7', 'label' => '7 Days Pass'],
        ], $daysOnlyPlan->getDaysOptions());

        // 2. Hybrid plan (monthly + days-wise)
        $response2 = $this->actingAs($this->superAdmin)->post(route('admin.plans.store'), [
            'name'          => 'Gold Hybrid',
            'monthly_price' => 499,
            'yearly_price'  => 3999,
            'trial_days'    => 0,
            'sort_order'    => 2,
            'is_active'     => 1,
            'is_visible'    => 1,
            'days_pricing'  => [
                ['days' => 7, 'price' => 199, 'label' => '7 Days Booster'],
            ],
        ]);

        $response2->assertRedirect(route('admin.plans.index'));
        $hybridPlan = Plan::where('name', 'Gold Hybrid')->first();
        $this->assertNotNull($hybridPlan);
        $this->assertSame('monthly', $hybridPlan->getDefaultBillingCycle());
        $this->assertCount(3, $hybridPlan->getAvailableCycles());
    }

    public function test_duplicate_days_in_days_pricing_fails_validation(): void
    {
        $response = $this->actingAs($this->superAdmin)
            ->from(route('admin.plans.create'))
            ->post(route('admin.plans.store'), [
                'name'         => 'Duplicate Days Plan',
                'trial_days'   => 0,
                'sort_order'   => 1,
                'days_pricing' => [
                    ['days' => 7, 'price' => 99],
                    ['days' => 7, 'price' => 149],
                ],
            ]);

        $response->assertRedirect(route('admin.plans.create'));
        $response->assertSessionHasErrors('days_pricing.1.days');
    }

    public function test_user_checkout_and_activation_with_days_wise_cycle(): void
    {
        $plan = Plan::create([
            'name'         => 'Mini Pass',
            'slug'         => 'mini-pass',
            'plan_family'  => 'mini-pass',
            'days_pricing' => [
                ['days' => 2, 'price' => 49,  'label' => '2 Days'],
                ['days' => 7, 'price' => 149, 'label' => '7 Days'],
            ],
            'is_active'    => true,
            'is_visible'   => true,
        ]);

        $response = $this->actingAs($this->member)->post(route('subscription.checkout'), [
            'plan'          => 'mini-pass',
            'billing_cycle' => 'days_7',
        ]);

        $response->assertStatus(200);
        $response->assertViewIs('pages.checkout');
        $response->assertSee('7 Days');

        $sub = Subscription::where('user_id', $this->member->id)->first();
        $this->assertNotNull($sub);
        $this->assertSame('days_7', $sub->billing_cycle);
        $this->assertSame(7, (int) $sub->duration_days);
        $this->assertEquals(149.00, (float) $sub->amount);

        $activated = app(SubscriptionService::class)->activateFromPayment(
            $this->member,
            $sub,
            'PAY_TEST_7D_' . time(),
            $sub->gateway_order_id
        );

        $this->assertSame('active', $activated->status);
        $this->assertSame(7, (int) $activated->starts_at->diffInDays($activated->expires_at));
        $this->assertTrue($this->member->fresh()->isPremium());
    }

    public function test_unconfigured_days_cycle_is_rejected_at_checkout(): void
    {
        Plan::create([
            'name'         => 'Mini Pass',
            'slug'         => 'mini-pass',
            'plan_family'  => 'mini-pass',
            'days_pricing' => [
                ['days' => 7, 'price' => 149, 'label' => '7 Days'],
            ],
            'is_active'    => true,
            'is_visible'   => true,
        ]);

        $response = $this->actingAs($this->member)
            ->from(route('subscription.index'))
            ->post(route('subscription.checkout'), [
                'plan'          => 'mini-pass',
                'billing_cycle' => 'days_99',
            ]);

        $response->assertRedirect(route('subscription.index'));
        $response->assertSessionHas('error');
    }

    public function test_api_plans_and_coupon_support_days_wise_cycles(): void
    {
        $plan = Plan::create([
            'name'          => 'Flexi Plan',
            'slug'          => 'flexi-plan',
            'plan_family'   => 'flexi-plan',
            'monthly_price' => 499,
            'days_pricing'  => [
                ['days' => 2, 'price' => 49,  'label' => '2 Days'],
                ['days' => 7, 'price' => 149, 'label' => '7 Days'],
            ],
            'is_active'     => true,
            'is_visible'    => true,
        ]);

        $plansRes = $this->getJson('/api/v1/plans');
        $plansRes->assertStatus(200)
            ->assertJsonPath('status', true)
            ->assertJsonPath('data.plans.0.slug', 'flexi-plan')
            ->assertJsonPath('data.plans.0.is_free', false)
            ->assertJsonPath('data.plans.0.pricing.days_2.amount', 49)
            ->assertJsonPath('data.plans.0.pricing.days_7.amount', 149);

        Coupon::create([
            'code'                 => 'DAYS20',
            'type'                 => 'flat',
            'discount'             => 20,
            'minimum_order_amount' => 100,
            'is_active'            => true,
        ]);

        $couponRes = $this->actingAs($this->member, 'sanctum')->postJson('/api/v1/coupons/validate', [
            'code'          => 'DAYS20',
            'plan'          => 'flexi-plan',
            'billing_cycle' => 'days_7',
        ]);

        $couponRes->assertStatus(200)
            ->assertJsonPath('data.original_amount', 149)
            ->assertJsonPath('data.discount_amount', 20)
            ->assertJsonPath('data.payable_amount', 129);
    }

    public function test_admin_can_assign_days_wise_and_custom_days_subscription(): void
    {
        $plan = Plan::create([
            'name'         => 'Short Pass',
            'slug'         => 'short-pass',
            'plan_family'  => 'short-pass',
            'days_pricing' => [
                ['days' => 7, 'price' => 149, 'label' => '7 Days'],
            ],
            'is_active'    => true,
            'is_visible'   => true,
        ]);

        $response = $this->actingAs($this->superAdmin)->post(route('admin.subscriptions.assign'), [
            'user_id'       => $this->member->id,
            'plan_id'       => $plan->id,
            'billing_cycle' => 'custom_days',
            'custom_days'   => 2,
            'amount'        => 49,
        ]);

        $response->assertRedirect();

        $this->assertDatabaseHas('subscriptions', [
            'user_id'       => $this->member->id,
            'plan_id'       => $plan->id,
            'billing_cycle' => 'days_2',
            'duration_days' => 2,
            'status'        => 'active',
        ]);
    }

    public function test_days_only_plan_triggers_new_plan_notification(): void
    {
        Cache::put('fcm_v1_bearer_token', 'mock_fcm_token', 300);
        Http::fake([
            'https://fcm.googleapis.com/*' => Http::response(['name' => 'projects/test/messages/1'], 200),
        ]);

        $plan = Plan::create([
            'name'         => 'Weekend Pass',
            'slug'         => 'weekend-pass',
            'plan_family'  => 'weekend-pass',
            'days_pricing' => [
                ['days' => 2, 'price' => 49, 'label' => '2 Days'],
            ],
            'is_active'    => true,
            'is_visible'   => true,
        ]);

        $count = app(PlanNotificationService::class)->notifyNewPlan($plan->id);

        $this->assertSame(1, $count);
        $this->assertDatabaseHas('user_notifications', [
            'user_id' => $this->member->id,
            'type'    => 'subscription',
        ]);
    }

    public function test_seven_day_only_plan_cannot_resolve_to_monthly_30_days_and_activates_for_7_days_only(): void
    {
        $plan = Plan::create([
            'name'         => '7 Days Trial Pass',
            'slug'         => 'seven-days-pass',
            'plan_family'  => 'seven-days-pass',
            'days_pricing' => [
                ['days' => 7, 'price' => 149, 'label' => '7 Days'],
            ],
            'is_active'    => true,
            'is_visible'   => true,
        ]);

        // Unconfigured 'monthly' cycle must NOT resolve to 30 days on a 7-days-only plan
        $this->assertNull($plan->resolveBillingOption('monthly'));
        $this->assertSame('days_7', $plan->getDefaultBillingCycle());

        // Checkout with unconfigured 'monthly' must fail with 422
        $badCheckout = $this->actingAs($this->member, 'sanctum')->postJson('/api/v1/subscriptions/checkout', [
            'plan'          => 'seven-days-pass',
            'billing_cycle' => 'monthly',
        ]);
        $badCheckout->assertStatus(422);

        // Checkout with 'days_7' creates duration_days = 7
        $okCheckout = $this->actingAs($this->member, 'sanctum')->postJson('/api/v1/subscriptions/checkout', [
            'plan'          => 'seven-days-pass',
            'billing_cycle' => 'days_7',
        ]);
        $okCheckout->assertStatus(200)
            ->assertJsonPath('data.billing_cycle', 'days_7')
            ->assertJsonPath('data.duration_days', 7);

        $sub = Subscription::where('user_id', $this->member->id)->latest('id')->first();
        $this->assertSame(7, (int) $sub->duration_days);

        // Simulate missing duration_days on pending row; activateFromPayment must still derive 7 days from billing_cycle
        $sub->update(['duration_days' => null]);

        $activated = app(SubscriptionService::class)->activateFromPayment(
            $this->member,
            $sub->fresh(),
            'PAY_7D_ONLY_' . time(),
            $sub->gateway_order_id
        );

        $this->assertSame('active', $activated->status);
        $this->assertSame(7, (int) $activated->duration_days);
        $this->assertSame(7, (int) $activated->starts_at->diffInDays($activated->expires_at));
        $this->assertSame(7, $activated->daysRemaining());
    }
}
