<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\State;
use App\Models\City;
use Illuminate\Http\Request;

class LocationController extends Controller
{
    /**
     * Get India states and cities list
     * 
     * @return \Illuminate\Http\JsonResponse
     */
    public function getIndiaLocations(Request $request)
    {
        try {
            $states = State::with('cities')->get();

            return response()->json([
                'success' => true,
                'data' => [
                    'name' => 'India',
                    'states' => $states
                ],
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to load location data: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Get only states list with search
     * 
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function getStates(Request $request)
    {
        try {
            $search = $request->query('search');

            $query = State::query();

            if ($search) {
                $query->where('name', 'LIKE', "%{$search}%")
                    ->orWhere('state_code', 'LIKE', "%{$search}%");
            }

            $states = $query->get();

            return response()->json([
                'success' => true,
                'data' => $states,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to load states: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Get cities for a specific state with search
     * 
     * @param Request $request
     * @param int $stateId
     * @return \Illuminate\Http\JsonResponse
     */
    public function getCitiesByState(Request $request, $stateId)
    {
        try {
            $state = State::find($stateId);

            if (!$state) {
                return response()->json([
                    'success' => false,
                    'message' => 'State not found',
                ], 404);
            }

            $search = $request->query('search');
            $query = $state->cities();

            if ($search) {
                $query->where('name', 'LIKE', "%{$search}%");
            }

            $cities = $query->get();

            return response()->json([
                'success' => true,
                'state' => [
                    'id' => $state->id,
                    'name' => $state->name,
                    'state_code' => $state->state_code,
                ],
                'cities' => $cities,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to load cities: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Get a specific state by ID
     * 
     * @param int $stateId
     * @return \Illuminate\Http\JsonResponse
     */
    public function getStateById($stateId)
    {
        try {
            $state = State::with('cities')->find($stateId);

            if (!$state) {
                return response()->json([
                    'success' => false,
                    'message' => 'State not found',
                ], 404);
            }

            return response()->json([
                'success' => true,
                'data' => $state,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to load state: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Get a specific city by ID
     * 
     * @param int $cityId
     * @return \Illuminate\Http\JsonResponse
     */
    public function getCityById($cityId)
    {
        try {
            $city = City::with('state')->find($cityId);

            if (!$city) {
                return response()->json([
                    'success' => false,
                    'message' => 'City not found',
                ], 404);
            }

            return response()->json([
                'success' => true,
                'data' => $city,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to load city: ' . $e->getMessage(),
            ], 500);
        }
    }
}
