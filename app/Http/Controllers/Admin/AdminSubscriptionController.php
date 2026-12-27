<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Subscription;
use App\Models\User;
use App\Models\Plan;
use App\Models\UserNotification;
use Carbon\Carbon;
use Illuminate\Http\Request;
use App\Services\PaytmService;
use App\Services\RazorpayService;
use App\Services\PaymentService;
use App\Services\SubscriptionService;
use App\Services\PaymentLogger;
use App\Models\PaymentLog;

class AdminSubscriptionController extends Controller
{

    public function index(Request $request)
    {
        $stats = [
            'active'  => Subscription::where('status', 'active')->count(),
            'expired' => Subscription::where('status', 'expired')->count(),
            'trial'   => Subscription::where('status', 'trial')->count(),
            'revenue' => Subscription::whereIn('status', ['active', 'expired'])->sum('amount'),
        ];

        // Monthly revenue chart data (Last 6 months)
        $sixMonthsAgo = now()->subMonths(5)->startOfMonth();
        $recentSubs = Subscription::whereIn('status', ['active', 'expired'])
                        ->where('created_at', '>=', $sixMonthsAgo)
                        ->select('created_at', 'amount')
                        ->get();
                        
        $monthlyRevenue = [];
        for ($i = 5; $i >= 0; $i--) {
            $month = now()->subMonths($i);
            $monthlyRevenue[$month->format('M')] = 0;
        }

        foreach ($recentSubs as $sub) {
            $monthKey = $sub->created_at->format('M');
            if (isset($monthlyRevenue[$monthKey])) {
                $monthlyRevenue[$monthKey] += $sub->amount;
            }
        }
        
        $planDistribution = [];
        $activePlans = Plan::active()->get();
        
        $planCounts = Subscription::where('status', 'active')
            ->whereNotNull('plan_id')
            ->selectRaw('plan_id, count(*) as total')
            ->groupBy('plan_id')
            ->pluck('total', 'plan_id');

        foreach ($activePlans as $p) {
            $planDistribution[$p->name] = $planCounts->get($p->id, 0);
        }

        $query = Subscription::with(['user.profile', 'subscriptionPlan']);
        
        if ($request->filled('status') && $request->status !== 'all') {
            $query->where('status', $request->status);
        }
        if ($request->filled('plan_id') && $request->plan_id !== 'all') {
            $query->where('plan_id', $request->plan_id);
        }
        if ($request->filled('search')) {
            $s = $request->search;
            $query->whereHas('user', function($q) use ($s) {
                $q->where('name', 'like', "%$s%")->orWhere('email', 'like', "%$s%");
            });
        }

        $subscriptions = $query->latest()->paginate(20)->withQueryString();
        $users = User::where('role', 'user')->select('id', 'name', 'email')->get();
        $plans = Plan::active()->orderBy('sort_order')->get();

        return view('admin.subscriptions.index', compact('subscriptions', 'stats', 'monthlyRevenue', 'planDistribution', 'users', 'plans'));
    }

    public function show(int $id)
    {
        $subscription = Subscription::with(['user.profile', 'subscriptionPlan'])->findOrFail($id);
        $history = Subscription::with('subscriptionPlan')->where('user_id', $subscription->user_id)
                                ->orderBy('created_at', 'desc')
                                ->get();
        $plans = Plan::active()->orderBy('sort_order')->get();
        return view('admin.subscriptions.show', compact('subscription', 'history', 'plans'));
    }

