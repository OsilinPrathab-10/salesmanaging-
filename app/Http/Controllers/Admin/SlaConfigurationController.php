<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SlaConfiguration;
use App\Models\Campaign;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class SlaConfigurationController extends Controller
{
    /**
     * Display SLA configurations listing
     */
    public function index(Request $request)
    {
        if ($request->ajax()) {
            $query = SlaConfiguration::with(['campaign', 'escalateToUser']);

            if ($request->filled('campaign_id')) {
                $query->where('campaign_id', $request->campaign_id);
            }

            $configurations = $query->latest()->paginate($request->get('per_page', 25));

            return response()->json([
                'success' => true,
                'data' => $configurations->map(function ($config) {
                    return [
                        'id' => $config->id,
                        'campaign_name' => $config->campaign?->name ?? 'Default SLA',
                        'campaign_id' => $config->campaign_id,
                        'first_contact_hours' => $config->first_contact_hours,
                        'follow_up_hours' => $config->follow_up_hours,
                        'max_follow_ups' => $config->max_follow_ups,
                        'escalation_enabled' => $config->escalation_enabled,
                        'escalation_after_hours' => $config->escalation_after_hours,
                        'escalate_to_user' => $config->escalateToUser?->name,
                        'notify_manager' => $config->notify_manager,
                        'notify_admin' => $config->notify_admin,
                        'created_at' => $config->created_at->format('Y-m-d'),
                    ];
                }),
                'pagination' => [
                    'total' => $configurations->total(),
                    'per_page' => $configurations->perPage(),
                    'current_page' => $configurations->currentPage(),
                    'last_page' => $configurations->lastPage(),
                ]
            ]);
        }

        $campaigns = Campaign::all(['id', 'name']);
        $users = User::role(['Manager', 'Team Lead', 'Admin'])->where('is_active', true)->get(['id', 'name']);

        return view('admin.sla.index', compact('campaigns', 'users'));
    }

    /**
     * Store new SLA configuration
     */
    public function store(Request $request)
    {
        // Convert boolean fields to proper boolean values
        $data = $request->all();
        $data['escalation_enabled'] = filter_var($data['escalation_enabled'] ?? false, FILTER_VALIDATE_BOOLEAN);
        $data['notify_manager'] = filter_var($data['notify_manager'] ?? false, FILTER_VALIDATE_BOOLEAN);
        $data['notify_admin'] = filter_var($data['notify_admin'] ?? false, FILTER_VALIDATE_BOOLEAN);

        // Create a new request with converted data
        $request->merge($data);

        $validated = $request->validate([
            'campaign_id' => 'nullable|exists:campaigns,id|unique:sla_configurations,campaign_id',
            'first_contact_hours' => 'required|integer|min:1|max:168',
            'follow_up_hours' => 'required|integer|min:1|max:168',
            'max_follow_ups' => 'required|integer|min:1|max:20',
            'escalation_enabled' => 'boolean',
            'escalation_after_hours' => 'required_if:escalation_enabled,true|nullable|integer|min:1',
            'escalate_to_user_id' => 'nullable|exists:users,id',
            'notify_manager' => 'boolean',
            'notify_admin' => 'boolean',
        ]);

        $config = SlaConfiguration::create($validated);

        return response()->json([
            'success' => true,
            'message' => 'SLA configuration created successfully!',
            'data' => $config
        ]);
    }

    /**
     * Update SLA configuration
     */
    public function update(Request $request, $id)
    {
        $config = SlaConfiguration::findOrFail($id);

        // Convert boolean fields to proper boolean values
        $data = $request->all();
        $data['escalation_enabled'] = filter_var($data['escalation_enabled'] ?? false, FILTER_VALIDATE_BOOLEAN);
        $data['notify_manager'] = filter_var($data['notify_manager'] ?? false, FILTER_VALIDATE_BOOLEAN);
        $data['notify_admin'] = filter_var($data['notify_admin'] ?? false, FILTER_VALIDATE_BOOLEAN);

        // Create a new request with converted data
        $request->merge($data);

        $validated = $request->validate([
            'first_contact_hours' => 'required|integer|min:1|max:168',
            'follow_up_hours' => 'required|integer|min:1|max:168',
            'max_follow_ups' => 'required|integer|min:1|max:20',
            'escalation_enabled' => 'boolean',
            'escalation_after_hours' => 'required_if:escalation_enabled,true|nullable|integer|min:1',
            'escalate_to_user_id' => 'nullable|exists:users,id',
            'notify_manager' => 'boolean',
            'notify_admin' => 'boolean',
        ]);

        $config->update($validated);

        return response()->json([
            'success' => true,
            'message' => 'SLA configuration updated successfully!',
            'data' => $config
        ]);
    }

    /**
     * Show single SLA configuration
     */
    public function show($id)
    {
        $config = SlaConfiguration::with(['campaign', 'escalateToUser'])->findOrFail($id);

        return response()->json([
            'success' => true,
            'data' => $config
        ]);
    }

    /**
     * Delete SLA configuration
     */
    public function destroy($id)
    {
        $config = SlaConfiguration::findOrFail($id);
        $config->delete();

        return response()->json([
            'success' => true,
            'message' => 'SLA configuration deleted successfully!'
        ]);
    }

    /**
     * Duplicate SLA configuration
     */
    public function duplicate($id)
    {
        $config = SlaConfiguration::findOrFail($id);

        $newConfig = $config->replicate();
        $newConfig->campaign_id = null; // Clear campaign to avoid unique constraint
        $newConfig->save();

        return response()->json([
            'success' => true,
            'message' => 'SLA configuration duplicated successfully!',
            'data' => $newConfig
        ]);
    }
}
