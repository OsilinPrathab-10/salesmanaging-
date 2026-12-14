<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Lead;
use App\Models\LeadAssignment;
use App\Models\FollowUp;
use App\Models\Customer;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use App\Http\Resources\LeadResource;
use App\Models\AppSetting;
use App\Models\CallLog;
use App\Models\LeadStatus;

class DashboardController extends Controller
{
    /**
     * Get dashboard statistics for the authenticated user
     * 
     * @param Request $request
     * @return JsonResponse
     */
    public function index(Request $request): JsonResponse
    {
        try {
            $userId = $request->user()->id;
            $gracePeriod = AppSetting::getSettings()->followup_grace_period ?? 10;
            $now = now();

            // Validate filter parameter
            $filter = $request->input('filter', 'today');
            $validFilters = ['today', 'week', 'month', 'last_month'];

            if (!in_array($filter, $validFilters)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Invalid filter. Valid values are: ' . implode(', ', $validFilters),
                ], 400);
            }

            // Calculate date range based on filter
            $range = $this->getDateRange($filter);
            $dateFrom = $range['from'];
            $dateTo = $range['to'];

            // Get lead statistics
            // Count BOTH:
            // 1. Leads created in date range AND currently assigned to this user
            // 2. Leads reassigned to this user in date range (even if created earlier)
            // 3. Leads that converted today (ensure they are counted in 'Total Leads' for conversion stats)

            // Calculate Carry Forward Leads FIRST so we can exclude them from the assigned count
            // (prevents a single lead from being counted in both groups)
            $newStatusId = LeadStatus::where('slug', 'new')->value('id');
            $carryForwardIds = Lead::where('assigned_to', $userId)
                ->where('created_at', '<', $dateFrom)
                ->where('lead_status_id', $newStatusId)
                ->where('is_blocked', false)
                ->where('is_reported', false)
                ->pluck('id');

            $carryForwardCount = $carryForwardIds->count();

            $assignedLeadIds = LeadAssignment::where('assigned_to', $userId)
                ->whereBetween('created_at', [$dateFrom, $dateTo])
                ->pluck('lead_id')
                ->unique();

            $createdLeadIds = Lead::where('assigned_to', $userId)
                ->whereBetween('created_at', [$dateFrom, $dateTo])
                ->pluck('id');

            $reassignedLeadIds = Lead::where('assigned_to', $userId)
                ->whereBetween('reassigned_at', [$dateFrom, $dateTo])
                ->pluck('id');

            $convertedLeadIds = Customer::where('assigned_to', $userId)
                ->whereBetween('created_at', [$dateFrom, $dateTo])
                ->pluck('lead_id');

            // Merge all sets of lead IDs, then exclude carry-forward leads to avoid double-counting
            $allLeadIds = $assignedLeadIds->merge($createdLeadIds)
                ->merge($reassignedLeadIds)
                ->merge($convertedLeadIds)
                ->unique()
                ->diff($carryForwardIds); // ensure carry-forward leads are not counted twice

            $leadsAssignedCount = Lead::whereIn('id', $allLeadIds)
                ->where('is_blocked', false)
                ->where('is_reported', false)
                ->where('lead_status_id', $newStatusId)
                ->count();

            // Carry Forward count already calculated above (before assigned IDs) to prevent double-counting

            $leadsConvertedCount = Customer::join('leads', 'customers.lead_id', '=', 'leads.id')
                ->where('customers.assigned_to', $userId)
                ->whereBetween('customers.created_at', [$dateFrom, $dateTo])
                ->where('leads.is_blocked', false)
                ->where('leads.is_reported', false)
                ->count();

            // Get upcoming follow-up statistics (pending and scheduled for future)
            $pendingFollowUpsCount = FollowUp::where('user_id', $userId)
                ->where('status', 'pending')
                ->where('scheduled_at', '>=', $now)
                ->where('scheduled_at', '<=', $dateTo)
                ->count();

            // Missed follow-ups (pending and scheduled time + grace period has passed)
            $missedFollowUpsCount = FollowUp::where('user_id', $userId)
                ->where('status', 'pending')
                ->where('scheduled_at', '<', $now->copy()->subMinutes($gracePeriod))
                ->whereBetween('scheduled_at', [$dateFrom, $dateTo])
                ->count();

            // Total call duration in seconds from CallLog (single source of truth)
            $totalCallDurationSeconds = CallLog::where('user_id', $userId)
                ->whereBetween('called_at', [$dateFrom, $dateTo])
                ->sum('duration');

