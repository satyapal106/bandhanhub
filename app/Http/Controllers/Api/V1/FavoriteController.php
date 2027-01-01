<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Favorite;
use App\Models\User;
use App\Services\ProfileVisibilityService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class FavoriteController extends Controller
{
    /**
     * Get List of Shortlisted / Favorited Profiles
     * GET /api/v1/favorites
     */
    public function index(Request $request): JsonResponse
    {
        /** @var User $authUser */
        $authUser = $request->user();

        $favoritesQuery = Favorite::with(['favoriteUser.profile', 'favoriteUser.primaryPhoto'])
            ->where('user_id', $authUser->id);

        if (!$authUser->isAdmin()) {
            $favoritesQuery->whereHas('favoriteUser', fn($q) => $q->operableMembers());
        } else {
            $favoritesQuery->whereHas('favoriteUser', fn($q) => $q->whereNull('deleted_at')->where('status', 'active')->where('is_active', true));
        }

        $favorites = $favoritesQuery
            ->latest()
            ->paginate(15);

        $visibilityService = app(ProfileVisibilityService::class);
        $items = collect($favorites->items())->map(function (Favorite $favorite) use ($authUser, $visibilityService) {
            $favUser = $favorite->favoriteUser;
            if (!$favUser || !$favUser->isOperable() || strtolower(trim((string) $favUser->name)) === 'deleted user') {
                return null;
            }
            $privacyFlags = $favUser ? $visibilityService->getPrivacyFlagsForViewer($authUser, $favUser) : [];
            $maskedProfile = ($favUser && $favUser->profile)
                ? $visibilityService->maskProfileFields($authUser, $favUser, $favUser->profile->toArray())
                : null;
            return [
                'id'         => $favorite->id,
                'created_at' => $favorite->created_at?->toIso8601String(),
                'user'       => $favUser ? array_merge([
                    'id'                  => $favUser->id,
                    'public_id'           => $favUser->public_id,
                    'profile_id'          => $favUser->profile_id,
                    'name'                => $favUser->name,
                    'gender'              => $favUser->gender,
                    'photo_url'           => $visibilityService->getViewerPhotoUrl($authUser, $favUser),
                    'is_verified_profile' => $favUser->is_verified_profile,
                    'profile'             => $maskedProfile,
                ], $privacyFlags) : null,
            ];
        })->filter()->values();

        return response()->json([
            'status' => true,
            'data'   => [
                'favorites'    => $items,
                'current_page' => $favorites->currentPage(),
                'last_page'    => $favorites->lastPage(),
                'total'        => $favorites->total(),
            ],
        ]);
    }

    /**
     * Toggle Shortlist / Favorite Profile
     * POST /api/v1/favorites/{userId}
     */
    public function toggle(Request $request, int $userId): JsonResponse
    {
        /** @var User $authUser */
        $authUser = $request->user();

        if ($authUser->id === $userId) {
            return response()->json([
                'status'  => false,
                'message' => 'You cannot shortlist yourself.',
            ], 400);
        }

        $targetUser = User::find($userId);
        if (!$targetUser || !$targetUser->isOperable() || $targetUser->isAdmin()) {
            return response()->json([
                'status'  => false,
                'message' => 'Target profile is not available.',
            ], 404);
        }

        $existing = Favorite::where('user_id', $authUser->id)
            ->where('favorite_user_id', $targetUser->id)
            ->first();

        if ($existing) {
            $existing->delete();
            return response()->json([
                'status'       => true,
                'is_favorited' => false,
                'message'      => 'Profile removed from shortlist.',
            ]);
        }

        Favorite::create([
            'user_id'          => $authUser->id,
            'favorite_user_id' => $targetUser->id,
        ]);

        return response()->json([
            'status'       => true,
            'is_favorited' => true,
            'message'      => 'Profile added to shortlist.',
        ], 201);
    }
}
