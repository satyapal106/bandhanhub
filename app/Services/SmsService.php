<?php

namespace App\Services;

use App\Models\SmsLog;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class SmsService
{
    protected string $gatewayUrl;
    protected string $username;
    protected string $password;
    protected string $senderId;
    protected string $unicode;
    protected string $dltContentId;
    protected bool $enabled;

    public function __construct()
    {
        $this->enabled      = (bool) config('sms.enabled', true);
        $this->gatewayUrl   = (string) config('sms.url', 'https://pgapi.smartping.ai/fe/api/v1/send');
        $this->username     = (string) config('sms.username', '');
        $this->password     = (string) config('sms.password', '');
        $this->senderId     = (string) config('sms.sender_id', 'BNDHUB');
        $this->unicode      = (string) config('sms.unicode', 'false');
        $this->dltContentId = (string) config('sms.dlt_content_id', '');
    }

    /**
     * Send OTP SMS to recipient.
     *
     * @param string $phone
     * @param string $otp
     * @param string|null $dltContentId Custom DLT Content ID if different
     * @return array
     */
    public function sendOtp(string $phone, string $otp, ?string $dltContentId = null): array
    {
        // Must match DLT-registered template 1777179066233942075 verbatim or carrier scrubbing drops the SMS
        $message = "Your BandhanHub login OTP is {$otp}. Valid for 10 minutes. Do not share this OTP. Login at https://bandhanhub.in/ - BNDHUB";
        return $this->sendSms($phone, $message, $dltContentId, true);
    }

    /**
     * Redact sensitive OTP codes before persisting SMS logs or writing application logs.
     */
    protected function redactOtpText(string $text): string
    {
        return (string) preg_replace('/\b\d{4,8}\b/', '******', $text);
    }

    /**
     * Send Single SMS via Gateway HTTP API.
     *
     * @param string $to
     * @param string $text
     * @param string|null $dltContentId
     * @param bool $containsSensitiveOtp
     * @return array
     */
    public function sendSms(string $to, string $text, ?string $dltContentId = null, bool $containsSensitiveOtp = false): array
    {
        $recipient = $this->formatMsisdn($to);
        $contentId = $dltContentId ?? $this->dltContentId;
        $safeLogText = $containsSensitiveOtp ? $this->redactOtpText($text) : $text;

        // Log record initial entry (never store plaintext OTP in sms_logs)
        $smsLog = SmsLog::create([
            'recipient'      => $recipient,
            'sender'         => $this->senderId,
            'message'        => $safeLogText,
            'dlt_content_id' => $contentId,
            'status'         => 'PENDING',
        ]);

        if (!$this->enabled) {
            Log::info("SMS Gateway is disabled in config. Message to {$recipient} logged only.", [
                'text' => $safeLogText,
            ]);

            $smsLog->update([
                'status'      => 'SIMULATED',
                'description' => 'SMS Gateway disabled (simulated mode)',
            ]);

            return [
                'success'       => true,
                'statusCode'    => 200,
                'transactionId' => $smsLog->id,
                'description'   => 'Message simulated (gateway disabled)',
            ];
        }

        try {
            $params = [
                'username'     => $this->username,
                'password'     => $this->password,
                'unicode'      => filter_var($this->unicode, FILTER_VALIDATE_BOOLEAN) ? 'true' : 'false',
                'from'         => $this->senderId,
                'to'           => $recipient,
                'text'         => $text,
                'dltContentId' => $contentId,
            ];

            // Execute GET Request
            $response = Http::withoutVerifying()->timeout(10)->get($this->gatewayUrl, $params);
            $responseData = $response->json() ?? [];

            Log::info("SMS API Response for {$recipient}:", [
                'status_code' => $response->status(),
                'data'        => $responseData,
            ]);

            $statusCode    = $responseData['statusCode'] ?? $response->status();
            $state         = $responseData['state'] ?? 'FAILED';
            $description   = $responseData['description'] ?? $this->resolveErrorDescription($statusCode);
            $transactionId = (string) ($responseData['transactionId'] ?? '');
            $pdu           = (int) ($responseData['pdu'] ?? 1);

            $isSuccess = ((int)$statusCode === 200 && ($state === 'SUBMIT_ACCEPTED' || $response->successful()));

            $smsLog->update([
                'transaction_id' => $transactionId ?: null,
                'status_code'    => (int) $statusCode,
                'status'         => $isSuccess ? 'SUBMIT_ACCEPTED' : 'FAILED',
                'description'    => $description,
                'pdu'            => $pdu,
                'raw_response'   => $responseData,
            ]);

            return [
                'success'       => $isSuccess,
                'statusCode'    => (int) $statusCode,
                'transactionId' => $transactionId,
                'description'   => $description,
                'state'         => $state,
                'pdu'           => $pdu,
            ];

        } catch (Throwable $e) {
            Log::error("SMS Gateway Exception for {$recipient}: " . $e->getMessage(), [
                'exception' => $e,
            ]);

            $smsLog->update([
                'status'      => 'FAILED',
                'description' => 'Gateway Connection Error: ' . $e->getMessage(),
            ]);

            return [
                'success'     => false,
                'statusCode'  => 500,
                'description' => 'Failed to connect to SMS Gateway: ' . $e->getMessage(),
            ];
        }
    }

    /**
     * Send Multiple Recipients SMS (Up to 100 msisdn).
     *
     * @param array $recipients
     * @param string $text
     * @param string|null $dltContentId
     * @return array
     */
    public function sendMultiSms(array $recipients, string $text, ?string $dltContentId = null): array
    {
        $formatted = array_map(fn($r) => $this->formatMsisdn($r), array_slice($recipients, 0, 100));
        $toParam   = implode(',', $formatted);
        $contentId = $dltContentId ?? $this->dltContentId;

        // Parse gateway multiSend URL
        $baseUrl  = preg_replace('/\/send$/', '/multiSend', $this->gatewayUrl);

        try {
            $params = [
                'username'     => $this->username,
                'password'     => $this->password,
                'unicode'      => $this->unicode,
                'from'         => $this->senderId,
                'to'           => $toParam,
                'text'         => $text,
                'dltContentId' => $contentId,
            ];

            $response = Http::timeout(15)->get($baseUrl, $params);
            $responseData = $response->json() ?? [];

            return [
                'success'    => $response->successful(),
                'statusCode' => $responseData['statusCode'] ?? $response->status(),
                'response'   => $responseData,
            ];
        } catch (Throwable $e) {
            return [
                'success'     => false,
                'statusCode'  => 500,
                'description' => $e->getMessage(),
            ];
        }
    }

    /**
     * Format phone number to clean 10 or 12 digit MSISDN.
     */
    protected function formatMsisdn(string $phone): string
    {
        $clean = preg_replace('/[^0-9]/', '', $phone);
        // If 10 digits, convert to 91XXXXXXXXXX or keep as is according to gateway requirement
        if (strlen($clean) === 10) {
            return '91' . $clean;
        }
        return $clean;
    }

    /**
     * Resolve status description for API error codes.
     */
    protected function resolveErrorDescription(int $code): string
    {
        return match ($code) {
            200  => 'Message accepted successfully',
            2051 => 'Sender ID does not exist',
            2070 => 'Authentication failure (Invalid Username/Password/Account expired)',
            2054 => 'Invalid Msisdn',
            6001 => 'Insufficient Balance! Zero Credit',
            7001 => 'DLT_Content_ID not found',
            default => 'Unknown SMS Gateway Error',
        };
    }
}
