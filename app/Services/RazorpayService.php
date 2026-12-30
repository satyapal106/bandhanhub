<?php

namespace App\Services;

use Exception;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use App\Services\PaymentLogger;
use Throwable;

/**
 * Enterprise Razorpay Payment Gateway Service
 *
 * Implements complete official Razorpay REST APIs according to Razorpay documentation & Postman specs:
 *
 * 1. Orders API (Postman Collection & Standard Checkout):
 *    - POST /v1/orders (Create Order)
 *    - GET /v1/orders/{orderId} (Fetch Order by ID)
 *    - GET /v1/orders/{orderId}/payments (Fetch Payments for an Order)
 *    - PATCH /v1/orders/{orderId} (Update Order Notes)
 *
 * 2. Payments API (https://razorpay.com/docs/api/payments):
 *    - GET /v1/payments/{paymentId} (Fetch a Payment)
 *    - POST /v1/payments/{paymentId}/capture (Capture an Authorized Payment)
 *    - POST /v1/payments/{paymentId}/refund (Create a Full / Partial Refund)
 *    - GET /v1/payments/{paymentId}/refunds (Fetch all Refunds for a Payment)
 *    - GET /v1/refunds/{refundId} (Fetch Specific Refund by ID)
 *    - GET /v1/payments (Fetch Multiple Payments with pagination)
 *
 * 3. Security & Signatures:
 *    - verifyPaymentSignature (HMAC SHA-256 for frontend checkout verification)
 *    - verifyWebhookSignature (HMAC SHA-256 for X-Razorpay-Signature webhook verification)
 *
 * 4. Reconciliation & Status Check:
 *    - syncOrderStatus (Comprehensive order + payment sync)
 */
class RazorpayService
{
    protected string $key;
    protected string $secret;
    protected ?string $webhookSecret;
    protected string $baseUrl;
    protected bool $sslVerify;

    public function __construct()
    {
        $dbSettings = class_exists(\App\Models\SiteSetting::class) ? \App\Models\SiteSetting::get('payment_settings', []) : [];
        if (!is_array($dbSettings)) {
            $dbSettings = [];
        }
        $dbKey    = trim((string) ($dbSettings['razorpay_key'] ?? ''));
        $dbSecret = trim((string) ($dbSettings['razorpay_secret'] ?? ''));

        $this->key           = $dbKey !== '' ? $dbKey : trim((string) config('services.razorpay.key', ''));
        $this->secret        = $dbSecret !== '' ? $dbSecret : trim((string) config('services.razorpay.secret', ''));
        $dbWebhookSecret     = trim((string) ($dbSettings['razorpay_webhook_secret'] ?? ''));
        $cfgWebhookSecret    = config('services.razorpay.webhook_secret');
        $this->webhookSecret = $dbWebhookSecret !== ''
            ? $dbWebhookSecret
            : ($cfgWebhookSecret !== null ? trim((string) $cfgWebhookSecret) : null);
        $this->baseUrl       = rtrim((string) config('services.razorpay.base_url', 'https://api.razorpay.com/v1'), '/');
        $this->sslVerify     = (bool) config('services.razorpay.ssl_verify', false);
    }

    /**
     * Check if Razorpay is the currently active payment gateway.
     */
    public function isActive(): bool
    {
        return class_exists(\App\Models\SiteSetting::class)
            ? \App\Models\SiteSetting::getActivePaymentGateway() === 'razorpay'
            : true;
    }

    /**
     * Check if Razorpay API keys are configured in environment or database.
     */
    public function isConfigured(): bool
    {
        return !empty($this->key) &&
               !empty($this->secret) &&
               $this->key !== 'YOUR_RAZORPAY_KEY' &&
               $this->secret !== 'YOUR_RAZORPAY_SECRET';
    }

    public function getKey(): string
    {
        return $this->key;
    }

    public function getSecret(): string
    {
        return $this->secret;
    }

    public function getWebhookSecret(): ?string
    {
        return $this->webhookSecret;
    }

    public function getBaseUrl(): string
    {
        return $this->baseUrl;
    }