    public function activate(int $id)
    {
        $sub = Subscription::with('subscriptionPlan')->findOrFail($id);
        $plan = $sub->subscriptionPlan ?? Plan::where('slug', $sub->plan)->first();

        $days = (int) ($sub->duration_days ?? 0);
        if ($days <= 0) {
            if ($plan && ($resolved = $plan->resolveBillingOption($sub->billing_cycle))) {
                $days = $resolved['duration_days'];
            } elseif (preg_match('/^days_(\d+)$/', (string) $sub->billing_cycle, $m)) {
                $days = (int) $m[1];
            } else {
                $days = Plan::STANDARD_CYCLE_DAYS[$sub->billing_cycle] ?? 30;
            }
        }

        $sub->update([
            'status'     => 'active',
            'payment_status' => 'paid',
            'starts_at'  => now(),
            'expires_at' => now()->addDays($days),
            'next_billing_date' => now()->addDays($days),
            'plan_name' => $plan ? $plan->name : ucfirst($sub->plan ?? 'Free'),
            'plan_version' => $plan ? ($plan->version ?? 'V1') : 'V1',
            'duration_days' => $days,
            'features_snapshot' => $plan ? $plan->features : null,
        ]);
        
        if ($plan && !$plan->isFreePlan()) {
            $sub->user->profile()->update(['is_premium' => true]);
        }
        
        // Ensure financial payment record exists
        if ($sub->amount > 0 || $plan) {
            $invNum = 'INV-' . date('Ymd') . '-' . str_pad($sub->id, 5, '0', STR_PAD_LEFT);
            if (!\App\Models\SubscriptionPayment::where('invoice_number', $invNum)->exists()) {
                \App\Models\SubscriptionPayment::create([
                    'subscription_id' => $sub->id,
                    'price_paid' => $sub->amount,
                    'currency' => $sub->currency ?? 'INR',
                    'subtotal' => $sub->amount,
                    'discount' => 0,
                    'tax' => 0,
                    'grand_total' => $sub->amount,
                    'payment_gateway' => $sub->payment_gateway ?? 'manual',
                    'transaction_id' => $sub->transaction_id ?? ('ACT_' . time() . '_' . $sub->id),
                    'invoice_number' => $invNum,
                    'paid_at' => now(),
                ]);
            }
        }
        
        $planName = $sub->plan_name ?? ($sub->subscriptionPlan ? $sub->subscriptionPlan->name : $sub->plan);
        UserNotification::send($sub->user_id, 'sub_activated', 'Subscription Activated 🎉', "Your {$planName} plan is now active.", null, route('dashboard'));
        
        activity()->performedOn($sub)->causedBy(auth()->user())->log('Activated subscription for ' . $sub->user->name);
        
        return back()->with('success', 'Subscription activated successfully.');
    }

    public function cancel(int $id)
    {
        $sub = Subscription::findOrFail($id);
        $sub->update(['status' => 'cancelled', 'auto_renew' => false]);
        
        // Remove premium if no other active sub exists
        $hasActive = Subscription::where('user_id', $sub->user_id)->where('id', '!=', $id)->where('status', 'active')->exists();
        if (!$hasActive) {
            $sub->user->profile()->update(['is_premium' => false]);
        }
        
        UserNotification::send($sub->user_id, 'sub_cancelled', 'Subscription Cancelled', "Your subscription has been cancelled.", null, route('dashboard'));
        
        activity()->performedOn($sub)->causedBy(auth()->user())->log('Cancelled subscription for ' . $sub->user->name);

        return back()->with('success', 'Subscription cancelled.');
    }
    
    public function extend(Request $request, int $id)
    {
        $request->validate(['days' => 'required|integer|min:1']);
        $sub = Subscription::findOrFail($id);
        
        $newExpiry = Carbon::parse($sub->expires_at)->addDays($request->days);
        $sub->update([
            'expires_at' => $newExpiry,
            'next_billing_date' => $newExpiry
        ]);
        
        activity()->performedOn($sub)->causedBy(auth()->user())->log("Extended subscription validity by {$request->days} days for " . $sub->user->name);

        return back()->with('success', "Subscription extended by {$request->days} days.");
    }
    
