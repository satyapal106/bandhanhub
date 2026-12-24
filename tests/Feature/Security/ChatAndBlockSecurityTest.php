<?php

namespace Tests\Feature\Security;

use Tests\TestCase;
use App\Models\User;
use App\Models\BlockedUser;
use App\Models\Conversation;
use App\Models\Message;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;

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
}
