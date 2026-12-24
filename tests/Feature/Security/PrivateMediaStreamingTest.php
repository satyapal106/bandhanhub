<?php

namespace Tests\Feature\Security;

use Tests\TestCase;
use App\Models\User;
use App\Models\Photo;
use App\Models\BlockedUser;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;

class PrivateMediaStreamingTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_or_unauthorized_on_photo_stream()
    {
        $target = User::factory()->create(['gender' => 'female']);
        $photo = Photo::create(['user_id' => $target->id, 'path' => 'profile-photos/pic.jpg', 'is_approved' => true]);

        $response = $this->get(route('photos.stream', $photo->id));
        $response->assertRedirect(route('login'));
    }

    public function test_reciprocal_blocked_user_is_forbidden_from_photo_stream()
    {
        Storage::fake('local');
        $viewer = User::factory()->create(['role' => 'user', 'gender' => 'male', 'status' => 'active', 'verification_status' => \App\Enums\VerificationStatus::VERIFIED, 'is_active' => true]);
        $target = User::factory()->create(['role' => 'user', 'gender' => 'female', 'status' => 'active', 'verification_status' => \App\Enums\VerificationStatus::VERIFIED, 'is_active' => true]);

        // Target blocked viewer
        BlockedUser::create(['user_id' => $target->id, 'blocked_id' => $viewer->id]);

        $photo = Photo::create(['user_id' => $target->id, 'path' => 'profile-photos/blocked_pic.jpg', 'is_approved' => true]);
        Storage::disk('local')->put('profile-photos/blocked_pic.jpg', 'PIC_CONTENT');

        $this->actingAs($viewer);
        $response = $this->get(route('photos.stream', $photo->id));

        $response->assertStatus(403);
    }
}
