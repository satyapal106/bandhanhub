<?php

namespace Tests\Feature;

use App\Enums\VerificationStatus;
use App\Models\Conversation;
use App\Models\Favorite;
use App\Models\Interest;
use App\Models\PartnerPreference;
use App\Models\Profile;
use App\Models\ProfileVisitor;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AdminProfileVisibilityExclusionTest extends TestCase
{
    use RefreshDatabase;

    protected User $member;
    protected User $femaleMember;
    protected User $roleAdmin;
    protected User $spatieSuperAdmin;

    protected function setUp(): void
    {
        parent::setUp();

        Role::firstOrCreate(['name' => 'Super Admin']);
        Role::firstOrCreate(['name' => 'Admin']);

        $this->member = User::factory()->create([
            'name'                => 'Regular Groom',
            'gender'              => 'male',
            'role'                => 'user',
            'status'              => 'active',
            'is_active'           => true,
            'is_profile_paused'   => false,
            'is_fake'             => false,
            'verification_status' => VerificationStatus::VERIFIED,
        ]);
        Profile::create([
            'user_id'        => $this->member->id,
            'profile_for'    => 'self',
            'date_of_birth'  => '1995-05-10',
            'marital_status' => 'Never Married',
            'religion'       => 'Hindu',
            'city'           => 'Delhi',
        ]);
        PartnerPreference::create([
            'user_id'  => $this->member->id,
            'age_from' => 18,
            'age_to'   => 40,
        ]);

        $this->femaleMember = User::factory()->create([
            'name'                => 'Visible Bride',
            'gender'              => 'female',
            'role'                => 'user',
            'status'              => 'active',
            'is_active'           => true,
            'is_profile_paused'   => false,
            'is_fake'             => false,
            'verification_status' => VerificationStatus::VERIFIED,
        ]);
        Profile::create([
            'user_id'        => $this->femaleMember->id,
            'profile_for'    => 'self',
            'date_of_birth'  => '1997-08-15',
            'marital_status' => 'Never Married',
            'religion'       => 'Hindu',
            'city'           => 'Delhi',
        ]);

        $this->roleAdmin = User::factory()->create([
            'name'                => 'Column Admin',
            'gender'              => 'female',
            'role'                => 'admin',
            'status'              => 'active',
            'is_active'           => true,
            'is_profile_paused'   => false,
            'is_fake'             => false,
            'verification_status' => VerificationStatus::VERIFIED,
        ]);
        Profile::create([
            'user_id'        => $this->roleAdmin->id,
            'profile_for'    => 'self',
            'date_of_birth'  => '1996-02-20',
            'marital_status' => 'Never Married',
            'religion'       => 'Hindu',
            'city'           => 'Delhi',
        ]);

        // Admin identified via Spatie role even if users.role is 'user'
        $this->spatieSuperAdmin = User::factory()->create([
            'name'                => 'Spatie SuperAdmin',
            'gender'              => 'female',
            'role'                => 'user',
            'status'              => 'active',
            'is_active'           => true,
            'is_profile_paused'   => false,
            'is_fake'             => false,
            'verification_status' => VerificationStatus::VERIFIED,
        ]);
        $this->spatieSuperAdmin->assignRole('Super Admin');
        Profile::create([
            'user_id'        => $this->spatieSuperAdmin->id,
            'profile_for'    => 'self',
            'date_of_birth'  => '1996-03-10',
            'marital_status' => 'Never Married',
            'religion'       => 'Hindu',
            'city'           => 'Delhi',
        ]);
    }

    public function test_matches_search_and_dashboard_exclude_admin_profiles(): void
    {
        $matchesRes = $this->actingAs($this->member, 'sanctum')
            ->getJson('/api/v1/matches');

        $matchesRes->assertOk();
        $matchIds = collect($matchesRes->json('data.matches'))->pluck('user.id')->all();
        $this->assertContains($this->femaleMember->id, $matchIds);
        $this->assertNotContains($this->roleAdmin->id, $matchIds);
        $this->assertNotContains($this->spatieSuperAdmin->id, $matchIds);

        // Search by admin's name and explicit profile_id must return empty
        $searchByName = $this->actingAs($this->member, 'sanctum')
            ->postJson('/api/v1/search', ['keyword' => 'Column Admin']);
        $searchByName->assertOk();
        $this->assertEmpty($searchByName->json('data.results'));

        $searchById = $this->actingAs($this->member, 'sanctum')
            ->postJson('/api/v1/search', ['profile_id' => $this->spatieSuperAdmin->profile_id]);
        $searchById->assertOk();
        $this->assertEmpty($searchById->json('data.results'));

        $dashRes = $this->actingAs($this->member, 'sanctum')
            ->getJson('/api/v1/dashboard');
        $dashRes->assertOk();
        $this->assertSame(1, $dashRes->json('data.stats.potential_matches'));
    }

    public function test_direct_profile_contact_favorite_interest_and_chat_endpoints_block_admin_profiles(): void
    {
        $this->actingAs($this->member, 'sanctum')
            ->getJson("/api/v1/profiles/{$this->roleAdmin->id}")
            ->assertStatus(404);

        $this->actingAs($this->member, 'sanctum')
            ->getJson("/api/v1/profiles/{$this->spatieSuperAdmin->id}")
            ->assertStatus(404);

        $this->actingAs($this->member, 'sanctum')
            ->getJson("/api/v1/profiles/{$this->roleAdmin->id}/contact")
            ->assertStatus(404);

        $this->actingAs($this->member, 'sanctum')
            ->postJson("/api/v1/favorites/{$this->roleAdmin->id}")
            ->assertStatus(404);

        $this->actingAs($this->member, 'sanctum')
            ->postJson("/api/v1/interests/{$this->spatieSuperAdmin->id}", ['message' => 'Hi'])
            ->assertStatus(404);

        $this->actingAs($this->member, 'sanctum')
            ->postJson('/api/v1/conversations/start', ['recipient_id' => $this->roleAdmin->id])
            ->assertStatus(400);
    }

    public function test_existing_favorites_visitors_interests_and_conversations_omit_admin_users(): void
    {
        Favorite::create(['user_id' => $this->member->id, 'favorite_user_id' => $this->roleAdmin->id]);
        Favorite::create(['user_id' => $this->member->id, 'favorite_user_id' => $this->femaleMember->id]);

        ProfileVisitor::create(['profile_owner_id' => $this->member->id, 'visitor_id' => $this->spatieSuperAdmin->id]);
        ProfileVisitor::create(['profile_owner_id' => $this->member->id, 'visitor_id' => $this->femaleMember->id]);

        Interest::create(['sender_id' => $this->roleAdmin->id, 'receiver_id' => $this->member->id, 'status' => 'pending']);
        Interest::create(['sender_id' => $this->femaleMember->id, 'receiver_id' => $this->member->id, 'status' => 'pending']);

        Conversation::create([
            'user_one_id' => min($this->member->id, $this->roleAdmin->id),
            'user_two_id' => max($this->member->id, $this->roleAdmin->id),
        ]);
        Conversation::create([
            'user_one_id' => min($this->member->id, $this->femaleMember->id),
            'user_two_id' => max($this->member->id, $this->femaleMember->id),
        ]);

        // Admin viewing member profile should not record a visitor entry
        $this->actingAs($this->roleAdmin, 'sanctum')
            ->getJson("/api/v1/profiles/{$this->member->id}")
            ->assertOk();
        $this->assertDatabaseMissing('profile_visitors', [
            'profile_owner_id' => $this->member->id,
            'visitor_id'       => $this->roleAdmin->id,
        ]);

        $favRes = $this->actingAs($this->member, 'sanctum')->getJson('/api/v1/favorites')->assertOk();
        $this->assertSame([$this->femaleMember->id], collect($favRes->json('data.favorites'))->pluck('user.id')->all());

        $visRes = $this->actingAs($this->member, 'sanctum')->getJson('/api/v1/visitors')->assertOk();
        $this->assertSame([$this->femaleMember->id], collect($visRes->json('data.visitors'))->pluck('user.id')->all());
        $this->assertSame(1, $visRes->json('data.total_visits'));

        $intRes = $this->actingAs($this->member, 'sanctum')->getJson('/api/v1/interests?type=received')->assertOk();
        $this->assertSame([$this->femaleMember->id], collect($intRes->json('data.interests'))->pluck('user.id')->all());
        $this->assertSame(1, $intRes->json('data.counts.received'));

        $convRes = $this->actingAs($this->member, 'sanctum')->getJson('/api/v1/conversations')->assertOk();
        $this->assertSame([$this->femaleMember->id], collect($convRes->json('data.conversations'))->pluck('recipient.id')->all());
    }

    public function test_deleted_and_inactive_users_are_omitted_from_conversations_interests_favorites_and_visitors(): void
    {
        $deletedPartner = User::factory()->create([
            'name'      => 'Deleted User',
            'gender'    => 'female',
            'role'      => 'user',
            'status'    => 'deleted',
            'is_active' => false,
        ]);
        $deletedPartner->delete();

        $deactivatedPartner = User::factory()->create([
            'name'      => 'Paused Account',
            'gender'    => 'female',
            'role'      => 'user',
            'status'    => 'deactivated',
            'is_active' => false,
        ]);

        Conversation::create([
            'user_one_id' => min($this->member->id, $deletedPartner->id),
            'user_two_id' => max($this->member->id, $deletedPartner->id),
        ]);
        Conversation::create([
            'user_one_id' => min($this->member->id, $deactivatedPartner->id),
            'user_two_id' => max($this->member->id, $deactivatedPartner->id),
        ]);

        Interest::create(['sender_id' => $deletedPartner->id, 'receiver_id' => $this->member->id, 'status' => 'pending']);
        Favorite::create(['user_id' => $this->member->id, 'favorite_user_id' => $deletedPartner->id]);
        ProfileVisitor::create(['profile_owner_id' => $this->member->id, 'visitor_id' => $deletedPartner->id]);

        $convRes = $this->actingAs($this->member, 'sanctum')->getJson('/api/v1/conversations')->assertOk();
        $this->assertEmpty($convRes->json('data.conversations'));

        $intRes = $this->actingAs($this->member, 'sanctum')->getJson('/api/v1/interests?type=received')->assertOk();
        $this->assertEmpty($intRes->json('data.interests'));

        $favRes = $this->actingAs($this->member, 'sanctum')->getJson('/api/v1/favorites')->assertOk();
        $this->assertEmpty($favRes->json('data.favorites'));

        $visRes = $this->actingAs($this->member, 'sanctum')->getJson('/api/v1/visitors')->assertOk();
        $this->assertEmpty($visRes->json('data.visitors'));
    }
}
