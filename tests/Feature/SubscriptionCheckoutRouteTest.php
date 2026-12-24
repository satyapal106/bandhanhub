<?php

namespace Tests\Feature;

use App\Models\Plan;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SubscriptionCheckoutRouteTest extends TestCase
{
    use RefreshDatabase;

    public function test_get_checkout_without_plan_redirects_to_subscription_index_for_auth_user()
    {
        $user = User::factory()->create(['status' => 'active']);

        $response = $this->actingAs($user)->get(route('subscription.checkout'));

        $response->assertRedirect(route('subscription.index'));
        $response->assertSessionHas('info');
    }

    public function test_auth_user_visiting_membership_page_redirects_to_dashboard_subscription()
    {
        $user = User::factory()->create(['status' => 'active']);

        $response = $this->actingAs($user)->get(route('membership'));

        $response->assertRedirect(route('subscription.index'));
    }

    public function test_get_checkout_resumes_recent_pending_subscription()
    {
        $user = User::factory()->create(['status' => 'active']);
        $plan = Plan::firstOrCreate(
            ['slug' => 'gold'],
            [
                'name'          => 'Gold Membership',
                'monthly_price' => 499.00,
                'is_active'     => true,
            ]
        );

        $subscription = Subscription::create([
            'user_id'          => $user->id,
            'plan_id'          => $plan->id,
            'plan_name'        => $plan->name,
            'plan'             => $plan->slug,
            'amount'           => 499.00,
            'amount_paise'     => 49900,
            'currency'         => 'INR',
            'billing_cycle'    => 'monthly',
            'duration_days'    => 30,
            'status'           => 'pending',
            'payment_status'   => 'pending',
            'gateway_order_id' => 'order_test_recent',
        ]);

        $response = $this->actingAs($user)->get(route('subscription.checkout'));

        $response->assertStatus(200);
        $response->assertViewIs('pages.checkout');
        $response->assertViewHas('subscription', function ($sub) use ($subscription) {
            return $sub->id === $subscription->id;
        });
    }

    public function test_get_checkout_with_plan_query_param_renders_checkout()
    {
        $user = User::factory()->create(['status' => 'active']);
        $plan = Plan::firstOrCreate(
            ['slug' => 'gold'],
            [
                'name'          => 'Gold Membership',
                'monthly_price' => 499.00,
                'is_active'     => true,
            ]
        );

        $response = $this->actingAs($user)->get(route('subscription.checkout', [
            'plan'          => 'gold',
            'billing_cycle' => 'monthly',
        ]));

        $response->assertStatus(200);
        $response->assertViewIs('pages.checkout');
    }

    public function test_post_checkout_renders_checkout()
    {
        $user = User::factory()->create(['status' => 'active']);
        $plan = Plan::firstOrCreate(
            ['slug' => 'gold'],
            [
                'name'          => 'Gold Membership',
                'monthly_price' => 499.00,
                'is_active'     => true,
            ]
        );

        $response = $this->actingAs($user)->post(route('subscription.checkout'), [
            'plan'          => 'gold',
            'billing_cycle' => 'monthly',
        ]);

        $response->assertStatus(200);
        $response->assertViewIs('pages.checkout');
    }
}

