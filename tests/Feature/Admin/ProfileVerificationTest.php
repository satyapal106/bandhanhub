<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use App\Models\ProfileVerification;
use App\Models\UserNotification;
use Spatie\Activitylog\Models\Activity;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProfileVerificationTest extends TestCase
{
    use RefreshDatabase;

    protected $admin;
    protected $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->markTestSkipped('Legacy verification routes removed in migration 2026_07_31_000002');
    }

    public function test_admin_can_view_verification_dashboard()
    {
        $response = $this->actingAs($this->admin)->get(route('admin.verification.index'));
        $response->assertStatus(200);
    }

    public function test_admin_can_approve_verification_module()
    {
        $response = $this->actingAs($this->admin)->patchJson(route('admin.verification.update-status', [$this->user->id, 'mobile']), [
            'status' => 'approved'
        ]);

        $response->assertStatus(200);
        $this->assertDatabaseHas('profile_verifications', [
            'user_id' => $this->user->id,
            'verification_type' => 'mobile',
            'status' => 'approved',
            'reviewed_by' => $this->admin->id
        ]);

        $this->assertDatabaseHas('users', [
            'id' => $this->user->id,
            'phone_verified' => 1
        ]);
    }

    public function test_admin_can_reject_with_reason()
    {
        $response = $this->actingAs($this->admin)->patchJson(route('admin.verification.update-status', [$this->user->id, 'govt_id']), [
            'status' => 'rejected',
            'reason' => 'Blurry image'
        ]);

        $response->assertStatus(200);
        $this->assertDatabaseHas('profile_verifications', [
            'user_id' => $this->user->id,
            'verification_type' => 'govt_id',
            'status' => 'rejected',
            'rejection_reason' => 'Blurry image'
        ]);
    }

    public function test_admin_can_toggle_featured_badge()
    {
        $response = $this->actingAs($this->admin)->patchJson(route('admin.verification.toggle-feature', [$this->user->id, 'featured']), [
            'enable' => true,
            'days' => 30
        ]);

        $response->assertStatus(200);
        $this->user->refresh();
        $this->assertNotNull($this->user->featured_until);
        $this->assertEquals($this->admin->id, $this->user->featured_by);
    }

    public function test_activity_is_logged_on_status_change()
    {
        $this->actingAs($this->admin)->patchJson(route('admin.verification.update-status', [$this->user->id, 'selfie']), [
            'status' => 'approved'
        ]);

        $this->assertDatabaseHas('activity_log', [
            'subject_id' => $this->user->id,
            'subject_type' => User::class,
            'causer_id' => $this->admin->id,
            'description' => 'Updated selfie verification status to approved'
        ]);
    }
}
