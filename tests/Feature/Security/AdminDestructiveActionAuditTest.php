<?php

namespace Tests\Feature\Security;

use Tests\TestCase;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;
use Spatie\Activitylog\Models\Activity;

class AdminDestructiveActionAuditTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Role::create(['name' => 'Super Admin']);
        Role::create(['name' => 'Admin']);
        Role::create(['name' => 'User']);

        Permission::create(['name' => 'edit_users']);
        Permission::create(['name' => 'delete_users']);
        Permission::create(['name' => 'manage_settings']);
    }

    public function test_admin_without_delete_permission_cannot_delete_user()
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $admin->assignRole('Admin');
        // No delete_users permission

        $user = User::factory()->create(['role' => 'user']);

        $this->actingAs($admin);
        $response = $this->delete(route('admin.users.destroy', $user->id));

        $response->assertStatus(403);
    }

    public function test_authorized_destructive_admin_action_creates_audit_log()
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $admin->assignRole('Admin');
        $admin->givePermissionTo('delete_users');

        $user = User::factory()->create(['role' => 'user']);

        $this->actingAs($admin);
        $response = $this->delete(route('admin.users.destroy', $user->id));

        $response->assertRedirect(route('admin.users.index'));

        // Verify audit log exists
        $auditLog = Activity::where('causer_id', $admin->id)->first();
        $this->assertNotNull($auditLog);
        $this->assertStringContainsString('deleted', strtolower($auditLog->description));
    }
}
