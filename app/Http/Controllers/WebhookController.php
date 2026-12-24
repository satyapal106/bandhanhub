<?php

namespace App\Http\Controllers;

use App\Services\PaymentService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class WebhookController extends Controller
{
    public function __construct(
        protected PaymentService $paymentService
    ) {}

    public function handleRazorpay(Request $request): JsonResponse
    {
        $signature = $request->header('X-Razorpay-Signature');
        $rawBody   = $request->getContent();
        $payload   = $request->all();

        $result = $this->paymentService->processWebhookPayload($payload, $rawBody, $signature);

        $status = $result['status'] ?? ($result['success'] ? 200 : 400);

        return response()->json($result, $status);
    }
}
