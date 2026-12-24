<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ApiAuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_register_via_api(): void
    {
        $response = $this->postJson('/api/v1/auth/register', [
            // Account & Security
            'name'                  => 'Test Mobile User',
            'email'                 => 'mobileuser@example.com',
            'phone'                 => '9876543210',
            'password'              => 'Password123!',
            'password_confirmation' => 'Password123!',
            'gender'                => 'male',
            'device_name'           => 'Android Test Device',

            // Basic Information
            'profile_for'           => 'Self',
            'dob'                   => '1995-08-20',
            'marital_status'        => 'Never Married',
            'religion'              => 'Hindu',
            'mother_tongue'         => 'Hindi',
            'height'                => '5ft 10in - 177cm',
            'diet'                  => 'Vegetarian',

            // Education & Career
            'education'             => 'B.Tech / B.E.',
            'education_field'       => 'Computer Science',
            'college'               => 'IIT Delhi',
            'occupation'            => 'Software Engineer',
            'work_status'           => 'Employed',
            'company'               => 'Tech Pvt Ltd',
            'income'                => '10-15 Lakhs',
            'country'               => 'India',
            'state'                 => 'Delhi',
            'city'                  => 'New Delhi',

            // Family Details
            'family_type'           => 'Joint Family',
            'family_values'         => 'Traditional',
            'father_occupation'     => 'Retired Officer',
            'mother_occupation'     => 'Homemaker',
            'brothers_count'        => 1,
            'married_brothers'      => 0,
            'sisters_count'         => 1,
            'married_sisters'       => 1,
            'native_place'          => 'Jaipur',
            'family_location'       => 'Delhi NCR',

            // Lifestyle & About
            'smoking'               => 'Never',
            'drinking'              => 'Never',
            'hobbies'               => ['Travelling', 'Music'],
            'about'                 => 'Simple, polite, and down-to-earth person.',

            // Horoscope Details (Optional)
            'birth_time'            => '10:30',
            'birth_place'           => 'Jaipur',
            'rashi'                 => 'Mesh',
            'nakshatra'             => 'Ashwini',
            'manglik'               => 'Non-Manglik',
            'gotra'                 => 'Kashyap',

            // Partner Preferences (Optional)
            'pref_age_min'          => 21,
            'pref_age_max'          => 35,
            'pref_height_min'       => '5ft 0in',
            'pref_height_max'       => '6ft 0in',
            'pref_religion'         => ['Hindu'],
            'pref_mother_tongue'    => ['Hindi'],
            'pref_marital_status'   => ['Never Married'],
            'pref_education'        => ['Graduate', 'Post Graduate'],
            'pref_occupation'       => ['Software Engineer'],
            'pref_industry'         => ['Information Technology'],
            'pref_diet'             => 'Vegetarian',
            'pref_smoking'          => 'Never',
            'pref_drinking'         => 'Never',
        ]);

        $response->assertStatus(201)
            ->assertJsonStructure([
                'status',
                'message',
                'data' => [
                    'token',
                    'token_type',
                    'user' => [
                        'id',
                        'public_id',
                        'profile_id',
                        'name',
                        'email',
                        'phone',
                        'gender',
                        'profile',
                        'family_detail',
                        'horoscope_detail',
                    ],
                ],
            ]);

        $this->assertDatabaseHas('users', [
            'email' => 'mobileuser@example.com',
            'phone' => '9876543210',
        ]);

        $this->assertDatabaseHas('profiles', [
            'religion'        => 'Hindu',
            'marital_status'  => 'Never Married',
            'education_level' => 'B.Tech / B.E.',
            'profession'      => 'Software Engineer',
            'city'            => 'New Delhi',
        ]);

        $this->assertDatabaseHas('family_details', [
            'family_type' => 'Joint Family',
            'native_place' => 'Jaipur',
        ]);

        $this->assertDatabaseHas('horoscope_details', [
            'rashi'   => 'Mesh',
            'gotra'   => 'Kashyap',
        ]);

        $this->assertDatabaseHas('partner_preferences', [
            'age_from' => 21,
            'age_to'   => 35,
            'diet'     => 'Vegetarian',
        ]);
    }

    public function test_user_can_login_via_api_with_email(): void
    {
        $user = User::factory()->create([
            'email'     => 'login@example.com',
            'phone'     => '9123456789',
            'password'  => Hash::make('Password123!'),
            'is_active' => true,
            'status'    => 'active',
        ]);

        $response = $this->postJson('/api/v1/auth/login', [
            'login'       => 'login@example.com',
            'password'    => 'Password123!',
            'device_name' => 'Test Mobile',
        ]);

        $response->assertStatus(200)
            ->assertJsonPath('status', true)
            ->assertJsonStructure([
                'data' => ['token', 'user'],
            ]);
    }

    public function test_user_can_login_via_api_with_phone(): void
    {
        $user = User::factory()->create([
            'email'     => 'phoneuser@example.com',
            'phone'     => '9988776655',
            'password'  => Hash::make('Password123!'),
            'is_active' => true,
            'status'    => 'active',
        ]);

        $response = $this->postJson('/api/v1/auth/login', [
            'login'       => '9988776655',
            'password'    => 'Password123!',
            'device_name' => 'iPhone App',
        ]);

        $response->assertStatus(200)
            ->assertJsonPath('status', true);
    }

    public function test_login_fails_with_invalid_password(): void
    {
        $user = User::factory()->create([
            'email'     => 'wrongpass@example.com',
            'password'  => Hash::make('CorrectPassword'),
            'is_active' => true,
            'status'    => 'active',
        ]);

        $response = $this->postJson('/api/v1/auth/login', [
            'login'    => 'wrongpass@example.com',
            'password' => 'WrongPassword',
        ]);

        $response->assertStatus(401)
            ->assertJsonPath('status', false);
    }

    public function test_suspended_user_cannot_login(): void
    {
        $user = User::factory()->create([
            'email'     => 'suspended@example.com',
            'password'  => Hash::make('Password123!'),
            'is_active' => false,
            'status'    => 'suspended',
        ]);

        $response = $this->postJson('/api/v1/auth/login', [
            'login'    => 'suspended@example.com',
            'password' => 'Password123!',
        ]);

        $response->assertStatus(403)
            ->assertJsonPath('status', false);
    }

    public function test_authenticated_user_can_fetch_me_profile(): void
    {
        $user = User::factory()->create([
            'is_active' => true,
            'status'    => 'active',
        ]);

        $token = $user->createToken('TestToken')->plainTextToken;

        $response = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->getJson('/api/v1/auth/me');

        $response->assertStatus(200)
            ->assertJsonPath('status', true)
            ->assertJsonPath('data.user.id', $user->id);
    }

    public function test_user_can_logout_via_api(): void
    {
        $user = User::factory()->create([
            'is_active' => true,
            'status'    => 'active',
        ]);

        $token = $user->createToken('TestToken')->plainTextToken;

        $response = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->postJson('/api/v1/auth/logout');

        $response->assertStatus(200)
            ->assertJsonPath('status', true);

        $this->assertCount(0, $user->tokens);
    }

    public function test_user_can_request_otp_for_login(): void
    {
        $sentOtps = [];
        $this->app->bind(\App\Services\SmsService::class, function () use (&$sentOtps) {
            $mock = \Mockery::mock(\App\Services\SmsService::class);
            $mock->shouldReceive('sendOtp')->andReturnUsing(function (string $phone, string $otp) use (&$sentOtps) {
                $sentOtps[$phone] = $otp;
                return ['success' => true, 'statusCode' => 200, 'description' => 'Mock'];
            });
            return $mock;
        });

        $user = User::factory()->create([
            'phone'     => '9876543210',
            'is_active' => true,
            'status'    => 'active',
        ]);

        $response = $this->postJson('/api/v1/auth/send-otp', [
            'phone' => '9876543210',
        ]);

        $response->assertStatus(200)
            ->assertJsonPath('status', true)
            ->assertJsonPath('message', 'OTP has been sent successfully.');

        $challengeId = $response->json('data.challenge_id');
        $this->assertNotEmpty($challengeId);
        $this->assertArrayHasKey('9876543210', $sentOtps);
        $this->assertStringNotContainsString($sentOtps['9876543210'], $response->getContent());

        $challenge = \App\Models\OtpChallenge::where('challenge_id', $challengeId)->first();
        $this->assertNotNull($challenge);
        $this->assertTrue($challenge->expires_at->isFuture());
        $this->assertNotEquals($sentOtps['9876543210'], $challenge->otp_hash);

        $user->refresh();
        $this->assertNull($user->otp);
    }

    public function test_send_otp_does_not_leak_unregistered_phone_existence_before_verification(): void
    {
        $response = $this->postJson('/api/v1/auth/send-otp', [
            'phone' => '9000000000',
        ]);

        $response->assertStatus(200)
            ->assertJsonPath('status', true)
            ->assertJsonMissingPath('is_registered')
            ->assertJsonMissingPath('data.otp');
    }

    public function test_user_can_login_with_otp_via_dedicated_endpoint(): void
    {
        $sentOtps = [];
        $this->app->bind(\App\Services\SmsService::class, function () use (&$sentOtps) {
            $mock = \Mockery::mock(\App\Services\SmsService::class);
            $mock->shouldReceive('sendOtp')->andReturnUsing(function (string $phone, string $otp) use (&$sentOtps) {
                $sentOtps[$phone] = $otp;
                return ['success' => true, 'statusCode' => 200, 'description' => 'Mock'];
            });
            return $mock;
        });

        $user = User::factory()->create([
            'phone'     => '9876543210',
            'is_active' => true,
            'status'    => 'active',
        ]);

        $sendRes = $this->postJson('/api/v1/auth/send-otp', ['phone' => '9876543210']);
        $sendRes->assertStatus(200);

        $response = $this->postJson('/api/v1/auth/login-with-otp', [
            'phone'        => '9876543210',
            'otp'          => $sentOtps['9876543210'],
            'challenge_id' => $sendRes->json('data.challenge_id'),
            'device_name'  => 'Android Phone',
        ]);

        $response->assertStatus(200)
            ->assertJsonPath('status', true)
            ->assertJsonPath('message', 'Login successful.')
            ->assertJsonStructure([
                'status',
                'message',
                'data' => [
                    'token',
                    'token_type',
                    'user' => ['id', 'phone', 'phone_verified'],
                ],
            ]);

        $user->refresh();
        $this->assertNull($user->otp);
        $this->assertTrue($user->phone_verified);
    }

    public function test_user_can_login_with_otp_via_verify_otp_endpoint(): void
    {
        $sentOtps = [];
        $this->app->bind(\App\Services\SmsService::class, function () use (&$sentOtps) {
            $mock = \Mockery::mock(\App\Services\SmsService::class);
            $mock->shouldReceive('sendOtp')->andReturnUsing(function (string $phone, string $otp) use (&$sentOtps) {
                $sentOtps[$phone] = $otp;
                return ['success' => true, 'statusCode' => 200, 'description' => 'Mock'];
            });
            return $mock;
        });

        $user = User::factory()->create([
            'phone'     => '9876543210',
            'is_active' => true,
            'status'    => 'active',
        ]);

        $sendRes = $this->postJson('/api/v1/auth/send-otp', ['phone' => '9876543210']);
        $sendRes->assertStatus(200);

        $response = $this->postJson('/api/v1/auth/verify-otp', [
            'phone'        => '9876543210',
            'otp'          => $sentOtps['9876543210'],
            'challenge_id' => $sendRes->json('data.challenge_id'),
        ]);

        $response->assertStatus(200)
            ->assertJsonPath('status', true)
            ->assertJsonPath('message', 'Login successful.');
    }

    public function test_user_can_login_with_otp_via_auth_login_endpoint(): void
    {
        $sentOtps = [];
        $this->app->bind(\App\Services\SmsService::class, function () use (&$sentOtps) {
            $mock = \Mockery::mock(\App\Services\SmsService::class);
            $mock->shouldReceive('sendOtp')->andReturnUsing(function (string $phone, string $otp) use (&$sentOtps) {
                $sentOtps[$phone] = $otp;
                return ['success' => true, 'statusCode' => 200, 'description' => 'Mock'];
            });
            return $mock;
        });

        $user = User::factory()->create([
            'phone'     => '9876543210',
            'is_active' => true,
            'status'    => 'active',
        ]);

        $sendRes = $this->postJson('/api/v1/auth/send-otp', ['phone' => '9876543210']);
        $sendRes->assertStatus(200);

        $response = $this->postJson('/api/v1/auth/login', [
            'phone'        => '9876543210',
            'otp'          => $sentOtps['9876543210'],
            'challenge_id' => $sendRes->json('data.challenge_id'),
        ]);

        $response->assertStatus(200)
            ->assertJsonPath('status', true)
            ->assertJsonPath('message', 'Login successful.');
    }

    public function test_login_with_otp_fails_for_invalid_otp(): void
    {
        $sentOtps = [];
        $this->app->bind(\App\Services\SmsService::class, function () use (&$sentOtps) {
            $mock = \Mockery::mock(\App\Services\SmsService::class);
            $mock->shouldReceive('sendOtp')->andReturnUsing(function (string $phone, string $otp) use (&$sentOtps) {
                $sentOtps[$phone] = $otp;
                return ['success' => true, 'statusCode' => 200, 'description' => 'Mock'];
            });
            return $mock;
        });

        $user = User::factory()->create([
            'phone'     => '9876543210',
            'is_active' => true,
            'status'    => 'active',
        ]);

        $sendRes = $this->postJson('/api/v1/auth/send-otp', ['phone' => '9876543210']);
        $sendRes->assertStatus(200);

        $wrongOtp = $sentOtps['9876543210'] === '111111' ? '222222' : '111111';

        $response = $this->postJson('/api/v1/auth/login-with-otp', [
            'phone'        => '9876543210',
            'otp'          => $wrongOtp,
            'challenge_id' => $sendRes->json('data.challenge_id'),
        ]);

        $response->assertStatus(400)
            ->assertJsonPath('status', false);
    }

    public function test_login_with_otp_fails_for_expired_otp(): void
    {
        $sentOtps = [];
        $this->app->bind(\App\Services\SmsService::class, function () use (&$sentOtps) {
            $mock = \Mockery::mock(\App\Services\SmsService::class);
            $mock->shouldReceive('sendOtp')->andReturnUsing(function (string $phone, string $otp) use (&$sentOtps) {
                $sentOtps[$phone] = $otp;
                return ['success' => true, 'statusCode' => 200, 'description' => 'Mock'];
            });
            return $mock;
        });

        $user = User::factory()->create([
            'phone'     => '9876543210',
            'is_active' => true,
            'status'    => 'active',
        ]);

        $sendRes = $this->postJson('/api/v1/auth/send-otp', ['phone' => '9876543210']);
        $sendRes->assertStatus(200);

        $this->travel(6)->minutes();

        $response = $this->postJson('/api/v1/auth/login-with-otp', [
            'phone'        => '9876543210',
            'otp'          => $sentOtps['9876543210'],
            'challenge_id' => $sendRes->json('data.challenge_id'),
        ]);

        $response->assertStatus(400)
            ->assertJsonPath('status', false);
    }

    public function test_api_send_registration_otp_fails_when_phone_already_exists(): void
    {
        User::factory()->create([
            'phone' => '9876543210',
        ]);

        $response = $this->postJson('/api/v1/auth/send-registration-otp', [
            'phone' => '9876543210',
        ]);

        $response->assertStatus(422)
            ->assertJsonPath('status', false)
            ->assertJsonPath('already_exists', true)
            ->assertJsonPath('message', 'This mobile number is already registered. Please login.');
    }

    public function test_api_send_registration_otp_succeeds_when_phone_does_not_exist(): void
    {
        $response = $this->postJson('/api/v1/auth/send-registration-otp', [
            'phone' => '9998887776',
        ]);

        $response->assertStatus(200)
            ->assertJsonPath('status', true)
            ->assertJsonPath('message', 'OTP has been sent successfully for registration.');
    }

    public function test_api_registration_normalizes_numeric_ids_for_religion_and_marital_status(): void
    {
        $religion = \App\Models\Religion::create(['name' => 'Hindu', 'sort_order' => 1, 'is_active' => true]);
        $maritalStatus = \App\Models\MaritalStatus::create(['name' => 'Never Married', 'sort_order' => 1, 'is_active' => true]);

        $response = $this->postJson('/api/v1/auth/register', [
            'name'                  => 'ID Normalization User',
            'email'                 => 'normalizer@example.com',
            'phone'                 => '9876543999',
            'password'              => 'Password123!',
            'password_confirmation' => 'Password123!',
            'gender'                => 'female',
            'profile_for'           => 'Self',
            'dob'                   => '1996-05-15',
            'marital_status'        => $maritalStatus->id,
            'religion'              => $religion->id,
            'education'             => 'Graduate',
            'occupation'            => 'Teacher',
            'country'               => 'India',
            'state'                 => 'Delhi',
            'city'                  => 'New Delhi',
        ]);

        $response->assertStatus(201)
            ->assertJsonPath('status', true);

        $this->assertDatabaseHas('profiles', [
            'religion'       => 'Hindu',
            'marital_status' => 'Never Married',
        ]);
    }

    public function test_user_can_register_via_api_without_password(): void
    {
        \Illuminate\Support\Facades\Mail::fake();

        $response = $this->postJson('/api/v1/auth/register', [
            'name'                  => 'No Password User',
            'email'                 => 'nopassword@example.com',
            'phone'                 => '9876543111',
            'gender'                => 'male',
            'profile_for'           => 'Self',
            'dob'                   => '1994-04-10',
            'marital_status'        => 'Never Married',
            'religion'              => 'Hindu',
            'education'             => 'Graduate',
            'occupation'            => 'Software Engineer',
            'country'               => 'India',
            'state'                 => 'Delhi',
            'city'                  => 'New Delhi',
        ]);

        $response->assertStatus(201)
            ->assertJsonPath('status', true)
            ->assertJsonPath('data.login_type', 'otp')
            ->assertJsonMissingPath('data.generated_password');

        \Illuminate\Support\Facades\Mail::assertSent(\App\Mail\RegistrationWelcomeMail::class, function ($mail) {
            return $mail->hasTo('nopassword@example.com');
        });
    }

    public function test_authenticated_user_can_fetch_matches_via_api(): void
    {
        $maleUser = User::factory()->create([
            'gender'    => 'male',
            'is_active' => true,
            'status'    => 'active',
        ]);
        \App\Models\Profile::create(['user_id' => $maleUser->id, 'religion' => 'Hindu', 'city' => 'Delhi']);

        $femaleCandidate = User::factory()->create([
            'gender'    => 'female',
            'is_active' => true,
            'status'    => 'active',
        ]);
        \App\Models\Profile::create(['user_id' => $femaleCandidate->id, 'religion' => 'Hindu', 'city' => 'Delhi']);

        $token = $maleUser->createToken('TestToken')->plainTextToken;

        $response = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->getJson('/api/v1/matches');

        $response->assertStatus(200)
            ->assertJsonPath('status', true)
            ->assertJsonStructure([
                'status',
                'data' => [
                    'matches' => [
                        '*' => [
                            'user',
                            'match_score',
                            'match_reasons',
                            'is_favorited',
                        ]
                    ],
                    'current_page',
                    'total',
                ]
            ]);
    }

    public function test_authenticated_user_can_fetch_my_profile_via_api(): void
    {
        $user = User::factory()->create([
            'is_active' => true,
            'status'    => 'active',
        ]);
        \App\Models\Profile::create([
            'user_id'        => $user->id,
            'religion'       => 'Hindu',
            'marital_status' => 'Never Married',
            'city'           => 'Delhi',
        ]);

        $token = $user->createToken('TestToken')->plainTextToken;

        $response = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->getJson('/api/v1/profile');

        $response->assertStatus(200)
            ->assertJsonPath('status', true)
            ->assertJsonStructure([
                'status',
                'data' => [
                    'user',
                    'profile',
                    'family_detail',
                    'horoscope_detail',
                    'partner_preference',
                    'photos',
                    'completion',
                    'counts',
                ],
            ]);
    }

    public function test_authenticated_user_can_search_profiles_via_get_and_post_api(): void
    {
        $maleUser = User::factory()->create([
            'gender'    => 'male',
            'is_active' => true,
            'status'    => 'active',
        ]);
        \App\Models\Profile::create(['user_id' => $maleUser->id, 'religion' => 'Hindu', 'city' => 'Delhi']);

        $femaleCandidate = User::factory()->create([
            'gender'    => 'female',
            'is_active' => true,
            'status'    => 'active',
        ]);
        \App\Models\Profile::create([
            'user_id'         => $femaleCandidate->id,
            'religion'        => 'Hindu',
            'marital_status'  => 'Never Married',
            'education_level' => 'B.Tech',
            'profession'      => 'Software Engineer',
            'city'            => 'Delhi',
        ]);

        $token = $maleUser->createToken('TestToken')->plainTextToken;

        // Test GET Search
        $getResponse = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->getJson('/api/v1/search?religion=Hindu&city=Delhi');

        $getResponse->assertStatus(200)
            ->assertJsonPath('status', true)
            ->assertJsonStructure([
                'status',
                'message',
                'data' => [
                    'results' => [
                        '*' => [
                            'user',
                            'match_score',
                            'match_reasons',
                            'is_favorited',
                        ]
                    ],
                    'total',
                ]
            ]);

        // Test POST Search with JSON payload
        $postResponse = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->postJson('/api/v1/search', [
                'religion'       => 'Hindu',
                'marital_status' => 'Never Married',
                'occupation'     => 'Software Engineer',
            ]);

        $postResponse->assertStatus(200)
            ->assertJsonPath('status', true)
            ->assertJsonPath('data.total', 1);
    }

    public function test_authenticated_user_can_search_by_profile_id_and_keyword(): void
    {
        $maleUser = User::factory()->create([
            'gender'    => 'male',
            'is_active' => true,
            'status'    => 'active',
        ]);
        \App\Models\Profile::create(['user_id' => $maleUser->id, 'religion' => 'Hindu']);

        $femaleCandidate = User::factory()->create([
            'gender'    => 'female',
            'is_active' => true,
            'status'    => 'active',
        ]);
        \App\Models\Profile::create([
            'user_id'         => $femaleCandidate->id,
            'religion'        => 'Hindu',
            'marital_status'  => 'Never Married',
            'profession'      => 'Data Scientist',
            'city'            => 'Mumbai',
        ]);

        $token = $maleUser->createToken('TestToken')->plainTextToken;
        $formattedProfileId = $femaleCandidate->profile_id; // e.g. BHF00002

        // Search by exact Profile ID string
        $idResponse = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->getJson('/api/v1/search?profile_id=' . $formattedProfileId);

        $idResponse->assertStatus(200)
            ->assertJsonPath('status', true)
            ->assertJsonPath('data.total', 1)
            ->assertJsonPath('data.results.0.user.id', $femaleCandidate->id);

        // Search by Keyword
        $keywordResponse = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->postJson('/api/v1/search', [
                'keyword' => 'Data Scientist',
            ]);

        $keywordResponse->assertStatus(200)
            ->assertJsonPath('status', true)
            ->assertJsonPath('data.total', 1)
            ->assertJsonPath('data.results.0.user.id', $femaleCandidate->id);
    }

    public function test_authenticated_user_can_use_chat_api(): void
    {
        $user1 = User::factory()->create([
            'name'      => 'Sender User',
            'gender'    => 'male',
            'is_active' => true,
            'status'    => 'active',
        ]);
        $user2 = User::factory()->create([
            'name'      => 'Receiver User',
            'gender'    => 'female',
            'is_active' => true,
            'status'    => 'active',
        ]);

        $plan = \App\Models\Plan::firstOrCreate(
            ['slug' => 'gold'],
            [
                'name'          => 'Gold',
                'price'         => 999,
                'monthly_price' => 999,
                'duration_days' => 90,
                'is_active'     => true,
                'is_visible'    => true,
            ]
        );

        // Free user without subscription cannot start chat (enforced 403)
        $this->actingAs($user1, 'sanctum')
            ->postJson('/api/v1/conversations/start', [
                'recipient_id' => $user2->id,
            ])
            ->assertStatus(403)
            ->assertJsonPath('requires_subscription', true);

        // Grant active subscriptions and mutual acceptance per production chat policy
        foreach ([$user1, $user2] as $chatUser) {
            \App\Models\Subscription::create([
                'user_id'        => $chatUser->id,
                'plan_id'        => $plan->id,
                'plan_name'      => 'Gold Chat',
                'plan'           => $plan->slug,
                'amount'         => 999,
                'status'         => 'active',
                'payment_status' => 'paid',
                'starts_at'      => now()->subDay(),
                'expires_at'     => now()->addDays(30),
            ]);
        }
        \App\Models\Interest::create([
            'sender_id'   => $user1->id,
            'receiver_id' => $user2->id,
            'status'      => 'accepted',
        ]);
        \App\Models\Interest::create([
            'sender_id'   => $user2->id,
            'receiver_id' => $user1->id,
            'status'      => 'accepted',
        ]);

        // 1. Start Conversation as User 1
        $startResponse = $this->actingAs($user1, 'sanctum')
            ->postJson('/api/v1/conversations/start', [
                'recipient_id' => $user2->id,
            ]);

        $startResponse->assertStatus(200)
            ->assertJsonPath('status', true)
            ->assertJsonPath('data.conversation.recipient.id', $user2->id);

        $conversationId = $startResponse->json('data.conversation.id');

        // 2. Send Message via Conversation ID as User 1
        $sendResponse = $this->actingAs($user1, 'sanctum')
            ->postJson("/api/v1/conversations/{$conversationId}/messages", [
                'message' => 'Hello from Sender User!',
            ]);

        $sendResponse->assertStatus(201)
            ->assertJsonPath('status', true)
            ->assertJsonPath('data.message.message', 'Hello from Sender User!');

        // 3. Send Message directly via Target User ID as User 2
        $directSendResponse = $this->actingAs($user2, 'sanctum')
            ->postJson('/api/v1/chat/send', [
                'recipient_id' => $user1->id,
                'message'      => 'Hello back from Receiver User!',
            ]);

        $directSendResponse->assertStatus(201)
            ->assertJsonPath('status', true);

        // 4. Fetch Conversations List as User 1
        $listResponse = $this->actingAs($user1, 'sanctum')
            ->getJson('/api/v1/conversations');

        $listResponse->assertStatus(200)
            ->assertJsonPath('status', true)
            ->assertJsonPath('data.conversations.0.id', $conversationId);

        // 5. Fetch Messages as User 1
        $messagesResponse = $this->actingAs($user1, 'sanctum')
            ->getJson("/api/v1/conversations/{$conversationId}/messages");

        $messagesResponse->assertStatus(200)
            ->assertJsonPath('status', true)
            ->assertJsonPath('data.total', 2);

        // 6. Fetch Unread Count as User 1
        $unreadResponse = $this->actingAs($user1, 'sanctum')
            ->getJson('/api/v1/conversations/unread-count');

        $unreadResponse->assertStatus(200)
            ->assertJsonPath('status', true);
    }
}
