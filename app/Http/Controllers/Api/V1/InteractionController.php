<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\BlockedUser;
use App\Models\Report;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class InteractionController extends Controller
{
    /**
     * Block a User
     * POST /api/v1/users/{userId}/block
     */
    public function block(Request $request, int $userId): JsonResponse
    {
        /** @var User $authUser */
        $authUser = $request->user();

        if ($authUser->id === $userId) {
            return response()->json([
                'status'  => false,
                'message' => 'You cannot block yourself.',
            ], 400);
        }

        $targetUser = User::find($userId);
        if (!$targetUser) {
            return response()->json([
                'status'  => false,
                'message' => 'User not found.',
            ], 404);
        }

        BlockedUser::firstOrCreate([
            'user_id'    => $authUser->id,
            'blocked_id' => $targetUser->id,
        ], [
            'reason' => $request->reason ?? 'User blocked via mobile app',
        ]);

        return response()->json([
            'status'  => true,
            'message' => 'User blocked successfully.',
        ]);
    }

    /**
     * Unblock a User
     * DELETE /api/v1/users/{userId}/block
     */
    public function unblock(Request $request, int $userId): JsonResponse
    {
        /** @var User $authUser */
        $authUser = $request->user();

        $blockedRecord = BlockedUser::where('user_id', $authUser->id)
            ->where('blocked_id', $userId)
            ->first();

        if (!$blockedRecord) {
            return response()->json([
                'status'  => false,
                'message' => 'User is not blocked.',
            ], 404);
        }

        $blockedRecord->delete();

        return response()->json([
            'status'  => true,
            'message' => 'User unblocked successfully.',
        ]);
    }

    /**
     * Report a Profile
     * POST /api/v1/reports
     */
    public function report(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'reported_user_id' => 'required|integer|exists:users,id',
            'reason'           => 'required|string|max:100',
            'details'          => 'nullable|string|max:1000',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status'  => false,
                'message' => 'Validation Error',
                'errors'  => $validator->errors(),
            ], 422);
        }

        /** @var User $authUser */
        $authUser = $request->user();

        if ($authUser->id === (int) $request->reported_user_id) {
            return response()->json([
                'status'  => false,
                'message' => 'You cannot report yourself.',
            ], 400);
        }

        $report = Report::create([
            'reporter_id' => $authUser->id,
            'reported_id' => $request->reported_user_id,
            'reason'      => $request->reason,
            'description' => $request->details,
            'status'      => 'pending',
        ]);

        return response()->json([
            'status'  => true,
            'message' => 'Report submitted successfully. Our moderation team will review it.',
            'data'    => [
                'report_id' => $report->id,
            ],
        ], 201);
    }

    /**
     * Get List of Blocked Users
     * GET /api/v1/blocked-users
     * GET /api/v1/users/blocked
     */
    public function blockedUsers(Request $request): JsonResponse
    {
        /** @var User $authUser */
        $authUser = $request->user();

        $blocked = BlockedUser::with(['blockedUser.profile', 'blockedUser.primaryPhoto'])
            ->where('user_id', $authUser->id)
            ->latest()
            ->paginate(15);

        $items = collect($blocked->items())->map(function (BlockedUser $record) {
            $user = $record->blockedUser;
            return [
                'id'         => $record->id,
                'blocked_at' => $record->created_at?->toIso8601String(),
                'user'       => $user ? [
                    'id'                  => $user->id,
                    'public_id'           => $user->public_id,
                    'profile_id'          => $user->profile_id,
                    'name'                => $user->name,
                    'gender'              => $user->gender,
                    'photo_url'           => $user->photo_url,
                    'is_verified_profile' => (bool) $user->is_verified_profile,
                    'profile'             => $user->profile,
                ] : null,
            ];
        });

        return response()->json([
            'status' => true,
            'data'   => [
                'blocked_users' => $items,
                'current_page'  => $blocked->currentPage(),
                'last_page'     => $blocked->lastPage(),
                'total'         => $blocked->total(),
            ],
        ]);
    }

    /**
     * Report User (by Route Parameter)
     * POST /api/v1/users/{userId}/report
     */
    public function reportUser(Request $request, int $userId): JsonResponse
    {
        $request->merge(['reported_user_id' => $userId]);
        return $this->report($request);
    }
}