            $formattedCallDuration = sprintf(
                '%02dh %02dm %02ds',
                floor($totalCallDurationSeconds / 3600),
                floor(($totalCallDurationSeconds % 3600) / 60),
                $totalCallDurationSeconds % 60
            );

            // Get 5 latest follow-ups ordered by updated_at
            $latestFollowUps = FollowUp::with(['lead:id,full_name,phone,email,priority'])
                ->where('user_id', $userId)
                ->orderBy('updated_at', 'desc')
                ->limit(5)
                ->get()
                ->map(function ($followUp) use ($gracePeriod) {
                    return [
                        'id' => $followUp->id,
                        'lead_id' => $followUp->lead_id,
                        'lead_name' => $followUp->lead->full_name ?? 'Unknown',
                        'lead_phone' => $followUp->lead->phone ?? null,
                        'lead_priority' => $followUp->lead->priority ?? 'medium',
                        'follow_up_type' => $followUp->follow_up_type,
                        'scheduled_at' => $followUp->scheduled_at?->format('Y-m-d H:i:s'),
                        'status' => $followUp->status,
                        'notes' => $followUp->notes,
                        'updated_at' => $followUp->updated_at->format('Y-m-d H:i:s'),
                        'is_overdue' => $followUp->status === 'pending' && $followUp->scheduled_at->copy()->addMinutes($gracePeriod)->isPast(),
                    ];
                });

            // Get product summary from customers (using the same filter and ensuring consistent matching)
            $productSummary = Customer::join('leads', 'customers.lead_id', '=', 'leads.id')
                ->leftJoin('products', 'customers.product_id', '=', 'products.id')
                ->where('customers.assigned_to', $userId)
                ->whereBetween('customers.created_at', [$dateFrom, $dateTo])
                ->where('leads.is_blocked', false)
                ->where('leads.is_reported', false)
                ->select(
                    DB::raw('COALESCE(customers.product_id, 0) as id'),
                    DB::raw('COALESCE(products.name, "Other") as name'),
                    DB::raw('count(*) as customer_count')
                )
                ->groupBy('id', 'name')
                ->orderBy('customer_count', 'desc')
                ->get();

