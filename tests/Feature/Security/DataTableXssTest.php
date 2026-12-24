<?php

namespace Tests\Feature\Security;

use Tests\TestCase;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;

class DataTableXssTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        Role::firstOrCreate(['name' => 'Super Admin']);
        Permission::firstOrCreate(['name' => 'users.view']);
        Permission::firstOrCreate(['name' => 'view_users']);

        $this->admin = User::factory()->create([
            'role' => 'admin',
            'is_active' => true,
        ]);
        $this->admin->assignRole('Super Admin');
    }

    public function test_admin_users_datatable_escapes_malicious_user_inputs()
    {
        $maliciousName = '<script>alert("xss-name")</script>';
        $maliciousEmail = 'xss"<img src=x onerror=alert(1)>@example.com';
        $maliciousPhone = '<script>a</script>'; // 19 chars (max 20)

        $victim = User::factory()->create([
            'name' => $maliciousName,
            'email' => $maliciousEmail,
            'phone' => $maliciousPhone,
            'role' => 'user',
        ]);

        $response = $this->actingAs($this->admin)
            ->getJson(route('admin.users.index'), [
                'HTTP_X-Requested-With' => 'XMLHttpRequest',
            ]);

        $response->assertStatus(200);
        $json = $response->json();

        $this->assertArrayHasKey('data', $json);
        $foundVictimData = false;

        foreach ($json['data'] as $row) {
            if ($row['id'] === $victim->id) {
                $foundVictimData = true;

                // Ensure raw script tags are NOT present unescaped
                $this->assertStringNotContainsString('<script>alert("xss-name")</script>', $row['user']);
                $this->assertStringNotContainsString('<img src=x onerror=alert(1)>', $row['contact']);
                $this->assertStringNotContainsString('<script>a</script>', $row['contact']);

                // Ensure HTML entities are properly escaped
                $this->assertStringContainsString('&lt;script&gt;alert(&quot;xss-name&quot;)&lt;/script&gt;', $row['user']);
                $this->assertStringContainsString('xss&quot;&lt;img src=x onerror=alert(1)&gt;@example.com', $row['contact']);
                $this->assertStringContainsString('&lt;script&gt;a&lt;/script&gt;', $row['contact']);
            }
        }

        $this->assertTrue($foundVictimData, 'Victim user not found in DataTable JSON output');
    }
}
