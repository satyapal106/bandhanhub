<?php

namespace Tests\Feature\Security;

use Tests\TestCase;
use App\Models\User;
use App\Models\BlockedUser;
use App\Models\Conversation;
use App\Models\Message;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use App\Models\Interest;
use App\Models\Subscription;

class ChatAndBlockSecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_blocked_user_cannot_send_chat_message()
    {
        $userA = User::factory()->create(['role' => 'user']);
        $userB = User::factory()->create(['role' => 'user']);

        // User A blocks User B
        BlockedUser::create([
            'user_id'    => $userA->id,
            'blocked_id' => $userB->id,
        ]);

        $conv = Conversation::create([
            'user_one_id' => $userA->id,
            'user_two_id' => $userB->id,
        ]);

        // User B attempts to message User A
        $this->actingAs($userB);
        $response = $this->post(route('chat.send', $conv->id), [
            'body' => 'Hello User A',
        ]);

        $response->assertStatus(403);
    }

    public function test_suspended_user_cannot_send_chat_message()
    {
        $userA = User::factory()->create(['role' => 'user', 'status' => 'suspended', 'is_active' => false]);
        $userB = User::factory()->create(['role' => 'user', 'status' => 'active', 'is_active' => true]);

        $conv = Conversation::create([
            'user_one_id' => $userA->id,
            'user_two_id' => $userB->id,
        ]);

        $this->actingAs($userA);
        $response = $this->post(route('chat.send', $conv->id), [
            'body' => 'Spam from suspended account',
        ]);

        // Blocked by EnsureAccountActive middleware or controller check
        $this->assertTrue(in_array($response->status(), [302, 403]));
    }

    public function test_chat_attachment_is_inaccessible_to_third_party_user()
    {
        $userA = User::factory()->create(['role' => 'user']);
        $userB = User::factory()->create(['role' => 'user']);
        $userC = User::factory()->create(['role' => 'user']); // Attacker

        $conv = Conversation::create([
            'user_one_id' => $userA->id,
            'user_two_id' => $userB->id,
        ]);

        $msg = Message::create([
            'conversation_id' => $conv->id,
            'sender_id'       => $userA->id,
            'body'            => 'Confidential file',
            'attachment'      => 'chat-attachments/' . $userA->id . '/secret_id.pdf',
        ]);

        // Third party user C attempts to download attachment
        $this->actingAs($userC);
        $response = $this->get(route('chat.attachment', $msg->id));

        $response->assertStatus(403);
    }

    public function test_subscribed_sender_triggers_firebase_locked_popup_push_to_non_subscribed_recipient()
    {
        Cache::put('fcm_v1_bearer_token', 'mock_fcm_token', 300);
        Http::fake([
            'https://fcm.googleapis.com/*' => Http::response(['name' => 'projects/test/messages/chat1'], 200),
        ]);

        $sender = User::factory()->create([
            'name'                    => 'Paid Sender',
            'role'                    => 'user',
            'status'                  => 'active',
            'is_active'               => true,
            'is_verified_profile'     => true,
            'notification_preference' => 'all',
        ]);
        Subscription::create([
            'user_id'    => $sender->id,
            'plan'       => 'gold',
            'plan_name'  => 'Gold',
            'amount'     => 999,
            'status'     => 'active',
            'starts_at'  => now()->subDay(),
            'expires_at' => now()->addMonth(),
        ]);

        $recipient = User::factory()->create([
            'name'                    => 'Free Recipient',
            'role'                    => 'user',
            'status'                  => 'active',
            'is_active'               => true,
            'notification_preference' => 'all',
            'message_privacy'         => 'all_matches',
            'fcm_token'               => 'fcm_free_recipient_token',
        ]);

        Interest::create([
            'sender_id'   => $sender->id,
            'receiver_id' => $recipient->id,
            'status'      => 'accepted',
        ]);
        Interest::create([
            'sender_id'   => $recipient->id,
            'receiver_id' => $sender->id,
            'status'      => 'accepted',
        ]);

        $conv = Conversation::create([
            'user_one_id' => min($sender->id, $recipient->id),
            'user_two_id' => max($sender->id, $recipient->id),
        ]);

        $res = $this->actingAs($sender, 'sanctum')->postJson("/api/v1/conversations/{$conv->id}/messages", [
            'message' => 'Secret private chat text',
        ]);

        $res->assertStatus(201);

        $this->assertDatabaseHas('user_notifications', [
            'user_id'      => $recipient->id,
            'from_user_id' => $sender->id,
            'type'         => 'new_message',
        ]);

        if (file_exists(storage_path('app/firebase-key.json'))) {
            Http::assertSent(function ($req) use ($conv, $sender) {
                $msg = $req['message'] ?? [];
                $data = $msg['data'] ?? [];
                $body = $msg['notification']['body'] ?? '';
                return str_contains($req->url(), 'fcm.googleapis.com')
                    && ($msg['token'] ?? '') === 'fcm_free_recipient_token'
                    && ($data['type'] ?? '') === 'new_message'
                    && ($data['is_locked'] ?? '') === 'true'
                    && ($data['screen'] ?? '') === 'SubscriptionScreen'
                    && ($data['conversation_id'] ?? '') === (string) $conv->id
                    && ($data['sender_id'] ?? '') === (string) $sender->id
                    && !str_contains($body, 'Secret private chat text');
            });
        }
    }
}
