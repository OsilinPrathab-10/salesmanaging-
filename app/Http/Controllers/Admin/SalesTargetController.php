<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SalesTarget;
use App\Models\SalesTeam;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;
use App\Services\FcmService;

class SalesTargetController extends Controller
{
    protected $fcmService;

    public function __construct(FcmService $fcmService)
    {
        $this->fcmService = $fcmService;
    }

    /**
     * Display targets listing (AJAX)
     */
    public function index(Request $request)
    {
        if ($request->ajax()) {
            $query = SalesTarget::with(['team', 'user']);

            // Apply filters
            if ($request->filled('target_type')) {
                $query->where('target_type', $request->target_type);
            }

            if ($request->filled('period_type')) {
                $query->where('period_type', $request->period_type);
            }

            if ($request->filled('team_id')) {
                $query->where('team_id', $request->team_id);
            }

            if ($request->filled('user_id')) {
                $query->where('user_id', $request->user_id);
            }

            if ($request->filled('status')) {
                if ($request->status === 'active') {
                    $query->active();
                } elseif ($request->status === 'completed') {
                    $query->where('end_date', '<', now());
                } elseif ($request->status === 'upcoming') {
                    $query->where('start_date', '>', now());
                }
            }

            $targets = $query->latest()->paginate($request->get('per_page', 25));

            // Sync achievements for visible targets to ensure data is fresh
            foreach ($targets as $target) {
                if ($target->isActive()) {
                    $target->syncAchievement();
                }
            }

            return response()->json([
                'success' => true,
                'data' => $targets->map(function ($target) {
                    return [
                        'id' => $target->id,
                        'target_type' => ucfirst($target->target_type),
                        'period_type' => ucfirst($target->period_type),
                        'target_name' => $target->target_type === 'team'
                            ? $target->team?->name
                            : $target->user?->name,
                        'start_date' => $target->start_date->format('Y-m-d'),
                        'end_date' => $target->end_date->format('Y-m-d'),
                        'target_leads' => $target->target_leads,
                        'achieved_leads' => $target->achieved_leads,
                        'target_conversions' => $target->target_conversions,
                        'achieved_conversions' => $target->achieved_conversions,
                        'target_revenue' => number_format($target->target_revenue, 2),
                        'achieved_revenue' => number_format($target->achieved_revenue, 2),
                        'overall_achievement' => $target->overall_achievement_percentage,
                        'is_active' => $target->isActive(),
                        'is_achieved' => $target->isAchieved(),
                    ];
                }),
                'pagination' => [
                    'total' => $targets->total(),
                    'per_page' => $targets->perPage(),
                    'current_page' => $targets->currentPage(),
                    'last_page' => $targets->lastPage(),
                ]
            ]);
        }

        $teams = SalesTeam::active()->get(['id', 'name']);
        $users = User::role(['Sales Executive', 'Team Lead', 'Manager'])
            ->where('is_active', true)
            ->get(['id', 'name']);

        return view('admin.targets.index', compact('teams', 'users'));
    }

    /**
     * Store new target (AJAX)
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'target_type' => 'required|in:team,individual',
            'team_id' => 'required_if:target_type,team|nullable|exists:sales_teams,id',
            'user_id' => 'required_if:target_type,individual|nullable|exists:users,id',
            'period_type' => 'required|in:monthly,quarterly,yearly',
            'start_date' => 'required|date',
            'end_date' => 'required|date|after:start_date',
            'target_leads' => 'required|integer|min:0',
            'target_conversions' => 'required|integer|min:0',
            'target_revenue' => 'required|numeric|min:0',
        ]);

        $target = SalesTarget::create([
            ...$validated,
            'created_by' => Auth::id(),
        ]);

        // Send Push Notifications
        if ($target->target_type === 'individual' && $target->user_id) {
            $this->fcmService->sendSalesTargetNotification($target->user_id, $target);
        } elseif ($target->target_type === 'team' && $target->team_id) {
            $teamMembers = \App\Models\TeamMember::where('team_id', $target->team_id)->get();
            foreach ($teamMembers as $member) {
                $this->fcmService->sendSalesTargetNotification($member->user_id, $target);
            }
        }

        return response()->json([
            'success' => true,
            'message' => 'Target created successfully!',
            'data' => $target
        ]);
    }

    /**
     * Get target details (AJAX)
     */
    public function show($id)
    {
        $target = SalesTarget::findOrFail($id);
        return response()->json([
            'success' => true,
            'data' => $target
        ]);
    }

    /**
     * Update target (AJAX)
     */
    public function update(Request $request, $id)
    {
        $target = SalesTarget::findOrFail($id);

        $validated = $request->validate([
            'target_type' => 'required|in:team,individual',
            'team_id' => 'required_if:target_type,team|nullable|exists:sales_teams,id',
            'user_id' => 'required_if:target_type,individual|nullable|exists:users,id',
            'period_type' => 'required|in:monthly,quarterly,yearly',
            'start_date' => 'required|date',
            'end_date' => 'required|date|after:start_date',
            'target_leads' => 'required|integer|min:0',
            'target_conversions' => 'required|integer|min:0',
            'target_revenue' => 'required|numeric|min:0',
        ]);

        $target->update($validated);

        return response()->json([
            'success' => true,
            'message' => 'Target updated successfully!',
            'data' => $target
        ]);
    }

    /**
     * Delete target (AJAX)
     */
    public function destroy($id)
    {
        $target = SalesTarget::findOrFail($id);

        $target->delete();

        return response()->json([
            'success' => true,
            'message' => 'Target deleted successfully!'
        ]);
    }

    /**
     * Get target progress (AJAX)
     */
    public function getProgress($id)
    {
        $target = SalesTarget::with(['team', 'user'])->findOrFail($id);

        // Sync before viewing progress
        $target->syncAchievement();

        return response()->json([
            'success' => true,
            'data' => [
                'id' => $target->id,
                'target_name' => $target->target_type === 'team'
                    ? $target->team?->name
                    : $target->user?->name,
                'period_type' => $target->period_type,
                'start_date' => \Carbon\Carbon::parse($target->start_date)->format('M d, Y'),
                'end_date' => \Carbon\Carbon::parse($target->end_date)->format('M d, Y'),
                'days_remaining' => max(0, now()->diffInDays($target->end_date, false)),
                'leads' => [
                    'target' => $target->target_leads,
                    'achieved' => $target->achieved_leads,
                    'percentage' => $target->leads_achievement_percentage,
                ],
                'conversions' => [
                    'target' => $target->target_conversions,
                    'achieved' => $target->achieved_conversions,
                    'percentage' => $target->conversions_achievement_percentage,
                ],
                'revenue' => [
                    'target' => $target->target_revenue,
                    'achieved' => $target->achieved_revenue,
                    'percentage' => $target->revenue_achievement_percentage,
                ],
                'overall_achievement' => $target->overall_achievement_percentage,
                'is_achieved' => $target->isAchieved(),
            ]
        ]);
    }

    /**
     * Update target achievement (called by system when leads/conversions are created)
     */
    public function updateAchievement($id)
    {
        $target = SalesTarget::findOrFail($id);
        $target->syncAchievement();

        return response()->json([
            'success' => true,
            'message' => 'Target achievement updated successfully!'
        ]);
    }
}

