<?php

namespace Tests\Feature;

use App\Models\Plan;
use App\Models\Subscription;
use App\Models\User;
use App\Services\PaytmChecksum;
use App\Services\PaytmService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class PaymentGatewayApiTest extends TestCase
{
    use RefreshDatabase;

    private string $testMid = 'TEST_MID_12345';
    private string $testKey = 'TEST_SECRET_KEY_87654321';

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.paytm.mid'          => $this->testMid,
            'services.paytm.merchant_key' => $this->testKey,
            'services.paytm.website'      => 'WEBSTAGING',
            'services.paytm.environment'  => 'staging',
            'services.razorpay.key'       => 'rzp_test_mock123',
            'services.razorpay.secret'    => 'rzp_secret_mock456',
        ]);
    }

    public function test_get_available_payment_gateways_api()
    {
        $res = $this->getJson('/api/v1/payment/gateways');

        $res->assertStatus(200);
        $res->assertJsonStructure([
            'status',
            'message',
            'data' => [
                'currency',
                'currency_symbol',
                'default_gateway',
                'gateways' => [
                    'paytm' => [
                        'name',
                        'is_available',
                        'environment',
                        'mid',
                        'website',
                        'checkout_js_url',
                        'supported_modes',
                    ],
                    'razorpay' => [
                        'name',
                        'is_available',
                        'key_id',
                        'supported_modes',
                    ],
                ],
            ],
        ]);

        // Security check: Merchant secret keys are NEVER exposed
        $this->assertStringNotContainsString($this->testKey, $res->getContent());
        $this->assertStringNotContainsString('rzp_secret_mock456', $res->getContent());
    }

    public function test_get_membership_plans_api()
    {
        Plan::firstOrCreate(['slug' => 'test-gold'], [
            'name'          => 'Test Gold Membership',
            'monthly_price' => 499.00,
            'yearly_price'  => 3999.00,
            'is_active'     => true,
            'sort_order'    => 1,
            'features'      => ['view_contacts' => 50, 'chat' => true],
        ]);

        $res = $this->getJson('/api/v1/payment/plans');

        $res->assertStatus(200);
        $res->assertJsonPath('status', true);
        $this->assertNotEmpty($res->json('data.plans'));
    }

    public function test_initiate_paytm_payment_api()
    {
        \App\Models\SiteSetting::set('active_payment_gateway', 'paytm', 'payment');
        $user = User::factory()->create(['status' => 'active']);
        $plan = Plan::firstOrCreate(['slug' => 'test-silver'], [
            'name'          => 'Test Silver Plan',
            'monthly_price' => 299.00,
            'is_active'     => true,
        ]);

        Http::fake([
            'https://securestage.paytmpayments.com/theia/api/v1/initiateTransaction*' => Http::response([
                'head' => ['signature' => 'mock_sig'],
                'body' => [
                    'resultInfo' => ['resultStatus' => 'S', 'resultCode' => '0000', 'resultMsg' => 'Success'],
                    'txnToken'   => 'MOCK_TXN_TOKEN_998877',
                ],
            ], 200),
        ]);

        $res = $this->actingAs($user, 'sanctum')->postJson('/api/v1/payment/paytm/initiate', [
            'plan'          => 'test-silver',
            'billing_cycle' => 'monthly',
        ]);

        $res->assertStatus(200);
        $res->assertJson([
            'status' => true,
            'data'   => [
                'txnToken' => 'MOCK_TXN_TOKEN_998877',
                'amount'   => 299.00,
                'currency' => 'INR',
                'mid'      => $this->testMid,
            ],
        ]);

        $this->assertDatabaseHas('subscriptions', [
            'user_id'          => $user->id,
            'plan'             => 'test-silver',
            'amount'           => 299.00,
            'status'           => 'pending',
            'payment_gateway'  => 'paytm',
        ]);
    }

    public function test_check_paytm_order_status_api()
    {
        $user = User::factory()->create(['status' => 'active']);
        $orderId = 'PAYTM_STAT_TEST_001';

        Subscription::create([
            'user_id'          => $user->id,
            'plan'             => 'gold',
            'plan_name'        => 'Gold Plan',
            'amount'           => 499.00,
            'status'           => 'pending',
            'gateway_order_id' => $orderId,
            'payment_gateway'  => 'paytm',
        ]);

        Http::fake([
            'https://securestage.paytmpayments.com/v3/order/status*' => Http::response([
                'head' => ['signature' => 'mock_sig'],
                'body' => [
                    'resultInfo'  => ['resultStatus' => 'TXN_SUCCESS', 'resultCode' => '01', 'resultMsg' => 'Txn Success'],
                    'orderId'     => $orderId,
                    'txnId'       => 'PAYTM_TXN_998877',
                    'bankTxnId'   => 'BANK_REF_5544',
                    'txnAmount'   => '499.00',
                    'paymentMode' => 'UPI',
                    'bankName'    => 'State Bank of India',
                ],
            ], 200),
        ]);

        $res = $this->actingAs($user, 'sanctum')->postJson('/api/v1/payment/paytm/status', [
            'order_id' => $orderId,
        ]);

        $res->assertStatus(200);
        $res->assertJson([
            'status' => true,
            'data'   => [
                'order_id'     => $orderId,
                'status'       => 'TXN_SUCCESS',
                'is_success'   => true,
                'txn_id'       => 'PAYTM_TXN_998877',
                'amount'       => 499.00,
                'payment_mode' => 'UPI',
                'bank_name'    => 'State Bank of India',
            ],
        ]);
    }

    public function test_verify_paytm_payment_api_activates_subscription()
    {
        $user = User::factory()->create(['status' => 'active']);
        $orderId = 'PAYTM_VERIFY_TEST_002';

        $sub = Subscription::create([
            'user_id'          => $user->id,
            'plan'             => 'gold',
            'plan_name'        => 'Gold Plan',
            'amount'           => 499.00,
            'status'           => 'pending',
            'gateway_order_id' => $orderId,
            'payment_gateway'  => 'paytm',
        ]);

        Http::fake([
            'https://securestage.paytmpayments.com/v3/order/status*' => Http::response([
                'head' => ['signature' => 'mock_sig'],
                'body' => [
                    'resultInfo'  => ['resultStatus' => 'TXN_SUCCESS', 'resultCode' => '01', 'resultMsg' => 'Txn Success'],
                    'orderId'     => $orderId,
                    'txnId'       => 'PAYTM_TXN_ACT_001',
                    'bankTxnId'   => 'BANK_ACT_001',
                    'txnAmount'   => '499.00',
                    'paymentMode' => 'UPI',
                    'bankName'    => 'Axis Bank',
                ],
            ], 200),
        ]);

        $res = $this->actingAs($user, 'sanctum')->postJson('/api/v1/payment/paytm/verify', [
            'order_id' => $orderId,
            'txn_id'   => 'PAYTM_TXN_ACT_001',
        ]);

        $res->assertStatus(200);
        $res->assertJson([
            'status' => true,
            'data'   => [
                'is_premium' => true,
                'subscription' => [
                    'status'         => 'active',
                    'payment_status' => 'paid',
                ],
            ],
        ]);

        $sub->refresh();
        $this->assertEquals('active', $sub->status);
        $this->assertEquals('paid', $sub->payment_status);
        $this->assertEquals('PAYTM_TXN_ACT_001', $sub->gateway_payment_id);
    }

    public function test_universal_order_status_api()
    {
        $user = User::factory()->create(['status' => 'active']);
        $orderId = 'ORDER_UNIV_001';

        Subscription::create([
            'user_id'            => $user->id,
            'plan'               => 'platinum',
            'plan_name'          => 'Platinum VIP',
            'amount'             => 999.00,
            'status'             => 'active',
            'payment_status'     => 'paid',
            'payment_gateway'    => 'paytm',
            'payment_method'     => 'UPI',
            'gateway_order_id'   => $orderId,
            'gateway_payment_id' => 'TXN_UNIV_123',
            'starts_at'          => now(),
            'expires_at'         => now()->addYear(),
        ]);

        $res = $this->actingAs($user, 'sanctum')->getJson("/api/v1/payment/status/{$orderId}");

        $res->assertStatus(200);
        $res->assertJson([
            'status' => true,
            'data'   => [
                'order_id'       => $orderId,
                'status'         => 'active',
                'payment_status' => 'paid',
                'amount'         => 999.00,
                'plan_name'      => 'Platinum VIP',
                'payment_method' => 'UPI',
            ],
        ]);
    }

    public function test_user_payment_history_and_active_subscription_apis()
    {
        $user = User::factory()->create(['status' => 'active']);

        Subscription::create([
            'user_id'          => $user->id,
            'plan'             => 'gold',
            'plan_name'        => 'Gold Plan',
            'amount'           => 499.00,
            'status'           => 'active',
            'payment_status'   => 'paid',
            'payment_gateway'  => 'paytm',
            'gateway_order_id' => 'ORDER_HIST_001',
            'starts_at'        => now(),
            'expires_at'       => now()->addMonth(),
        ]);

        // 1. History
        $histRes = $this->actingAs($user, 'sanctum')->getJson('/api/v1/payment/history');
        $histRes->assertStatus(200);
        $histRes->assertJsonPath('status', true);
        $this->assertCount(1, $histRes->json('data.transactions'));
        $this->assertEquals('ORDER_HIST_001', $histRes->json('data.transactions.0.gateway_order_id'));

        // 2. Active subscription
        $activeRes = $this->actingAs($user, 'sanctum')->getJson('/api/v1/payment/active-subscription');
        $activeRes->assertStatus(200);
        $activeRes->assertJsonPath('data.is_premium', true);
        $this->assertEquals('Gold Plan', $activeRes->json('data.active_subscription.plan_name'));
    }

    public function test_razorpay_order_creation_api()
    {
        $user = User::factory()->create(['status' => 'active']);
        $plan = Plan::firstOrCreate(['slug' => 'test-diamond'], [
            'name'          => 'Test Diamond Plan',
            'monthly_price' => 799.00,
            'is_active'     => true,
        ]);

        Http::fake([
            'https://api.razorpay.com/v1/orders' => Http::response([
                'id'       => 'order_rzp_mock_123',
                'entity'   => 'order',
                'amount'   => 79900,
                'currency' => 'INR',
                'status'   => 'created',
            ], 200),
        ]);

        $res = $this->actingAs($user, 'sanctum')->postJson('/api/v1/payment/razorpay/order', [
            'plan'          => $plan->slug,
            'billing_cycle' => 'monthly',
        ]);

        $res->assertStatus(200);
        $res->assertJson([
            'status' => true,
            'data'   => [
                'gateway_order_id' => 'order_rzp_mock_123',
                'amount'           => 799.00,
                'amount_paise'     => 79900,
                'currency'         => 'INR',
            ],
        ]);

        $this->assertDatabaseHas('subscriptions', [
            'user_id'          => $user->id,
            'gateway_order_id' => 'order_rzp_mock_123',
            'payment_gateway'  => 'razorpay',
            'status'           => 'pending',
        ]);
    }

    public function test_razorpay_verify_api_activates_subscription_and_returns_receipt_fields()
    {
        $user = User::factory()->create(['status' => 'active']);
        $plan = Plan::firstOrCreate(['slug' => 'silver'], [
            'name'          => 'Silver',
            'monthly_price' => 1.00,
            'is_active'     => true,
        ]);

        $orderId   = 'order_rzp_verify_1';
        $paymentId = 'pay_rzp_verify_1';
        $signature = hash_hmac('sha256', $orderId . '|' . $paymentId, 'rzp_secret_mock456');

        $sub = Subscription::create([
            'user_id'          => $user->id,
            'plan_id'          => $plan->id,
            'plan_name'        => 'Silver',
            'plan'             => 'silver',
            'amount'           => 1.00,
            'amount_paise'     => 100,
            'currency'         => 'INR',
            'billing_cycle'    => 'monthly',
            'duration_days'    => 30,
            'status'           => 'pending',
            'payment_status'   => 'pending',
            'payment_gateway'  => 'razorpay',
            'gateway_order_id' => $orderId,
        ]);

        Http::fake([
            "https://api.razorpay.com/v1/payments/{$paymentId}" => Http::response([
                'id'       => $paymentId,
                'order_id' => $orderId,
                'amount'   => 100,
                'currency' => 'INR',
                'status'   => 'captured',
                'method'   => 'upi',
                'vpa'      => 'user@okicici',
            ], 200),
        ]);

        // Even if client sends plan_id instead of subscription_id, lookup falls back to gateway_order_id for this user
        $res = $this->actingAs($user, 'sanctum')->postJson('/api/v1/payment/razorpay/verify', [
            'subscription_id'     => $plan->id,
            'razorpay_order_id'   => $orderId,
            'razorpay_payment_id' => $paymentId,
            'razorpay_signature'  => $signature,
        ]);

        $res->assertStatus(200);
        $res->assertJsonPath('status', true);
        $res->assertJsonPath('data.is_premium', true);
        $res->assertJsonPath('data.razorpay_order_id', $orderId);
        $res->assertJsonPath('data.razorpay_payment_id', $paymentId);
        $res->assertJsonPath('data.method', 'UPI');
        $res->assertJsonPath('data.subscription.status', 'active');
        $this->assertNotEmpty($res->json('data.receipt_number'));

        $sub->refresh();
        $this->assertEquals('active', $sub->status);
        $this->assertEquals('paid', $sub->payment_status);
        $this->assertEquals($paymentId, $sub->gateway_payment_id);
    }

    public function test_razorpay_order_uses_manual_capture_and_captures_only_after_verification()
    {
        $user = User::factory()->create(['status' => 'active']);
        $plan = Plan::firstOrCreate(['slug' => 'silver-capture'], [
            'name'          => 'Silver Capture',
            'monthly_price' => 1.00,
            'is_active'     => true,
        ]);

        Http::fake([
            'https://api.razorpay.com/v1/orders' => Http::response([
                'id'       => 'order_manual_cap_1',
                'entity'   => 'order',
                'amount'   => 100,
                'currency' => 'INR',
                'status'   => 'created',
            ], 200),
            'https://api.razorpay.com/v1/payments/pay_manual_cap_1' => Http::response([
                'id'       => 'pay_manual_cap_1',
                'order_id' => 'order_manual_cap_1',
                'amount'   => 100,
                'currency' => 'INR',
                'status'   => 'authorized',
                'method'   => 'card',
            ], 200),
            'https://api.razorpay.com/v1/payments/pay_manual_cap_1/capture' => Http::response([
                'id'       => 'pay_manual_cap_1',
                'order_id' => 'order_manual_cap_1',
                'amount'   => 100,
                'currency' => 'INR',
                'status'   => 'captured',
                'method'   => 'card',
            ], 200),
        ]);

        $orderRes = $this->actingAs($user, 'sanctum')->postJson('/api/v1/payment/razorpay/order', [
            'plan'          => $plan->slug,
            'billing_cycle' => 'monthly',
        ]);
        $orderRes->assertStatus(200);

        Http::assertSent(function ($request) {
            return str_contains($request->url(), '/v1/orders')
                && ($request->data()['payment_capture'] ?? null) === 0;
        });

        $sig = hash_hmac('sha256', 'order_manual_cap_1|pay_manual_cap_1', 'rzp_secret_mock456');
        $verifyRes = $this->actingAs($user, 'sanctum')->postJson('/api/v1/payment/razorpay/verify', [
            'razorpay_order_id'   => 'order_manual_cap_1',
            'razorpay_payment_id' => 'pay_manual_cap_1',
            'razorpay_signature'  => $sig,
        ]);

        $verifyRes->assertStatus(200)->assertJsonPath('status', true);
        Http::assertSent(function ($request) {
            return str_contains($request->url(), '/v1/payments/pay_manual_cap_1/capture');
        });
    }

    public function test_razorpay_verify_rolls_back_db_transaction_if_capture_fails()
    {
        $user = User::factory()->create(['status' => 'active']);
        $plan = Plan::firstOrCreate(['slug' => 'silver-rollback'], [
            'name'          => 'Silver Rollback',
            'monthly_price' => 1.00,
            'is_active'     => true,
        ]);

        $sub = Subscription::create([
            'user_id'          => $user->id,
            'plan_id'          => $plan->id,
            'plan_name'        => 'Silver Rollback',
            'plan'             => 'silver-rollback',
            'amount'           => 1.00,
            'amount_paise'     => 100,
            'currency'         => 'INR',
            'billing_cycle'    => 'monthly',
            'duration_days'    => 30,
            'status'           => 'pending',
            'payment_status'   => 'pending',
            'payment_gateway'  => 'razorpay',
            'gateway_order_id' => 'order_rollback_1',
        ]);

        Http::fake([
            'https://api.razorpay.com/v1/payments/pay_rollback_1' => Http::response([
                'id'       => 'pay_rollback_1',
                'order_id' => 'order_rollback_1',
                'amount'   => 100,
                'currency' => 'INR',
                'status'   => 'authorized',
                'method'   => 'card',
            ], 200),
            'https://api.razorpay.com/v1/payments/pay_rollback_1/capture' => Http::response([
                'error' => ['description' => 'Gateway capture declined'],
            ], 400),
        ]);

        $sig = hash_hmac('sha256', 'order_rollback_1|pay_rollback_1', 'rzp_secret_mock456');
        $verifyRes = $this->actingAs($user, 'sanctum')->postJson('/api/v1/payment/razorpay/verify', [
            'subscription_id'     => $sub->id,
            'razorpay_order_id'   => 'order_rollback_1',
            'razorpay_payment_id' => 'pay_rollback_1',
            'razorpay_signature'  => $sig,
        ]);

        $verifyRes->assertStatus(400)->assertJsonPath('status', false);
        $sub->refresh();
        $this->assertNotEquals('active', $sub->status);
        $this->assertEquals('failed', $sub->payment_status);
        $this->assertDatabaseMissing('subscription_payments', ['transaction_id' => 'pay_rollback_1']);
    }
}
