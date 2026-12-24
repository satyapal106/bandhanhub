<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\AuthNextAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Account\DeactivateAccountRequest;
use App\Http\Requests\Account\PermanentDeleteAccountRequest;
use App\Http\Requests\Account\ReactivateAccountRequest;
use App\Models\User;
use App\Services\Account\AccountDeactivationService;
use App\Services\Account\AccountDeletionService;
use App\Services\Account\AccountReactivationService;
use App\Services\OtpService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AccountLifecycleController extends Controller
{
    public function __construct(
        protected AccountDeactivationService $deactivationService,
        protected AccountReactivationService $reactivationService,
        protected AccountDeletionService $deletionService,
        protected OtpService $otpService
    ) {}

    /**
     * Temporarily deactivate authenticated user's account.
     * POST /api/v1/account/deactivate
     */
    public function deactivate(DeactivateAccountRequest $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        try {
            $this->deactivationService->deactivate($user, $request->input('reason'));

            return response()->json([
                'status'  => true,
                'message' => 'Your account has been temporarily deactivated. All active sessions have been signed out.',
                'data'    => [
                    'account_status' => 'deactivated',
                ],
            ], 200);
        } catch (\Throwable $e) {
            return response()->json([
                'status'  => false,
                'message' => $e->getMessage() ?: 'Could not deactivate account.',
            ], 400);
        }
    }

    /**
     * Explicitly confirm and reactivate a temporarily deactivated account.
     * POST /api/v1/account/reactivate
     */
    public function reactivate(ReactivateAccountRequest $request): JsonResponse
    {
        $rawPhone = (string) ($request->input('phone') ?? $request->input('mobile') ?? '');
        $deviceName = (string) ($request->input('device_name') ?: $request->header('User-Agent', 'mobile_app'));

        $res = $this->reactivationService->reactivate(
            $rawPhone,
            (string) $request->input('reactivation_token'),
            $request->input('challenge_id'),
            $deviceName
        );

        if (!$res['ok']) {
            return response()->json([
                'status'      => false,
                'next_action' => $res['code'] ?? null,
                'message'     => $res['message'],
            ], $res['status']);
        }

        /** @var User $user */
        $user = $res['user'];
        $authController = app(AuthController::class);

        return response()->json([
            'status'  => true,
            'message' => $res['message'],
            'data'    => [
                'next_action' => AuthNextAction::LOGIN_SUCCESS->value,
                'token'       => $res['token'],
                'token_type'  => 'Bearer',
                'user'        => $authController->formatUserResponse($user, true),
            ],
        ], 200);
    }

    /**
     * Send dedicated OTP bound to the authenticated user for permanent account deletion.
     * POST /api/v1/account/delete/send-otp
     */
    public function sendDeletionOtp(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $phone = $user->active_phone ?: User::normalizePhoneValue($user->phone);

        if (strlen($phone) !== 10) {
            return response()->json([
                'status'  => false,
                'message' => 'A valid registered mobile number is required to verify account deletion.',
            ], 422);
        }

        $issued = $this->otpService->issueChallenge(
            $phone,
            'account_deletion',
            $user,
            $request->ip(),
            $request->userAgent(),
            true
        );

        if (!$issued['ok']) {
            return response()->json([
                'status'      => false,
                'retry_after' => $issued['retry_after'] ?? null,
                'message'     => $issued['message'],
            ], $issued['status']);
        }

        return response()->json([
            'status'  => true,
            'message' => 'Account deletion verification OTP sent to your registered mobile number.',
            'data'    => [
                'challenge_id'            => $issued['challenge_id'],
                'phone'                   => $issued['phone'],
                'purpose'                 => 'account_deletion',
                'expires_in_seconds'      => $issued['expires_in_seconds'],
                'expires_in_minutes'      => $issued['expires_in_minutes'],
                'resend_cooldown_seconds' => $issued['resend_cooldown_seconds'],
                'sms_status'              => $issued['sms_status'],
            ],
        ], 200);
    }

    /**
     * Permanently delete authenticated user's account after dedicated OTP & explicit confirmation.
     * POST /api/v1/account/delete | DELETE /api/v1/account | DELETE /api/v1/profile
     */
    public function deleteAccount(PermanentDeleteAccountRequest $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $phone = $user->active_phone ?: User::normalizePhoneValue($user->phone);

        $verified = $this->otpService->verifyChallenge(
            $phone,
            (string) $request->input('otp'),
            'account_deletion',
            $request->input('challenge_id'),
            $user->id
        );

        if (!$verified['ok']) {
            return response()->json([
                'status'             => false,
                'attempts_remaining' => $verified['attempts_remaining'] ?? null,
                'message'            => $verified['message'],
            ], $verified['status']);
        }

        $res = $this->deletionService->executePermanentDeletion(
            $user,
            $request->input('reason_code'),
            $request->input('reason'),
            $user
        );

        if (!$res['ok']) {
            return response()->json([
                'status'  => false,
                'message' => $res['message'],
            ], $res['status']);
        }

        return response()->json([
            'status'  => true,
            'message' => $res['message'],
            'data'    => [
                'permanently_deleted' => true,
            ],
        ], 200);
    }
}
