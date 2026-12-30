<?php

namespace App\Services;

use App\Models\User;
use App\Models\Subscription;
use App\Models\SubscriptionPayment;
use App\Models\WebhookEvent;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use App\Services\PaymentLogger;
use App\Services\RazorpayService;

/**
 * CORE PAYMENT RECONCILIATION INVARIANT (11-POINT CHECK):
 * 1. Webhook Event ID / Request Signature Verification
 * 2. Local Order / Subscription Record Exists
 * 3. Razorpay Gateway Order ID Match
 * 4. Razorpay Gateway Payment ID Verification
 * 5. Subscription ID Match
 * 6. User ID Match
 * 7. Plan ID Match
 * 8. Amount Match in Integer Paise (amount_paise)
 * 9. Currency Match (INR)
 * 10. Gateway Payment Status = Captured
 * 11. Local Subscription Status = Eligible for Activation (Pending/Valid)
 *
 * Tri-Party Invariant:
 * subscription.amount_paise == subscription_payment.amount_paise == razorpay_payment.amount
 */
class PaymentService
{
    public function __construct(
        protected SubscriptionService $subscriptionService,
        protected RazorpayService $razorpayService
    ) {}

    public function getRazorpayService(): RazorpayService
    {
        return $this->razorpayService;
    }

    /**
     * Verify Razorpay Payment Signature for checkout redirect success (FAIL-CLOSED).
     */
    public function verifyPaymentSignature(?string $orderId, ?string $paymentId, ?string $signature): bool
    {
        return $this->razorpayService->verifyPaymentSignature($orderId, $paymentId, $signature);
    }

    /**
     * Verify Razorpay Webhook Signature (FAIL-CLOSED).
     */
    public function verifyWebhookSignature(string $body, ?string $signature, ?string $webhookSecret): bool
    {
        return $this->razorpayService->verifyWebhookSignature($body, $signature, $webhookSecret);
    }

