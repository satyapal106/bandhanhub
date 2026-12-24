<?php

namespace Tests\Feature;

use App\Models\Hobby;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class HobbyManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_hobby_seeder_populates_canonical_hobbies(): void
    {
        $this->assertDatabaseHas('hobbies', ['name' => 'Reading', 'is_active' => true]);
        $this->assertDatabaseHas('hobbies', ['name' => 'Music', 'is_active' => true]);
        $this->assertDatabaseHas('hobbies', ['name' => 'Cooking', 'is_active' => true]);
        $this->assertDatabaseHas('hobbies', ['name' => 'Traveling', 'is_active' => true]);
        $this->assertDatabaseHas('hobbies', ['name' => 'Shopping', 'is_active' => true]);
        $this->assertDatabaseHas('hobbies', ['name' => 'Technology', 'is_active' => true]);
        $this->assertDatabaseHas('hobbies', ['name' => 'Learning New Things', 'is_active' => true]);
        $this->assertEquals(25, Hobby::where('is_active', true)->count());
    }

    public function test_admin_can_view_hobbies_list(): void
    {
        $admin = User::factory()->create();
        $adminRole = Role::firstOrCreate(['name' => 'Admin']);
        $admin->assignRole($adminRole);

        $response = $this->actingAs($admin)->get(route('admin.master.hobbies.index'));

        $response->assertStatus(200);
        $response->assertSee('Hobbies');
    }

    public function test_admin_can_create_hobby(): void
    {
        $admin = User::factory()->create();
        $adminRole = Role::firstOrCreate(['name' => 'Admin']);
        $admin->assignRole($adminRole);

        $response = $this->actingAs($admin)->postJson(route('admin.master.hobbies.store'), [
            'name' => 'Board Games',
            'sort_order' => 26,
        ]);

        $response->assertStatus(200);
        $this->assertDatabaseHas('hobbies', ['name' => 'Board Games']);
    }

    public function test_admin_can_update_hobby(): void
    {
        $admin = User::factory()->create();
        $adminRole = Role::firstOrCreate(['name' => 'Admin']);
        $admin->assignRole($adminRole);

        $hobby = Hobby::where('name', 'Reading')->first();

        $response = $this->actingAs($admin)->putJson(route('admin.master.hobbies.update', $hobby), [
            'name' => 'Reading Books',
            'sort_order' => 1,
        ]);

        $response->assertStatus(200);
        $this->assertDatabaseHas('hobbies', ['id' => $hobby->id, 'name' => 'Reading Books']);
    }

    public function test_admin_can_toggle_hobby_status(): void
    {
        $admin = User::factory()->create();
        $adminRole = Role::firstOrCreate(['name' => 'Admin']);
        $admin->assignRole($adminRole);

        $hobby = Hobby::where('name', 'Music')->first();

        $response = $this->actingAs($admin)->patchJson(route('admin.master.hobbies.toggle-status', $hobby));

        $response->assertStatus(200);
        $this->assertDatabaseHas('hobbies', ['id' => $hobby->id, 'is_active' => false]);
    }
}
