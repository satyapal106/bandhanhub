<?php

namespace App\Services;

use App\Models\Plan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PlanVersionService
{
    /**
     * Create a new initial Plan family and assign V1 inside a transaction.
     */
    public function createInitialPlan(array $data): Plan
    {
        return DB::transaction(function () use ($data) {
            $baseSlug = Str::slug($data['name']);
            if (empty($data['plan_family'])) {
                $data['plan_family'] = $baseSlug;
            }
            if (empty($data['slug'])) {
                $count = Plan::withTrashed()->where('slug', 'like', "{$baseSlug}%")->count();
                $data['slug'] = $count > 0 ? "{$baseSlug}-" . time() : $baseSlug;
            }
            $data['version'] = 'V1';
            $data['is_visible'] = $data['is_visible'] ?? true;

            return Plan::create($data);
        });
    }

    /**
     * Duplicate an existing Plan as a new version (e.g. V2, V3) inside a transaction with lockForUpdate().
     */
    public function duplicateAsNewVersion(Plan $oldPlan): Plan
    {
        return DB::transaction(function () use ($oldPlan) {
            $latest = Plan::withTrashed()
                ->where('plan_family', $oldPlan->plan_family)
                ->lockForUpdate()
                ->orderByDesc('id')
                ->first();

            $nextVerNum = 2;
            if ($latest && preg_match('/V(\d+)/i', $latest->version, $matches)) {
                $nextVerNum = ((int) $matches[1]) + 1;
            }

            $newPlan = $oldPlan->replicate(['uuid', 'slug', 'version', 'created_by', 'updated_by']);
            $newPlan->name = $oldPlan->name . ' (New Version)';
            $newPlan->plan_family = $oldPlan->plan_family;
            $newPlan->version = 'V' . $nextVerNum;
            $newPlan->slug = $oldPlan->plan_family . '-v' . $nextVerNum . '-' . time();
            $newPlan->is_active = false;
            $newPlan->is_visible = false;
            $newPlan->created_by = auth()->id();
            $newPlan->save();

            return $newPlan;
        });
    }
}
