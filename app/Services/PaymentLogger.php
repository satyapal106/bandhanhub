<?php

namespace App\Services;

use App\Models\PaymentLog;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Enterprise Payment Gateway Activity Logger.
 *
 * Implements bank-grade audit logging for payment transactions (Paytm, Razorpay, etc.),
 * writes to dedicated daily rotating file logs (storage/logs/payment-*.log) and
 * persists structured audit events to database (payment_logs table) with PCI-DSS
 * compliant sensitive data sanitization and masking.
 */
class PaymentLogger
{
    /**
     * Sensitive parameter names that must NEVER be written in plain-text to logs.
     */
    protected static array $sensitiveKeys = [
        'merchant_key',
        'merchantkey',
        'key',
        'secret',
        'webhook_secret',
        'password',
        'passwd',
        'cvv',
        'cvv2',
        'cvc',
        'card_number',
        'cardnumber',
        'pan',
        'pin',
        'otp',
        'auth_token',
        'bearer_token',
        'access_token',
    ];

    /**
     * Record a payment event to both the dedicated file channel and database table.
     */
    public static function record(array $data): ?PaymentLog
    {
        try {
            $ipAddress = request()?->ip() ?? 'CLI';
            $userAgent = request()?->userAgent();
            $userId    = $data['user_id'] ?? (Auth::check() ? Auth::id() : null);

            $gateway       = strtolower($data['gateway'] ?? 'paytm');
            $event         = strtoupper($data['event'] ?? 'PAYMENT_EVENT');
            $status        = strtolower($data['status'] ?? 'success');
            $orderId       = $data['order_id'] ?? null;
            $transactionId = $data['transaction_id'] ?? null;
            $amount        = isset($data['amount']) ? (float)$data['amount'] : null;
            $currency      = $data['currency'] ?? 'INR';
            $paymentMethod = $data['payment_method'] ?? null;
            $paymentMode   = $data['payment_mode'] ?? null;
            $bankName      = $data['bank_name'] ?? null;
            $bankTxnId     = $data['bank_txn_id'] ?? null;
            $responseCode  = $data['response_code'] ?? null;
            $errorMessage  = $data['error_message'] ?? null;
            $durationMs    = $data['duration_ms'] ?? null;
            $subId         = $data['subscription_id'] ?? null;

            $requestData  = !empty($data['request_data']) ? self::maskSensitiveData($data['request_data']) : null;
            $responseData = !empty($data['response_data']) ? self::maskSensitiveData($data['response_data']) : null;

            // 1. Write structured log entry to dedicated 'payment' channel
            $logLevel = match ($status) {
                'critical' => 'critical',
                'failed'   => 'error',
                'warning'  => 'warning',
                default    => 'info',
            };

            $logPayload = [
                'event'          => $event,
                'gateway'        => $gateway,
                'status'         => $status,
                'order_id'       => $orderId,
                'txn_id'         => $transactionId,
                'user_id'        => $userId,
                'amount'         => $amount,
                'currency'       => $currency,
                'payment_method' => $paymentMethod,
                'payment_mode'   => $paymentMode,
                'bank_name'      => $bankName,
                'bank_txn_id'    => $bankTxnId,
                'code'           => $responseCode,
                'duration_ms'    => $durationMs,
                'ip'             => $ipAddress,
                'error'          => $errorMessage,
            ];

            try {
                Log::channel('payment')->{$logLevel}("[{$gateway}:{$event}] Order {$orderId}: {$status}", $logPayload);
            } catch (Throwable $e) {
                // Fallback to default logger if custom channel fails
                Log::{$logLevel}("[{$gateway}:{$event}] Order {$orderId}: {$status}", $logPayload);
            }

            // 2. Persist to database table for Admin Auditing & Reconciliation
            return PaymentLog::create([
                'user_id'         => $userId,
                'subscription_id' => $subId,
                'gateway'         => $gateway,
                'event'           => $event,
                'status'          => $status,
                'order_id'        => $orderId,
                'transaction_id'  => $transactionId,
                'amount'          => $amount,
                'currency'        => $currency,
                'payment_method'  => $paymentMethod,
                'payment_mode'    => $paymentMode,
                'bank_name'       => $bankName,
                'bank_txn_id'     => $bankTxnId,
                'response_code'   => $responseCode,
                'error_message'   => $errorMessage,
                'request_data'    => $requestData,
                'response_data'   => $responseData,
                'ip_address'      => $ipAddress,
                'user_agent'      => $userAgent ? substr($userAgent, 0, 500) : null,
                'duration_ms'     => $durationMs,
            ]);
        } catch (Throwable $e) {
            // NEVER interrupt customer checkout flow due to logging errors
            Log::warning('PaymentLogger failed to write audit log: ' . $e->getMessage(), [
                'exception' => $e->getTraceAsString(),
            ]);
            return null;
        }
    }

