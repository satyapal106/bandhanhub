<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\ProfileVisitor;
use App\Models\User;
use App\Services\ProfileVisibilityService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class VisitorController extends Controller
{
    /**
     * Get List of Users Who Viewed My Profile
     * GET /api/v1/visitors
     */
    public function index(Request $request): JsonResponse
    {
        /** @var User $authUser */
        $authUser = $request->user();

        $visitorsQuery = ProfileVisitor::with(['visitor.profile', 'visitor.primaryPhoto'])
            ->where('profile_owner_id', $authUser->id);

        if (!$authUser->isAdmin()) {
            $visitorsQuery->whereHas('visitor', fn($q) => $q->operableMembers());
        } else {
            $visitorsQuery->whereHas('visitor', fn($q) => $q->whereNull('deleted_at')->where('status', 'active')->where('is_active', true));
        }

        $visitors = (clone $visitorsQuery)
            ->orderByDesc('updated_at')
            ->paginate(15);

        $visibilityService = app(ProfileVisibilityService::class);
        $items = collect($visitors->items())->map(function (ProfileVisitor $visit) use ($authUser, $visibilityService) {
            $visitorUser = $visit->visitor;
            if (!$visitorUser || !$visitorUser->isOperable() || strtolower(trim((string) $visitorUser->name)) === 'deleted user') {
                return null;
            }
            $privacyFlags = $visitorUser ? $visibilityService->getPrivacyFlagsForViewer($authUser, $visitorUser) : [];
            $maskedProfile = ($visitorUser && $visitorUser->profile)
                ? $visibilityService->maskProfileFields($authUser, $visitorUser, $visitorUser->profile->toArray())
                : null;
            return [
                'id'         => $visit->id,
                'visited_at' => $visit->updated_at?->toIso8601String(),
                'user'       => $visitorUser ? array_merge([
                    'id'                  => $visitorUser->id,
                    'public_id'           => $visitorUser->public_id,
                    'profile_id'          => $visitorUser->profile_id,
                    'name'                => $visitorUser->name,
                    'gender'              => $visitorUser->gender,
                    'photo_url'           => $visibilityService->getViewerPhotoUrl($authUser, $visitorUser),
                    'is_verified_profile' => $visitorUser->is_verified_profile,
                    'profile'             => $maskedProfile,
                ], $privacyFlags) : null,
            ];
        })->filter()->values();

        return response()->json([
            'status' => true,
            'data'   => [
                'visitors'     => $items,
                'total_visits' => $visitorsQuery->count(),
                'current_page' => $visitors->currentPage(),
                'last_page'    => $visitors->lastPage(),
                'total'        => $visitors->total(),
            ],
        ]);
    }

    /**
     * Clear / Delete All Visitor Logs
     * DELETE /api/v1/visitors
     */
    public function clear(Request $request): JsonResponse
    {
        /** @var User $authUser */
        $authUser = $request->user();

        ProfileVisitor::where('profile_owner_id', $authUser->id)->delete();

        return response()->json([
            'status'  => true,
            'message' => 'Profile visitor history cleared successfully.',
        ]);
    }
}
