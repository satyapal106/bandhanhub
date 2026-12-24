<?php

namespace Tests\Feature\Security;

use App\Models\OtpChallenge;
use App\Models\SmsLog;
use App\Models\User;
use App\Services\OtpService;
use App\Services\SmsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class OtpSecurityTest extends TestCase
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

    public function test_send_otp_api_never_leaks_otp_even_when_app_debug_is_true(): void
    {
        Config::set('app.debug', true);
        $this->mockSmsService();

        $user = User::factory()->create([
            'phone'     => '9876543210',
            'is_active' => true,
            'status'    => 'active',
        ]);

        $res = $this->postJson('/api/v1/auth/send-otp', ['phone' => $user->phone]);
        $res->assertStatus(200);

        $json = $res->json();
        $rawBody = $res->getContent();
        $issuedOtp = $this->sentOtps['9876543210'] ?? null;

        $this->assertNotNull($issuedOtp);
        $this->assertArrayNotHasKey('debug_otp', $json['data'] ?? []);
        $this->assertArrayNotHasKey('otp', $json['data'] ?? []);
        $this->assertArrayNotHasKey('code', $json['data'] ?? []);
        $this->assertStringNotContainsString((string) $issuedOtp, $rawBody);
        $this->assertNotEmpty($json['data']['challenge_id'] ?? null);
        $this->assertEquals(5, $json['data']['expires_in_minutes'] ?? null);
        $this->assertEquals(60, $json['data']['resend_cooldown_seconds'] ?? null);
    }

    public function test_sms_logs_redact_otp_digits_and_challenge_stores_hmac_hash_only(): void
    {
        Http::fake([
            '*' => Http::response(['statusCode' => 200, 'state' => 'SUBMIT_ACCEPTED', 'transactionId' => 'TX123'], 200),
        ]);
        Config::set('sms.enabled', true);

        $user = User::factory()->create([
            'phone'     => '9876500001',
            'is_active' => true,
            'status'    => 'active',
        ]);

        $otp = '654789';
        app(SmsService::class)->sendOtp($user->phone, $otp);

        $log = SmsLog::latest('id')->first();
        $this->assertNotNull($log);
        $this->assertStringNotContainsString($otp, $log->message);
        $this->assertStringContainsString('******', $log->message);
        $this->assertStringContainsString('Valid for 10 minutes.', $log->message);

        $this->mockSmsService();
        $res = $this->postJson('/api/v1/auth/send-otp', ['phone' => '9876500001']);
        $res->assertStatus(200);

        $challenge = OtpChallenge::where('challenge_id', $res->json('data.challenge_id'))->first();
        $this->assertNotNull($challenge);
        $this->assertNotEquals($this->sentOtps['9876500001'], $challenge->otp_hash);
        $this->assertSame(64, strlen($challenge->otp_hash));
    }

    public function test_manual_valid_otp_verification_succeeds_for_target_phone(): void
    {
        $this->mockSmsService();

        $user = User::factory()->create([
            'phone'     => '9811112222',
            'is_active' => true,
            'status'    => 'active',
        ]);

        $sendRes = $this->postJson('/api/v1/auth/send-otp', ['phone' => '9811112222']);
        $sendRes->assertStatus(200);

        $challengeId = $sendRes->json('data.challenge_id');
        $otp = $this->sentOtps['9811112222'];

        $verifyRes = $this->postJson('/api/v1/auth/verify-otp', [
            'phone'        => '9811112222',
            'otp'          => $otp,
            'challenge_id' => $challengeId,
        ]);

        $verifyRes->assertStatus(200)
            ->assertJsonPath('status', true)
            ->assertJsonStructure(['data' => ['token', 'user']]);
    }

    public function test_hardcoded_master_otp_and_incorrect_otp_are_rejected(): void
    {
        Config::set('app.debug', true);
        $this->mockSmsService();

        User::factory()->create([
            'phone'     => '9822223333',
            'is_active' => true,
            'status'    => 'active',
        ]);

        $sendRes = $this->postJson('/api/v1/auth/send-otp', ['phone' => '9822223333']);
        $challengeId = $sendRes->json('data.challenge_id');
        $realOtp = $this->sentOtps['9822223333'];

        $badOtp = $realOtp === '123456' ? '654321' : '123456';
        $this->postJson('/api/v1/auth/verify-otp', [
            'phone'        => '9822223333',
            'otp'          => $badOtp,
            'challenge_id' => $challengeId,
        ])->assertStatus(400)->assertJsonPath('status', false);
    }

    public function test_direct_verification_without_prior_otp_request_is_denied(): void
    {
        User::factory()->create([
            'phone'     => '9833334444',
            'is_active' => true,
            'status'    => 'active',
        ]);

        $this->postJson('/api/v1/auth/verify-otp', [
            'phone' => '9833334444',
            'otp'   => '123456',
        ])->assertStatus(400)->assertJsonPath('status', false);
    }

    public function test_expired_otp_fails_verification(): void
    {
        $this->mockSmsService();

        User::factory()->create([
            'phone'     => '9844445555',
            'is_active' => true,
            'status'    => 'active',
        ]);

        $sendRes = $this->postJson('/api/v1/auth/send-otp', ['phone' => '9844445555']);
        $challengeId = $sendRes->json('data.challenge_id');
        $otp = $this->sentOtps['9844445555'];

        $this->travel(6)->minutes();

        $this->postJson('/api/v1/auth/verify-otp', [
            'phone'        => '9844445555',
            'otp'          => $otp,
            'challenge_id' => $challengeId,
        ])->assertStatus(400)->assertJsonPath('status', false);
    }

    public function test_previously_used_otp_cannot_be_replayed_even_simultaneously(): void
    {
        $this->mockSmsService();

        User::factory()->create([
            'phone'     => '9855556666',
            'is_active' => true,
            'status'    => 'active',
        ]);

        $sendRes = $this->postJson('/api/v1/auth/send-otp', ['phone' => '9855556666']);
        $challengeId = $sendRes->json('data.challenge_id');
        $otp = $this->sentOtps['9855556666'];

        // First verification succeeds
        $this->postJson('/api/v1/auth/verify-otp', [
            'phone'        => '9855556666',
            'otp'          => $otp,
            'challenge_id' => $challengeId,
        ])->assertStatus(200);

        // Replay / second simultaneous request fails
        $this->postJson('/api/v1/auth/verify-otp', [
            'phone'        => '9855556666',
            'otp'          => $otp,
            'challenge_id' => $challengeId,
        ])->assertStatus(400)->assertJsonPath('status', false);
    }

    public function test_otp_bound_to_another_phone_or_changed_phone_fails(): void
    {
        $this->mockSmsService();

        User::factory()->create(['phone' => '9866667777', 'is_active' => true, 'status' => 'active']);
        User::factory()->create(['phone' => '9877778888', 'is_active' => true, 'status' => 'active']);

        $sendRes = $this->postJson('/api/v1/auth/send-otp', ['phone' => '9866667777']);
        $challengeId = $sendRes->json('data.challenge_id');
        $otpForUser1 = $this->sentOtps['9866667777'];

        // Attempt using user 1's OTP + challenge against user 2's phone
        $this->postJson('/api/v1/auth/verify-otp', [
            'phone'        => '9877778888',
            'otp'          => $otpForUser1,
            'challenge_id' => $challengeId,
        ])->assertStatus(400)->assertJsonPath('status', false);

        // Attempt without challenge_id against user 2's phone
        $this->postJson('/api/v1/auth/verify-otp', [
            'phone' => '9877778888',
            'otp'   => $otpForUser1,
        ])->assertStatus(400)->assertJsonPath('status', false);
    }

    public function test_resend_cooldown_is_60s_and_new_otp_invalidates_previous_otp(): void
    {
        $this->mockSmsService();

        User::factory()->create(['phone' => '9888889999', 'is_active' => true, 'status' => 'active']);

        $firstSend = $this->postJson('/api/v1/auth/send-otp', ['phone' => '9888889999']);
        $firstSend->assertStatus(200);
        $firstChallengeId = $firstSend->json('data.challenge_id');
        $firstOtp = $this->sentOtps['9888889999'];

        // Resend within 60s blocked
        $this->postJson('/api/v1/auth/resend-otp', ['phone' => '9888889999'])
            ->assertStatus(429);

        // After 61s resend succeeds and invalidates first OTP
        $this->travel(61)->seconds();
        $secondSend = $this->postJson('/api/v1/auth/resend-otp', ['phone' => '9888889999']);
        $secondSend->assertStatus(200);
        $secondChallengeId = $secondSend->json('data.challenge_id');
        $secondOtp = $this->sentOtps['9888889999'];

        // First OTP must now fail
        $this->postJson('/api/v1/auth/verify-otp', [
            'phone'        => '9888889999',
            'otp'          => $firstOtp,
            'challenge_id' => $firstChallengeId,
        ])->assertStatus(400);

        // Second OTP succeeds
        $this->postJson('/api/v1/auth/verify-otp', [
            'phone'        => '9888889999',
            'otp'          => $secondOtp,
            'challenge_id' => $secondChallengeId,
        ])->assertStatus(200);
    }

    public function test_max_5_failed_attempts_invalidates_challenge(): void
    {
        $this->mockSmsService();

        User::factory()->create(['phone' => '9899990000', 'is_active' => true, 'status' => 'active']);

        $sendRes = $this->postJson('/api/v1/auth/send-otp', ['phone' => '9899990000']);
        $challengeId = $sendRes->json('data.challenge_id');
        $realOtp = $this->sentOtps['9899990000'];
        $wrongOtp = $realOtp === '000001' ? '000002' : '000001';

        for ($i = 1; $i <= 4; $i++) {
            $this->postJson('/api/v1/auth/verify-otp', [
                'phone'        => '9899990000',
                'otp'          => $wrongOtp,
                'challenge_id' => $challengeId,
            ])->assertStatus(400);
        }

        // 5th failed attempt locks out the challenge
        $this->postJson('/api/v1/auth/verify-otp', [
            'phone'        => '9899990000',
            'otp'          => $wrongOtp,
            'challenge_id' => $challengeId,
        ])->assertStatus(429);

        // Real OTP must no longer work on that locked-out challenge
        $this->postJson('/api/v1/auth/verify-otp', [
            'phone'        => '9899990000',
            'otp'          => $realOtp,
            'challenge_id' => $challengeId,
        ])->assertStatus(400);
    }

    public function test_forgot_password_otp_does_not_leak_and_validates_securely(): void
    {
        Config::set('app.debug', true);
        $this->mockSmsService();

        $user = User::factory()->create([
            'phone'     => '9800001111',
            'is_active' => true,
            'status'    => 'active',
        ]);

        $forgotRes = $this->postJson('/api/v1/auth/forgot-password', ['phone' => '9800001111']);
        $forgotRes->assertStatus(200);
        $this->assertArrayNotHasKey('debug_otp', $forgotRes->json('data') ?? []);

        $challengeId = $forgotRes->json('data.challenge_id');
        $otp = $this->sentOtps['9800001111'];
        $this->assertStringNotContainsString($otp, $forgotRes->getContent());

        // Reject invalid OTP
        $this->postJson('/api/v1/auth/reset-password', [
            'phone'                 => '9800001111',
            'otp'                   => $otp === '123456' ? '654321' : '123456',
            'challenge_id'          => $challengeId,
            'password'              => 'NewPassword123!',
            'password_confirmation' => 'NewPassword123!',
        ])->assertStatus(422);

        // Valid OTP resets password and consumes challenge
        $this->postJson('/api/v1/auth/reset-password', [
            'phone'                 => '9800001111',
            'otp'                   => $otp,
            'challenge_id'          => $challengeId,
            'password'              => 'NewPassword123!',
            'password_confirmation' => 'NewPassword123!',
        ])->assertStatus(200);

        // Replay must fail
        $this->postJson('/api/v1/auth/reset-password', [
            'phone'                 => '9800001111',
            'otp'                   => $otp,
            'challenge_id'          => $challengeId,
            'password'              => 'AnotherPass123!',
            'password_confirmation' => 'AnotherPass123!',
        ])->assertStatus(422);
    }

    public function test_registration_phone_verified_requires_valid_server_verification_proof(): void
    {
        $this->mockSmsService();

        // Attempt registration with forged client-side verification_token
        $forgedRes = $this->postJson('/api/v1/auth/register', [
            'name'               => 'Forged User',
            'email'              => 'forged@example.com',
            'phone'              => '9811112222',
            'gender'             => 'male',
            'profile_for'        => 'Self',
            'dob'                => '1995-01-15',
            'marital_status'     => 'Never Married',
            'religion'           => 'Hindu',
            'education'          => 'Graduate',
            'occupation'         => 'Engineer',
            'country'            => 'India',
            'state'              => 'Delhi',
            'city'               => 'New Delhi',
            'verification_token' => 'forged-client-token',
            'challenge_id'       => 'forged-challenge-id',
        ]);
        $forgedRes->assertStatus(201);
        $this->assertFalse((bool) User::where('email', 'forged@example.com')->first()->phone_verified);

        // Now verify registration OTP properly and pass proof
        $sendRes = $this->postJson('/api/v1/auth/send-registration-otp', ['phone' => '9811113333']);
        $sendRes->assertStatus(200);
        $challengeId = $sendRes->json('data.challenge_id');
        $otp = $this->sentOtps['9811113333'];
        $this->assertStringNotContainsString($otp, $sendRes->getContent());

        $verifyRes = $this->postJson('/api/v1/auth/verify-registration-otp', [
            'phone'        => '9811113333',
            'otp'          => $otp,
            'challenge_id' => $challengeId,
        ]);
        $verifyRes->assertStatus(200);
        $verificationToken = $verifyRes->json('data.verification_token');
        $this->assertNotEmpty($verificationToken);

        $regRes = $this->postJson('/api/v1/auth/register', [
            'name'               => 'Verified User',
            'email'              => 'verifiedreg@example.com',
            'phone'              => '9811113333',
            'gender'             => 'female',
            'profile_for'        => 'Self',
            'dob'                => '1996-02-20',
            'marital_status'     => 'Never Married',
            'religion'           => 'Hindu',
            'education'          => 'Graduate',
            'occupation'         => 'Doctor',
            'country'            => 'India',
            'state'              => 'Delhi',
            'city'               => 'New Delhi',
            'verification_token' => $verificationToken,
            'challenge_id'       => $challengeId,
        ]);
        $regRes->assertStatus(201);
        $this->assertTrue((bool) User::where('email', 'verifiedreg@example.com')->first()->phone_verified);
    }
}
