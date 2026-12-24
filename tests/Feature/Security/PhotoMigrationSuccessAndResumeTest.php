<?php

namespace Tests\Feature\Security;

use Tests\TestCase;
use App\Models\User;
use App\Models\Photo;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Artisan;

class PhotoMigrationSuccessAndResumeTest extends TestCase
{
    use RefreshDatabase;

    public function test_fresh_migration_moves_public_file_to_private_disk_and_resume_skips()
    {
        Storage::fake('public');
        Storage::fake('local');

        $user = User::factory()->create([
            'profile_photo' => 'profile-photos/sample.jpg',
        ]);

        $content = 'SAMPLE_IMAGE_CONTENT_BYTES';
        Storage::disk('public')->put('profile-photos/sample.jpg', $content);

        // Run migration command
        $exitCode = Artisan::call('photos:migrate-to-private', ['--resume' => true]);
        $this->assertEquals(0, $exitCode);

        // Assert file copied to private disk
        Storage::disk('local')->assertExists('profile-photos/sample.jpg');
        $this->assertEquals($content, Storage::disk('local')->get('profile-photos/sample.jpg'));

        // Assert public copy deleted
        Storage::disk('public')->assertMissing('profile-photos/sample.jpg');

        // Run second time with --resume -> should skip cleanly
        $exitCode2 = Artisan::call('photos:migrate-to-private', ['--resume' => true]);
        $this->assertEquals(0, $exitCode2);
    }
}
