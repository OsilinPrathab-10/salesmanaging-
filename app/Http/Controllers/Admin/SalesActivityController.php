<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Lead;
use App\Models\CallLog;
use App\Models\FollowUp;
use App\Models\WhatsappMessage;
use App\Models\AuditLog;
use Illuminate\Http\Request;
use Carbon\Carbon;

class SalesActivityController extends Controller
{
    /**
     * Display the main monitor interface.
     */
    public function index()
    {
        // Get active sales users
        $users = User::role(['Sales Executive', 'Team Lead', 'Manager'])
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name', 'profile_image']);

        return view('admin.sales-activities.index', compact('users'));
    }

    /**
     * Fetch aggregated activities for a specific user (AJAX).
     */
    public function fetchActivities(Request $request)
    {
        $userId = $request->get('user_id');
        $date = $request->get('date', now()->format('Y-m-d'));

        $startOfDay = Carbon::parse($date)->startOfDay();
        $endOfDay = Carbon::parse($date)->endOfDay();

        $queryDateRange = [$startOfDay, $endOfDay];

        // 1. WhatsApp Messages
        $whatsappMessages = WhatsappMessage::with('lead:id,full_name')
            ->where('user_id', $userId)
            // Filter by leads assigned to this user where message is outgoing
            ->whereHas('lead', function ($q) use ($userId) {
                $q->where('assigned_to', $userId);
            })
            ->where('direction', 'outgoing')
            ->whereBetween('created_at', $queryDateRange)
            ->get()
            ->map(function ($item) {
                return [
                    'type' => 'whatsapp',
                    'icon' => 'fa-whatsapp',
                    'color' => 'success',
                    'time' => $item->created_at->format('H:i'),
                    'timestamp' => $item->created_at->timestamp,
                    'title' => 'Sent WhatsApp Message',
                    'description' => \Str::limit($item->message_content, 50),
                    'lead_name' => $item->lead->full_name ?? 'Unknown Lead',
                    'lead_id' => $item->lead_id,
                ];
            });

        // 2. Call Logs
        $callLogs = CallLog::with('lead:id,full_name')
            ->where('user_id', $userId)
            ->whereBetween('created_at', $queryDateRange)
            ->get()
            ->map(function ($item) {
                return [
                    'type' => 'call',
                    'icon' => 'fa-phone',
                    'color' => 'info',
                    'time' => $item->created_at->format('H:i'),
                    'timestamp' => $item->created_at->timestamp,
                    'title' => 'Call Logged: ' . ucfirst($item->status),
                    'description' => $item->notes ?? $item->status,
                    'lead_name' => $item->lead->full_name ?? 'Unknown Lead',
                    'lead_id' => $item->lead_id,
                ];
            });

        // 3. Follow-ups (Completed)
        $followUps = FollowUp::with('lead:id,full_name')
            ->where('user_id', $userId)
            ->where('status', 'completed') // Only completed ones
            ->whereBetween('completed_at', $queryDateRange) // Filter by completion time
            ->get()
            ->map(function ($item) {
                return [
                    'type' => 'follow_up',
                    'icon' => 'fa-check-circle',
                    'color' => 'primary',
                    'time' => $item->completed_at->format('H:i'),
                    'timestamp' => $item->completed_at->timestamp,
                    'title' => 'Completed Follow-up',
                    'description' => $item->remarks ?? 'No remarks',
                    'lead_name' => $item->lead->full_name ?? 'Unknown Lead',
                    'lead_id' => $item->lead_id,
                ];
            });

        // 4. Audit Logs (Status Changes Only)
        // We look for 'updated' events on 'Lead' model where 'lead_status_id' changed.
        $auditLogs = AuditLog::where('user_id', $userId)
            ->where('model_type', 'App\Models\Lead')
            ->where('action', 'updated')
            ->whereBetween('created_at', $queryDateRange)
            ->get()
            ->filter(function ($log) {
                return isset($log->changes['lead_status_id']);
            })
            ->map(function ($item) {
                // Fetch lead name eagerly or just use ID? Ideally we need name.
                // AuditLog usually stores model_id. We can fetch lead name if we want, but N+1 issue.
                // For now, let's keep it simple or lazy load.
                $lead = Lead::find($item->model_id);
                $oldStatus = \App\Models\LeadStatus::find($item->changes['lead_status_id']['old'] ?? 0)?->name ?? 'Unknown';
                $newStatus = \App\Models\LeadStatus::find($item->changes['lead_status_id']['new'] ?? 0)?->name ?? 'Unknown';

                return [
                    'type' => 'status_change',
                    'icon' => 'fa-exchange',
                    'color' => 'warning',
                    'time' => $item->created_at->format('H:i'),
                    'timestamp' => $item->created_at->timestamp,
                    'title' => 'Status Changed',
                    'description' => "Changed from <b>{$oldStatus}</b> to <b>{$newStatus}</b>",
                    'lead_name' => $lead->full_name ?? 'Lead #' . $item->model_id,
                    'lead_id' => $item->model_id,
                ];
            });

        // Merge and Sort
        $timeline = collect()
            ->merge($whatsappMessages)
            ->merge($callLogs)
            ->merge($followUps)
            ->merge($auditLogs)
            ->sortByDesc('timestamp')
            ->values();

        // Stats
        $stats = [
            'total_actions' => $timeline->count(),
            'calls' => $callLogs->count(),
            'messages' => $whatsappMessages->count(),
            'leads_touched' => $timeline->pluck('lead_id')->unique()->count(),
        ];

        return response()->json([
            'success' => true,
            'timeline' => $timeline,
            'stats' => $stats
        ]);
    }
}

