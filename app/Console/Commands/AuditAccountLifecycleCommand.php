<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\Account\AccountDeletionService;
use Illuminate\Console\Command;
use Spatie\Activitylog\Models\Activity;

class AuditAccountLifecycleCommand extends Command
{
    protected $signature = 'accounts:audit-lifecycle
        {--dry-run : Report candidate legacy deleted/inactive accounts without modifying data}
        {--repair-confirmed : Repair ONLY historical accounts that have verified permanent deletion evidence}';

    protected $description = 'Inspect legacy deactivated/inactive accounts for deletion evidence without mutating normal deactivated accounts.';

    public function handle(AccountDeletionService $deletionService): int
    {
        $isRepair = (bool) $this->option('repair-confirmed') && !$this->option('dry-run');

        $candidates = User::withTrashed()
            ->where(function ($q) {
                $q->where('status', 'deactivated')
                  ->orWhere('status', 'deleted')
                  ->orWhereNotNull('deleted_at')
                  ->orWhere(function ($sub) {
                      $sub->where('is_active', false)->whereIn('status', ['inactive', 'deactivated']);
                  });
            })
            ->orderBy('id')
            ->get();

        $this->info("Scanned {$candidates->count()} inactive/deactivated/deleted user records.");

        $confirmedDeletionCandidates = [];
        $genuineDeactivatedAccounts = [];

        foreach ($candidates as $user) {
            $activities = Activity::where('subject_type', User::class)
                ->where('subject_id', $user->id)
                ->get();

            $hasDeletionEvidence = $activities->contains(function ($act) {
                $action = strtolower((string) data_get($act->properties, 'action', ''));
                $reason = strtolower((string) data_get($act->properties, 'reason', ''));
                $desc   = strtolower((string) $act->description);

                return str_contains($action, 'delete')
                    || str_contains($reason, 'deleted by user via settings')
                    || str_contains($reason, 'permanently delete')
                    || str_contains($desc, 'deleted user account');
            });

            $rawStatus = is_string($user->status) ? $user->status : ($user->status?->value ?? '');

            if ($hasDeletionEvidence && ($rawStatus !== 'deleted' || !str_starts_with((string) $user->phone, 'deleted_') || $user->active_phone !== null)) {
                $confirmedDeletionCandidates[] = $user;
                $this->line(sprintf(
                    ' [CONFIRMED_LEGACY_DELETE] user_id=%d status=%s active_phone=%s has_subscriptions=%d',
                    $user->id,
                    $rawStatus,
                    $user->active_phone ?? 'NULL',
                    $user->subscriptions()->count()
                ));

                if ($isRepair) {
                    $deletionService->executePermanentDeletion($user, 'historical_deletion_repair', 'Legacy permanent deletion migration repair');
                    $this->info("  -> Repaired and released phone for user_id={$user->id}");
                }
            } else {
                $genuineDeactivatedAccounts[] = $user;
                $this->line(sprintf(
                    ' [PRESERVED_NON_DELETED] user_id=%d status=%s deleted_at=%s',
                    $user->id,
                    $rawStatus,
                    $user->deleted_at?->toIso8601String() ?? 'NULL'
                ));
            }
        }

        $this->newLine();
        $this->table(
            ['Category', 'Count', 'Action Taken'],
            [
                ['Confirmed historical permanent deletion needing release', count($confirmedDeletionCandidates), $isRepair ? 'Repaired' : 'Dry-run only (no changes)'],
                ['Deactivated / other accounts without deletion evidence', count($genuineDeactivatedAccounts), 'Preserved untouched'],
            ]
        );

        return self::SUCCESS;
    }
}
