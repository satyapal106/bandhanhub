<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\Profile;
use App\Models\PartnerPreference;
use App\Models\HoroscopeDetail;
use Illuminate\Foundation\Testing\RefreshDatabase;

class RegistrationFlowTest extends TestCase
{
    use RefreshDatabase;
    public function test_user_can_access_registration_page()
    {
        $response = $this->get(route('register'));
        $response->assertStatus(200);
        $response->assertSee('BandhanHub');
    }

    public function test_registration_validation_fails_on_duplicate_email()
    {
        $existingEmail = 'user_' . uniqid() . '@example.com';
        User::factory()->create(['email' => $existingEmail]);

        $payload = [
            'step' => 1,
            'name' => 'John Doe',
            'email' => $existingEmail,
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
            'gender' => 'Male',
            'date_of_birth' => '1995-05-15',
        ];

        $response = $this->post(route('register.post'), $payload);
        $response->assertSessionHasErrors(['email']);
    }

    public function test_authenticated_user_can_update_basic_profile()
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $payload = [
            'name' => 'Updated User Name',
            'phone' => '9' . rand(100000000, 999999999),
            'religion' => 'Hindu',
            'city' => 'New Delhi',
            'state' => 'Delhi',
            'country' => 'India',
        ];

        $response = $this->patch(route('profile.update.basic'), $payload);
        $response->assertRedirect();
        $this->assertDatabaseHas('users', ['id' => $user->id, 'name' => 'Updated User Name']);
        $this->assertDatabaseHas('profiles', ['user_id' => $user->id, 'religion' => 'Hindu']);
    }

    public function test_authenticated_user_can_update_partner_preferences()
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $payload = [
            'age_from' => 22,
            'age_to' => 30,
            'religion' => ['Hindu'],
            'country' => 'India',
            'diet' => 'Vegetarian',
        ];

        $response = $this->patch(route('profile.update.preferences'), $payload);
        $response->assertRedirect();
        $this->assertDatabaseHas('partner_preferences', [
            'user_id' => $user->id,
            'age_from' => 22,
            'age_to' => 30,
            'diet' => 'Vegetarian',
        ]);
    }

    public function test_authenticated_user_can_update_horoscope()
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $payload = [
            'rashi' => 'Mesh (Aries)',
            'nakshatra' => 'Ashwini',
            'manglik' => 'Yes',
            'gotra' => 'Kashyap',
        ];

        $response = $this->patch(route('profile.update.horoscope'), $payload);
        $response->assertRedirect();
        $this->assertDatabaseHas('horoscope_details', [
            'user_id' => $user->id,
            'rashi' => 'Mesh (Aries)',
            'gotra' => 'Kashyap',
        ]);
    }

    public function test_unauthenticated_user_cannot_update_profile()
    {
        $response = $this->patch(route('profile.update.basic'), ['name' => 'Hacker']);
        $response->assertRedirect(route('login'));
    }

    public function test_successful_registration_automatically_logs_in_user()
    {
        $payload = [
            'profile_for'    => 'self',
            'name'           => 'Auto LoggedIn User',
            'gender'         => 'male',
            'dob'            => '1995-05-15',
            'marital_status' => 'Never Married',
            'religion'       => 'Hindu',
            'education'      => 'B.Tech / B.E.',
            'occupation'     => 'Private Sector / IT',
            'country'        => 'India',
            'state'          => 'Delhi',
            'city'           => 'New Delhi',
            'phone'          => '9' . rand(100000000, 999999999),
            'email'          => 'autologin_' . uniqid() . '@example.com',
            'password'       => 'Secret1234!',
            'password_confirmation' => 'Secret1234!',
            'terms'          => 'on',
        ];

        $response = $this->post(route('register.post'), $payload);

        $response->assertRedirect(route('dashboard'));
        $this->assertAuthenticated();
    }

    public function test_user_can_request_and_verify_registration_otp()
    {
        $capturedOtp = null;
        $this->app->bind(\App\Services\SmsService::class, function () use (&$capturedOtp) {
            $mock = \Mockery::mock(\App\Services\SmsService::class);
            $mock->shouldReceive('sendOtp')->andReturnUsing(function (string $phone, string $otp) use (&$capturedOtp) {
                $capturedOtp = $otp;
                return ['success' => true, 'statusCode' => 200, 'description' => 'Mock SMS sent'];
            });
            return $mock;
        });

        $phone = '9876543210';

        // 1. Send OTP
        $sendResponse = $this->postJson(route('register.send-otp'), ['phone' => $phone]);
        $sendResponse->assertStatus(200)
                     ->assertJson(['success' => true]);
        $this->assertNotNull($capturedOtp);

        // 2. Hardcoded master OTP 123456 must be rejected unless it actually matches CSPRNG OTP
        if ($capturedOtp !== '123456') {
            $this->postJson(route('register.verify-otp'), [
                'phone' => $phone,
                'otp'   => '123456',
            ])->assertStatus(422);
        }

        // 3. Verify OTP with the real issued code
        $verifyResponse = $this->postJson(route('register.verify-otp'), [
            'phone' => $phone,
            'otp'   => $capturedOtp,
        ]);
        $verifyResponse->assertStatus(200)
                       ->assertJson(['success' => true]);

        $this->assertEquals(true, session('reg_mobile_verified'));
        $this->assertEquals($phone, session('reg_verified_phone'));
    }

    public function test_send_otp_fails_if_mobile_is_already_registered()
    {
        $existingPhone = '97' . random_int(10000000, 99999999);
        User::create([
            'name'      => 'Existing User',
            'email'     => 'existing_' . uniqid() . '@example.com',
            'phone'     => $existingPhone,
            'password'  => bcrypt('Password123!'),
            'is_active' => true,
        ]);

        $response = $this->postJson(route('register.send-otp'), ['phone' => $existingPhone]);

        $response->assertStatus(422)
                 ->assertJson([
                     'success' => false,
                     'message' => 'This mobile number is already registered. Please login.',
                 ]);
    }
}
