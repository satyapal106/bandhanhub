<?php

namespace Tests\Feature;

use App\Models\OtpChallenge;
use App\Models\User;
use App\Services\SmsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OtpLoginTest extends TestCase
{
    use RefreshDatabase;

    protected array $sentOtps = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->sentOtps = [];
    }

    protected function mockSmsService(): void
    {
        $this->app->bind(SmsService::class, function () {
            $mock = \Mockery::mock(SmsService::class);
            $mock->shouldReceive('sendOtp')->andReturnUsing(function (string $phone, string $otp) {
                $this->sentOtps[$phone] = $otp;
                return [
                    'success'     => true,
                    'statusCode'  => 200,
                    'description' => 'Mock SMS accepted',
                ];
            });
            return $mock;
        });
    }

    public function test_login_page_can_be_rendered(): void
    {
        $response = $this->get('/login');
        $response->assertStatus(200);
        $response->assertSee('Mobile Number');
    }

    public function test_user_can_send_login_otp(): void
    {
        $this->mockSmsService();

        $user = User::factory()->create([
            'phone'     => '9876543210',
            'is_active' => true,
            'status'    => 'active',
        ]);

        $response = $this->postJson('/login/send-otp', [
            'phone' => '9876543210',
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
            ])
            ->assertJsonMissingPath('user_exists')
            ->assertJsonMissingPath('user_name');

        $issuedOtp = $this->sentOtps['9876543210'] ?? null;
        $this->assertNotNull($issuedOtp);
        $this->assertMatchesRegularExpression('/^[0-9]{6}$/', $issuedOtp);
        $this->assertStringNotContainsString($issuedOtp, $response->getContent());
        $response->assertSessionHas('login_phone', '9876543210');
        $response->assertSessionHas('login_challenge_id');
        $response->assertSessionMissing('login_otp');

        $challenge = OtpChallenge::where('challenge_id', $response->json('challenge_id'))->first();
        $this->assertNotNull($challenge);
        $this->assertSame(64, strlen($challenge->otp_hash));
        $this->assertNotEquals($issuedOtp, $challenge->otp_hash);
    }

    public function test_sending_otp_to_unregistered_number_returns_user_exists_false(): void
    {
        $this->mockSmsService();

        $response = $this->postJson('/login/send-otp', [
            'phone' => '9123456789',
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
            ])
            ->assertJsonMissingPath('user_exists')
            ->assertJsonMissingPath('user_name');

        $this->assertArrayHasKey('9123456789', $this->sentOtps);
    }

    public function test_existing_user_can_verify_otp_and_login(): void
    {
        $this->mockSmsService();

        $user = User::factory()->create([
            'phone'     => '9876543210',
            'is_active' => true,
            'status'    => 'active',
        ]);

        $sendRes = $this->postJson('/login/send-otp', [
            'phone' => '9876543210',
        ]);
        $sendRes->assertStatus(200);

        $issuedOtp   = $this->sentOtps['9876543210'];
        $challengeId = $sendRes->json('challenge_id');

        $response = $this->postJson('/login/verify-otp', [
            'phone'        => '9876543210',
            'otp'          => $issuedOtp,
            'challenge_id' => $challengeId,
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'success'       => true,
                'is_registered' => true,
            ]);

        $this->assertAuthenticatedAs($user);
    }

    public function test_static_123456_otp_is_rejected(): void
    {
        $this->mockSmsService();

        User::factory()->create([
            'phone'     => '9876543210',
            'is_active' => true,
            'status'    => 'active',
        ]);

        $sendRes = $this->postJson('/login/send-otp', [
            'phone' => '9876543210',
        ]);
        $sendRes->assertStatus(200);

        // Ensure mock did not happen to generate 123456
        $challenge = OtpChallenge::where('challenge_id', $sendRes->json('challenge_id'))->first();
        if (($this->sentOtps['9876543210'] ?? null) === '123456') {
            $this->markTestSkipped('CSPRNG randomly sampled 123456.');
        }
        $this->assertNotNull($challenge);

        $response = $this->postJson('/login/verify-otp', [
            'phone'        => '9876543210',
            'otp'          => '123456',
            'challenge_id' => $sendRes->json('challenge_id'),
        ]);

        $response->assertStatus(422)
            ->assertJson(['success' => false]);
        $this->assertGuest();
    }

    public function test_new_user_verifying_otp_redirects_to_registration(): void
    {
        $this->mockSmsService();

        $sendRes = $this->postJson('/login/send-otp', [
            'phone' => '9123456789',
        ]);
        $sendRes->assertStatus(200);

        $issuedOtp   = $this->sentOtps['9123456789'];
        $challengeId = $sendRes->json('challenge_id');

        $response = $this->postJson('/login/verify-otp', [
            'phone'        => '9123456789',
            'otp'          => $issuedOtp,
            'challenge_id' => $challengeId,
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'success'       => true,
                'is_registered' => false,
            ]);

        $response->assertSessionHas('reg_mobile_verified', true);
        $response->assertSessionHas('reg_verified_phone', '9123456789');
        $this->assertGuest();
    }

    public function test_otp_verification_fails_with_wrong_code(): void
    {
        $this->mockSmsService();

        User::factory()->create([
            'phone'     => '9876543210',
            'is_active' => true,
            'status'    => 'active',
        ]);

        $sendRes = $this->postJson('/login/send-otp', [
            'phone' => '9876543210',
        ]);
        $sendRes->assertStatus(200);

        $wrongOtp = $this->sentOtps['9876543210'] === '000000' ? '999999' : '000000';

        $response = $this->postJson('/login/verify-otp', [
            'phone'        => '9876543210',
            'otp'          => $wrongOtp,
            'challenge_id' => $sendRes->json('challenge_id'),
        ]);

        $response->assertStatus(422)
            ->assertJson(['success' => false]);
        $this->assertGuest();
    }

    public function test_otp_verification_fails_after_expiry(): void
    {
        $this->mockSmsService();

        User::factory()->create([
            'phone'     => '9876543210',
            'is_active' => true,
            'status'    => 'active',
        ]);

        $sendRes = $this->postJson('/login/send-otp', [
            'phone' => '9876543210',
        ]);
        $sendRes->assertStatus(200);

        $issuedOtp   = $this->sentOtps['9876543210'];
        $challengeId = $sendRes->json('challenge_id');

        $this->travel(6)->minutes();

        $response = $this->postJson('/login/verify-otp', [
            'phone'        => '9876543210',
            'otp'          => $issuedOtp,
            'challenge_id' => $challengeId,
        ]);

        $response->assertStatus(422)
            ->assertJson(['success' => false]);
        $this->assertGuest();
    }
}