    /**
     * Create authenticated HTTP client configured for Razorpay REST API.
     */
    protected function client(int $timeout = 10): PendingRequest
    {
        $client = Http::withBasicAuth($this->key, $this->secret)
            ->timeout($timeout)
            ->withHeaders([
                'Accept'       => 'application/json',
                'Content-Type' => 'application/json',
                'User-Agent'   => 'BandhanHub-Razorpay-Client/1.0',
            ]);

        // In local/staging, or when ssl_verify is explicitly false, avoid cURL error 60 (Windows CA cert issues)
        if (!$this->sslVerify || !app()->environment('production')) {
            $client = $client->withoutVerifying();
        }

        return $client;
    }

    // ─────────────────────────────────────────────────────────────────────────
    // 1. ORDERS API
    // ─────────────────────────────────────────────────────────────────────────

    /**
     * Create an Order on Razorpay (POST /v1/orders)
     *
     * Mandatory for standard checkout. Prevents client-side price tampering.
     *
     * @param float|int $amount Amount in Rupee (e.g. 499.00)
     * @param string $receipt Unique merchant receipt identifier
     * @param array $notes Metadata key-value pairs (max 15 pairs)
     * @param bool $autoCapture Automatically capture payment upon authorization
     * @return array
     */
    public function createOrder(float $amount, string $receipt, array $notes = [], bool $autoCapture = true): array
    {
        if (!$this->isConfigured()) {
            return [
                'success' => false,
                'message' => 'Razorpay merchant credentials are not configured.',
            ];
        }

        $amountPaise = (int) round($amount * 100);
        if ($amountPaise <= 0) {
            return [
                'success' => false,
                'message' => 'Order amount must be greater than zero.',
            ];
        }

        $payload = [
            'amount'          => $amountPaise,
            'currency'        => 'INR',
            'receipt'         => substr($receipt, 0, 40),
            'payment_capture' => $autoCapture ? 1 : 0,
            'notes'           => array_slice($notes, 0, 15, true),
        ];

        $startTime = microtime(true);

        try {
            $response = $this->client()->post("{$this->baseUrl}/orders", $payload);
            $durationMs = (int) round((microtime(true) - $startTime) * 1000);
            $data = $response->json();

            if ($response->successful() && !empty($data['id'])) {
                PaymentLogger::record([
                    'gateway'          => 'razorpay',
                    'event'            => 'ORDER_CREATED',
                    'status'           => 'success',
                    'order_id'         => $data['id'],
                    'amount'           => $amount,
                    'currency'         => 'INR',
                    'duration_ms'      => $durationMs,
                    'request_data'     => $payload,
                    'response_data'    => $data,
                    'user_id'          => $notes['user_id'] ?? null,
                    'subscription_id'  => $notes['subscription_id'] ?? null,
                ]);

                return [
                    'success'      => true,
                    'order_id'     => $data['id'],
                    'amount'       => $amount,
                    'amount_paise' => $amountPaise,
                    'currency'     => $data['currency'] ?? 'INR',
                    'status'       => $data['status'] ?? 'created',
                    'receipt'      => $data['receipt'] ?? $receipt,
                    'data'         => $data,
                ];
            }

            $errorMessage = $data['error']['description'] ?? ($data['error']['reason'] ?? 'Failed to create Razorpay order.');

            PaymentLogger::record([
                'gateway'          => 'razorpay',
                'event'            => 'ORDER_CREATION_FAILED',
                'status'           => 'failed',
                'order_id'         => null,
                'amount'           => $amount,
                'currency'         => 'INR',
                'error_message'    => $errorMessage,
                'duration_ms'      => $durationMs,
                'request_data'     => $payload,
                'response_data'    => $data,
                'user_id'          => $notes['user_id'] ?? null,
                'subscription_id'  => $notes['subscription_id'] ?? null,
            ]);

            return [
                'success' => false,
                'message' => $errorMessage,
                'error'   => $data['error'] ?? null,
            ];
        } catch (Throwable $e) {
            $durationMs = (int) round((microtime(true) - $startTime) * 1000);
            Log::error('Razorpay createOrder exception: ' . $e->getMessage(), [
                'receipt' => $receipt,
                'amount'  => $amount,
            ]);

            PaymentLogger::record([
                'gateway'          => 'razorpay',
                'event'            => 'ORDER_CREATION_EXCEPTION',
                'status'           => 'failed',
                'order_id'         => null,
                'amount'           => $amount,
                'error_message'    => $e->getMessage(),
                'duration_ms'      => $durationMs,
                'request_data'     => $payload,
                'user_id'          => $notes['user_id'] ?? null,
                'subscription_id'  => $notes['subscription_id'] ?? null,
            ]);

            return [
                'success' => false,
                'message' => 'Razorpay API communication error: ' . $e->getMessage(),
            ];
        }
    }

