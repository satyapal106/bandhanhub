<?php

namespace App\Services;

use Exception;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use App\Services\PaymentLogger;

class PaytmService
{
    protected string $mid;
    protected string $merchantKey;
    protected string $website;
    protected string $environment;
    protected ?string $configuredCallbackUrl;

    public function __construct()
    {
        $dbSettings = class_exists(\App\Models\SiteSetting::class) ? \App\Models\SiteSetting::get('payment_settings', []) : [];
        $this->mid                   = !empty($dbSettings['paytm_mid']) ? (string) $dbSettings['paytm_mid'] : (string) config('services.paytm.mid', '');
        $this->merchantKey           = !empty($dbSettings['paytm_merchant_key']) ? (string) $dbSettings['paytm_merchant_key'] : (string) config('services.paytm.merchant_key', '');
        $this->website               = !empty($dbSettings['paytm_website']) ? (string) $dbSettings['paytm_website'] : (string) config('services.paytm.website', 'WEBSTAGING');
        $this->environment           = !empty($dbSettings['paytm_environment']) ? strtolower((string) $dbSettings['paytm_environment']) : strtolower((string) config('services.paytm.environment', 'staging'));
        $this->configuredCallbackUrl = config('services.paytm.callback_url');
    }

    /**
     * Check if Paytm is the currently active payment gateway.
     */
    public function isActive(): bool
    {
        return class_exists(\App\Models\SiteSetting::class)
            ? \App\Models\SiteSetting::getActivePaymentGateway() === 'paytm'
            : false;
    }

    /**
     * Check if Paytm merchant credentials are fully configured.
     */
    public function isConfigured(): bool
    {
        return !empty($this->mid) &&
               !empty($this->merchantKey) &&
               $this->mid !== 'YOUR_MID_HERE' &&
               $this->merchantKey !== 'YOUR_MERCHANT_KEY_HERE';
    }

    /**
     * Get Paytm Base URL based on environment.
     */
    public function getBaseUrl(): string
    {
        $customBaseUrl = config('services.paytm.base_url');
        if (!empty($customBaseUrl)) {
            return rtrim($customBaseUrl, '/');
        }

        return in_array($this->environment, ['production', 'prod', 'live'], true)
            ? 'https://secure.paytmpayments.com'
            : 'https://securestage.paytmpayments.com';
    }

    /**
     * Get Paytm Checkout JS library URL for frontend invocation.
     */
    public function getCheckoutJsUrl(): string
    {
        $baseUrl = $this->getBaseUrl();
        return "{$baseUrl}/merchantpgpui/checkoutjs/merchants/{$this->mid}.js";
    }