    /**
     * Process checkout success payment callback safely (FAIL-CLOSED).
     * Strictly rejects unknown order IDs (No latest() fallback allowed).
     */
    public function processCheckoutSuccess(User $user, ?int $subscriptionId, ?string $paymentId, ?string $orderId, ?string $signature): array
    {
        $paymentId = trim((string) $paymentId);
        $orderId   = trim((string) $orderId);
        $signature = trim((string) $signature);

        // 1. Fail closed on missing payment credentials/tokens
        if ($paymentId === '' || $orderId === '' || $signature === '') {
            Log::warning('Checkout success rejected: Missing payment verification tokens.', [
                'user_id' => $user->id,
                'has_payment_id' => $paymentId !== '',
                'has_order_id' => $orderId !== '',
                'has_signature' => $signature !== '',
            ]);
            return ['success' => false, 'message' => 'Invalid payment verification details.'];
        }

        // 2. Idempotency fast-path: If webhook already verified and activated this exact order & payment
        $alreadyActive = Subscription::where('user_id', $user->id)
            ->where('gateway_order_id', $orderId)
            ->where('gateway_payment_id', $paymentId)
            ->where('status', 'active')
            ->first();
        if ($alreadyActive) {
            return ['success' => true, 'subscription' => $alreadyActive, 'message' => 'Subscription already active.'];
        }

        // 3. Strict Signature Verification
        if (!$this->verifyPaymentSignature($orderId, $paymentId, $signature)) {
            Log::warning('Razorpay payment signature verification failed.', [
                'user_id'         => $user->id,
                'order_id'        => $orderId,
                'payment_id'      => $paymentId,
                'subscription_id' => $subscriptionId,
                'has_secret'      => trim((string) $this->razorpayService->getSecret()) !== '',
                'key_prefix'      => substr(trim((string) $this->razorpayService->getKey()), 0, 12),
            ]);

            // Rollback guard: mark pending local order failed and refund if gateway already captured it
            $pendingSub = Subscription::where('gateway_order_id', $orderId)
                ->where('user_id', $user->id)
                ->where('status', 'pending')
                ->first();
            if ($pendingSub) {
                $pendingSub->update(['status' => 'cancelled', 'payment_status' => 'failed']);
            }
            if ($this->razorpayService->isConfigured()) {
                $entity = $this->razorpayService->fetchPayment($paymentId);
                if (
                    $entity
                    && ($entity['order_id'] ?? '') === $orderId
                    && strtolower((string) ($entity['status'] ?? '')) === 'captured'
                ) {
                    $this->razorpayService->createRefund($paymentId, null, [
                        'reason'   => 'signature_verification_failed_rollback',
                        'order_id' => $orderId,
                    ]);
                }
            }

            return ['success' => false, 'message' => 'Payment signature verification failed.'];
        }

        // 4. Strict Subscription Retrieval: Match strictly by gateway_order_id (+ optional subscriptionId)
        $subscription = null;
        if ($subscriptionId) {
            $subscription = Subscription::where('id', $subscriptionId)
                ->where('user_id', $user->id)
                ->where('gateway_order_id', $orderId)
                ->first();
        }
        if (!$subscription) {
            $subscription = Subscription::where('gateway_order_id', $orderId)
                ->where('user_id', $user->id)
                ->first();
        }

        if (!$subscription) {
            Log::error('Checkout success rejected: Unknown order ID with no matching local subscription record.', [
                'user_id' => $user->id,
                'order_id' => $orderId,
                'subscription_id' => $subscriptionId
            ]);
            return ['success' => false, 'message' => 'Subscription record not found for the specified order.'];
        }

        // 5. Idempotency Check: Already active with matching payment ID
        if ($subscription->status === 'active' && $subscription->gateway_payment_id === $paymentId) {
            return ['success' => true, 'subscription' => $subscription, 'message' => 'Subscription already active.'];
        }

        // 6. Check if payment ID was already used by another subscription (prevent replay)
        $existingPayment = SubscriptionPayment::where('transaction_id', $paymentId)->first();
        if ($existingPayment && $existingPayment->subscription_id !== $subscription->id) {
            Log::error('Payment ID replay detected across different subscriptions.', [
                'payment_id' => $paymentId,
                'target_sub' => $subscription->id,
                'existing_sub' => $existingPayment->subscription_id,
            ]);
            return ['success' => false, 'message' => 'Payment transaction already associated with another subscription.'];
        }

        // 7. Fetch payment details from Razorpay and verify amount/currency/order before capture
        $entity = $this->razorpayService->fetchPayment($paymentId);
        if ($entity) {
            if (!empty($entity['order_id']) && $entity['order_id'] !== $orderId) {
                return ['success' => false, 'message' => 'Payment order ID mismatch detected.'];
            }

            $expectedAmountPaise = (!empty($subscription->amount_paise) && (int) $subscription->amount_paise > 0)
                ? (int) $subscription->amount_paise
                : (int) round(((float) $subscription->amount) * 100);
            $actualAmountPaise = (int) ($entity['amount'] ?? 0);

            if ($actualAmountPaise > 0 && $actualAmountPaise !== $expectedAmountPaise) {
                Log::critical('Checkout Razorpay payment amount mismatch!', [
                    'expected_paise' => $expectedAmountPaise,
                    'actual_paise'   => $actualAmountPaise,
                    'order_id'       => $orderId,
                    'payment_id'     => $paymentId,
                ]);
                if (strtolower((string) ($entity['status'] ?? '')) === 'captured') {
                    $this->razorpayService->createRefund($paymentId, null, [
                        'reason'          => 'amount_mismatch_rollback',
                        'subscription_id' => $subscription->id,
                    ]);
                }
                $subscription->update(['status' => 'cancelled', 'payment_status' => 'failed']);
                return ['success' => false, 'message' => 'Payment amount mismatch detected. Transaction rolled back.'];
            }
        }

        $paymentMetadata = $entity
            ? $this->extractRazorpayMetadata($entity)
            : [
                'payment_gateway' => 'razorpay',
                'payment_method'  => 'Online Payment',
                'payment_mode'    => 'ONLINE',
            ];

        // 8. Atomic Transaction: Activate Subscription in DB first, then Capture authorized payment.
        // If either DB activation or Gateway capture fails, DB transaction rolls back completely.
        try {
            $activatedSub = DB::transaction(function () use ($user, $subscription, $paymentId, $orderId, $entity, &$paymentMetadata) {
                $sub = $this->subscriptionService->activateFromPayment(
                    $user,
                    $subscription,
                    $paymentId,
                    $orderId,
                    $paymentMetadata
                );

                if ($sub->status !== 'active') {
                    throw new \RuntimeException('Account is ineligible for subscription activation.');
                }

                if ($entity && strtolower((string) ($entity['status'] ?? '')) === 'authorized') {
                    $capRes = $this->razorpayService->capturePayment(
                        $paymentId,
                        (float) $sub->amount,
                        $entity['currency'] ?? 'INR'
                    );
                    if (empty($capRes['success'])) {
                        throw new \RuntimeException($capRes['message'] ?? 'Payment capture failed on gateway.');
                    }

                    $capturedEntity = $capRes['data'] ?? $entity;
                    $paymentMetadata = $this->extractRazorpayMetadata($capturedEntity);
                    $sub->update([
                        'payment_method'  => $paymentMetadata['payment_method'] ?? $sub->payment_method,
                        'payment_mode'    => $paymentMetadata['payment_mode'] ?? $sub->payment_mode,
                        'bank_name'       => $paymentMetadata['bank_name'] ?? $sub->bank_name,
                        'bank_txn_id'     => $paymentMetadata['bank_txn_id'] ?? $sub->bank_txn_id,
                        'payment_details' => $paymentMetadata['payment_details'] ?? $sub->payment_details,
                    ]);
                }

                return $sub->fresh();
            });
        } catch (\Throwable $e) {
            if ($entity && strtolower((string) ($entity['status'] ?? '')) === 'captured') {
                $this->razorpayService->createRefund($paymentId, null, [
                    'reason'          => 'activation_rollback',
                    'subscription_id' => $subscription->id,
                ]);
            }
            if ($subscription->fresh()?->status === 'pending') {
                $subscription->update(['status' => 'cancelled', 'payment_status' => 'failed']);
            }
            Log::error('Razorpay checkout rolled back: ' . $e->getMessage(), [
                'user_id'         => $user->id,
                'subscription_id' => $subscription->id,
                'order_id'        => $orderId,
                'payment_id'      => $paymentId,
            ]);
            return ['success' => false, 'message' => 'Payment could not be completed and was rolled back.'];
        }

        PaymentLogger::logActivation('razorpay', $orderId, $paymentId, (float) $activatedSub->amount, $paymentMetadata['payment_method'] ?? 'Razorpay', $paymentMetadata, $user->id, $activatedSub->id);

        return ['success' => true, 'subscription' => $activatedSub];
    }