    public function assign(Request $request)
    {
        $request->validate([
            'user_id'       => 'required|exists:users,id',
            'plan_id'       => 'required|exists:plans,id',
            'billing_cycle' => ['required', 'string', 'regex:/^(monthly|quarterly|half_yearly|yearly|lifetime|custom_days|days_[1-9]\d*)$/'],
            'custom_days'   => 'required_if:billing_cycle,custom_days|nullable|integer|min:1|max:3650',
            'amount'        => 'required|numeric|min:0'
        ]);
        
        $user = User::findOrFail($request->user_id);
        $plan = Plan::findOrFail($request->plan_id);
        
        // Deactivate old active subscriptions
        Subscription::where('user_id', $user->id)->whereIn('status', ['active', 'trial'])->update(['status' => 'expired', 'auto_renew' => false]);
        
        $billingCycle = $request->billing_cycle;
        if ($billingCycle === 'custom_days') {
            $days = (int) $request->custom_days;
            $billingCycle = 'days_' . $days;
        } elseif ($resolved = $plan->resolveBillingOption($billingCycle)) {
            $days = $resolved['duration_days'];
        } elseif (preg_match('/^days_(\d+)$/', $billingCycle, $m)) {
            $days = (int) $m[1];
        } else {
            $days = Plan::STANDARD_CYCLE_DAYS[$billingCycle] ?? 30;
        }

        $isPaidPlan = !$plan->isFreePlan() || (float) $request->amount > 0;
        
        $sub = Subscription::create([
            'user_id' => $user->id,
            'plan_id' => $plan->id,
            'plan_name' => $plan->name,
            'plan_version' => $plan->version ?? 'V1',
            'plan' => $plan->slug, // legacy string
            'amount' => $request->amount,
            'currency' => 'INR',
            'billing_cycle' => $billingCycle,
            'duration_days' => $days,
            'features_snapshot' => $plan->features,
            'status' => $isPaidPlan ? 'active' : 'trial',
            'payment_status' => $request->amount > 0 ? 'paid' : 'pending',
            'starts_at' => now(),
            'expires_at' => now()->addDays($days),
            'next_billing_date' => now()->addDays($days),
            'auto_renew' => false,
            'payment_gateway' => 'manual',
            'gateway_order_id' => 'MANUAL_'.time()
        ]);
        
        if ($request->amount > 0 || !$plan->isFreePlan()) {
            \App\Models\SubscriptionPayment::create([
                'subscription_id' => $sub->id,
                'price_paid' => $request->amount,
                'currency' => 'INR',
                'subtotal' => $request->amount,
                'discount' => 0,
                'tax' => 0,
                'grand_total' => $request->amount,
                'payment_gateway' => 'manual',
                'transaction_id' => 'MANUAL_' . time() . '_' . $sub->id,
                'invoice_number' => 'INV-' . date('Ymd') . '-' . str_pad($sub->id, 5, '0', STR_PAD_LEFT),
                'paid_at' => now(),
            ]);
        }
        
        if ($isPaidPlan) {
            $user->profile()->update(['is_premium' => true]);
        }
        
        UserNotification::send($user->id, 'sub_assigned', 'Membership Plan Assigned', "An administrator has manually assigned you the {$plan->name} plan.", null, route('dashboard'));
        
        activity()->performedOn($sub)->causedBy(auth()->user())->log("Assigned {$plan->name} plan to " . $user->name);

        return back()->with('success', "{$plan->name} subscription assigned to user manually.");
    }

    /**
     * Admin Paytm & Razorpay Gateway Payment Status Check Page.
     * GET /admin/subscriptions/status-check
     */
    public function statusPage(Request $request, PaytmService $paytmService, RazorpayService $razorpayService)
    {
        $orderId = trim((string) ($request->input('order_id') ?? $request->query('order_id') ?? ''));
        $subscription = null;
        $statusResult = null;

        if (!empty($orderId)) {
            $subscription = Subscription::with(['user.profile', 'subscriptionPlan', 'payments'])
                ->where('gateway_order_id', $orderId)
                ->orWhere('gateway_payment_id', $orderId)
                ->first();

            $isRazorpay = ($subscription && $subscription->payment_gateway === 'razorpay')
                || str_starts_with($orderId, 'order_')
                || str_starts_with($orderId, 'pay_');

            if ($isRazorpay && $razorpayService->isConfigured()) {
                $statusResult = $razorpayService->syncOrderStatus($orderId);
            } elseif ($paytmService->isConfigured()) {
                $statusResult = $paytmService->getTransactionStatus($orderId);
            }
        }

        // Recent subscription orders with gateway order ID
        $recentOrders = Subscription::with(['user.profile', 'subscriptionPlan'])
            ->whereNotNull('gateway_order_id')
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('admin.subscriptions.status', compact('orderId', 'subscription', 'statusResult', 'recentOrders'));
    }

