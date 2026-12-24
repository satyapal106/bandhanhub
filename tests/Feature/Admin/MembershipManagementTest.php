<?php

namespace Tests\Feature\Admin;

use App\Models\Plan;
use App\Models\Coupon;
use App\Models\Subscription;
use App\Models\User;
use Spatie\Permission\Models\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Tests\TestCase;
use Spatie\Activitylog\Models\Activity;

class MembershipManagementTest extends TestCase
{
    use RefreshDatabase;

    protected $superAdmin;
    protected $manager;
    protected $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->artisan('db:seed', ['--class' => 'RolePermissionSeeder']);

        $this->superAdmin = User::factory()->create(['role' => 'admin']);
        $this->superAdmin->assignRole('Super Admin');

        $this->manager = User::factory()->create(['role' => 'admin']);
        $this->manager->assignRole('Manager');

        $this->user = User::factory()->create();
    }

    public function test_super_admin_can_create_plan()
    {
        $payload = [
            'name' => 'Diamond Plan',
            'monthly_price' => 1500,
            'trial_days' => 7,
            'sort_order' => 5,
            'is_active' => 1
        ];

        $response = $this->actingAs($this->superAdmin)->post(route('admin.plans.store'), $payload);
        $response->assertRedirect(route('admin.plans.index'));
        
        $this->assertDatabaseHas('plans', [
            'name' => 'Diamond Plan',
            'monthly_price' => 1500
        ]);

        $this->assertTrue(Activity::where('description', 'like', '%Created new membership plan%')->exists());
    }

    public function test_manager_cannot_create_plan()
    {
        $response = $this->actingAs($this->manager)->post(route('admin.plans.store'), [
            'name' => 'Should Fail',
            'monthly_price' => 500,
            'trial_days' => 0,
            'sort_order' => 1
        ]);
        
        $response->assertStatus(403);
    }

    public function test_admin_can_create_coupon()
    {
        $payload = [
            'code' => 'WELCOME50',
            'type' => 'percentage',
            'discount' => 50,
            'per_user_limit' => 1,
            'is_active' => 1
        ];

        $response = $this->actingAs($this->superAdmin)->post(route('admin.coupons.store'), $payload);
        $response->assertRedirect(route('admin.coupons.index'));
        
        $this->assertDatabaseHas('coupons', [
            'code' => 'WELCOME50',
            'discount' => 50
        ]);
    }

    public function test_manager_can_assign_subscription()
    {
        $slug = 'silver_' . uniqid();
        $plan = Plan::create([
            'name' => 'Silver',
            'slug' => $slug,
            'plan_family' => $slug,
            'monthly_price' => 500,
            'sort_order' => 1
        ]);

        $response = $this->actingAs($this->manager)->post(route('admin.subscriptions.assign'), [
            'user_id' => $this->user->id,
            'plan_id' => $plan->id,
            'billing_cycle' => 'monthly',
            'amount' => 500
        ]);

        $response->assertRedirect();
        
        $this->assertDatabaseHas('subscriptions', [
            'user_id' => $this->user->id,
            'plan_id' => $plan->id,
            'status' => 'active'
        ]);

        $this->assertTrue(Activity::where('description', 'like', '%Assigned Silver plan%')->exists());
    }

    public function test_coupon_validation_logic()
    {
        $coupon = Coupon::create([
            'code' => 'FLAT100',
            'type' => 'flat',
            'discount' => 100,
            'minimum_order_amount' => 500,
            'is_active' => true
        ]);

        // Should not apply for amount < min order
        $this->assertEquals(0, $coupon->calculateDiscount(400));
        
        // Should apply for amount >= min order
        $this->assertEquals(100, $coupon->calculateDiscount(600));

        $coupon->update(['is_active' => false]);
        $this->assertEquals(0, $coupon->calculateDiscount(600));
    }
}
