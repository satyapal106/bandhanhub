<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\Profile;
use App\Models\PartnerPreference;
use Illuminate\Foundation\Testing\DatabaseTransactions;

class MatchControllerTest extends TestCase
{
    use DatabaseTransactions;

    public function test_unauthenticated_user_cannot_access_matches()
    {
        $response = $this->get(route('matches.index'));
        $response->assertRedirect(route('login'));
    }

    public function test_authenticated_user_can_access_matches_page()
    {
        $user = User::factory()->create(['gender' => 'male', 'status' => 'active', 'is_active' => true, 'verification_status' => \App\Enums\VerificationStatus::VERIFIED]);
        Profile::create(['user_id' => $user->id, 'profile_for' => 'self', 'date_of_birth' => '1995-01-01', 'marital_status' => 'Never Married']);
        PartnerPreference::create(['user_id' => $user->id, 'age_from' => 18, 'age_to' => 35]);

        $candidate = User::factory()->create(['gender' => 'female', 'status' => 'active', 'is_active' => true, 'verification_status' => \App\Enums\VerificationStatus::VERIFIED]);
        Profile::create(['user_id' => $candidate->id, 'profile_for' => 'self', 'date_of_birth' => '1997-05-15', 'marital_status' => 'Never Married']);

        $response = $this->actingAs($user)->get(route('matches.index'));

        $response->assertStatus(200);
        $response->assertSee('My Matches');
        $response->assertSee('Recommended');
    }

    public function test_search_by_profile_id()
    {
        $user = User::factory()->create(['gender' => 'male', 'status' => 'active', 'is_active' => true, 'verification_status' => \App\Enums\VerificationStatus::VERIFIED]);
        Profile::create(['user_id' => $user->id, 'profile_for' => 'self', 'date_of_birth' => '1995-01-01', 'marital_status' => 'Never Married']);

        $candidate = User::factory()->create([
            'gender' => 'female',
            'status' => 'active',
            'is_active' => true,
            'verification_status' => \App\Enums\VerificationStatus::VERIFIED,
        ]);
        Profile::create(['user_id' => $candidate->id, 'profile_for' => 'self', 'date_of_birth' => '1997-05-15', 'marital_status' => 'Never Married']);

        $targetProfileId = $candidate->profile_id;

        $response = $this->actingAs($user)->get(route('matches.index', [
            'filter' => 'search',
            'search_mode' => 'profile_id',
            'profile_id_search' => $targetProfileId
        ]));

        $response->assertStatus(200);
        $response->assertSee($targetProfileId);
    }

    public function test_search_by_annual_income()
    {
        $user = User::factory()->create(['gender' => 'male', 'status' => 'active', 'is_active' => true, 'verification_status' => \App\Enums\VerificationStatus::VERIFIED]);
        Profile::create(['user_id' => $user->id, 'profile_for' => 'self', 'date_of_birth' => '1995-01-01', 'marital_status' => 'Never Married']);

        $candidate = User::factory()->create(['gender' => 'female', 'status' => 'active', 'is_active' => true, 'verification_status' => \App\Enums\VerificationStatus::VERIFIED]);
        Profile::create(['user_id' => $candidate->id, 'profile_for' => 'self', 'date_of_birth' => '1997-05-15', 'marital_status' => 'Never Married', 'annual_income' => '10-15 LPA']);

        $response = $this->actingAs($user)->get(route('matches.index', [
            'filter' => 'search',
            'search_mode' => 'criteria',
            'income' => '10-15 LPA'
        ]));

        $response->assertStatus(200);
        $response->assertSee($candidate->profile_id);
    }

}
