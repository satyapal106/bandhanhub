<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\User;
use App\Models\Photo;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class MigratePublicMediaToPrivate extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'media:migrate-public-to-private {--dry-run : Perform a dry run without changing database or files} {--delete-source : Delete source public files after successful verification}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Safely migrate public user media to private storage using canonical paths.';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $isDryRun = (bool) $this->option('dry-run');
        $deleteSource = (bool) $this->option('delete-source');

        $this->info('Starting media migration scan...');
        if ($isDryRun) {
            $this->warn('[DRY-RUN MODE] No files or database records will be modified.');
        }

        $migratedUsersCount = 0;
        $migratedPhotosCount = 0;
        $failedCount = 0;

        // 1. Process User Profile Photos stored in public
        $usersWithPublicPhoto = User::whereNotNull('profile_photo')
            ->where(function ($query) {
                $query->where('profile_photo', 'like', 'profile_photos/%')
                      ->orWhere('profile_photo', 'like', 'public/%');
            })->get();

        $this->info('Found ' . $usersWithPublicPhoto->count() . ' user profile photo(s) in public storage.');

        foreach ($usersWithPublicPhoto as $user) {
            $oldRelativePath = $user->profile_photo;
            $publicFullPath = storage_path('app/public/' . ltrim(str_replace('public/', '', $oldRelativePath), '/'));

            if (!file_exists($publicFullPath)) {
                $this->error("User ID {$user->id}: Public file not found at {$publicFullPath}");
                $failedCount++;
                continue;
            }

            $extension = pathinfo($publicFullPath, PATHINFO_EXTENSION) ?: 'jpg';
            $filename = Str::random(40) . '.' . $extension;
            $canonicalDir = 'profile-photos/' . $user->id;
            $canonicalRelativePath = $canonicalDir . '/' . $filename;
            $privateFullPath = storage_path('app/private/' . $canonicalRelativePath);

            $this->line("User ID {$user->id}: {$oldRelativePath} -> {$canonicalRelativePath}");

            if (!$isDryRun) {
                if (!file_exists(dirname($privateFullPath))) {
                    mkdir(dirname($privateFullPath), 0755, true);
                }

                if (!copy($publicFullPath, $privateFullPath)) {
                    $this->error("User ID {$user->id}: Failed to copy file to {$privateFullPath}");
                    $failedCount++;
                    continue;
                }

                if (!file_exists($privateFullPath) || filesize($privateFullPath) === 0) {
                    $this->error("User ID {$user->id}: Verification failed for destination file.");
                    @unlink($privateFullPath);
                    $failedCount++;
                    continue;
                }

                // Verification passed: update DB
                $user->update(['profile_photo' => $canonicalRelativePath]);

                // Delete source only if explicitly requested
                if ($deleteSource) {
                    @unlink($publicFullPath);
                    $this->info("User ID {$user->id}: Unlinked source public file.");
                }
            }

            $migratedUsersCount++;
        }

        // 2. Process Photos (Gallery/Primary) stored in public
        $photosWithPublicPath = Photo::where(function ($query) {
            $query->where('path', 'like', 'gallery_images/%')
                  ->orWhere('path', 'like', 'profile_photos/%')
                  ->orWhere('path', 'like', 'public/%');
        })->get();

        $this->info('Found ' . $photosWithPublicPath->count() . ' photo record(s) in public storage.');

        foreach ($photosWithPublicPath as $photo) {
            $oldRelativePath = $photo->path;
            $publicFullPath = storage_path('app/public/' . ltrim(str_replace('public/', '', $oldRelativePath), '/'));

            if (!file_exists($publicFullPath)) {
                $this->error("Photo ID {$photo->id} (User {$photo->user_id}): Public file not found at {$publicFullPath}");
                $failedCount++;
                continue;
            }

            $extension = pathinfo($publicFullPath, PATHINFO_EXTENSION) ?: 'jpg';
            $filename = Str::random(40) . '.' . $extension;
            $canonicalDir = 'profile-photos/' . $photo->user_id;
            $canonicalRelativePath = $canonicalDir . '/' . $filename;
            $privateFullPath = storage_path('app/private/' . $canonicalRelativePath);

            $this->line("Photo ID {$photo->id}: {$oldRelativePath} -> {$canonicalRelativePath}");

            if (!$isDryRun) {
                if (!file_exists(dirname($privateFullPath))) {
                    mkdir(dirname($privateFullPath), 0755, true);
                }

                if (!copy($publicFullPath, $privateFullPath)) {
                    $this->error("Photo ID {$photo->id}: Failed to copy file to {$privateFullPath}");
                    $failedCount++;
                    continue;
                }

                if (!file_exists($privateFullPath) || filesize($privateFullPath) === 0) {
                    $this->error("Photo ID {$photo->id}: Verification failed for destination file.");
                    @unlink($privateFullPath);
                    $failedCount++;
                    continue;
                }

                // Verification passed: update DB
                $photo->update(['path' => $canonicalRelativePath]);

                // Delete source only if explicitly requested
                if ($deleteSource) {
                    @unlink($publicFullPath);
                    $this->info("Photo ID {$photo->id}: Unlinked source public file.");
                }
            }

            $migratedPhotosCount++;
        }

        $this->info("Migration completed! Migrated Users: {$migratedUsersCount}, Migrated Photos: {$migratedPhotosCount}, Errors: {$failedCount}");
        return 0;
    }
}