    /**
     * Process incoming Razorpay webhook payload idempotently with processing_token atomic lease fencing.
     */
    public function processWebhookPayload(array $payload, string $rawBody, ?string $signature): array
    {
        $webhookSecret = $this->razorpayService->getWebhookSecret();

        // 1. Signature Check
        if (empty($signature) || empty($webhookSecret) || !$this->verifyWebhookSignature($rawBody, $signature, $webhookSecret)) {
            Log::warning('Razorpay webhook signature verification failed.');
            return ['success' => false, 'message' => 'Invalid or missing webhook signature.', 'status' => 400];
        }

        // 2. Extract Event ID
        $eventId = $payload['event_id'] ?? ($payload['id'] ?? null);
        if (empty($eventId)) {
            Log::warning('Razorpay webhook rejected: Missing event_id in payload.');
            return ['success' => false, 'message' => 'Missing event ID in webhook payload.', 'status' => 400];
        }

        $event = $payload['event'] ?? '';
        $payloadHash = hash('sha256', $rawBody);
        $processingToken = (string) Str::uuid();

        // 3. Multi-layer idempotency check & DB-level UNIQUE constraint handling
        $existingWebhook = WebhookEvent::where('event_id', $eventId)->first();
        if ($existingWebhook) {
            if ($existingWebhook->status === 'processed') {
                return ['success' => true, 'message' => 'Webhook event already processed (Idempotent ignore).'];
            }
        } else {
            try {
                $existingWebhook = WebhookEvent::create([
                    'provider'         => 'razorpay',
                    'event_id'         => $eventId,
                    'event_type'       => $event,
                    'payload_hash'     => $payloadHash,
                    'payload'          => $payload,
                    'status'           => 'received',
                    'received_at'      => now(),
                    'attempt_count'    => 0,
                ]);
            } catch (\Throwable $e) {
                // Caught by DB UNIQUE(event_id) index
                return ['success' => true, 'message' => 'Webhook event already registered concurrently (Idempotent ignore).'];
            }
        }

        // 4. Atomic Claim Query with Fencing Token
        $claimed = DB::table('webhook_events')
            ->where('event_id', $eventId)
            ->where(function ($query) {
                $query->whereIn('status', ['received', 'retryable'])
                      ->orWhere(function ($stale) {
                          $stale->where('status', 'processing')
                                ->where('locked_until', '<', now());
                      });
            })
            ->update([
                'status'           => 'processing',
                'processing_token' => $processingToken,
                'processing_at'    => now(),
                'locked_until'     => now()->addMinutes(10),
                'attempt_count'    => DB::raw('attempt_count + 1'),
            ]);

        if (!$claimed) {
            return [
                'success' => true,
                'message' => 'Webhook event is already being processed or has already been processed.',
            ];
        }

        // 5. Dispatch Event Processing
        try {
            switch ($event) {
                case 'payment.captured':
                case 'order.paid':
                    $result = $this->handlePaymentCaptured($payload, $eventId);
                    break;

                case 'payment.failed':
                    $result = $this->handlePaymentFailed($payload);
                    break;

                case 'refund.processed':
                    $result = $this->handleRefundProcessed($payload);
                    break;

                default:
                    $result = ['success' => true, 'message' => "Event {$event} received and acknowledged."];
                    break;
            }

            // 6. Fenced Completion Query: Only update if processing_token matches current owner
            if ($result['success']) {
                DB::table('webhook_events')
                    ->where('event_id', $eventId)
                    ->where('processing_token', $processingToken)
                    ->where('status', 'processing')
                    ->update([
                        'status'       => 'processed',
                        'processed_at' => now(),
                        'last_error'   => null,
                    ]);
            } else {
                DB::table('webhook_events')
                    ->where('event_id', $eventId)
                    ->where('processing_token', $processingToken)
                    ->where('status', 'processing')
                    ->update([
                        'status'     => 'failed',
                        'last_error' => $result['message'] ?? 'Processing failed',
                    ]);
            }

            return $result;
        } catch (\Throwable $e) {
            DB::table('webhook_events')
                ->where('event_id', $eventId)
                ->where('processing_token', $processingToken)
                ->where('status', 'processing')
                ->update([
                    'status'     => 'failed',
                    'last_error' => $e->getMessage(),
                ]);

            Log::error('Razorpay webhook processing exception: ' . $e->getMessage(), [
                'event_id' => $eventId,
                'event'    => $event,
            ]);

            return ['success' => false, 'message' => 'An error occurred during webhook processing: ' . $e->getMessage(), 'status' => 500];
        }
    }

