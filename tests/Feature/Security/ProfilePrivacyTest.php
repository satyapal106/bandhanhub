<?php

namespace Tests\Feature\Security;

use Tests\TestCase;
use App\Models\User;
use App\Models\Photo;
use App\Models\Interest;
use App\DTOs\ProfileViewDTO;
use App\Services\MediaSecurityService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class ProfilePrivacyTest extends TestCase
{
    use RefreshDatabase;

    public function test_private_photo_visibility_masks_photos_in_dto()
    {
        $viewer = User::factory()->create(['role' => 'user', 'gender' => 'male']);
        $target = User::factory()->create([
            'role' => 'user',
            'gender' => 'female',
            'photo_visibility' => 'private',
        ]);
        $target->profile()->create();

        Photo::create([
            'user_id'     => $target->id,
            'path'        => 'profile-photos/secret_pic.jpg',
            'is_approved' => true,
        ]);

        $dto = ProfileViewDTO::fromUser($target, $viewer);

        $this->assertFalse($dto->can_view_photos);
        $this->assertEmpty($dto->photos);
        $this->assertNull($dto->photo_count);
        $this->assertNull($dto->main_photo_url);
    }

    public function test_accepted_interest_photo_visibility_only_reveals_after_acceptance()
    {
        $viewer = User::factory()->create(['role' => 'user', 'gender' => 'male']);
        $target = User::factory()->create([
            'role' => 'user',
            'gender' => 'female',
            'photo_visibility' => 'accepted_interest',
        ]);
        $target->profile()->create();

        Photo::create([
            'user_id'     => $target->id,
            'path'        => 'profile-photos/gallery_pic.jpg',
            'is_approved' => true,
        ]);

        // Before interest accepted
        $dtoBefore = ProfileViewDTO::fromUser($target, $viewer);
        $this->assertFalse($dtoBefore->can_view_photos);
        $this->assertEmpty($dtoBefore->photos);

        // After interest accepted
        Interest::create([
            'sender_id'   => $viewer->id,
            'receiver_id' => $target->id,
            'status'      => 'accepted',
        ]);

        $dtoAfter = ProfileViewDTO::fromUser($target, $viewer);
        $this->assertTrue($dtoAfter->can_view_photos);
        $this->assertCount(1, $dtoAfter->photos);
    }

    public function test_private_photo_streaming_endpoint_returns_403_to_unauthorized_user()
    {
        $viewer = User::factory()->create(['role' => 'user', 'gender' => 'male']);
        $target = User::factory()->create([
            'role' => 'user',
            'gender' => 'female',
            'photo_visibility' => 'private',
        ]);

        $photo = Photo::create([
            'user_id'     => $target->id,
            'path'        => 'profile-photos/private_stream_test.jpg',
            'is_approved' => true,
        ]);

        $this->actingAs($viewer);

        $response = $this->get(route('photos.stream', $photo->id));
        $response->assertStatus(403);
    }

    public function test_media_security_service_fails_closed_on_invalid_or_corrupt_files()
    {
        /** @var MediaSecurityService $service */
        $service = app(MediaSecurityService::class);

        // Create a fake non-image file spoofed as an image extension
        $fakeFile = UploadedFile::fake()->createWithContent('malicious.jpg', '<?php echo "evil"; ?>');

        $result = $service->sanitizeAndStorePhoto($fakeFile, 999);

        // Fail closed: must return null and store nothing
        $this->assertNull($result);
    }

    public function test_profile_route_requires_public_id_and_returns_404_on_numeric_id()
    {
        $viewer = User::factory()->create(['role' => 'user', 'gender' => 'male']);
        $target = User::factory()->create([
            'role'                => 'user',
            'gender'              => 'female',
            'status'              => 'active',
            'is_active'           => true,
            'verification_status' => 'verified',
            'is_fake'              => false,
            'public_id'           => 'PUB1234567890ABCDEF',
        ]);
        $target->profile()->create();

        $this->actingAs($viewer);

        // 1. Accessing via public_id must return 200 OK
        $responseValid = $this->get('/profile/' . $target->public_id);
        $responseValid->assertStatus(200);

        // 2. Accessing via numeric database id must return 404 (Enumeration Blocked)
        $responseNumeric = $this->get('/profile/' . $target->id);
        $responseNumeric->assertStatus(404);
    }
}
