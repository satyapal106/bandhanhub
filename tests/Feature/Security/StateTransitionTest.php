<?php

namespace Tests\Feature\Security;

use Tests\TestCase;
use App\Models\User;
use App\Services\UserLifecycleService;
use App\Enums\VerificationStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;

class StateTransitionTest extends TestCase
{
    use RefreshDatabase;

    public function test_newly_registered_user_is_active_and_operable()
    {
        /** @var UserLifecycleService $service */
        $service = app(UserLifecycleService::class);

        $user = $service->registerUser([
            'name'     => 'Jane Registered',
            'email'    => 'registered@example.com',
            'phone'    => '9998887770',
            'password' => 'secret1234',
            'gender'   => 'female',
        ]);

        $this->assertEquals('active', $user->status);
        $this->assertTrue($user->is_active);
        $this->assertEquals(VerificationStatus::PENDING, $user->verification_status);

        // Assert isOperable() returns true for auto-login and session access
        $this->assertTrue($user->isOperable());
    }

    public function test_approval_transitions_user_to_active_and_verified()
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $service = app(UserLifecycleService::class);

        $user = $service->registerUser([
            'name'     => 'John Review',
            'email'    => 'johnreview@example.com',
            'phone'    => '9998887771',
            'password' => 'secret1234',
            'gender'   => 'male',
        ]);

        $service->markUnderReview($user);
        $this->assertEquals('under_review', $user->fresh()->status);
        $this->assertFalse($user->fresh()->isOperable());

        $service->approveAndVerify($user, $admin);

        $approvedUser = $user->fresh();
        $this->assertEquals('active', $approvedUser->status);
        $this->assertTrue($approvedUser->is_active);
        $this->assertEquals(VerificationStatus::VERIFIED, $approvedUser->verification_status);
        $this->assertTrue($approvedUser->isOperable());

        // Assert now visible in activeAndApproved search scope
        $searchResult = User::activeAndApproved()->where('id', $approvedUser->id)->first();
        $this->assertNotNull($searchResult);
    }

    public function test_rejected_user_can_resubmit_and_be_re_reviewed()
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $service = app(UserLifecycleService::class);

        $user = $service->registerUser([
            'name'     => 'Rejected User',
            'email'    => 'rejected@example.com',
            'phone'    => '9998887772',
            'password' => 'secret1234',
            'gender'   => 'female',
        ]);

        $service->rejectUser($user, $admin, 'Bad documents');
        $this->assertEquals('rejected', $user->fresh()->status);

        // Resubmit for review
        $service->resubmitForReview($user->fresh());
        $this->assertEquals('under_review', $user->fresh()->status);

        // Approve after resubmission
        $service->approveAndVerify($user->fresh(), $admin);
        $this->assertEquals('active', $user->fresh()->status);
        $this->assertTrue($user->fresh()->isOperable());
    }
}