    /**
     * 11-Point Invariant Payment Reconciliation Check.
     */
    private function handlePaymentCaptured(array $payload, string $eventId): array
    {
        $paymentEntity = $payload['payload']['payment']['entity'] ?? [];
        $paymentId     = $paymentEntity['id'] ?? null;
        $orderId       = $paymentEntity['order_id'] ?? null;
        $amountPaise   = (int) ($paymentEntity['amount'] ?? 0);
        $currency      = strtoupper($paymentEntity['currency'] ?? 'INR');
        $gatewayStatus = strtolower($paymentEntity['status'] ?? '');

        // 1. Check Gateway Status == captured
        if ($gatewayStatus !== 'captured') {
            Log::warning('Webhook ignored payment not in captured status.', [
                'payment_id' => $paymentId,
                'status' => $gatewayStatus
            ]);
            return ['success' => false, 'message' => 'Gateway payment status is not captured.'];
        }

        if (!$paymentId) {
            return ['success' => false, 'message' => 'Missing payment ID in webhook entity.'];
        }

        // 2. Check Payment-level idempotency
        $existingPayment = SubscriptionPayment::where('transaction_id', $paymentId)->first();
        if ($existingPayment) {
            return ['success' => true, 'message' => 'Payment transaction already recorded.'];
        }

        // 3. Reconcile Subscription: Find matching order
        $subscription = null;
        if ($orderId) {
            $subscription = Subscription::where('gateway_order_id', $orderId)->first();
        }

        if (!$subscription && isset($paymentEntity['notes']['subscription_id'])) {
            $subscription = Subscription::find($paymentEntity['notes']['subscription_id']);
        }

        if (!$subscription) {
            Log::error('Webhook captured payment for unknown subscription order ID.', [
                'order_id' => $orderId,
                'payment_id' => $paymentId
            ]);
            return ['success' => false, 'message' => 'Corresponding subscription order not found.'];
        }

        $user = $subscription->user;
        if (!$user) {
            return ['success' => false, 'message' => 'User account not found for subscription.'];
        }

        // 4. Strict Tri-Party Invariant Check: Integer Paise & Currency
        $expectedAmountPaise = (!empty($subscription->amount_paise) && (int)$subscription->amount_paise > 0)
            ? (int)$subscription->amount_paise
            : (int) round(((float) $subscription->amount) * 100);

        if ($amountPaise !== $expectedAmountPaise) {
            Log::critical('Razorpay Payment Amount Mismatch Detected!', [
                'expected_paise'  => $expectedAmountPaise,
                'received_paise'  => $amountPaise,
                'subscription_id' => $subscription->id,
                'payment_id'      => $paymentId,
            ]);

            // Discrepancy Policy: Set to cancelled/failed, log alert, DO NOT silently cancel captured gateway payment
            $subscription->update([
                'status'         => 'cancelled',
                'payment_status' => 'failed',
            ]);

            return ['success' => false, 'message' => 'Payment amount mismatch. Flagged for admin reconciliation.'];
        }

        $expectedCurrency = strtoupper($subscription->currency ?? 'INR');
        if ($currency !== $expectedCurrency) {
            Log::critical('Razorpay Payment Currency Mismatch Detected!', [
                'expected' => $expectedCurrency,
                'received' => $currency,
                'subscription_id' => $subscription->id,
            ]);
            $subscription->update([
                'status'         => 'cancelled',
                'payment_status' => 'failed',
            ]);
            return ['success' => false, 'message' => 'Payment currency mismatch. Flagged for admin reconciliation.'];
        }

        // 5. Extract payment method details
        $paymentMetadata = $this->extractRazorpayMetadata($paymentEntity);

        // 6. Activate Subscription atomically
        $activatedSub = $this->subscriptionService->activateFromPayment(
            $user, 
            $subscription, 
            $paymentId, 
            $orderId,
            $paymentMetadata
        );

        // Tag payment record with webhook_event_id
        SubscriptionPayment::where('transaction_id', $paymentId)->update(['webhook_event_id' => $eventId]);

        return ['success' => true, 'subscription' => $activatedSub];
    }