    /**
     * Admin Sync and Force-Activate subscription from verified Paytm S2S status.
     * POST /admin/subscriptions/sync-status
     */
    public function syncPaytmStatus(Request $request, PaytmService $paytmService, SubscriptionService $subscriptionService)
    {
        $request->validate([
            'order_id' => 'required|string|max:100',
        ]);

        $orderId = trim($request->input('order_id'));
        $sub = Subscription::with(['user.profile', 'subscriptionPlan'])
            ->where('gateway_order_id', $orderId)
            ->orWhere('gateway_payment_id', $orderId)
            ->first();

        if (!$sub) {
            return redirect()->route('admin.subscriptions.status', ['order_id' => $orderId])
                ->with('error', "No subscription found matching Order ID: {$orderId}");
        }

        $statusResult = $paytmService->getTransactionStatus($orderId);

        if (empty($statusResult['success'])) {
            $msg = $statusResult['resultMsg'] ?? 'Paytm transaction is not marked as successful.';
            return redirect()->route('admin.subscriptions.status', ['order_id' => $orderId])
                ->with('error', "Cannot sync: Paytm Gateway reported: '{$msg}' (Status: " . ($statusResult['resultStatus'] ?? 'UNKNOWN') . ")");
        }

        $txnId = $statusResult['txnId'] ?: ($sub->gateway_payment_id ?: 'PAYTM_' . time());
        $paymentMetadata = [
            'payment_gateway' => 'paytm',
            'payment_method'  => $statusResult['paymentMethod'] ?? 'Paytm',
            'payment_mode'    => $statusResult['paymentMode'] ?? '',
            'bank_name'       => $statusResult['bankName'] ?? '',
            'bank_txn_id'     => $statusResult['bankTxnId'] ?? '',
            'payment_details' => [
                'gateway'     => 'paytm',
                'admin_id'    => auth()->id(),
                'admin_sync'  => true,
                'synced_at'   => now()->toIso8601String(),
                's2s_status'  => $statusResult,
            ],
        ];

        $sub->update([
            'gateway_payment_id' => $txnId,
            'payment_method'     => $paymentMetadata['payment_method'],
            'payment_mode'       => $paymentMetadata['payment_mode'],
            'bank_name'          => $paymentMetadata['bank_name'],
            'bank_txn_id'        => $paymentMetadata['bank_txn_id'],
            'payment_details'    => $paymentMetadata['payment_details'],
        ]);

        $activatedSub = $subscriptionService->activateFromPayment(
            $sub->user,
            $sub,
            $txnId,
            $orderId,
            $paymentMetadata
        );

        activity()->performedOn($activatedSub)->causedBy(auth()->user())
            ->log("Admin verified Paytm S2S status and activated {$activatedSub->plan_name} plan for {$sub->user->name} (Order: {$orderId})");

        PaymentLogger::logAdminSync($orderId, auth()->id(), $statusResult, "Admin force sync & activation");

        return redirect()->route('admin.subscriptions.status', ['order_id' => $orderId])
            ->with('success', "Order {$orderId} verified successfully with Paytm Gateway! {$activatedSub->plan_name} plan is now active for {$sub->user->name}.");
    }

