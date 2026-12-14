<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\CallLog;
use App\Models\Lead;
use App\Models\LeadStatus;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class LeadStatusController extends Controller
{
    /**
     * Get all active lead statuses.
     *
     * Accepts optional `lead_id` query parameter.
     * When provided, each status will include:
     *   - `min_outgoing_calls`: the requirement
     *   - `is_unlocked`: whether the current user has made enough outgoing calls to this lead
     * Statuses whose requirement is NOT met are still returned but flagged as locked,
     * so the mobile app can show them as disabled/greyed out.
     *
     * @return JsonResponse
     */
    public function index(Request $request): JsonResponse
    {
        try {
            $userId = auth()->id();

            // Count outgoing calls for the given lead made by this user (if lead_id provided)
            $outgoingCallCount = 0;
            $leadId = $request->query('lead_id');

            if ($leadId) {
                $outgoingCallCount = CallLog::where('lead_id', $leadId)
                    ->where('user_id', $userId)
                    ->where('call_type', 'outgoing')
                    ->count();
            }

            $statuses = LeadStatus::active()
                ->onlyParents()
                ->with([
                    'children' => function ($query) {
                        $query->active()->ordered();
                    }
                ])
                ->withCount([
                    'leads' => function ($query) use ($userId) {
                        $query->where('assigned_to', $userId);
                    }
                ])
                ->ordered()
                ->get(['id', 'name', 'slug', 'parent_id', 'color', 'description', 'order', 'min_outgoing_calls', 'show_followup_update_screen']);

            // When lead_id is given, filter out statuses the user hasn't unlocked yet.
            // A status is accessible if outgoing_call_count >= min_outgoing_calls.
            if ($leadId) {
                $statuses = $statuses
                    // Keep parent if unlocked
                    ->filter(fn($status) => $outgoingCallCount >= $status->min_outgoing_calls)
                    ->each(function ($status) use ($outgoingCallCount) {
                        // Filter children too
                        $status->setRelation(
                            'children',
                            $status->children->filter(
                                fn($child) => $outgoingCallCount >= $child->min_outgoing_calls
                            )->values()
                        );
                    })
                    ->values();
            }

            $allLeadsCount = Lead::where('assigned_to', $userId)->count();

            // Additional data for mobile app filtering
            $products = Product::active()
                ->ordered()
                ->get(['id', 'name', 'description', 'display_order']);

            return response()->json([
                'success' => true,
                'data' => $statuses,
                'products' => $products,
                'meta' => [
                    'all_leads_count' => $allLeadsCount,
                    'lead_id' => $leadId ? (int) $leadId : null,
                ]
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error fetching lead statuses: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Get children statuses for a parent (filtered by outgoing call count when lead_id supplied)
     */
    public function getChildren(Request $request, $parentId): JsonResponse
    {
        try {
            $userId = auth()->id();
            $leadId = $request->query('lead_id');

            $outgoingCallCount = 0;
            if ($leadId) {
                $outgoingCallCount = CallLog::where('lead_id', $leadId)
                    ->where('user_id', $userId)
                    ->where('call_type', 'outgoing')
                    ->count();
            }

            $children = LeadStatus::where('parent_id', $parentId)
                ->active()
                ->ordered()
                ->get(['id', 'name', 'slug', 'color', 'description', 'order', 'min_outgoing_calls', 'show_followup_update_screen']);

            // Filter out children the user hasn't unlocked
            if ($leadId) {
                $children = $children
                    ->filter(fn($child) => $outgoingCallCount >= $child->min_outgoing_calls)
                    ->values();
            }

            return response()->json([
                'success' => true,
                'data' => $children,
                'meta' => [
                    'lead_id' => $leadId ? (int) $leadId : null,
                ]
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error fetching children statuses: ' . $e->getMessage(),
            ], 500);
        }
    }
}
