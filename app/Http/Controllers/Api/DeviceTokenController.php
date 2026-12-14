<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\DeviceToken;
use App\Services\FcmService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class DeviceTokenController extends Controller
{
    public function __construct(
        private FcmService $fcmService
    ) {
    }

    /**
     * Register a new device token.
     */
    public function register(Request $request): JsonResponse
    {
        try {
            $validated = $request->validate([
                'device_token' => 'required|string|min:100',
                'device_type' => 'required|in:android,ios',
                'device_info' => 'nullable|array',
            ]);

            $userId = Auth::id();

            // Validate token format
            if (!$this->fcmService->validateToken($validated['device_token'])) {
                return response()->json([
                    'success' => false,
                    'message' => 'Invalid device token format',
                ], 422);
            }

            // Ensure this token is not active for anyone else
            DeviceToken::where('device_token', $validated['device_token'])->delete();

            // Delete all existing device tokens for this user to ensure only one active token
            DeviceToken::where('user_id', $userId)->delete();

            // Create new device token for this user
            $deviceToken = DeviceToken::create([
                'user_id' => $userId,
                'device_token' => $validated['device_token'],
                'device_type' => $validated['device_type'],
                'device_info' => $validated['device_info'] ?? null,
                'is_active' => true,
                'last_used_at' => now(),
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Device token registered successfully',
                'data' => $deviceToken,
            ], 200);

        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $e->errors(),
            ], 422);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error registering device token: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Update an existing device token.
     */
    public function update(Request $request): JsonResponse
    {
        try {
            $validated = $request->validate([
                'old_token' => 'required|string',
                'new_token' => 'required|string|min:100',
                'device_type' => 'sometimes|in:android,ios',
                'device_info' => 'nullable|array',
            ]);

            $userId = Auth::id();

            $deviceToken = DeviceToken::where('device_token', $validated['old_token'])
                ->where('user_id', $userId)
                ->first();

            if (!$deviceToken) {
                return response()->json([
                    'success' => false,
                    'message' => 'Device token not found',
                ], 404);
            }

            $deviceToken->update([
                'device_token' => $validated['new_token'],
                'device_type' => $validated['device_type'] ?? $deviceToken->device_type,
                'device_info' => $validated['device_info'] ?? $deviceToken->device_info,
                'last_used_at' => now(),
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Device token updated successfully',
                'data' => $deviceToken,
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error updating device token: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Unregister a device token.
     */
    public function unregister(Request $request): JsonResponse
    {
        try {
            $validated = $request->validate([
                'device_token' => 'required|string',
            ]);

            $userId = Auth::id();

            $deviceToken = DeviceToken::where('device_token', $validated['device_token'])
                ->where('user_id', $userId)
                ->first();

            if (!$deviceToken) {
                return response()->json([
                    'success' => false,
                    'message' => 'Device token not found',
                ], 404);
            }

            $deviceToken->deactivate();

            return response()->json([
                'success' => true,
                'message' => 'Device token unregistered successfully',
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error unregistering device token: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Get all registered devices for the authenticated user.
     */
    public function index(Request $request): JsonResponse
    {
        try {
            $userId = Auth::id();

            $devices = DeviceToken::forUser($userId)
                ->orderBy('last_used_at', 'desc')
                ->get();

            return response()->json([
                'success' => true,
                'data' => $devices,
                'count' => $devices->count(),
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error fetching devices: ' . $e->getMessage(),
            ], 500);
        }
    }
}