    /**
     * Fetch an Order by ID (GET /v1/orders/{orderId})
     */
    public function fetchOrder(string $orderId): ?array
    {
        if (!$this->isConfigured() || empty($orderId)) {
            return null;
        }

        try {
            $response = $this->client()->get("{$this->baseUrl}/orders/{$orderId}");
            return $response->successful() ? $response->json() : null;
        } catch (Throwable $e) {
            Log::warning("Razorpay fetchOrder failed for {$orderId}: " . $e->getMessage());
            return null;
        }
    }

    /**
     * Fetch all Payments associated with an Order (GET /v1/orders/{orderId}/payments)
     *
     * Crucial for fallback payment reconciliation when frontend callback was interrupted.
     */
    public function fetchOrderPayments(string $orderId): array
    {
        if (!$this->isConfigured() || empty($orderId)) {
            return [];
        }

        try {
            $response = $this->client()->get("{$this->baseUrl}/orders/{$orderId}/payments");
            if ($response->successful()) {
                $data = $response->json();
                return $data['items'] ?? [];
            }
        } catch (Throwable $e) {
            Log::warning("Razorpay fetchOrderPayments failed for {$orderId}: " . $e->getMessage());
        }

        return [];
    }

    /**
     * Update an Order's notes (PATCH /v1/orders/{orderId})
     */
    public function updateOrder(string $orderId, array $notes): ?array
    {
        if (!$this->isConfigured() || empty($orderId)) {
            return null;
        }

        try {
            $response = $this->client()->patch("{$this->baseUrl}/orders/{$orderId}", [
                'notes' => $notes,
            ]);
            return $response->successful() ? $response->json() : null;
        } catch (Throwable $e) {
            Log::warning("Razorpay updateOrder failed for {$orderId}: " . $e->getMessage());
            return null;
        }
    }

    // ─────────────────────────────────────────────────────────────────────────
    // 2. PAYMENTS API (https://razorpay.com/docs/api/payments)
    // ─────────────────────────────────────────────────────────────────────────

    /**
     * Fetch a Payment by ID (GET /v1/payments/{paymentId})
     *
     * Retrieves full payment entity: method, bank, card, VPA, acquirer_data, status, fee, tax.
     */
    public function fetchPayment(string $paymentId): ?array
    {
        if (!$this->isConfigured() || empty($paymentId)) {
            return null;
        }

        try {
            $response = $this->client()->get("{$this->baseUrl}/payments/{$paymentId}");
            return $response->successful() ? $response->json() : null;
        } catch (Throwable $e) {
            Log::warning("Razorpay fetchPayment failed for {$paymentId}: " . $e->getMessage());
            return null;
        }
    }

