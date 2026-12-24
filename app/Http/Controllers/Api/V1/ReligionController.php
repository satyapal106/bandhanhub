<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Community;
use App\Models\Religion;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class ReligionController extends Controller
{
    /**
     * Get list of active religions
     * GET /api/v1/religions
     */
    public function index(Request $request): JsonResponse
    {
        $query = Religion::query();

        // Optional active filter (default: active only, unless explicitly requesting all)
        if ($request->has('is_active')) {
            $query->where('is_active', filter_var($request->is_active, FILTER_VALIDATE_BOOLEAN));
        } else {
            $query->where('is_active', true);
        }

        // Search by name
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where('name', 'like', "%{$search}%");
        }

        // Include community count if requested
        if ($request->boolean('with_count')) {
            $query->withCount(['communities' => function ($q) {
                $q->where('is_active', true);
            }]);
        }

        // Include nested communities list if requested
        if ($request->boolean('with_communities')) {
            $query->with(['communities' => function ($q) {
                $q->where('is_active', true)->orderBy('sort_order')->orderBy('name');
            }]);
        }

        $query->orderBy('sort_order')->orderBy('name');

        if ($request->boolean('paginate')) {
            $perPage = (int) $request->get('per_page', 15);
            $religions = $query->paginate($perPage);

            return response()->json([
                'status'  => true,
                'message' => 'Religions retrieved successfully.',
                'data'    => [
                    'religions'    => $religions->items(),
                    'current_page' => $religions->currentPage(),
                    'last_page'    => $religions->lastPage(),
                    'per_page'     => $religions->perPage(),
                    'total'        => $religions->total(),
                ],
            ]);
        }

        $religions = $query->get();

        return response()->json([
            'status'  => true,
            'message' => 'Religions retrieved successfully.',
            'count'   => $religions->count(),
            'data'    => [
                'religions' => $religions,
            ],
        ]);
    }

    /**
     * Get religion details by ID or Name
     * GET /api/v1/religions/{religion}
     */
    public function show(string|int $religion): JsonResponse
    {
        $religionModel = is_numeric($religion)
            ? Religion::find($religion)
            : Religion::where('name', $religion)->first();

        if (!$religionModel) {
            return response()->json([
                'status'  => false,
                'message' => 'Religion not found.',
            ], 404);
        }

        $religionModel->load(['communities' => function ($q) {
            $q->where('is_active', true)->orderBy('sort_order')->orderBy('name');
        }]);

        return response()->json([
            'status'  => true,
            'message' => 'Religion details retrieved successfully.',
            'data'    => [
                'religion' => $religionModel,
            ],
        ]);
    }

    /**
     * Get communities belonging to a specific religion
     * GET /api/v1/religions/{religion}/communities
     */
    public function communities(Request $request, string|int $religion): JsonResponse
    {
        $religionModel = is_numeric($religion)
            ? Religion::find($religion)
            : Religion::where('name', $religion)->first();

        if (!$religionModel) {
            return response()->json([
                'status'  => false,
                'message' => 'Religion not found.',
            ], 404);
        }

        $query = Community::where('religion_id', $religionModel->id)
            ->where('is_active', true);

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where('name', 'like', "%{$search}%");
        }

        $communities = $query->orderBy('sort_order')
            ->orderBy('name')
            ->get(['id', 'religion_id', 'name', 'slug', 'is_active', 'sort_order']);

        return response()->json([
            'status'  => true,
            'message' => 'Communities retrieved successfully.',
            'count'   => $communities->count(),
            'data'    => [
                'religion'    => [
                    'id'   => $religionModel->id,
                    'name' => $religionModel->name,
                ],
                'communities' => $communities,
            ],
        ]);
    }

    /**
     * Create a new religion (Admin endpoint)
     * POST /api/v1/religions
     */
    public function store(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'name'       => 'required|string|max:255|unique:religions,name',
            'sort_order' => 'nullable|integer',
            'is_active'  => 'nullable|boolean',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status'  => false,
                'message' => 'Validation error.',
                'errors'  => $validator->errors(),
            ], 422);
        }

        $religion = Religion::create([
            'name'       => trim($request->name),
            'sort_order' => $request->sort_order ?? 0,
            'is_active'  => $request->boolean('is_active', true),
            'created_by' => $request->user()?->id,
        ]);

        return response()->json([
            'status'  => true,
            'message' => 'Religion created successfully.',
            'data'    => [
                'religion' => $religion,
            ],
        ], 201);
    }

    /**
     * Update an existing religion (Admin endpoint)
     * PUT/PATCH /api/v1/religions/{id}
     */
    public function update(Request $request, int $id): JsonResponse
    {
        $religion = Religion::find($id);

        if (!$religion) {
            return response()->json([
                'status'  => false,
                'message' => 'Religion not found.',
            ], 404);
        }

        $validator = Validator::make($request->all(), [
            'name'       => 'sometimes|required|string|max:255|unique:religions,name,' . $id,
            'sort_order' => 'nullable|integer',
            'is_active'  => 'nullable|boolean',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status'  => false,
                'message' => 'Validation error.',
                'errors'  => $validator->errors(),
            ], 422);
        }

        $updateData = [];
        if ($request->has('name')) {
            $updateData['name'] = trim($request->name);
        }
        if ($request->has('sort_order')) {
            $updateData['sort_order'] = $request->sort_order;
        }
        if ($request->has('is_active')) {
            $updateData['is_active'] = $request->boolean('is_active');
        }
        $updateData['updated_by'] = $request->user()?->id;

        $religion->update($updateData);

        return response()->json([
            'status'  => true,
            'message' => 'Religion updated successfully.',
            'data'    => [
                'religion' => $religion->fresh(),
            ],
        ]);
    }

    /**
     * Delete a religion (Admin endpoint)
     * DELETE /api/v1/religions/{id}
     */
    public function destroy(int $id): JsonResponse
    {
        $religion = Religion::find($id);

        if (!$religion) {
            return response()->json([
                'status'  => false,
                'message' => 'Religion not found.',
            ], 404);
        }

        // Check if community depends on this religion
        if ($religion->communities()->count() > 0) {
            return response()->json([
                'status'  => false,
                'message' => 'Cannot delete religion because it has associated communities.',
            ], 422);
        }

        $religion->delete();

        return response()->json([
            'status'  => true,
            'message' => 'Religion deleted successfully.',
        ]);
    }
}
