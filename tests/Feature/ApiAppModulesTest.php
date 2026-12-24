<?php

namespace Tests\Feature;

use App\Models\Conversation;
use App\Models\Interest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ApiAppModulesTest extends TestCase
{
    use RefreshDatabase;

    public function test_can_fetch_lookups_locations_and_plans(): void
    {
        $apiKey = (string) config('app.api_key', env('APP_API_KEY', 'bandhanhub_secret_api_key_2026'));

        // Protected master data endpoints must reject requests without X-API-KEY
        $this->getJson('/api/v1/lookups')->assertStatus(401);

        $response = $this->withHeader('X-API-KEY', $apiKey)->getJson('/api/v1/lookups');
        $response->assertStatus(200)->assertJsonPath('status', true);

        $plansResponse = $this->getJson('/api/v1/plans');
        $plansResponse->assertStatus(200)->assertJsonPath('status', true);

        $locationsResponse = $this->withHeader('X-API-KEY', $apiKey)->getJson('/api/v1/locations/countries');
        $locationsResponse->assertStatus(200)->assertJsonPath('status', true);

        $storiesResponse = $this->withHeader('X-API-KEY', $apiKey)->getJson('/api/v1/success-stories');
        $storiesResponse->assertStatus(200)->assertJsonPath('status', true);
    }

    public function test_can_fetch_dashboard_and_visitors(): void
    {
        $user = User::factory()->create(['is_active' => true, 'status' => 'active']);
        $token = $user->createToken('Test')->plainTextToken;

        $dashResponse = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->getJson('/api/v1/dashboard');
        $dashResponse->assertStatus(200)->assertJsonPath('status', true);

        $visitorsResponse = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->getJson('/api/v1/visitors');
        $visitorsResponse->assertStatus(200)->assertJsonPath('status', true);
    }

    public function test_can_fetch_matches_list(): void
    {
        $male = User::factory()->create(['gender' => 'male', 'is_active' => true, 'status' => 'active']);
        User::factory()->create(['gender' => 'female', 'is_active' => true, 'status' => 'active']);

        $token = $male->createToken('Test')->plainTextToken;

        $response = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->getJson('/api/v1/matches');

        $response->assertStatus(200)
            ->assertJsonPath('status', true);
    }

    public function test_can_send_and_accept_interest(): void
    {
        $userA = User::factory()->create(['gender' => 'male', 'is_active' => true, 'status' => 'active']);
        $userB = User::factory()->create(['gender' => 'female', 'is_active' => true, 'status' => 'active']);

        $tokenA = $userA->createToken('TestA')->plainTextToken;

        // User A sends interest to User B
        $sendResponse = $this->withHeader('Authorization', 'Bearer ' . $tokenA)
            ->postJson('/api/v1/interests', [
                'receiver_id' => $userB->id,
                'message'     => 'Hi, I liked your profile.',
            ]);

        $sendResponse->assertStatus(201)
            ->assertJsonPath('status', true);

        $interestId = $sendResponse->json('data.interest.id');

        // Unsubscribed recipient cannot accept interest (403 subscription guard preserved)
        $this->app['auth']->forgetGuards();
        $tokenB = $userB->createToken('TestB')->plainTextToken;
        $this->withHeader('Authorization', 'Bearer ' . $tokenB)
            ->putJson('/api/v1/interests/' . $interestId, [
                'action' => 'accept',
            ])
            ->assertStatus(403)
            ->assertJsonPath('requires_subscription', true);

        // With active subscription and mutual interest accepted, conversation unlocks
        $plan = \App\Models\Plan::firstOrCreate(
            ['slug' => 'gold'],
            ['name' => 'Gold', 'price' => 999, 'monthly_price' => 999, 'duration_days' => 90, 'is_active' => true, 'is_visible' => true]
        );
        \App\Models\Subscription::create([
            'user_id' => $userB->id, 'plan_id' => $plan->id, 'plan_name' => 'Gold', 'plan' => $plan->slug,
            'amount' => 999, 'status' => 'active', 'payment_status' => 'paid', 'starts_at' => now()->subDay(), 'expires_at' => now()->addDays(30),
        ]);
        Interest::create(['sender_id' => $userB->id, 'receiver_id' => $userA->id, 'status' => 'accepted']);

        // User B accepts interest
        $acceptResponse = $this->withHeader('Authorization', 'Bearer ' . $tokenB)
            ->putJson('/api/v1/interests/' . $interestId, [
                'action' => 'accept',
            ]);

        $acceptResponse->assertStatus(200)
            ->assertJsonPath('status', true);

        $this->assertDatabaseHas('conversations', [
            'interest_id' => $interestId,
        ]);
    }

    public function test_can_toggle_favorite(): void
    {
        $userA = User::factory()->create(['is_active' => true, 'status' => 'active']);
        $userB = User::factory()->create(['is_active' => true, 'status' => 'active']);

        $tokenA = $userA->createToken('TestA')->plainTextToken;

        // Toggle On
        $response1 = $this->withHeader('Authorization', 'Bearer ' . $tokenA)
            ->postJson('/api/v1/favorites/' . $userB->id);
        $response1->assertStatus(201)->assertJsonPath('is_favorited', true);

        // Toggle Off
        $response2 = $this->withHeader('Authorization', 'Bearer ' . $tokenA)
            ->postJson('/api/v1/favorites/' . $userB->id);
        $response2->assertStatus(200)->assertJsonPath('is_favorited', false);
    }

    public function test_can_create_support_ticket(): void
    {
        $user = User::factory()->create(['is_active' => true, 'status' => 'active']);
        $token = $user->createToken('Test')->plainTextToken;

        $response = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->postJson('/api/v1/support-tickets', [
                'subject'  => 'Need help with verification',
                'category' => 'verification',
                'priority' => 'high',
                'message'  => 'Please verify my identity document.',
            ]);

        $response->assertStatus(201)
            ->assertJsonPath('status', true);

        $this->assertDatabaseHas('support_tickets', [
            'user_id' => $user->id,
            'subject' => 'Need help with verification',
        ]);
    }
}