    /**
     * Capture an Authorized Payment (POST /v1/payments/{paymentId}/capture)
     *
     * Required if auto-capture was disabled or payment was only authorized.
     */
    public function capturePayment(string $paymentId, float $amount, string $currency = 'INR'): array
    {
        if (!$this->isConfigured() || empty($paymentId)) {
            return ['success' => false, 'message' => 'Razorpay not configured or missing payment ID.'];
        }

        $amountPaise = (int) round($amount * 100);

        try {
            $response = $this->client()->post("{$this->baseUrl}/payments/{$paymentId}/capture", [
                'amount'   => $amountPaise,
                'currency' => strtoupper($currency),
            ]);

            $data = $response->json();

            if ($response->successful()) {
                PaymentLogger::record([
                    'gateway'        => 'razorpay',
                    'event'          => 'PAYMENT_CAPTURED',
                    'status'         => 'success',
                    'transaction_id' => $paymentId,
                    'amount'         => $amount,
                    'currency'       => $currency,
                    'response_data'  => $data,
                ]);

                return [
                    'success' => true,
                    'data'    => $data,
                ];
            }

            return [
                'success' => false,
                'message' => $data['error']['description'] ?? 'Failed to capture payment.',
                'error'   => $data['error'] ?? null,
            ];
        } catch (Throwable $e) {
            Log::error("Razorpay capturePayment failed for {$paymentId}: " . $e->getMessage());
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }

    /**
     * Create a Refund for a Payment (POST /v1/payments/{paymentId}/refund)
     *
     * Supports full refund (leave $amount null) or partial refund (pass float $amount).
     */
    public function createRefund(
        string $paymentId,
        ?float $amount = null,
        array $notes = [],
        string $speed = 'normal',
        ?string $receipt = null
    ): array {
        if (!$this->isConfigured() || empty($paymentId)) {
            return ['success' => false, 'message' => 'Razorpay credentials not configured or payment ID missing.'];
        }

        $payload = [];
        if ($amount !== null && $amount > 0) {
            $payload['amount'] = (int) round($amount * 100);
        }
        if (!empty($speed)) {
            $payload['speed'] = $speed; // 'normal' or 'optimum'
        }
        if (!empty($receipt)) {
            $payload['receipt'] = substr($receipt, 0, 40);
        }
        if (!empty($notes)) {
            $payload['notes'] = array_slice($notes, 0, 15, true);
        }

        $startTime = microtime(true);

        try {
            $response = $this->client()->post("{$this->baseUrl}/payments/{$paymentId}/refund", $payload);
            $durationMs = (int) round((microtime(true) - $startTime) * 1000);
            $data = $response->json();

            if ($response->successful() && !empty($data['id'])) {
                PaymentLogger::record([
                    'gateway'        => 'razorpay',
                    'event'          => 'REFUND_CREATED',
                    'status'         => 'success',
                    'transaction_id' => $paymentId,
                    'amount'         => $amount ?? ((float)($data['amount'] ?? 0) / 100),
                    'currency'       => $data['currency'] ?? 'INR',
                    'duration_ms'    => $durationMs,
                    'request_data'   => $payload,
                    'response_data'  => $data,
                ]);

                return [
                    'success'   => true,
                    'refund_id' => $data['id'],
                    'status'    => $data['status'] ?? 'processed',
                    'amount'    => (float)($data['amount'] ?? 0) / 100,
                    'data'      => $data,
                ];
            }

            $errorMessage = $data['error']['description'] ?? 'Refund request failed.';

            PaymentLogger::record([
                'gateway'        => 'razorpay',
                'event'          => 'REFUND_FAILED',
                'status'         => 'failed',
                'transaction_id' => $paymentId,
                'amount'         => $amount,
                'error_message'  => $errorMessage,
                'duration_ms'    => $durationMs,
                'request_data'   => $payload,
                'response_data'  => $data,
            ]);

            return [
                'success' => false,
                'message' => $errorMessage,
                'error'   => $data['error'] ?? null,
            ];
        } catch (Throwable $e) {
            Log::error("Razorpay createRefund failed for {$paymentId}: " . $e->getMessage());
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }

    /**
     * Fetch a specific Refund by ID (GET /v1/refunds/{refundId})
     */
    public function fetchRefund(string $refundId): ?array
    {
        if (!$this->isConfigured() || empty($refundId)) {
            return null;
        }

        try {
            $response = $this->client()->get("{$this->baseUrl}/refunds/{$refundId}");
            return $response->successful() ? $response->json() : null;
        } catch (Throwable $e) {
            Log::warning("Razorpay fetchRefund failed for {$refundId}: " . $e->getMessage());
            return null;
        }
    }

    /**
     * Fetch all Refunds for a Payment (GET /v1/payments/{paymentId}/refunds)
     */
    public function fetchPaymentRefunds(string $paymentId): array
    {
        if (!$this->isConfigured() || empty($paymentId)) {
            return [];
        }

        try {
            $response = $this->client()->get("{$this->baseUrl}/payments/{$paymentId}/refunds");
            if ($response->successful()) {
                $data = $response->json();
                return $data['items'] ?? [];
            }
        } catch (Throwable $e) {
            Log::warning("Razorpay fetchPaymentRefunds failed for {$paymentId}: " . $e->getMessage());
        }

        return [];
    }

    /**
     * Fetch multiple payments with query parameters (GET /v1/payments)
     */
    public function fetchMultiplePayments(array $query = []): array
    {
        if (!$this->isConfigured()) {
            return [];
        }

        try {
            $response = $this->client()->get("{$this->baseUrl}/payments", $query);
            if ($response->successful()) {
                $data = $response->json();
                return $data['items'] ?? [];
            }
        } catch (Throwable $e) {
            Log::warning("Razorpay fetchMultiplePayments failed: " . $e->getMessage());
        }

        return [];
    }

    // ─────────────────────────────────────────────────────────────────────────
    // 3. SECURITY & SIGNATURE VERIFICATION
    // ─────────────────────────────────────────────────────────────────────────

    /**
     * Verify Razorpay Payment Signature for Checkout Callback (HMAC SHA-256)
     *
     * Formula: HMAC_SHA256(order_id + "|" + payment_id, secret) == signature
     */
    public function verifyPaymentSignature(?string $orderId, ?string $paymentId, ?string $signature): bool
    {
        $orderId   = trim((string) $orderId);
        $paymentId = trim((string) $paymentId);
        $signature = trim((string) $signature);
        $secret    = trim((string) $this->secret);

        if ($orderId === '' || $paymentId === '' || $signature === '' || $secret === '') {
            return false;
        }

        $expected = hash_hmac('sha256', $orderId . '|' . $paymentId, $secret);
        return hash_equals($expected, $signature) || hash_equals($expected, strtolower($signature));
    }

    /**
     * Verify Razorpay Webhook Signature (HMAC SHA-256)
     *
     * Formula: HMAC_SHA256(raw_body, webhook_secret) == signature
     */
    public function verifyWebhookSignature(string $rawBody, ?string $signature, ?string $secret = null): bool
    {
        $secret    = trim((string) ($secret ?: $this->webhookSecret));
        $signature = trim((string) $signature);

        if ($signature === '' || $secret === '' || $rawBody === '') {
            return false;
        }

        $expected = hash_hmac('sha256', $rawBody, $secret);
        return hash_equals($expected, $signature) || hash_equals($expected, strtolower($signature));
    }

    // ─────────────────────────────────────────────────────────────────────────
    // 4. RECONCILIATION & SYNC
    // ─────────────────────────────────────────────────────────────────────────

    /**
     * Comprehensive Order Status Synchronization.
     *
     * Checks Razorpay Orders API and any associated payment attempts to determine
     * if payment was captured, authorized, or failed.
     */
    public function syncOrderStatus(string $orderId, bool $autoCaptureAuthorized = true): array
    {
        $order = $this->fetchOrder($orderId);
        if (!$order) {
            return [
                'success' => false,
                'message' => 'Order not found on Razorpay gateway.',
            ];
        }

        $orderStatus = strtolower($order['status'] ?? 'unknown');
        $payments = $this->fetchOrderPayments($orderId);

        $successfulPayment = null;
        $authorizedPayment = null;
        $failedPayment     = null;

        foreach ($payments as $payment) {
            $pStatus = strtolower($payment['status'] ?? '');
            if ($pStatus === 'captured') {
                $successfulPayment = $payment;
                break;
            } elseif ($pStatus === 'authorized') {
                $authorizedPayment = $payment;
            } elseif ($pStatus === 'failed') {
                $failedPayment = $payment;
            }
        }

        // Only capture authorized payment when explicitly allowed (otherwise caller captures inside DB transaction)
        if (!$successfulPayment && $authorizedPayment && $autoCaptureAuthorized) {
            $amount = (float)($authorizedPayment['amount'] ?? 0) / 100;
            $captureResult = $this->capturePayment($authorizedPayment['id'], $amount, $authorizedPayment['currency'] ?? 'INR');
            if ($captureResult['success']) {
                $successfulPayment = $captureResult['data'] ?? $authorizedPayment;
            }
        }

        if ($successfulPayment) {
            return [
                'success'        => true,
                'is_paid'        => true,
                'order_status'   => $orderStatus,
                'payment_status' => 'captured',
                'payment_id'     => $successfulPayment['id'],
                'amount'         => (float)($successfulPayment['amount'] ?? 0) / 100,
                'currency'       => $successfulPayment['currency'] ?? 'INR',
                'payment_entity' => $successfulPayment,
                'order_entity'   => $order,
            ];
        }

        return [
            'success'        => true,
            'is_paid'        => false,
            'order_status'   => $orderStatus,
            'payment_status' => $authorizedPayment ? 'authorized' : ($failedPayment ? 'failed' : 'pending'),
            'payment_id'     => $authorizedPayment['id'] ?? ($failedPayment['id'] ?? null),
            'payment_entity' => $authorizedPayment ?? $failedPayment,
            'order_entity'   => $order,
            'payments'       => $payments,
        ];
    }
}
