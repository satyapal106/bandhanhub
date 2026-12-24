<?php

namespace Tests\Feature\Security;

use Tests\TestCase;
use App\Models\User;
use App\Services\UserLifecycleService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Activitylog\Models\Activity;

class AdminAuditLogTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_lifecycle_actions_generate_structured_audit_logs()
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $user = User::factory()->create([
            'role' => 'user',
            'status' => 'under_review',
            'verification_status' => \App\Enums\VerificationStatus::UNDER_REVIEW,
        ]);

        $this->actingAs($admin);
        $service = app(UserLifecycleService::class);

        // Approve and verify
        $service->approveAndVerify($user, $admin);

        $activity = Activity::where('subject_id', $user->id)
            ->where('causer_id', $admin->id)
            ->latest()
            ->first();

        $this->assertNotNull($activity);
        $this->assertEquals('approve_and_verify', $activity->properties['action']);
        $this->assertEquals('under_review', $activity->properties['old_status']);
        $this->assertEquals('active', $activity->properties['new_status']);
        $this->assertArrayHasKey('ip', $activity->properties);
        $this->assertArrayHasKey('user_agent', $activity->properties);
    }

    public function test_admin_suspension_creates_activity_record()
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $user = User::factory()->create(['role' => 'user', 'status' => 'active', 'verification_status' => \App\Enums\VerificationStatus::VERIFIED, 'is_active' => true]);

        $service = app(UserLifecycleService::class);
        $service->suspendUser($user, $admin, 'Violation of terms');

        $activity = Activity::where('subject_id', $user->id)
            ->where('causer_id', $admin->id)
            ->latest()
            ->first();

        $this->assertNotNull($activity);
        $this->assertEquals('suspend', $activity->properties['action']);
        $this->assertEquals('Violation of terms', $activity->properties['reason']);
    }
}