    /**
     * Parse Razorpay entity to structured payment method and bank details.
     */
    public function extractRazorpayMetadata(array $entity): array
    {
        $method = strtolower($entity['method'] ?? 'online');
        $bank = $entity['bank'] ?? null;
        $vpa = $entity['vpa'] ?? null;
        $wallet = $entity['wallet'] ?? null;
        $card = $entity['card'] ?? [];

        $paymentMethod = match($method) {
            'upi'        => 'UPI',
            'card'       => (!empty($card['type']) && strtolower($card['type']) === 'debit') ? 'Debit Card' : 'Credit Card',
            'netbanking' => 'Net Banking',
            'wallet'     => 'Wallet' . (!empty($wallet) ? " ({$wallet})" : ''),
            'emi'        => 'EMI',
            default      => ucfirst($method)
        };

        $bankName = null;
        if ($method === 'upi' && !empty($vpa)) {
            $bankName = $vpa;
        } elseif ($method === 'netbanking' && !empty($bank)) {
            $bankName = $bank;
        } elseif ($method === 'card' && !empty($card)) {
            $bankName = trim(($card['network'] ?? '') . ' ' . ($card['issuer'] ?? ''));
        } elseif (!empty($wallet)) {
            $bankName = ucfirst($wallet);
        }

        return [
            'payment_gateway' => 'razorpay',
            'payment_method'  => $paymentMethod,
            'payment_mode'    => strtoupper($method),
            'bank_name'       => $bankName,
            'bank_txn_id'     => $entity['acquirer_data']['bank_transaction_id'] ?? null,
            'payment_details' => [
                'gateway'        => 'razorpay',
                'payment_method' => $paymentMethod,
                'method'         => $method,
                'bank'           => $bank,
                'vpa'            => $vpa,
                'wallet'         => $wallet,
                'card_network'   => $card['network'] ?? null,
                'card_type'      => $card['type'] ?? null,
                'card_last4'     => $card['last4'] ?? null,
                'raw_entity'     => $entity,
            ],
        ];
    }

