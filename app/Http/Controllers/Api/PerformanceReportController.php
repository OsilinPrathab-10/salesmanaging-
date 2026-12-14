<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Lead;
use App\Models\LeadAssignment;
use App\Models\FollowUp;
use App\Models\Revenue;
use App\Models\Product;
use App\Models\Customer;
use App\Models\SalesTarget;
use App\Models\LeadStatus;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class PerformanceReportController extends Controller
{
    /**
     * Get comprehensive performance report for the authenticated user
     */
    public function getReport(Request $request): JsonResponse
    {
        try {
            $user = $request->user();
            $userId = $user->id;

            // Define Timeframes
            $todayStart = Carbon::today();
            $todayEnd = Carbon::today()->endOfDay();

            $thisMonthStart = Carbon::now()->startOfMonth();
            $thisMonthEnd = Carbon::now()->endOfMonth();

            $lastMonthStart = Carbon::now()->subMonth()->startOfMonth();
            $lastMonthEnd = Carbon::now()->subMonth()->endOfMonth();

            // 1. Target and Conversions (Today, Month, Last Month)
            $stats = [
                'today' => $this->getStatsByPeriod($userId, $todayStart, $todayEnd),
                'this_month' => $this->getStatsByPeriod($userId, $thisMonthStart, $thisMonthEnd),
                'last_month' => $this->getStatsByPeriod($userId, $lastMonthStart, $lastMonthEnd),
            ];

            // 2. Revenue History (Monthly totals)
            // Group by actual month/year, falling back to created_at for yearly/lifetime records
            $revenueHistory = Revenue::where('submitted_by', $userId)
                ->where('status', 'approved')
                ->select(
                    DB::raw('COALESCE(year, YEAR(created_at)) as report_year'),
                    DB::raw('COALESCE(month, MONTH(created_at)) as report_month'),
                    DB::raw('SUM(final_amount) as total_amount')
                )
                ->groupBy('report_year', 'report_month')
                ->orderBy('report_year', 'desc')
                ->orderBy('report_month', 'desc')
                ->get()
                ->map(function ($rev) {
                    $monthNum = (int) $rev->report_month;
                    $monthName = Carbon::create()->month($monthNum)->format('F');
                    return [
                        'period' => "{$monthName} {$rev->report_year}",
                        'amount' => (float) $rev->total_amount,
                        'month' => $monthNum,
                        'year' => (int) $rev->report_year
                    ];
                });

            // 3. Product-wise Performance
            $productStats = Product::active()
                ->get()
                ->map(function ($product) use ($userId) {
                    $assignedLeads = Lead::where('assigned_to', $userId)
                        ->where('product_id', $product->id)
                        ->count();

                    $customerCount = Customer::join('leads', 'customers.lead_id', '=', 'leads.id')
                        ->where('customers.assigned_to', $userId)
                        ->where('customers.product_id', $product->id)
                        ->where('leads.is_blocked', false)
                        ->where('leads.is_reported', false)
                        ->count();

                    $conversionPercent = $assignedLeads > 0 ? round(($customerCount / $assignedLeads) * 100, 2) : 0;

                    return [
                        'product_id' => $product->id,
                        'product_name' => $product->name,
                        'assigned_leads' => $assignedLeads,
                        'customer_count' => $customerCount,
                        'conversion_percentage' => $conversionPercent
                    ];
                });

            // 4. Compliance Metrics
            $missedFollowUps = FollowUp::where('user_id', $userId)
                ->where('status', 'pending')
                ->where('scheduled_at', '<', now())
                ->count();

            $blockedLeads = Lead::where('assigned_to', $userId)
                ->where('is_blocked', true)
                ->count();

            // Late Updates (No update in 48 hours for non-final leads)
            $lateUpdates = Lead::where('assigned_to', $userId)
                ->whereNotIn('lead_status_id', [4, 5]) // Not Converted, Not Lost
                ->where('updated_at', '<', now()->subHours(48))
                ->count();

            $conversionsCount = Customer::join('leads', 'customers.lead_id', '=', 'leads.id')
                ->where('customers.assigned_to', $userId)
                ->where('leads.is_blocked', false)
                ->where('leads.is_reported', false)
                ->count();

            $compliance = [
                'missed_followups' => $missedFollowUps,
                'blocked_leads' => $blockedLeads,
                'late_updates' => $lateUpdates,
                'total_conversions' => $conversionsCount,
                'total_compliance_score_count' => $missedFollowUps + $lateUpdates // Example metric
            ];

            return response()->json([
                'success' => true,
                'data' => [
                    'user_info' => [
                        'id' => $user->id,
                        'name' => $user->name,
                        'email' => $user->email
                    ],
                    'timeframe_stats' => $stats,
                    'revenue_history' => $revenueHistory,
                    'product_performance' => $productStats,
                    'compliance_metrics' => $compliance
                ]
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error generating performance report: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get detailed product performance report (source-wise, RNR, dummy stats)
     */
    public function getProductPerformanceReport(Request $request): JsonResponse
    {
        try {
            $user = $request->user();
            $userId = $user->id;
            $productId = $request->query('product_id');
            $query = Product::active();
            if ($productId) {
                $query->where('id', $productId);
            }

            $products = $query->get();

            if ($productId && $products->isEmpty()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Product not found'
                ], 404);
            }

            // Fetch all active parent statuses once for efficiency
            $parentStatuses = LeadStatus::onlyParents()->active()->ordered()->get();

            $productPerformance = $products->map(function ($product) use ($userId, $parentStatuses) {
                $baseQuery = Lead::where('assigned_to', $userId)
                    ->where('product_id', $product->id);

                // 1. Total Assigned count
                $totalAssigned = (clone $baseQuery)->count();

                // 2. Dynamic Status-wise counts (Parent statuses)
                $statusCounts = $parentStatuses->map(function ($status) use ($baseQuery) {
                    $count = (clone $baseQuery)->where('lead_status_id', $status->id)->count();
                    return [
                        'status_id' => $status->id,
                        'status_name' => $status->name,
                        'status_color' => $status->color,
                        'count' => $count
                    ];
                });

                // 3. Source-wise breakdown
                $sourceBreakdown = (clone $baseQuery)
                    ->select('source_platform', DB::raw('count(*) as count'))
                    ->groupBy('source_platform')
                    ->get()
                    ->pluck('count', 'source_platform');

                // 4. Monthly Revenue for this Product
                $monthlyRevenue = Revenue::where('submitted_by', $userId)
                    ->where('product_id', $product->id)
                    ->where('status', 'approved')
                    ->select(
                        DB::raw('year'),
                        DB::raw('month'),
                        DB::raw('SUM(final_amount) as total_amount')
                    )
                    ->groupBy('year', 'month')
                    ->orderBy('year', 'desc')
                    ->orderBy('month', 'desc')
                    ->get()
                    ->map(function ($rev) {
                        $monthName = Carbon::create()->month($rev->month)->format('F');
                        return [
                            'month_name' => $monthName,
                            'year' => $rev->year,
                            'amount' => (float) $rev->total_amount
                        ];
                    });

                return [
                    'product_id' => $product->id,
                    'product_name' => $product->name,
                    'leads_assigned_count' => $totalAssigned,
                    'status_counts' => $statusCounts,
                    'source_wise_leads' => $sourceBreakdown,
                    'monthly_revenue' => $monthlyRevenue
                ];
            });

            return response()->json([
                'success' => true,
                'data' => $productId ? $productPerformance->first() : $productPerformance
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error generating product performance report: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get End of Day (EOD) report for the authenticated sales user
     */
    public function getEodReport(Request $request): JsonResponse
    {
        try {
            $user = $request->user();
            $userId = $user->id;
            $todayStart = Carbon::today();
            $todayEnd = Carbon::today()->endOfDay();

            // 1. Call Metrics (from CallLog table)
            $callDurations = \App\Models\CallLog::where('user_id', $userId)
                ->whereBetween('called_at', [$todayStart, $todayEnd])
                ->get();

            $totalCallsCount = $callDurations->count();
            $outgoingCount = $callDurations->where('call_type', 'outgoing')->count();
            $incomingCount = $callDurations->where('call_type', 'incoming')->count();
            $totalDurationSeconds = $callDurations->sum('duration');

            // Format duration human-readable
            $h = floor($totalDurationSeconds / 3600);
            $m = floor(($totalDurationSeconds % 3600) / 60);
            $s = $totalDurationSeconds % 60;
            $durationFormatted = $h > 0 ? "{$h}h {$m}m {$s}s" : ($m > 0 ? "{$m}m {$s}s" : "{$s}s");

            // 2. Dynamic Lead Metrics (from Configured Statuses)
            $settings = \App\Models\AppSetting::getSettings();
            $statusIds = $settings->eod_report_status_ids ?? [3, 2]; // Default to Converted and Spam if none set

            $configuredStatuses = \App\Models\LeadStatus::whereIn('id', $statusIds)
                ->ordered()
                ->get();
            $leadMetricsAssoc = [];

            foreach ($configuredStatuses as $status) {
                // If it's a child status
                if ($status->parent_id) {
                    $count = Lead::where('assigned_to', $userId)
                        ->where('sub_status_id', $status->id)
                        ->whereBetween('updated_at', [$todayStart, $todayEnd])
                        ->count();

                    $leadMetricsAssoc[$status->name] = [
                        'name' => $status->name,
                        'count' => $count,
                        'color' => $status->color ?? '#7366ff',
                    ];
                } else {
                    $children = $status->children;

                    if ($children->count() > 0) {
                        foreach ($children as $child) {
                            $count = Lead::where('assigned_to', $userId)
                                ->where('lead_status_id', $status->id)
                                ->where('sub_status_id', $child->id)
                                ->whereBetween('updated_at', [$todayStart, $todayEnd])
                                ->count();

                            $leadMetricsAssoc[$child->name] = [
                                'name' => $child->name,
                                'count' => $count,
                                'color' => $child->color ?? $status->color ?? '#7366ff',
                            ];
                        }
                    } else {
                        $count = Lead::where('assigned_to', $userId)
                            ->where('lead_status_id', $status->id)
                            ->whereBetween('updated_at', [$todayStart, $todayEnd])
                            ->count();

                        $leadMetricsAssoc[$status->name] = [
                            'name' => $status->name,
                            'count' => $count,
                            'color' => $status->color ?? '#7366ff',
                        ];
                    }
                }
            }

            $leadMetrics = array_values($leadMetricsAssoc);

            // Today Assigned Count (Total leads received today)
            $todayAssignedCount = Lead::where('assigned_to', $userId)
                ->where(function ($q) use ($todayStart, $todayEnd) {
                    $q->whereBetween('created_at', [$todayStart, $todayEnd])
                        ->orWhereBetween('reassigned_at', [$todayStart, $todayEnd])
                        ->orWhereBetween('assigned_at', [$todayStart, $todayEnd]);
                })->count();

            // Today Active / Carry Forward Count (Leads assigned today that are still pending/active)
            $todayActiveCount = Lead::where('assigned_to', $userId)
                ->whereNotIn('lead_status_id', [4, 5])
                ->where(function ($q) use ($todayStart, $todayEnd) {
                    $q->whereBetween('created_at', [$todayStart, $todayEnd])
                        ->orWhereBetween('reassigned_at', [$todayStart, $todayEnd])
                        ->orWhereBetween('assigned_at', [$todayStart, $todayEnd]);
                })->count();

            // Total Active (Today's active leads only, per request)
            $totalActiveCount = $todayActiveCount;

            // Carry Forward (Today's leads that are moving forward to tomorrow)
            $carryForwardCount = $todayActiveCount;

            // Optional: You might still want to know the overall active pipeline, 
            // but for this EOD report we are focusing on today's intake.
            $overallActiveCount = Lead::where('assigned_to', $userId)
                ->whereNotIn('lead_status_id', [4, 5])
                ->count();

            return response()->json([
                'success' => true,
                'data' => [
                    'user_id' => $userId,
                    'user_name' => $user->name,
                    'report_date' => $todayStart->format('Y-m-d'),
                    'calls' => [
                        'total_count' => $totalCallsCount,
                        'outgoing_count' => $outgoingCount,
                        'incoming_count' => $incomingCount,
                        'total_duration_seconds' => $totalDurationSeconds,
                        'total_duration_formatted' => $durationFormatted,
                    ],
                    'leads' => [
                        'today_assigned_count' => $todayAssignedCount,
                        'carry_forward_count' => $carryForwardCount,
                        'today_active_count' => $todayActiveCount,
                        'total_active_count' => $totalActiveCount,
                        'overall_active_count' => $overallActiveCount,
                        'metrics' => $leadMetrics,
                        'summary_text' => implode(', ', array_map(fn($m) => "{$m['name']}: {$m['count']}", $leadMetrics))
                    ]
                ]
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error generating EOD report: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Helper to get stats for a specific period (Leads, Conversions, Targets)
     */
    private function getStatsByPeriod($userId, $startDate, $endDate): array
    {
        // 1. Leads Assigned (New + Reassigned)
        $assignedLeadIds = LeadAssignment::where('assigned_to', $userId)
            ->whereBetween('created_at', [$startDate, $endDate])
            ->pluck('lead_id')
            ->unique();

        $createdLeadIds = Lead::where('assigned_to', $userId)
            ->whereBetween('created_at', [$startDate, $endDate])
            ->pluck('id');

        $allLeadIds = $assignedLeadIds->merge($createdLeadIds)->unique();
        $achievedLeads = Lead::whereIn('id', $allLeadIds)->count();

        // 2. Conversions (Using Customer record for definitive conversion date)
        $achievedConversions = Customer::join('leads', 'customers.lead_id', '=', 'leads.id')
            ->where('customers.assigned_to', $userId)
            ->whereBetween('customers.created_at', [$startDate, $endDate])
            ->where('leads.is_blocked', false)
            ->where('leads.is_reported', false)
            ->count();

        // 3. Pending Conversions (Not 4 or 5)
        $pendingConversions = Lead::where('assigned_to', $userId)
            ->whereNotIn('lead_status_id', [4, 5])
            ->count();

        // 4. Target Stats (Fetch from SalesTarget)
        $target = SalesTarget::where('user_id', $userId)
            ->where(function ($q) use ($startDate, $endDate) {
                $q->whereBetween('start_date', [$startDate, $endDate])
                    ->orWhereBetween('end_date', [$startDate, $endDate]);
            })
            ->first();

        // 5. Total Revenue in Period
        $revenue = Revenue::where('submitted_by', $userId)
            ->where('status', 'approved')
            ->whereBetween('created_at', [$startDate, $endDate])
            ->sum('final_amount');

        // 6. Calculate Conversion Percentage
        $conversionPercentage = $achievedLeads > 0 ? round(($achievedConversions / $achievedLeads) * 100, 2) : 0;

        return [
            'leads_assigned' => $achievedLeads,
            'conversions_count' => $achievedConversions,
            'conversion_percentage' => $conversionPercentage,
            'pending_count' => $pendingConversions,
            'achieved_revenue' => (float) $revenue,
            'target' => $target ? [
                'leads' => $target->target_leads,
                'conversions' => $target->target_conversions,
                'revenue' => (float) $target->target_revenue,
            ] : null
        ];
    }
}