    /**
     * Admin Sync and Force-Activate subscription from verified Razorpay status.
     * POST /admin/subscriptions/sync-razorpay
     */
    public function syncRazorpayStatus(Request $request, RazorpayService $razorpayService, PaymentService $paymentService, SubscriptionService $subscriptionService)
    {
        $request->validate([
            'order_id' => 'required|string|max:100',
        ]);

        $orderId = trim($request->input('order_id'));
        $sub = Subscription::with(['user.profile', 'subscriptionPlan'])
            ->where('gateway_order_id', $orderId)
            ->orWhere('gateway_payment_id', $orderId)
            ->first();

        if (!$sub) {
            return redirect()->route('admin.subscriptions.status', ['order_id' => $orderId])
                ->with('error', "No subscription found matching Order ID: {$orderId}");
        }

        $syncResult = $razorpayService->syncOrderStatus($orderId);

        if (empty($syncResult['is_paid']) || empty($syncResult['payment_id'])) {
            $status = $syncResult['payment_status'] ?? ($syncResult['order_status'] ?? 'UNKNOWN');
            return redirect()->route('admin.subscriptions.status', ['order_id' => $orderId])
                ->with('error', "Cannot sync: Razorpay Gateway reported status: '{$status}'");
        }

        $paymentEntity = $syncResult['payment_entity'];
        $paymentMetadata = $paymentService->extractRazorpayMetadata($paymentEntity);

        $activatedSub = $subscriptionService->activateFromPayment(
            $sub->user,
            $sub,
            $syncResult['payment_id'],
            $orderId,
            $paymentMetadata
        );

        activity()->performedOn($activatedSub)->causedBy(auth()->user())
            ->log("Admin verified Razorpay status and activated {$activatedSub->plan_name} plan for {$sub->user->name} (Order: {$orderId})");

        PaymentLogger::logAdminSync($orderId, auth()->id(), $syncResult, "Admin force sync & activation via Razorpay");

        return redirect()->route('admin.subscriptions.status', ['order_id' => $orderId])
            ->with('success', "Order {$orderId} verified successfully with Razorpay! {$activatedSub->plan_name} plan is now active for {$sub->user->name}.");
    }

    /**
     * Admin Refund Subscription via Payment Gateway (Razorpay).
     * POST /admin/subscriptions/{id}/refund
     */
    public function refund(Request $request, int $id, RazorpayService $razorpayService)
    {
        $sub = Subscription::with('payments')->findOrFail($id);
        $amount = $request->input('amount') ? (float)$request->input('amount') : (float)$sub->amount;

        $paymentId = $sub->gateway_payment_id;
        if (!$paymentId) {
            $lastPayment = $sub->payments()->latest()->first();
            $paymentId = $lastPayment?->transaction_id;
        }

        if ($sub->payment_gateway === 'razorpay' && !empty($paymentId) && !str_starts_with($paymentId, 'MANUAL_') && !str_starts_with($paymentId, 'ACT_')) {
            $refundResult = $razorpayService->createRefund($paymentId, $amount, [
                'admin_id' => auth()->id(),
                'sub_id'   => $sub->id,
            ]);

            if (!$refundResult['success']) {
                return back()->with('error', 'Razorpay Refund Failed: ' . ($refundResult['message'] ?? 'Unknown error'));
            }
        }

        $sub->update([
            'status'         => 'cancelled',
            'payment_status' => 'refunded',
            'auto_renew'     => false,
        ]);

        $sub->user->profile()->update(['is_premium' => false]);

        activity()->performedOn($sub)->causedBy(auth()->user())->log("Refunded ₹{$amount} for subscription #{$sub->id} of {$sub->user->name}");

        return back()->with('success', "Subscription refunded successfully (₹{$amount}).");
    }

    /**
     * Admin Payment Gateway Activity Logs Page.
     * GET /admin/subscriptions/logs
     */
    public function logsPage(Request $request)
    {
        $query = PaymentLog::with(['user', 'subscription']);

        if ($request->filled('gateway') && $request->gateway !== 'all') {
            $query->gateway($request->gateway);
        }
        if ($request->filled('status') && $request->status !== 'all') {
            $query->status($request->status);
        }
        if ($request->filled('event') && $request->event !== 'all') {
            $query->event($request->event);
        }
        if ($request->filled('search')) {
            $query->search($request->search);
        }

        $logs = $query->latest()->paginate(25)->withQueryString();

        $stats = [
            'total'    => PaymentLog::count(),
            'success'  => PaymentLog::where('status', 'success')->count(),
            'failed'   => PaymentLog::whereIn('status', ['failed', 'critical'])->count(),
            'critical' => PaymentLog::where('status', 'critical')->count(),
        ];

        return view('admin.subscriptions.logs', compact('logs', 'stats'));
    }
}
