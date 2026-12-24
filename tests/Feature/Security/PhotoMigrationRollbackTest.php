<?php

namespace Tests\Feature\Security;

use Tests\TestCase;
use App\Models\User;
use App\Models\Photo;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Artisan;
use Exception;

class PhotoMigrationRollbackTest extends TestCase
{
    use RefreshDatabase;

    public function test_db_failure_during_migration_preserves_public_file_and_rolls_back()
    {
        Storage::fake('public');
        Storage::fake('local');

        $user = User::factory()->create([
            'profile_photo' => 'profile-photos/old_public_path.jpg',
        ]);

        $content = 'ROLLBACK_TEST_IMAGE_BYTES';
        Storage::disk('public')->put('profile-photos/old_public_path.jpg', $content);

        // Assert public file exists before running
        $this->assertTrue(Storage::disk('public')->exists('profile-photos/old_public_path.jpg'));

        try {
            DB::listen(function ($query) {
                if (stripos($query->sql, 'update') !== false) {
                    throw new Exception('Simulated DB Transaction Failure');
                }
            });

            Artisan::call('photos:migrate-to-private');
        } catch (Exception $e) {
            // Expected simulated exception
        }

        // DB transaction rolled back, so public file must be preserved
        $this->assertTrue(Storage::disk('public')->exists('profile-photos/old_public_path.jpg'));
    }
}
