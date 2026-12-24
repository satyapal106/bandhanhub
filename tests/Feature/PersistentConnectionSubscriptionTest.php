<?php

namespace Tests\Feature;

use App\Models\Subscription;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PersistentConnectionSubscriptionTest extends TestCase
{
    use RefreshDatabase;

    public function test_once_accepted_connection_persists_across_subscription_expiry_and_renewal(): void
    {
        $userA = User::factory()->create(['gender' => 'male', 'is_active' => true, 'status' => 'active']);
        $userB = User::factory()->create(['gender' => 'female', 'is_active' => true, 'status' => 'active']);

        // Give both users active paid plans
        $subA = Subscription::create([
            'user_id'    => $userA->id,
            'plan'       => 'gold',
            'plan_name'  => 'Gold',
            'amount'     => 499,
            'status'     => 'active',
            'starts_at'  => now()->subDay(),
            'expires_at' => now()->addMonth(),
        ]);
        Subscription::create([
            'user_id'    => $userB->id,
            'plan'       => 'gold',
            'plan_name'  => 'Gold',
            'amount'     => 499,
            'status'     => 'active',
            'starts_at'  => now()->subDay(),
            'expires_at' => now()->addMonth(),
        ]);

        // 1. User A sends interest to User B, User B accepts ONCE
        $sendRes = $this->actingAs($userA, 'sanctum')->postJson('/api/v1/interests', [
            'receiver_id' => $userB->id,
            'message'     => 'Hi, let us connect.',
        ]);
        $sendRes->assertStatus(201);
        $interestId = $sendRes->json('data.interest.id');

        $acceptRes = $this->actingAs($userB, 'sanctum')->putJson("/api/v1/interests/{$interestId}", [
            'action' => 'accept',
        ]);
        $acceptRes->assertStatus(200)
            ->assertJsonPath('data.is_mutually_accepted', true);

        // Duplicate reverse connect request is rejected cleanly because they are already connected
        $dupRes = $this->actingAs($userB, 'sanctum')->postJson('/api/v1/interests', [
            'receiver_id' => $userA->id,
        ]);
        $dupRes->assertStatus(400)
            ->assertJsonPath('interest_status', 'accepted')
            ->assertJsonPath('is_mutually_accepted', true);

        // Both can start conversation & chat immediately after single accept
        $convRes = $this->actingAs($userA, 'sanctum')->postJson('/api/v1/conversations/start', [
            'recipient_id' => $userB->id,
        ]);
        $convRes->assertStatus(200);
        $convId = $convRes->json('data.conversation.id');

        $this->actingAs($userA, 'sanctum')->postJson("/api/v1/conversations/{$convId}/messages", [
            'message' => 'Hello while plan is active!',
        ])->assertStatus(201);

        // 2. User A's subscription EXPIRES
        $subA->update(['status' => 'expired', 'expires_at' => now()->subMinute()]);
        $userA->refresh();

        // Chat is blocked when no active plan
        $this->actingAs($userA, 'sanctum')->postJson("/api/v1/conversations/{$convId}/messages", [
            'message' => 'Trying to chat without plan',
        ])->assertStatus(403)
            ->assertJsonPath('code', 'SUBSCRIPTION_REQUIRED');

        $this->actingAs($userA, 'sanctum')->getJson("/api/v1/conversations/{$convId}/messages")
            ->assertStatus(403)
            ->assertJsonPath('code', 'SUBSCRIPTION_REQUIRED');

        // Yet connection STILL persists as accepted / mutually accepted on profile!
        $this->actingAs($userA, 'sanctum')->getJson("/api/v1/profiles/{$userB->id}")
            ->assertStatus(200)
            ->assertJsonPath('data.is_mutually_accepted', true);

        // 3. User A renews / buys a new plan
        Subscription::create([
            'user_id'    => $userA->id,
            'plan'       => 'silver',
            'plan_name'  => 'Silver',
            'amount'     => 299,
            'status'     => 'active',
            'starts_at'  => now(),
            'expires_at' => now()->addMonth(),
        ]);

        // Chat immediately unlocks again WITHOUT re-sending or re-accepting interest!
        $this->actingAs($userA, 'sanctum')->getJson("/api/v1/conversations/{$convId}/messages")
            ->assertStatus(200)
            ->assertJsonPath('data.total', 1);

        $this->actingAs($userA, 'sanctum')->postJson("/api/v1/conversations/{$convId}/messages", [
            'message' => 'Back again after renewing plan!',
        ])->assertStatus(201);
    }
}
