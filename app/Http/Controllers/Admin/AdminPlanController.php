<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Plan;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;

class AdminPlanController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('role:Super Admin|Admin'),
        ];
    }

    public function index()
    {
        $plans = Plan::withCount(['subscriptions as active_subscribers_count' => function ($query) {
            $query->where('status', 'active')->where('expires_at', '>', now());
        }])->orderBy('sort_order')->get();

        return view('admin.plans.index', compact('plans'));
    }

    public function create()
    {
        return view('admin.plans.form');
    }

    public function store(Request $request, \App\Services\PlanVersionService $versionService)
    {
        $data = $this->validatePlan($request);
        $data['features'] = $request->input('features', []);
        $data['created_by'] = auth()->id();
        
        $plan = $versionService->createInitialPlan($data);
        
        activity()->performedOn($plan)
            ->causedBy(auth()->user())
            ->log('Created new membership plan: ' . $plan->name);

        \App\Services\PlanNotificationService::dispatchForNewPlan($plan);
            
        return redirect()->route('admin.plans.index')->with('success', 'Plan created successfully.');
    }

    public function edit(Plan $plan)
    {
        return view('admin.plans.form', compact('plan'));
    }

    public function update(Request $request, Plan $plan)
    {
        $data = $this->validatePlan($request, $plan->id);
        $data['features'] = $request->input('features', []);
        $data['updated_by'] = auth()->id();
        if ($plan->name !== $data['name']) {
            $slug = Str::slug($data['name']);
            $exists = Plan::where('slug', $slug)->where('id', '!=', $plan->id)->exists();
            $data['slug'] = $exists ? "{$slug}-" . time() : $slug;
        }

        $oldPrices = $plan->only(\App\Services\PlanNotificationService::PRICE_FIELDS);
        $oldDaysPricing = $plan->getDaysOptions();

        $plan->update($data);
        
        activity()->performedOn($plan)
            ->causedBy(auth()->user())
            ->log('Updated membership plan: ' . $plan->name);

        $freshPlan = $plan->fresh();
        $priceChange = \App\Services\PlanNotificationService::findPrimaryPriceChange($freshPlan, $oldPrices, $oldDaysPricing);
        \App\Services\PlanNotificationService::dispatchForPriceChange($freshPlan, $oldPrices, $oldDaysPricing);

        $successMsg = ($priceChange && $freshPlan->is_active && $freshPlan->is_visible)
            ? 'Plan updated successfully. Offer notifications are being dispatched to non-subscribed users.'
            : 'Plan updated successfully.';

        return redirect()->route('admin.plans.index')->with('success', $successMsg);
    }

    public function destroy(Plan $plan)
    {
        $name = $plan->name;
        $activeCount = \App\Models\Subscription::where('plan_id', $plan->id)->where('status', 'active')->where('expires_at', '>', now())->count();
        $plan->delete();
        
        activity()->causedBy(auth()->user())
            ->log('Deleted membership plan: ' . $name);
            
        if ($activeCount > 0) {
            return redirect()->route('admin.plans.index')->with('success', "Plan '{$name}' has been archived. Note: {$activeCount} active subscriber(s) will continue enjoying this plan until their current subscription expires.");
        }

        return redirect()->route('admin.plans.index')->with('success', 'Plan deleted successfully.');
    }

    public function duplicate(Plan $plan, \App\Services\PlanVersionService $versionService)
    {
        $newPlan = $versionService->duplicateAsNewVersion($plan);

        activity()->performedOn($newPlan)
            ->causedBy(auth()->user())
            ->log('Duplicated membership plan to new version: ' . $newPlan->name);

        return redirect()->route('admin.plans.edit', $newPlan->id)->with('success', 'Plan duplicated as new version successfully. You can now adjust pricing and features.');
    }

    public function toggleActive(Request $request, Plan $plan)
    {
        $activeCount = \App\Models\Subscription::where('plan_id', $plan->id)->where('status', 'active')->where('expires_at', '>', now())->count();
        $plan->update(['is_active' => $request->boolean('is_active')]);
        
        if (!$request->boolean('is_active') && $activeCount > 0) {
            return response()->json([
                'success' => "Plan deactivated. Note: {$activeCount} active subscriber(s) will continue using this plan until expiry.",
                'active_subscribers' => $activeCount
            ]);
        }

        return response()->json(['success' => 'Plan status updated.']);
    }

    public function toggleVisible(Request $request, Plan $plan)
    {
        $plan->update(['is_visible' => $request->boolean('is_visible')]);
        return response()->json(['success' => 'Plan frontend visibility updated.']);
    }
    
    public function compare()
    {
        $plans = Plan::orderBy('sort_order')->get();
        return view('admin.plans.compare', compact('plans'));
    }

    private function validatePlan(Request $request, $id = null)
    {
        // Strip completely blank days_pricing rows before validation
        $rawDays = $request->input('days_pricing', []);
        if (is_array($rawDays)) {
            $filteredDays = array_values(array_filter($rawDays, function ($row) {
                if (!is_array($row)) {
                    return false;
                }
                $days = trim((string) ($row['days'] ?? ''));
                $price = trim((string) ($row['price'] ?? ''));
                $label = trim((string) ($row['label'] ?? ''));
                return $days !== '' || $price !== '' || $label !== '';
            }));
            $request->merge(['days_pricing' => $filteredDays]);
        }

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'short_description' => 'nullable|string|max:255',
            'description' => 'nullable|string',
            'monthly_price' => 'nullable|numeric|min:0',
            'quarterly_price' => 'nullable|numeric|min:0',
            'half_yearly_price' => 'nullable|numeric|min:0',
            'yearly_price' => 'nullable|numeric|min:0',
            'lifetime_price' => 'nullable|numeric|min:0',
            'days_pricing' => 'nullable|array',
            'days_pricing.*.days' => 'required|integer|min:1|max:3650|distinct',
            'days_pricing.*.price' => 'required|numeric|min:0',
            'days_pricing.*.label' => 'nullable|string|max:100',
            'joining_fee' => 'nullable|numeric|min:0',
            'renewal_price' => 'nullable|numeric|min:0',
            'trial_days' => 'required|integer|min:0',
            'sort_order' => 'required|integer|min:0',
            'color' => 'nullable|string|max:50',
            'badge' => 'nullable|string|max:50',
            'icon' => 'nullable|string|max:50',
            'is_recommended' => 'boolean',
            'is_popular' => 'boolean',
            'is_active' => 'boolean',
            'is_visible' => 'boolean',
            'features' => 'nullable|array',
        ], [
            'days_pricing.*.days.required' => 'Please enter the number of days for each days-wise pricing row.',
            'days_pricing.*.days.integer'  => 'Duration days must be a whole number.',
            'days_pricing.*.days.min'      => 'Duration days must be at least 1 day.',
            'days_pricing.*.days.max'      => 'Duration days cannot exceed 3650 days.',
            'days_pricing.*.days.distinct' => 'Duplicate duration days are not allowed in Days-Wise pricing.',
            'days_pricing.*.price.required' => 'Please enter a price for each days-wise pricing row.',
            'days_pricing.*.price.numeric'  => 'Days-wise price must be a valid number.',
            'days_pricing.*.price.min'      => 'Days-wise price cannot be negative.',
        ]);

        // Normalize and sort days_pricing by days ascending
        $daysRows = $validated['days_pricing'] ?? [];
        if (!empty($daysRows)) {
            usort($daysRows, fn ($a, $b) => ((int) $a['days']) <=> ((int) $b['days']));
            $validated['days_pricing'] = array_map(function ($row) {
                $days = (int) $row['days'];
                $label = trim((string) ($row['label'] ?? ''));
                return [
                    'days'  => $days,
                    'price' => round((float) $row['price'], 2),
                    'label' => $label !== '' ? $label : ($days . ' ' . ($days === 1 ? 'Day' : 'Days')),
                ];
            }, $daysRows);
        } else {
            $validated['days_pricing'] = null;
        }

        return $validated;
    }
}