    /**
     * Initiate Transaction API (S2S Server-to-Server)
     * Calls Paytm PG to generate a txnToken.
     *
     * @param string $orderId Unique merchant order id
     * @param float $amount Transaction amount in INR
     * @param string $custId Unique merchant customer identifier
     * @param string|null $callbackUrl Merchant callback URL
     * @param array $additionalParams Optional extra parameters for body
     * @return array
     */
    public function initiateTransaction(
        string $orderId,
        float $amount,
        string $custId,
        ?string $callbackUrl = null,
        array $additionalParams = []
    ): array {
        if (!$this->isConfigured()) {
            Log::warning('Paytm credentials not properly configured in environment.', [
                'mid' => $this->mid,
                'environment' => $this->environment,
            ]);
        }

        $formattedAmount = number_format($amount, 2, '.', '');
        $resolvedCallbackUrl = $callbackUrl
            ?: ($this->configuredCallbackUrl ?: (function_exists('route') && \Illuminate\Support\Facades\Route::has('subscription.paytm.callback') ? route('subscription.paytm.callback') : url('/subscription/paytm/callback')));

        // 1. Prepare Request Body
        $paytmParams = [];
        $paytmParams['body'] = array_merge([
            'requestType' => 'Payment',
            'mid'         => $this->mid,
            'websiteName' => $this->website,
            'orderId'     => $orderId,
            'callbackUrl' => $resolvedCallbackUrl,
            'txnAmount'   => [
                'value'    => $formattedAmount,
                'currency' => 'INR',
            ],
            'userInfo'    => [
                'custId'   => $custId,
            ],
        ], $additionalParams);

        // 2. Generate Checksum Signature from JSON of body
        $bodyJson = json_encode($paytmParams['body'], JSON_UNESCAPED_SLASHES);
        $checksum = PaytmChecksum::generateSignature($bodyJson, $this->merchantKey);

        $paytmParams['head'] = [
            'signature' => $checksum,
        ];

        $postData = json_encode($paytmParams, JSON_UNESCAPED_SLASHES);
        $url = "{$this->getBaseUrl()}/theia/api/v1/initiateTransaction?mid={$this->mid}&orderId={$orderId}";

        Log::info('Initiating Paytm Transaction API request', [
            'order_id' => $orderId,
            'amount'   => $formattedAmount,
            'cust_id'  => $custId,
            'url'      => $url,
        ]);

        $startTime = microtime(true);

        // 3. Execute HTTP POST to Paytm PG
        try {
            $httpClient = Http::withHeaders([
                'Content-Type' => 'application/json',
            ])->timeout(25);

            // In local/staging or when ssl_verify is explicitly false, avoid cURL error 60 (SSL CA cert issues)
            if (!app()->environment('production') || config('services.paytm.ssl_verify') === false) {
                $httpClient = $httpClient->withoutVerifying();
            }

            $response = $httpClient->withBody($postData, 'application/json')->post($url);

            $responseData = $response->json();

            if (!$responseData || !is_array($responseData)) {
                Log::error('Invalid or empty response received from Paytm Initiate Transaction API', [
                    'status_code' => $response->status(),
                    'body'        => $response->body(),
                ]);

                return [
                    'success'      => false,
                    'resultStatus' => 'F',
                    'resultCode'   => 'ERR_INVALID_RESPONSE',
                    'resultMsg'    => 'Empty or invalid JSON response from Paytm server: ' . $response->body(),
                    'orderId'      => $orderId,
                    'amount'       => $formattedAmount,
                    'raw'          => null,
                ];
            }

            $body       = $responseData['body'] ?? [];
            $head       = $responseData['head'] ?? [];
            $resultInfo = $body['resultInfo'] ?? [];
            $status     = $resultInfo['resultStatus'] ?? 'F';
            $code       = (string) ($resultInfo['resultCode'] ?? '');
            $message    = $resultInfo['resultMsg'] ?? 'Unknown error from Paytm';
            $txnToken   = $body['txnToken'] ?? null;

            $isSuccess = ($status === 'S' && !empty($txnToken));

            // Map Paytm specific response codes to user-friendly Hindi/English messages
            $displayMessage = $message;
            if ($code === '239') {
                $displayMessage = 'Paytm Merchant ID (MID) find nahi hua (Code: 239 - Merchant does not exist). Kripya Paytm Dashboard (dashboard.paytmpayments.com) ke "Test API Details" tab ka Test MID & Merchant Key check karein ya Test Mode activate karein.';
            } elseif ($code === '501') {
                $displayMessage = 'Paytm System Error (Code: 501). Kripya check karein ki Paytm Test Mode active hai aur Test credentials use ho rahe hain.';
            } elseif ($code === '2005') {
                $displayMessage = 'Paytm Checksum invalid (Code: 2005). Checksum signature ya Merchant Key mismatch.';
            }

            if (!$isSuccess) {
                Log::warning('Paytm Initiate Transaction API returned failure', [
                    'order_id'    => $orderId,
                    'status'      => $status,
                    'code'        => $code,
                    'message'     => $message,
                    'result_info' => $resultInfo,
                ]);
            } else {
                Log::info('Paytm Initiate Transaction API succeeded', [
                    'order_id'  => $orderId,
                    'txn_token' => substr($txnToken, 0, 8) . '...',
                ]);
            }

            return [
                'success'           => $isSuccess,
                'txnToken'          => $txnToken,
                'orderId'           => $orderId,
                'amount'            => $formattedAmount,
                'currency'          => 'INR',
                'mid'               => $this->mid,
                'callbackUrl'       => $resolvedCallbackUrl,
                'resultStatus'      => $status,
                'resultCode'        => $code,
                'resultMsg'         => $displayMessage,
                'originalResultMsg' => $message,
                'resultInfo'        => $resultInfo,
                'checkoutJsUrl'     => $this->getCheckoutJsUrl(),
                'environment'       => $this->environment,
                'head'              => $head,
                'raw'               => $responseData,
            ];

            $durationMs = (int) round((microtime(true) - $startTime) * 1000);
            PaymentLogger::logInitiate('paytm', $orderId, (float)$amount, $paytmParams, $result, $durationMs);

            return $result;
        } catch (\Throwable $e) {
            Log::error('Paytm Initiate Transaction API request failed with exception', [
                'order_id'  => $orderId,
                'exception' => $e->getMessage(),
            ]);

            $errResult = [
                'success'      => false,
                'resultStatus' => 'F',
                'resultCode'   => 'EXCEPTION',
                'resultMsg'    => 'Communication error with Paytm Payment Gateway: ' . $e->getMessage(),
                'orderId'      => $orderId,
                'amount'       => $formattedAmount,
                'raw'          => null,
            ];

            $durationMs = isset($startTime) ? (int) round((microtime(true) - $startTime) * 1000) : null;
            PaymentLogger::logInitiate('paytm', $orderId, (float)$amount, $paytmParams ?? [], $errResult, $durationMs);

            return $errResult;
        }
    }