            return response()->json([
                'success' => true,
                'data' => [
                    'filter' => $filter,
                    'date_range' => [
                        'from' => $dateFrom->format('Y-m-d H:i:s'),
                        'to' => $dateTo->format('Y-m-d H:i:s'),
                    ],
                    'statistics' => [
                        'leads_assigned_count' => $leadsAssignedCount + $carryForwardCount,
                        'leads_converted_count' => $leadsConvertedCount,
                        'pending_followups_count' => $pendingFollowUpsCount,
                        'missed_followups_count' => $missedFollowUpsCount,
                        'total_call_duration_formatted' => $formattedCallDuration,
                    ],
                    'target' => $this->getTargetStats($userId),
                    'performance_ranking' => $this->getPerformanceRanking(),
                    'product_summary' => $productSummary,
                    'latest_followups' => $latestFollowUps,
                ],
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to retrieve dashboard data: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Get performance ranking of Sales users
     * Always calculates based on the current month
     * 
     * @return array
     */
    private function getPerformanceRanking(): array
    {
        $dateFrom = now()->startOfMonth();
        $dateTo = now()->endOfMonth();

        $salesExecutives = \App\Models\User::role('Sales Executive')->get();

        $currentUser = auth()->user();
        $ranking = $salesExecutives->map(function ($user) use ($dateFrom, $dateTo, $currentUser) {
            // Count BOTH newly created leads AND reassigned leads
            $assignedLeadIds = LeadAssignment::where('assigned_to', $user->id)
                ->whereBetween('created_at', [$dateFrom, $dateTo])
                ->pluck('lead_id')
                ->unique();

            $createdLeadIds = Lead::where('assigned_to', $user->id)
                ->whereBetween('created_at', [$dateFrom, $dateTo])
                ->pluck('id');

            $allLeadIds = $assignedLeadIds->merge($createdLeadIds)->unique();
            $achievedLeads = Lead::whereIn('id', $allLeadIds)->count();

            $achievedConversions = Customer::join('leads', 'customers.lead_id', '=', 'leads.id')
                ->where('customers.assigned_to', $user->id)
                ->whereBetween('customers.created_at', [$dateFrom, $dateTo])
                ->where('leads.is_blocked', false)
                ->where('leads.is_reported', false)
                ->count();

            $achievedRevenue = \App\Models\Revenue::where('submitted_by', $user->id)
                ->where('status', 'approved')
                ->whereBetween('created_at', [$dateFrom, $dateTo])
                ->sum('final_amount');

            // Calculate Score (10 points per conversion, 1 point per 1000 revenue)
            // Leads are no longer counted in the score
            $score = ($achievedConversions * 10) + ($achievedRevenue / 1000);

            return [
                'user_id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'is_current_user' => $currentUser && $user->id === $currentUser->id,
                'profile_image' => $user->profile_image ? url('storage/' . $user->profile_image) : null,
                'score' => round($score, 2),
                'metrics' => [
                    'leads' => $achievedLeads,
                    'conversions' => $achievedConversions,
                    'revenue' => (float) $achievedRevenue,
                ]
            ];
        });

        // Sort by score desc, then name asc
        $sortedRanking = $ranking->sort(function ($a, $b) {
            if ($a['score'] === $b['score']) {
                return $a['name'] <=> $b['name'];
            }
            return $b['score'] <=> $a['score'];
        })->values();

        // Add rank position
        $rankedList = $sortedRanking->map(function ($item, $index) {
            $item['rank'] = $index + 1;
            return $item;
        });

        // Generate personalized message for current user
        $currentUser = auth()->user();
        $topExec = $rankedList->first();
        $myStats = $rankedList->where('user_id', $currentUser->id)->first();
        $message = "";

        if ($topExec && $myStats) {
            if ($myStats['user_id'] === $topExec['user_id']) {
                $message = "You reached 1st place with {$myStats['score']} points! Great job!";
            } else {
                $gap = round($topExec['score'] - $myStats['score'], 2);
                $message = "{$topExec['name']} reached 1st place with {$topExec['score']} points, you need {$gap} points to reach 1st place.";
            }
        }

        return [
            'list' => $rankedList->all(),
            'my_message' => $message
        ];
    }

    /**
     * Get target statistics for the user
     * 
     * @param int $userId
     * @return array|null
     */
    private function getTargetStats(int $userId): ?array
    {
        $target = \App\Models\SalesTarget::where('user_id', $userId)
            ->where('start_date', '<=', now())
            ->where('end_date', '>=', now())
            ->first();

        if (!$target) {
            return null;
        }

        $startDate = \Carbon\Carbon::parse($target->start_date);
        $endDate = \Carbon\Carbon::parse($target->end_date)->endOfDay();

        // Calculate real-time achievement
        // Count BOTH newly created leads AND reassigned leads
        $assignedLeadIds = LeadAssignment::where('assigned_to', $userId)
            ->whereBetween('created_at', [$startDate, $endDate])
            ->pluck('lead_id')
            ->unique();

        $createdLeadIds = Lead::where('assigned_to', $userId)
            ->whereBetween('created_at', [$startDate, $endDate])
            ->pluck('id');

        $allLeadIds = $assignedLeadIds->merge($createdLeadIds)->unique();
        $achievedLeads = Lead::whereIn('id', $allLeadIds)->count();

        $achievedConversions = Customer::join('leads', 'customers.lead_id', '=', 'leads.id')
            ->where('customers.assigned_to', $userId)
            ->whereBetween('customers.created_at', [$startDate, $endDate])
            ->where('leads.is_blocked', false)
            ->where('leads.is_reported', false)
            ->count();

        // Sum revenue from the new revenues table (only approved)
        $achievedRevenue = \App\Models\Revenue::where('submitted_by', $userId)
            ->where('status', 'approved')
            ->whereBetween('created_at', [$startDate, $endDate])
            ->sum('final_amount');

        return [
            'id' => $target->id,
            'period' => $target->period_type,
            'start_date' => $startDate->toDateString(),
            'end_date' => \Carbon\Carbon::parse($target->end_date)->toDateString(),
            'metrics' => [
                'leads' => [
                    'target' => $target->target_leads,
                    'achieved' => $achievedLeads,
                    'percentage' => $target->target_leads > 0 ? round(($achievedLeads / $target->target_leads) * 100, 2) : 0,
                ],
                'conversions' => [
                    'target' => $target->target_conversions,
                    'achieved' => $achievedConversions,
                    'percentage' => $target->target_conversions > 0 ? round(($achievedConversions / $target->target_conversions) * 100, 2) : 0,
                ],
                'revenue' => [
                    'target' => (float) $target->target_revenue,
                    'achieved' => (float) $achievedRevenue,
                    'percentage' => $target->target_revenue > 0 ? round(($achievedRevenue / $target->target_revenue) * 100, 2) : 0,
                ],
            ],
            // Overall percentage based on combined weights of conversions and revenue
            // (Removing lead achievement from overall progress calculation)
            'overall_completion_percentage' => $this->calculateOverallCompletion(
                $target->target_conversions,
                $achievedConversions,
                $target->target_revenue,
                $achievedRevenue
            ),
        ];
    }

    /**
     * Calculate balanced completion percentage based on Conversions and Revenue.
     */
    private function calculateOverallCompletion($targetConversions, $achievedConversions, $targetRevenue, $achievedRevenue): float
    {
        $percentages = [];

        if ($targetConversions > 0) {
            $percentages[] = ($achievedConversions / $targetConversions) * 100;
        }

        if ($targetRevenue > 0) {
            $percentages[] = ($achievedRevenue / $targetRevenue) * 100;
        }

        if (empty($percentages)) {
            return 0;
        }

        return round(array_sum($percentages) / count($percentages), 2);
    }
    /**
     * Get list of leads assigned to the user within the filter period
     */
    public function assignedLeads(Request $request): JsonResponse
    {
        try {
            $userId = $request->user()->id;
            $filter = $request->input('filter', 'today');
            $range = $this->getDateRange($filter);
            $dateFrom = $range['from'];
            $dateTo = $range['to'];

            // 3. Carry Forward Leads computed FIRST so we can exclude them from regular leads
            // (prevents a lead re-assigned within the period from appearing in both lists)
            $newStatusId = LeadStatus::where('slug', 'new')->value('id');
            $carryForwardIds = Lead::where('assigned_to', $userId)
                ->where('created_at', '<', $dateFrom)
                ->where('lead_status_id', $newStatusId)
                ->where('is_blocked', false)
                ->where('is_reported', false)
                ->pluck('id');

            // 1. Leads reassigned to this user in date range
            $assignedLeadIds = LeadAssignment::where('assigned_to', $userId)
                ->whereBetween('created_at', [$dateFrom, $dateTo])
                ->pluck('lead_id')
                ->unique();

            // 2. Leads created and assigned to this user in date range
            $createdLeadIds = Lead::where('assigned_to', $userId)
                ->whereBetween('created_at', [$dateFrom, $dateTo])
                ->pluck('id');

            // Merge IDs for "Regular" assigned leads, then exclude carry-forward leads
            // so each lead appears in only one group
            $regularLeadIds = $assignedLeadIds->merge($createdLeadIds)
                ->unique()
                ->diff($carryForwardIds); // ← key fix: mutually exclusive groups

            $perPage = $request->input('per_page', 15);

            // Fetch regular leads (new status only)
            $regularLeads = Lead::whereIn('id', $regularLeadIds)
                ->where('is_blocked', false)
                ->where('is_reported', false)
                ->where('lead_status_id', $newStatusId)
                ->with(['status', 'subStatus', 'assignedUser', 'lastFollowUp'])
                ->orderBy('created_at', 'desc')
                ->paginate($perPage, ['*'], 'regular_page');

            // Fetch carry forward leads
            $carryForwardLeads = Lead::whereIn('id', $carryForwardIds)
                ->where('is_blocked', false)
                ->where('is_reported', false)
                ->with(['status', 'subStatus', 'assignedUser', 'lastFollowUp'])
                ->orderBy('created_at', 'desc')
                ->paginate($perPage, ['*'], 'carry_forward_page');

            return response()->json([
                'success' => true,
                'data' => [
                    'regular' => LeadResource::collection($regularLeads)->response()->getData(true),
                    'carry_forward' => LeadResource::collection($carryForwardLeads)->response()->getData(true),
                ],
                'meta' => [
                    'filter' => $filter,
                    'date_range' => [
                        'from' => $dateFrom->format('Y-m-d H:i:s'),
                        'to' => $dateTo->format('Y-m-d H:i:s'),
                    ],
                ]
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to retrieve assigned leads: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Get list of missed follow-ups for the user within the filter period
     */
    public function missedFollowUps(Request $request): JsonResponse
    {
        try {
            $userId = $request->user()->id;
            $filter = $request->input('filter', 'today');
            $range = $this->getDateRange($filter);
            $dateFrom = $range['from'];
            $dateTo = $range['to'];

            $gracePeriod = AppSetting::getSettings()->followup_grace_period ?? 10;
            $now = now();
            $missedThreshold = $now->copy()->subMinutes($gracePeriod);

            $followUps = FollowUp::with(['lead:id,full_name,phone,email,priority'])
                ->where('user_id', $userId)
                ->where('status', 'pending')
                ->where('scheduled_at', '<', $missedThreshold)
                ->whereBetween('scheduled_at', [$dateFrom, $dateTo])
                ->orderBy('scheduled_at', 'asc')
                ->paginate($request->input('per_page', 15));

            $items = collect($followUps->items())->map(function ($followUp) {
                return [
                    'id' => $followUp->id,
                    'lead_id' => $followUp->lead_id,
                    'lead_name' => $followUp->lead->full_name ?? 'Unknown',
                    'lead_phone' => $followUp->lead->phone ?? null,
                    'lead_priority' => $followUp->lead->priority ?? 'medium',
                    'follow_up_type' => $followUp->follow_up_type,
                    'scheduled_at' => $followUp->scheduled_at?->format('Y-m-d H:i:s'),
                    'status' => $followUp->status,
                    'notes' => $followUp->notes,
                    'is_overdue' => true,
                ];
            });

            $paginatedResponse = $followUps->toArray();
            $paginatedResponse['data'] = $items;

            return response()->json([
                'success' => true,
                'data' => $paginatedResponse,
                'meta' => [
                    'filter' => $filter,
                    'date_range' => [
                        'from' => $dateFrom->format('Y-m-d H:i:s'),
                        'to' => $dateTo->format('Y-m-d H:i:s'),
                    ],
                ]
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to retrieve missed follow-ups: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Get list of pending follow-ups for the user within the filter period
     */
    public function pendingFollowUps(Request $request): JsonResponse
    {
        try {
            $userId = $request->user()->id;
            $filter = $request->input('filter', 'today');
            $range = $this->getDateRange($filter);
            $dateFrom = $range['from'];
            $dateTo = $range['to'];

            $gracePeriod = AppSetting::getSettings()->followup_grace_period ?? 10;

            $now = now();

            $followUps = FollowUp::with(['lead:id,full_name,phone,email,priority'])
                ->where('user_id', $userId)
                ->where('status', 'pending')
                ->where('scheduled_at', '>=', $now)
                ->where('scheduled_at', '<=', $dateTo)
                ->orderBy('scheduled_at', 'asc')
                ->paginate($request->input('per_page', 15));

            $items = collect($followUps->items())->map(function ($followUp) use ($gracePeriod) {
                return [
                    'id' => $followUp->id,
                    'lead_id' => $followUp->lead_id,
                    'lead_name' => $followUp->lead->full_name ?? 'Unknown',
                    'lead_phone' => $followUp->lead->phone ?? null,
                    'lead_priority' => $followUp->lead->priority ?? 'medium',
                    'follow_up_type' => $followUp->follow_up_type,
                    'scheduled_at' => $followUp->scheduled_at?->format('Y-m-d H:i:s'),
                    'status' => $followUp->status,
                    'notes' => $followUp->notes,
                    'is_overdue' => $followUp->scheduled_at->copy()->addMinutes($gracePeriod)->isPast(),
                ];
            });

            $paginatedResponse = $followUps->toArray();
            $paginatedResponse['data'] = $items;

            return response()->json([
                'success' => true,
                'data' => $paginatedResponse,
                'meta' => [
                    'filter' => $filter,
                    'date_range' => [
                        'from' => $dateFrom->format('Y-m-d H:i:s'),
                        'to' => $dateTo->format('Y-m-d H:i:s'),
                    ],
                ]
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to retrieve pending follow-ups: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Get date range based on filter
     * 
     * @param string $filter
     * @return array
     */
    private function getDateRange(string $filter): array
    {
        switch ($filter) {
            case 'today':
                $from = now()->startOfDay();
                $to = now()->endOfDay();
                break;
            case 'month':
                $from = now()->startOfMonth();
                $to = now()->endOfMonth();
                break;
            case 'last_month':
                $from = now()->subMonth()->startOfMonth();
                $to = now()->subMonth()->endOfMonth();
                break;
            case 'week':
                $from = now()->startOfWeek();
                $to = now()->endOfWeek();
                break;
            default:
                $from = now()->startOfDay();
                $to = now()->endOfDay();
                break;
        }
        return ['from' => $from, 'to' => $to];
    }
}

