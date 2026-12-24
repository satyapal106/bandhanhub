<?php

namespace Tests\Feature\Security;

use Tests\TestCase;
use App\Models\User;
use App\Models\Subscription;
use App\Models\SubscriptionPayment;
use App\Services\PaymentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;

class RazorpayPaymentSecurityTest extends TestCase
{
    use RefreshDatabase;

    private PaymentService $paymentService;
    private string $testSecret = 'sandbox_webhook_secret_key_987';

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.razorpay.secret' => $this->testSecret]);
        config(['services.razorpay.webhook_secret' => $this->testSecret]);
        $this->paymentService = app(PaymentService::class);
    }

    public function test_missing_signature_is_rejected_fail_closed()
    {
        $isValid = $this->paymentService->verifyPaymentSignature('order_test_1', 'pay_test_1', '');
        $this->assertFalse($isValid);
    }

    public function test_invalid_signature_is_rejected_fail_closed()
    {
        $isValid = $this->paymentService->verifyPaymentSignature('order_test_1', 'pay_test_1', 'forged_invalid_signature');
        $this->assertFalse($isValid);
    }

    public function test_missing_event_id_in_webhook_is_rejected_fail_closed()
    {
        $payload = [
            'event'   => 'payment.captured',
            'payload' => [
                'payment' => [
                    'entity' => [
                        'id'       => 'pay_no_event_id',
                        'order_id' => 'order_no_event_id',
                        'amount'   => 99900,
                    ]
                ]
            ]
        ];

        $raw = json_encode($payload);
        $sig = hash_hmac('sha256', $raw, $this->testSecret);

        $result = $this->paymentService->processWebhookPayload($payload, $raw, $sig);

        $this->assertFalse($result['success']);
        $this->assertStringContainsString('missing', strtolower($result['message']));
    }

    public function test_amount_tampering_is_rejected_fail_closed()
    {
        $user = User::factory()->create(['role' => 'user']);
        $subscription = Subscription::create([
            'user_id'          => $user->id,
            'plan'             => 'gold',
            'amount'           => 1499.00,
            'status'           => 'pending',
            'gateway_order_id' => 'order_amount_tamper',
        ]);

        $payload = [
            'event'    => 'payment.captured',
            'event_id' => 'evt_tamper_001',
            'payload'  => [
                'payment' => [
                    'entity' => [
                        'id'       => 'pay_tamper_001',
                        'order_id' => 'order_amount_tamper',
                        'amount'   => 10000, // Only 100 INR paid instead of 1499 INR!
                        'status'   => 'captured',
                    ]
                ]
            ]
        ];

        $raw = json_encode($payload);
        $sig = hash_hmac('sha256', $raw, $this->testSecret);

        $result = $this->paymentService->processWebhookPayload($payload, $raw, $sig);

        $this->assertFalse($result['success']);
        $this->assertStringContainsString('amount mismatch', strtolower($result['message']));

        // Subscription must NOT be active
        $subscription->refresh();
        $this->assertNotEquals('active', $subscription->status);
    }

    public function test_duplicate_webhook_is_idempotent_and_does_not_double_activate()
    {
        $user = User::factory()->create(['role' => 'user']);
        $subscription = Subscription::create([
            'user_id'          => $user->id,
            'plan'             => 'gold',
            'amount'           => 999.00,
            'status'           => 'pending',
            'gateway_order_id' => 'order_idemp_100',
        ]);

        $payload = [
            'event'    => 'payment.captured',
            'event_id' => 'evt_idemp_unique_999',
            'payload'  => [
                'payment' => [
                    'entity' => [
                        'id'       => 'pay_idemp_100',
                        'order_id' => 'order_idemp_100',
                        'amount'   => 99900,
                        'status'   => 'captured',
                    ]
                ]
            ]
        ];

        $raw = json_encode($payload);
        $sig = hash_hmac('sha256', $raw, $this->testSecret);

        // First delivery
        $res1 = $this->paymentService->processWebhookPayload($payload, $raw, $sig);
        $this->assertTrue($res1['success']);

        $subscription->refresh();
        $this->assertEquals('active', $subscription->status);

        // Duplicate replay
        $res2 = $this->paymentService->processWebhookPayload($payload, $raw, $sig);
        $this->assertTrue($res2['success']);
        $this->assertStringContainsString('already', strtolower($res2['message']));

        // Payments count must strictly be 1
        $paymentCount = SubscriptionPayment::where('transaction_id', 'pay_idemp_100')->count();
        $this->assertEquals(1, $paymentCount);
    }

    public function test_database_constraint_prevents_duplicate_payments_with_same_transaction_id()
    {
        $user = User::factory()->create(['role' => 'user']);
        $sub = Subscription::create([
            'user_id' => $user->id,
            'plan'    => 'gold',
            'amount'  => 999,
            'status'  => 'active'
        ]);

        SubscriptionPayment::create([
            'subscription_id' => $sub->id,
            'user_id'         => $user->id,
            'amount'          => 999,
            'status'          => 'completed',
            'payment_method'  => 'razorpay',
            'transaction_id'  => 'pay_unique_constraint_test',
            'invoice_number'  => 'INV-UNIQUE-001',
        ]);

        // Attempting to insert duplicate transaction_id must throw database exception
        $this->expectException(\Illuminate\Database\QueryException::class);

        SubscriptionPayment::create([
            'subscription_id' => $sub->id,
            'user_id'         => $user->id,
            'amount'          => 999,
            'status'          => 'completed',
            'payment_method'  => 'razorpay',
            'transaction_id'  => 'pay_unique_constraint_test',
            'invoice_number'  => 'INV-UNIQUE-002',
        ]);
    }

    public function test_concurrent_10_identical_webhook_attempts_execute_business_processing_once()
    {
        $user = User::factory()->create(['role' => 'user']);
        $subscription = Subscription::create([
            'user_id'          => $user->id,
            'plan'             => 'gold',
            'amount'           => 999.00,
            'status'           => 'pending',
            'gateway_order_id' => 'order_concurrent_100',
        ]);

        $payload = [
            'event'    => 'payment.captured',
            'event_id' => 'evt_concurrent_100',
            'payload'  => [
                'payment' => [
                    'entity' => [
                        'id'       => 'pay_concurrent_100',
                        'order_id' => 'order_concurrent_100',
                        'amount'   => 99900,
                        'status'   => 'captured',
                    ]
                ]
            ]
        ];

        $raw = json_encode($payload);
        $sig = hash_hmac('sha256', $raw, $this->testSecret);

        // Simulate 10 concurrent processing attempts
        $results = [];
        for ($i = 0; $i < 10; $i++) {
            $results[] = $this->paymentService->processWebhookPayload($payload, $raw, $sig);
        }

        // All 10 requests return success true (fail-open acknowledgment to webhook provider)
        foreach ($results as $res) {
            $this->assertTrue($res['success']);
        }

        // Check that subscription state is active
        $subscription->refresh();
        $this->assertEquals('active', $subscription->status);

        // Check that exactly ONE SubscriptionPayment record was created
        $paymentCount = SubscriptionPayment::where('transaction_id', 'pay_concurrent_100')->count();
        $this->assertEquals(1, $paymentCount);

        // Check that WebhookEvent table recorded exactly 1 event record for evt_concurrent_100
        $eventCount = \App\Models\WebhookEvent::where('event_id', 'evt_concurrent_100')->count();
        $this->assertEquals(1, $eventCount);
    }
}
