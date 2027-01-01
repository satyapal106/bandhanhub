<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\User;
use App\Services\PaymentLogger;
use App\Services\PaymentService;
use App\Services\PaytmChecksum;
use App\Services\PaytmService;
use App\Services\RazorpayService;
use App\Services\SubscriptionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

/**
 * Enterprise Payment Gateway API Controller (V1)
 *
 * Provides complete RESTful APIs for Payment Gateways (Paytm & Razorpay):
 * - Gateway Discovery & Configuration
 * - Membership Plans & Pricing
 * - Paytm S2S Initiate Transaction (txnToken Generation)
 * - Paytm S2S Order Status Verification (/v3/order/status)
 * - Paytm Payment Verification & Activation
 * - Paytm Webhook & API Callback
 * - Razorpay Order Creation & Verification
 * - Razorpay Payment Capture & Refund APIs
 * - Razorpay Webhook Processing
 * - User Payment History & Universal Order Status Inquiry
 */
class PaymentApiController extends Controller
{
    public function __construct(
        protected PaytmService $paytmService,
        protected RazorpayService $razorpayService,
        protected PaymentService $paymentService,
        protected SubscriptionService $subscriptionService
    ) {}

    // ─────────────────────────────────────────────────────────────────────────
    // 1. GATEWAYS DISCOVERY & CONFIGURATION
    // ─────────────────────────────────────────────────────────────────────────

