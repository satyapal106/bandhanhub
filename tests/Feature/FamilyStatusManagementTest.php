<?php

namespace Tests\Feature;

use App\Models\FamilyStatus;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class FamilyStatusManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_family_status_seeder_populates_default_statuses(): void
    {
        $this->assertDatabaseHas('family_statuses', ['name' => 'Middle Class']);
        $this->assertDatabaseHas('family_statuses', ['name' => 'Upper Middle Class']);
        $this->assertDatabaseHas('family_statuses', ['name' => 'High Class / Affluent']);
    }

    public function test_admin_can_view_family_statuses_list(): void
    {
        $admin = User::factory()->create();
        $adminRole = Role::firstOrCreate(['name' => 'Admin']);
        $admin->assignRole($adminRole);

        $response = $this->actingAs($admin)->get(route('admin.master.family-statuses.index'));

        $response->assertStatus(200);
        $response->assertSee('Manage Family Statuses');
    }

    public function test_admin_can_create_family_status(): void
    {
        $admin = User::factory()->create();
        $adminRole = Role::firstOrCreate(['name' => 'Admin']);
        $admin->assignRole($adminRole);

        $response = $this->actingAs($admin)->postJson(route('admin.master.family-statuses.store'), [
            'name' => 'Ultra Wealthy',
            'sort_order' => 6,
        ]);

        $response->assertStatus(200);
        $this->assertDatabaseHas('family_statuses', ['name' => 'Ultra Wealthy']);
    }

    public function test_admin_can_update_family_status(): void
    {
        $admin = User::factory()->create();
        $adminRole = Role::firstOrCreate(['name' => 'Admin']);
        $admin->assignRole($adminRole);

        $status = FamilyStatus::create(['name' => 'Test Status', 'sort_order' => 10]);

        $response = $this->actingAs($admin)->putJson(route('admin.master.family-statuses.update', $status), [
            'name' => 'Test Status Updated',
            'sort_order' => 11,
        ]);

        $response->assertStatus(200);
        $this->assertDatabaseHas('family_statuses', ['id' => $status->id, 'name' => 'Test Status Updated']);
    }

    public function test_admin_can_toggle_family_status(): void
    {
        $admin = User::factory()->create();
        $adminRole = Role::firstOrCreate(['name' => 'Admin']);
        $admin->assignRole($adminRole);

        $status = FamilyStatus::create(['name' => 'Status To Toggle', 'is_active' => true]);

        $response = $this->actingAs($admin)->patchJson(route('admin.master.family-statuses.toggle-status', $status));

        $response->assertStatus(200);
        $this->assertDatabaseHas('family_statuses', ['id' => $status->id, 'is_active' => false]);
    }
}
