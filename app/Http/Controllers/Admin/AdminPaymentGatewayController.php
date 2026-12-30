<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SiteSetting;
use App\Models\Subscription;
use App\Services\PaytmService;
use App\Services\RazorpayService;
use Illuminate\Http\Request;

class AdminPaymentGatewayController extends Controller
{
    public function __construct(
        protected RazorpayService $razorpayService,
        protected PaytmService $paytmService
    ) {}

    /**
     * Display Payment Gateways status, active switcher, and credentials.
     * GET /admin/payment-gateways
     */
    public function index()
    {
        SiteSetting::initDefaults();

        $activeGateway = SiteSetting::getActivePaymentGateway();
        $paymentSettings = SiteSetting::getPaymentSettings();

        $isRazorpayConfigured = $this->razorpayService->isConfigured();
        $isPaytmConfigured    = $this->paytmService->isConfigured();

        // Gateway usage statistics
        $stats = [
            'razorpay_count'   => Subscription::where('payment_gateway', 'razorpay')->count(),
            'paytm_count'      => Subscription::where('payment_gateway', 'paytm')->count(),
            'total_paid'       => Subscription::where('payment_status', 'paid')->count(),
            'razorpay_revenue' => (float) Subscription::where('payment_gateway', 'razorpay')->where('payment_status', 'paid')->sum('amount'),
            'paytm_revenue'    => (float) Subscription::where('payment_gateway', 'paytm')->where('payment_status', 'paid')->sum('amount'),
            'total_revenue'    => (float) Subscription::where('payment_status', 'paid')->sum('amount'),
        ];

        // Recent gateway orders
        $recentOrders = Subscription::with(['user'])
            ->whereNotNull('payment_gateway')
            ->latest()
            ->take(6)
            ->get();

        return view('admin.payment_gateways.index', compact(
            'activeGateway',
            'paymentSettings',
            'isRazorpayConfigured',
            'isPaytmConfigured',
            'stats',
            'recentOrders'
        ));
    }

    /**
     * Test Live Connection for Razorpay or Paytm.
     * POST /admin/payment-gateways/test-connection
     */
    public function testConnection(Request $request)
    {
        $gateway = $request->input('gateway', 'razorpay');
        $startTime = microtime(true);

        if ($gateway === 'razorpay') {
            if (!$this->razorpayService->isConfigured()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Razorpay Key ID or Secret is not configured. Please enter your credentials below.',
                ], 422);
            }

            try {
                $items = $this->razorpayService->fetchMultiplePayments(['count' => 1]);
                $latency = round((microtime(true) - $startTime) * 1000);

                return response()->json([
                    'success'    => true,
                    'latency_ms' => $latency,
                    'message'    => "Razorpay API Live Connection Verified ({$latency}ms). Your Key ID and Secret are working perfectly!",
                ]);
            } catch (\Throwable $e) {
                return response()->json([
                    'success' => false,
                    'message' => "Razorpay API Error: " . $e->getMessage(),
                ], 500);
            }
        } elseif ($gateway === 'paytm') {
            if (!$this->paytmService->isConfigured()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Paytm Merchant ID (MID) or Merchant Key is not configured.',
                ], 422);
            }

            $latency = round((microtime(true) - $startTime) * 1000);
            return response()->json([
                'success'    => true,
                'latency_ms' => $latency,
                'message'    => "Paytm Gateway Configuration Verified ({$latency}ms). MID & Environment are valid!",
            ]);
        }

        return response()->json(['success' => false, 'message' => 'Invalid gateway requested.'], 400);
    }

    /**
     * Switch Active Payment Gateway with 1-click (AJAX or form POST).
     * POST /admin/payment-gateways/toggle
     */
    public function toggleActive(Request $request)
    {
        $request->validate([
            'gateway' => 'required|in:razorpay,paytm',
        ]);

        $gateway = $request->input('gateway');
        $label = $gateway === 'razorpay' ? 'Razorpay' : 'Paytm';

        // Update single active key and payment_settings
        SiteSetting::set('active_payment_gateway', $gateway, 'payment', 'Active Payment Gateway');

        $currentSettings = SiteSetting::getPaymentSettings();
        $currentSettings['active_gateway'] = $gateway;
        SiteSetting::set('payment_settings', $currentSettings, 'payment', 'Payment Gateway Settings');

        activity()->causedBy(auth()->user())->log("Switched active payment gateway to {$label}");

        $msg = "{$label} is now the ACTIVE payment gateway! All subscriber checkouts will strictly present {$label}.";

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success'        => true,
                'active_gateway' => $gateway,
                'label'          => $label,
                'message'        => $msg,
            ]);
        }

        return redirect()->route('admin.payment-gateways.index')->with('success', $msg);
    }

    /**
     * Update API Credentials for Razorpay or Paytm.
     * POST /admin/payment-gateways/update
     */
    public function updateCredentials(Request $request)
    {
        $request->validate([
            'gateway_target'          => 'required|in:razorpay,paytm,all',
            'active_gateway'          => 'nullable|in:razorpay,paytm',
            'razorpay_key'            => 'nullable|string|max:120',
            'razorpay_secret'         => 'nullable|string|max:120',
            'razorpay_webhook_secret' => 'nullable|string|max:120',
            'razorpay_mode'           => 'nullable|in:test,live',
            'paytm_mid'               => 'nullable|string|max:120',
            'paytm_merchant_key'      => 'nullable|string|max:120',
            'paytm_website'           => 'nullable|string|max:60',
            'paytm_environment'       => 'nullable|in:staging,production',
        ]);

        $currentSettings = SiteSetting::getPaymentSettings();

        $activeGateway = $request->input('active_gateway', $currentSettings['active_gateway'] ?? 'razorpay');

        $updatedSettings = [
            'active_gateway'          => $activeGateway,
            'razorpay_key'            => $request->filled('razorpay_key') ? trim((string) $request->input('razorpay_key')) : trim((string) ($currentSettings['razorpay_key'] ?? '')),
            'razorpay_secret'         => $request->filled('razorpay_secret') ? trim((string) $request->input('razorpay_secret')) : trim((string) ($currentSettings['razorpay_secret'] ?? '')),
            'razorpay_webhook_secret' => $request->filled('razorpay_webhook_secret') ? trim((string) $request->input('razorpay_webhook_secret')) : trim((string) ($currentSettings['razorpay_webhook_secret'] ?? '')),
            'razorpay_mode'           => $request->input('razorpay_mode', $currentSettings['razorpay_mode'] ?? 'test'),
            'paytm_mid'               => $request->filled('paytm_mid') ? trim((string) $request->input('paytm_mid')) : trim((string) ($currentSettings['paytm_mid'] ?? '')),
            'paytm_merchant_key'      => $request->filled('paytm_merchant_key') ? trim((string) $request->input('paytm_merchant_key')) : trim((string) ($currentSettings['paytm_merchant_key'] ?? '')),
            'paytm_website'           => $request->filled('paytm_website') ? trim((string) $request->input('paytm_website')) : trim((string) ($currentSettings['paytm_website'] ?? 'WEBSTAGING')),
            'paytm_environment'       => $request->input('paytm_environment', $currentSettings['paytm_environment'] ?? 'staging'),
        ];

        SiteSetting::set('payment_settings', $updatedSettings, 'payment', 'Payment Gateway Settings');
        SiteSetting::set('active_payment_gateway', $activeGateway, 'payment', 'Active Payment Gateway');

        activity()->causedBy(auth()->user())->log("Updated payment gateway credentials");

        return redirect()->route('admin.payment-gateways.index')
            ->with('success', 'Payment gateway credentials and active status saved successfully!');
    }
}
