<?php

namespace App\Console\Commands;

use App\Models\Photo;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class MigratePublicPhotosToPrivate extends Command
{
    /**
     * The name and signature of the console command.
     */
    protected $signature = 'photos:migrate-to-private
                            {--dry-run : Simulate migration without moving or deleting files}
                            {--limit= : Limit total records to process}
                            {--user= : Process only photos belonging to a specific user ID}
                            {--resume : Skip already verified private records}
                            {--force : Force overwrite destination if already present}';

    protected $aliases = ['photos:migrate-private'];

    /**
     * The console command description.
     */
    protected $description = 'Safely and idempotently migrates public photos to private storage, verifies SHA256 hashes & DB paths, and removes old public copies.';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $dryRun = (bool) $this->option('dry-run');
        $limit  = $this->option('limit') ? (int) $this->option('limit') : null;
        $userId = $this->option('user') ? (int) $this->option('user') : null;
        $resume = (bool) $this->option('resume');
        $force  = (bool) $this->option('force');

        $this->info("Starting photo migration to private storage...");
        $this->table(['Option', 'Value'], [
            ['Dry Run', $dryRun ? 'YES' : 'NO'],
            ['Limit', $limit ?? 'UNLIMITED'],
            ['User Filter', $userId ?? 'ALL USERS'],
            ['Resume Mode', $resume ? 'YES' : 'NO'],
            ['Force Overwrite', $force ? 'YES' : 'NO'],
        ]);

        $migratedUsers     = 0;
        $migratedPhotos    = 0;
        $skipped           = 0;
        $failed            = 0;
        $externalPaths     = 0;
        $invalidPaths      = 0;
        $processedCount    = 0;

        // 1. Process User Profile Photos
        $userQuery = User::whereNotNull('profile_photo');
        if ($userId) {
            $userQuery->where('id', $userId);
        }

        $userQuery->chunkById(100, function ($users) use (
            $dryRun, $limit, $force, $resume,
            &$migratedUsers, &$skipped, &$failed, &$externalPaths, &$invalidPaths, &$processedCount
        ) {
            foreach ($users as $user) {
                if ($limit && $processedCount >= $limit) {
                    return false; // Stop chunk loop
                }

                $path = $user->profile_photo;

                if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
                    $externalPaths++;
                    $this->warn("[EXTERNAL URL] User #{$user->id} profile photo points to external URL: {$path}");
                    continue;
                }

                if (str_starts_with($path, 'assets/')) {
                    $skipped++;
                    continue;
                }

                if ($this->isInvalidPath($path)) {
                    $invalidPaths++;
                    $this->error("[INVALID PATH] User #{$user->id} path contains traversal characters: {$path}");
                    continue;
                }

                $res = $this->migrateSingleFile(
                    $path,
                    "User #{$user->id} profile photo",
                    $dryRun,
                    $force,
                    $resume,
                    function ($newPath) use ($user) {
                        $user->forceFill(['profile_photo' => $newPath, 'updated_at' => now()->subMinute()])->save();
                    }
                );

                if ($res === 'migrated') {
                    $migratedUsers++;
                    $processedCount++;
                } elseif ($res === 'skipped') {
                    $skipped++;
                } else {
                    $failed++;
                }
            }
        });

        // 2. Process Gallery Photos
        if (!$limit || $processedCount < $limit) {
            $photoQuery = Photo::query();
            if ($userId) {
                $photoQuery->where('user_id', $userId);
            }

            $photoQuery->chunkById(100, function ($photos) use (
                $dryRun, $limit, $force, $resume,
                &$migratedPhotos, &$skipped, &$failed, &$externalPaths, &$invalidPaths, &$processedCount
            ) {
                foreach ($photos as $photo) {
                    if ($limit && $processedCount >= $limit) {
                        return false; // Stop chunk loop
                    }

                    $path = $photo->path;

                    if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
                        $externalPaths++;
                        $this->warn("[EXTERNAL URL] Gallery Photo #{$photo->id} points to external URL: {$path}");
                        continue;
                    }

                    if (str_starts_with($path, 'assets/')) {
                        $skipped++;
                        continue;
                    }

                    if ($this->isInvalidPath($path)) {
                        $invalidPaths++;
                        $this->error("[INVALID PATH] Gallery Photo #{$photo->id} path contains traversal characters: {$path}");
                        continue;
                    }

                    $res = $this->migrateSingleFile(
                        $path,
                        "Gallery Photo #{$photo->id}",
                        $dryRun,
                        $force,
                        $resume,
                        function ($newPath) use ($photo) {
                            $photo->forceFill(['path' => $newPath, 'updated_at' => now()->subMinute()])->save();
                        }
                    );

                    if ($res === 'migrated') {
                        $migratedPhotos++;
                        $processedCount++;
                    } elseif ($res === 'skipped') {
                        $skipped++;
                    } else {
                        $failed++;
                    }
                }
            });
        }

        $this->newLine();
        $this->info("Migration completed.");
        $this->table(['Metric', 'Count'], [
            ['Users Migrated', $migratedUsers],
            ['Photos Migrated', $migratedPhotos],
            ['Already Private / Skipped', $skipped],
            ['Failures', $failed],
            ['External Legacy URLs Found', $externalPaths],
            ['Invalid / Malformed Paths', $invalidPaths],
        ]);

        return $failed === 0 ? Command::SUCCESS : Command::FAILURE;
    }

    /**
     * Check for path traversal or malformed paths.
     */
    private function isInvalidPath(string $path): bool
    {
        return str_contains($path, '..') || str_contains($path, "\0") || str_starts_with($path, '/');
    }

    /**
     * Migrate a single file safely with hash verification, DB transactions, and resume support.
     */
    private function migrateSingleFile(string $path, string $context, bool $dryRun, bool $force, bool $resume, \Closure $dbUpdateCallback): string
    {
        $sourceExists = Storage::disk('public')->exists($path);
        $destExists   = Storage::disk('local')->exists($path);

        $sourceFullPath = Storage::disk('public')->path($path);
        $destFullPath   = Storage::disk('local')->path($path);

        // Scenario 1: Already private & public absent -> Idempotent Skip
        if ($destExists && !$sourceExists) {
            $this->line("<comment>[ALREADY PRIVATE]</comment> {$context}: {$path}");
            return 'skipped';
        }

        // Scenario 2: Source missing in both private and public
        if (!$sourceExists && !$destExists) {
            $this->warn("[SOURCE MISSING] {$context}: {$path} does not exist on disk.");
            Log::warning("Photo migration: source missing for {$context} at {$path}");
            return 'skipped';
        }

        // Scenario 3: Destination exists AND source exists -> Verify content integrity via SHA256 & Size
        if ($destExists && $sourceExists) {
            $sourceSize = filesize($sourceFullPath);
            $destSize   = filesize($destFullPath);
            $sourceHash = hash_file('sha256', $sourceFullPath);
            $destHash   = hash_file('sha256', $destFullPath);

            $isMatch = ($sourceSize === $destSize) && hash_equals($sourceHash, $destHash);

            if ($isMatch && !$force) {
                $this->info("[VERIFIED MATCH] {$context}: Private destination matches public source.");
                if (!$dryRun) {
                    try {
                        DB::transaction(function () use ($dbUpdateCallback, $path) {
                            $dbUpdateCallback($path);
                        });
                        Storage::disk('public')->delete($path);
                    } catch (\Throwable $e) {
                        $this->error("[DB UPDATE FAILED] {$context}: Database update failed. Public copy PRESERVED.");
                        Log::error("Photo migration DB update failed for {$path}: " . $e->getMessage());
                        return 'failed';
                    }
                }
                return 'migrated';
            }

            if (!$isMatch && !$force) {
                $this->error("[HASH MISMATCH] {$context}: Destination exists but SHA-256 hash or size differs! Public copy PRESERVED.");
                Log::error("Photo migration hash mismatch for {$path}. Public: {$sourceHash}, Dest: {$destHash}");
                return 'failed';
            }
        }

        if ($dryRun) {
            $this->line("<info>[DRY RUN MIGRATE]</info> {$context}: {$path}");
            return 'migrated';
        }

        $destDir = dirname($destFullPath);
        if (!file_exists($destDir)) {
            mkdir($destDir, 0755, true);
        }

        // Step 1: Copy to private storage
        if (!copy($sourceFullPath, $destFullPath)) {
            $this->error("[COPY FAILED] {$context}: Unable to copy {$sourceFullPath} to {$destFullPath}");
            Log::error("Photo migration: Copy failed for {$path}");
            return 'failed';
        }

        // Step 2: Verify copy SHA-256 hash and byte size
        $sourceSize = filesize($sourceFullPath);
        $destSize   = filesize($destFullPath);
        $sourceHash = hash_file('sha256', $sourceFullPath);
        $destHash   = hash_file('sha256', $destFullPath);

        if ($sourceSize !== $destSize || !hash_equals($sourceHash, $destHash)) {
            $this->error("[VERIFY FAILED] {$context}: SHA256 hash or size mismatch on copied destination.");
            Storage::disk('local')->delete($path);
            return 'failed';
        }

        // Step 3: Execute DB Update inside DB Transaction
        try {
            DB::transaction(function () use ($dbUpdateCallback, $path) {
                $dbUpdateCallback($path);
            });
        } catch (\Throwable $e) {
            $this->error("[DB TRANSACTION FAILED] {$context}: Database update failed. Public copy PRESERVED.");
            Log::error("Photo migration DB transaction failed for {$path}: " . $e->getMessage());
            // Preserve public copy, remove uncommitted private copy
            Storage::disk('local')->delete($path);
            return 'failed';
        }

        // Step 4: ONLY after DB transaction & private copy verification succeed, delete public copy
        Storage::disk('public')->delete($path);
        $this->info("<info>[MIGRATED & VERIFIED]</info> {$context}: Moved to private storage, DB updated, and public copy purged.");

        return 'migrated';
    }
}
