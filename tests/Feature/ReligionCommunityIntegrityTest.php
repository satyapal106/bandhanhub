<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\Religion;
use App\Models\Community;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

class ReligionCommunityIntegrityTest extends TestCase
{
    use RefreshDatabase;

    protected Religion $religionHindu;
    protected Religion $religionIslam;
    protected Community $communityBrahmin;
    protected Community $communitySunni;

    protected function setUp(): void
    {
        parent::setUp();

        $this->religionHindu = Religion::create(['name' => 'Hinduism', 'is_active' => true]);
        $this->religionIslam = Religion::create(['name' => 'Islam', 'is_active' => true]);

        $this->communityBrahmin = Community::create([
            'religion_id' => $this->religionHindu->id,
            'name' => 'Brahmin',
            'is_active' => true
        ]);

        $this->communitySunni = Community::create([
            'religion_id' => $this->religionIslam->id,
            'name' => 'Sunni',
            'is_active' => true
        ]);
    }

    public function test_matched_religion_and_community_passes_validation()
    {
        $response = $this->post(route('register.post'), [
            'profile_for' => 'self',
            'name' => 'Valid User',
            'gender' => 'male',
            'dob' => '1995-05-15',
            'marital_status' => 'never_married',
            'religion' => 'Hinduism',
            'community_id' => $this->communityBrahmin->id,
            'education' => 'Bachelor',
            'occupation' => 'Engineer',
            'country' => 'India',
            'state' => 'Maharashtra',
            'city' => 'Mumbai',
            'email' => 'validrel' . rand(1000, 9999) . '@example.com',
            'phone' => '9' . rand(100000000, 999999999),
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
            'terms' => '1',
        ]);

        $response->assertSessionHasNoErrors();
    }

    public function test_mismatched_religion_and_community_fails_validation()
    {
        // Hinduism selected, but Sunni community (which belongs to Islam) submitted!
        $response = $this->post(route('register.post'), [
            'profile_for' => 'self',
            'name' => 'Invalid User',
            'gender' => 'male',
            'dob' => '1995-05-15',
            'marital_status' => 'never_married',
            'religion' => 'Hinduism',
            'community_id' => $this->communitySunni->id,
            'education' => 'Bachelor',
            'occupation' => 'Engineer',
            'country' => 'India',
            'state' => 'Maharashtra',
            'city' => 'Mumbai',
            'email' => 'invalidrel' . rand(1000, 9999) . '@example.com',
            'phone' => '9' . rand(100000000, 999999999),
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
            'terms' => '1',
        ]);

        $response->assertSessionHasErrors(['community_id']);
    }

    public function test_null_community_passes_when_optional()
    {
        $response = $this->post(route('register.post'), [
            'profile_for' => 'self',
            'name' => 'Optional Comm User',
            'gender' => 'female',
            'dob' => '1996-08-20',
            'marital_status' => 'never_married',
            'religion' => 'Hinduism',
            'community_id' => null,
            'education' => 'Master',
            'occupation' => 'Doctor',
            'country' => 'India',
            'state' => 'Delhi',
            'city' => 'New Delhi',
            'email' => 'nullcomm' . rand(1000, 9999) . '@example.com',
            'phone' => '9' . rand(100000000, 999999999),
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
            'terms' => '1',
        ]);

        $response->assertSessionHasNoErrors();
    }

    public function test_non_existing_community_fails_validation()
    {
        $response = $this->post(route('register.post'), [
            'profile_for' => 'self',
            'name' => 'NonExist Comm User',
            'gender' => 'male',
            'dob' => '1994-01-01',
            'marital_status' => 'never_married',
            'religion' => 'Hinduism',
            'community_id' => 999999,
            'education' => 'Bachelor',
            'occupation' => 'Engineer',
            'country' => 'India',
            'state' => 'Maharashtra',
            'city' => 'Pune',
            'email' => 'nonexistcomm' . rand(1000, 9999) . '@example.com',
            'phone' => '9' . rand(100000000, 999999999),
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
            'terms' => '1',
        ]);

        $response->assertSessionHasErrors(['community_id']);
    }

    public function test_partner_preference_mismatched_community_ids_fails()
    {
        $user = User::factory()->create(['role' => 'user', 'is_active' => true]);

        $response = $this->actingAs($user)->patch(route('profile.update.preferences'), [
            'religion' => ['Hinduism'],
            'community_ids' => [$this->communitySunni->id],
        ]);

        $response->assertSessionHasErrors(['community_ids']);
    }
}
