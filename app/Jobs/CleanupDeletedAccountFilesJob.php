<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class CleanupDeletedAccountFilesJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 5;

    /**
     * @var array<int, int>
     */
    public array $backoff = [10, 30, 60, 120];

    /**
     * @param  array<int, string>  $paths  Exact explicit relative storage paths captured prior to commit
     */
    public function __construct(
        public int $deletedUserId,
        public array $paths = []
    ) {}

    public function handle(): void
    {
        $uniquePaths = array_values(array_unique(array_filter(
            $this->paths,
            fn ($p) => is_string($p)
                && $p !== ''
                && !str_starts_with($p, 'http://')
                && !str_starts_with($p, 'https://')
                && !str_starts_with($p, 'assets/')
                && !str_contains($p, '..')
        )));

        foreach ($uniquePaths as $path) {
            foreach (['local', 'public'] as $disk) {
                if (Storage::disk($disk)->exists($path)) {
                    $deleted = Storage::disk($disk)->delete($path);
                    if (!$deleted && Storage::disk($disk)->exists($path)) {
                        Log::warning('CleanupDeletedAccountFilesJob: file deletion retry required', [
                            'user_id' => $this->deletedUserId,
                            'disk'    => $disk,
                            'path'    => $path,
                        ]);
                        throw new \RuntimeException("Failed deleting {$disk}:{$path}");
                    }
                }
            }
        }

        // Purge cached artifacts for the archived user ID only (never touches newly registered user IDs)
        Cache::forget("user_profile_{$this->deletedUserId}");
        Cache::forget("user_photos_{$this->deletedUserId}");
        Cache::forget("user_matches_{$this->deletedUserId}");
    }
}
