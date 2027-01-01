<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\User;
use App\Services\PaymentService;
use App\Services\PaytmService;
use App\Services\RazorpayService;
use App\Services\SubscriptionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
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

    /**
     * Get List of Public Active Membership Plans
     * GET /api/v1/plans
     * GET /api/v1/payment/plans
     * GET /api/v1/subscriptions/plans
     */
    public function plans(Request $request = null): JsonResponse
    {
        $includeAll = $request ? $request->boolean('all') : false;

        $query = Plan::query();
        if ($includeAll) {
            $query->where('is_active', true);
        } else {
            $query->where('is_active', true)->where('is_visible', true);
        }

        $plans = $query->orderBy('sort_order', 'asc')->get();

        if ($plans->isEmpty()) {
            $plans = Plan::where('is_active', true)->orderBy('sort_order', 'asc')->get();
        }

        if ($plans->isEmpty()) {
            $plans = Plan::orderBy('sort_order', 'asc')->get();
        }

        $formattedPlans = $plans->map(fn(Plan $plan) => $this->transformPlan($plan));

        return response()->json([
            'status'  => true,
            'message' => 'Membership plans retrieved successfully.',
            'data'    => [
                'currency'        => 'INR',
                'currency_symbol' => '₹',
                'count'           => $formattedPlans->count(),
                'plans'           => $formattedPlans,
            ],
        ]);
    }

    /**
     * Get Details of a Specific Membership Plan
     * GET /api/v1/plans/{plan}
     */
    public function showPlan(string $planIdentifier): JsonResponse
    {
        $plan = Plan::where('slug', $planIdentifier)
            ->orWhere('id', $planIdentifier)
            ->first();

        if (!$plan) {
            return response()->json([
                'status'  => false,
                'message' => 'Membership plan not found.',
            ], 404);
        }

        return response()->json([
            'status'  => true,
            'message' => 'Plan details retrieved successfully.',
            'data'    => [
                'plan' => $this->transformPlan($plan),
            ],
        ]);
    }

    /**
     * Get Authenticated User Current Active Subscription
     * GET /api/v1/subscriptions/current
     */
    public function current(Request $request): JsonResponse
    {
        /** @var User $authUser */
        $authUser = $request->user()->load(['subscription.subscriptionPlan']);

        $subscription = $authUser->subscription;
        $isActive     = $subscription && $subscription->isActive() && $authUser->hasActiveSubscription();

        $subscriptionData = null;
        if ($subscription) {
            $effectiveStatus = (!$isActive && $subscription->isExpired())
                ? 'expired'
                : $subscription->status;

            $subscriptionData = [
                'id'                 => $subscription->id,
                'plan_id'            => $subscription->plan_id,
                'plan_name'          => $subscription->plan_name,
                'plan_slug'          => $subscription->plan,
                'plan_version'       => $subscription->plan_version,
                'amount'             => (float) $subscription->amount,
                'currency'           => $subscription->currency ?? 'INR',
                'billing_cycle'      => $subscription->billing_cycle,
                'duration_days'      => (int) $subscription->duration_days,
                'status'             => $effectiveStatus,
                'payment_status'     => $subscription->payment_status,
                'payment_gateway'    => $subscription->payment_gateway,
                'starts_at'          => $subscription->starts_at?->toIso8601String(),
                'expires_at'         => $subscription->expires_at?->toIso8601String(),
                'days_remaining'     => $subscription->daysRemaining(),
                'auto_renew'         => (bool) $subscription->auto_renew,
                'features'           => $this->formatPlanFeatures($subscription->features),
                'raw_features'       => $subscription->features,
            ];
        }

        return response()->json([
            'status'  => true,
            'message' => 'Subscription status fetched successfully.',
            'data'    => [
                'is_premium'              => $authUser->isPremium(),
                'is_active'               => $isActive,
                'has_active_subscription' => $isActive,
                'subscription'            => $subscriptionData,
            ],
        ]);
    }

    /**
     * Initiate Subscription Checkout Order for Mobile App
     * POST /api/v1/subscriptions/checkout
     */
    public function checkout(Request $request): JsonResponse
    {
        $request->validate([
            'plan'          => 'required|string',
            'billing_cycle' => ['required', 'string', Plan::billingCycleValidationRule()],
        ]);

        /** @var User $authUser */
        $authUser = $request->user();

        $planRecord = Plan::where('slug', $request->plan)
            ->orWhere('id', $request->plan)
            ->first();

        if (!$planRecord) {
            return response()->json([
                'status'  => false,
                'message' => 'Selected membership plan is invalid or unavailable.',
            ], 422);
        }

        $resolved = $planRecord->resolveBillingOption($request->billing_cycle);
        if (!$resolved || ($resolved['amount'] <= 0 && !$planRecord->isFreePlan())) {
            return response()->json([
                'status'  => false,
                'message' => 'Selected billing cycle is invalid for this plan.',
            ], 422);
        }

        $cycle  = $resolved['cycle'];
        $amount = $resolved['amount'];
        $days   = $resolved['duration_days'];

        // Create Razorpay Gateway Order for mobile app SDK integration
        $gatewayOrderId = null;
        $key            = $this->razorpayService->getKey();

        if ($this->razorpayService->isConfigured() && $amount > 0) {
            $receipt = 'app_sub_' . $authUser->id . '_' . time();
            $notes = [
                'user_id'   => $authUser->id,
                'plan_slug' => $planRecord->slug,
                'platform'  => 'mobile_app',
            ];
            $orderResult = $this->razorpayService->createOrder($amount, $receipt, $notes, false);
            if (!empty($orderResult['success']) && !empty($orderResult['order_id'])) {
                $gatewayOrderId = $orderResult['order_id'];
            }
        }

        if (empty($gatewayOrderId)) {
            $gatewayOrderId = 'order_' . Str::random(14);
        }

        $amountPaise = (int) round($amount * 100);

        // Pending subscription record created
        $subscription = Subscription::create([
            'user_id'           => $authUser->id,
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
            'payment_gateway'   => 'razorpay',
            'gateway_order_id'  => $gatewayOrderId,
        ]);

        return response()->json([
            'status'  => true,
            'message' => 'Subscription checkout order created successfully.',
            'data'    => [
                'subscription_id'  => $subscription->id,
                'gateway_order_id' => $gatewayOrderId,
                'billing_cycle'    => $cycle,
                'duration_days'    => $days,
                'amount'           => $amount,
                'amount_paise'     => $amountPaise,
                'currency'         => 'INR',
                'razorpay_key'     => $key ?? '',
                'plan'             => [
                    'id'   => $planRecord->id,
                    'name' => $planRecord->name,
                    'slug' => $planRecord->slug,
                ],
                'user'             => [
                    'name'  => $authUser->name,
                    'email' => $authUser->email,
                    'phone' => $authUser->phone,
                ],
            ],
        ]);
    }

    /**
     * Initiate Paytm S2S Payment API for Plan (Generate txnToken)
     * POST /api/v1/subscriptions/paytm/initiate
     */
    public function initiatePaytm(Request $request): JsonResponse
    {
        if (!$this->paytmService->isActive()) {
            $active = \App\Models\SiteSetting::getActivePaymentGateway();
            return response()->json([
                'status'  => false,
                'message' => 'Paytm payment gateway is currently inactive. Active gateway is ' . ucfirst($active) . '.',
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

        $planRecord = Plan::where('slug', $request->plan)
            ->orWhere('id', $request->plan)
            ->orWhere('uuid', $request->plan)
            ->first();

        if (!$planRecord) {
            return response()->json([
                'status'  => false,
                'message' => 'Selected membership plan is invalid or unavailable.',
            ], 422);
        }

        $resolved = $planRecord->resolveBillingOption($request->billing_cycle);
        if (!$resolved || $resolved['amount'] <= 0) {
            return response()->json([
                'status'  => false,
                'message' => 'Selected plan does not require payment or has zero amount.',
            ], 422);
        }

        $cycle  = $resolved['cycle'];
        $amount = $resolved['amount'];
        $days   = $resolved['duration_days'];

        $orderId     = 'PAYTM_APP_' . $authUser->id . '_' . time() . '_' . strtoupper(Str::random(4));
        $custId      = 'CUST_' . str_pad($authUser->id, 5, '0', STR_PAD_LEFT);
        $amountPaise = (int) round($amount * 100);

        // Create pending subscription record
        $subscription = Subscription::create([
            'user_id'           => $authUser->id,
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
        ]);

        $callbackUrl = $request->input('callback_url')
            ?: (function_exists('route') && \Illuminate\Support\Facades\Route::has('subscription.paytm.callback')
                ? route('subscription.paytm.callback')
                : url('/subscription/paytm/callback'));

        // Call S2S Initiate Transaction API
        $paytmResponse = $this->paytmService->initiateTransaction($orderId, $amount, $custId, $callbackUrl);

        $subscription->update([
            'gateway_response' => $paytmResponse['raw'] ?? $paytmResponse,
        ]);

        if (!$paytmResponse['success']) {
            return response()->json([
                'status'  => false,
                'message' => 'Paytm transaction initiation failed: ' . ($paytmResponse['resultMsg'] ?? 'Unknown error'),
                'data'    => [
                    'orderId'    => $orderId,
                    'resultCode' => $paytmResponse['resultCode'] ?? null,
                    'resultMsg'  => $paytmResponse['resultMsg'] ?? null,
                    'resultInfo' => $paytmResponse['resultInfo'] ?? null,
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
                    'id'   => $planRecord->id,
                    'name' => $planRecord->name,
                    'slug' => $planRecord->slug,
                ],
                'user'            => [
                    'id'    => $authUser->id,
                    'name'  => $authUser->name,
                    'email' => $authUser->email,
                    'phone' => $authUser->phone,
                ],
            ],
        ]);
    }

    /**
     * Verify Paytm Payment from Mobile App / Client and Activate Subscription
     * POST /api/v1/subscriptions/paytm/verify
     */
    public function verifyPaytmPayment(Request $request): JsonResponse
    {
        $request->validate([
            'subscription_id' => 'nullable|integer',
            'order_id'        => 'required|string',
            'txn_id'          => 'required|string',
            'checksum'        => 'nullable|string',
        ]);

        /** @var User $authUser */
        $authUser = $request->user();
        $orderId  = $request->input('order_id');
        $txnId    = $request->input('txn_id');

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
                'message' => 'Subscription already active.',
                'data'    => [
                    'is_premium'   => true,
                    'subscription' => $subscription,
                ],
            ]);
        }

        // Verify status with Paytm S2S order status API if configured
        $statusCheck = [];
        if ($this->paytmService->isConfigured()) {
            $statusCheck = $this->paytmService->getTransactionStatus($orderId);
            $paytmBody = $statusCheck['body'] ?? [];
            $resultInfo = $paytmBody['resultInfo'] ?? [];
            $status = $resultInfo['resultStatus'] ?? ($paytmBody['status'] ?? '');

            if ($status !== 'TXN_SUCCESS') {
                return response()->json([
                    'status'  => false,
                    'message' => 'Paytm transaction verification failed with status: ' . ($resultInfo['resultMsg'] ?? 'Transaction not successful.'),
                ], 400);
            }

            // Strict Amount Verification
            if (!empty($statusCheck['txnAmount']) && abs((float)$statusCheck['txnAmount'] - (float)$subscription->amount) > 0.01) {
                Log::critical('API Paytm Payment Amount Mismatch Detected!', [
                    'expected' => $subscription->amount,
                    'received' => $statusCheck['txnAmount'],
                    'order_id' => $orderId,
                ]);
                return response()->json([
                    'status'  => false,
                    'message' => 'Payment amount mismatch detected. Transaction rejected.',
                ], 400);
            }
        }

        $paymentMetadata = [
            'payment_gateway' => 'paytm',
            'payment_method'  => $statusCheck['paymentMethod'] ?? 'Paytm',
            'payment_mode'    => $statusCheck['paymentMode'] ?? '',
            'bank_name'       => $statusCheck['bankName'] ?? '',
            'bank_txn_id'     => $statusCheck['bankTxnId'] ?? '',
            'payment_details' => [
                'gateway'    => 'paytm',
                's2s_status' => $statusCheck,
            ],
        ];

        // Activate subscription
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

        return response()->json([
            'status'  => true,
            'message' => 'Paytm payment verified and subscription activated successfully!',
            'data'    => [
                'is_premium'   => true,
                'subscription' => [
                    'id'             => $activatedSub->id,
                    'plan_name'      => $activatedSub->plan_name,
                    'plan_slug'      => $activatedSub->plan,
                    'amount'         => (float) $activatedSub->amount,
                    'billing_cycle'  => $activatedSub->billing_cycle,
                    'status'         => $activatedSub->status,
                    'starts_at'      => $activatedSub->starts_at?->toIso8601String(),
                    'expires_at'     => $activatedSub->expires_at?->toIso8601String(),
                    'days_remaining' => $activatedSub->daysRemaining(),
                ],
            ],
        ]);
    }

    /**
     * Verify Razorpay Payment from Mobile SDK and Activate Subscription
     * POST /api/v1/subscriptions/verify-payment
     */
    public function verifyPayment(Request $request): JsonResponse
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
                'message' => $result['message'] ?? 'Payment verification failed.',
            ], 400);
        }

        /** @var Subscription $subscription */
        $subscription = $result['subscription'];
        $latestPayment = $subscription->payments()->latest('id')->first();
        $invoiceNumber = $latestPayment?->invoice_number
            ?: ('INV-' . date('Ymd') . '-' . str_pad((string) $subscription->id, 5, '0', STR_PAD_LEFT));

        return response()->json([
            'status'  => true,
            'message' => 'Payment verified and subscription activated successfully!',
            'data'    => [
                'is_premium'          => true,
                'receipt_number'      => $invoiceNumber,
                'invoice_number'      => $invoiceNumber,
                'transaction_id'      => $latestPayment?->transaction_id ?: $subscription->gateway_payment_id,
                'razorpay_payment_id' => $subscription->gateway_payment_id,
                'razorpay_order_id'   => $subscription->gateway_order_id,
                'method'              => $subscription->payment_method,
                'paid_at'             => ($latestPayment?->paid_at ?: $subscription->starts_at)?->toIso8601String(),
                'subscription'        => [
                    'id'                 => $subscription->id,
                    'plan_name'          => $subscription->plan_name,
                    'plan_slug'          => $subscription->plan,
                    'amount'             => (float) $subscription->amount,
                    'billing_cycle'      => $subscription->billing_cycle,
                    'duration_days'      => (int) ($subscription->duration_days ?? 30),
                    'status'             => $subscription->status,
                    'payment_method'     => $subscription->payment_method,
                    'gateway_order_id'   => $subscription->gateway_order_id,
                    'gateway_payment_id' => $subscription->gateway_payment_id,
                    'invoice_number'     => $invoiceNumber,
                    'receipt_number'     => $invoiceNumber,
                    'starts_at'          => $subscription->starts_at?->toIso8601String(),
                    'expires_at'         => $subscription->expires_at?->toIso8601String(),
                    'days_remaining'     => $subscription->daysRemaining(),
                ],
            ],
        ]);
    }

    /**
     * Transform Plan model to clean array structure for Mobile App
     */
    protected function transformPlan(Plan $plan): array
    {
        $pricing      = $this->formatPlanPricing($plan);
        $features     = $this->formatPlanFeatures($plan->features);
        $daysOptions  = $plan->getDaysOptions();
        $primary      = $plan->getPrimaryDisplayPrice();

        $monthly      = (float) ($plan->monthly_price ?? 0);
        $yearly       = (float) ($plan->yearly_price ?? 0);
        $isFree       = $plan->isFreePlan();
        $primaryPrice = $isFree ? 0.0 : $primary['amount'];

        return [
            'id'                => $plan->id,
            'uuid'              => $plan->uuid,
            'name'              => $plan->name,
            'slug'              => $plan->slug,
            'plan_family'       => $plan->plan_family,
            'version'           => $plan->version ?? 'V1',
            'short_description' => $plan->short_description ?? '',
            'description'       => $plan->description ?? '',
            'price'             => $primaryPrice,
            'price_formatted'   => $isFree ? 'Free' : '₹' . number_format($primaryPrice, 2),
            'primary_period'    => $primary['period'],
            'monthly_price'     => $monthly,
            'yearly_price'      => $yearly,
            'days_pricing'      => $daysOptions,
            'available_cycles'  => $plan->getAvailableCycles(),
            'pricing'           => $pricing,
            'joining_fee'       => (float) ($plan->joining_fee ?? 0),
            'renewal_price'     => $plan->renewal_price !== null ? (float) $plan->renewal_price : null,
            'trial_days'        => (int) ($plan->trial_days ?? 0),
            'sort_order'        => (int) ($plan->sort_order ?? 0),
            'color'             => $plan->color ?? 'primary',
            'badge'             => $plan->badge ?? null,
            'icon'              => $plan->icon ?? null,
            'is_recommended'    => (bool) $plan->is_recommended,
            'is_popular'        => (bool) $plan->is_popular,
            'is_free'           => $isFree,
            'features'          => $features,
            'raw_features'      => $plan->features ?? [],
        ];
    }

    /**
     * Format Plan Pricing array
     */
    protected function formatPlanPricing(Plan $plan): array
    {
        $cycles  = ['monthly', 'quarterly', 'half_yearly', 'yearly', 'lifetime'];
        $pricing = [];

        foreach ($cycles as $cycle) {
            $attr = $cycle . '_price';
            $val  = $plan->$attr;
            if ($val !== null && (float) $val >= 0) {
                $amount = (float) $val;
                $pricing[$cycle] = [
                    'amount'    => $amount,
                    'formatted' => $amount == 0 ? 'Free' : '₹' . number_format($amount, 2),
                ];
            } else {
                $pricing[$cycle] = null;
            }
        }

        foreach ($plan->getDaysOptions() as $opt) {
            $pricing[$opt['cycle']] = [
                'days'      => $opt['days'],
                'label'     => $opt['label'],
                'amount'    => $opt['price'],
                'formatted' => $opt['price'] == 0 ? 'Free' : '₹' . number_format($opt['price'], 2),
            ];
        }

        return $pricing;
    }

    /**
     * Format Plan Features into clean list for Mobile App UI
     */
    protected function formatPlanFeatures(?array $features): array
    {
        $labels = [
            'view_contact'     => 'View Contact Details',
            'send_interest'    => 'Send Interest Requests',
            'chat'             => 'Direct Messaging & Chat',
            'whatsapp'         => 'WhatsApp Contact Sharing',
            'hide_details'     => 'Hide Profile / Privacy Control',
            'profile_boost'    => 'Profile Boost / Top Listing',
            'featured_profile' => 'Featured Profile Tag',
            'trusted_badge'    => 'Verified / Trusted Badge',
            'priority_search'  => 'Priority Search Placement',
            'premium_badge'    => 'Premium Member Badge',
        ];

        if (empty($features)) {
            return [];
        }

        $formatted = [];
        foreach ($features as $key => $config) {
            $enabled   = is_array($config) ? (bool) ($config['enabled'] ?? false) : (bool) $config;
            $limit     = is_array($config) ? (int) ($config['limit'] ?? 0) : 0;
            $unlimited = is_array($config) ? (bool) ($config['unlimited'] ?? false) : false;

            $label = $labels[$key] ?? Str::headline($key);

            if (!$enabled) {
                $displayText = 'Not Available';
            } elseif ($unlimited) {
                $displayText = 'Unlimited';
            } elseif ($limit > 0) {
                $displayText = match ($key) {
                    'view_contact'  => $limit . ' Contacts',
                    'send_interest' => $limit . ' Connect Requests',
                    default         => $limit . ' ' . Str::plural(Str::headline($key)),
                };
            } else {
                $displayText = 'Available';
            }

            $formatted[] = [
                'key'          => $key,
                'label'        => $label,
                'enabled'      => $enabled,
                'limit'        => $limit,
                'unlimited'    => $unlimited,
                'display_text' => $displayText,
            ];
        }

        return $formatted;
    }
}