    private function handlePaymentFailed(array $payload): array
    {
        $paymentEntity = $payload['payload']['payment']['entity'] ?? [];
        $orderId       = $paymentEntity['order_id'] ?? null;

        if ($orderId) {
            Subscription::where('gateway_order_id', $orderId)
                ->where('status', 'pending')
                ->update(['status' => 'cancelled', 'payment_status' => 'failed']);
        }

        return ['success' => true, 'message' => 'Payment failure recorded.'];
    }

    private function handleRefundProcessed(array $payload): array
    {
        $refundEntity  = $payload['payload']['refund']['entity'] ?? [];
        $paymentEntity = $payload['payload']['payment']['entity'] ?? [];
        $paymentId     = $refundEntity['payment_id'] ?? ($paymentEntity['id'] ?? null);
        $refundId      = $refundEntity['id'] ?? null;
        $refundAmount  = (float)($refundEntity['amount'] ?? 0) / 100;

        if ($paymentId) {
            $payment = SubscriptionPayment::where('transaction_id', $paymentId)->first();
            if ($payment) {
                $details = $payment->payment_details ?? [];
                $details['refund'] = $refundEntity;
                $payment->update([
                    'payment_details' => $details,
                ]);

                if ($payment->subscription) {
                    $payment->subscription->update([
                        'status'         => 'cancelled',
                        'payment_status' => 'refunded',
                    ]);
                }
            }

            PaymentLogger::record([
                'gateway'        => 'razorpay',
                'event'          => 'WEBHOOK_REFUND_PROCESSED',
                'status'         => 'success',
                'transaction_id' => $paymentId,
                'amount'         => $refundAmount,
                'response_data'  => $payload,
            ]);
        }

        return ['success' => true, 'message' => "Refund {$refundId} processed successfully."];
    }
}
