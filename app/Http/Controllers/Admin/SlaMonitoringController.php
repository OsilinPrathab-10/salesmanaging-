<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SlaViolation;
use App\Models\Campaign;
use App\Services\SlaMonitoringService;
use Illuminate\Http\Request;
use Carbon\Carbon;

class SlaMonitoringController extends Controller
{
    protected SlaMonitoringService $monitoringService;

    public function __construct(SlaMonitoringService $monitoringService)
    {
        $this->monitoringService = $monitoringService;
    }

    /**
     * SLA Dashboard
     */
    public function dashboard()
    {
        $stats = $this->monitoringService->getDashboardStats();
        $leadsAtRisk = $this->monitoringService->getLeadsAtRisk();

        return view('admin.sla.dashboard', compact('stats', 'leadsAtRisk'));
    }

    /**
     * SLA Violations List
     */
    public function violations(Request $request)
    {
        if ($request->ajax()) {
            $query = SlaViolation::with(['lead', 'slaConfiguration', 'assignedUser', 'escalatedToUser']);

            // Filters
            if ($request->filled('status')) {
                $query->where('status', $request->status);
            }

            if ($request->filled('violation_type')) {
                $query->where('violation_type', $request->violation_type);
            }

            if ($request->filled('date_from')) {
                $query->where('created_at', '>=', Carbon::parse($request->date_from));
            }

            if ($request->filled('date_to')) {
                $query->where('created_at', '<=', Carbon::parse($request->date_to)->endOfDay());
            }

            if ($request->filled('campaign_id')) {
                $query->whereHas('lead', function($q) use ($request) {
                    $campaign = Campaign::find($request->campaign_id);
                    $q->where('campaign_name', $campaign->name);
                });
            }

            $violations = $query->latest()->paginate($request->get('per_page', 25));

            return response()->json([
                'success' => true,
                'data' => $violations->map(function ($violation) {
                    return [
                        'id' => $violation->id,
                        'lead_id' => $violation->lead_id,
                        'lead_name' => $violation->lead?->full_name,
                        'lead_phone' => $violation->lead?->phone,
                        'violation_type' => ucfirst(str_replace('_', ' ', $violation->violation_type)),
                        'delay_hours' => $violation->delay_hours,
                        'delay_text' => $violation->delay_text,
                        'assigned_user' => $violation->assignedUser?->name ?? 'Unassigned',
                        'escalated_to' => $violation->escalatedToUser?->name,
                        'status' => $violation->status,
                        'created_at' => $violation->created_at->format('Y-m-d H:i'),
                        'resolved_at' => $violation->resolved_at?->format('Y-m-d H:i'),
                    ];
                }),
                'pagination' => [
                    'total' => $violations->total(),
                    'per_page' => $violations->perPage(),
                    'current_page' => $violations->currentPage(),
                    'last_page' => $violations->lastPage(),
                ]
            ]);
        }

        $campaigns = Campaign::all(['id', 'name']);
        return view('admin.sla.violations', compact('campaigns'));
    }

    /**
     * Compliance Reports
     */
    public function compliance(Request $request)
    {
        $campaignId = $request->get('campaign_id');
        $userId = $request->get('user_id');

        $complianceRate = $this->monitoringService->getComplianceRate($campaignId, $userId);
        $violationsByType = $this->monitoringService->getViolationsByType($campaignId);

        if ($request->ajax()) {
            return response()->json([
                'success' => true,
                'compliance_rate' => $complianceRate,
                'violations_by_type' => $violationsByType,
            ]);
        }

        $campaigns = Campaign::all(['id', 'name']);
        return view('admin.sla.compliance', compact('complianceRate', 'violationsByType', 'campaigns'));
    }

    /**
     * Export SLA Report
     */
    public function export(Request $request)
    {
        // TODO: Implement CSV/Excel export
        $violations = SlaViolation::with(['lead', 'assignedUser'])
            ->whereBetween('created_at', [
                Carbon::parse($request->date_from ?? now()->subMonth()),
                Carbon::parse($request->date_to ?? now())->endOfDay()
            ])
            ->get();

        return response()->json([
            'success' => true,
            'message' => 'Export functionality coming soon',
            'count' => $violations->count()
        ]);
    }
}
