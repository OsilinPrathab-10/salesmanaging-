<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Lead;
use App\Models\LeadStatus;
use App\Models\Campaign;
use App\Models\User;
use App\Models\Conversion;
use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;

use Illuminate\Support\Facades\Auth;

class DashboardController extends Controller
{
    /**
     * Get the base lead query scoped by role
     */
    private function getLeadQuery()
    {
        $user = Auth::user();
        $query = Lead::query();
        
        // Sales Executive: only see their own leads
        if ($user->hasRole('Sales Executive') && !$user->can('leads.view_all')) {
            $query->where('assigned_to', $user->id);
        }

        // Digital Marketing on an outsourced team: only see their team's leads
        if ($user->hasRole('Digital Marketing') && $user->team_id) {
            $team = $user->team;
            if ($team && !$team->is_internal) {
                $query->where('team_id', $user->team_id);
            }
        }
        
        return $query;
    }

    /**
     * Display the main dashboard
     */
    public function index()
    {
        return view('admin.dashboard.index');
    }

    /**
     * Get dashboard statistics (AJAX)
     */
    public function stats(Request $request)
    {
        try {
            $user = Auth::user();
            // Get status IDs dynamically by slug
            $statusIds = $this->getStatusIdsBySlug();

            $stats = [
                'total_leads' => $this->getLeadQuery()->count(),
                'new_leads' => $this->getLeadCountByStatus('new', $statusIds),
                'contacted_leads' => $this->getLeadCountByStatus('contacted', $statusIds),
                'qualified_leads' => $this->getLeadCountByStatus('qualified', $statusIds),
                'converted_leads' => $this->getLeadCountByStatus('converted', $statusIds),
                'lost_leads' => $this->getLeadCountByStatus('mark-as-lost', $statusIds),

                'overdue_leads' => method_exists(Lead::class, 'scopeOverdue') ? $this->getLeadQuery()->overdue()->count() : 0,
                'unattended_leads' => method_exists(Lead::class, 'scopeUnattended') ? $this->getLeadQuery()->unattended()->count() : 0,

                'total_conversions' => Conversion::whereHas('lead', function($q) use ($user) {
                    if ($user->hasRole('Sales Executive')) $q->where('assigned_to', $user->id);
                    if ($user->hasRole('Digital Marketing') && $user->team_id) {
                        $team = $user->team;
                        if ($team && !$team->is_internal) $q->where('team_id', $user->team_id);
                    }
                })->count(),
                'conversion_rate' => $this->calculateConversionRate(),

                'active_campaigns' => Campaign::where('status', 'active')
                    ->when($user->hasRole('Digital Marketing') && $user->team_id && optional($user->team)->is_internal === false,
                        fn($q) => $q->where('team_id', $user->team_id)
                    )->count(),
                'total_sales_team' => $this->getSalesTeamCount(),

                'today_leads' => $this->getLeadQuery()->whereDate('created_at', today())->count(),
                'this_week_leads' => $this->getLeadQuery()->whereBetween('created_at', [now()->startOfWeek(), now()->endOfWeek()])->count(),
                'this_month_leads' => $this->getLeadQuery()->whereMonth('created_at', now()->month)->count(),
            ];

            return response()->json([
                'success' => true,
                'data' => $stats
            ]);
        } catch (\Exception $e) {
            \Log::error('Dashboard stats error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Error loading dashboard stats',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get sales team count with fallback
     */
    private function getSalesTeamCount()
    {
        try {
            if (method_exists(User::class, 'role')) {
                return User::role(['Sales Executive', 'Manager'])->count();
            }
            return User::where('is_active', true)->count();
        } catch (\Exception $e) {
            return User::where('is_active', true)->count();
        }
    }


    /**
     * Get lead inflow trend data for chart (AJAX)
     */
    public function leadInflowTrend(Request $request)
    {
        $days = $request->get('days', 30);

        $trend = $this->getLeadQuery()
            ->select(
                DB::raw('DATE(created_at) as date'),
                DB::raw('COUNT(*) as count')
            )
            ->where('created_at', '>=', now()->subDays($days))
            ->groupBy('date')
            ->orderBy('date')
            ->get();

        return response()->json([
            'success' => true,
            'data' => [
                'labels' => $trend->pluck('date'),
                'values' => $trend->pluck('count')
            ]
        ]);
    }

    /**
     * Get lead source distribution (AJAX)
     */
    public function leadSourceDistribution()
    {
        $distribution = $this->getLeadQuery()
            ->select('source_platform', DB::raw('COUNT(*) as count'))
            ->groupBy('source_platform')
            ->get();

        return response()->json([
            'success' => true,
            'data' => [
                'labels' => $distribution->pluck('source_platform'),
                'values' => $distribution->pluck('count')
            ]
        ]);
    }

    /**
     * Get conversion funnel data (AJAX)
     */
    public function conversionFunnel()
    {
        $statusIds = $this->getStatusIdsBySlug();

        $funnel = [
            'new' => $this->getLeadCountByStatus('new', $statusIds),
            'contacted' => $this->getLeadCountByStatus('contacted', $statusIds),
            'qualified' => $this->getLeadCountByStatus('qualified', $statusIds),
            'converted' => $this->getLeadCountByStatus('converted', $statusIds),
        ];

        return response()->json([
            'success' => true,
            'data' => $funnel
        ]);
    }

    /**
     * Get recent leads (AJAX)
     */
    public function recentLeads(Request $request)
    {
        $limit = $request->get('limit', 10);

        $leads = $this->getLeadQuery()
            ->with(['assignedUser'])
            ->latest()
            ->limit($limit)
            ->get()
            ->map(function ($lead) {
                return [
                    'id' => $lead->id,
                    'full_name' => $lead->full_name,
                    'phone' => $lead->phone,
                    'email' => $lead->email,
                    'source_platform' => $lead->source_platform,
                    'lead_status_id' => $lead->lead_status_id,
                    'lead_stage' => $lead->status?->name ?? 'Unknown',
                    'priority' => $lead->priority,
                    'assigned_to' => $lead->assignedUser?->name ?? 'Unassigned',
                    'created_at' => $lead->created_at->diffForHumans(),
                ];
            });

        return response()->json([
            'success' => true,
            'data' => $leads
        ]);
    }

    /**
     * Get recent activities (AJAX)
     */
    public function recentActivities(Request $request)
    {
        $limit = $request->get('limit', 15);

        $activities = AuditLog::with('user')
            ->latest('created_at')
            ->limit($limit)
            ->get()
            ->map(function ($activity) {
                return [
                    'id' => $activity->id,
                    'user' => $activity->user?->name ?? 'System',
                    'action' => $activity->action,
                    'model_type' => class_basename($activity->model_type),
                    'created_at' => $activity->created_at->diffForHumans(),
                ];
            });

        return response()->json([
            'success' => true,
            'data' => $activities
        ]);
    }

    /**
     * Get top performers (AJAX)
     */
    public function topPerformers(Request $request)
    {
        $limit = $request->get('limit', 5);

        $performers = User::role(['Sales Executive'])
            ->withCount(['conversions'])
            ->orderBy('conversions_count', 'desc')
            ->limit($limit)
            ->get()
            ->map(function ($user) {
                return [
                    'name' => $user->name,
                    'conversions' => $user->conversions_count,
                    'assigned_leads' => $user->assignedLeads()->count(),
                ];
            });

        return response()->json([
            'success' => true,
            'data' => $performers
        ]);
    }

    /**
     * Get product-wise lead count (AJAX)
     */
    public function productWiseLeadCount()
    {
        try {
            $productStats = $this->getLeadQuery()
                ->select('product_id', DB::raw('COUNT(*) as lead_count'))
                ->with('product:id,name')
                ->groupBy('product_id')
                ->get()
                ->map(function ($stat) {
                    return [
                        'product_id' => $stat->product_id,
                        'product_name' => $stat->product?->name ?? 'Unassigned',
                        'lead_count' => $stat->lead_count,
                    ];
                })
                ->sortByDesc('lead_count')
                ->values();

            return response()->json([
                'success' => true,
                'data' => $productStats
            ]);
        } catch (\Exception $e) {
            \Log::error('Product-wise lead count error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Error loading product statistics',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get status-wise lead count for dashboard chart (AJAX)
     */
    public function statusWiseLeadCount(Request $request)
    {
        try {
            // Fetch all active statuses (parents first, then children)
            $statuses = LeadStatus::where('is_active', true)
                ->with('parent:id,name,color')
                ->ordered()
                ->get();

            // Optional date range filter
            $dateFrom = $request->get('date_from');
            $dateTo   = $request->get('date_to');

            // Count leads per status in one query (with optional date filter)
            // Use getLeadQuery() to respect RBAC/permissions
            $leadQuery = $this->getLeadQuery()
                ->selectRaw('lead_status_id, COUNT(*) as lead_count')
                ->groupBy('lead_status_id');
            if ($dateFrom) $leadQuery->whereDate('created_at', '>=', $dateFrom);
            if ($dateTo)   $leadQuery->whereDate('created_at', '<=', $dateTo);
            $leadCounts = $leadQuery->pluck('lead_count', 'lead_status_id');

            // Null / unassigned count (with optional date filter)
            $unassignedQuery = $this->getLeadQuery()->whereNull('lead_status_id');
            if ($dateFrom) $unassignedQuery->whereDate('created_at', '>=', $dateFrom);
            if ($dateTo)   $unassignedQuery->whereDate('created_at', '<=', $dateTo);
            $unassignedCount = $unassignedQuery->count();

            $result = $statuses->map(function ($status) use ($leadCounts) {
                return [
                    'id'          => $status->id,
                    'name'        => $status->name,
                    'slug'        => $status->slug,
                    'color'       => $status->color ?: '#6c757d',
                    'parent_name' => $status->parent?->name,
                    'parent_color'=> $status->parent?->color,
                    'lead_count'  => (int) ($leadCounts[$status->id] ?? 0),
                    'is_child'    => !is_null($status->parent_id),
                ];
            })->values();

            // Prepend "Unassigned" entry if any unassigned leads exist
            if ($unassignedCount > 0) {
                $result->prepend([
                    'id'          => null,
                    'name'        => 'Unassigned',
                    'slug'        => 'unassigned',
                    'color'       => '#adb5bd',
                    'parent_name' => null,
                    'parent_color'=> null,
                    'lead_count'  => $unassignedCount,
                    'is_child'    => false,
                ]);
            }

            return response()->json([
                'success' => true,
                'data'    => $result,
                'total'   => $result->sum('lead_count'),
            ]);
        } catch (\Exception $e) {
            \Log::error('Status-wise lead count error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Error loading status statistics',
                'error'   => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Get status IDs by slug (cached for performance)
     */
    private function getStatusIdsBySlug()
    {
        return Cache::remember('lead_status_ids_by_slug', 3600, function () {
            return LeadStatus::pluck('id', 'slug')->toArray();
        });
    }

    /**
     * Get lead count by status slug
     */
    private function getLeadCountByStatus($slug, $statusIds = null)
    {
        if ($statusIds === null) {
            $statusIds = $this->getStatusIdsBySlug();
        }

        $statusId = $statusIds[$slug] ?? null;

        if (!$statusId) {
            return 0;
        }

        return $this->getLeadQuery()->where('lead_status_id', $statusId)->count();
    }

    /**
     * Calculate overall conversion rate
     */
    private function calculateConversionRate()
    {
        $totalLeads = $this->getLeadQuery()->count();
        if ($totalLeads == 0) {
            return 0;
        }

        $statusIds = $this->getStatusIdsBySlug();
        $conversions = $this->getLeadCountByStatus('converted', $statusIds);
        return round(($conversions / $totalLeads) * 100, 2);
    }
}

