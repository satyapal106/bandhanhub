<?php

namespace Tests\Feature\Security;

use Tests\TestCase;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Artisan;

class PhotoMigrationMismatchTest extends TestCase
{
    use RefreshDatabase;

    public function test_migration_fails_and_preserves_public_file_on_hash_mismatch()
    {
        Storage::fake('public');
        Storage::fake('local');

        $user = User::factory()->create([
            'profile_photo' => 'profile-photos/mismatch.jpg',
        ]);

        Storage::disk('public')->put('profile-photos/mismatch.jpg', 'PUBLIC_FILE_CONTENT_ORIGINAL');
        Storage::disk('local')->put('profile-photos/mismatch.jpg', 'PRIVATE_CORRUPT_CONTENT_DIFFERENT');

        // Run migration command
        $exitCode = Artisan::call('photos:migrate-to-private');

        // Should return failure exit code
        $this->assertEquals(1, $exitCode);

        // Public copy MUST be preserved and NOT deleted!
        Storage::disk('public')->assertExists('profile-photos/mismatch.jpg');
    }
}