    /**
     * Verify Callback Checksum Signature from Paytm
     *
     * @param array $callbackData
     * @return bool
     */
    public function verifyCallback(array $callbackData): bool
    {
        $checksum = $callbackData['CHECKSUMHASH'] ?? null;
        if (empty($checksum)) {
            return false;
        }

        return PaytmChecksum::verifySignature($callbackData, $this->merchantKey, $checksum);
    }

    /**
     * Query Transaction Status (POST /v3/order/status S2S API).
     * Fetches the final transaction status corresponding to requested orderId.
     *
     * @param string $orderId
     * @return array Structured response with normalized fields and raw data
     */
    public function getTransactionStatus(string $orderId): array
    {
        $paytmParams = [];
        $paytmParams['body'] = [
            'mid'     => $this->mid,
            'orderId' => $orderId,
        ];

        $bodyJson = json_encode($paytmParams['body'], JSON_UNESCAPED_SLASHES);
        $signature = PaytmChecksum::generateSignature($bodyJson, $this->merchantKey);

        $paytmParams['head'] = [
            'signature' => $signature,
        ];

        $postData = json_encode($paytmParams, JSON_UNESCAPED_SLASHES);
        $url = "{$this->getBaseUrl()}/v3/order/status";

        Log::info('Requesting Paytm Transaction Status API', [
            'order_id' => $orderId,
            'url'      => $url,
            'mid'      => $this->mid,
        ]);

        $startTime = microtime(true);

        try {
            $httpClient = Http::withHeaders(['Content-Type' => 'application/json'])
                ->timeout(15);

            if (!app()->environment('production') || config('services.paytm.ssl_verify') === false) {
                $httpClient = $httpClient->withoutVerifying();
            }

            $response = $httpClient->withBody($postData, 'application/json')->post($url);
            $responseData = $response->json();

            if (!is_array($responseData) || empty($responseData)) {
                Log::warning('Empty or invalid response from Paytm Transaction Status API', [
                    'order_id' => $orderId,
                    'status'   => $response->status(),
                    'body'     => $response->body(),
                ]);

                return [
                    'success'        => false,
                    'isPending'      => false,
                    'isFailed'       => true,
                    'resultStatus'   => 'UNKNOWN',
                    'resultCode'     => 'ERR_NO_RESPONSE',
                    'resultMsg'      => 'No valid JSON response from Paytm server',
                    'orderId'        => $orderId,
                    'txnAmount'      => null,
                    'paymentMode'    => null,
                    'paymentMethod'  => 'Paytm',
                    'bankName'       => null,
                    'bankTxnId'      => null,
                    'txnId'          => null,
                    'gatewayName'    => null,
                    'txnDate'        => null,
                    'signatureValid' => false,
                    'body'           => [],
                    'head'           => [],
                    'raw'            => [],
                ];
            }

            $head       = $responseData['head'] ?? [];
            $body       = $responseData['body'] ?? [];
            $resultInfo = $body['resultInfo'] ?? [];

            $resultStatus = $resultInfo['resultStatus'] ?? ($body['status'] ?? 'PENDING');
            $resultCode   = (string) ($resultInfo['resultCode'] ?? '');
            $resultMsg    = (string) ($resultInfo['resultMsg'] ?? '');

            $txnId          = $body['txnId'] ?? null;
            $bankTxnId      = $body['bankTxnId'] ?? null;
            $resOrderId     = $body['orderId'] ?? $orderId;
            $txnAmount      = $body['txnAmount'] ?? null;
            $rawPaymentMode = strtoupper(trim((string) ($body['paymentMode'] ?? '')));
            $bankName       = $body['bankName'] ?? null;
            $gatewayName    = $body['gatewayName'] ?? null;
            $txnDate        = $body['txnDate'] ?? null;
            $authRefId      = $body['authRefId'] ?? null;

            // Optional response signature verification
            $signatureValid = null;
            if (!empty($head['signature']) && !empty($body)) {
                $signatureValid = PaytmChecksum::verifySignature(
                    json_encode($body, JSON_UNESCAPED_SLASHES),
                    $this->merchantKey,
                    $head['signature']
                );
            }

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

            $isSuccess = ($resultStatus === 'TXN_SUCCESS' && $resultCode === '01');
            $isPending = in_array($resultStatus, ['PENDING', 'TXN_PENDING'], true);
            $isFailed  = in_array($resultStatus, ['TXN_FAILURE', 'FAILURE', 'NO_RECORD_FOUND'], true);

            Log::info('Paytm Transaction Status API response processed', [
                'order_id'      => $orderId,
                'result_status' => $resultStatus,
                'result_code'   => $resultCode,
                'is_success'    => $isSuccess,
                'payment_mode'  => $rawPaymentMode,
                'bank_name'     => $bankName,
            ]);

            return [
                'success'        => $isSuccess,
                'isPending'      => $isPending,
                'isFailed'       => $isFailed,
                'resultStatus'   => $resultStatus,
                'resultCode'     => $resultCode,
                'resultMsg'      => $resultMsg,
                'txnId'          => $txnId,
                'bankTxnId'      => $bankTxnId,
                'orderId'        => $resOrderId,
                'txnAmount'      => $txnAmount,
                'paymentMode'    => $rawPaymentMode,
                'paymentMethod'  => $paymentMethod,
                'bankName'       => $bankName,
                'gatewayName'    => $gatewayName,
                'txnDate'        => $txnDate,
                'authRefId'      => $authRefId,
                'signatureValid' => $signatureValid,
                'body'           => $body,
                'head'           => $head,
                'raw'            => $responseData,
            ];

            $durationMs = (int) round((microtime(true) - $startTime) * 1000);
            PaymentLogger::logStatusQuery('paytm', $orderId, $paytmParams, $result, $durationMs);

            return $result;
        } catch (\Throwable $e) {
            Log::error('Paytm getTransactionStatus exception: ' . $e->getMessage(), [
                'order_id'  => $orderId,
                'exception' => $e->getMessage(),
            ]);

            $errResult = [
                'success'        => false,
                'isPending'      => false,
                'isFailed'       => true,
                'resultStatus'   => 'EXCEPTION',
                'resultCode'     => 'ERR_EXCEPTION',
                'resultMsg'      => 'Communication error checking transaction status: ' . $e->getMessage(),
                'orderId'        => $orderId,
                'txnAmount'      => null,
                'paymentMode'    => null,
                'paymentMethod'  => 'Paytm',
                'bankName'       => null,
                'bankTxnId'      => null,
                'txnId'          => null,
                'gatewayName'    => null,
                'txnDate'        => null,
                'signatureValid' => false,
                'body'           => [],
                'head'           => [],
                'raw'            => [],
            ];

            $durationMs = isset($startTime) ? (int) round((microtime(true) - $startTime) * 1000) : null;
            PaymentLogger::logStatusQuery('paytm', $orderId, $paytmParams ?? [], $errResult, $durationMs);

            return $errResult;
        }
    }

