<?php

namespace Tests\Feature\Security;

use App\Enums\AuthNextAction;
use App\Enums\UserStatus;
use App\Models\AccountDeletionLog;
use App\Models\Conversation;
use App\Models\FamilyDetail;
use App\Models\Favorite;
use App\Models\Interest;
use App\Models\Message;
use App\Models\PartnerPreference;
use App\Models\PaymentLog;
use App\Models\Photo;
use App\Models\Plan;
use App\Models\Profile;
use App\Models\RestrictedIdentifier;
use App\Models\Subscription;
use App\Models\User;
use App\Services\Account\AccountDeletionService;
use App\Services\Account\ModerationRestrictionService;
use App\Services\OtpService;
use App\Services\SmsService;
use App\Services\UserLifecycleService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AccountLifecycleTest extends TestCase
{
    use RefreshDatabase;

    protected array $sentOtps = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->sentOtps = [];
    }

    protected function mockSms(): void
    {
        $this->app->bind(SmsService::class, function () {
            $mock = \Mockery::mock(SmsService::class);
            $mock->shouldReceive('sendOtp')->andReturnUsing(function (string $phone, string $otp) {
                $clean = User::normalizePhoneValue($phone);
                $this->sentOtps[$clean] = $otp;
                return [
                    'success'     => true,
                    'statusCode'  => 200,
                    'description' => 'Mock OTP accepted',
                ];
            });
            return $mock;
        });
    }

    protected function fullRegPayload(array $overrides = []): array
    {
        return array_merge([
            'name'           => 'Aarav Sharma',
            'email'          => 'aarav.' . uniqid() . '@example.com',
            'phone'          => '9876500001',
            'gender'         => 'male',
            'profile_for'    => 'Self',
            'dob'            => '1995-05-15',
            'marital_status' => 'Never Married',
            'religion'       => 'Hindu',
            'education'      => 'Graduate',
            'occupation'     => 'Engineer',
            'country'        => 'India',
            'state'          => 'Delhi',
            'city'           => 'New Delhi',
        ], $overrides);
    }

    public function test_account_existence_and_status_are_never_exposed_before_otp_verification(): void
    {
        $this->mockSms();

        $active = User::factory()->create(['phone' => '9810000001', 'status' => 'active', 'is_active' => true]);
        $deactivated = User::factory()->create(['phone' => '9810000002', 'status' => 'deactivated', 'is_active' => false]);
        $suspended = User::factory()->create(['phone' => '9810000003', 'status' => 'suspended', 'is_active' => false]);
        $banned = User::factory()->create(['phone' => '9810000004', 'status' => 'blocked', 'is_active' => false]);

        $phones = ['9810000001', '9810000002', '9810000003', '9810000004', '9810000099'];
        foreach ($phones as $p) {
            $res = $this->postJson('/api/v1/auth/otp/send', ['phone' => $p]);
            $res->assertStatus(200)
                ->assertJsonPath('status', true);
            $this->assertArrayNotHasKey('is_registered', $res->json('data') ?? []);
            $this->assertArrayNotHasKey('account_status', $res->json() ?? []);
            $this->assertStringNotContainsString('inactive', strtolower($res->getContent()));
        }

        // Web send-otp also never leaks user_exists or status (rotate test IPs to avoid 6/min IP limiter)
        $webDeactivated = User::factory()->create(['phone' => '9820000002', 'status' => 'deactivated', 'is_active' => false]);
        $webResNew = $this->withServerVariables(['REMOTE_ADDR' => '10.10.1.1'])
            ->postJson('/login/send-otp', ['phone' => '9820000099']);
        $webResNew->assertStatus(200);
        $this->assertArrayNotHasKey('user_exists', $webResNew->json());

        $webResDeactivated = $this->withServerVariables(['REMOTE_ADDR' => '10.10.1.2'])
            ->postJson('/login/send-otp', ['phone' => $webDeactivated->phone]);
        $webResDeactivated->assertStatus(200);
        $this->assertArrayNotHasKey('user_exists', $webResDeactivated->json());
    }

    public function test_new_mobile_number_unified_otp_starts_fresh_registration_and_registers(): void
    {
        $this->mockSms();

        $send = $this->postJson('/api/v1/auth/otp/send', ['phone' => '9811100001']);
        $send->assertStatus(200);
        $challengeId = $send->json('data.challenge_id');
        $otp = $this->sentOtps['9811100001'];

        $verify = $this->postJson('/api/v1/auth/otp/verify', [
            'phone'        => '9811100001',
            'otp'          => $otp,
            'challenge_id' => $challengeId,
        ]);
        $verify->assertStatus(200)
            ->assertJsonPath('data.next_action', AuthNextAction::START_REGISTRATION->value)
            ->assertJsonPath('data.registration_step', 0);

        $regToken = $verify->json('data.registration_token');
        $this->assertNotEmpty($regToken);

        $reg = $this->postJson('/api/v1/auth/register', $this->fullRegPayload([
            'phone'              => '9811100001',
            'registration_token' => $regToken,
            'challenge_id'       => $challengeId,
        ]));
        $reg->assertStatus(201)
            ->assertJsonPath('data.next_action', AuthNextAction::LOGIN_SUCCESS->value)
            ->assertJsonPath('data.user.phone_verified', true);
    }

    public function test_active_account_and_incomplete_registration_resume_actions(): void
    {
        $this->mockSms();

        User::factory()->create(['phone' => '9811100002', 'status' => 'active', 'is_active' => true]);
        $incomplete = User::factory()->create([
            'phone'             => '9811100003',
            'status'            => UserStatus::INCOMPLETE->value,
            'is_active'         => false,
            'registration_step' => 4,
        ]);

        // Active -> LOGIN_SUCCESS
        $s1 = $this->postJson('/api/v1/auth/otp/send', ['phone' => '9811100002']);
        $v1 = $this->postJson('/api/v1/auth/otp/verify', [
            'phone'        => '9811100002',
            'otp'          => $this->sentOtps['9811100002'],
            'challenge_id' => $s1->json('data.challenge_id'),
        ]);
        $v1->assertStatus(200)
            ->assertJsonPath('data.next_action', AuthNextAction::LOGIN_SUCCESS->value);
        $this->assertNotEmpty($v1->json('data.token'));

        // Incomplete -> RESUME_REGISTRATION at step 4 (no full token yet)
        $s2 = $this->postJson('/api/v1/auth/otp/send', ['phone' => '9811100003']);
        $v2 = $this->postJson('/api/v1/auth/otp/verify', [
            'phone'        => '9811100003',
            'otp'          => $this->sentOtps['9811100003'],
            'challenge_id' => $s2->json('data.challenge_id'),
        ]);
        $v2->assertStatus(200)
            ->assertJsonPath('data.next_action', AuthNextAction::RESUME_REGISTRATION->value)
            ->assertJsonPath('data.registration_step', 4);
        $this->assertEmpty($v2->json('data.token'));
        $this->assertNotEmpty($v2->json('data.resume_token'));
    }

    public function test_temporary_deactivation_and_explicit_reactivation_flow(): void
    {
        $this->mockSms();

        $user = User::factory()->create([
            'phone'  => '9811100004',
            'gender' => 'male',
            'status' => 'active',
        ]);
        Profile::create(['user_id' => $user->id, 'religion' => 'Hindu', 'city' => 'Delhi']);
        $token = $user->createToken('Device1')->plainTextToken;

        // Deactivate temporarily
        $deact = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->postJson('/api/v1/account/deactivate', ['reason' => 'Taking a short break']);
        $deact->assertStatus(200)->assertJsonPath('status', true);

        $user->refresh();
        $this->assertSame('deactivated', $user->status);
        $this->assertFalse($user->is_active);
        $this->assertNotNull($user->deactivated_at);
        $this->assertCount(0, $user->tokens);

        // Excluded from matches while deactivated
        $viewer = User::factory()->create(['gender' => 'female', 'status' => 'active', 'is_active' => true]);
        Profile::create(['user_id' => $viewer->id, 'religion' => 'Hindu', 'city' => 'Delhi']);
        $matches = $this->actingAs($viewer, 'sanctum')->getJson('/api/v1/matches');
        $matches->assertStatus(200);
        $matchIds = collect($matches->json('data.matches'))->pluck('user.id')->all();
        $this->assertNotContains($user->id, $matchIds);

        // OTP verification returns REACTIVATION_REQUIRED WITHOUT automatically reactivating
        $s = $this->postJson('/api/v1/auth/otp/send', ['phone' => '9811100004']);
        $v = $this->postJson('/api/v1/auth/otp/verify', [
            'phone'        => '9811100004',
            'otp'          => $this->sentOtps['9811100004'],
            'challenge_id' => $s->json('data.challenge_id'),
        ]);
        $v->assertStatus(200)
            ->assertJsonPath('data.next_action', AuthNextAction::REACTIVATION_REQUIRED->value)
            ->assertJsonPath('message', 'Your account is currently deactivated. Would you like to reactivate your account?');
        $this->assertEmpty($v->json('data.token'));

        $user->refresh();
        $this->assertSame('deactivated', $user->status);

        $reactToken = $v->json('data.reactivation_token');

        // Reactivation without confirm or with forged token fails
        $this->postJson('/api/v1/account/reactivate', [
            'phone'              => '9811100004',
            'reactivation_token' => $reactToken,
            'challenge_id'       => $v->json('data.challenge_id'),
            'confirm'            => false,
        ])->assertStatus(422);

        $this->postJson('/api/v1/account/reactivate', [
            'phone'              => '9811100004',
            'reactivation_token' => str_repeat('a', 64),
            'confirm'            => true,
        ])->assertStatus(403);

        // Valid confirmation restores original User ID and profile
        $ok = $this->postJson('/api/v1/account/reactivate', [
            'phone'              => '9811100004',
            'reactivation_token' => $reactToken,
            'challenge_id'       => $v->json('data.challenge_id'),
            'confirm'            => true,
        ]);
        $ok->assertStatus(200)
            ->assertJsonPath('data.next_action', AuthNextAction::LOGIN_SUCCESS->value)
            ->assertJsonPath('data.user.id', $user->id);

        $user->refresh();
        $this->assertSame('active', $user->status);
        $this->assertTrue($user->is_active);
    }

    public function test_permanent_deletion_security_and_same_number_clean_reregistration(): void
    {
        Storage::fake('public');
        Storage::fake('local');
        $this->mockSms();

        // Create two users with rich personal, social, shared conversation, and financial records
        $user = User::factory()->create([
            'name'                => 'Rohan Old',
            'email'               => 'rohan.old@example.com',
            'phone'               => '9822200001',
            'password'            => Hash::make('OldSecret123!'),
            'gender'              => 'male',
            'status'              => 'active',
            'is_active'           => true,
            'is_verified_profile' => true,
            'profile_photo'       => 'photos/rohan_avatar.jpg',
        ]);
        Storage::disk('public')->put('photos/rohan_avatar.jpg', 'imgbytes');
        $galleryPhoto = Photo::create(['user_id' => $user->id, 'path' => 'photos/rohan_gallery.jpg', 'is_primary' => false, 'is_approved' => true]);
        Storage::disk('local')->put('photos/rohan_gallery.jpg', 'gallerybytes');

        Profile::create(['user_id' => $user->id, 'religion' => 'Hindu', 'city' => 'Pune', 'is_premium' => true]);
        FamilyDetail::create(['user_id' => $user->id, 'father_occupation' => 'Business']);
        PartnerPreference::create(['user_id' => $user->id, 'age_from' => 23, 'age_to' => 30]);

        $plan = Plan::firstOrCreate(
            ['slug' => 'gold'],
            [
                'name'          => 'Gold',
                'price'         => 999,
                'duration_days' => 90,
                'is_active'     => true,
                'is_visible'    => true,
            ]
        );
        $sub = Subscription::create([
            'user_id'        => $user->id,
            'plan_id'        => $plan->id,
            'plan_name'      => 'Gold',
            'plan'           => 'gold',
            'amount'         => 999,
            'status'         => 'active',
            'payment_status' => 'paid',
            'starts_at'      => now()->subDays(5),
            'expires_at'     => now()->addDays(85),
        ]);
        $payLog = PaymentLog::create([
            'user_id'  => $user->id,
            'order_id' => 'ORD_DEL_123',
            'gateway'  => 'razorpay',
            'event'    => 'payment.captured',
            'amount'   => 999,
            'status'   => 'success',
        ]);

        $partner = User::factory()->create(['name' => 'Priya Partner', 'gender' => 'female', 'status' => 'active', 'is_active' => true]);
        Profile::create(['user_id' => $partner->id, 'religion' => 'Hindu', 'city' => 'Pune']);
        Interest::create(['sender_id' => $user->id, 'receiver_id' => $partner->id, 'status' => 'accepted']);
        Favorite::create(['user_id' => $user->id, 'favorite_user_id' => $partner->id]);
        $conv = Conversation::create(['user_one_id' => min($user->id, $partner->id), 'user_two_id' => max($user->id, $partner->id)]);
        Message::create(['conversation_id' => $conv->id, 'sender_id' => $user->id, 'body' => 'Hello Priya']);
        Message::create(['conversation_id' => $conv->id, 'sender_id' => $partner->id, 'body' => 'Hi Rohan']);

        $oldToken = $user->createToken('PhoneA')->plainTextToken;

        // 1. Login OTP CANNOT authorize permanent deletion
        $loginSend = $this->postJson('/api/v1/auth/otp/send', ['phone' => '9822200001']);
        $loginOtp = $this->sentOtps['9822200001'];
        $this->withHeader('Authorization', 'Bearer ' . $oldToken)
            ->postJson('/api/v1/account/delete', [
                'otp'          => $loginOtp,
                'challenge_id' => $loginSend->json('data.challenge_id'),
                'confirm'      => true,
            ])->assertStatus(400);

        // 2. Request dedicated account deletion OTP
        $delSend = $this->withHeader('Authorization', 'Bearer ' . $oldToken)
            ->postJson('/api/v1/account/delete/send-otp');
        $delSend->assertStatus(200);
        $delChallengeId = $delSend->json('data.challenge_id');
        $delOtp = $this->sentOtps['9822200001'];

        // 3. Invalid OTP or missing confirm is rejected
        $this->withHeader('Authorization', 'Bearer ' . $oldToken)
            ->postJson('/api/v1/account/delete', [
                'otp'          => $delOtp === '111111' ? '222222' : '111111',
                'challenge_id' => $delChallengeId,
                'confirm'      => true,
            ])->assertStatus(400);

        $this->withHeader('Authorization', 'Bearer ' . $oldToken)
            ->postJson('/api/v1/account/delete', [
                'otp'          => $delOtp,
                'challenge_id' => $delChallengeId,
                'confirm'      => false,
            ])->assertStatus(422);

        // 4. Execute valid permanent deletion
        $delRes = $this->withHeader('Authorization', 'Bearer ' . $oldToken)
            ->postJson('/api/v1/account/delete', [
                'otp'          => $delOtp,
                'challenge_id' => $delChallengeId,
                'confirm'      => true,
                'reason_code'  => 'found_partner',
                'reason'       => 'Found match',
            ]);
        $delRes->assertStatus(200)
            ->assertJsonPath('message', 'Your account has been permanently deleted successfully.');

        // Verify PII scrubbed, photos deleted, active_phone released, financial logs preserved, shared chat preserved for partner
        $deletedRow = User::withTrashed()->find($user->id);
        $this->assertSame('deleted', $deletedRow->status);
        $this->assertNull($deletedRow->active_phone);
        $this->assertSame('deleted_' . $user->id, $deletedRow->phone);
        $this->assertNotNull($deletedRow->deleted_at);
        Storage::disk('public')->assertMissing('photos/rohan_avatar.jpg');
        Storage::disk('local')->assertMissing('photos/rohan_gallery.jpg');
        $this->assertDatabaseMissing('profiles', ['user_id' => $user->id]);
        $this->assertDatabaseMissing('family_details', ['user_id' => $user->id]);
        $this->assertDatabaseMissing('partner_preferences', ['user_id' => $user->id]);
        $this->assertDatabaseMissing('favorites', ['user_id' => $user->id]);
        $this->assertDatabaseHas('account_deletion_logs', ['user_id' => $user->id, 'reason_code' => 'found_partner', 'status' => 'completed']);
        $this->assertDatabaseHas('subscriptions', ['id' => $sub->id, 'user_id' => $user->id, 'status' => 'cancelled', 'amount' => 999]);
        $this->assertDatabaseHas('payment_logs', ['id' => $payLog->id, 'user_id' => $user->id, 'order_id' => 'ORD_DEL_123']);
        $this->assertDatabaseHas('conversations', ['id' => $conv->id]);
        $this->assertDatabaseHas('messages', ['conversation_id' => $conv->id, 'body' => 'Hi Rohan']);

        // Old token rejected (guard state reset by sending fresh request)
        $this->app['auth']->forgetGuards();
        $this->withHeader('Authorization', 'Bearer ' . $oldToken)
            ->getJson('/api/v1/auth/me')
            ->assertStatus(401);

        // Deleted account cannot login with old email+password
        $this->postJson('/api/v1/auth/login', [
            'login'    => 'rohan.old@example.com',
            'password' => 'OldSecret123!',
        ])->assertStatus(401);

        // Excluded from partner's matches
        $this->app['auth']->forgetGuards();
        $partnerMatches = $this->actingAs($partner, 'sanctum')->getJson('/api/v1/matches');
        $this->assertNotContains($user->id, collect($partnerMatches->json('data.matches'))->pluck('user.id')->all());

        // Idempotent duplicate deletion call is safe
        $dupDel = app(AccountDeletionService::class)->executePermanentDeletion($deletedRow, 'found_partner');
        $this->assertTrue($dupDel['ok']);
        $this->assertTrue($dupDel['already_deleted']);

        // 5. PRIMARY BUG FIX: Re-register with the EXACT SAME mobile number cleanly!
        $this->app['auth']->forgetGuards();
        $this->travel(65)->seconds();
        $reSend = $this->postJson('/api/v1/auth/otp/send', ['phone' => '9822200001']);
        $reSend->assertStatus(200);
        $this->assertStringNotContainsString('currently inactive', strtolower($reSend->getContent()));

        $reVerify = $this->postJson('/api/v1/auth/otp/verify', [
            'phone'        => '9822200001',
            'otp'          => $this->sentOtps['9822200001'],
            'challenge_id' => $reSend->json('data.challenge_id'),
        ]);
        $reVerify->assertStatus(200)
            ->assertJsonPath('data.next_action', AuthNextAction::START_REGISTRATION->value)
            ->assertJsonPath('data.registration_step', 0);

        $reReg = $this->postJson('/api/v1/auth/register', $this->fullRegPayload([
            'name'               => 'Rohan New',
            'email'              => 'rohan.old@example.com',
            'phone'              => '9822200001',
            'registration_token' => $reVerify->json('data.registration_token'),
            'challenge_id'       => $reSend->json('data.challenge_id'),
        ]));
        $reReg->assertStatus(201);
        $newUserId = $reReg->json('data.user.id');

        // New user ID created; zero old profile/subscription/verification inherited
        $this->assertGreaterThan($user->id, $newUserId);
        $this->assertFalse((bool) $reReg->json('data.user.is_premium'));
        $this->assertFalse((bool) $reReg->json('data.user.is_verified_profile'));
        $this->assertFalse((bool) $reReg->json('data.user.has_active_subscription'));
    }

    public function test_suspended_and_banned_restrictions_cannot_be_bypassed(): void
    {
        $this->mockSms();
        $lifecycle = app(UserLifecycleService::class);
        $restrictions = app(ModerationRestrictionService::class);

        $suspended = User::factory()->create(['phone' => '9833300001', 'status' => 'active', 'is_active' => true]);
        $lifecycle->suspendUser($suspended, null, 'Misconduct');

        // Suspended cannot reactivate or login
        $s1 = $this->postJson('/api/v1/auth/otp/send', ['phone' => '9833300001']);
        $v1 = $this->postJson('/api/v1/auth/otp/verify', [
            'phone'        => '9833300001',
            'otp'          => $this->sentOtps['9833300001'],
            'challenge_id' => $s1->json('data.challenge_id'),
        ]);
        $v1->assertStatus(403)->assertJsonPath('next_action', AuthNextAction::ACCOUNT_SUSPENDED->value);

        // Banned user deleted -> ban hash stays active -> re-registration blocked
        $banned = User::factory()->create(['phone' => '9833300002', 'status' => 'active', 'is_active' => true]);
        $lifecycle->blockAccount($banned, null, 'Fraudulent profile');
        $lifecycle->anonymizeAndDeleteUser($banned);

        $this->assertDatabaseHas('restricted_identifiers', ['source_user_id' => $banned->id, 'restriction_type' => 'banned', 'lifted_at' => null]);

        $s2 = $this->postJson('/api/v1/auth/otp/send', ['phone' => '9833300002']);
        $s2->assertStatus(200); // Never leaked before OTP verify!
        $v2 = $this->postJson('/api/v1/auth/otp/verify', [
            'phone'        => '9833300002',
            'otp'          => $this->sentOtps['9833300002'],
            'challenge_id' => $s2->json('data.challenge_id'),
        ]);
        $v2->assertStatus(403)->assertJsonPath('next_action', AuthNextAction::ACCOUNT_BANNED->value);

        // Direct registration attempt with banned phone also rejected
        $this->postJson('/api/v1/auth/register', $this->fullRegPayload(['phone' => '9833300002']))
            ->assertStatus(403)
            ->assertJsonPath('next_action', AuthNextAction::ACCOUNT_BANNED->value);

        // Admin lifting ban allows legitimate recycled number registration
        $restrictions->liftBanForPhone('9833300002', null, 'Reviewed legitimate recycled number');
        $this->travel(65)->seconds();
        $s3 = $this->postJson('/api/v1/auth/otp/send', ['phone' => '9833300002']);
        $v3 = $this->postJson('/api/v1/auth/otp/verify', [
            'phone'        => '9833300002',
            'otp'          => $this->sentOtps['9833300002'],
            'challenge_id' => $s3->json('data.challenge_id'),
        ]);
        $v3->assertStatus(200)->assertJsonPath('data.next_action', AuthNextAction::START_REGISTRATION->value);
    }

    public function test_concurrent_registration_with_same_phone_cannot_create_duplicates(): void
    {
        $first = $this->postJson('/api/v1/auth/register', $this->fullRegPayload([
            'email' => 'dup1@example.com',
            'phone' => '9844400001',
        ]));
        $first->assertStatus(201);

        $second = $this->postJson('/api/v1/auth/register', $this->fullRegPayload([
            'email' => 'dup2@example.com',
            'phone' => '9844400001',
        ]));
        $second->assertStatus(422);
        $this->assertSame(1, User::where('active_phone', '9844400001')->count());
    }

    public function test_expired_and_reused_deletion_otps_are_rejected_and_web_flow_works(): void
    {
        $this->mockSms();

        $user = User::factory()->create(['phone' => '9855500001', 'status' => 'active', 'is_active' => true]);
        $token = $user->createToken('Device')->plainTextToken;

        // Expired deletion OTP rejected
        $delSend = $this->withHeader('Authorization', 'Bearer ' . $token)->postJson('/api/v1/account/delete/send-otp');
        $delChallengeId = $delSend->json('data.challenge_id');
        $delOtp = $this->sentOtps['9855500001'];
        $this->travel(6)->minutes();

        $this->withHeader('Authorization', 'Bearer ' . $token)
            ->postJson('/api/v1/account/delete', ['otp' => $delOtp, 'challenge_id' => $delChallengeId, 'confirm' => true])
            ->assertStatus(400);

        // Fresh OTP on web -> delete account cleanly -> same phone re-registers via web OTP
        $this->app['auth']->forgetGuards();
        $this->app['auth']->shouldUse('web');
        $this->actingAs($user, 'web')->postJson('/my-profile/account/delete/send-otp')->assertStatus(200);
        $webDelOtp = $this->sentOtps['9855500001'];

        $this->actingAs($user, 'web')->postJson('/my-profile/account/delete', [
            'otp'     => $webDelOtp,
            'confirm' => true,
            'reason_code' => 'privacy_concerns',
        ])->assertStatus(200)->assertJsonPath('success', true);

        $this->assertGuest('web');

        // Web unified login with same deleted mobile redirects to START_REGISTRATION
        $this->travel(65)->seconds();
        $webSend = $this->postJson('/login/send-otp', ['phone' => '9855500001']);
        $webSend->assertStatus(200);
        $webVerify = $this->postJson('/login/verify-otp', [
            'phone'        => '9855500001',
            'otp'          => $this->sentOtps['9855500001'],
            'challenge_id' => $webSend->json('challenge_id'),
        ]);
        $webVerify->assertStatus(200)
            ->assertJsonPath('next_action', AuthNextAction::START_REGISTRATION->value);
    }

    public function test_deletion_pending_blocks_api_access_and_delayed_payment_webhook_cannot_reactivate_deleted_user(): void
    {
        $user = User::factory()->create(['phone' => '9866600001', 'status' => 'deletion_pending', 'is_active' => false]);
        $pendingToken = $user->createToken('Device')->plainTextToken;

        // Pending deletion user hitting protected API endpoint is rejected cleanly (403) and token revoked
        $this->withHeader('Authorization', 'Bearer ' . $pendingToken)
            ->getJson('/api/v1/auth/me')
            ->assertStatus(403)
            ->assertJsonPath('next_action', AuthNextAction::ACCOUNT_DELETION_PENDING->value);

        $this->app['auth']->forgetGuards();
        $this->withHeader('Authorization', 'Bearer ' . $pendingToken)
            ->getJson('/api/v1/auth/me')
            ->assertStatus(401);

        // Permanently delete a subscribed user who also has a pending checkout; delayed payment activation must NOT reactivate
        $paidUser = User::factory()->create(['phone' => '9866600002', 'status' => 'active', 'is_active' => true]);
        Profile::create(['user_id' => $paidUser->id, 'is_premium' => true, 'membership_type' => 'gold']);
        $plan = Plan::firstOrCreate(
            ['slug' => 'gold'],
            ['name' => 'Gold', 'price' => 999, 'duration_days' => 90, 'is_active' => true, 'is_visible' => true]
        );
        $pendingSub = Subscription::create([
            'user_id'        => $paidUser->id,
            'plan_id'        => $plan->id,
            'plan_name'      => 'Gold',
            'plan'           => 'gold',
            'amount'         => 999,
            'status'         => 'pending',
            'payment_status' => 'pending',
        ]);

        app(AccountDeletionService::class)->executePermanentDeletion($paidUser, 'privacy_concerns');

        // Delayed webhook / gateway callback invoking activateFromPayment must fail-closed and keep subscription cancelled
        $resultSub = app(\App\Services\SubscriptionService::class)->activateFromPayment(
            null,
            $pendingSub,
            'PAY_DELAYED_999',
            'ORD_DELAYED_999'
        );

        $this->assertSame('cancelled', $resultSub->fresh()->status);
        $this->assertDatabaseHas('users', ['id' => $paidUser->id, 'status' => 'deleted', 'active_phone' => null]);
    }

    public function test_admin_panel_lifecycle_kpis_filters_and_lift_ban_work(): void
    {
        \Spatie\Permission\Models\Role::firstOrCreate(['name' => 'Super Admin', 'guard_name' => 'web']);
        $admin = User::factory()->create(['role' => 'admin', 'status' => 'active', 'is_active' => true]);
        $admin->assignRole('Super Admin');

        $regularUser = User::factory()->create(['role' => 'user', 'status' => 'active', 'is_active' => true]);
        $active = User::factory()->create(['status' => 'active', 'is_active' => true]);
        $banned = User::factory()->create(['phone' => '9877700001', 'status' => 'blocked', 'is_active' => false, 'banned_at' => now()]);
        app(\App\Services\Account\AccountDeletionService::class)->executePermanentDeletion($banned, 'other', 'Test audit');

        // Dashboard renders lifecycle counters without exposing deleted user PII
        $dashRes = $this->actingAs($admin, 'web')->get(route('admin.dashboard'));
        $dashRes->assertStatus(200);

        // Deleted status filter & active users index
        $usersRes = $this->actingAs($admin, 'web')->get(route('admin.users.index', ['status' => 'active']));
        $usersRes->assertStatus(200);
        $usersRes->assertSee($active->name);
        $usersRes->assertDontSee('deleted+' . $banned->id . '@bandhanhub.invalid');

        // Regular user and limited admin without block/status permission cannot lift ban
        $this->actingAs($regularUser, 'web')
            ->post(route('admin.users.lift-ban'), ['phone' => '9877700001'])
            ->assertRedirect();

        $limitedAdmin = User::factory()->create(['role' => 'admin', 'status' => 'active', 'is_active' => true]);
        $this->actingAs($limitedAdmin, 'web')
            ->post(route('admin.users.lift-ban'), ['phone' => '9877700001'])
            ->assertStatus(403);

        // Authorized Super Admin can lift ban by phone
        $restriction = \App\Models\RestrictedIdentifier::active()->first();
        $this->assertNotNull($restriction);

        $this->actingAs($admin, 'web')
            ->post(route('admin.users.lift-ban'), ['phone' => '9877700001', 'notes' => 'Verified appeal'])
            ->assertRedirect();

        $this->assertNotNull($restriction->fresh()->lifted_at);
    }
}
