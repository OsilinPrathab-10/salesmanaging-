<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\CallDuration;
use App\Models\Lead;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Carbon\Carbon;

class CallDurationController extends Controller
{
    /**
     * Store a new call duration record
     * 
     * @param Request $request
     * @return JsonResponse
     */
    public function store(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'phone' => 'required|string|max:20',
            'call_type' => 'required|in:incoming,outgoing',
            'status' => 'required|string',
            'called_at' => 'required|date',
            'called_end' => 'nullable|date',
            'duration' => 'nullable|integer|min:0',
            'lead_id' => 'nullable|exists:leads,id',
            'is_pushed' => 'nullable|boolean',
            'push_attempts' => 'nullable|integer',
            'failure_reason' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation errors',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            $userId = Auth::id();
            
            // Clean phone number: remove non-numeric and keep only last 10 digits
            $rawPhone = $request->phone;
            $cleanPhone = preg_replace('/[^0-9]/', '', $rawPhone);
            $phone = substr($cleanPhone, -10);

            // Find lead if not provided
            $leadId = $request->lead_id;
            if (!$leadId) {
                $leadId = Lead::where('phone', $phone)
                    ->where('assigned_to', $userId)
                    ->value('id');
            }

            // Store timestamps directly in IST as sent from mobile without converting to UTC
            $calledAt  = Carbon::parse($request->called_at, 'Asia/Kolkata');
            $calledEnd = $request->called_end
                ? Carbon::parse($request->called_end, 'Asia/Kolkata')
                : null;

            // Create or Update Call Duration (Prevent duplicates)
            $callDuration = CallDuration::updateOrCreate(
                [
                    'user_id'   => $userId,
                    'phone'     => $phone,
                    'called_at' => $calledAt,
                ],
                [
                    'lead_id'       => $leadId,
                    'call_type'     => $request->call_type,
                    'status'        => $request->status,
                    'duration'      => $request->duration,
                    'called_end'    => $calledEnd,
                    'is_pushed'     => $request->input('is_pushed', false),
                    'push_attempts' => $request->input('push_attempts', 0),
                    'failure_reason'=> $request->failure_reason,
                ]
            );

            return response()->json([
                'success' => true,
                'message' => 'Call duration logged successfully.',
                'data' => [
                    'id' => $callDuration->id,
                    'duration' => $callDuration->duration, // Calculated by boot method
                    'phone' => $callDuration->phone,
                    'called_at' => $callDuration->called_at->format('Y-m-d H:i:s'),
                ]
            ], 201);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error logging call duration: ' . $e->getMessage(),
            ], 500);
        }
    }
}
