<?php

namespace Tests\Feature;

use App\Models\Plan;
use App\Models\Subscription;
use App\Models\User;
use App\Services\PaytmChecksum;
use App\Services\PaytmService;
use App\Services\SubscriptionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class PaytmPaymentInitiateTest extends TestCase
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
        ]);
        \App\Models\SiteSetting::set('active_payment_gateway', 'paytm', 'payment');

        Http::fake([
            'https://securestage.paytmpayments.com/v3/order/status*' => function ($request) {
                $body = json_decode($request->body(), true)['body'] ?? [];
                $orderId = $body['orderId'] ?? 'DEFAULT_ORDER';
                return Http::response([
                    'head' => ['signature' => 'sig_mock'],
                    'body' => [
                        'resultInfo'  => ['resultStatus' => 'TXN_SUCCESS', 'resultCode' => '01', 'resultMsg' => 'Txn Success'],
                        'orderId'     => $orderId,
                        'txnId'       => 'PAYTM_TXN_MOCK',
                        'bankTxnId'   => 'BANK_TXN_77700',
                        'txnAmount'   => '499.00',
                        'paymentMode' => 'UPI',
                        'bankName'    => 'State Bank of India',
                    ],
                ], 200);
            },
        ]);
    }

    public function test_paytm_checksum_generation_and_verification()
    {
        $payload = json_encode([
            'requestType' => 'Payment',
            'mid'         => $this->testMid,
            'orderId'     => 'ORDER_TEST_001',
            'txnAmount'   => ['value' => '499.00', 'currency' => 'INR'],
        ], JSON_UNESCAPED_SLASHES);

        $signature = PaytmChecksum::generateSignature($payload, $this->testKey);
        $this->assertNotEmpty($signature);

        // Verification succeeds with matching data
        $isValid = PaytmChecksum::verifySignature($payload, $this->testKey, $signature);
        $this->assertTrue($isValid);

        // Verification fails with tampered data
        $isTampered = PaytmChecksum::verifySignature($payload . 'tampered', $this->testKey, $signature);
        $this->assertFalse($isTampered);

        // Verification fails with invalid checksum
        $isInvalid = PaytmChecksum::verifySignature($payload, $this->testKey, 'invalid_checksum_string');
        $this->assertFalse($isInvalid);
    }

    public function test_form_post_array_checksum_generation_and_verification()
    {
        $params = [
            'MID'     => $this->testMid,
            'ORDERID' => 'ORDER_FORM_002',
            'TXNAMOUNT' => '499.00',
        ];

        // Generate checksum for array (Form POST style)
        $checksum = PaytmChecksum::generateSignature($params, $this->testKey);
        $this->assertNotEmpty($checksum);

        // Verify array directly
        $isValid = PaytmChecksum::verifySignature($params, $this->testKey, $checksum);
        $this->assertTrue($isValid);

        // Verify array containing CHECKSUMHASH (like $_POST callback)
        $callbackParams = $params;
        $callbackParams['CHECKSUMHASH'] = $checksum;
        $this->assertTrue(PaytmChecksum::verifySignature($callbackParams, $this->testKey, $checksum));

        // Verify array containing paytmChecksum (alternate doc convention)
        $altCallbackParams = $params;
        $altCallbackParams['paytmChecksum'] = $checksum;
        $this->assertTrue(PaytmChecksum::verifySignature($altCallbackParams, $this->testKey, $checksum));

        // Tampered array value fails
        $tamperedParams = $params;
        $tamperedParams['TXNAMOUNT'] = '999.00';
        $this->assertFalse(PaytmChecksum::verifySignature($tamperedParams, $this->testKey, $checksum));
    }

    public function test_global_class_aliases_for_official_paytm_sdk()
    {
        // Standalone require test
        require_once base_path('PaytmChecksum.php');

        // Test root global class alias
        $this->assertTrue(class_exists('PaytmChecksum'));
        $sig1 = \PaytmChecksum::generateSignature('test_string', $this->testKey);
        $this->assertTrue(\PaytmChecksum::verifySignature('test_string', $this->testKey, $sig1));

        // Test library namespace alias
        $this->assertTrue(class_exists('paytm\checksum\PaytmChecksumLibrary'));
        $sig2 = \paytm\checksum\PaytmChecksumLibrary::generateSignature('test_string_2', $this->testKey);
        $this->assertTrue(\paytm\checksum\PaytmChecksumLibrary::verifySignature('test_string_2', $this->testKey, $sig2));
    }

    public function test_paytm_service_initiate_transaction_calls_api_and_returns_txntoken()
    {
        $orderId  = 'ORDER_TEST_12345';
        $amount   = 499.00;
        $custId   = 'CUST_001';
        $txnToken = 'test_txn_token_9876543210';

        // Mock Paytm PG response
        Http::fake([
            'https://securestage.paytmpayments.com/theia/api/v1/initiateTransaction*' => Http::response([
                'head' => [
                    'responseTimestamp' => '1730000000',
                    'version'           => 'v1',
                    'signature'         => 'response_sig_123',
                ],
                'body' => [
                    'resultInfo' => [
                        'resultStatus' => 'S',
                        'resultCode'   => '0000',
                        'resultMsg'    => 'Success',
                    ],
                    'txnToken'          => $txnToken,
                    'isPromoCodeValid'  => false,
                    'authenticated'     => false,
                ],
            ], 200),
        ]);

        /** @var PaytmService $service */
        $service = app(PaytmService::class);
        $result = $service->initiateTransaction($orderId, $amount, $custId, 'https://example.com/callback');

        $this->assertTrue($result['success']);
        $this->assertEquals($txnToken, $result['txnToken']);
        $this->assertEquals($orderId, $result['orderId']);
        $this->assertEquals('499.00', $result['amount']);
        $this->assertEquals('0000', $result['resultCode']);

        // Verify that Http call was made with JSON payload containing head.signature and body
        Http::assertSent(function ($request) use ($orderId) {
            $data = $request->data();
            return isset($data['head']['signature'])
                && isset($data['body'])
                && $data['body']['orderId'] === $orderId
                && $data['body']['txnAmount']['value'] === '499.00'
                && $data['body']['requestType'] === 'Payment';
        });
    }

    public function test_paytm_service_handles_paytm_failure_response()
    {
        Http::fake([
            'https://securestage.paytmpayments.com/theia/api/v1/initiateTransaction*' => Http::response([
                'body' => [
                    'resultInfo' => [
                        'resultStatus' => 'F',
                        'resultCode'   => '2005',
                        'resultMsg'    => 'Checksum provided is invalid',
                    ],
                    'txnToken' => null,
                ],
            ], 200),
        ]);

        /** @var PaytmService $service */
        $service = app(PaytmService::class);
        $result = $service->initiateTransaction('ORDER_FAIL_1', 100.0, 'CUST_001');

        $this->assertFalse($result['success']);
        $this->assertNull($result['txnToken']);
        $this->assertEquals('2005', $result['resultCode']);
        $this->assertEquals('Checksum provided is invalid', $result['originalResultMsg']);
        $this->assertStringContainsString('Paytm Checksum invalid', $result['resultMsg']);
    }

    public function test_web_initiate_paytm_creates_subscription_and_calls_api()
    {
        $user = User::factory()->create(['status' => 'active']);
        $plan = Plan::firstOrCreate(
            ['slug' => 'gold'],
            [
                'name'          => 'Gold Membership',
                'monthly_price' => 499.00,
                'yearly_price'  => 3999.00,
                'is_active'     => true,
                'features'      => ['contact_requests' => 30],
            ]
        );
        $plan->update([
            'monthly_price' => 499.00,
            'yearly_price'  => 3999.00,
            'is_active'     => true,
        ]);

        $txnToken = 'token_abc123xyz';

        Http::fake([
            'https://securestage.paytmpayments.com/theia/api/v1/initiateTransaction*' => Http::response([
                'body' => [
                    'resultInfo' => [
                        'resultStatus' => 'S',
                        'resultCode'   => '0000',
                        'resultMsg'    => 'Success',
                    ],
                    'txnToken' => $txnToken,
                ],
            ], 200),
        ]);

        $response = $this->actingAs($user)
            ->postJson(route('subscription.paytm.initiate'), [
                'plan'          => 'gold',
                'billing_cycle' => 'monthly',
            ]);

        $response->assertStatus(200);
        $response->assertJson([
            'status'  => true,
            'message' => 'Paytm transaction initiated successfully.',
            'data'    => [
                'txnToken' => $txnToken,
                'amount'   => 499.00,
                'currency' => 'INR',
                'plan'     => [
                    'slug' => 'gold',
                ],
            ],
        ]);

        $this->assertDatabaseHas('subscriptions', [
            'user_id'         => $user->id,
            'plan_id'         => $plan->id,
            'payment_gateway' => 'paytm',
            'status'          => 'pending',
            'amount'          => 499.00,
            'amount_paise'    => 49900,
        ]);
    }

    public function test_api_v1_initiate_paytm_for_plan()
    {
        $user = User::factory()->create(['status' => 'active']);
        $plan = Plan::firstOrCreate(
            ['slug' => 'platinum'],
            [
                'name'          => 'Platinum VIP',
                'monthly_price' => 999.00,
                'yearly_price'  => 7499.00,
                'is_active'     => true,
                'features'      => ['contact_requests' => -1],
            ]
        );
        $plan->update([
            'monthly_price' => 999.00,
            'yearly_price'  => 7499.00,
            'is_active'     => true,
        ]);

        $txnToken = 'api_txn_token_777';

        Http::fake([
            'https://securestage.paytmpayments.com/theia/api/v1/initiateTransaction*' => Http::response([
                'body' => [
                    'resultInfo' => [
                        'resultStatus' => 'S',
                        'resultCode'   => '0000',
                        'resultMsg'    => 'Success',
                    ],
                    'txnToken' => $txnToken,
                ],
            ], 200),
        ]);

        $response = $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/subscriptions/paytm/initiate', [
                'plan'          => 'platinum',
                'billing_cycle' => 'yearly',
            ]);

        $response->assertStatus(200);
        $response->assertJson([
            'status'  => true,
            'message' => 'Paytm transaction initiated successfully.',
            'data'    => [
                'txnToken'     => $txnToken,
                'amount'       => 7499.00,
                'amount_paise' => 749900,
                'currency'     => 'INR',
                'mid'          => $this->testMid,
            ],
        ]);

        // Also test alias route /api/v1/plans/paytm/initiate
        $response2 = $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/plans/paytm/initiate', [
                'plan'          => 'platinum',
                'billing_cycle' => 'monthly',
            ]);

        $response2->assertStatus(200);
        $response2->assertJson([
            'status' => true,
            'data'   => [
                'amount' => 999.00,
            ],
        ]);
    }

    public function test_paytm_callback_success_activates_subscription()
    {
        $user = User::factory()->create(['status' => 'active']);
        $plan = Plan::firstOrCreate(
            ['slug' => 'gold'],
            [
                'name'          => 'Gold Membership',
                'monthly_price' => 499.00,
                'is_active'     => true,
            ]
        );
        $plan->update([
            'monthly_price' => 499.00,
            'is_active'     => true,
        ]);

        $orderId = 'PAYTM_SUB_TEST_888';
        $sub = Subscription::create([
            'user_id'          => $user->id,
            'plan_id'          => $plan->id,
            'plan'             => 'gold',
            'amount'           => 499.00,
            'amount_paise'     => 49900,
            'currency'         => 'INR',
            'billing_cycle'    => 'monthly',
            'duration_days'    => 30,
            'status'           => 'pending',
            'payment_status'   => 'pending',
            'payment_gateway'  => 'paytm',
            'gateway_order_id' => $orderId,
        ]);

        $callbackData = [
            'MID'         => $this->testMid,
            'ORDERID'     => $orderId,
            'TXNAMOUNT'   => '499.00',
            'CURRENCY'    => 'INR',
            'TXNID'       => 'PAYTM_TXN_99999',
            'STATUS'      => 'TXN_SUCCESS',
            'RESPCODE'    => '01',
            'RESPMSG'     => 'Txn Success',
            'PAYMENTMODE' => 'UPI',
        ];

        // Generate authentic signature for the callback parameters
        $checksum = PaytmChecksum::generateSignature($callbackData, $this->testKey);
        $callbackData['CHECKSUMHASH'] = $checksum;

        $response = $this->post(route('subscription.paytm.callback'), $callbackData);

        $response->assertRedirect(route('subscription.success', [
            'order_id'        => $orderId,
            'subscription_id' => $sub->id,
        ]));
        $response->assertSessionHas('success');

        $sub->refresh();
        $this->assertEquals('active', $sub->status);
        $this->assertEquals('paid', $sub->payment_status);
        $this->assertEquals('PAYTM_TXN_99999', $sub->gateway_payment_id);
    }

    public function test_paytm_callback_with_invalid_checksum_is_rejected()
    {
        $user = User::factory()->create(['status' => 'active']);
        $orderId = 'PAYTM_SUB_FORGERY_001';

        $sub = Subscription::create([
            'user_id'          => $user->id,
            'plan'             => 'gold',
            'amount'           => 499.00,
            'status'           => 'pending',
            'gateway_order_id' => $orderId,
        ]);

        $callbackData = [
            'MID'          => $this->testMid,
            'ORDERID'      => $orderId,
            'TXNAMOUNT'    => '499.00',
            'STATUS'       => 'TXN_SUCCESS',
            'RESPCODE'     => '01',
            'CHECKSUMHASH' => 'invalid_tampered_signature',
        ];

        $response = $this->post(route('subscription.paytm.callback'), $callbackData);

        $response->assertRedirect(route('subscription.failed'));

        $sub->refresh();
        $this->assertEquals('cancelled', $sub->status);
        $this->assertEquals('failed', $sub->payment_status);
    }

    public function test_security_headers_allow_paytm_scripts_frames_and_form_action()
    {
        $response = $this->get('/membership');

        $csp = $response->headers->get('Content-Security-Policy');
        $this->assertNotNull($csp, 'Content-Security-Policy header must be present.');
        $this->assertStringContainsString('https://*.paytmpayments.com', $csp);
        $this->assertStringContainsString('https://*.paytm.com', $csp);
        $this->assertStringContainsString('form-action \'self\' https://*.paytmpayments.com', $csp);
    }

    public function test_success_page_renders_thank_you_view()
    {
        $user = User::factory()->create();
        $sub = Subscription::create([
            'user_id'          => $user->id,
            'plan'             => 'gold',
            'plan_name'        => 'Gold Plan',
            'amount'           => 499.00,
            'status'           => 'active',
            'payment_status'   => 'paid',
            'gateway_order_id' => 'PAYTM_SUB_SUCCESS_TEST',
        ]);

        $response = $this->actingAs($user)->get(route('subscription.success', [
            'order_id'        => $sub->gateway_order_id,
            'subscription_id' => $sub->id,
        ]));

        $response->assertStatus(200);
        $response->assertSee('Thank You for Subscribing!');
        $response->assertSee('Gold Plan');
        $response->assertSee('499.00');
    }

    public function test_failed_page_renders_payment_failed_view()
    {
        $response = $this->get(route('subscription.failed', [
            'error' => 'Payment transaction declined by user bank',
        ]));

        $response->assertStatus(200);
        $response->assertSee('Payment Failed');
        $response->assertSee('Payment transaction declined by user bank');
        $response->assertSee('Try Checkout Again');
    }

    public function test_no_duplicate_pending_subscriptions_created_and_only_paid_remains_after_payment()
    {
        $user = User::factory()->create(['status' => 'active']);
        $plan = Plan::where('slug', 'gold')->first() ?? Plan::create([
            'name'          => 'Gold Plan',
            'slug'          => 'gold',
            'monthly_price' => 499.00,
            'is_active'     => true,
            'features'      => ['feature_1' => true],
        ]);

        // 1. Visit checkout - creates 1 pending subscription
        $this->actingAs($user)->post(route('subscription.checkout'), ['plan' => 'gold']);
        $this->assertEquals(1, Subscription::where('user_id', $user->id)->count());
        $initialSub = Subscription::where('user_id', $user->id)->first();
        $this->assertEquals('pending', $initialSub->status);

        // 2. Visit checkout again with another cycle - re-uses same pending record, does not create a 2nd
        $this->actingAs($user)->post(route('subscription.checkout'), ['plan' => 'gold', 'billing_cycle' => 'yearly']);
        $this->assertEquals(1, Subscription::where('user_id', $user->id)->count());

        // 3. Initiate Paytm - re-uses and updates the same pending record
        Http::fake([
            'https://securestage.paytmpayments.com/theia/api/v1/initiateTransaction*' => Http::response([
                'head' => ['responseTimestamp' => '1730000000', 'version' => 'v1', 'signature' => 'sig_test'],
                'body' => [
                    'resultInfo' => ['resultStatus' => 'S', 'resultCode' => '0000', 'resultMsg' => 'Success'],
                    'txnToken'   => 'api_test_txn_token',
                ],
            ], 200),
        ]);

        $this->actingAs($user)->postJson(route('subscription.paytm.initiate'), [
            'plan'            => 'gold',
            'billing_cycle'   => 'monthly',
            'subscription_id' => $initialSub->id,
        ]);
        $this->assertEquals(1, Subscription::where('user_id', $user->id)->count());

        // 4. Callback success - marks as active/paid and cleans up any stale pending
        $sub = Subscription::where('user_id', $user->id)->first();
        $callbackData = [
            'MID'         => $this->testMid,
            'ORDERID'     => $sub->gateway_order_id,
            'TXNAMOUNT'   => (string) $sub->amount,
            'CURRENCY'    => 'INR',
            'TXNID'       => 'PAYTM_TXN_SINGLE_TEST',
            'STATUS'      => 'TXN_SUCCESS',
            'RESPCODE'    => '01',
            'RESPMSG'     => 'Txn Success',
        ];
        $callbackData['CHECKSUMHASH'] = PaytmChecksum::generateSignature($callbackData, $this->testKey);

        $response = $this->post(route('subscription.paytm.callback'), $callbackData);
        $response->assertRedirect();

        // 5. Assert strictly ONLY 1 subscription exists and it is PAID / ACTIVE
        $allUserSubs = Subscription::where('user_id', $user->id)->get();
        $this->assertCount(1, $allUserSubs, 'There must be only ONE subscription record in the database.');
        $this->assertEquals('active', $allUserSubs->first()->status);
        $this->assertEquals('paid', $allUserSubs->first()->payment_status);
        $this->assertEquals(0, Subscription::where('user_id', $user->id)->where('status', 'pending')->count());
    }

    public function test_paytm_callback_saves_upi_payment_details()
    {
        $user = User::factory()->create(['status' => 'active']);
        $orderId = 'PAYTM_SUB_UPI_' . time();

        $sub = Subscription::create([
            'user_id'          => $user->id,
            'plan'             => 'gold',
            'plan_name'        => 'Gold Plan',
            'amount'           => 499.00,
            'status'           => 'pending',
            'gateway_order_id' => $orderId,
        ]);

        $callbackData = [
            'MID'         => $this->testMid,
            'ORDERID'     => $orderId,
            'TXNAMOUNT'   => '499.00',
            'CURRENCY'    => 'INR',
            'TXNID'       => 'PAYTM_TXN_UPI_123',
            'STATUS'      => 'TXN_SUCCESS',
            'RESPCODE'    => '01',
            'RESPMSG'     => 'Txn Success',
            'PAYMENTMODE' => 'UPI',
            'BANKNAME'    => 'State Bank of India',
            'BANKTXNID'   => 'SBI_UPI_987654',
            'GATEWAYNAME' => 'PPBL',
        ];
        $callbackData['CHECKSUMHASH'] = PaytmChecksum::generateSignature($callbackData, $this->testKey);

        $response = $this->post(route('subscription.paytm.callback'), $callbackData);
        $response->assertRedirect();

        $sub->refresh();
        $this->assertEquals('active', $sub->status);
        $this->assertEquals('paid', $sub->payment_status);
        $this->assertEquals('UPI', $sub->payment_method);
        $this->assertEquals('UPI', $sub->payment_mode);
        $this->assertEquals('State Bank of India', $sub->bank_name);
        $this->assertEquals('SBI_UPI_987654', $sub->bank_txn_id);
        $this->assertIsArray($sub->payment_details);
        $this->assertEquals('UPI', $sub->payment_details['payment_method']);

        // Check subscription_payments ledger entry
        $payment = \App\Models\SubscriptionPayment::where('transaction_id', 'PAYTM_TXN_UPI_123')->first();
        $this->assertNotNull($payment);
        $this->assertEquals('UPI', $payment->payment_method);
        $this->assertEquals('State Bank of India', $payment->bank_name);
        $this->assertEquals('SBI_UPI_987654', $payment->bank_txn_id);
    }

    public function test_paytm_callback_saves_credit_card_details()
    {
        $user = User::factory()->create(['status' => 'active']);
        $orderId = 'PAYTM_SUB_CC_' . time();

        $sub = Subscription::create([
            'user_id'          => $user->id,
            'plan'             => 'gold',
            'plan_name'        => 'Gold Plan',
            'amount'           => 499.00,
            'status'           => 'pending',
            'gateway_order_id' => $orderId,
        ]);

        $callbackData = [
            'MID'         => $this->testMid,
            'ORDERID'     => $orderId,
            'TXNAMOUNT'   => '499.00',
            'CURRENCY'    => 'INR',
            'TXNID'       => 'PAYTM_TXN_CC_456',
            'STATUS'      => 'TXN_SUCCESS',
            'RESPCODE'    => '01',
            'RESPMSG'     => 'Txn Success',
            'PAYMENTMODE' => 'CC',
            'BANKNAME'    => 'HDFC Bank',
            'BANKTXNID'   => 'HDFC_CC_112233',
            'GATEWAYNAME' => 'HDFC',
        ];
        $callbackData['CHECKSUMHASH'] = PaytmChecksum::generateSignature($callbackData, $this->testKey);

        $response = $this->post(route('subscription.paytm.callback'), $callbackData);
        $response->assertRedirect();

        $sub->refresh();
        $this->assertEquals('active', $sub->status);
        $this->assertEquals('Credit Card', $sub->payment_method);
        $this->assertEquals('CC', $sub->payment_mode);
        $this->assertEquals('HDFC Bank', $sub->bank_name);
        $this->assertEquals('HDFC_CC_112233', $sub->bank_txn_id);
    }

    public function test_paytm_callback_saves_net_banking_details()
    {
        $user = User::factory()->create(['status' => 'active']);
        $orderId = 'PAYTM_SUB_NB_' . time();

        $sub = Subscription::create([
            'user_id'          => $user->id,
            'plan'             => 'gold',
            'plan_name'        => 'Gold Plan',
            'amount'           => 499.00,
            'status'           => 'pending',
            'gateway_order_id' => $orderId,
        ]);

        $callbackData = [
            'MID'         => $this->testMid,
            'ORDERID'     => $orderId,
            'TXNAMOUNT'   => '499.00',
            'CURRENCY'    => 'INR',
            'TXNID'       => 'PAYTM_TXN_NB_789',
            'STATUS'      => 'TXN_SUCCESS',
            'RESPCODE'    => '01',
            'RESPMSG'     => 'Txn Success',
            'PAYMENTMODE' => 'NB',
            'BANKNAME'    => 'ICICI Bank',
            'BANKTXNID'   => 'ICICI_NB_445566',
            'GATEWAYNAME' => 'ICICI',
        ];
        $callbackData['CHECKSUMHASH'] = PaytmChecksum::generateSignature($callbackData, $this->testKey);

        $response = $this->post(route('subscription.paytm.callback'), $callbackData);
        $response->assertRedirect();

        $sub->refresh();
        $this->assertEquals('active', $sub->status);
        $this->assertEquals('Net Banking', $sub->payment_method);
        $this->assertEquals('NB', $sub->payment_mode);
        $this->assertEquals('ICICI Bank', $sub->bank_name);
        $this->assertEquals('ICICI_NB_445566', $sub->bank_txn_id);
    }

    public function test_paytm_service_get_transaction_status_calls_v3_order_status_api()
    {
        Http::fake([
            'https://securestage.paytmpayments.com/v3/order/status*' => Http::response([
                'head' => [
                    'responseTimestamp' => '1553496322922',
                    'version'           => 'v1',
                    'signature'         => 'sig_status_123',
                ],
                'body' => [
                    'resultInfo' => [
                        'resultStatus' => 'TXN_SUCCESS',
                        'resultCode'   => '01',
                        'resultMsg'    => 'Txn Success',
                    ],
                    'txnId'       => 'PAYTM_TXN_STATUS_777',
                    'bankTxnId'   => 'BANK_TXN_77700',
                    'orderId'     => 'ORDERID_98765',
                    'txnAmount'   => '499.00',
                    'txnType'     => 'SALE',
                    'gatewayName' => 'HDFC',
                    'bankName'    => 'State Bank of India',
                    'mid'         => $this->testMid,
                    'paymentMode' => 'UPI',
                    'refundAmt'   => '0.00',
                    'txnDate'     => '2026-11-06 12:35:20.0',
                ],
            ], 200),
        ]);

        /** @var PaytmService $service */
        $service = app(PaytmService::class);
        $status = $service->getTransactionStatus('ORDERID_98765');

        $this->assertTrue($status['success']);
        $this->assertFalse($status['isFailed']);
        $this->assertEquals('TXN_SUCCESS', $status['resultStatus']);
        $this->assertEquals('01', $status['resultCode']);
        $this->assertEquals('UPI', $status['paymentMode']);
        $this->assertEquals('UPI', $status['paymentMethod']);
        $this->assertEquals('State Bank of India', $status['bankName']);
        $this->assertEquals('BANK_TXN_77700', $status['bankTxnId']);
        $this->assertEquals('499.00', $status['txnAmount']);

        // Test high-level verifyTransaction helper
        $verifySuccess = $service->verifyTransaction('ORDERID_98765', 499.00);
        $this->assertTrue($verifySuccess['verified']);

        // Amount mismatch fails verification
        $verifyMismatch = $service->verifyTransaction('ORDERID_98765', 999.00);
        $this->assertFalse($verifyMismatch['verified']);
        $this->assertStringContainsString('amount mismatch', $verifyMismatch['message']);
    }

    public function test_web_check_paytm_status_endpoint_returns_json()
    {
        $user = User::factory()->create(['status' => 'active']);
        $orderId = 'PAYTM_STATUS_CHECK_001';

        $sub = Subscription::create([
            'user_id'          => $user->id,
            'plan'             => 'gold',
            'plan_name'        => 'Gold Plan',
            'amount'           => 499.00,
            'status'           => 'pending',
            'gateway_order_id' => $orderId,
        ]);

        Http::fake([
            'https://securestage.paytmpayments.com/v3/order/status*' => Http::response([
                'head' => ['signature' => 'sig_1'],
                'body' => [
                    'resultInfo' => [
                        'resultStatus' => 'TXN_SUCCESS',
                        'resultCode'   => '01',
                        'resultMsg'    => 'Txn Success',
                    ],
                    'txnId'       => 'PAYTM_TXN_CHECK_1',
                    'bankTxnId'   => 'BANK_REF_CHECK_1',
                    'orderId'     => $orderId,
                    'txnAmount'   => '499.00',
                    'paymentMode' => 'CC',
                    'bankName'    => 'HDFC Bank',
                ],
            ], 200),
        ]);

        $response = $this->actingAs($user)->getJson(route('subscription.paytm.status', ['orderId' => $orderId]));

        $response->assertStatus(200);
        $response->assertJson([
            'status'         => true,
            'order_id'       => $orderId,
            'result_status'  => 'TXN_SUCCESS',
            'payment_method' => 'UPI',
            'bank_name'      => 'State Bank of India',
        ]);

        $sub->refresh();
        $this->assertEquals('active', $sub->status);
        $this->assertEquals('paid', $sub->payment_status);
        $this->assertEquals('UPI', $sub->payment_method);
        $this->assertEquals('State Bank of India', $sub->bank_name);
    }

    public function test_user_dashboard_payment_status_page_renders_and_queries_status()
    {
        $user = User::factory()->create(['status' => 'active']);
        $orderId = 'PAYTM_USER_STATUS_001';

        $sub = Subscription::create([
            'user_id'          => $user->id,
            'plan'             => 'gold',
            'plan_name'        => 'Gold Plan',
            'amount'           => 499.00,
            'status'           => 'pending',
            'gateway_order_id' => $orderId,
        ]);

        // 1. Check basic page render without query
        $res = $this->actingAs($user)->get(route('subscription.status.check'));
        $res->assertStatus(200);
        $res->assertSee('Check Live Payment Status');
        $res->assertSee($orderId);

        // 2. Query with order_id and fake Paytm S2S response
        Http::fake([
            'https://securestage.paytmpayments.com/v3/order/status*' => Http::response([
                'head' => ['signature' => 'sig_test'],
                'body' => [
                    'resultInfo' => [
                        'resultStatus' => 'TXN_SUCCESS',
                        'resultCode'   => '01',
                        'resultMsg'    => 'Txn Success',
                    ],
                    'txnId'       => 'PAYTM_TXN_USER_CHECK',
                    'bankTxnId'   => 'HDFC_TXN_9988',
                    'orderId'     => $orderId,
                    'txnAmount'   => '499.00',
                    'paymentMode' => 'UPI',
                    'bankName'    => 'HDFC Bank',
                ],
            ], 200),
        ]);

        $resWithOrder = $this->actingAs($user)->get(route('subscription.status.check', ['order_id' => $orderId]));
        $resWithOrder->assertStatus(200);
        $resWithOrder->assertSee('Payment Successful');
        $resWithOrder->assertSee('State Bank of India');
        $resWithOrder->assertSee('PAYTM_TXN_MOCK');

        // Assert auto-activation occurred
        $sub->refresh();
        $this->assertEquals('active', $sub->status);
        $this->assertEquals('paid', $sub->payment_status);
    }

    public function test_admin_dashboard_payment_status_page_and_sync()
    {
        \Spatie\Permission\Models\Role::firstOrCreate(['name' => 'Super Admin']);
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $admin->assignRole('Super Admin');

        $user = User::factory()->create(['status' => 'active']);
        $orderId = 'PAYTM_ADMIN_STATUS_002';

        $sub = Subscription::create([
            'user_id'          => $user->id,
            'plan'             => 'diamond',
            'plan_name'        => 'Diamond Plan',
            'amount'           => 999.00,
            'status'           => 'pending',
            'gateway_order_id' => $orderId,
        ]);

        // 1. Admin status page render
        $res = $this->actingAs($admin)->get(route('admin.subscriptions.status', ['order_id' => $orderId]));
        $res->assertStatus(200);
        $res->assertSee('Gateway Status Verification');
        $res->assertSee('Status Mismatch Detected');
        $res->assertSee('State Bank of India');

        // 2. Admin sync and force activate
        $syncRes = $this->actingAs($admin)->post(route('admin.subscriptions.sync-status'), [
            'order_id' => $orderId,
        ]);

        $syncRes->assertRedirect(route('admin.subscriptions.status', ['order_id' => $orderId]));
        $syncRes->assertSessionHas('success');

        $sub->refresh();
        $this->assertEquals('active', $sub->status);
        $this->assertEquals('paid', $sub->payment_status);
        $this->assertEquals('UPI', $sub->payment_method);
        $this->assertEquals('State Bank of India', $sub->bank_name);
    }

    public function test_idor_protection_prevents_user_from_accessing_other_users_order_status()
    {
        $userA = User::factory()->create(['status' => 'active']);
        $userB = User::factory()->create(['status' => 'active']);

        $orderIdB = 'PAYTM_SUB_USER_B_' . time();
        $subB = Subscription::create([
            'user_id'          => $userB->id,
            'plan'             => 'gold',
            'plan_name'        => 'Gold Plan',
            'amount'           => 499.00,
            'status'           => 'active',
            'payment_status'   => 'paid',
            'gateway_order_id' => $orderIdB,
        ]);

        // User A attempts to check User B's order via JSON endpoint
        $resJson = $this->actingAs($userA)->getJson(route('subscription.paytm.status', ['orderId' => $orderIdB]));
        $resJson->assertStatus(403);
        $resJson->assertJson(['status' => false]);

        // User A attempts to search User B's order on status check page
        $resPage = $this->actingAs($userA)->get(route('subscription.status.check', ['order_id' => $orderIdB]));
        $resPage->assertStatus(200);
        $resPage->assertDontSee('Gateway Live Status');
        $resPage->assertSee('No order matching this ID was found in your account');
    }

    public function test_tampered_amount_is_rejected_and_subscription_cancelled()
    {
        $user = User::factory()->create(['status' => 'active']);
        $orderId = 'PAYTM_SUB_TAMPER_' . time();

        $sub = Subscription::create([
            'user_id'          => $user->id,
            'plan'             => 'diamond',
            'plan_name'        => 'Diamond Plan',
            'amount'           => 999.00, // Database expects 999.00
            'status'           => 'pending',
            'gateway_order_id' => $orderId,
        ]);

        // Attacker attempts to pay only 1.00 rupee
        $callbackData = [
            'MID'         => $this->testMid,
            'ORDERID'     => $orderId,
            'TXNAMOUNT'   => '1.00',
            'CURRENCY'    => 'INR',
            'TXNID'       => 'PAYTM_TXN_TAMPER_001',
            'STATUS'      => 'TXN_SUCCESS',
            'RESPCODE'    => '01',
            'RESPMSG'     => 'Txn Success',
            'PAYMENTMODE' => 'UPI',
        ];
        $callbackData['CHECKSUMHASH'] = PaytmChecksum::generateSignature($callbackData, $this->testKey);

        $response = $this->post(route('subscription.paytm.callback'), $callbackData);
        $response->assertRedirect(route('subscription.failed'));

        $sub->refresh();
        $this->assertEquals('cancelled', $sub->status);
        $this->assertEquals('failed', $sub->payment_status);
    }

    public function test_untrusted_callback_url_is_sanitized_to_default_route()
    {
        $user = User::factory()->create(['status' => 'active']);

        $plan = \App\Models\Plan::create([
            'name'          => 'Security Test Plan',
            'slug'          => 'sec-test',
            'monthly_price' => 299.00,
            'is_active'     => true,
            'is_visible'    => true,
        ]);

        Http::fake([
            'https://securestage.paytmpayments.com/theia/api/v1/initiateTransaction*' => Http::response([
                'head' => ['signature' => 'sig_test'],
                'body' => [
                    'resultInfo' => ['resultStatus' => 'S', 'resultCode' => '0000', 'resultMsg' => 'Success'],
                    'txnToken'   => 'TXN_TOKEN_SEC_TEST',
                ],
            ], 200),
        ]);

        // Attacker passes an external phishing callback_url
        $res = $this->actingAs($user)->postJson(route('subscription.paytm.initiate'), [
            'plan'          => 'sec-test',
            'billing_cycle' => 'monthly',
            'callback_url'  => 'https://evil-phishing-site.com/steal-creds',
        ]);

        $res->assertStatus(200);
        // Assert that the callbackUrl used was sanitized to the safe internal route
        $data = $res->json('data');
        $this->assertEquals(route('subscription.paytm.callback'), $data['callbackUrl']);
    }

    public function test_payment_logger_records_audit_trail_and_admin_can_view_logs()
    {
        \Spatie\Permission\Models\Role::firstOrCreate(['name' => 'Super Admin']);
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $admin->assignRole('Super Admin');

        $user = User::factory()->create(['status' => 'active']);
        $orderId = 'PAYTM_LOG_TEST_' . time();

        $sub = Subscription::create([
            'user_id'          => $user->id,
            'plan'             => 'gold',
            'plan_name'        => 'Gold Plan',
            'amount'           => 499.00,
            'status'           => 'pending',
            'gateway_order_id' => $orderId,
        ]);

        // 1. Simulate callback
        $callbackData = [
            'MID'         => $this->testMid,
            'ORDERID'     => $orderId,
            'TXNAMOUNT'   => '499.00',
            'CURRENCY'    => 'INR',
            'TXNID'       => 'PAYTM_TXN_LOG_001',
            'STATUS'      => 'TXN_SUCCESS',
            'RESPCODE'    => '01',
            'RESPMSG'     => 'Txn Success',
            'PAYMENTMODE' => 'UPI',
            'BANKNAME'    => 'State Bank of India',
        ];
        $callbackData['CHECKSUMHASH'] = PaytmChecksum::generateSignature($callbackData, $this->testKey);

        $res = $this->post(route('subscription.paytm.callback'), $callbackData);
        $res->assertRedirect();

        // 2. Verify PaymentLog entry created in database
        $this->assertDatabaseHas('payment_logs', [
            'order_id' => $orderId,
            'gateway'  => 'paytm',
            'status'   => 'success',
        ]);

        $logEntry = \App\Models\PaymentLog::where('order_id', $orderId)->first();
        $this->assertNotNull($logEntry);
        $this->assertEquals(499.00, (float)$logEntry->amount);

        // 3. Verify Admin can view logs page
        $adminLogsRes = $this->actingAs($admin)->get(route('admin.subscriptions.logs'));
        $adminLogsRes->assertStatus(200);
        $adminLogsRes->assertSee('Payment Gateway Audit Logs');
        $adminLogsRes->assertSee($orderId);
        $adminLogsRes->assertSee('PAYTM_TXN_LOG_001');
    }

    public function test_payment_logger_records_failed_transaction_when_callback_fails_or_cancelled()
    {
        $user = User::factory()->create(['status' => 'active']);
        $orderId = 'PAYTM_FAIL_TEST_' . time();

        $sub = Subscription::create([
            'user_id'          => $user->id,
            'plan'             => 'gold',
            'plan_name'        => 'Gold Plan',
            'amount'           => 499.00,
            'status'           => 'pending',
            'gateway_order_id' => $orderId,
        ]);

        // Simulate failed callback from Paytm
        $callbackData = [
            'MID'         => $this->testMid,
            'ORDERID'     => $orderId,
            'TXNAMOUNT'   => '499.00',
            'CURRENCY'    => 'INR',
            'TXNID'       => 'PAYTM_TXN_FAIL_001',
            'STATUS'      => 'TXN_FAILURE',
            'RESPCODE'    => '227',
            'RESPMSG'     => 'Your payment has been declined by your bank.',
            'PAYMENTMODE' => 'CC',
            'BANKNAME'    => 'HDFC Bank',
        ];
        $callbackData['CHECKSUMHASH'] = PaytmChecksum::generateSignature($callbackData, $this->testKey);

        $res = $this->post(route('subscription.paytm.callback'), $callbackData);

        // Asserts redirect to subscription.failed with the error message
        $res->assertRedirect(route('subscription.failed'));
        $res->assertSessionHas('error', 'Your payment has been declined by your bank.');

        // Verify PaymentLog entry created with failed event and status
        $this->assertDatabaseHas('payment_logs', [
            'order_id'        => $orderId,
            'gateway'         => 'paytm',
            'event'           => 'PAYMENT_FAILED',
            'status'          => 'failed',
            'response_code'   => '227',
            'error_message'   => 'Your payment has been declined by your bank.',
            'subscription_id' => $sub->id,
        ]);

        // Verify subscription record marked as cancelled/failed
        $sub->refresh();
        $this->assertEquals('cancelled', $sub->status);
        $this->assertEquals('failed', $sub->payment_status);
    }
}
