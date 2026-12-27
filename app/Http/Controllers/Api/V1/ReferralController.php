<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\SiteSetting;
use App\Services\ReferralService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ReferralController extends Controller
{
    public function __construct(
        protected ReferralService $referralService
    ) {}

    /**
     * Public Referral Program Details
     * GET /api/v1/referrals/program
     */
    public function program(): JsonResponse
    {
        $settings = SiteSetting::getReferralSettings();

        return response()->json([
            'status'  => true,
            'message' => 'Referral program details retrieved successfully.',
            'data'    => [
                'is_enabled'               => (bool) $settings['is_enabled'],
                'reward_mode'              => $settings['reward_mode'],
                'referrer_reward_days'     => (int) $settings['referrer_reward_days'],
                'friend_reward_days'       => (int) $settings['friend_reward_days'],
                'friend_trigger'           => $settings['friend_trigger'],
                'referrer_trigger'         => $settings['referrer_trigger'],
                'min_profile_completion'   => (int) $settings['min_profile_completion'],
                'require_photo_for_reward' => (bool) $settings['require_photo_for_reward'],
                'monthly_referrer_cap'     => (int) $settings['monthly_referrer_cap'],
            ],
        ]);
    }

    /**
     * Validate a Referral Code before/during Signup
     * GET /api/v1/referrals/validate/{code}
     * POST /api/v1/referrals/validate
     */
    public function validateCode(Request $request, ?string $code = null): JsonResponse
    {
        $inputCode = $code ?? (string) ($request->input('code') ?? $request->input('referral_code') ?? '');
        $normalized = $this->referralService->normalizeCode($inputCode);

        $settings = SiteSetting::getReferralSettings();
        if (!$settings['is_enabled']) {
            return response()->json([
                'status'  => false,
                'message' => 'Referral program is currently disabled.',
            ], 400);
        }

        if ($normalized === '') {
            return response()->json([
                'status'  => false,
                'message' => 'Please enter a referral code.',
            ], 422);
        }

        $referrer = $this->referralService->resolveReferrerByCode($normalized);
        if (!$referrer) {
            return response()->json([
                'status'  => false,
                'message' => 'Invalid or inactive referral code.',
            ], 404);
        }

        return response()->json([
            'status'  => true,
            'message' => 'Referral code is valid!',
            'data'    => [
                'referral_code'      => $referrer->referral_code,
                'referrer_name'      => $referrer->name,
                'friend_reward_days' => (int) $settings['friend_reward_days'],
                'reward_mode'        => $settings['reward_mode'],
            ],
        ]);
    }

    /**
     * Get Authenticated User's Referral Code, Share Info, Stats & Referral History
     * GET /api/v1/referrals
     */
    public function index(Request $request): JsonResponse
    {
        $summary = $this->referralService->getUserReferralSummary($request->user());

        return response()->json([
            'status'  => true,
            'message' => 'Referral summary retrieved successfully.',
            'data'    => $summary,
        ]);
    }

    /**
     * Apply a Referral Code Post-Signup
     * POST /api/v1/referrals/apply
     */
    public function apply(Request $request): JsonResponse
    {
        $request->validate([
            'referral_code'      => 'required_without:code|nullable|string|max:20',
            'code'               => 'required_without:referral_code|nullable|string|max:20',
            'device_fingerprint' => 'nullable|string|max:128',
            'device_id'          => 'nullable|string|max:128',
        ]);

        $code = (string) ($request->input('referral_code') ?? $request->input('code'));
        $result = $this->referralService->applyReferralCodePostSignup($request->user(), $code, [
            'ip_address'         => $request->ip(),
            'device_fingerprint' => $request->input('device_fingerprint') ?? $request->input('device_id'),
        ]);

        if (!$result['ok']) {
            return response()->json([
                'status'  => false,
                'message' => $result['message'],
            ], 422);
        }

        return response()->json([
            'status'  => true,
            'message' => $result['message'],
            'data'    => [
                'referral' => $result['referral'],
            ],
        ]);
    }
}