    /**
     * Log Payment Initiation request & gateway response (Token generation).
     */
    public static function logInitiate(
        string $gateway,
        string $orderId,
        float $amount,
        array $requestPayload,
        array $responsePayload,
        ?int $durationMs = null,
        ?int $userId = null,
        ?int $subId = null
    ): ?PaymentLog {
        $isSuccess = !empty($responsePayload['success']) ||
                     ($responsePayload['body']['resultInfo']['resultStatus'] ?? '') === 'S';

        return self::record([
            'gateway'         => $gateway,
            'event'           => 'INITIATE_TRANSACTION',
            'status'          => $isSuccess ? 'success' : 'failed',
            'order_id'        => $orderId,
            'amount'          => $amount,
            'user_id'         => $userId,
            'subscription_id' => $subId,
            'response_code'   => $responsePayload['resultCode'] ?? ($responsePayload['body']['resultInfo']['resultCode'] ?? null),
            'error_message'   => $isSuccess ? null : ($responsePayload['resultMsg'] ?? ($responsePayload['body']['resultInfo']['resultMsg'] ?? 'Initiation failed')),
            'request_data'    => $requestPayload,
            'response_data'   => $responsePayload,
            'duration_ms'     => $durationMs,
        ]);
    }

    /**
     * Log Incoming Browser or Webhook Callback.
     */
    public static function logCallback(
        string $gateway,
        string $orderId,
        array $callbackParams,
        ?int $userId = null,
        ?int $subId = null
    ): ?PaymentLog {
        $status = strtoupper($callbackParams['STATUS'] ?? ($callbackParams['status'] ?? 'RECEIVED'));
        $respCode = $callbackParams['RESPCODE'] ?? ($callbackParams['resultCode'] ?? null);
        $amount = (float)($callbackParams['TXNAMOUNT'] ?? ($callbackParams['amount'] ?? 0));
        $txnId = $callbackParams['TXNID'] ?? ($callbackParams['transaction_id'] ?? null);
        $mode = $callbackParams['PAYMENTMODE'] ?? null;
        $bank = $callbackParams['BANKNAME'] ?? null;
        $bankTxnId = $callbackParams['BANKTXNID'] ?? null;

        return self::record([
            'gateway'         => $gateway,
            'event'           => 'CALLBACK_RECEIVED',
            'status'          => $status === 'TXN_SUCCESS' ? 'success' : ($status === 'PENDING' ? 'pending' : 'failed'),
            'order_id'        => $orderId,
            'transaction_id'  => $txnId,
            'amount'          => $amount > 0 ? $amount : null,
            'payment_mode'    => $mode,
            'bank_name'       => $bank,
            'bank_txn_id'     => $bankTxnId,
            'response_code'   => $respCode,
            'error_message'   => $callbackParams['RESPMSG'] ?? null,
            'user_id'         => $userId,
            'subscription_id' => $subId,
            'request_data'    => $callbackParams,
        ]);
    }

    /**
     * Log Critical Security Alert: Checksum Verification Failed (Possible Tampering).
     */
    public static function logChecksumFailed(
        string $gateway,
        string $orderId,
        array $callbackParams,
        string $reason = 'Checksum hash verification failed'
    ): ?PaymentLog {
        return self::record([
            'gateway'       => $gateway,
            'event'         => 'SECURITY_CHECKSUM_FAILED',
            'status'        => 'critical',
            'order_id'      => $orderId,
            'amount'        => (float)($callbackParams['TXNAMOUNT'] ?? 0),
            'response_code' => $callbackParams['RESPCODE'] ?? 'CHECKSUM_FAIL',
            'error_message' => $reason,
            'request_data'  => $callbackParams,
        ]);
    }

    /**
     * Log Critical Security Alert: Payment Amount Mismatch.
     */
    public static function logAmountMismatch(
        string $gateway,
        string $orderId,
        float $expected,
        float $received,
        array $callbackParams
    ): ?PaymentLog {
        return self::record([
            'gateway'       => $gateway,
            'event'         => 'SECURITY_AMOUNT_MISMATCH',
            'status'        => 'critical',
            'order_id'      => $orderId,
            'amount'        => $received,
            'error_message' => "Amount mismatch detected! Expected ₹{$expected}, received ₹{$received}",
            'request_data'  => array_merge($callbackParams, ['expected_amount' => $expected, 'received_amount' => $received]),
        ]);
    }

    /**
     * Log Server-to-Server Transaction Status Query (/v3/order/status).
     */
    public static function logStatusQuery(
        string $gateway,
        string $orderId,
        array $requestData,
        array $responseData,
        ?int $durationMs = null
    ): ?PaymentLog {
        $isSuccess = !empty($responseData['success']);
        $resultStatus = $responseData['resultStatus'] ?? 'UNKNOWN';

        return self::record([
            'gateway'        => $gateway,
            'event'          => 'S2S_STATUS_QUERY',
            'status'         => $isSuccess ? 'success' : ($resultStatus === 'PENDING' ? 'pending' : 'failed'),
            'order_id'       => $orderId,
            'transaction_id' => $responseData['txnId'] ?? null,
            'amount'         => !empty($responseData['txnAmount']) ? (float)$responseData['txnAmount'] : null,
            'payment_method' => $responseData['paymentMethod'] ?? null,
            'payment_mode'   => $responseData['paymentMode'] ?? null,
            'bank_name'      => $responseData['bankName'] ?? null,
            'bank_txn_id'    => $responseData['bankTxnId'] ?? null,
            'response_code'  => $responseData['resultCode'] ?? null,
            'error_message'  => $isSuccess ? null : ($responseData['resultMsg'] ?? null),
            'request_data'   => $requestData,
            'response_data'  => $responseData,
            'duration_ms'    => $durationMs,
        ]);
    }

