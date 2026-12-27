<?php

namespace Tests\Feature;

use App\Models\OtpChallenge;
use App\Models\Plan;
use App\Models\Profile;
use App\Models\Referral;
use App\Models\SiteSetting;
use App\Models\Subscription;
use App\Models\User;
use App\Services\ReferralService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ReferralSystemTest extends TestCase
{
    use RefreshDatabase;

    protected User $superAdmin;
    protected User $referrer;
    protected Plan $silverPlan;

    protected function setUp(): void
    {
        parent::setUp();

        $this->artisan('db:seed', ['--class' => 'RolePermissionSeeder']);

        $this->superAdmin = User::factory()->create(['role' => 'admin', 'status' => 'active']);
        $this->superAdmin->assignRole('Super Admin');

        $this->silverPlan = Plan::firstOrCreate(
            ['slug' => 'silver'],
            [
                'name'          => 'Silver',
                'plan_family'   => 'silver',
                'monthly_price' => 499,
                'sort_order'    => 1,
                'is_active'     => true,
                'is_visible'    => true,
                'features'      => [
                    'view_contact'  => ['enabled' => true, 'limit' => 10, 'unlimited' => false],
                    'send_interest' => ['enabled' => true, 'limit' => 25, 'unlimited' => false],
                    'chat'          => ['enabled' => true, 'limit' => 0, 'unlimited' => true],
                ],
            ]
        );

        $this->referrer = User::factory()->create([
            'name'           => 'Referrer Rahul',
            'role'           => 'user',
            'status'         => 'active',
            'is_active'      => true,
            'is_fake'        => false,
            'phone_verified' => true,
        ]);
        Profile::create(['user_id' => $this->referrer->id, 'is_premium' => false]);
    }

    public function test_users_get_unique_referral_code_and_public_validation_works(): void
    {
        $this->assertNotEmpty($this->referrer->referral_code);
        $this->assertStringStartsWith('BH', $this->referrer->referral_code);

        $this->getJson('/api/v1/referrals/program')
            ->assertStatus(200)
            ->assertJsonPath('status', true)
            ->assertJsonPath('data.is_enabled', true)
            ->assertJsonPath('data.reward_mode', 'both')
            ->assertJsonPath('data.friend_reward_days', 2)
            ->assertJsonPath('data.referrer_reward_days', 2);

        $this->getJson('/api/v1/referrals/validate/' . $this->referrer->referral_code)
            ->assertStatus(200)
            ->assertJsonPath('status', true)
            ->assertJsonPath('data.referral_code', $this->referrer->referral_code)
            ->assertJsonPath('data.friend_reward_days', 2);

        $this->getJson('/api/v1/referrals/validate/INVALID999')
            ->assertStatus(404)
            ->assertJsonPath('status', false);
    }

    public function test_api_registration_with_referral_code_grants_2_day_trial_to_both_friend_and_referrer_immediately(): void
    {
        Storage::fake('local');

        $phone = '9876543210';
        $challengeId = (string) \Illuminate\Support\Str::uuid();

        $challenge = OtpChallenge::create([
            'challenge_id'        => $challengeId,
            'phone'               => $phone,
            'purpose'             => 'registration',
            'otp_hash'            => Hash::make('123456'),
            'consumed_at'         => now(),
            'resend_available_at' => now(),
            'expires_at'          => now()->addMinutes(10),
        ]);
        $proofToken = app(\App\Services\OtpService::class)->issuePurposeToken($challenge, 'registration');

        // Register friend WITHOUT waiting for extra profile completion — BOTH friend and referrer immediately get 2-day trial!
        $res = $this->postJson('/api/v1/auth/register', [
            'name'               => 'Friend Aman',
            'email'              => 'aman.friend@example.com',
            'phone'              => $phone,
            'gender'             => 'male',
            'profile_for'        => 'self',
            'dob'                => '1996-05-15',
            'marital_status'     => 'Never Married',
            'religion'           => 'Hindu',
            'education'          => 'B.Tech',
            'occupation'         => 'Software Engineer',
            'country'            => 'India',
            'state'              => 'Maharashtra',
            'city'               => 'Mumbai',
            'verification_token' => $proofToken,
            'challenge_id'       => $challengeId,
            'referral_code'      => $this->referrer->referral_code,
            'device_fingerprint' => 'DEVICE-AMAN-001',
        ]);

        $res->assertStatus(201)
            ->assertJsonPath('status', true)
            ->assertJsonPath('data.user.referred_by_code', $this->referrer->referral_code);

        $friend = User::where('email', 'aman.friend@example.com')->firstOrFail();

        // Friend immediately received 2 Days Free Trial
        $this->assertTrue($friend->hasActiveSubscription());
        $this->assertDatabaseHas('subscriptions', [
            'user_id'         => $friend->id,
            'billing_cycle'   => 'days_2',
            'duration_days'   => 2,
            'payment_gateway' => 'referral',
            'status'          => 'active',
        ]);

        // Referrer ALSO immediately received +2 Days Free Trial upon friend's registration
        $referral = Referral::where('referred_user_id', $friend->id)->firstOrFail();
        $this->assertSame(Referral::STATUS_COMPLETED, $referral->status);
        $this->assertNotNull($referral->friend_rewarded_at);
        $this->assertNotNull($referral->referrer_rewarded_at);
        $this->assertSame(2, $referral->friend_reward_days);
        $this->assertSame(2, $referral->referrer_reward_days);
        $this->assertTrue($this->referrer->fresh()->hasActiveSubscription());

        $this->assertDatabaseHas('subscriptions', [
            'user_id'         => $this->referrer->id,
            'billing_cycle'   => 'days_2',
            'duration_days'   => 2,
            'payment_gateway' => 'referral',
            'status'          => 'active',
        ]);
    }

    public function test_optional_profile_complete_trigger_still_works_when_configured_in_admin(): void
    {
        SiteSetting::set('referral_settings', array_merge(SiteSetting::getDefaultReferralSettings(), [
            'friend_trigger'   => 'signup_otp',
            'referrer_trigger' => 'profile_complete',
        ]), 'referral');

        $friend = User::factory()->create([
            'role'           => 'user',
            'status'         => 'active',
            'is_active'      => true,
            'phone_verified' => true,
        ]);
        Profile::create(['user_id' => $friend->id]);

        $referral = app(ReferralService::class)->registerReferral($friend, $this->referrer->referral_code);
        $this->assertSame(Referral::STATUS_FRIEND_REWARDED, $referral->status);
        $this->assertNull($referral->referrer_rewarded_at);
        $this->assertFalse($this->referrer->fresh()->hasActiveSubscription());

        // Friend adds photo + completes profile -> Referrer gets 2 Days Trial!
        $friend->update(['profile_photo' => 'photos/sample.jpg']);
        $friend->profile->update([
            'profile_for'     => 'self',
            'date_of_birth'   => '1996-05-15',
            'marital_status'  => 'Never Married',
            'religion'        => 'Hindu',
            'education_level' => 'B.Tech',
            'profession'      => 'Software Engineer',
            'country'         => 'India',
            'state'           => 'Maharashtra',
            'city'            => 'Mumbai',
            'height'          => '5ft 8in',
            'annual_income'   => '10-15 LPA',
            'diet'            => 'Vegetarian',
            'bio'             => 'Looking for a caring partner.',
        ]);
        $friend->profile->updateCompletion();

        $referral->refresh();
        $this->assertSame(Referral::STATUS_COMPLETED, $referral->status);
        $this->assertNotNull($referral->referrer_rewarded_at);
        $this->assertTrue($this->referrer->fresh()->hasActiveSubscription());
    }

    public function test_referrer_with_active_paid_plan_gets_expiry_extended_by_2_days(): void
    {
        $initialExpiry = now()->addDays(30);
        $paidSub = Subscription::create([
            'user_id'          => $this->referrer->id,
            'plan_id'          => $this->silverPlan->id,
            'plan_name'        => 'Silver',
            'plan'             => 'silver',
            'amount'           => 499,
            'billing_cycle'    => 'monthly',
            'duration_days'    => 30,
            'status'           => 'active',
            'payment_status'   => 'paid',
            'starts_at'        => now(),
            'expires_at'       => $initialExpiry,
            'next_billing_date'=> $initialExpiry,
        ]);

        // Set immediate trigger on signup for clean test
        SiteSetting::set('referral_settings', array_merge(SiteSetting::getDefaultReferralSettings(), [
            'friend_trigger'   => 'signup',
            'referrer_trigger' => 'signup',
        ]), 'referral');

        $friend = User::factory()->create([
            'role'           => 'user',
            'status'         => 'active',
            'is_active'      => true,
            'phone_verified' => true,
        ]);
        Profile::create(['user_id' => $friend->id]);

        app(ReferralService::class)->registerReferral($friend, $this->referrer->referral_code);

        $paidSub->refresh();
        $this->assertSame(32, (int) $paidSub->duration_days);
        $this->assertSame(32, (int) round(now()->diffInDays($paidSub->expires_at)));
    }

    public function test_post_signup_apply_blocks_self_referral_and_duplicate_device(): void
    {
        SiteSetting::set('referral_settings', array_merge(SiteSetting::getDefaultReferralSettings(), [
            'friend_trigger'   => 'signup',
            'referrer_trigger' => 'signup',
        ]), 'referral');

        // Self referral fails
        $this->actingAs($this->referrer, 'sanctum')
            ->postJson('/api/v1/referrals/apply', ['referral_code' => $this->referrer->referral_code])
            ->assertStatus(422);

        $friend1 = User::factory()->create(['role' => 'user', 'status' => 'active', 'is_active' => true]);
        Profile::create(['user_id' => $friend1->id]);

        $this->actingAs($friend1, 'sanctum')
            ->postJson('/api/v1/referrals/apply', [
                'referral_code'      => $this->referrer->referral_code,
                'device_fingerprint' => 'SAME-DEVICE-XYZ',
            ])
            ->assertStatus(200)
            ->assertJsonPath('status', true);

        // Second account on same device cannot claim referral
        $friend2 = User::factory()->create(['role' => 'user', 'status' => 'active', 'is_active' => true]);
        Profile::create(['user_id' => $friend2->id]);

        $this->actingAs($friend2, 'sanctum')
            ->postJson('/api/v1/referrals/apply', [
                'referral_code'      => $this->referrer->referral_code,
                'device_fingerprint' => 'SAME-DEVICE-XYZ',
            ])
            ->assertStatus(422);

        // Summary API shows stats
        $this->actingAs($this->referrer, 'sanctum')
            ->getJson('/api/v1/referrals')
            ->assertStatus(200)
            ->assertJsonPath('data.referral_code', $this->referrer->referral_code)
            ->assertJsonPath('data.play_store_url', 'https://play.google.com/store/apps/details?id=com.bandhanhub')
            ->assertJsonPath('data.share_url', 'https://play.google.com/store/apps/details?id=com.bandhanhub')
            ->assertJsonPath('data.stats.total_invited', 1)
            ->assertJsonPath('data.stats.rewarded_count', 1)
            ->assertJsonPath('data.stats.total_days_earned', 2);
    }

    public function test_admin_can_manage_referral_settings_and_approve_or_reject_referrals(): void
    {
        SiteSetting::set('referral_settings', array_merge(SiteSetting::getDefaultReferralSettings(), [
            'friend_trigger'   => 'signup_otp',
            'referrer_trigger' => 'profile_complete',
        ]), 'referral');

        $friend = User::factory()->create(['role' => 'user', 'status' => 'active', 'is_active' => true, 'phone_verified' => false]);
        Profile::create(['user_id' => $friend->id]);

        $referral = app(ReferralService::class)->registerReferral($friend, $this->referrer->referral_code);
        $this->assertSame(Referral::STATUS_PENDING, $referral->status);

        $this->actingAs($this->superAdmin)
            ->get(route('admin.referrals.index'))
            ->assertStatus(200)
            ->assertSee('Referral Program Configuration');

        $this->actingAs($this->superAdmin)
            ->post(route('admin.referrals.settings.update'), [
                'is_enabled'               => 1,
                'reward_mode'              => 'both',
                'referrer_reward_days'     => 3,
                'friend_reward_days'       => 2,
                'trial_plan_id'            => $this->silverPlan->id,
                'friend_trigger'           => 'signup_otp',
                'referrer_trigger'         => 'profile_complete',
                'min_profile_completion'   => 70,
                'require_photo_for_reward' => 1,
                'monthly_referrer_cap'     => 5,
                'share_message_template'   => 'Use code {code} for {friend_days} days free!',
            ])
            ->assertRedirect(route('admin.referrals.index'));

        $this->assertSame(3, SiteSetting::getReferralSettings()['referrer_reward_days']);

        // Manual approve
        $this->actingAs($this->superAdmin)
            ->post(route('admin.referrals.approve', $referral->id))
            ->assertRedirect();

        $referral->refresh();
        $this->assertSame(Referral::STATUS_COMPLETED, $referral->status);
        $this->assertSame(2, $referral->friend_reward_days);
        $this->assertSame(3, $referral->referrer_reward_days);

        // Reject another referral
        $friend2 = User::factory()->create(['role' => 'user', 'status' => 'active', 'is_active' => true, 'phone_verified' => false]);
        Profile::create(['user_id' => $friend2->id]);
        $referral2 = app(ReferralService::class)->registerReferral($friend2, $this->referrer->referral_code);

        $this->actingAs($this->superAdmin)
            ->post(route('admin.referrals.reject', $referral2->id), ['reason' => 'Duplicate test account'])
            ->assertRedirect();

        $this->assertSame(Referral::STATUS_REJECTED, $referral2->fresh()->status);

        // Admin manually adds referral via POST /admin/referrals
        $friend3 = User::factory()->create(['role' => 'user', 'status' => 'active', 'is_active' => true]);
        Profile::create(['user_id' => $friend3->id]);

        $this->actingAs($this->superAdmin)
            ->post(route('admin.referrals.store'), [
                'referrer_id'       => $this->referrer->id,
                'referred_user_id'  => $friend3->id,
                'grant_immediately' => 1,
            ])
            ->assertRedirect(route('admin.referrals.index'));

        $this->assertDatabaseHas('referrals', [
            'referrer_id'      => $this->referrer->id,
            'referred_user_id' => $friend3->id,
            'status'           => Referral::STATUS_COMPLETED,
        ]);
        $this->assertTrue($friend3->fresh()->hasActiveSubscription());
    }
}
