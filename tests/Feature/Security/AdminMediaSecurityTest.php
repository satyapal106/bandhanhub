<?php

namespace Tests\Feature\Security;

use Tests\TestCase;
use App\Models\User;
use App\Models\Photo;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;

class AdminMediaSecurityTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected User $targetUser;

    protected function setUp(): void
    {
        parent::setUp();

        Role::firstOrCreate(['name' => 'Super Admin']);
        Permission::firstOrCreate(['name' => 'users.create']);
        Permission::firstOrCreate(['name' => 'users.edit']);

        $this->admin = User::factory()->create([
            'role' => 'admin',
            'is_active' => true,
        ]);
        $this->admin->assignRole('Super Admin');

        $this->targetUser = User::factory()->create([
            'role' => 'user',
            'gender' => 'female',
            'is_active' => true,
        ]);
    }

    public function test_admin_user_create_stores_profile_photo_in_private_storage()
    {
        Storage::fake('local');
        Storage::fake('public');

        // Valid test image
        $file = UploadedFile::fake()->image('profile.jpg', 200, 200);

        $userData = [
            'name' => 'Test Created User',
            'email' => 'admincreated@example.com',
            'phone' => '9876543210',
            'gender' => 'female',
            'password' => 'Password123!',
            'status' => 'active',
            'profile_photo' => $file,
        ];

        $response = $this->actingAs($this->admin)
            ->post(route('admin.users.store'), $userData);

        $response->assertRedirect();

        $newUser = User::where('email', 'admincreated@example.com')->first();
        $this->assertNotNull($newUser);
        $this->assertNotNull($newUser->profile_photo);

        // Path should NOT be stored in public disk
        Storage::disk('public')->assertMissing($newUser->profile_photo);

        // Path SHOULD start with canonical profile-photos/
        $this->assertStringStartsWith('profile-photos/', $newUser->profile_photo);

        // File should exist in private storage
        $fullPath = storage_path('app/private/' . $newUser->profile_photo);
        $this->assertFileExists($fullPath);
    }

    public function test_admin_user_update_gallery_stores_in_private_storage()
    {
        Storage::fake('local');
        Storage::fake('public');

        $file1 = UploadedFile::fake()->image('gallery1.jpg', 300, 300);
        $file2 = UploadedFile::fake()->image('gallery2.png', 300, 300);

        $updateData = [
            'name' => $this->targetUser->name,
            'email' => $this->targetUser->email,
            'phone' => $this->targetUser->phone,
            'gender' => $this->targetUser->gender,
            'status' => 'active',
            'gallery_images' => [$file1, $file2],
        ];

        $response = $this->actingAs($this->admin)
            ->put(route('admin.users.update', $this->targetUser->id), $updateData);

        $response->assertRedirect();

        $photos = Photo::where('user_id', $this->targetUser->id)->get();
        $this->assertCount(2, $photos);

        foreach ($photos as $photo) {
            Storage::disk('public')->assertMissing($photo->path);
            $this->assertStringStartsWith('profile-photos/', $photo->path);
            $fullPath = storage_path('app/private/' . $photo->path);
            $this->assertFileExists($fullPath);
        }
    }

    public function test_unauthenticated_user_cannot_access_private_media_stream()
    {
        $response = $this->get(route('photos.profile', $this->targetUser->id));
        $response->assertRedirect(route('login'));
    }
}
