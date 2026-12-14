<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Lead;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class LeadModerationController extends Controller
{
    /**
     * Block a lead
     */
    public function block(Request $request, $id)
    {
        try {
            $validated = $request->validate([
                'reason' => 'required|string|max:500',
            ]);

            $lead = Lead::findOrFail($id);

            $lead->update([
                'is_blocked' => true,
                'blocked_at' => now(),
                'blocked_by' => Auth::id(),
                'block_reason' => $validated['reason'],
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Lead blocked successfully',
                'data' => [
                    'lead_id' => $lead->id,
                    'is_blocked' => $lead->is_blocked,
                    'blocked_at' => $lead->blocked_at->format('Y-m-d H:i:s'),
                ],
            ]);

        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Lead not found',
            ], 404);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to block lead: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Unblock a lead
     */
    public function unblock($id)
    {
        try {
            $lead = Lead::findOrFail($id);

            $lead->update([
                'is_blocked' => false,
                'blocked_at' => null,
                'blocked_by' => null,
                'block_reason' => null,
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Lead unblocked successfully',
                'data' => [
                    'lead_id' => $lead->id,
                    'is_blocked' => $lead->is_blocked,
                ],
            ]);

        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Lead not found',
            ], 404);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to unblock lead: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Report a lead
     */
    public function report(Request $request, $id)
    {
        try {
            $validated = $request->validate([
                'reason' => 'required|string|max:500',
            ]);

            $lead = Lead::findOrFail($id);

            $lead->update([
                'is_reported' => true,
                'reported_at' => now(),
                'reported_by' => Auth::id(),
                'report_reason' => $validated['reason'],
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Lead reported successfully',
                'data' => [
                    'lead_id' => $lead->id,
                    'is_reported' => $lead->is_reported,
                    'reported_at' => $lead->reported_at->format('Y-m-d H:i:s'),
                ],
            ]);

        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Lead not found',
            ], 404);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to report lead: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Unreport a lead
     */
    public function unreport($id)
    {
        try {
            $lead = Lead::findOrFail($id);

            $lead->update([
                'is_reported' => false,
                'reported_at' => null,
                'reported_by' => null,
                'report_reason' => null,
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Lead report cleared successfully',
                'data' => [
                    'lead_id' => $lead->id,
                    'is_reported' => $lead->is_reported,
                ],
            ]);

        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Lead not found',
            ], 404);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to clear report: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Toggle "Proper Lead" status
     */
    public function toggleProper($id)
    {
        try {
            $lead = Lead::findOrFail($id);
            $lead->is_proper = !$lead->is_proper;
            $lead->save();

            return response()->json([
                'success' => true,
                'message' => $lead->is_proper ? 'Lead marked as proper' : 'Proper lead status removed',
                'data' => [
                    'lead_id' => $lead->id,
                    'is_proper' => (bool)$lead->is_proper,
                ],
            ]);

        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Lead not found',
            ], 404);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to update lead status: ' . $e->getMessage(),
            ], 500);
        }
    }
}
