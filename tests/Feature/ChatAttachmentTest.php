<?php

namespace Tests\Feature;

use App\Enums\VerificationStatus;
use App\Models\Conversation;
use App\Models\Interest;
use App\Models\Message;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ChatAttachmentTest extends TestCase
{
    use RefreshDatabase;

    private string $apiKey;

    protected function setUp(): void
    {
        parent::setUp();
        $this->apiKey = config('app.api_key', env('APP_API_KEY', 'bandhanhub_secret_api_key_2026'));
    }

    private function createActivePaidUser(string $gender = 'male', string $messagePrivacy = 'accepted_interest'): User
    {
        $user = User::factory()->create([
            'role'                => 'user',
            'gender'              => $gender,
            'status'              => 'active',
            'is_active'           => true,
            'verification_status' => VerificationStatus::VERIFIED,
            'message_privacy'     => $messagePrivacy,
        ]);
        $user->profile()->create(['is_premium' => true]);

        Subscription::create([
            'user_id'    => $user->id,
            'plan'       => 'gold',
            'plan_name'  => 'Gold',
            'amount'     => 999,
            'status'     => 'active',
            'starts_at'  => now()->subDay(),
            'expires_at' => now()->addMonth(),
        ]);

        return $user;
    }

    public function test_gallery_image_can_be_sent_without_text_and_streamed_via_signed_url(): void
    {
        $sender = $this->createActivePaidUser('male');
        $recipient = $this->createActivePaidUser('female');

        Interest::create([
            'sender_id'   => $sender->id,
            'receiver_id' => $recipient->id,
            'status'      => 'accepted',
        ]);

        $conversation = Conversation::create([
            'user_one_id' => min($sender->id, $recipient->id),
            'user_two_id' => max($sender->id, $recipient->id),
        ]);

        $file = UploadedFile::fake()->image('gallery_photo.jpg', 320, 320);

        Sanctum::actingAs($sender);

        $sendRes = $this->withHeaders(['X-API-KEY' => $this->apiKey])
            ->post("/api/v1/conversations/{$conversation->id}/messages", [
                'attachment' => $file,
            ]);

        $sendRes->assertStatus(201)
            ->assertJsonPath('status', true)
            ->assertJsonPath('data.message.attachment_type', 'image');

        $attachmentUrl = $sendRes->json('data.message.attachment_url');
        $storedPath = $sendRes->json('data.message.attachment');

        $this->assertNotEmpty($attachmentUrl);
        $this->assertStringContainsString('sig=', $attachmentUrl);
        $this->assertFileExists(storage_path('app/private/' . $storedPath));

        try {
            // Simulate un-headered mobile <Image> fetch using the signed URL (clearing Sanctum auth)
            $this->app['auth']->forgetGuards();
            $parsed = parse_url($attachmentUrl);
            $streamPath = ($parsed['path'] ?? '') . '?' . ($parsed['query'] ?? '');

            $streamRes = $this->get($streamPath);
            $streamRes->assertStatus(200);
            $this->assertStringStartsWith('image/', strtolower((string) $streamRes->headers->get('Content-Type')));
        } finally {
            @unlink(storage_path('app/private/' . $storedPath));
        }
    }

    public function test_unsigned_or_unauthorized_chat_attachment_stream_is_rejected(): void
    {
        $sender = $this->createActivePaidUser('male', 'all_matches');
        $recipient = $this->createActivePaidUser('female', 'all_matches');
        $outsider = $this->createActivePaidUser('male');

        $conversation = Conversation::create([
            'user_one_id' => min($sender->id, $recipient->id),
            'user_two_id' => max($sender->id, $recipient->id),
        ]);

        $msg = Message::create([
            'conversation_id' => $conversation->id,
            'sender_id'       => $sender->id,
            'body'            => '',
            'attachment'      => 'chat-attachments/test_missing.jpg',
            'attachment_type' => 'image',
        ]);

        // Unauthenticated unsigned request must fail with 401
        $unauthRes = $this->getJson("/api/v1/chat/attachment/{$msg->id}");
        $unauthRes->assertStatus(401);

        // Tampered signature must fail with 401
        $tamperedRes = $this->getJson("/api/v1/chat/attachment/{$msg->id}?v={$recipient->id}&exp=" . (time() + 3600) . "&sig=invalid_sig");
        $tamperedRes->assertStatus(401);

        // Outsider with Sanctum token must fail with 403
        Sanctum::actingAs($outsider);
        $outsiderRes = $this->getJson("/api/v1/chat/attachment/{$msg->id}");
        $outsiderRes->assertStatus(403);
    }

    public function test_all_matches_chat_attachment_is_streamable_for_active_subscribed_recipient(): void
    {
        $sender = $this->createActivePaidUser('male', 'all_matches');
        $recipient = $this->createActivePaidUser('female', 'all_matches');

        $conversation = Conversation::create([
            'user_one_id' => min($sender->id, $recipient->id),
            'user_two_id' => max($sender->id, $recipient->id),
        ]);

        $file = UploadedFile::fake()->image('gallery_png.png', 240, 240);

        Sanctum::actingAs($sender);
        $sendRes = $this->withHeaders(['X-API-KEY' => $this->apiKey])
            ->post("/api/v1/conversations/{$conversation->id}/messages", [
                'attachment' => $file,
            ]);

        $sendRes->assertStatus(201);
        $storedPath = $sendRes->json('data.message.attachment');
        $msgId = $sendRes->json('data.message.id');

        try {
            // Recipient loads messages list & gets signed URL usable cleanly
            Sanctum::actingAs($recipient);
            $listRes = $this->withHeaders(['X-API-KEY' => $this->apiKey])
                ->getJson("/api/v1/conversations/{$conversation->id}/messages");

            $listRes->assertStatus(200);
            $recipientAttUrl = $listRes->json('data.messages.0.attachment_url');
            $this->assertNotEmpty($recipientAttUrl);
            $this->assertStringContainsString("v={$recipient->id}", $recipientAttUrl);

            $this->app['auth']->forgetGuards();
            $parsed = parse_url($recipientAttUrl);
            $streamPath = ($parsed['path'] ?? '') . '?' . ($parsed['query'] ?? '');
            $this->get($streamPath)->assertStatus(200);

            // Unsigned request as recipient via Sanctum also succeeds
            Sanctum::actingAs($recipient);
            $this->get("/api/v1/chat/attachment/{$msgId}")->assertStatus(200);
        } finally {
            @unlink(storage_path('app/private/' . $storedPath));
        }
    }
}
