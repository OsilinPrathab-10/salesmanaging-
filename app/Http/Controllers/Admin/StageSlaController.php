<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\LeadStatus;
use App\Models\StageSlaConfig;
use App\Models\User;
use Illuminate\Http\Request;

class StageSlaController extends Controller
{
    /**
     * Show the per-stage SLA configuration page.
     * Also handles AJAX data refresh.
     */
    public function index(Request $request)
    {
        if ($request->ajax()) {
            // Return all parent lead statuses merged with their SLA config
            $statuses = LeadStatus::whereNull('parent_id')
                ->with(['stageSlaConfig'])
                ->orderBy('order')
                ->get();

            $data = $statuses->map(function (LeadStatus $status) {
                $config = $status->stageSlaConfig;
                return [
                    'status_id'      => $status->id,
                    'status_name'    => $status->name,
                    'status_slug'    => $status->slug,
                    'config_id'      => $config?->id,
                    'target_days'    => $config?->target_days ?? null,
                    'alert_days'     => $config?->alert_days ?? null,
                    'is_active'      => $config?->is_active ?? false,
                    'notify_manager' => $config?->notify_manager ?? false,
                    'notify_user_id' => $config?->notify_user_id ?? '',
                    'notify_user_name' => $config?->notifyUser?->name ?? '',
                    'has_config'     => $config !== null,
                ];
            });

            return response()->json(['success' => true, 'data' => $data]);
        }

        $statuses = LeadStatus::whereNull('parent_id')->orderBy('order')->get();
        $nonSalesUsers = User::whereDoesntHave('roles', function($q) {
            $q->where('name', 'Sales Executive');
        })->where('is_active', true)->get(['id', 'name']);

        return view('admin.sla.stage-config', compact('statuses', 'nonSalesUsers'));
    }

    /**
     * Display a list of SLA overdue notifications.
     */
    public function notifications()
    {
        $notifications = auth()->user()->notifications()
            ->where('data->type', 'SLA_OVERDUE')
            ->paginate(15);
            
        return view('admin.sla.notifications', compact('notifications'));
    }

    /**
     * Mark all SLA overdue notifications as read for the current user.
     */
    public function markNotificationsAsRead()
    {
        auth()->user()->unreadNotifications()
            ->where('data->type', 'SLA_OVERDUE')
            ->markAsRead();

        return response()->json(['success' => true]);
    }

    /**
     * Create or update SLA config for a stage.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'lead_status_id' => 'required|exists:lead_statuses,id',
            'target_days'    => 'required|integer|min:1|max:365',
            'alert_days'     => 'required|integer|min:1|max:365|gte:target_days',
            'is_active'      => 'boolean',
            'notify_manager' => 'boolean',
            'notify_user_id' => 'nullable|exists:users,id',
        ]);

        $config = StageSlaConfig::updateOrCreate(
            ['lead_status_id' => $validated['lead_status_id']],
            [
                'target_days'    => $validated['target_days'],
                'alert_days'     => $validated['alert_days'],
                'is_active'      => filter_var($request->input('is_active', true), FILTER_VALIDATE_BOOLEAN),
                'notify_manager' => filter_var($request->input('notify_manager', false), FILTER_VALIDATE_BOOLEAN),
                'notify_user_id' => $validated['notify_user_id'] ?? null,
            ]
        );

        return response()->json([
            'success' => true,
            'message' => 'Stage SLA configuration saved successfully!',
            'data'    => $config,
        ]);
    }

    /**
     * Update a specific SLA config.
     */
    public function update(Request $request, $id)
    {
        $config = StageSlaConfig::findOrFail($id);

        $validated = $request->validate([
            'target_days'    => 'required|integer|min:1|max:365',
            'alert_days'     => 'required|integer|min:1|max:365|gte:target_days',
            'is_active'      => 'boolean',
            'notify_manager' => 'boolean',
            'notify_user_id' => 'nullable|exists:users,id',
        ]);

        $config->update([
            'target_days'    => $validated['target_days'],
            'alert_days'     => $validated['alert_days'],
            'is_active'      => filter_var($request->input('is_active', true), FILTER_VALIDATE_BOOLEAN),
            'notify_manager' => filter_var($request->input('notify_manager', false), FILTER_VALIDATE_BOOLEAN),
            'notify_user_id' => $validated['notify_user_id'] ?? null,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Stage SLA configuration updated successfully!',
            'data'    => $config,
        ]);
    }

    /**
     * Toggle active status of a single SLA config.
     */
    public function toggleActive($id)
    {
        $config = StageSlaConfig::findOrFail($id);
        $config->update(['is_active' => ! $config->is_active]);

        return response()->json([
            'success'   => true,
            'is_active' => $config->is_active,
            'message'   => 'SLA ' . ($config->is_active ? 'enabled' : 'disabled') . ' successfully.',
        ]);
    }

    /**
     * Reset all stage SLA configs to spec defaults.
     * Matches by lead_status slug.
     */
    public function resetDefaults()
    {
        $defaults = StageSlaConfig::specDefaults();
        $updated  = 0;

        foreach ($defaults as $slug => $values) {
            $status = LeadStatus::where('slug', $slug)->first();
            if (! $status) {
                continue;
            }

            StageSlaConfig::updateOrCreate(
                ['lead_status_id' => $status->id],
                array_merge($values, ['is_active' => true, 'notify_manager' => false])
            );
            $updated++;
        }

        return response()->json([
            'success' => true,
            'message' => "Reset {$updated} stage SLA configuration(s) to spec defaults.",
        ]);
    }

    /**
     * Delete a stage SLA config.
     */
    public function destroy($id)
    {
        StageSlaConfig::findOrFail($id)->delete();

        return response()->json([
            'success' => true,
            'message' => 'Stage SLA configuration removed.',
        ]);
    }
}
