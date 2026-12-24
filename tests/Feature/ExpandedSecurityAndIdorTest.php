<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\Profile;
use App\Models\Subscription;
use App\Services\PaymentService;
use Illuminate\Foundation\Testing\RefreshDatabase;

class ExpandedSecurityAndIdorTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_cannot_access_unauthorized_private_contact_details()
    {
        $userA = User::factory()->create(['role' => 'user', 'gender' => 'male']);
        $userB = User::factory()->create([
            'role' => 'user',
            'gender' => 'female',
            'contact_visibility' => 'accepted_interest',
        ]);
        $userB->profile()->create();

        $this->actingAs($userA);

        // Policy viewContactDetails check
        $canViewContact = $userA->can('viewContactDetails', $userB);
        $this->assertFalse($canViewContact);
    }

    public function test_razorpay_signature_verification_validates_correctly()
    {
        config(['services.razorpay.secret' => 'test_secret_key_12345']);

        /** @var PaymentService $service */
        $service = app(PaymentService::class);

        $orderId   = 'order_123456';
        $paymentId = 'pay_789012';
        $validSignature = hash_hmac('sha256', $orderId . '|' . $paymentId, 'test_secret_key_12345');

        $isValid = $service->verifyPaymentSignature($orderId, $paymentId, $validSignature);
        $this->assertTrue($isValid);

        $isInvalid = $service->verifyPaymentSignature($orderId, $paymentId, 'invalid_signature_hash');
        $this->assertFalse($isInvalid);
    }

    public function test_duplicate_webhook_replay_is_ignored_idempotently()
    {
        config([
            'services.razorpay.secret' => 'test_secret',
            'services.razorpay.webhook_secret' => 'test_secret',
        ]);

        /** @var PaymentService $service */
        $service = app(PaymentService::class);

        $user = User::factory()->create(['role' => 'user']);
        $subscription = Subscription::create([
            'user_id'          => $user->id,
            'plan'             => 'gold',
            'amount'           => 999,
            'status'           => 'pending',
            'gateway_order_id' => 'order_test_999',
        ]);

        $payload = [
            'event'    => 'payment.captured',
            'event_id' => 'evt_test_unique_123',
            'payload'  => [
                'payment' => [
                    'entity' => [
                        'id'       => 'pay_test_999',
                        'order_id' => 'order_test_999',
                        'amount'   => 99900,
                        'status'   => 'captured',
                    ]
                ]
            ]
        ];

        $rawBody = json_encode($payload);
        $signature = hash_hmac('sha256', $rawBody, 'test_secret');

        // First delivery
        $res1 = $service->processWebhookPayload($payload, $rawBody, $signature);
        $this->assertTrue($res1['success']);

        // Duplicate replay
        $res2 = $service->processWebhookPayload($payload, $rawBody, $signature);
        $this->assertTrue($res2['success']);
        $this->assertStringContainsString('already', strtolower($res2['message']));
    }
}
