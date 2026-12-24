<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Coupon;
use App\Models\Plan;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class CouponController extends Controller
{
    /**
     * List Available / Public Active Coupons
     * GET /api/v1/coupons
     */
    public function index(Request $request): JsonResponse
    {
        $coupons = Coupon::where('is_active', true)
            ->where(function ($q) {
                $q->whereNull('starts_at')->orWhere('starts_at', '<=', now());
            })
            ->where(function ($q) {
                $q->whereNull('expires_at')->orWhere('expires_at', '>=', now());
            })
            ->select([
                'id', 'code', 'type', 'discount', 'minimum_order_amount',
                'maximum_discount', 'starts_at', 'expires_at', 'applicable_plans',
                'first_purchase_only'
            ])
            ->latest()
            ->get();

        return response()->json([
            'status'  => true,
            'message' => 'Available coupons retrieved successfully.',
            'data'    => [
                'count'   => $coupons->count(),
                'coupons' => $coupons,
            ],
        ]);
    }

    /**
     * Validate and Calculate Coupon Discount
     * POST /api/v1/coupons/validate
     */
    public function validateCoupon(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'code'          => 'required|string|max:50',
            'plan_id'       => 'nullable',
            'plan'          => 'nullable|string',
            'amount'        => 'nullable|numeric|min:0',
            'billing_cycle' => 'nullable|in:monthly,quarterly,half_yearly,yearly,lifetime',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status'  => false,
                'message' => 'Validation Error',
                'errors'  => $validator->errors(),
            ], 422);
        }

        $code = strtoupper(trim($request->code));
        $coupon = Coupon::where('code', $code)->first();

        if (!$coupon) {
            return response()->json([
                'status'  => false,
                'message' => 'Invalid coupon code. Coupon does not exist.',
            ], 404);
        }

        if (!$coupon->is_active) {
            return response()->json([
                'status'  => false,
                'message' => 'This coupon is no longer active.',
            ], 400);
        }

        if ($coupon->starts_at && $coupon->starts_at->isFuture()) {
            return response()->json([
                'status'  => false,
                'message' => 'This coupon is not yet valid.',
            ], 400);
        }

        if ($coupon->expires_at && $coupon->expires_at->isPast()) {
            return response()->json([
                'status'  => false,
                'message' => 'This coupon has expired.',
            ], 400);
        }

        if ($coupon->total_usage_limit && $coupon->used_count >= $coupon->total_usage_limit) {
            return response()->json([
                'status'  => false,
                'message' => 'This coupon has reached its total usage limit.',
            ], 400);
        }

        /** @var User|null $user */
        $user = $request->user();

        // Check first purchase only
        if ($coupon->first_purchase_only && $user) {
            $hasPreviousSubscription = \App\Models\Subscription::where('user_id', $user->id)
                ->where('payment_status', 'paid')
                ->exists();
            if ($hasPreviousSubscription) {
                return response()->json([
                    'status'  => false,
                    'message' => 'This coupon is valid only on your first membership purchase.',
                ], 400);
            }
        }

        // Determine plan & amount
        $amount = (float) $request->input('amount', 0);
        $plan = null;
        $planParam = $request->input('plan_id') ?? $request->input('plan');

        if ($planParam) {
            $plan = Plan::where('id', $planParam)->orWhere('slug', $planParam)->first();
            if ($plan && $amount <= 0) {
                $cycle = $request->input('billing_cycle', 'monthly');
                $priceAttr = $cycle . '_price';
                $amount = (float) ($plan->$priceAttr ?? $plan->monthly_price ?? 0);
            }
        }

        // Check applicable plans
        if ($plan && !empty($coupon->applicable_plans)) {
            $applicable = (array) $coupon->applicable_plans;
            if (!in_array($plan->id, $applicable) && !in_array($plan->slug, $applicable)) {
                return response()->json([
                    'status'  => false,
                    'message' => 'This coupon is not applicable to the selected plan.',
                ], 400);
            }
        }

        if ($coupon->minimum_order_amount > 0 && $amount < $coupon->minimum_order_amount) {
            return response()->json([
                'status'  => false,
                'message' => "This coupon requires a minimum purchase amount of ₹{$coupon->minimum_order_amount}.",
            ], 400);
        }

        $discount = $coupon->calculateDiscount($amount);
        $finalAmount = max(0, round($amount - $discount, 2));

        return response()->json([
            'status'  => true,
            'message' => 'Coupon code applied successfully! 🎉',
            'data'    => [
                'coupon_id'        => $coupon->id,
                'code'             => $coupon->code,
                'discount_type'    => $coupon->type,
                'discount_value'   => (float) $coupon->discount,
                'original_amount'  => (float) $amount,
                'discount_amount'  => (float) $discount,
                'payable_amount'   => (float) $finalAmount,
                'maximum_discount' => (float) $coupon->maximum_discount,
            ],
        ]);
    }
}
