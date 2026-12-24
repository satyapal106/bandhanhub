<?php

namespace Tests\Feature\Admin;

use Tests\TestCase;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;

class GranularAdminPermissionsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Role::firstOrCreate(['name' => 'Super Admin']);
        Role::firstOrCreate(['name' => 'Admin']);
        Role::firstOrCreate(['name' => 'Support']);

        Permission::firstOrCreate(['name' => 'users.view']);
        Permission::firstOrCreate(['name' => 'users.create']);
        Permission::firstOrCreate(['name' => 'users.edit']);
        Permission::firstOrCreate(['name' => 'users.delete']);
        Permission::firstOrCreate(['name' => 'delete_users']);
        Permission::firstOrCreate(['name' => 'users.block']);
        Permission::firstOrCreate(['name' => 'users.verify']);
        Permission::firstOrCreate(['name' => 'manage_roles']);
    }

    public function test_super_admin_has_full_access_to_user_management()
    {
        $superAdmin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $superAdmin->assignRole('Super Admin');

        $user = User::factory()->create(['role' => 'user']);

        $response = $this->actingAs($superAdmin)->delete(route('admin.users.destroy', $user->id));
        $response->assertRedirect(route('admin.users.index'));
        $this->assertSoftDeleted('users', ['id' => $user->id]);
    }

    public function test_limited_admin_without_delete_permission_is_forbidden_from_deleting_users()
    {
        $limitedAdmin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $limitedAdmin->assignRole('Admin');
        $limitedAdmin->givePermissionTo('users.view');

        $user = User::factory()->create(['role' => 'user']);

        $response = $this->actingAs($limitedAdmin)->delete(route('admin.users.destroy', $user->id));
        $response->assertStatus(403);
    }

    public function test_regular_admin_cannot_delete_super_admin()
    {
        $superAdmin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $superAdmin->assignRole('Super Admin');

        $regularAdmin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $regularAdmin->assignRole('Admin');
        $regularAdmin->givePermissionTo(['users.delete', 'delete_users']);

        $response = $this->actingAs($regularAdmin)->delete(route('admin.users.destroy', $superAdmin->id));
        $response->assertStatus(403);
    }

    public function test_non_super_admin_cannot_create_or_modify_roles()
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $admin->assignRole('Admin');

        $response = $this->actingAs($admin)->post(route('admin.roles.store'), [
            'name' => 'Unauthorized Role'
        ]);

        $response->assertStatus(403);
    }

    public function test_admin_with_view_permission_can_access_user_index()
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $admin->assignRole('Admin');
        $admin->givePermissionTo('users.view');

        $response = $this->actingAs($admin)->get(route('admin.users.index'));
        $response->assertStatus(200);
    }
}
