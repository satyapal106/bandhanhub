<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\City;
use App\Models\Country;
use App\Models\State;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class LocationController extends Controller
{
    /**
     * Get List of Active Countries
     * GET /api/v1/locations/countries
     * GET /api/v1/countries
     */
    public function countries(Request $request): JsonResponse
    {
        $query = Country::where('is_active', true);

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('code', 'like', "%{$search}%")
                  ->orWhere('phone_code', 'like', "%{$search}%");
            });
        }

        $countries = $query->orderBy('sort_order')
            ->orderBy('name')
            ->get(['id', 'name', 'code', 'phone_code', 'is_active', 'sort_order']);

        return response()->json([
            'status'  => true,
            'message' => 'Countries retrieved successfully.',
            'count'   => $countries->count(),
            'data'    => [
                'countries' => $countries,
            ],
        ]);
    }

    /**
     * Get Country details by ID, Name or Code
     * GET /api/v1/countries/{country}
     */
    public function showCountry(string|int $country): JsonResponse
    {
        $countryModel = is_numeric($country)
            ? Country::find($country)
            : Country::where('code', $country)->orWhere('name', $country)->first();

        if (!$countryModel) {
            return response()->json([
                'status'  => false,
                'message' => 'Country not found.',
            ], 404);
        }

        $countryModel->load(['states' => function ($q) {
            $q->where('is_active', true)->orderBy('sort_order')->orderBy('name');
        }]);

        return response()->json([
            'status'  => true,
            'message' => 'Country details retrieved successfully.',
            'data'    => [
                'country' => $countryModel,
            ],
        ]);
    }

    /**
     * Get Active States for a Country
     * GET /api/v1/locations/states/{country}
     */
    public function states(Request $request, string|int $country): JsonResponse
    {
        $countryModel = is_numeric($country)
            ? Country::find($country)
            : Country::where('name', $country)->orWhere('code', $country)->first();

        if (!$countryModel) {
            return response()->json([
                'status'  => false,
                'message' => 'Country not found.',
            ], 404);
        }

        $states = State::where('country_id', $countryModel->id)
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get(['id', 'name']);

        return response()->json([
            'status' => true,
            'data'   => [
                'country' => ['id' => $countryModel->id, 'name' => $countryModel->name],
                'states'  => $states,
            ],
        ]);
    }

    /**
     * Get Active Cities for a State
     * GET /api/v1/locations/cities/{state}
     */
    public function cities(Request $request, string|int $state): JsonResponse
    {
        $stateModel = is_numeric($state)
            ? State::find($state)
            : State::where('name', $state)->first();

        if (!$stateModel) {
            return response()->json([
                'status'  => false,
                'message' => 'State not found.',
            ], 404);
        }

        $cities = City::where('state_id', $stateModel->id)
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get(['id', 'name']);

        return response()->json([
            'status' => true,
            'data'   => [
                'state'  => ['id' => $stateModel->id, 'name' => $stateModel->name],
                'cities' => $cities,
            ],
        ]);
    }
}
