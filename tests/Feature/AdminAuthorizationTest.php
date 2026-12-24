<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;

class AdminAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Seed roles & permissions
        Role::create(['name' => 'Super Admin']);
        Role::create(['name' => 'Admin']);
        Role::create(['name' => 'User']);

        Permission::create(['name' => 'view_users']);
        Permission::create(['name' => 'edit_users']);
        Permission::create(['name' => 'delete_users']);
        Permission::create(['name' => 'verify_users']);
        Permission::create(['name' => 'activate_users']);
    }

    public function test_super_admin_cannot_be_deleted_by_regular_admin()
    {
        $superAdmin = User::factory()->create(['role' => 'admin']);
        $superAdmin->assignRole('Super Admin');

        $regularAdmin = User::factory()->create(['role' => 'admin']);
        $regularAdmin->assignRole('Admin');
        $regularAdmin->givePermissionTo('delete_users');

        $this->actingAs($regularAdmin);

        $response = $this->delete(route('admin.users.destroy', $superAdmin->id));
        $response->assertStatus(403);
    }

    public function test_admin_can_anonymize_and_soft_delete_user()
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $admin->assignRole('Admin');
        $admin->givePermissionTo('delete_users');

        $user = User::factory()->create(['role' => 'user']);

        $this->actingAs($admin);

        $response = $this->delete(route('admin.users.destroy', $user->id));
        $response->assertRedirect(route('admin.users.index'));

        $this->assertSoftDeleted('users', ['id' => $user->id]);

        $deletedUser = User::withTrashed()->find($user->id);
        $this->assertEquals('deleted+' . $user->id . '@bandhanhub.invalid', $deletedUser->email);
        $this->assertEquals('Deleted User', $deletedUser->name);
    }

    public function test_bulk_action_rejects_more_than_100_ids()
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $admin->assignRole('Admin');
        $admin->givePermissionTo('edit_users');

        $this->actingAs($admin);

        $ids = array_fill(0, 101, 1);

        $response = $this->postJson(route('admin.users.bulk-action'), [
            'action' => 'block',
            'ids'    => $ids
        ]);

        $response->assertStatus(422);
    }
}
