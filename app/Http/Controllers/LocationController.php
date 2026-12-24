<?php

namespace App\Http\Controllers;

use App\Models\Country;
use App\Models\State;
use App\Models\City;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class LocationController extends Controller
{
    /**
     * Get list of active countries
     */
    public function countries(): JsonResponse
    {
        $countries = Country::where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get(['id', 'name', 'code', 'phone_code']);

        return response()->json([
            'success' => true,
            'data' => $countries,
        ]);
    }

    /**
     * Get active states for a given country (by ID or country name)
     */
    public function states(Request $request, string|int $country): JsonResponse
    {
        $countryModel = is_numeric($country)
            ? Country::find($country)
            : Country::where('name', $country)->orWhere('code', $country)->first();

        if (!$countryModel) {
            return response()->json(['success' => false, 'data' => []], 404);
        }

        $states = State::where('country_id', $countryModel->id)
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get(['id', 'name']);

        return response()->json([
            'success' => true,
            'country' => ['id' => $countryModel->id, 'name' => $countryModel->name],
            'data' => $states,
        ]);
    }

    /**
     * Get active cities for a given state (by ID or state name)
     */
    public function cities(Request $request, string|int $state): JsonResponse
    {
        $stateModel = is_numeric($state)
            ? State::find($state)
            : State::where('name', $state)->first();

        if (!$stateModel) {
            return response()->json(['success' => false, 'data' => []], 404);
        }

        $cities = City::where('state_id', $stateModel->id)
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get(['id', 'name']);

        return response()->json([
            'success' => true,
            'state' => ['id' => $stateModel->id, 'name' => $stateModel->name],
            'data' => $cities,
        ]);
    }
}