    /**
     * Log Successful Subscription Activation.
     */
    public static function logActivation(
        string $gateway,
        string $orderId,
        string $txnId,
        float $amount,
        string $paymentMethod,
        array $metadata = [],
        ?int $userId = null,
        ?int $subId = null
    ): ?PaymentLog {
        return self::record([
            'gateway'         => $gateway,
            'event'           => 'SUBSCRIPTION_ACTIVATED',
            'status'          => 'success',
            'order_id'        => $orderId,
            'transaction_id'  => $txnId,
            'amount'          => $amount,
            'payment_method'  => $paymentMethod,
            'payment_mode'    => $metadata['payment_mode'] ?? null,
            'bank_name'       => $metadata['bank_name'] ?? null,
            'bank_txn_id'     => $metadata['bank_txn_id'] ?? null,
            'user_id'         => $userId,
            'subscription_id' => $subId,
            'response_data'   => $metadata,
        ]);
    }

    /**
     * Log Failed or Aborted Payment Transaction.
     */
    public static function logFailed(
        string $gateway,
        string $orderId,
        ?string $txnId,
        string $errorMessage,
        array $details = [],
        ?int $userId = null,
        ?int $subId = null
    ): ?PaymentLog {
        $amount = isset($details['TXNAMOUNT']) ? (float)$details['TXNAMOUNT'] : (isset($details['amount']) ? (float)$details['amount'] : null);
        $respCode = $details['RESPCODE'] ?? ($details['code'] ?? null);
        $paymentMode = $details['PAYMENTMODE'] ?? ($details['payment_mode'] ?? null);
        $bankName = $details['BANKNAME'] ?? ($details['bank_name'] ?? null);
        $bankTxnId = $details['BANKTXNID'] ?? ($details['bank_txn_id'] ?? null);

        return self::record([
            'gateway'         => $gateway,
            'event'           => 'PAYMENT_FAILED',
            'status'          => 'failed',
            'order_id'        => $orderId,
            'transaction_id'  => $txnId,
            'amount'          => $amount,
            'payment_mode'    => $paymentMode,
            'bank_name'       => $bankName,
            'bank_txn_id'     => $bankTxnId,
            'response_code'   => $respCode,
            'error_message'   => $errorMessage,
            'user_id'         => $userId,
            'subscription_id' => $subId,
            'response_data'   => $details,
        ]);
    }

    /**
     * Log Admin Force Synchronization or Status Verification.
     */
    public static function logAdminSync(
        string $orderId,
        int $adminId,
        array $s2sData,
        string $outcome
    ): ?PaymentLog {
        return self::record([
            'gateway'        => 'paytm',
            'event'          => 'ADMIN_MANUAL_SYNC',
            'status'         => !empty($s2sData['success']) ? 'success' : 'warning',
            'order_id'       => $orderId,
            'transaction_id' => $s2sData['txnId'] ?? null,
            'amount'         => !empty($s2sData['txnAmount']) ? (float)$s2sData['txnAmount'] : null,
            'payment_method' => $s2sData['paymentMethod'] ?? null,
            'bank_name'      => $s2sData['bankName'] ?? null,
            'user_id'        => $adminId,
            'error_message'  => "Admin #{$adminId} executed status synchronization. Outcome: {$outcome}",
            'response_data'  => $s2sData,
        ]);
    }

    /**
     * Recursively masks sensitive fields in associative arrays to prevent data leaks.
     */
    public static function maskSensitiveData(mixed $data): mixed
    {
        if (!is_array($data)) {
            return $data;
        }

        $masked = [];
        foreach ($data as $key => $value) {
            $lowerKey = strtolower((string)$key);

            if (in_array($lowerKey, self::$sensitiveKeys, true)) {
                $masked[$key] = '***REDACTED***';
            } elseif (is_string($value) && preg_match('/^\d{13,19}$/', str_replace([' ', '-'], '', $value))) {
                // Card number detected: mask all digits except first 4 and last 4
                $clean = str_replace([' ', '-'], '', $value);
                $masked[$key] = substr($clean, 0, 4) . str_repeat('*', strlen($clean) - 8) . substr($clean, -4);
            } elseif (is_array($value)) {
                $masked[$key] = self::maskSensitiveData($value);
            } else {
                $masked[$key] = $value;
            }
        }

        return $masked;
    }
}