    /**
     * Verify Transaction with Status API and optional Amount Check.
     *
     * @param string $orderId
     * @param float|null $expectedAmount
     * @return array
     */
    public function verifyTransaction(string $orderId, ?float $expectedAmount = null): array
    {
        $status = $this->getTransactionStatus($orderId);

        if (empty($status) || empty($status['raw'])) {
            return [
                'verified' => false,
                'message'  => 'Unable to connect to Paytm Transaction Status API.',
                'data'     => $status,
            ];
        }

        if (!$status['success']) {
            return [
                'verified' => false,
                'message'  => $status['resultMsg'] ?: 'Transaction was not successful on Paytm (Status: ' . $status['resultStatus'] . ')',
                'data'     => $status,
            ];
        }

        if ($expectedAmount !== null && !empty($status['txnAmount'])) {
            $paidAmount = (float) $status['txnAmount'];
            if (abs($paidAmount - $expectedAmount) > 0.01) {
                return [
                    'verified' => false,
                    'message'  => "Transaction amount mismatch: expected {$expectedAmount}, received {$paidAmount}.",
                    'data'     => $status,
                ];
            }
        }

        return [
            'verified' => true,
            'message'  => 'Transaction verified successfully via Paytm Transaction Status API.',
            'data'     => $status,
        ];
    }

    public function getMid(): string
    {
        return $this->mid;
    }

    public function getMerchantKey(): string
    {
        return $this->merchantKey;
    }

    public function getWebsite(): string
    {
        return $this->website;
    }

    public function getEnvironment(): string
    {
        return $this->environment;
    }
}

