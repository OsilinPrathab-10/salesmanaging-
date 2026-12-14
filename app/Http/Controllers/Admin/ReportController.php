<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Lead;
use App\Models\Campaign;
use App\Models\LeadStatus;
use App\Models\User;
use App\Models\FollowUp;
use App\Models\CallLog;
use App\Models\Conversion;
use Illuminate\Http\Request;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class ReportController extends Controller
{
    /**
     * Resolve a LeadStatus ID from its slug — never hardcode status IDs.
     */
    private function getStatusId(string $slug): int
    {
        static $cache = [];
        if (!isset($cache[$slug])) {
            $cache[$slug] = LeadStatus::where('slug', $slug)->value('id') ?? 0;
        }
        return $cache[$slug];
    }

    /**
     * Lead Source Performance Report
     */
    public function leadSource(Request $request)
    {
        $dateFrom = Carbon::parse($request->get('date_from', now()->subDays(30)))->startOfDay();
        $dateTo = Carbon::parse($request->get('date_to', now()))->endOfDay();

        if ($request->ajax()) {
            $convertedId = $this->getStatusId('converted');
            $sources = Lead::whereBetween('created_at', [$dateFrom, $dateTo])
                ->select('source_platform')
                ->selectRaw('COUNT(*) as total_leads')
                ->selectRaw("SUM(CASE WHEN lead_status_id = {$convertedId} THEN 1 ELSE 0 END) as conversions")
                ->selectRaw("ROUND(SUM(CASE WHEN lead_status_id = {$convertedId} THEN 1 ELSE 0 END) * 100.0 / COUNT(*), 2) as conversion_rate")
                ->groupBy('source_platform')
                ->orderByDesc('total_leads')
                ->get();

            return response()->json([
                'success' => true,
                'data' => $sources->map(function ($source) {
                    return [
                        'source' => ucfirst($source->source_platform ?? 'Unknown'),
                        'total_leads' => $source->total_leads,
                        'conversions' => $source->conversions,
                        'conversion_rate' => $source->conversion_rate,
                        'pending' => $source->total_leads - $source->conversions,
                    ];
                })
            ]);
        }

        return view('admin.reports.lead-source');
    }

    /**
     * Campaign ROI Analysis Report
     */
    public function campaignROI(Request $request)
    {
        $dateFrom = Carbon::parse($request->get('date_from', now()->subDays(30)))->startOfDay();
        $dateTo   = Carbon::parse($request->get('date_to', now()))->endOfDay();

        if ($request->ajax()) {
            $campaignQuery = Campaign::with([
                'leads' => function ($query) use ($dateFrom, $dateTo) {
                    $query->whereBetween('created_at', [$dateFrom, $dateTo]);
                }
            ]);

            // Filter by campaign ID or name search
            if ($request->filled('campaign_id')) {
                $campaignQuery->where('id', $request->campaign_id);
            }
            if ($request->filled('campaign_search')) {
                $campaignQuery->where(function ($q) use ($request) {
                    $q->where('name', 'LIKE', '%' . $request->campaign_search . '%')
                      ->orWhere('campaign_id', 'LIKE', '%' . $request->campaign_search . '%');
                });
            }

            $campaigns = $campaignQuery->get();

            $data = $campaigns->map(function ($campaign) {
                $totalLeads     = $campaign->leads->count();
                $convertedId    = $this->getStatusId('converted');
            $conversions    = $campaign->leads->where('lead_status_id', $convertedId)->count();
                $conversionRate = $totalLeads > 0 ? round(($conversions / $totalLeads) * 100, 2) : 0;
                $costPerLead    = $campaign->budget && $totalLeads > 0 ? round($campaign->budget / $totalLeads, 2) : 0;
                $roi            = $campaign->calculateROI();

                return [
                    'id'              => $campaign->id,
                    'campaign_id'     => $campaign->campaign_id ?? '—',
                    'campaign'        => $campaign->name,
                    'platform'        => $campaign->platform ?? 'N/A',
                    'budget'          => number_format($campaign->budget ?? 0, 2),
                    'total_leads'     => $totalLeads,
                    'conversions'     => $conversions,
                    'conversion_rate' => $conversionRate,
                    'cost_per_lead'   => $costPerLead,
                    'roi'             => $roi,
                    'status'          => $campaign->status ?? 'active',
                    'start_date'      => $campaign->start_date?->format('d M Y') ?? '—',
                    'end_date'        => $campaign->end_date?->format('d M Y') ?? '—',
                ];
            });

            return response()->json([
                'success' => true,
                'data'    => $data,
                'totals'  => [
                    'total_campaigns' => $campaigns->count(),
                    'total_leads'     => $data->sum('total_leads'),
                    'total_budget'    => number_format($campaigns->sum('budget'), 2),
                    'total_conversions' => $data->sum('conversions'),
                    'avg_conversion_rate' => $data->count() > 0
                        ? round($data->avg('conversion_rate'), 2) : 0,
                ],
            ]);
        }

        $campaigns = Campaign::orderBy('name')->get(['id', 'name', 'campaign_id']);
        return view('admin.reports.campaign-roi', compact('campaigns'));
    }

    /**
     * Conversion Funnel Report
     */
    public function conversionFunnel(Request $request)
    {
        $dateFrom = Carbon::parse($request->get('date_from', now()->subDays(30)))->startOfDay();
        $dateTo   = Carbon::parse($request->get('date_to', now()))->endOfDay();

        if ($request->ajax()) {
            // Resolve status IDs dynamically from slugs — never rely on hardcoded IDs
            $slugsNeeded = ['new', 'interested', 'positive', 'follow-up', 'converted', 'not-interested', 'mark-as-lost'];
            $statusMap   = \App\Models\LeadStatus::whereIn('slug', $slugsNeeded)
                ->pluck('id', 'slug');   // ['new' => 1, 'converted' => 3, ...]

            // Define funnel stages in order (slug => display label)
            $stages = [
                'new'            => 'New Leads',
                'interested'     => 'Interested',
                'positive'       => 'Positive',
                'follow-up'      => 'Follow-up',
                'converted'      => 'Converted',
                'not-interested' => 'Not Interested',
                'mark-as-lost'   => 'Lost',
            ];

            $funnelData    = [];
            $previousCount = null;

            foreach ($stages as $slug => $label) {
                $statusId = $statusMap[$slug] ?? null;

                // If slug not found in DB, skip with zero count
                $count = $statusId
                    ? Lead::where('lead_status_id', $statusId)
                        ->whereBetween('created_at', [$dateFrom, $dateTo])
                        ->count()
                    : 0;

                $dropoff     = $previousCount !== null ? max(0, $previousCount - $count) : 0;
                $dropoffRate = $previousCount  > 0     ? round(($dropoff / $previousCount) * 100, 2) : 0;

                $funnelData[] = [
                    'stage'        => $slug,
                    'label'        => $label,
                    'count'        => $count,
                    'dropoff'      => $dropoff,
                    'dropoff_rate' => $dropoffRate,
                    'status_id'    => $statusId,
                ];

                // Only advance $previousCount for forward-funnel stages (up to converted)
                if (!in_array($slug, ['not-interested', 'mark-as-lost'])) {
                    $previousCount = $count;
                }
            }

            return response()->json([
                'success' => true,
                'data' => $funnelData
            ]);
        }

        return view('admin.reports.conversion-funnel');
    }

    /**
     * Sales Performance Ranking Report
     */
    public function salesPerformance(Request $request)
    {
        $dateFrom = Carbon::parse($request->get('date_from', now()->subDays(30)))->startOfDay();
        $dateTo = Carbon::parse($request->get('date_to', now()))->endOfDay();

        if ($request->ajax()) {
            $salesExecutives = User::role('Sales Executive')->get();

            $performance = $salesExecutives->map(function ($user) use ($dateFrom, $dateTo) {
                // Count BOTH newly created leads AND reassigned leads
                $assignedLeadIds = \App\Models\LeadAssignment::where('assigned_to', $user->id)
                    ->whereBetween('created_at', [$dateFrom, $dateTo])
                    ->pluck('lead_id')
                    ->unique();

                $createdLeadIds = Lead::where('assigned_to', $user->id)
                    ->whereBetween('created_at', [$dateFrom, $dateTo])
                    ->pluck('id');

                $reassignedLeadIds = Lead::where('assigned_to', $user->id)
                    ->whereBetween('reassigned_at', [$dateFrom, $dateTo])
                    ->pluck('id');

                $convertedLeadIds = \App\Models\Customer::where('assigned_to', $user->id)
                    ->whereBetween('created_at', [$dateFrom, $dateTo])
                    ->pluck('lead_id');

                // Merge all sets of lead IDs to ensure complete 'Total Leads' for the period
                $allLeadIds = $assignedLeadIds->merge($createdLeadIds)
                    ->merge($reassignedLeadIds)
                    ->merge($convertedLeadIds)
                    ->unique();
                $achievedLeads = Lead::whereIn('id', $allLeadIds)->count();

                // Count conversions (customers) with proper filtering
                $achievedConversions = \App\Models\Customer::join('leads', 'customers.lead_id', '=', 'leads.id')
                    ->where('customers.assigned_to', $user->id)
                    ->whereBetween('customers.created_at', [$dateFrom, $dateTo])
                    ->where('leads.is_blocked', false)
                    ->where('leads.is_reported', false)
                    ->count();

                // Calculate revenue from approved revenue records
                $achievedRevenue = \App\Models\Revenue::where('submitted_by', $user->id)
                    ->where('status', 'approved')
                    ->whereBetween('created_at', [$dateFrom, $dateTo])
                    ->sum('final_amount');

                // Calculate total call duration from CallLog (single source of truth)
                $callDurationSeconds = CallLog::where('user_id', $user->id)
                    ->whereBetween('called_at', [$dateFrom, $dateTo])
                    ->sum('duration');

                $formattedCallDuration = sprintf(
                    '%02dh %02dm %02ds',
                    floor($callDurationSeconds / 3600),
                    floor(($callDurationSeconds % 3600) / 60),
                    $callDurationSeconds % 60
                );

                // Calculate conversion rate
                $conversionRate = $achievedLeads > 0 ? round(($achievedConversions / $achievedLeads) * 100, 2) : 0;

                // Calculate Score (10 points per conversion, 1 point per 1000 revenue)
                $score = ($achievedConversions * 10) + ($achievedRevenue / 1000);

                // Additional metrics for UI consistency
                $followUpsCount = FollowUp::where('user_id', $user->id)
                    ->whereBetween('created_at', [$dateFrom, $dateTo])
                    ->count();

                $avgResponseTime = FollowUp::where('user_id', $user->id)
                    ->where('status', 'completed')
                    ->whereBetween('created_at', [$dateFrom, $dateTo])
                    ->avg(DB::raw('TIMESTAMPDIFF(HOUR, created_at, completed_at)')) ?? 0;

                return [
                    'user' => $user->name,
                    'role' => $user->roles->first()?->name ?? 'Sales Executive',
                    'total_leads' => $achievedLeads,
                    'conversions' => $achievedConversions,
                    'conversion_rate' => $conversionRate,
                    'revenue' => (float) $achievedRevenue,
                    'call_duration' => $formattedCallDuration,
                    'follow_ups' => $followUpsCount,
                    'avg_response_time' => round($avgResponseTime, 1),
                    'score' => round($score, 2),
                ];
            });

            // Sort by score desc, then name asc
            $sortedPerformance = $performance->sort(function ($a, $b) {
                if ($a['score'] === $b['score']) {
                    return $a['user'] <=> $b['user'];
                }
                return $b['score'] <=> $a['score'];
            })->values();

            // Add rank position
            $rankedPerformance = $sortedPerformance->map(function ($item, $index) {
                $item['rank'] = $index + 1;
                return $item;
            });

            return response()->json([
                'success' => true,
                'data' => $rankedPerformance
            ]);
        }

        return view('admin.reports.sales-performance');
    }

    /**
     * Follow-Up Efficiency Report
     */
    public function followUpEfficiency(Request $request)
    {
        $dateFrom = Carbon::parse($request->get('date_from', now()->subDays(30)))->startOfDay();
        $dateTo = Carbon::parse($request->get('date_to', now()))->endOfDay();

        if ($request->ajax()) {
            $users = User::role(['Sales Executive', 'Manager'])
                ->get();

            $efficiency = $users->map(function ($user) use ($dateFrom, $dateTo) {
                $followUps = FollowUp::where('user_id', $user->id)
                    ->whereBetween('created_at', [$dateFrom, $dateTo])
                    ->get();

                $totalFollowUps = $followUps->count();
                $completedFollowUps = $followUps->where('status', 'completed')->count();
                $pendingFollowUps = $followUps->where('status', 'pending')->count();
                $overdueFollowUps = $followUps->where('status', 'overdue')->count();

                $completionRate = $totalFollowUps > 0 ? round(($completedFollowUps / $totalFollowUps) * 100, 2) : 0;

                // Average time to complete follow-up
                $avgCompletionTime = $followUps->where('status', 'completed')->avg(function ($followUp) {
                    if ($followUp->completed_at && $followUp->created_at) {
                        return $followUp->created_at->diffInHours($followUp->completed_at);
                    }
                    return 0;
                });

                return [
                    'user' => $user->name,
                    'total_follow_ups' => $totalFollowUps,
                    'completed' => $completedFollowUps,
                    'pending' => $pendingFollowUps,
                    'overdue' => $overdueFollowUps,
                    'completion_rate' => $completionRate,
                    'avg_completion_time' => round($avgCompletionTime ?? 0, 2),
                ];
            })->sortByDesc('completion_rate')->values();

            return response()->json([
                'success' => true,
                'data' => $efficiency
            ]);
        }

        return view('admin.reports.follow-up-efficiency');
    }

    /**
     * Export Report to Excel
     */
    public function exportExcel(Request $request)
    {
        $reportType = $request->get('type');
        $dateFrom = Carbon::parse($request->get('date_from', now()->subDays(30)))->startOfDay();
        $dateTo = Carbon::parse($request->get('date_to', now()))->endOfDay();

        $data = [];
        $filename = '';

        switch ($reportType) {
            case 'lead-source':
                $convertedId = $this->getStatusId('converted');
                $sources = Lead::whereBetween('created_at', [$dateFrom, $dateTo])
                    ->select('source_platform')
                    ->selectRaw('COUNT(*) as total_leads')
                    ->selectRaw("SUM(CASE WHEN lead_status_id = {$convertedId} THEN 1 ELSE 0 END) as conversions")
                    ->selectRaw("ROUND(SUM(CASE WHEN lead_status_id = {$convertedId} THEN 1 ELSE 0 END) * 100.0 / COUNT(*), 2) as conversion_rate")
                    ->groupBy('source_platform')
                    ->orderByDesc('total_leads')
                    ->get();

                $data = $sources->map(function ($source) {
                    return [
                        'Source' => ucfirst($source->source_platform ?? 'Unknown'),
                        'Total Leads' => $source->total_leads,
                        'Conversions' => $source->conversions,
                        'Conversion Rate (%)' => $source->conversion_rate,
                        'Pending' => $source->total_leads - $source->conversions,
                    ];
                });
                $filename = 'lead_source_report_' . now()->format('Y-m-d_His') . '.xlsx';
                break;

            case 'sales-performance':
                $salesExecutives = User::role('Sales Executive')->get();
                $performance = $salesExecutives->map(function ($user) use ($dateFrom, $dateTo) {
                    $assignedLeadIds = \App\Models\LeadAssignment::where('assigned_to', $user->id)
                        ->whereBetween('created_at', [$dateFrom, $dateTo])
                        ->pluck('lead_id')
                        ->unique();

                    $createdLeadIds = Lead::where('assigned_to', $user->id)
                        ->whereBetween('created_at', [$dateFrom, $dateTo])
                        ->pluck('id');

                    $allLeadIds = $assignedLeadIds->merge($createdLeadIds)->unique();
                    $achievedLeads = Lead::whereIn('id', $allLeadIds)->count();

                    $achievedConversions = \App\Models\Customer::join('leads', 'customers.lead_id', '=', 'leads.id')
                        ->where('customers.assigned_to', $user->id)
                        ->whereBetween('customers.created_at', [$dateFrom, $dateTo])
                        ->where('leads.is_blocked', false)
                        ->where('leads.is_reported', false)
                        ->count();

                    $achievedRevenue = \App\Models\Revenue::where('submitted_by', $user->id)
                        ->where('status', 'approved')
                        ->whereBetween('created_at', [$dateFrom, $dateTo])
                        ->sum('final_amount');

                    $conversionRate = $achievedLeads > 0 ? round(($achievedConversions / $achievedLeads) * 100, 2) : 0;
                    $score = ($achievedConversions * 10) + ($achievedRevenue / 1000);

                    return [
                        'User' => $user->name,
                        'Role' => $user->roles->first()?->name ?? 'Sales Executive',
                        'Total Leads' => $achievedLeads,
                        'Conversions' => $achievedConversions,
                        'Conversion Rate (%)' => $conversionRate,
                        'Revenue' => (float) $achievedRevenue,
                        'Score' => round($score, 2),
                    ];
                });
                $data = $performance->sortByDesc('Score')->values();
                $filename = 'sales_performance_report_' . now()->format('Y-m-d_His') . '.xlsx';
                break;

            case 'campaign-roi':
                $campaigns = Campaign::with([
                    'leads' => function ($query) use ($dateFrom, $dateTo) {
                        $query->whereBetween('created_at', [$dateFrom, $dateTo]);
                    }
                ])->get();

                $data = $campaigns->map(function ($campaign) {
                    $convertedId    = $this->getStatusId('converted');
                    $totalLeads     = $campaign->leads->count();
                    $conversions    = $campaign->leads->where('lead_status_id', $convertedId)->count();
                    $conversionRate = $totalLeads > 0 ? round(($conversions / $totalLeads) * 100, 2) : 0;
                    $costPerLead = $campaign->budget && $totalLeads > 0 ? round($campaign->budget / $totalLeads, 2) : 0;

                    return [
                        'Campaign' => $campaign->name,
                        'Platform' => $campaign->platform ?? 'N/A',
                        'Budget' => number_format($campaign->budget ?? 0, 2),
                        'Total Leads' => $totalLeads,
                        'Conversions' => $conversions,
                        'Conversion Rate (%)' => $conversionRate,
                        'Cost Per Lead' => $costPerLead,
                        'Status' => $campaign->status ?? 'active',
                    ];
                });
                $filename = 'campaign_roi_report_' . now()->format('Y-m-d_His') . '.xlsx';
                break;

            case 'conversion-funnel':
                $slugsNeeded = ['new', 'interested', 'positive', 'follow-up', 'converted', 'not-interested', 'mark-as-lost'];
                $statusMap   = \App\Models\LeadStatus::whereIn('slug', $slugsNeeded)->pluck('id', 'slug');

                $stages = [
                    'new'            => 'New Leads',
                    'interested'     => 'Interested',
                    'positive'       => 'Positive',
                    'follow-up'      => 'Follow-up',
                    'converted'      => 'Converted',
                    'not-interested' => 'Not Interested',
                    'mark-as-lost'   => 'Lost',
                ];

                $funnelData    = [];
                $previousCount = null;

                foreach ($stages as $slug => $name) {
                    $statusId = $statusMap[$slug] ?? null;
                    $count    = $statusId
                        ? Lead::where('lead_status_id', $statusId)
                            ->whereBetween('created_at', [$dateFrom, $dateTo])
                            ->count()
                        : 0;

                    $dropoff     = $previousCount !== null ? max(0, $previousCount - $count) : 0;
                    $dropoffRate = $previousCount  > 0     ? round(($dropoff / $previousCount) * 100, 2) : 0;

                    $funnelData[] = [
                        'Stage'            => $name,
                        'Count'            => $count,
                        'Drop-off'         => $dropoff,
                        'Drop-off Rate (%)' => $dropoffRate,
                    ];

                    if (!in_array($slug, ['not-interested', 'mark-as-lost'])) {
                        $previousCount = $count;
                    }
                }
                $data     = collect($funnelData);
                $filename = 'conversion_funnel_report_' . now()->format('Y-m-d_His') . '.xlsx';
                break;

            case 'follow-up-efficiency':
                $users = User::role(['Sales Executive', 'Manager'])->get();
                $efficiency = $users->map(function ($user) use ($dateFrom, $dateTo) {
                    $followUps = FollowUp::where('user_id', $user->id)
                        ->whereBetween('created_at', [$dateFrom, $dateTo])
                        ->get();

                    $totalFollowUps = $followUps->count();
                    $completedFollowUps = $followUps->where('status', 'completed')->count();
                    $pendingFollowUps = $followUps->where('status', 'pending')->count();
                    $overdueFollowUps = $followUps->where('status', 'overdue')->count();
                    $completionRate = $totalFollowUps > 0 ? round(($completedFollowUps / $totalFollowUps) * 100, 2) : 0;

                    $avgCompletionTime = $followUps->where('status', 'completed')->avg(function ($followUp) {
                        if ($followUp->completed_at && $followUp->created_at) {
                            return $followUp->created_at->diffInHours($followUp->completed_at);
                        }
                        return 0;
                    });

                    return [
                        'User' => $user->name,
                        'Total Follow-Ups' => $totalFollowUps,
                        'Completed' => $completedFollowUps,
                        'Pending' => $pendingFollowUps,
                        'Overdue' => $overdueFollowUps,
                        'Completion Rate (%)' => $completionRate,
                        'Avg Completion Time (hrs)' => round($avgCompletionTime ?? 0, 2),
                    ];
                });
                $data = $efficiency->sortByDesc('Completion Rate (%)')->values();
                $filename = 'follow_up_efficiency_report_' . now()->format('Y-m-d_His') . '.xlsx';
                break;

            case 'call-log':
                $users = User::role(['Sales Executive', 'Manager'])->get();
                $data = $users->map(function ($user) use ($dateFrom, $dateTo) {
                    $base = CallLog::where('user_id', $user->id)
                        ->whereBetween('called_at', [$dateFrom, $dateTo]);

                    $totalOutgoing = (clone $base)->where('call_type', 'outgoing')->count();
                    $totalIncoming = (clone $base)->where('call_type', 'incoming')->count();
                    $totalAnswered = (clone $base)->whereIn('status', ['answered', 'completed'])->count();
                    $totalFailed = (clone $base)->whereIn('status', ['failed', 'no_answer', 'busy'])->count();
                    $totalMissed = (clone $base)->where('status', 'missed')->count();
                    $totalCalls = (clone $base)->count();

                    $durationSeconds = CallLog::where('user_id', $user->id)
                        ->whereBetween('called_at', [$dateFrom, $dateTo])
                        ->sum('duration');

                    return [
                        'User' => $user->name,
                        'Role' => $user->roles->first()?->name ?? 'Staff',
                        'Total Calls' => $totalCalls,
                        'Outgoing' => $totalOutgoing,
                        'Incoming' => $totalIncoming,
                        'Answered' => $totalAnswered,
                        'Failed' => $totalFailed,
                        'Missed' => $totalMissed,
                        'Total Duration' => gmdate('H:i:s', $durationSeconds),
                    ];
                });
                $filename = 'call_log_report_' . now()->format('Y-m-d_His') . '.xlsx';
                break;

            case 'user-status':
                $salesExes = User::role(['Sales Executive', 'Manager'])->get();
                $statuses = \App\Models\LeadStatus::active()->onlyParents()->ordered()->get();

                $statusCounts = Lead::join('lead_statuses', 'leads.lead_status_id', '=', 'lead_statuses.id')
                    ->whereBetween('leads.status_updated_at', [$dateFrom, $dateTo])
                    ->whereIn('leads.assigned_to', $salesExes->pluck('id'))
                    ->select(
                        'leads.assigned_to',
                        DB::raw('COALESCE(lead_statuses.parent_id, lead_statuses.id) as parent_status_id'),
                        DB::raw('count(*) as total')
                    )
                    ->groupBy('leads.assigned_to', 'parent_status_id')
                    ->get()
                    ->groupBy('assigned_to');

                $data = $salesExes->map(function ($user) use ($statuses, $statusCounts) {
                    $userStats = [
                        'User' => $user->name,
                        'Role' => $user->roles->first()?->name ?? 'Sales Executive',
                    ];

                    $userCounts = $statusCounts->get($user->id, collect());
                    $total = 0;

                    foreach ($statuses as $status) {
                        $item = $userCounts->where('parent_status_id', $status->id)->first();
                        $count = $item ? $item->total : 0;
                        $userStats[$status->name] = $count;
                        $total += $count;
                    }

                    $userStats['Grand Total'] = $total;
                    return $userStats;
                });
                $filename = 'user_status_report_' . now()->format('Y-m-d_His') . '.xlsx';
                break;

            default:
                return response()->json([
                    'success' => false,
                    'message' => 'Invalid report type. Supported types: lead-source, sales-performance, campaign-roi, conversion-funnel, follow-up-efficiency, user-status'
                ], 400);
        }

        return (new \Rap2hpoutre\FastExcel\FastExcel($data))->download($filename);
    }

    /**
     * Export Report to PDF
     */
    public function exportPDF(Request $request)
    {
        $reportType = $request->get('type');
        $dateFrom = Carbon::parse($request->get('date_from', now()->subDays(30)))->startOfDay();
        $dateTo = Carbon::parse($request->get('date_to', now()))->endOfDay();

        $data = [];
        $title = '';

        switch ($reportType) {
            case 'lead-source':
                $convertedId = $this->getStatusId('converted');
                $sources = Lead::whereBetween('created_at', [$dateFrom, $dateTo])
                    ->select('source_platform')
                    ->selectRaw('COUNT(*) as total_leads')
                    ->selectRaw("SUM(CASE WHEN lead_status_id = {$convertedId} THEN 1 ELSE 0 END) as conversions")
                    ->selectRaw("ROUND(SUM(CASE WHEN lead_status_id = {$convertedId} THEN 1 ELSE 0 END) * 100.0 / COUNT(*), 2) as conversion_rate")
                    ->groupBy('source_platform')
                    ->orderByDesc('total_leads')
                    ->get();

                $data = $sources;
                $title = 'Lead Source Performance Report';
                return view('exports.reports.lead-source-pdf', compact('data', 'title', 'dateFrom', 'dateTo'));

            case 'sales-performance':
                $salesExecutives = User::role('Sales Executive')->get();
                $performance = $salesExecutives->map(function ($user) use ($dateFrom, $dateTo) {
                    $assignedLeadIds = \App\Models\LeadAssignment::where('assigned_to', $user->id)
                        ->whereBetween('created_at', [$dateFrom, $dateTo])
                        ->pluck('lead_id')
                        ->unique();

                    $createdLeadIds = Lead::where('assigned_to', $user->id)
                        ->whereBetween('created_at', [$dateFrom, $dateTo])
                        ->pluck('id');

                    $allLeadIds = $assignedLeadIds->merge($createdLeadIds)->unique();
                    $achievedLeads = Lead::whereIn('id', $allLeadIds)->count();

                    $achievedConversions = \App\Models\Customer::join('leads', 'customers.lead_id', '=', 'leads.id')
                        ->where('customers.assigned_to', $user->id)
                        ->whereBetween('customers.created_at', [$dateFrom, $dateTo])
                        ->where('leads.is_blocked', false)
                        ->where('leads.is_reported', false)
                        ->count();

                    $achievedRevenue = \App\Models\Revenue::where('submitted_by', $user->id)
                        ->where('status', 'approved')
                        ->whereBetween('created_at', [$dateFrom, $dateTo])
                        ->sum('final_amount');

                    $conversionRate = $achievedLeads > 0 ? round(($achievedConversions / $achievedLeads) * 100, 2) : 0;
                    $score = ($achievedConversions * 10) + ($achievedRevenue / 1000);

                    return (object) [
                        'user' => $user->name,
                        'role' => $user->roles->first()?->name ?? 'Sales Executive',
                        'total_leads' => $achievedLeads,
                        'conversions' => $achievedConversions,
                        'conversion_rate' => $conversionRate,
                        'revenue' => (float) $achievedRevenue,
                        'score' => round($score, 2),
                    ];
                });
                $data = $performance->sortByDesc('score')->values();
                $title = 'Sales Performance Ranking Report';
                return view('exports.reports.sales-performance-pdf', compact('data', 'title', 'dateFrom', 'dateTo'));

            case 'campaign-roi':
            case 'conversion-funnel':
            case 'follow-up-efficiency':
                // For these reports, return a simple message since they don't have PDF templates yet
                return response('<html><body style="font-family: Arial; padding: 50px; text-align: center;">
                    <h2>PDF Export</h2>
                    <p>PDF export for ' . ucwords(str_replace('-', ' ', $reportType)) . ' report is available via Excel export.</p>
                    <p>Please use the Excel export button for this report type.</p>
                    <button onclick="window.close()">Close</button>
                </body></html>');

            default:
                return response()->json([
                    'success' => false,
                    'message' => 'Invalid report type for PDF export. Supported types: lead-source, sales-performance'
                ], 400);
        }
    }
    /**
     * User Status Wise Lead Count Report
     */
    public function userStatus(Request $request)
    {
        $dateFrom = Carbon::parse($request->get('date_from', now()->subDays(30)))->startOfDay();
        $dateTo = Carbon::parse($request->get('date_to', now()))->endOfDay();

        // Get only parent statuses
        $statuses = \App\Models\LeadStatus::active()->onlyParents()->ordered()->get();

        if ($request->ajax()) {
            $salesExes = User::role(['Sales Executive', 'Manager'])->get();

            // Aggregated counts by effective parent status ID
            // Filter by status_updated_at so the date range reflects WHEN the status was last set,
            // not when the lead was originally created.
            $statusCounts = Lead::join('lead_statuses', 'leads.lead_status_id', '=', 'lead_statuses.id')
                ->whereBetween('leads.status_updated_at', [$dateFrom, $dateTo])
                ->whereIn('leads.assigned_to', $salesExes->pluck('id'))
                ->select(
                    'leads.assigned_to',
                    DB::raw('COALESCE(lead_statuses.parent_id, lead_statuses.id) as parent_status_id'),
                    DB::raw('count(*) as total')
                )
                ->groupBy('leads.assigned_to', 'parent_status_id')
                ->get()
                ->groupBy('assigned_to');

            $data = $salesExes->map(function ($user) use ($statuses, $statusCounts) {
                $userStats = [
                    'user' => $user->name,
                    'role' => $user->roles->first()?->name ?? 'Sales Executive',
                ];

                $userCounts = $statusCounts->get($user->id, collect());
                $total = 0;

                foreach ($statuses as $status) {
                    // Look for the count assigned to this parent status ID
                    $item = $userCounts->where('parent_status_id', $status->id)->first();
                    $count = $item ? $item->total : 0;
                    $userStats['status_' . $status->id] = $count;
                    $total += $count;
                }

                $userStats['total'] = $total;

                return $userStats;
            });

            return response()->json([
                'success' => true,
                'data' => $data,
                'statuses' => $statuses
            ]);
        }

        return view('admin.reports.user-status', compact('statuses'));
    }

    /**
     * User-wise Call Log Report
     * Shows outgoing, incoming, answered, failed calls per user, with today/previous filters
     */
    public function callLogReport(Request $request)
    {
        if ($request->ajax()) {
            $filter = $request->get('filter', 'today');
            $userId = $request->get('user_id'); // optional single user filter

            if ($filter === 'today') {
                $dateFrom = Carbon::today()->startOfDay();
                $dateTo = Carbon::today()->endOfDay();
            } elseif ($filter === 'yesterday') {
                $dateFrom = Carbon::yesterday()->startOfDay();
                $dateTo = Carbon::yesterday()->endOfDay();
            } elseif ($filter === 'this_week') {
                $dateFrom = Carbon::now()->startOfWeek();
                $dateTo = Carbon::now()->endOfWeek();
            } elseif ($filter === 'last_week') {
                $dateFrom = Carbon::now()->subWeek()->startOfWeek();
                $dateTo = Carbon::now()->subWeek()->endOfWeek();
            } elseif ($filter === 'custom') {
                $dateFrom = Carbon::parse($request->get('date_from', now()->subDays(7)))->startOfDay();
                $dateTo = Carbon::parse($request->get('date_to', now()))->endOfDay();
            } else {
                // Default: previous 7 days (excluding today)
                $dateFrom = Carbon::now()->subDays(7)->startOfDay();
                $dateTo = Carbon::yesterday()->endOfDay();
            }

            $usersQuery = User::role(['Sales Executive', 'Manager']);
            if ($userId) {
                $usersQuery->where('id', $userId);
            }
            $users = $usersQuery->get();

            $data = $users->map(function ($user) use ($dateFrom, $dateTo) {
                $base = CallLog::where('user_id', $user->id)
                    ->whereBetween('called_at', [$dateFrom, $dateTo]);

                $totalOutgoing = (clone $base)->where('call_type', 'outgoing')->count();
                $totalIncoming = (clone $base)->where('call_type', 'incoming')->count();
                $totalAnswered = (clone $base)->whereIn('status', ['answered', 'completed'])->count();
                $totalFailed = (clone $base)->whereIn('status', ['failed', 'no_answer', 'busy'])->count();
                $totalMissed = (clone $base)->where('status', 'missed')->count();
                $totalCalls = (clone $base)->count();

                // Duration from CallLog table
                $durationSeconds = CallLog::where('user_id', $user->id)
                    ->whereBetween('called_at', [$dateFrom, $dateTo])
                    ->sum('duration');

                return [
                    'user_id' => $user->id,
                    'user' => $user->name,
                    'role' => $user->roles->first()?->name ?? 'Staff',
                    'total_calls' => $totalCalls,
                    'outgoing' => $totalOutgoing,
                    'incoming' => $totalIncoming,
                    'answered' => $totalAnswered,
                    'failed' => $totalFailed,
                    'missed' => $totalMissed,
                    'total_duration' => gmdate('H:i:s', $durationSeconds),
                ];
            })->sortByDesc('total_calls')->values();

            return response()->json([
                'success' => true,
                'data' => $data,
                'period' => [
                    'from' => $dateFrom->format('d M Y'),
                    'to' => $dateTo->format('d M Y'),
                ],
            ]);
        }

        $users = User::role(['Sales Executive', 'Manager'])->get(['id', 'name']);
        return view('admin.reports.call-log', compact('users'));
    }

    /**
     * Hourly Call Analysis Report (8 AM – 9 PM)
     * Returns incoming + outgoing call counts broken down by hour, per sales user.
     */
    public function callHourlyAnalysis(Request $request)
    {
        if ($request->ajax()) {
            // Parse dates in IST (app timezone)
            $dateFrom = Carbon::parse($request->get('date_from', now()->format('Y-m-d')))->startOfDay();
            $dateTo   = Carbon::parse($request->get('date_to',   now()->format('Y-m-d')))->endOfDay();
            $userId   = $request->get('user_id');

            // Business hours: 8 AM (8) to 9 PM (21 inclusive)
            $startHour = 8;
            $endHour   = 21;

            $usersQuery = User::role(['Sales Executive', 'Manager']);
            if ($userId) {
                $usersQuery->where('id', $userId);
            }
            $users = $usersQuery->get(['id', 'name']);

            // Build hour slots 8→21
            $hours = range($startHour, $endHour);

            // Aggregate from DB: per user, per hour, per call_type → count
            $rawCounts = CallLog::whereBetween('called_at', [$dateFrom, $dateTo])
                ->whereIn('user_id', $users->pluck('id'))
                ->whereRaw("HOUR(called_at) BETWEEN ? AND ?", [$startHour, $endHour])
                ->whereIn('call_type', ['incoming', 'outgoing'])
                ->select(
                    'user_id',
                    DB::raw("HOUR(called_at) as hour"),
                    'call_type',
                    DB::raw('COUNT(*) as total_calls'),
                    DB::raw('SUM(duration) as total_duration')
                )
                ->groupBy('user_id', 'hour', 'call_type')
                ->get()
                ->groupBy('user_id');

            // Reshape for frontend: per-user hourly breakdown
            $data = $users->map(function ($user) use ($rawCounts, $hours) {
                $userCounts = $rawCounts->get($user->id, collect());

                $hourlyData = collect($hours)->map(function ($h) use ($userCounts) {
                    $incLog = $userCounts->where('hour', $h)->where('call_type', 'incoming')->first();
                    $outLog = $userCounts->where('hour', $h)->where('call_type', 'outgoing')->first();
                    
                    $incomingDur = $incLog?->total_duration ?? 0;
                    $outgoingDur = $outLog?->total_duration ?? 0;
                    $incomingCount = $incLog?->total_calls ?? 0;
                    $outgoingCount = $outLog?->total_calls ?? 0;

                    return [
                        'hour'     => $h,
                        'label'    => sprintf('%02d:00', $h),
                        'incoming' => (int) $incomingDur, // duration in seconds
                        'outgoing' => (int) $outgoingDur, // duration in seconds
                        'total'    => (int) $incomingDur + (int) $outgoingDur,
                        'inc_count' => (int) $incomingCount,
                        'out_count' => (int) $outgoingCount,
                        'total_count' => (int) $incomingCount + (int) $outgoingCount,
                    ];
                });

                $totalInDur  = $hourlyData->sum('incoming');
                $totalOutDur = $hourlyData->sum('outgoing');
                $totalCalls = $hourlyData->sum('total_count');
                $peakHour = $hourlyData->sortByDesc('total')->first();

                return [
                    'user_id'     => $user->id,
                    'user'        => $user->name,
                    'hourly'      => $hourlyData->values(),
                    'total_in'    => $totalInDur, // duration
                    'total_out'   => $totalOutDur, // duration
                    'total_calls' => $totalCalls, // count
                    'total_time'  => $totalInDur + $totalOutDur,
                    'peak_hour'   => $peakHour ? $peakHour['label'] : '—',
                    'peak_total'  => $peakHour ? $peakHour['total'] : 0,
                ];
            })->sortByDesc('total_calls')->values();

            // Aggregate totals across all users per hour (for the global chart)
            $globalHourly = collect($hours)->map(function ($h) use ($rawCounts, $users) {
                $incomingDur = 0; $outgoingDur = 0;
                $incomingCount = 0; $outgoingCount = 0;
                foreach ($users->pluck('id') as $uid) {
                    $uc = $rawCounts->get($uid, collect());
                    $incLog = $uc->where('hour', $h)->where('call_type', 'incoming')->first();
                    $outLog = $uc->where('hour', $h)->where('call_type', 'outgoing')->first();

                    $incomingDur += (int) ($incLog?->total_duration ?? 0);
                    $outgoingDur += (int) ($outLog?->total_duration ?? 0);
                    $incomingCount += (int) ($incLog?->total_calls ?? 0);
                    $outgoingCount += (int) ($outLog?->total_calls ?? 0);
                }
                return [
                    'hour'     => $h,
                    'label'    => sprintf('%02d:00', $h),
                    'incoming' => $incomingDur,
                    'outgoing' => $outgoingDur,
                    'total'    => $incomingDur + $outgoingDur,
                    'inc_count' => $incomingCount,
                    'out_count' => $outgoingCount,
                    'total_count' => $incomingCount + $outgoingCount,
                ];
            });

            return response()->json([
                'success'       => true,
                'hours'         => collect($hours)->map(fn($h) => sprintf('%02d:00', $h))->values(),
                'users'         => $data,
                'global_hourly' => $globalHourly->values(),
                'period'        => [
                    'from' => $dateFrom->format('d M Y'),
                    'to'   => $dateTo->format('d M Y'),
                ],
            ]);
        }

        $users = User::role(['Sales Executive', 'Manager'])->get(['id', 'name']);
        return view('admin.reports.call-log-analysis', compact('users'));
    }

    /**
     * Lead Aging Report
     */
    public function leadAging(Request $request)
    {
        $salesExecutives = User::role(['Sales Executive', 'Manager'])
            ->orWhereHas('assignedLeads')
            ->orderBy('name')
            ->get(['id', 'name', 'email']);

        $products = \App\Models\Product::active()->ordered()->get(['id', 'name']);

        if ($request->ajax()) {
            $dateFrom  = Carbon::parse($request->get('date_from', now()->subDays(90)))->startOfDay();
            $dateTo    = Carbon::parse($request->get('date_to', now()))->endOfDay();
            $userId    = $request->get('user_id');
            $productId = $request->get('product_id');
            $source    = $request->get('source');
            $agingMin  = (int) $request->get('aging_min', 7);
            $dateType  = $request->get('date_type', 'last_call');

            // Excluded parent statuses (Mark as Lost, Spam/Junk, Converted) & their child sub-statuses
            $excludedSlugs = ['mark-as-lost', 'spam-junk', 'converted', 'lost', 'junk', 'spam'];
            $parentExcludedIds = LeadStatus::whereIn('slug', $excludedSlugs)->pluck('id')->toArray();
            $childExcludedIds  = LeadStatus::whereIn('parent_id', $parentExcludedIds)->pluck('id')->toArray();
            $excludedStatusIds = array_values(array_unique(array_merge($parentExcludedIds, $childExcludedIds)));

            $query = Lead::with(['assignedUser', 'status', 'product', 'latestCallLog', 'lastFollowUp'])
                ->whereNotNull('assigned_to')
                ->where('is_blocked', false)
                ->where('is_reported', false);

            if (!empty($excludedStatusIds)) {
                $query->whereNotIn('lead_status_id', $excludedStatusIds);
            }

            if (!empty($userId)) {
                $query->where('assigned_to', $userId);
            }

            if (!empty($productId)) {
                $query->where('product_id', $productId);
            }

            if (!empty($source)) {
                $query->where('source_platform', $source);
            }

            $leads = $query->get();
            $now   = now();

            $userGrouped = [];
            $allLeadsMap = [];

            foreach ($leads as $lead) {
                $refDate = match ($dateType) {
                    'status_updated_at' => $lead->status_updated_at ?? $lead->created_at,
                    default             => $lead->latestCallLog?->called_at ?? $lead->created_at,
                };

                if (!$refDate) {
                    $refDate = $lead->created_at ?? $now;
                }

                if ($refDate < $dateFrom || $refDate > $dateTo) {
                    continue;
                }

                $agingDays = (int) floor($refDate->diffInDays($now));

                if ($agingDays < $agingMin) {
                    continue;
                }

                $uId      = $lead->assigned_to;
                $userName = $lead->assignedUser?->name ?? 'Unassigned User';

                if (!isset($userGrouped[$uId])) {
                    $userGrouped[$uId] = [
                        'id'     => $uId,
                        'user'   => $userName,
                        'total'  => 0,
                        'd7'     => 0,
                        'd15'    => 0,
                        'd30'    => 0,
                        'd60'    => 0,
                        'd90'    => 0,
                        'd120'   => 0,
                        'oldest' => 0,
                    ];
                }

                $userGrouped[$uId]['total']++;
                if ($agingDays >= 7)   $userGrouped[$uId]['d7']++;
                if ($agingDays >= 15)  $userGrouped[$uId]['d15']++;
                if ($agingDays >= 30)  $userGrouped[$uId]['d30']++;
                if ($agingDays >= 60)  $userGrouped[$uId]['d60']++;
                if ($agingDays >= 90)  $userGrouped[$uId]['d90']++;
                if ($agingDays >= 120) $userGrouped[$uId]['d120']++;

                if ($agingDays > $userGrouped[$uId]['oldest']) {
                    $userGrouped[$uId]['oldest'] = $agingDays;
                }

                $allLeadsMap[$uId][] = [
                    'leadId'       => 'LD-' . $lead->id,
                    'name'         => $lead->full_name,
                    'mobile'       => $lead->phone ?? 'N/A',
                    'product'      => $lead->product?->name ?? $lead->interested_product ?? 'N/A',
                    'status'       => $lead->status?->name ?? 'Active',
                    'assigned'     => $lead->assigned_at ? $lead->assigned_at->format('Y-m-d') : $lead->created_at->format('Y-m-d'),
                    'lastActivity' => $refDate->format('Y-m-d'),
                    'aging'        => $agingDays,
                    'user'         => $userName,
                ];
            }

            $userList = array_values($userGrouped);
            usort($userList, fn($a, $b) => $b['total'] <=> $a['total']);

            return response()->json([
                'success'      => true,
                'data'         => $userList,
                'lead_details' => $allLeadsMap,
            ]);
        }

        return view('admin.reports.lead-aging', compact('salesExecutives', 'products'));
    }

    /**
     * Lead Aging Details Page
     */
    public function leadAgingDetails(Request $request)
    {
        $salesExecutives = User::role(['Sales Executive', 'Manager'])
            ->orWhereHas('assignedLeads')
            ->orderBy('name')
            ->get(['id', 'name', 'email']);

        $products = \App\Models\Product::active()->ordered()->get(['id', 'name']);
        $leadStatuses = LeadStatus::active()->orderBy('name')->get(['id', 'name']);

        $dateFrom  = Carbon::parse($request->get('date_from', now()->subDays(90)))->startOfDay();
        $dateTo    = Carbon::parse($request->get('date_to', now()))->endOfDay();
        $userId    = $request->get('user_id');
        $productId = $request->get('product_id');
        $statusId  = $request->get('status_id');
        $source    = $request->get('source');
        $agingMin  = (int) $request->get('aging_min', 0);
        $dateType  = $request->get('date_type', 'last_call');
        $search    = trim($request->get('q', ''));

        // Excluded parent statuses (Mark as Lost, Spam/Junk, Converted) & their child sub-statuses
        $excludedSlugs = ['mark-as-lost', 'spam-junk', 'converted', 'lost', 'junk', 'spam'];
        $parentExcludedIds = LeadStatus::whereIn('slug', $excludedSlugs)->pluck('id')->toArray();
        $childExcludedIds  = LeadStatus::whereIn('parent_id', $parentExcludedIds)->pluck('id')->toArray();
        $excludedStatusIds = array_values(array_unique(array_merge($parentExcludedIds, $childExcludedIds)));

        $query = Lead::with(['assignedUser', 'status', 'product', 'latestCallLog', 'lastFollowUp'])
            ->whereNotNull('assigned_to')
            ->where('is_blocked', false)
            ->where('is_reported', false);

        if (!empty($excludedStatusIds)) {
            $query->whereNotIn('lead_status_id', $excludedStatusIds);
        }

        if (!empty($userId)) {
            $query->where('assigned_to', $userId);
        }

        if (!empty($productId)) {
            $query->where('product_id', $productId);
        }

        if (!empty($statusId)) {
            $query->where('lead_status_id', $statusId);
        }

        if (!empty($source)) {
            $query->where('source_platform', $source);
        }

        if (!empty($search)) {
            $query->where(function($q) use ($search) {
                $q->where('full_name', 'like', "%{$search}%")
                  ->orWhere('phone', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('id', 'like', "%{$search}%");
            });
        }

        $leads = $query->get();
        $now   = now();
        $filteredLeads = [];

        foreach ($leads as $lead) {
            $refDate = match ($dateType) {
                'status_updated_at' => $lead->status_updated_at ?? $lead->created_at,
                default             => $lead->latestCallLog?->called_at ?? $lead->created_at,
            };

            if (!$refDate) {
                $refDate = $lead->created_at ?? $now;
            }

            if ($refDate < $dateFrom || $refDate > $dateTo) {
                continue;
            }

            $agingDays = (int) floor($refDate->diffInDays($now));

            if ($agingDays < $agingMin) {
                continue;
            }

            $filteredLeads[] = [
                'id'           => $lead->id,
                'lead_id'      => 'LD-' . $lead->id,
                'name'         => $lead->full_name,
                'mobile'       => $lead->phone ?? 'N/A',
                'email'        => $lead->email ?? 'N/A',
                'product'      => $lead->product?->name ?? $lead->interested_product ?? 'N/A',
                'status'       => $lead->status?->name ?? 'Active',
                'status_color' => $lead->status?->color_code ?? '#17a2b8',
                'assigned_user'=> $lead->assignedUser?->name ?? 'Unassigned',
                'assigned_to'  => $lead->assigned_to,
                'assigned_at'  => $lead->assigned_at ? $lead->assigned_at->format('Y-m-d') : $lead->created_at->format('Y-m-d'),
                'last_activity'=> $refDate->format('Y-m-d H:i'),
                'aging_days'   => $agingDays,
                'created_at'   => $lead->created_at ? $lead->created_at->format('Y-m-d') : 'N/A',
            ];
        }

        usort($filteredLeads, fn($a, $b) => $b['aging_days'] <=> $a['aging_days']);

        $perPage     = (int) $request->get('per_page', 15);
        $currentPage = (int) $request->get('page', 1);
        $total       = count($filteredLeads);
        $offset      = ($currentPage - 1) * $perPage;
        $itemsForCurrentPage = array_slice($filteredLeads, $offset, $perPage);

        $paginatedLeads = new \Illuminate\Pagination\LengthAwarePaginator(
            $itemsForCurrentPage,
            $total,
            $perPage,
            $currentPage,
            ['path' => $request->url(), 'query' => $request->query()]
        );

        $avgAging    = $total > 0 ? round(collect($filteredLeads)->avg('aging_days')) : 0;
        $oldestAging = $total > 0 ? collect($filteredLeads)->max('aging_days') : 0;

        if ($request->ajax()) {
            return response()->json([
                'success'      => true,
                'total'        => $total,
                'current_page' => $currentPage,
                'per_page'     => $perPage,
                'last_page'    => $paginatedLeads->lastPage(),
                'from'         => $total > 0 ? $offset + 1 : 0,
                'to'           => min($offset + $perPage, $total),
                'avg_aging'    => $avgAging,
                'oldest_aging' => $oldestAging,
                'leads'        => array_values($itemsForCurrentPage),
                'all_leads'    => $filteredLeads,
            ]);
        }

        $selectedUser = $userId ? User::find($userId) : null;

        return view('admin.reports.lead-aging-details', compact(
            'salesExecutives',
            'products',
            'leadStatuses',
            'paginatedLeads',
            'filteredLeads',
            'selectedUser',
            'dateFrom',
            'dateTo',
            'userId',
            'productId',
            'statusId',
            'source',
            'agingMin',
            'dateType',
            'search',
            'avgAging',
            'oldestAging',
            'perPage'
        ));
    }
}
