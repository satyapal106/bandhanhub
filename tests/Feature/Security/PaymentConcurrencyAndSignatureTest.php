<?php

namespace Tests\Feature\Security;

use Tests\TestCase;
use App\Models\User;
use App\Models\Subscription;
use App\Models\SubscriptionPayment;
use App\Models\WebhookEvent;
use App\Services\PaymentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;

class PaymentConcurrencyAndSignatureTest extends TestCase
{
    use RefreshDatabase;

    public function test_payment_signature_verification_rejects_tampered_data()
    {
        Config::set('services.razorpay.secret', 'secret_key_12345');
        /** @var PaymentService $service */
        $service = app(PaymentService::class);

        $orderId = 'order_ABC123';
        $paymentId = 'pay_XYZ789';
        $validSignature = hash_hmac('sha256', $orderId . '|' . $paymentId, 'secret_key_12345');

        $this->assertTrue($service->verifyPaymentSignature($orderId, $paymentId, $validSignature));
        $this->assertFalse($service->verifyPaymentSignature($orderId, $paymentId, 'tampered_invalid_sig'));
    }

    public function test_process_checkout_success_rejects_unknown_order_id()
    {
        Config::set('services.razorpay.secret', 'secret_key_12345');
        $user = User::factory()->create();
        /** @var PaymentService $service */
        $service = app(PaymentService::class);

        $orderId = 'order_UNKNOWN_999';
        $paymentId = 'pay_UNKNOWN_999';
        $signature = hash_hmac('sha256', $orderId . '|' . $paymentId, 'secret_key_12345');

        $result = $service->processCheckoutSuccess($user, null, $paymentId, $orderId, $signature);

        $this->assertFalse($result['success']);
        $this->assertStringContainsString('not found', strtolower($result['message']));
    }

    public function test_amount_paise_mismatch_flags_reconciliation_failed()
    {
        Config::set('services.razorpay.webhook_secret', 'wh_secret_999');
        $user = User::factory()->create();
        $sub = Subscription::create([
            'user_id'          => $user->id,
            'plan'             => 'gold',
            'amount'           => 999.00,
            'amount_paise'     => 99900,
            'currency'         => 'INR',
            'gateway_order_id' => 'order_TAMPER_001',
            'status'           => 'pending',
            'payment_status'   => 'pending',
        ]);

        /** @var PaymentService $service */
        $service = app(PaymentService::class);

        // Webhook payload claiming payment of 1000 paise ($10) instead of 99900 paise ($999)
        $payload = [
            'event_id' => 'evt_TAMPER_001',
            'event'    => 'payment.captured',
            'payload'  => [
                'payment' => [
                    'entity' => [
                        'id'       => 'pay_TAMPER_001',
                        'order_id' => 'order_TAMPER_001',
                        'amount'   => 1000, // Amount mismatch!
                        'currency' => 'INR',
                        'status'   => 'captured',
                    ]
                ]
            ]
        ];

        $rawBody = json_encode($payload);
        $signature = hash_hmac('sha256', $rawBody, 'wh_secret_999');

        $this->assertEquals('order_TAMPER_001', $sub->gateway_order_id);

        $result = $service->processWebhookPayload($payload, $rawBody, $signature);

        $this->assertFalse($result['success']);
        $this->assertEquals('cancelled', $sub->fresh()->status);
        $this->assertEquals('failed', $sub->fresh()->payment_status);
    }
}