    /**
     * Get Available Payment Gateways and Public Client Configurations.
     * Guaranteed to reflect the currently active gateway in SiteSettings (Razorpay).
     * GET /api/v1/payment/gateways
     */
    public function gateways(): JsonResponse
    {
        $activeGateway    = \App\Models\SiteSetting::getActivePaymentGateway();
        $isRazorpayActive = $this->razorpayService->isActive() && $this->razorpayService->isConfigured();
        $isPaytmActive    = $this->paytmService->isActive() && $this->paytmService->isConfigured();

        return response()->json([
            'status'  => true,
            'message' => 'Available payment gateways retrieved successfully.',
            'data'    => [
                'currency'        => 'INR',
                'currency_symbol' => '₹',
                'active_gateway'  => $activeGateway,
                'default_gateway' => $activeGateway,
                'gateways'        => [
                    'razorpay' => [
                        'name'            => 'Razorpay',
                        'is_active'       => $isRazorpayActive,
                        'is_available'    => $isRazorpayActive,
                        'key_id'          => $isRazorpayActive ? $this->razorpayService->getKey() : '',
                        'supported_modes' => ['UPI', 'Credit/Debit Cards', 'Net Banking', 'Wallets'],
                    ],
                    'paytm' => [
                        'name'            => 'Paytm Payment Gateway',
                        'is_active'       => $isPaytmActive,
                        'is_available'    => $isPaytmActive,
                        'environment'     => $this->paytmService->getEnvironment(),
                        'mid'             => $isPaytmActive ? $this->paytmService->getMid() : '',
                        'website'         => $this->paytmService->getWebsite(),
                        'checkout_js_url' => $this->paytmService->getCheckoutJsUrl(),
                        'supported_modes' => ['UPI', 'Credit/Debit Cards', 'Net Banking', 'Paytm Wallet'],
                    ],
                ],
            ],
        ]);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // 2. PLANS & PRICING
    // ─────────────────────────────────────────────────────────────────────────

    /**
     * List Active Membership Plans.
     * GET /api/v1/payment/plans
     */
    public function plans(Request $request): JsonResponse
    {
        return app(SubscriptionController::class)->plans($request);
    }

    /**
     * Get Details of a Specific Plan.
     * GET /api/v1/payment/plans/{slug}
     */
    public function showPlan(string $planIdentifier): JsonResponse
    {
        return app(SubscriptionController::class)->showPlan($planIdentifier);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // 3. PAYTM PAYMENT GATEWAY APIS
    // ─────────────────────────────────────────────────────────────────────────

    /**
     * Initiate Paytm Transaction (S2S Token Generation).
     * POST /api/v1/payment/paytm/initiate
     */
    public function initiatePaytm(Request $request): JsonResponse
    {
        if (!$this->paytmService->isActive()) {
            $active = \App\Models\SiteSetting::getActivePaymentGateway();
            return response()->json([
                'status'  => false,
                'message' => "Paytm payment gateway is currently inactive. Active gateway is " . ucfirst($active) . ".",
                'error'   => 'GATEWAY_INACTIVE',
            ], 400);
        }

        $request->validate([
            'plan'          => 'required|string',
            'billing_cycle' => ['required', 'string', Plan::billingCycleValidationRule()],
            'callback_url'  => 'nullable|url',
        ]);

        /** @var User $authUser */
        $authUser = $request->user();

        $plan = Plan::where('slug', $request->plan)
            ->orWhere('id', $request->plan)
            ->first();

        if (!$plan) {
            return response()->json([
                'status'  => false,
                'message' => 'Selected membership plan is invalid.',
            ], 422);
        }

        $resolved = $plan->resolveBillingOption($request->billing_cycle);
        if (!$resolved || $resolved['amount'] <= 0) {
            return response()->json([
                'status'  => false,
                'message' => 'Selected plan does not require payment.',
            ], 422);
        }

        $cycle  = $resolved['cycle'];
        $amount = $resolved['amount'];
        $days   = $resolved['duration_days'];

        $orderId     = 'PAYTM_API_' . $authUser->id . '_' . time() . '_' . strtoupper(Str::random(4));
        $custId      = 'CUST_' . str_pad($authUser->id, 5, '0', STR_PAD_LEFT);
        $amountPaise = (int) round($amount * 100);

        // Create pending subscription record
        $subscription = Subscription::create([
            'user_id'           => $authUser->id,
            'plan_id'           => $plan->id,
            'plan_name'         => $plan->name,
            'plan_version'      => $plan->version ?? 'V1',
            'plan'              => $plan->slug,
            'amount'            => $amount,
            'amount_paise'      => $amountPaise,
            'currency'          => 'INR',
            'billing_cycle'     => $cycle,
            'duration_days'     => $days,
            'features_snapshot' => $plan->features,
            'status'            => 'pending',
            'payment_status'    => 'pending',
            'payment_gateway'   => 'paytm',
            'gateway_order_id'  => $orderId,
        ]);

        $callbackUrl = $request->input('callback_url')
            ?: (function_exists('route') && \Illuminate\Support\Facades\Route::has('subscription.paytm.callback')
                ? route('subscription.paytm.callback')
                : url('/subscription/paytm/callback'));

        // Call S2S Initiate Transaction
        $paytmResponse = $this->paytmService->initiateTransaction($orderId, $amount, $custId, $callbackUrl);

        $subscription->update([
            'gateway_response' => $paytmResponse['raw'] ?? $paytmResponse,
        ]);

        if (!$paytmResponse['success']) {
            return response()->json([
                'status'  => false,
                'message' => 'Paytm initiation failed: ' . ($paytmResponse['resultMsg'] ?? 'Unknown error'),
                'data'    => [
                    'orderId'    => $orderId,
                    'resultCode' => $paytmResponse['resultCode'] ?? null,
                    'resultMsg'  => $paytmResponse['resultMsg'] ?? null,
                ],
            ], 422);
        }

        return response()->json([
            'status'  => true,
            'message' => 'Paytm transaction initiated successfully.',
            'data'    => [
                'txnToken'        => $paytmResponse['txnToken'],
                'orderId'         => $orderId,
                'subscription_id' => $subscription->id,
                'amount'          => $amount,
                'amount_paise'    => $amountPaise,
                'currency'        => 'INR',
                'mid'             => $this->paytmService->getMid(),
                'callbackUrl'     => $callbackUrl,
                'checkoutJsUrl'   => $this->paytmService->getCheckoutJsUrl(),
                'environment'     => $this->paytmService->getEnvironment(),
                'plan'            => [
                    'id'   => $plan->id,
                    'name' => $plan->name,
                    'slug' => $plan->slug,
                ],
            ],
        ]);
    }

    /**
     * Query Final Paytm Payment Status (S2S API /v3/order/status).
     * POST /api/v1/payment/paytm/status
     */
    public function checkPaytmStatus(Request $request): JsonResponse
    {
        $request->validate([
            'order_id' => 'required|string',
        ]);

        $orderId = trim($request->input('order_id'));
        $statusResult = $this->paytmService->getTransactionStatus($orderId);

        // Find associated subscription
        $subscription = Subscription::where('gateway_order_id', $orderId)->first();

        // If authenticated user, ensure they own the order
        if ($request->user() && $subscription && $subscription->user_id !== $request->user()->id && !$request->user()->isAdmin()) {
            return response()->json([
                'status'  => false,
                'message' => 'Unauthorized to view this transaction.',
            ], 403);
        }

        return response()->json([
            'status'  => true,
            'message' => 'Transaction status retrieved successfully.',
            'data'    => [
                'order_id'          => $orderId,
                'status'            => $statusResult['resultStatus'] ?? ($statusResult['status'] ?? 'UNKNOWN'),
                'is_success'        => !empty($statusResult['success']),
                'txn_id'            => $statusResult['txnId'] ?? null,
                'bank_txn_id'       => $statusResult['bankTxnId'] ?? null,
                'amount'            => !empty($statusResult['txnAmount']) ? (float)$statusResult['txnAmount'] : null,
                'currency'          => $statusResult['currency'] ?? 'INR',
                'payment_mode'      => $statusResult['paymentMode'] ?? null,
                'bank_name'         => $statusResult['bankName'] ?? null,
                'response_code'     => $statusResult['resultCode'] ?? null,
                'response_message'  => $statusResult['resultMsg'] ?? null,
                'subscription_id'   => $subscription?->id,
                'subscription_status' => $subscription?->status,
                'raw_gateway_data'  => $statusResult,
            ],
        ]);
    }

    /**
     * Verify Paytm Payment & Activate Subscription.
     * POST /api/v1/payment/paytm/verify
     */
    public function verifyPaytmPayment(Request $request): JsonResponse
    {
        $request->validate([
            'order_id'        => 'required|string',
            'txn_id'          => 'required|string',
            'subscription_id' => 'nullable|integer',
            'checksum'        => 'nullable|string',
        ]);

        /** @var User $authUser */
        $authUser = $request->user();
        $orderId  = trim($request->input('order_id'));
        $txnId    = trim($request->input('txn_id'));

        $subscription = null;
        if ($request->filled('subscription_id')) {
            $subscription = Subscription::where('id', $request->input('subscription_id'))
                ->where('user_id', $authUser->id)
                ->first();
        }

        if (!$subscription) {
            $subscription = Subscription::where('gateway_order_id', $orderId)
                ->where('user_id', $authUser->id)
                ->first();
        }

        if (!$subscription) {
            return response()->json([
                'status'  => false,
                'message' => 'Subscription record not found for the specified order.',
            ], 404);
        }

        // Idempotency check: already active
        if ($subscription->status === 'active' && $subscription->gateway_payment_id === $txnId) {
            return response()->json([
                'status'  => true,
                'message' => 'Subscription is already active.',
                'data'    => [
                    'is_premium'   => true,
                    'subscription' => $this->formatSubscription($subscription),
                ],
            ]);
        }

        // Verify with Paytm S2S Status API
        $statusCheck = $this->paytmService->getTransactionStatus($orderId);
        $resultStatus = $statusCheck['resultStatus'] ?? ($statusCheck['status'] ?? '');

        if ($resultStatus !== 'TXN_SUCCESS' && empty($statusCheck['success'])) {
            PaymentLogger::logFailed('paytm', $orderId, $txnId, $statusCheck['resultMsg'] ?? 'Transaction failed', $statusCheck, $authUser->id, $subscription->id);

            return response()->json([
                'status'  => false,
                'message' => 'Paytm transaction verification failed: ' . ($statusCheck['resultMsg'] ?? 'Transaction not successful.'),
            ], 400);
        }

        // Strict Amount Check
        if (!empty($statusCheck['txnAmount']) && abs((float)$statusCheck['txnAmount'] - (float)$subscription->amount) > 0.01) {
            PaymentLogger::logAmountMismatch('paytm', $orderId, (float)$subscription->amount, (float)$statusCheck['txnAmount'], $statusCheck);

            return response()->json([
                'status'  => false,
                'message' => 'Payment amount mismatch detected. Transaction rejected.',
            ], 400);
        }

        $paymentMethod = $statusCheck['paymentMethod'] ?? 'Paytm';
        $paymentMetadata = [
            'payment_gateway' => 'paytm',
            'payment_method'  => $paymentMethod,
            'payment_mode'    => $statusCheck['paymentMode'] ?? '',
            'bank_name'       => $statusCheck['bankName'] ?? '',
            'bank_txn_id'     => $statusCheck['bankTxnId'] ?? '',
            'payment_details' => [
                'gateway'    => 'paytm',
                's2s_status' => $statusCheck,
            ],
        ];

        $subscription->update([
            'gateway_payment_id' => $txnId,
            'gateway_signature'  => $request->input('checksum'),
            'payment_method'     => $paymentMetadata['payment_method'],
            'payment_mode'       => $paymentMetadata['payment_mode'],
            'bank_name'          => $paymentMetadata['bank_name'],
            'bank_txn_id'        => $paymentMetadata['bank_txn_id'],
            'payment_details'    => $paymentMetadata['payment_details'],
        ]);

        $activatedSub = $this->subscriptionService->activateFromPayment(
            $authUser,
            $subscription,
            $txnId,
            $orderId,
            $paymentMetadata
        );

        PaymentLogger::logActivation('paytm', $orderId, $txnId, (float)$activatedSub->amount, $paymentMethod, $paymentMetadata, $authUser->id, $activatedSub->id);

        return response()->json([
            'status'  => true,
            'message' => 'Paytm payment verified and subscription activated successfully!',
            'data'    => [
                'is_premium'   => true,
                'subscription' => $this->formatSubscription($activatedSub),
            ],
        ]);
    }

    /**
     * Headless API Callback Endpoint for Paytm Form POST / JSON Webhook.
     * POST /api/v1/payment/paytm/callback
     */
    public function paytmApiCallback(Request $request): JsonResponse
    {
        $params = $request->all();
        $orderId = $params['ORDERID'] ?? ($params['orderId'] ?? null);

        if (!$orderId) {
            return response()->json([
                'status'  => false,
                'message' => 'ORDERID is missing in callback payload.',
            ], 422);
        }

        $subscription = Subscription::where('gateway_order_id', $orderId)->first();

        // 1. Verify Checksum Signature
        $isValidChecksum = $this->paytmService->verifyCallback($params);
        if (!$isValidChecksum) {
            PaymentLogger::logChecksumFailed('paytm', $orderId, $params, 'Paytm API callback checksum hash verification failed.');
            return response()->json([
                'status'  => false,
                'message' => 'Checksum hash verification failed. Transaction rejected.',
            ], 403);
        }

        $status = strtoupper($params['STATUS'] ?? '');
        $txnId  = $params['TXNID'] ?? null;
        $amount = (float)($params['TXNAMOUNT'] ?? 0);

        if ($status === 'TXN_SUCCESS' && $subscription) {
            $user = $subscription->user;

            $metadata = [
                'payment_gateway' => 'paytm',
                'payment_method'  => $params['PAYMENTMODE'] ?? 'Paytm',
                'payment_mode'    => $params['PAYMENTMODE'] ?? '',
                'bank_name'       => $params['BANKNAME'] ?? '',
                'bank_txn_id'     => $params['BANKTXNID'] ?? '',
                'payment_details' => $params,
            ];

            $activatedSub = $this->subscriptionService->activateFromPayment(
                $user,
                $subscription,
                $txnId,
                $orderId,
                $metadata
            );

            PaymentLogger::logActivation('paytm', $orderId, $txnId, $amount, $metadata['payment_method'], $metadata, $user?->id, $activatedSub->id);

            return response()->json([
                'status'         => true,
                'payment_status' => 'TXN_SUCCESS',
                'message'        => 'Payment confirmed and subscription activated.',
                'data'           => [
                    'order_id'        => $orderId,
                    'txn_id'          => $txnId,
                    'subscription_id' => $activatedSub->id,
                    'amount'          => $amount,
                ],
            ]);
        }

        $errorMsg = $params['RESPMSG'] ?? 'Payment failed or cancelled.';
        if ($subscription) {
            PaymentLogger::logFailed('paytm', $orderId, $txnId, $errorMsg, $params, $subscription->user_id, $subscription->id);
            $subscription->update([
                'status'         => 'cancelled',
                'payment_status' => 'failed',
            ]);
        }

        return response()->json([
            'status'         => false,
            'payment_status' => $status,
            'message'        => $errorMsg,
        ], 400);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // 4. RAZORPAY PAYMENT GATEWAY APIS
    // ─────────────────────────────────────────────────────────────────────────

    /**
     * Create Razorpay Order for Mobile App SDK & Web Checkout.
     * POST /api/v1/payment/razorpay/order
     */
    public function createRazorpayOrder(Request $request): JsonResponse
    {
        if (!$this->razorpayService->isActive()) {
            $active = \App\Models\SiteSetting::getActivePaymentGateway();
            return response()->json([
                'status'  => false,
                'message' => 'Razorpay payment gateway is currently inactive. Active gateway is ' . ucfirst($active) . '.',
                'error'   => 'GATEWAY_INACTIVE',
            ], 400);
        }

        $request->validate([
            'plan'          => 'required|string',
            'billing_cycle' => ['required', 'string', Plan::billingCycleValidationRule()],
        ]);

        /** @var User $authUser */
        $authUser = $request->user();

        $plan = Plan::where('slug', $request->plan)
            ->orWhere('id', $request->plan)
            ->first();

        if (!$plan) {
            return response()->json([
                'status'  => false,
                'message' => 'Selected plan not found.',
            ], 422);
        }

        $resolved = $plan->resolveBillingOption($request->billing_cycle);
        if (!$resolved || $resolved['amount'] <= 0) {
            return response()->json([
                'status'  => false,
                'message' => 'Invalid plan amount for selected billing cycle.',
            ], 422);
        }

        $cycle  = $resolved['cycle'];
        $amount = $resolved['amount'];
        $days   = $resolved['duration_days'];

        if (!$this->razorpayService->isConfigured()) {
            return response()->json([
                'status'  => false,
                'message' => 'Razorpay payment gateway is not configured.',
            ], 503);
        }

        $receipt = 'app_sub_' . $authUser->id . '_' . time();
        $notes = [
            'user_id'   => $authUser->id,
            'plan_id'   => $plan->id,
            'plan_slug' => $plan->slug,
            'plan_name' => $plan->name,
            'cycle'     => $cycle,
        ];

        $orderResult = $this->razorpayService->createOrder($amount, $receipt, $notes, false);

        if (!$orderResult['success']) {
            return response()->json([
                'status'  => false,
                'message' => $orderResult['message'] ?? 'Unable to create Razorpay order.',
                'error'   => $orderResult['error'] ?? null,
            ], 502);
        }

        $gatewayOrderId = $orderResult['order_id'];
        $amountPaise    = $orderResult['amount_paise'];

        $subscription = \Illuminate\Support\Facades\DB::transaction(function () use ($authUser, $plan, $amount, $amountPaise, $cycle, $days, $gatewayOrderId) {
            return Subscription::create([
                'user_id'           => $authUser->id,
                'plan_id'           => $plan->id,
                'plan_name'         => $plan->name,
                'plan_version'      => $plan->version ?? 'V1',
                'plan'              => $plan->slug,
                'amount'            => $amount,
                'amount_paise'      => $amountPaise,
                'currency'          => 'INR',
                'billing_cycle'     => $cycle,
                'duration_days'     => $days,
                'features_snapshot' => $plan->features,
                'status'            => 'pending',
                'payment_status'    => 'pending',
                'payment_gateway'   => 'razorpay',
                'gateway_order_id'  => $gatewayOrderId,
            ]);
        });

        return response()->json([
            'status'  => true,
            'message' => 'Razorpay order created successfully.',
            'data'    => [
                'subscription_id'  => $subscription->id,
                'gateway_order_id' => $gatewayOrderId,
                'order_id'         => $gatewayOrderId,
                'billing_cycle'    => $cycle,
                'duration_days'    => $days,
                'amount'           => $amount,
                'amount_paise'     => $amountPaise,
                'currency'         => 'INR',
                'razorpay_key'     => $this->razorpayService->getKey(),
                'plan'             => [
                    'id'   => $plan->id,
                    'name' => $plan->name,
                    'slug' => $plan->slug,
                ],
                'user'             => [
                    'name'    => $authUser->name,
                    'email'   => $authUser->email,
                    'contact' => $authUser->phone,
                ],
            ],
        ]);
    }

    /**
     * Fetch Razorpay Order and Payments (Status Check).
     * GET /api/v1/payment/razorpay/order/{orderId}
     */
    public function fetchRazorpayOrder(Request $request, string $orderId): JsonResponse
    {
        $user = $request->user();
        $subscription = Subscription::where('gateway_order_id', trim($orderId))->first();
        if (!$user || (!$user->isAdmin() && (!$subscription || $subscription->user_id !== $user->id))) {
            return response()->json([
                'status'  => false,
                'message' => 'Unauthorized to access this Razorpay order.',
            ], 403);
        }

        $order = $this->razorpayService->fetchOrder($orderId);
        if (!$order) {
            return response()->json([
                'status'  => false,
                'message' => 'Razorpay order not found.',
            ], 404);
        }

        $payments = $this->razorpayService->fetchOrderPayments($orderId);

        return response()->json([
            'status'  => true,
            'message' => 'Razorpay order details retrieved.',
            'data'    => [
                'order'    => $order,
                'payments' => $payments,
            ],
        ]);
    }

    /**
     * Manually Capture an Authorized Razorpay Payment.
     * POST /api/v1/payment/razorpay/capture
     */
    public function captureRazorpayPayment(Request $request): JsonResponse
    {
        if (!$request->user()?->isAdmin()) {
            return response()->json([
                'status'  => false,
                'message' => 'Unauthorized. Administrator privileges required.',
            ], 403);
        }

        $request->validate([
            'payment_id' => 'required|string',
            'amount'     => 'required|numeric|min:1',
            'currency'   => 'nullable|string|size:3',
        ]);

        $paymentId = $request->input('payment_id');
        $amount    = (float) $request->input('amount');
        $currency  = strtoupper($request->input('currency', 'INR'));

        $result = $this->razorpayService->capturePayment($paymentId, $amount, $currency);

        if (!$result['success']) {
            return response()->json([
                'status'  => false,
                'message' => $result['message'] ?? 'Failed to capture Razorpay payment.',
            ], 400);
        }

        return response()->json([
            'status'  => true,
            'message' => 'Razorpay payment captured successfully.',
            'data'    => $result['data'] ?? [],
        ]);
    }

    /**
     * Create Refund via Razorpay API.
     * POST /api/v1/payment/razorpay/refund
     */
    public function refundRazorpayPayment(Request $request): JsonResponse
    {
        $request->validate([
            'payment_id'      => 'required|string',
            'subscription_id' => 'nullable|integer',
            'amount'          => 'nullable|numeric|min:1',
            'speed'           => 'nullable|in:normal,optimum',
            'notes'           => 'nullable|array',
        ]);

        /** @var User $user */
        $user = $request->user();
        if (!$user || !$user->isAdmin()) {
            return response()->json([
                'status'  => false,
                'message' => 'Unauthorized. Administrator privileges required to issue refunds.',
            ], 403);
        }

        $subId = $request->input('subscription_id');
        $subscription = null;

        if ($subId) {
            $subscription = Subscription::find($subId);
        }

        if (!$subscription) {
            $subscription = Subscription::where('gateway_payment_id', $request->input('payment_id'))->first();
        }

        $result = $this->razorpayService->createRefund(
            $request->input('payment_id'),
            $request->input('amount') ? (float)$request->input('amount') : null,
            $request->input('notes', ['refunded_by' => $user->id]),
            $request->input('speed', 'normal')
        );

        if (!$result['success']) {
            return response()->json([
                'status'  => false,
                'message' => $result['message'] ?? 'Refund failed.',
            ], 400);
        }

        // Update local subscription and payment record
        if ($subscription) {
            $subscription->update([
                'status'         => 'cancelled',
                'payment_status' => 'refunded',
            ]);

            SubscriptionPayment::where('transaction_id', $request->input('payment_id'))
                ->orWhere('subscription_id', $subscription->id)
                ->update([
                    'payment_mode' => 'REFUNDED',
                ]);
        }

        return response()->json([
            'status'  => true,
            'message' => 'Refund initiated successfully via Razorpay.',
            'data'    => $result,
        ]);
    }

    /**
     * Verify Razorpay Payment Signature & Activate Subscription.
     * POST /api/v1/payment/razorpay/verify
     */
    public function verifyRazorpayPayment(Request $request): JsonResponse
    {
        $request->validate([
            'subscription_id'     => 'nullable|integer',
            'razorpay_payment_id' => 'required|string',
            'razorpay_order_id'   => 'required|string',
            'razorpay_signature'  => 'required|string',
        ]);

        /** @var User $authUser */
        $authUser = $request->user();

        $result = $this->paymentService->processCheckoutSuccess(
            $authUser,
            $request->input('subscription_id'),
            $request->input('razorpay_payment_id'),
            $request->input('razorpay_order_id'),
            $request->input('razorpay_signature')
        );

        if (!$result['success']) {
            return response()->json([
                'status'  => false,
                'message' => $result['message'] ?? 'Razorpay payment verification failed.',
            ], 400);
        }

        $subscription = $result['subscription'];
        $formattedSub = $this->formatSubscription($subscription);

        return response()->json([
            'status'  => true,
            'message' => 'Razorpay payment verified and subscription activated successfully!',
            'data'    => [
                'is_premium'          => true,
                'receipt_number'      => $formattedSub['receipt_number'],
                'invoice_number'      => $formattedSub['invoice_number'],
                'transaction_id'      => $formattedSub['transaction_id'],
                'razorpay_payment_id' => $formattedSub['gateway_payment_id'],
                'razorpay_order_id'   => $formattedSub['gateway_order_id'],
                'method'              => $formattedSub['payment_method'],
                'paid_at'             => $formattedSub['paid_at'],
                'subscription'        => $formattedSub,
            ],
        ]);
    }

    /**
     * Razorpay Secure Webhook Endpoint.
     * POST /api/v1/payment/razorpay/webhook
     */
    public function razorpayWebhook(Request $request): JsonResponse
    {
        $rawPayload = $request->getContent();
        $signature  = $request->header('X-Razorpay-Signature');
        $secret     = $this->razorpayService->getWebhookSecret();

        $isValid = $this->paymentService->verifyWebhookSignature($rawPayload, $signature, $secret);
        if (!$isValid) {
            return response()->json(['status' => false, 'message' => 'Invalid webhook signature.'], 400);
        }

        $payload = json_decode($rawPayload, true) ?? [];
        $result  = $this->paymentService->processWebhookPayload($payload, $rawPayload, $signature);

        return response()->json([
            'status'  => $result['status'] ?? true,
            'message' => $result['message'] ?? 'Webhook processed.',
        ]);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // 5. USER PAYMENT HISTORY & UNIVERSAL STATUS CHECK
    // ─────────────────────────────────────────────────────────────────────────

    /**
     * Get Authenticated User Current Active Subscription Details.
     * GET /api/v1/payment/active-subscription
     */
    public function activeSubscription(Request $request): JsonResponse
    {
        /** @var User $authUser */
        $authUser = $request->user()->load(['subscription.subscriptionPlan']);
        $subscription = $authUser->subscription;
        $isActive = $subscription && $subscription->isActive() && $authUser->hasActiveSubscription();

        return response()->json([
            'status'  => true,
            'message' => $isActive ? 'Active subscription found.' : 'No active subscription.',
            'data'    => [
                'is_premium'          => $isActive,
                'has_subscription'    => $isActive,
                'active_subscription' => $isActive ? $this->formatSubscription($subscription) : null,
            ],
        ]);
    }

    /**
     * Get Authenticated User's Payment and Subscription History.
     * GET /api/v1/payment/history
     */
    public function history(Request $request): JsonResponse
    {
        /** @var User $authUser */
        $authUser = $request->user();

        $history = Subscription::where('user_id', $authUser->id)
            ->orderBy('id', 'desc')
            ->paginate($request->input('per_page', 15));

        $items = $history->getCollection()->map(fn(Subscription $sub) => [
            'id'                 => $sub->id,
            'plan_name'          => $sub->plan_name,
            'plan_slug'          => $sub->plan,
            'amount'             => (float)$sub->amount,
            'currency'           => $sub->currency ?? 'INR',
            'billing_cycle'      => $sub->billing_cycle,
            'status'             => $sub->status,
            'payment_status'     => $sub->payment_status ?? ($sub->status === 'active' ? 'paid' : $sub->status),
            'payment_gateway'    => $sub->payment_gateway,
            'payment_method'     => $sub->payment_method ?? ($sub->payment_gateway === 'paytm' ? 'Paytm' : 'Razorpay'),
            'payment_mode'       => $sub->payment_mode,
            'bank_name'          => $sub->bank_name,
            'bank_txn_id'        => $sub->bank_txn_id,
            'gateway_order_id'   => $sub->gateway_order_id,
            'gateway_payment_id' => $sub->gateway_payment_id,
            'starts_at'          => $sub->starts_at?->toIso8601String(),
            'expires_at'         => $sub->expires_at?->toIso8601String(),
            'created_at'         => $sub->created_at?->toIso8601String(),
        ]);

        return response()->json([
            'status'  => true,
            'message' => 'Payment history retrieved successfully.',
            'data'    => [
                'transactions' => $items,
                'pagination'   => [
                    'total'        => $history->total(),
                    'current_page' => $history->currentPage(),
                    'last_page'    => $history->lastPage(),
                    'per_page'     => $history->perPage(),
                ],
            ],
        ]);
    }

    /**
     * Universal Order Status Inquiry across all Gateways.
     * GET /api/v1/payment/status/{orderId}
     */
    public function universalOrderStatus(Request $request, string $orderId): JsonResponse
    {
        $orderId = trim($orderId);
        $subscription = Subscription::where('gateway_order_id', $orderId)->first();

        if (!$subscription) {
            return response()->json([
                'status'  => false,
                'message' => 'Order not found with the specified reference ID.',
            ], 404);
        }

        // Enforce authentication + ownership/admin check before exposing order details or syncing
        if (!$request->user() || ($subscription->user_id !== $request->user()->id && !$request->user()->isAdmin())) {
            return response()->json([
                'status'  => false,
                'message' => 'Unauthorized to view this transaction.',
            ], 403);
        }

        // Real-time synchronization for Paytm if pending
        if ($subscription->status === 'pending' && $subscription->payment_gateway === 'paytm' && $this->paytmService->isConfigured()) {
            try {
                $statusResult = $this->paytmService->getTransactionStatus($orderId);
                if (!empty($statusResult['success'])) {
                    $txnId = $statusResult['txnId'] ?? 'SYNC_' . time();
                    $meta = [
                        'payment_gateway' => 'paytm',
                        'payment_method'  => $statusResult['paymentMethod'] ?? 'Paytm',
                        'payment_mode'    => $statusResult['paymentMode'] ?? '',
                        'bank_name'       => $statusResult['bankName'] ?? '',
                        'bank_txn_id'     => $statusResult['bankTxnId'] ?? '',
                        'payment_details' => $statusResult,
                    ];
                    $subscription = $this->subscriptionService->activateFromPayment(
                        $subscription->user,
                        $subscription,
                        $txnId,
                        $orderId,
                        $meta
                    );
                }
            } catch (Throwable $e) {
                Log::warning('Universal order status Paytm sync warning: ' . $e->getMessage());
            }
        }

        // Real-time synchronization for Razorpay if pending
        if ($subscription->status === 'pending' && $subscription->payment_gateway === 'razorpay' && $this->razorpayService->isConfigured()) {
            try {
                $syncResult = $this->razorpayService->syncOrderStatus($orderId, false);
                $paymentEntity = $syncResult['payment_entity'] ?? null;
                $paymentStatus = strtolower((string) ($syncResult['payment_status'] ?? ''));

                if ($paymentEntity && in_array($paymentStatus, ['captured', 'authorized'], true)) {
                    $expectedPaise = (!empty($subscription->amount_paise) && (int) $subscription->amount_paise > 0)
                        ? (int) $subscription->amount_paise
                        : (int) round(((float) $subscription->amount) * 100);
                    $actualPaise = (int) ($paymentEntity['amount'] ?? 0);

                    if ($actualPaise === $expectedPaise) {
                        $subscription = \Illuminate\Support\Facades\DB::transaction(function () use ($subscription, $paymentEntity, $paymentStatus, $orderId) {
                            $meta = $this->paymentService->extractRazorpayMetadata($paymentEntity);
                            $sub = $this->subscriptionService->activateFromPayment(
                                $subscription->user,
                                $subscription,
                                $paymentEntity['id'],
                                $orderId,
                                $meta
                            );
                            if ($sub->status !== 'active') {
                                throw new \RuntimeException('Account is ineligible for subscription activation.');
                            }
                            if ($paymentStatus === 'authorized') {
                                $capRes = $this->razorpayService->capturePayment(
                                    $paymentEntity['id'],
                                    (float) $sub->amount,
                                    $paymentEntity['currency'] ?? 'INR'
                                );
                                if (empty($capRes['success'])) {
                                    throw new \RuntimeException($capRes['message'] ?? 'Payment capture failed.');
                                }
                            }
                            return $sub->fresh();
                        });
                    }
                }
            } catch (Throwable $e) {
                Log::warning('Universal order status Razorpay sync warning: ' . $e->getMessage());
            }
        }

        $formattedSub = $this->formatSubscription($subscription);
        $isPaid = $subscription->status === 'active' || ($subscription->payment_status === 'paid');

        return response()->json([
            'status'  => true,
            'message' => 'Order status retrieved successfully.',
            'data'    => [
                'order_id'            => $orderId,
                'is_paid'             => $isPaid,
                'status'              => $subscription->status,
                'payment_status'      => $subscription->payment_status ?? ($subscription->status === 'active' ? 'paid' : $subscription->status),
                'amount'              => (float)$subscription->amount,
                'currency'            => $subscription->currency ?? 'INR',
                'plan_name'           => $subscription->plan_name,
                'payment_gateway'     => $subscription->payment_gateway,
                'payment_method'      => $subscription->payment_method,
                'bank_name'           => $subscription->bank_name,
                'gateway_payment_id'  => $subscription->gateway_payment_id,
                'razorpay_payment_id' => $subscription->gateway_payment_id,
                'razorpay_order_id'   => $orderId,
                'transaction_id'      => $formattedSub['transaction_id'],
                'receipt_number'      => $formattedSub['receipt_number'],
                'invoice_number'      => $formattedSub['invoice_number'],
                'paid_at'             => $formattedSub['paid_at'],
                'starts_at'           => $subscription->starts_at?->toIso8601String(),
                'expires_at'          => $subscription->expires_at?->toIso8601String(),
                'days_remaining'      => $subscription->daysRemaining(),
                'subscription'        => $formattedSub,
            ],
        ]);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // HELPERS
    // ─────────────────────────────────────────────────────────────────────────

    protected function formatSubscription(Subscription $sub): array
    {
        $latestPayment = $sub->payments()->latest('id')->first();
        $invoiceNumber = $latestPayment?->invoice_number
            ?: ('INV-' . date('Ymd') . '-' . str_pad((string) $sub->id, 5, '0', STR_PAD_LEFT));
        $transactionId = $latestPayment?->transaction_id ?: $sub->gateway_payment_id;
        $paidAt = ($latestPayment?->paid_at ?: $sub->starts_at)?->toIso8601String();

        return [
            'id'                 => $sub->id,
            'plan_id'            => $sub->plan_id,
            'plan_name'          => $sub->plan_name,
            'plan_slug'          => $sub->plan,
            'amount'             => (float)$sub->amount,
            'currency'           => $sub->currency ?? 'INR',
            'billing_cycle'      => $sub->billing_cycle,
            'duration_days'      => (int) ($sub->duration_days ?? 30),
            'status'             => $sub->status,
            'payment_status'     => $sub->payment_status ?? ($sub->status === 'active' ? 'paid' : $sub->status),
            'payment_gateway'    => $sub->payment_gateway,
            'payment_method'     => $sub->payment_method,
            'payment_mode'       => $sub->payment_mode,
            'bank_name'          => $sub->bank_name,
            'gateway_order_id'   => $sub->gateway_order_id,
            'gateway_payment_id' => $sub->gateway_payment_id,
            'transaction_id'     => $transactionId,
            'invoice_number'     => $invoiceNumber,
            'receipt_number'     => $invoiceNumber,
            'paid_at'            => $paidAt,
            'starts_at'          => $sub->starts_at?->toIso8601String(),
            'expires_at'         => $sub->expires_at?->toIso8601String(),
            'days_remaining'     => $sub->daysRemaining(),
        ];
    }

    protected function transformPlan(Plan $plan): array
    {
        return [
            'id'                => $plan->id,
            'uuid'              => $plan->uuid,
            'name'              => $plan->name,
            'slug'              => $plan->slug,
            'pricing'           => [
                'monthly'     => (float)($plan->monthly_price ?? 0),
                'quarterly'   => (float)($plan->quarterly_price ?? 0),
                'half_yearly' => (float)($plan->half_yearly_price ?? 0),
                'yearly'      => (float)($plan->yearly_price ?? 0),
                'lifetime'    => (float)($plan->lifetime_price ?? 0),
            ],
            'days_pricing'      => $plan->getDaysOptions(),
            'available_cycles'  => $plan->getAvailableCycles(),
            'features'          => $plan->features ?? [],
            'short_description' => $plan->short_description ?? '',
            'description'       => $plan->description ?? '',
            'badge'             => $plan->badge ?? null,
            'is_featured'       => (bool)($plan->is_featured ?? false),
            'sort_order'        => (int)($plan->sort_order ?? 0),
        ];
    }
}
