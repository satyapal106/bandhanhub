<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\SuccessStory;
use Illuminate\Http\JsonResponse;

class SuccessStoryController extends Controller
{
    /**
     * Get Published Success Stories
     * GET /api/v1/success-stories
     */
    public function index(): JsonResponse
    {
        $stories = SuccessStory::published()
            ->latest()
            ->paginate(15);

        $items = collect($stories->items())->map(function (SuccessStory $story) {
            return [
                'id'            => $story->id,
                'title'         => $story->title,
                'story'         => $story->story,
                'couple_photo'  => $story->couple_photo_url,
                'city'          => $story->city,
                'marriage_date' => $story->marriage_date?->toDateString(),
                'is_featured'   => (bool) $story->is_featured,
            ];
        });

        return response()->json([
            'status' => true,
            'data'   => [
                'stories'      => $items,
                'current_page' => $stories->currentPage(),
                'last_page'    => $stories->lastPage(),
                'total'        => $stories->total(),
            ],
        ]);
    }
}
