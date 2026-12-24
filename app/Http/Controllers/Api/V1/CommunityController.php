<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Community;
use App\Models\Religion;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Validator;

class CommunityController extends Controller
{
    /**
     * Get list of active communities
     * GET /api/v1/communities
     */
    public function index(Request $request): JsonResponse
    {
        $query = Community::query();

        // Optional active filter (default active only)
        if ($request->has('is_active')) {
            $query->where('is_active', filter_var($request->is_active, FILTER_VALIDATE_BOOLEAN));
        } else {
            $query->where('is_active', true);
        }

        // Filter by Religion ID or Religion Name
        if ($request->filled('religion_id')) {
            $query->where('religion_id', $request->religion_id);
        } elseif ($request->filled('religion')) {
            $religionSearch = $request->religion;
            $query->whereHas('religion', function ($q) use ($religionSearch) {
                if (is_numeric($religionSearch)) {
                    $q->where('id', $religionSearch);
                } else {
                    $q->where('name', 'like', "%{$religionSearch}%");
                }
            });
        }

        // Search by Community Name
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where('name', 'like', "%{$search}%");
        }

        // Eager load religion if requested
        if ($request->boolean('with_religion')) {
            $query->with('religion:id,name');
        }

        $query->orderBy('sort_order')->orderBy('name');

        if ($request->boolean('paginate')) {
            $perPage = (int) $request->get('per_page', 20);
            $communities = $query->paginate($perPage);

            return response()->json([
                'status'  => true,
                'message' => 'Communities retrieved successfully.',
                'data'    => [
                    'communities'  => $communities->items(),
                    'current_page' => $communities->currentPage(),
                    'last_page'    => $communities->lastPage(),
                    'per_page'     => $communities->perPage(),
                    'total'        => $communities->total(),
                ],
            ]);
        }

        $communities = $query->get();

        return response()->json([
            'status'  => true,
            'message' => 'Communities retrieved successfully.',
            'count'   => $communities->count(),
            'data'    => [
                'communities' => $communities,
            ],
        ]);
    }

    /**
     * Get details of a single community by ID or Name/Slug
     * GET /api/v1/communities/{community}
     */
    public function show(string|int $community): JsonResponse
    {
        $communityModel = is_numeric($community)
            ? Community::find($community)
            : Community::where('name', $community)->orWhere('slug', $community)->first();

        if (!$communityModel) {
            return response()->json([
                'status'  => false,
                'message' => 'Community not found.',
            ], 404);
        }

        $communityModel->load('religion:id,name');

        return response()->json([
            'status'  => true,
            'message' => 'Community details retrieved successfully.',
            'data'    => [
                'community' => $communityModel,
            ],
        ]);
    }

    /**
     * Create a new community under a religion (Admin endpoint)
     * POST /api/v1/communities
     */
    public function store(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'religion_id' => 'required|exists:religions,id',
            'name'        => 'required|string|max:255',
            'slug'        => 'nullable|string|max:255',
            'sort_order'  => 'nullable|integer',
            'is_active'   => 'nullable|boolean',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status'  => false,
                'message' => 'Validation error.',
                'errors'  => $validator->errors(),
            ], 422);
        }

        $name = trim($request->name);
        $slug = $request->filled('slug') ? Str::slug($request->slug) : Str::slug($name);

        $community = Community::create([
            'religion_id' => $request->religion_id,
            'name'        => $name,
            'slug'        => $slug,
            'sort_order'  => $request->sort_order ?? 0,
            'is_active'   => $request->boolean('is_active', true),
            'created_by'  => $request->user()?->id,
        ]);

        $community->load('religion:id,name');

        return response()->json([
            'status'  => true,
            'message' => 'Community created successfully.',
            'data'    => [
                'community' => $community,
            ],
        ], 201);
    }

    /**
     * Update an existing community (Admin endpoint)
     * PUT/PATCH /api/v1/communities/{id}
     */
    public function update(Request $request, int $id): JsonResponse
    {
        $community = Community::find($id);

        if (!$community) {
            return response()->json([
                'status'  => false,
                'message' => 'Community not found.',
            ], 404);
        }

        $validator = Validator::make($request->all(), [
            'religion_id' => 'sometimes|required|exists:religions,id',
            'name'        => 'sometimes|required|string|max:255',
            'slug'        => 'nullable|string|max:255',
            'sort_order'  => 'nullable|integer',
            'is_active'   => 'nullable|boolean',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status'  => false,
                'message' => 'Validation error.',
                'errors'  => $validator->errors(),
            ], 422);
        }

        $updateData = [];
        if ($request->has('religion_id')) {
            $updateData['religion_id'] = $request->religion_id;
        }
        if ($request->has('name')) {
            $updateData['name'] = trim($request->name);
            if (!$request->has('slug')) {
                $updateData['slug'] = Str::slug($request->name);
            }
        }
        if ($request->has('slug')) {
            $updateData['slug'] = Str::slug($request->slug);
        }
        if ($request->has('sort_order')) {
            $updateData['sort_order'] = $request->sort_order;
        }
        if ($request->has('is_active')) {
            $updateData['is_active'] = $request->boolean('is_active');
        }
        $updateData['updated_by'] = $request->user()?->id;

        $community->update($updateData);
        $community->load('religion:id,name');

        return response()->json([
            'status'  => true,
            'message' => 'Community updated successfully.',
            'data'    => [
                'community' => $community,
            ],
        ]);
    }

    /**
     * Delete a community (Admin endpoint)
     * DELETE /api/v1/communities/{id}
     */
    public function destroy(int $id): JsonResponse
    {
        $community = Community::find($id);

        if (!$community) {
            return response()->json([
                'status'  => false,
                'message' => 'Community not found.',
            ], 404);
        }

        $community->delete();

        return response()->json([
            'status'  => true,
            'message' => 'Community deleted successfully.',
        ]);
    }
}
