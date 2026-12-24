<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Tests\TestCase;
use App\Models\User;
use App\Models\Profile;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;
use Spatie\Activitylog\Models\Activity;

class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    protected $admin;

    protected function setUp(): void
    {
        parent::setUp();
        
        $this->artisan('db:seed', ['--class' => 'RolePermissionSeeder']);
        
        $this->admin = User::factory()->create(['role' => 'admin']);
        $this->admin->assignRole('Super Admin');
    }

    public function test_admin_can_view_users_index()
    {
        $response = $this->actingAs($this->admin)->get(route('admin.users.index'));
        $response->assertStatus(200);
        $response->assertSee('User Management');
    }

    public function test_admin_can_perform_bulk_block()
    {
        $user1 = User::factory()->create(['role' => 'user', 'status' => 'active']);
        $user2 = User::factory()->create(['role' => 'user', 'status' => 'active']);

        $response = $this->actingAs($this->admin)->postJson(route('admin.users.bulk-action'), [
            'action' => 'block',
            'ids' => [$user1->id, $user2->id]
        ]);

        $response->assertStatus(200);
        $this->assertEquals('blocked', $user1->fresh()->status);
        $this->assertEquals('blocked', $user2->fresh()->status);
    }

    public function test_admin_can_mark_user_as_fake()
    {
        $user = User::factory()->create(['role' => 'user', 'is_fake' => false]);

        $response = $this->actingAs($this->admin)->patch(route('admin.users.toggle-fake', $user->id), [
            'reason' => 'Suspicious activity'
        ]);

        $response->assertRedirect();
        
        $user->refresh();
        $this->assertTrue($user->is_fake);
        $this->assertEquals('Suspicious activity', $user->fake_reason);
        $this->assertEquals($this->admin->id, $user->fake_marked_by);
        
        // Assert activity log is created
        $this->assertDatabaseHas('activity_log', [
            'subject_id' => $user->id,
            'description' => 'Marked as Fake',
        ]);
    }
    
    public function test_admin_can_add_private_note()
    {
        $user = User::factory()->create(['role' => 'user']);

        $response = $this->actingAs($this->admin)->post(route('admin.users.add-note', $user->id), [
            'note' => 'Needs to verify identity.'
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('admin_notes', [
            'user_id' => $user->id,
            'note' => 'Needs to verify identity.',
            'created_by' => $this->admin->id
        ]);
    }
}
