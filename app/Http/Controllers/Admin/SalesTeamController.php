<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SalesTeam;
use App\Models\User;
use App\Models\TeamMember;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Spatie\Permission\Models\Role;
use Illuminate\Validation\Rule;

class SalesTeamController extends Controller
{
    /**
     * Display teams listing (AJAX DataTable)
     */
    public function index(Request $request)
    {
        if ($request->ajax()) {
            $query = SalesTeam::with(['teamLead', 'members']);

            // Apply filters
            if ($request->filled('status')) {
                $isActive = $request->status === 'active';
                $query->where('is_active', $isActive);
            }

            if ($request->filled('team_lead')) {
                $query->where('team_lead_id', $request->team_lead);
            }

            if ($request->filled('search')) {
                $search = $request->search;
                $query->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                        ->orWhere('description', 'like', "%{$search}%");
                });
            }

            $teams = $query->latest()->paginate($request->get('per_page', 25));

            return response()->json([
                'success' => true,
                'data' => $teams->map(function ($team) {
                    return [
                        'id' => $team->id,
                        'name' => $team->name,
                        'description' => $team->description ?? 'N/A',
                        'team_lead' => $team->teamLead?->name ?? 'Not Assigned',
                        'team_lead_id' => $team->team_lead_id,
                        'members_count' => $team->members()->count(),
                        'active_members_count' => $team->activeMembers()->count(),
                        'is_active' => $team->is_active,
                        'created_at' => $team->created_at->format('Y-m-d'),
                    ];
                }),
                'pagination' => [
                    'total' => $teams->total(),
                    'per_page' => $teams->perPage(),
                    'current_page' => $teams->currentPage(),
                    'last_page' => $teams->lastPage(),
                ]
            ]);
        }

        return view('admin.teams.index');
    }

    /**
     * Show create form in modal (AJAX)
     */
    public function create()
    {
        $teamLeads = User::role(['Manager', 'Team Lead'])
            ->where('is_active', true)
            ->get(['id', 'name']);

        $salesUsers = User::role(['Sales Executive'])
            ->where('is_active', true)
            ->get(['id', 'name']);

        return response()->json([
            'success' => true,
            'html' => view('admin.teams.partials.create-form', compact('teamLeads', 'salesUsers'))->render()
        ]);
    }

    /**
     * Store new team (AJAX)
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('sales_teams')->whereNull('deleted_at')
            ],
            'description' => 'nullable|string',
            'team_lead_id' => 'nullable|exists:users,id',
            'members' => 'nullable|array',
            'members.*' => 'exists:users,id',
            'is_active' => 'boolean',
        ]);

        $team = SalesTeam::create([
            'name' => $validated['name'],
            'description' => $validated['description'] ?? null,
            'team_lead_id' => $validated['team_lead_id'] ?? null,
            'created_by' => Auth::id(),
            'is_active' => $validated['is_active'] ?? true,
        ]);

        // Add members if provided
        if (!empty($validated['members'])) {
            foreach ($validated['members'] as $userId) {
                TeamMember::create([
                    'team_id' => $team->id,
                    'user_id' => $userId,
                    'role' => $userId == $validated['team_lead_id'] ? 'lead' : 'member',
                    'joined_date' => now(),
                    'is_active' => true,
                ]);
            }
        }

        // Add team lead as member if not already added
        if ($validated['team_lead_id'] && !in_array($validated['team_lead_id'], $validated['members'] ?? [])) {
            TeamMember::create([
                'team_id' => $team->id,
                'user_id' => $validated['team_lead_id'],
                'role' => 'lead',
                'joined_date' => now(),
                'is_active' => true,
            ]);
        }

        return response()->json([
            'success' => true,
            'message' => 'Team created successfully!',
            'data' => $team
        ]);
    }

    /**
     * Show team details (AJAX)
     */
    public function show($id)
    {
        $team = SalesTeam::with(['teamLead', 'members', 'targets'])->findOrFail($id);

        return response()->json([
            'success' => true,
            'data' => [
                'id' => $team->id,
                'name' => $team->name,
                'description' => $team->description,
                'team_lead' => $team->teamLead?->name ?? 'Not Assigned',
                'team_lead_id' => $team->team_lead_id,
                'members' => $team->members->map(function ($member) {
                    return [
                        'id' => $member->id,
                        'name' => $member->name,
                        'email' => $member->email,
                        'role' => $member->pivot->role,
                        'joined_date' => $member->pivot->joined_date,
                        'is_active' => $member->pivot->is_active,
                    ];
                }),
                'current_target' => $team->currentTarget(),
                'is_active' => $team->is_active,
            ]
        ]);
    }

    /**
     * Show edit form in modal (AJAX)
     */
    public function edit($id)
    {
        $team = SalesTeam::with('members')->findOrFail($id);

        $teamLeads = User::role(['Manager', 'Team Lead'])
            ->where('is_active', true)
            ->get(['id', 'name']);

        $salesUsers = User::role(['Sales Executive'])
            ->where('is_active', true)
            ->get(['id', 'name']);

        return response()->json([
            'success' => true,
            'html' => view('admin.teams.partials.edit-form', compact('team', 'teamLeads', 'salesUsers'))->render()
        ]);
    }

    /**
     * Update team (AJAX)
     */
    public function update(Request $request, $id)
    {
        $team = SalesTeam::findOrFail($id);

        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('sales_teams')->ignore($id)->whereNull('deleted_at')
            ],
            'description' => 'nullable|string',
            'team_lead_id' => 'nullable|exists:users,id',
            'is_active' => 'boolean',
        ]);

        $team->update($validated);

        // Update team lead role in team_members if changed
        if ($request->filled('team_lead_id')) {
            // Remove lead role from previous lead
            TeamMember::where('team_id', $team->id)
                ->where('role', 'lead')
                ->update(['role' => 'member']);

            // Set new lead
            TeamMember::updateOrCreate(
                ['team_id' => $team->id, 'user_id' => $validated['team_lead_id']],
                ['role' => 'lead', 'is_active' => true, 'joined_date' => now()]
            );
        }

        return response()->json([
            'success' => true,
            'message' => 'Team updated successfully!',
            'data' => $team
        ]);
    }

    /**
     * Delete team (AJAX)
     */
    public function destroy($id)
    {
        $team = SalesTeam::findOrFail($id);

        // Check if team has active targets
        $activeTargets = $team->targets()->active()->count();

        if ($activeTargets > 0) {
            return response()->json([
                'success' => false,
                'message' => "Cannot delete team. It has {$activeTargets} active targets."
            ], 400);
        }

        $team->delete();

        return response()->json([
            'success' => true,
            'message' => 'Team deleted successfully!'
        ]);
    }

    /**
     * Toggle team active status (AJAX)
     */
    public function toggleStatus($id)
    {
        $team = SalesTeam::findOrFail($id);
        $team->is_active = !$team->is_active;
        $team->save();

        return response()->json([
            'success' => true,
            'message' => 'Team status updated successfully!',
            'is_active' => $team->is_active
        ]);
    }

    /**
     * Add member to team (AJAX)
     */
    public function addMember(Request $request, $id)
    {
        $team = SalesTeam::findOrFail($id);

        $validated = $request->validate([
            'user_id' => 'required|exists:users,id',
            'role' => 'required|in:member,lead',
        ]);

        // Check if user is already a member
        $existing = TeamMember::where('team_id', $id)
            ->where('user_id', $validated['user_id'])
            ->first();

        if ($existing) {
            return response()->json([
                'success' => false,
                'message' => 'User is already a member of this team.'
            ], 400);
        }

        TeamMember::create([
            'team_id' => $id,
            'user_id' => $validated['user_id'],
            'role' => $validated['role'],
            'joined_date' => now(),
            'is_active' => true,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Member added successfully!'
        ]);
    }

    /**
     * Remove member from team (AJAX)
     */
    public function removeMember($teamId, $userId)
    {
        $member = TeamMember::where('team_id', $teamId)
            ->where('user_id', $userId)
            ->firstOrFail();

        $member->delete();

        return response()->json([
            'success' => true,
            'message' => 'Member removed successfully!'
        ]);
    }

    /**
     * Get available members (not in team) (AJAX)
     */
    public function getAvailableMembers($teamId)
    {
        $team = SalesTeam::findOrFail($teamId);
        $currentMemberIds = $team->members()->pluck('users.id')->toArray();

        $availableUsers = User::role(['Sales Executive', 'Team Lead', 'Manager'])
            ->where('is_active', true)
            ->whereNotIn('id', $currentMemberIds)
            ->get(['id', 'name', 'email']);

        return response()->json([
            'success' => true,
            'data' => $availableUsers
        ]);
    }
}

