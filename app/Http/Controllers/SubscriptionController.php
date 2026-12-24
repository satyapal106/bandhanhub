<?php

namespace App\Http\Controllers;

use App\Models\Subscription;
use App\Services\PaymentService;
use App\Services\PaytmService;
use App\Services\RazorpayService;
use App\Services\SubscriptionService;
use App\Services\PaymentLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class SubscriptionController extends Controller
{
    public function __construct(
        protected PaymentService $paymentService,
        protected SubscriptionService $subscriptionService,
        protected PaytmService $paytmService,
        protected RazorpayService $razorpayService
    ) {}

    public function index()
    {
        $user         = Auth::user();
        $subscription = $user->subscription;
        $dbPlans      = \App\Models\Plan::orderBy('sort_order', 'asc')->get();
        if ($dbPlans->isEmpty()) {
            $dbPlans  = \App\Models\Plan::where('is_active', true)->orderBy('sort_order', 'asc')->get();
        }
        $plans        = Subscription::planPricing();
        $features     = Subscription::planFeatures();
        $activeGateway = \App\Models\SiteSetting::getActivePaymentGateway();
        $razorpayKey  = config('services.razorpay.key', '');
        $paytmCheckoutJs = $this->paytmService->getCheckoutJsUrl();
        $paytmMid     = $this->paytmService->getMid();
        $paytmBaseUrl = $this->paytmService->getBaseUrl();

        return view('dashboard.subscription.index', compact(
            'user', 'subscription', 'plans', 'features', 'dbPlans',
            'razorpayKey', 'paytmCheckoutJs', 'paytmMid', 'paytmBaseUrl',
            'activeGateway'
        ));
    }

    public function membership()
    {
        if (Auth::check()) {
            return redirect()->route('subscription.index');
        }

        $plans = \App\Models\Plan::publiclyAvailable()->orderBy('sort_order', 'asc')->get();
        if ($plans->isEmpty()) {
            $plans = \App\Models\Plan::where('is_active', true)->orderBy('sort_order', 'asc')->get();
        }
        if ($plans->isEmpty()) {
            $plans = \App\Models\Plan::orderBy('sort_order', 'asc')->get();
        }
        return view('pages.membership', compact('plans'));
    }

    public function checkout(Request $request)
    {
        $activeGateway = \App\Models\SiteSetting::getActivePaymentGateway();

        // Gracefully handle GET requests (e.g. browser page refresh or direct navigation)
        if ($request->isMethod('get') && !$request->has('plan')) {
            // Check if user has an existing recent pending subscription
            $recentSub = Subscription::where('user_id', Auth::id())
                ->where('status', 'pending')
                ->where('created_at', '>=', now()->subHours(2))
                ->latest()
                ->first();

            if ($recentSub) {
                $subscription = $recentSub;
                $amount = (float) $subscription->amount;
                $razorpayKey = $this->razorpayService->getKey();
                $isRazorpayConfigured = $this->razorpayService->isConfigured();
                $isPaytmConfigured = $this->paytmService->isConfigured();
                $paytmCheckoutJs = $this->paytmService->getCheckoutJsUrl();
                $paytmMid = $this->paytmService->getMid();
                $paytmBaseUrl = $this->paytmService->getBaseUrl();
                return view('pages.checkout', compact('subscription', 'amount', 'razorpayKey', 'isRazorpayConfigured', 'isPaytmConfigured', 'paytmCheckoutJs', 'paytmMid', 'paytmBaseUrl', 'activeGateway'));
            }

            $redirectRoute = Auth::check() ? 'subscription.index' : 'membership';
            return redirect()->route($redirectRoute)->with('info', 'Please select a membership plan to proceed to checkout.');
        }

        $request->validate([
            'plan'          => 'required|string',
            'billing_cycle' => 'nullable|in:monthly,quarterly,half_yearly,yearly,lifetime',
        ]);

        $planRecord = \App\Models\Plan::where('slug', $request->plan)
                        ->orWhere('id', $request->plan)
                        ->first();

        if (!$planRecord) {
            $redirectRoute = Auth::check() ? 'subscription.index' : 'membership';
            return redirect()->route($redirectRoute)->with('error', 'Selected membership plan is invalid.');
        }

        $cycle = $request->input('billing_cycle', 'monthly');
        $priceAttr = $cycle . '_price';
        $amount = (float) ($planRecord->$priceAttr ?? 0);
        if ($amount <= 0) {
            $amount = (float) ($planRecord->monthly_price ?? 0);
        }

        $days = match($cycle) {
            'yearly' => 365,
            'half_yearly' => 180,
            'quarterly' => 90,
            'lifetime' => 36500,
            default => 30
        };

        // Generate or create Razorpay Gateway Order via RazorpayService ONLY if Razorpay is active
        $gatewayOrderId = null;
        if ($activeGateway === 'razorpay' && $this->razorpayService->isConfigured() && $amount > 0) {
            $orderRes = $this->razorpayService->createOrder(
                $amount,
                'sub_' . Auth::id() . '_' . time(),
                [
                    'user_id'   => Auth::id(),
                    'plan_slug' => $planRecord->slug,
                    'plan_name' => $planRecord->name,
                    'cycle'     => $cycle,
                ],
                true
            );
            if (!empty($orderRes['success'])) {
                $gatewayOrderId = $orderRes['order_id'];
            }
        }

        if (empty($gatewayOrderId)) {
            $prefix = $activeGateway === 'paytm' ? 'PAYTM_SUB_' : 'order_';
            $gatewayOrderId = $prefix . \Illuminate\Support\Str::random(14);
        }

        // Re-use existing pending subscription record or create a new one to prevent duplicate pending entries
        $subscription = Subscription::where('user_id', Auth::id())
            ->where('status', 'pending')
            ->latest()
            ->first();

        $subAttributes = [
            'user_id'           => Auth::id(),
            'plan_id'           => $planRecord->id,
            'plan_name'         => $planRecord->name,
            'plan_version'      => $planRecord->version ?? 'V1',
            'plan'              => $planRecord->slug,
            'amount'            => $amount,
            'currency'          => 'INR',
            'billing_cycle'     => $cycle,
            'duration_days'     => $days,
            'features_snapshot' => $planRecord->features,
            'status'            => 'pending',
            'payment_status'    => 'pending',
            'payment_gateway'   => $activeGateway,
            'gateway_order_id'  => $gatewayOrderId,
        ];

        if ($subscription) {
            $subscription->update($subAttributes);
        } else {
            $subscription = Subscription::create($subAttributes);
        }

        $razorpayKey = config('services.razorpay.key');

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'status'           => true,
                'subscription_id'  => $subscription->id,
                'gateway_order_id' => $gatewayOrderId,
                'amount'           => $amount,
                'amount_paise'     => (int) round($amount * 100),
                'currency'         => 'INR',
                'active_gateway'   => $activeGateway,
                'razorpay_key'     => $razorpayKey,
                'plan_name'        => $planRecord->name,
                'user'             => [
                    'name'    => Auth::user()->name,
                    'email'   => Auth::user()->email,
                    'contact' => Auth::user()->phone,
                ],
            ]);
        }

        $isRazorpayConfigured = $this->razorpayService->isConfigured();
        $isPaytmConfigured    = $this->paytmService->isConfigured();
        $paytmCheckoutJs      = $this->paytmService->getCheckoutJsUrl();
        $paytmMid             = $this->paytmService->getMid();
        $paytmBaseUrl         = $this->paytmService->getBaseUrl();

        return view('pages.checkout', compact('subscription', 'amount', 'razorpayKey', 'isRazorpayConfigured', 'isPaytmConfigured', 'paytmCheckoutJs', 'paytmMid', 'paytmBaseUrl', 'activeGateway'));
    }

    public function success(Request $request)
    {
        $subId             = $request->input('subscription_id');
        $orderId           = $request->input('order_id') ?: $request->input('ORDERID');
        $razorpayPaymentId = $request->input('razorpay_payment_id');
        $razorpayOrderId   = $request->input('razorpay_order_id');
        $razorpaySignature = $request->input('razorpay_signature');

        $subscription = null;

        if ($orderId) {
            $subscription = Subscription::where('gateway_order_id', $orderId)->first();
        }

        if (!$subscription && $subId) {
            $subscription = Subscription::find($subId);
        }

        if ($razorpayPaymentId && $razorpayOrderId) {
            $result = $this->paymentService->processCheckoutSuccess(
                Auth::user(),
                $subId ? (int)$subId : null,
                $razorpayPaymentId,
                $razorpayOrderId,
                $razorpaySignature
            );

            if (!$result['success']) {
                if ($request->wantsJson() || $request->ajax()) {
                    return response()->json(['status' => false, 'message' => $result['message']], 400);
                }
                return redirect()->route('subscription.failed')->with('error', $result['message']);
            }

            $subscription = $result['subscription'];
        }

        if (!$subscription && Auth::check()) {
            $subscription = Auth::user()->subscription ?? Subscription::where('user_id', Auth::id())->latest()->first();
        }

        // Security / IDOR Protection: Ensure user can only view their own subscription
        if ($subscription && Auth::check() && !Auth::user()->isAdmin() && (int)$subscription->user_id !== (int)Auth::id()) {
            $subscription = Auth::user()->subscription ?? Subscription::where('user_id', Auth::id())->latest()->first();
        }

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'status'       => true,
                'message'      => 'Subscription activated successfully!',
                'redirect_url' => route('subscription.success', ['subscription_id' => $subscription?->id, 'order_id' => $subscription?->gateway_order_id]),
            ]);
        }

        return view('pages.payment-success', compact('subscription'));
    }

    public function failed(Request $request)
    {
        $error = $request->input('error') ?: session('error') ?: 'Payment could not be completed.';
        return view('pages.payment-failed', compact('error'));
    }

    /**
     * Manually activate a subscription (restricted to local/testing environment).
     */
    public function activate(Request $request)
    {
        if (!app()->environment('local', 'testing')) {
            abort(403, 'Manual subscription activation is disabled in production.');
        }

        $request->validate([
            'plan'          => 'required|string',
            'billing_cycle' => 'required|in:monthly,quarterly,yearly,lifetime',
        ]);

        $subscription = $this->subscriptionService->activateManualTest(
            Auth::user(),
            $request->plan,
            $request->billing_cycle
        );

        return back()->with('success', ucfirst($request->plan).' plan activated successfully!');
    }

    /**
     * Web AJAX Endpoint: Initiate Razorpay Gateway Order for In-Page Popup Checkout.
     * POST /subscription/razorpay/initiate
     */
    public function razorpayInitiate(Request $request)
    {
        $request->validate([
            'plan'            => 'required|string',
            'billing_cycle'   => 'nullable|in:monthly,quarterly,half_yearly,yearly,lifetime',
            'subscription_id' => 'nullable|integer',
        ]);

        $activeGateway = \App\Models\SiteSetting::getActivePaymentGateway();
        if ($activeGateway !== 'razorpay') {
            return response()->json([
                'status'  => false,
                'message' => 'Razorpay payment gateway is currently inactive. Please use the active payment gateway.',
            ], 400);
        }

        $user = Auth::user();
        if (!$user) {
            return response()->json(['status' => false, 'message' => 'Please login to proceed.'], 401);
        }

        $planRecord = \App\Models\Plan::where('slug', $request->plan)
                        ->orWhere('id', $request->plan)
                        ->orWhere('uuid', $request->plan)
                        ->first();

        if (!$planRecord) {
            return response()->json(['status' => false, 'message' => 'Selected membership plan is invalid.'], 422);
        }

        $cycle = $request->input('billing_cycle', 'monthly');
        $priceAttr = $cycle . '_price';
        $amount = (float) ($planRecord->$priceAttr ?? 0);
        if ($amount <= 0 && $cycle !== 'monthly') {
            $amount = (float) ($planRecord->monthly_price ?? 0);
        }

        if ($amount <= 0) {
            return response()->json(['status' => false, 'message' => 'Invalid plan amount for selected billing cycle.'], 422);
        }

        $days = match($cycle) {
            'yearly'      => 365,
            'half_yearly' => 180,
            'quarterly'   => 90,
            'lifetime'    => 36500,
            default       => 30
        };

        $activeGateway = \App\Models\SiteSetting::getActivePaymentGateway();
        if ($activeGateway !== 'razorpay') {
            return response()->json([
                'status'  => false,
                'message' => 'Razorpay payment gateway is currently inactive. Please use the active payment gateway.',
            ], 400);
        }

        if (!$this->razorpayService->isConfigured()) {
            return response()->json(['status' => false, 'message' => 'Razorpay payment gateway credentials not configured.'], 503);
        }

        $receipt = 'sub_' . $user->id . '_' . time();
        $notes = [
            'user_id'   => $user->id,
            'plan_slug' => $planRecord->slug,
            'plan_name' => $planRecord->name,
            'cycle'     => $cycle,
        ];

        $orderResult = $this->razorpayService->createOrder($amount, $receipt, $notes, true);
        if (!$orderResult['success']) {
            return response()->json([
                'status'  => false,
                'message' => $orderResult['message'] ?? 'Failed to create Razorpay order.',
            ], 422);
        }

        $gatewayOrderId = $orderResult['order_id'];
        $amountPaise = $orderResult['amount_paise'];

        // Re-use or create pending subscription
        $subId = $request->input('subscription_id');
        $subscription = null;
        if ($subId) {
            $subscription = Subscription::where('id', $subId)->where('user_id', $user->id)->first();
        }
        if (!$subscription) {
            $subscription = Subscription::where('user_id', $user->id)->where('status', 'pending')->latest()->first();
        }

        $subAttributes = [
            'user_id'           => $user->id,
            'plan_id'           => $planRecord->id,
            'plan_name'         => $planRecord->name,
            'plan_version'      => $planRecord->version ?? 'V1',
            'plan'              => $planRecord->slug,
            'amount'            => $amount,
            'amount_paise'      => $amountPaise,
            'currency'          => 'INR',
            'billing_cycle'     => $cycle,
            'duration_days'     => $days,
            'features_snapshot' => $planRecord->features,
            'status'            => 'pending',
            'payment_status'    => 'pending',
            'payment_gateway'   => 'razorpay',
            'gateway_order_id'  => $gatewayOrderId,
        ];

        if ($subscription) {
            $subscription->update($subAttributes);
        } else {
            $subscription = Subscription::create($subAttributes);
        }

        return response()->json([
            'status'  => true,
            'message' => 'Razorpay order created successfully.',
            'data'    => [
                'order_id'         => $gatewayOrderId,
                'gateway_order_id' => $gatewayOrderId,
                'subscription_id'  => $subscription->id,
                'amount'           => $amount,
                'amount_paise'     => $amountPaise,
                'currency'         => 'INR',
                'key'              => $this->razorpayService->getKey(),
                'name'             => config('app.name', 'BandhanHub'),
                'description'      => $planRecord->name . ' Membership (' . ucfirst($cycle) . ')',
                'prefill'          => [
                    'name'    => $user->name,
                    'email'   => $user->email,
                    'contact' => $user->phone,
                ],
                'notes'            => $notes,
            ],
        ]);
    }

    /**
     * Web AJAX Endpoint: Verify Razorpay Payment Signature and Activate Membership.
     * POST /subscription/razorpay/verify
     */
    public function razorpayVerify(Request $request)
    {
        $request->validate([
            'razorpay_payment_id' => 'required|string',
            'razorpay_order_id'   => 'required|string',
            'razorpay_signature'  => 'required|string',
            'subscription_id'     => 'nullable|integer',
        ]);

        $user = Auth::user();
        if (!$user) {
            return response()->json(['status' => false, 'message' => 'Authentication required.'], 401);
        }

        $result = $this->paymentService->processCheckoutSuccess(
            $user,
            $request->input('subscription_id') ? (int)$request->input('subscription_id') : null,
            $request->input('razorpay_payment_id'),
            $request->input('razorpay_order_id'),
            $request->input('razorpay_signature')
        );

        if (!$result['success']) {
            return response()->json([
                'status'  => false,
                'message' => $result['message'] ?? 'Payment verification failed.',
            ], 400);
        }

        $subscription = $result['subscription'];

        return response()->json([
            'status'       => true,
            'message'      => 'Payment verified and membership activated!',
            'redirect_url' => route('subscription.success') . '?order_id=' . urlencode($subscription->gateway_order_id ?? ''),
            'subscription' => $subscription,
        ]);
    }

    /**
     * Check Razorpay Order Status and Reconcile.
     * GET /subscription/razorpay/status/{orderId?}
     */
    public function checkRazorpayStatus(Request $request, ?string $orderId = null)
    {
        $orderId = $orderId ?: $request->input('order_id');
        if (empty($orderId)) {
            return response()->json(['status' => false, 'message' => 'Order ID is required.'], 422);
        }

        $syncResult = $this->razorpayService->syncOrderStatus($orderId);
        $subscription = Subscription::where('gateway_order_id', $orderId)->first();

        if ($subscription && !empty($syncResult['is_paid']) && $subscription->status === 'pending') {
            $meta = $this->paymentService->extractRazorpayMetadata($syncResult['payment_entity']);
            $subscription = $this->subscriptionService->activateFromPayment(
                $subscription->user,
                $subscription,
                $syncResult['payment_id'],
                $orderId,
                $meta
            );
        }

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'status'       => true,
                'is_paid'      => $syncResult['is_paid'] ?? false,
                'order_status' => $syncResult['order_status'] ?? 'unknown',
                'subscription' => $subscription,
                'data'         => $syncResult,
            ]);
        }

        if (!empty($syncResult['is_paid'])) {
            return redirect()->route('subscription.success', ['order_id' => $orderId]);
        }

        return redirect()->route('subscription.failed', ['error' => 'Payment pending or incomplete.']);
    }

    /**
     * Initiate Paytm Transaction API for Plan (S2S Backend Integration)
     * POST /subscription/paytm/initiate
     */
    public function initiatePaytm(Request $request)
    {
        if ($request->isMethod('get') && !$request->has('plan')) {
            $redirectRoute = Auth::check() ? 'subscription.index' : 'membership';
            return redirect()->route($redirectRoute)->with('info', 'Please select a membership plan to proceed.');
        }

        $request->validate([
            'plan'          => 'required|string',
            'billing_cycle' => 'nullable|in:monthly,quarterly,half_yearly,yearly,lifetime',
            'callback_url'  => 'nullable|url',
        ]);

        $activeGateway = \App\Models\SiteSetting::getActivePaymentGateway();
        if ($activeGateway !== 'paytm') {
            if ($request->wantsJson() || $request->ajax()) {
                return response()->json([
                    'status'  => false,
                    'message' => 'Paytm payment gateway is currently inactive. Please use the active payment gateway.',
                ], 400);
            }
            return back()->with('error', 'Paytm payment gateway is currently inactive.');
        }

        $planRecord = \App\Models\Plan::where('slug', $request->plan)
                        ->orWhere('id', $request->plan)
                        ->orWhere('uuid', $request->plan)
                        ->first();

        if (!$planRecord) {
            if ($request->wantsJson() || $request->ajax()) {
                return response()->json(['status' => false, 'message' => 'Selected membership plan is invalid.'], 404);
            }
            $redirectRoute = Auth::check() ? 'subscription.index' : 'membership';
            return redirect()->route($redirectRoute)->with('error', 'Selected membership plan is invalid.');
        }

        $cycle = $request->input('billing_cycle', 'monthly');
        $priceAttr = $cycle . '_price';
        $amount = (float) ($planRecord->$priceAttr ?? 0);
        if ($amount <= 0 && $cycle !== 'monthly') {
            $amount = (float) ($planRecord->monthly_price ?? 0);
        }

        if ($amount <= 0) {
            if ($request->wantsJson() || $request->ajax()) {
                return response()->json(['status' => false, 'message' => 'The selected plan does not require payment.'], 422);
            }
            return back()->with('error', 'The selected plan does not require payment.');
        }

        $days = match($cycle) {
            'yearly'      => 365,
            'half_yearly' => 180,
            'quarterly'   => 90,
            'lifetime'    => 36500,
            default       => 30
        };

        $user = Auth::user();
        $orderId = 'PAYTM_SUB_' . $user->id . '_' . time() . '_' . strtoupper(Str::random(4));
        $custId = 'CUST_' . str_pad($user->id, 5, '0', STR_PAD_LEFT);
        $amountPaise = (int) round($amount * 100);

        // Re-use and update existing pending subscription from checkout (prevents duplicate pending rows)
        $subId = $request->input('subscription_id');
        $subscription = null;
        if ($subId) {
            $subscription = Subscription::where('id', $subId)->where('user_id', $user->id)->first();
        }
        if (!$subscription) {
            $subscription = Subscription::where('user_id', $user->id)->where('status', 'pending')->latest()->first();
        }

        $subAttributes = [
            'user_id'           => $user->id,
            'plan_id'           => $planRecord->id,
            'plan_name'         => $planRecord->name,
            'plan_version'      => $planRecord->version ?? 'V1',
            'plan'              => $planRecord->slug,
            'amount'            => $amount,
            'amount_paise'      => $amountPaise,
            'currency'          => 'INR',
            'billing_cycle'     => $cycle,
            'duration_days'     => $days,
            'features_snapshot' => $planRecord->features,
            'status'            => 'pending',
            'payment_status'    => 'pending',
            'payment_gateway'   => 'paytm',
            'gateway_order_id'  => $orderId,
        ];

        if ($subscription) {
            $subscription->update($subAttributes);
        } else {
            $subscription = Subscription::create($subAttributes);
        }

        // Security: Whitelist callback_url to prevent Open Redirect & Callback Hijacking
        $callbackUrl = route('subscription.paytm.callback');
        $requestedCallback = $request->input('callback_url');
        if (!empty($requestedCallback)) {
            $appHost = parse_url(config('app.url'), PHP_URL_HOST);
            $targetHost = parse_url($requestedCallback, PHP_URL_HOST);
            if ($targetHost === $appHost || empty($targetHost)) {
                $callbackUrl = $requestedCallback;
            } else {
                Log::warning('Paytm initiation rejected untrusted callback_url host', [
                    'requested_callback' => $requestedCallback,
                    'app_host'           => $appHost,
                ]);
            }
        }

        // Call S2S Initiate Transaction API
        $paytmResponse = $this->paytmService->initiateTransaction($orderId, $amount, $custId, $callbackUrl);

        $subscription->update([
            'gateway_response' => $paytmResponse['raw'] ?? $paytmResponse,
        ]);

        if (!$paytmResponse['success']) {
            if ($request->wantsJson() || $request->ajax()) {
                return response()->json([
                    'status'  => false,
                    'message' => $paytmResponse['resultMsg'] ?? 'Paytm transaction initiation failed.',
                    'code'    => $paytmResponse['resultCode'] ?? '',
                    'data'    => $paytmResponse,
                ], 422);
            }
            return back()->with('error', $paytmResponse['resultMsg'] ?? 'Paytm transaction initiation failed.');
        }

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'status'  => true,
                'message' => 'Paytm transaction initiated successfully.',
                'data'    => [
                    'txnToken'        => $paytmResponse['txnToken'],
                    'orderId'         => $orderId,
                    'subscription_id' => $subscription->id,
                    'amount'          => $amount,
                    'currency'        => 'INR',
                    'mid'             => $this->paytmService->getMid(),
                    'callbackUrl'     => $callbackUrl,
                    'checkoutJsUrl'   => $this->paytmService->getCheckoutJsUrl(),
                    'baseUrl'         => $this->paytmService->getBaseUrl(),
                    'environment'     => $this->paytmService->getEnvironment(),
                    'plan'            => [
                        'id'   => $planRecord->id,
                        'name' => $planRecord->name,
                        'slug' => $planRecord->slug,
                    ],
                ],
            ]);
        }

        return view('pages.paytm-checkout', [
            'subscription'  => $subscription,
            'amount'        => $amount,
            'orderId'       => $orderId,
            'txnToken'      => $paytmResponse['txnToken'],
            'mid'           => $this->paytmService->getMid(),
            'callbackUrl'   => $callbackUrl,
            'checkoutJsUrl' => $this->paytmService->getCheckoutJsUrl(),
        ]);
    }

    /**
     * Handle Paytm Payment Callback
     * POST /subscription/paytm/callback
     */
    public function paytmCallback(Request $request)
    {
        $params   = $request->all();
        $orderId  = $request->input('ORDERID');
        $txnId    = $request->input('TXNID');
        $status   = $request->input('STATUS');
        $respCode = $request->input('RESPCODE');
        $checksum = $request->input('CHECKSUMHASH');
        $amount   = (float) $request->input('TXNAMOUNT', 0);

        Log::info('Paytm payment callback received', [
            'order_id' => $orderId,
            'txn_id'   => $txnId,
            'status'   => $status,
            'code'     => $respCode,
        ]);

        if (empty($orderId)) {
            return redirect()->route('subscription.failed')->with('error', 'Missing Order ID in Paytm callback.');
        }

        $subscription = Subscription::where('gateway_order_id', $orderId)->first();
        if (!$subscription) {
            return redirect()->route('subscription.failed')->with('error', 'Subscription not found for this transaction.');
        }

        $rawPaymentMode = strtoupper(trim((string) $request->input('PAYMENTMODE', '')));
        $bankName       = trim((string) $request->input('BANKNAME', ''));
        $bankTxnId      = trim((string) $request->input('BANKTXNID', ''));
        $gatewayName    = trim((string) $request->input('GATEWAYNAME', ''));
        $txnDate        = trim((string) $request->input('TXNDATE', ''));

        // Resolve human-readable payment method
        $paymentMethod = match($rawPaymentMode) {
            'UPI'           => 'UPI',
            'CC'            => 'Credit Card',
            'DC'            => 'Debit Card',
            'NB'            => 'Net Banking',
            'PPI'           => 'Paytm Wallet',
            'EMI'           => 'EMI',
            'BANK_TRANSFER' => 'Bank Transfer',
            default         => (!empty($rawPaymentMode) ? $rawPaymentMode : 'Paytm')
        };

        $paymentDetails = [
            'gateway'        => 'paytm',
            'payment_method' => $paymentMethod,
            'payment_mode'   => $rawPaymentMode,
            'bank_name'      => $bankName,
            'bank_txn_id'    => $bankTxnId,
            'gateway_name'   => $gatewayName,
            'txn_date'       => $txnDate,
            'order_id'       => $orderId,
            'txn_id'         => $txnId,
            'raw_callback'   => $params,
        ];

        $paymentMetadata = [
            'payment_gateway' => 'paytm',
            'payment_method'  => $paymentMethod,
            'payment_mode'    => $rawPaymentMode,
            'bank_name'       => $bankName,
            'bank_txn_id'     => $bankTxnId,
            'payment_details' => $paymentDetails,
        ];

        // Audit Log: Callback Received
        PaymentLogger::logCallback('paytm', $orderId, $params, $subscription->user_id, $subscription->id);

        // Verify Checksum Signature (FAIL-CLOSED)
        if (!$this->paytmService->verifyCallback($params)) {
            Log::critical('Paytm Callback Checksum Verification Failed!', ['order_id' => $orderId]);
            PaymentLogger::logChecksumFailed('paytm', $orderId, $params, 'Checksum signature verification failed. Transaction rejected.');
            $subscription->update([
                'status'           => 'cancelled',
                'payment_status'   => 'failed',
                'payment_method'   => $paymentMethod,
                'payment_mode'     => $rawPaymentMode,
                'bank_name'        => $bankName,
                'bank_txn_id'      => $bankTxnId,
                'payment_details'  => $paymentDetails,
                'gateway_response' => $params,
            ]);
            return redirect()->route('subscription.failed')->with('error', 'Checksum signature verification failed. Transaction rejected.');
        }

        // Success Check (STATUS == 'TXN_SUCCESS' and RESPCODE == '01')
        if ($status === 'TXN_SUCCESS' && $respCode === '01') {
            // Strict Amount Verification
            if (abs($amount - (float) $subscription->amount) > 0.01) {
                Log::critical('Paytm Payment Amount Mismatch!', [
                    'expected' => $subscription->amount,
                    'received' => $amount,
                    'order_id' => $orderId,
                ]);
                PaymentLogger::logAmountMismatch('paytm', $orderId, (float)$subscription->amount, $amount, $params);
                $subscription->update([
                    'status'           => 'cancelled',
                    'payment_status'   => 'failed',
                    'payment_method'   => $paymentMethod,
                    'payment_mode'     => $rawPaymentMode,
                    'bank_name'        => $bankName,
                    'bank_txn_id'      => $bankTxnId,
                    'payment_details'  => $paymentDetails,
                    'gateway_response' => $params,
                ]);
                return redirect()->route('subscription.failed')->with('error', 'Payment amount discrepancy detected.');
            }

            // Activate subscription
            $subscription->update([
                'gateway_payment_id' => $txnId,
                'gateway_signature'  => $checksum,
                'payment_method'     => $paymentMethod,
                'payment_mode'       => $rawPaymentMode,
                'bank_name'          => $bankName,
                'bank_txn_id'        => $bankTxnId,
                'payment_details'    => $paymentDetails,
                'gateway_response'   => $params,
            ]);

            // Double-verify transaction status via Paytm S2S Transaction Status API (/v3/order/status)
            if ($this->paytmService->isConfigured()) {
                $statusCheck = $this->paytmService->getTransactionStatus($orderId);
                if (!empty($statusCheck['raw'])) {
                    // If S2S confirms success, use enhanced payment mode & bank details
                    if ($statusCheck['success']) {
                        if (!empty($statusCheck['paymentMethod']) && $paymentMethod === 'Paytm') {
                            $paymentMethod = $statusCheck['paymentMethod'];
                        }
                        if (!empty($statusCheck['paymentMode']) && empty($rawPaymentMode)) {
                            $rawPaymentMode = $statusCheck['paymentMode'];
                        }
                        if (!empty($statusCheck['bankName']) && empty($bankName)) {
                            $bankName = $statusCheck['bankName'];
                        }
                        if (!empty($statusCheck['bankTxnId']) && empty($bankTxnId)) {
                            $bankTxnId = $statusCheck['bankTxnId'];
                        }
                        $paymentDetails['s2s_verified'] = true;
                        $paymentDetails['s2s_response'] = $statusCheck['raw'];
                        $paymentMetadata['payment_method'] = $paymentMethod;
                        $paymentMetadata['payment_mode'] = $rawPaymentMode;
                        $paymentMetadata['bank_name'] = $bankName;
                        $paymentMetadata['bank_txn_id'] = $bankTxnId;
                        $paymentMetadata['payment_details'] = $paymentDetails;
                    } elseif ($statusCheck['isFailed'] && config('services.paytm.strict_s2s_callback', false)) {
                        Log::critical('Paytm S2S Transaction Status API reported transaction failure', [
                            'order_id' => $orderId,
                            's2s_data' => $statusCheck,
                        ]);
                        $subscription->update([
                            'status'           => 'cancelled',
                            'payment_status'   => 'failed',
                            'payment_method'   => $paymentMethod,
                            'payment_mode'     => $rawPaymentMode,
                            'bank_name'        => $bankName,
                            'bank_txn_id'      => $bankTxnId,
                            'payment_details'  => $paymentDetails,
                            'gateway_response' => array_merge($params, ['s2s_status' => $statusCheck['raw']]),
                        ]);
                        return redirect()->route('subscription.failed')->with('error', 'Payment verification failed with Paytm gateway status check.');
                    }
                }
            }

            $activatedSub = $this->subscriptionService->activateFromPayment(
                $subscription->user,
                $subscription,
                $txnId,
                $orderId,
                $paymentMetadata
            );

            // Audit Log: Payment and Plan Activation Success
            PaymentLogger::logActivation('paytm', $orderId, $txnId, $amount, $paymentMethod, $paymentMetadata, $subscription->user_id, $subscription->id);

            // Re-authenticate user if session cookie was lost across domains
            if (!Auth::check() && $subscription->user) {
                Auth::login($subscription->user);
            }

            return redirect()->route('subscription.success', [
                'order_id'        => $orderId,
                'subscription_id' => $activatedSub->id,
            ])->with('success', 'Thank you! Your payment was successful and your ' . ($activatedSub->plan_name ?? 'membership') . ' plan is now active!');
        }

        // Failed or aborted transaction
        $errorMsg = $request->input('RESPMSG', 'Payment was not successful or was cancelled.');
        PaymentLogger::logFailed('paytm', $orderId, $txnId, $errorMsg, $params, $subscription->user_id, $subscription->id);

        $subscription->update([
            'status'           => 'cancelled',
            'payment_status'   => 'failed',
            'payment_method'   => $paymentMethod,
            'payment_mode'     => $rawPaymentMode,
            'bank_name'        => $bankName,
            'bank_txn_id'      => $bankTxnId,
            'payment_details'  => $paymentDetails,
            'gateway_response' => $params,
        ]);

        return redirect()->route('subscription.failed')->with('error', $errorMsg);
    }

    /**
     * Show Payment Status Check Page for User Dashboard.
     * GET /dashboard/payment-status
     */
    public function statusCheckPage(Request $request)
    {
        $user = Auth::user();
        $recentOrders = Subscription::with('subscriptionPlan')
            ->where('user_id', $user->id)
            ->whereNotNull('gateway_order_id')
            ->latest()
            ->take(15)
            ->get();

        $orderId = trim((string) ($request->input('order_id') ?? $request->query('order_id') ?? ''));
        $subscription = null;
        $statusResult = null;
        $newlyActivated = false;

        if (!empty($orderId)) {
            $subscription = Subscription::with(['subscriptionPlan', 'payments'])
                ->where('user_id', $user->id)
                ->where(function ($q) use ($orderId) {
                    $q->where('gateway_order_id', $orderId)
                      ->orWhere('gateway_payment_id', $orderId);
                })
                ->first();

            // Authorization check: Only query gateway if order belongs to current user (or user is admin)
            if ($subscription || $user->isAdmin()) {
                if ($this->paytmService->isConfigured()) {
                    $statusResult = $this->paytmService->getTransactionStatus($orderId);

                    // Auto-activate if verified success on Paytm and local status is pending
                    if (!empty($statusResult['success']) && $subscription && $subscription->status === 'pending') {
                        $txnId = $statusResult['txnId'] ?: ($subscription->gateway_payment_id ?: 'PAYTM_' . time());
                        $paymentMetadata = [
                            'payment_gateway' => 'paytm',
                            'payment_method'  => $statusResult['paymentMethod'] ?? 'Paytm',
                            'payment_mode'    => $statusResult['paymentMode'] ?? '',
                            'bank_name'       => $statusResult['bankName'] ?? '',
                            'bank_txn_id'     => $statusResult['bankTxnId'] ?? '',
                            'payment_details' => [
                                'gateway'    => 'paytm',
                                's2s_status' => $statusResult,
                            ],
                        ];

                        $subscription->update([
                            'gateway_payment_id' => $txnId,
                            'payment_method'     => $paymentMetadata['payment_method'],
                            'payment_mode'       => $paymentMetadata['payment_mode'],
                            'bank_name'          => $paymentMetadata['bank_name'],
                            'bank_txn_id'        => $paymentMetadata['bank_txn_id'],
                            'payment_details'    => $paymentMetadata['payment_details'],
                        ]);

                        $this->subscriptionService->activateFromPayment(
                            $user,
                            $subscription,
                            $txnId,
                            $orderId,
                            $paymentMetadata
                        );

                        $subscription->refresh();
                        $newlyActivated = true;
                    }
                }
            } else {
                session()->now('error', 'No order matching this ID was found in your account.');
            }
        }

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success'         => $statusResult['success'] ?? false,
                'order_id'        => $orderId,
                'result_status'   => $statusResult['resultStatus'] ?? 'UNKNOWN',
                'result_code'     => $statusResult['resultCode'] ?? '',
                'result_msg'      => $statusResult['resultMsg'] ?? '',
                'payment_method'  => $statusResult['paymentMethod'] ?? ($subscription->payment_method ?? 'N/A'),
                'payment_mode'    => $statusResult['paymentMode'] ?? ($subscription->payment_mode ?? ''),
                'bank_name'       => $statusResult['bankName'] ?? ($subscription->bank_name ?? ''),
                'bank_txn_id'     => $statusResult['bankTxnId'] ?? ($subscription->bank_txn_id ?? ''),
                'txn_id'          => $statusResult['txnId'] ?? ($subscription->gateway_payment_id ?? ''),
                'txn_amount'      => $statusResult['txnAmount'] ?? ($subscription->amount ?? null),
                'txn_date'        => $statusResult['txnDate'] ?? (optional($subscription?->created_at)->format('d M Y, h:i A')),
                'subscription'    => $subscription ? [
                    'id'             => $subscription->id,
                    'status'         => $subscription->status,
                    'payment_status' => $subscription->payment_status,
                    'plan_name'      => $subscription->plan_name,
                    'amount'         => $subscription->amount,
                ] : null,
                'newly_activated' => $newlyActivated,
            ]);
        }

        return view('dashboard.subscription.status', compact('user', 'recentOrders', 'orderId', 'subscription', 'statusResult', 'newlyActivated'));
    }

    /**
     * Check Paytm Transaction Status via S2S Status API (/v3/order/status).
     * GET/POST /subscription/paytm/status/{orderId?}
     */
    public function checkPaytmStatus(Request $request, ?string $orderId = null)
    {
        $targetOrderId = $orderId ?: $request->input('order_id') ?: $request->input('ORDERID');
        if (empty($targetOrderId)) {
            if ($request->wantsJson() || $request->ajax()) {
                return response()->json(['status' => false, 'message' => 'Missing Order ID.'], 400);
            }
            return redirect()->route('subscription.index')->with('error', 'Order ID is required to check payment status.');
        }

        $subscription = Subscription::where('gateway_order_id', $targetOrderId)->first();

        // Security / IDOR Protection: Ensure authenticated user can only check their own order (unless admin)
        if ($subscription && Auth::check() && !Auth::user()->isAdmin() && (int)$subscription->user_id !== (int)Auth::id()) {
            if ($request->wantsJson() || $request->ajax()) {
                return response()->json(['status' => false, 'message' => 'Unauthorized access to this order status.'], 403);
            }
            return redirect()->route('subscription.status.check')->with('error', 'You are not authorized to check status for this order.');
        }

        $statusCheck = $this->paytmService->getTransactionStatus($targetOrderId);

        // If transaction is confirmed successful on Paytm and subscription is pending, activate it
        if (!empty($statusCheck['success']) && $subscription && $subscription->status === 'pending') {
            $txnId = $statusCheck['txnId'] ?: ($subscription->gateway_payment_id ?: 'PAYTM_' . time());
            $paymentMetadata = [
                'payment_gateway' => 'paytm',
                'payment_method'  => $statusCheck['paymentMethod'] ?? 'Paytm',
                'payment_mode'    => $statusCheck['paymentMode'] ?? '',
                'bank_name'       => $statusCheck['bankName'] ?? '',
                'bank_txn_id'     => $statusCheck['bankTxnId'] ?? '',
                'payment_details' => [
                    'gateway'        => 'paytm',
                    's2s_status'     => $statusCheck,
                ],
            ];

            $subscription->update([
                'gateway_payment_id' => $txnId,
                'payment_method'     => $paymentMetadata['payment_method'],
                'payment_mode'       => $paymentMetadata['payment_mode'],
                'bank_name'          => $paymentMetadata['bank_name'],
                'bank_txn_id'        => $paymentMetadata['bank_txn_id'],
                'payment_details'    => $paymentMetadata['payment_details'],
            ]);

            $this->subscriptionService->activateFromPayment(
                $subscription->user,
                $subscription,
                $txnId,
                $targetOrderId,
                $paymentMetadata
            );
        }

        if ($request->wantsJson() || $request->ajax() || $request->has('json') || $request->query('format') === 'json' || !$request->header('referer')) {
            return response()->json([
                'status'         => $statusCheck['success'] ?? false,
                'order_id'       => $targetOrderId,
                'result_status'  => $statusCheck['resultStatus'] ?? 'UNKNOWN',
                'result_code'    => $statusCheck['resultCode'] ?? '',
                'result_msg'     => $statusCheck['resultMsg'] ?? '',
                'payment_method' => $statusCheck['paymentMethod'] ?? null,
                'bank_name'      => $statusCheck['bankName'] ?? null,
                'bank_txn_id'    => $statusCheck['bankTxnId'] ?? null,
                'data'           => $statusCheck,
            ], 200, [], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
        }

        if (!empty($statusCheck['success'])) {
            return redirect()->route('subscription.success', ['order_id' => $targetOrderId])
                ->with('success', 'Payment status confirmed: ' . ($statusCheck['resultMsg'] ?? 'Success'));
        }

        return redirect()->route('subscription.failed')
            ->with('error', $statusCheck['resultMsg'] ?? 'Transaction was not successful.');
    }
}
