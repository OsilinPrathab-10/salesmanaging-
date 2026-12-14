<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\FollowUp;
use App\Models\LeadStatus;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class FollowUpReminderController extends Controller
{
    /**
     * Get upcoming follow-up reminders for authenticated user
     * Returns follow-ups scheduled within the next 5 minutes
     * 
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function getReminders(Request $request)
    {
        try {
            $userId = $request->user()->id;

            $query = FollowUp::with(['lead', 'user'])
                ->where('user_id', $userId)
                ->where('status', '!=', 'completed');

            // Apply Search (Name or Phone)
            if ($request->filled('search')) {
                $search = $request->search;
                $query->whereHas('lead', function ($q) use ($search) {
                    $q->where('full_name', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%");
                });
            }

            // Apply Date Filter
            if ($request->filled('date')) {
                $query->whereDate('scheduled_at', $request->date);
            }

            // Apply Time Filter (if date is also provided, otherwise ignores)
            if ($request->filled('time')) {
                $query->whereTime('scheduled_at', '>=', $request->time);
            }

            // Default behavior: next 5 minutes if no search and no date filter
            if (!$request->filled('search') && !$request->filled('date')) {
                $now = Carbon::now();
                $fiveMinutesLater = Carbon::now()->addMinutes(5);
                $query->whereBetween('scheduled_at', [$now, $fiveMinutesLater]);
            }

            $upcomingFollowUps = $query->orderBy('scheduled_at', 'asc')->get();

            // Format the response
            $reminders = $upcomingFollowUps->map(function ($followUp) {
                $now = Carbon::now();
                $scheduledTime = Carbon::parse($followUp->scheduled_at);
                $minutesUntil = $now->diffInMinutes($scheduledTime, false);

                return [
                    'follow_up_id' => $followUp->id,
                    'scheduled_at' => $followUp->scheduled_at->format('Y-m-d H:i:s'),
                    'minutes_until' => max(0, (int) $minutesUntil),
                    'follow_up_type' => $followUp->follow_up_type,
                    'status' => $followUp->status,
                    'notes' => $followUp->notes,
                    'lead' => [
                        'id' => $followUp->lead->id,
                        'full_name' => $followUp->lead->full_name,
                        'phone' => $followUp->lead->phone,
                        'email' => $followUp->lead->email ?? null,
                        'company' => $followUp->lead->company ?? null,
                        'lead_stage' => $followUp->lead->status?->name ?? 'Unknown',
                        'priority' => $followUp->lead->priority,
                        'product_name' => $followUp->lead->product->name ?? null,
                        'source_platform' => $followUp->lead->source_platform ?? null,
                    ]
                ];
            });

            return response()->json([
                'success' => true,
                'data' => $reminders,
                'count' => $reminders->count(),
                'message' => $reminders->count() > 0
                    ? "Found {$reminders->count()} follow-up(s)"
                    : 'No follow-ups found matching your criteria'
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error fetching reminders: ' . $e->getMessage(),
                'data' => [],
                'count' => 0
            ], 500);
        }
    }

    /**
     * Snooze a follow-up reminder
     * Reschedules the follow-up to a later time
     * 
     * @param Request $request
     * @param int $id
     * @return \Illuminate\Http\JsonResponse
     */
    public function snoozeReminder(Request $request, $id)
    {
        Log::info('Snooze reminder request from Flutter' . $id);
        try {
            $userId = $request->user()->id;

            // Validate request - accepts either:
            // 1. {"snooze": true} - snoozes for default 10 minutes
            // 2. {"snooze_minutes": 15} - snoozes for specified minutes
            $validated = $request->validate([
                'snooze' => 'nullable|boolean',
                'snooze_minutes' => 'nullable|integer|min:1|max:120', // Max 2 hours
            ]);
            Log::info('Snooze reminder request from Flutter', [
                'user_id' => $userId,
                'follow_up_id' => $id,
                'snooze' => $validated['snooze'] ?? null,
                'snooze_minutes' => $validated['snooze_minutes'] ?? null,
            ]);

            // Default snooze duration: 10 minutes
            // If 'snooze' is true, use default 10 minutes
            // If 'snooze_minutes' is provided, use that value
            $snoozeMinutes = $validated['snooze_minutes'] ?? 10;

            // Find the follow-up and verify ownership
            $followUp = FollowUp::where('id', $id)
                ->where('user_id', $userId)
                ->where('status', 'pending')
                ->firstOrFail();

            // Skip if lead is already Converted or Lost
            if ($followUp->lead) {
                $restrictedStatusIds = LeadStatus::whereIn('slug', ['converted', 'not-interested', 'mark-as-lost'])->pluck('id')->toArray();
                if (in_array($followUp->lead->lead_status_id, $restrictedStatusIds)) {
                    return response()->json([
                        'success' => true,
                        'message' => 'Snooze skipped: Lead is in a terminal status.',
                        'data' => $followUp->lead->fresh(['status']),
                    ], 200);
                }
            }

            // Use AlarmSchedulingService to snooze
            $alarmService = app(\App\Services\AlarmSchedulingService::class);
            $result = $alarmService->snoozeAlarm($followUp, $snoozeMinutes);

            if ($result['success']) {
                return response()->json([
                    'success' => true,
                    'message' => "Reminder snoozed for {$snoozeMinutes} minutes",
                    'data' => [
                        'follow_up_id' => $followUp->id,
                        'new_scheduled_at' => $result['new_alarm_time'],
                        'snoozed_for_minutes' => $snoozeMinutes,
                    ],
                ]);
            }

            return response()->json([
                'success' => false,
                'message' => 'Failed to snooze reminder: ' . ($result['error'] ?? 'Unknown error'),
            ], 500);

        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Follow-up not found or you do not have permission to snooze it',
            ], 404);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid snooze duration',
                'errors' => $e->errors(),
            ], 422);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error snoozing reminder: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Dismiss a follow-up reminder
     * Marks the reminder as acknowledged without completing the follow-up
     * 
     * @param Request $request
     * @param int $id
     * @return \Illuminate\Http\JsonResponse
     */
    public function dismissReminder(Request $request, $id)
    {
        try {
            $userId = $request->user()->id;

            // Find the follow-up and verify ownership
            $followUp = FollowUp::where('id', $id)
                ->where('user_id', $userId)
                ->where('status', 'pending')
                ->firstOrFail();

            // Skip if lead is already Converted or Lost
            if ($followUp->lead) {
                $restrictedStatusIds = LeadStatus::whereIn('slug', ['converted', 'not-interested', 'mark-as-lost'])->pluck('id')->toArray();
                if (in_array($followUp->lead->lead_status_id, $restrictedStatusIds)) {
                    return response()->json([
                        'success' => true,
                        'message' => 'Dismiss skipped: Lead is in a terminal status.',
                        'data' => $followUp->lead->fresh(['status']),
                    ], 200);
                }
            }

            // Mark as dismissed by updating scheduled_at to far future
            // This keeps it pending but removes it from immediate reminders
            $followUp->scheduled_at = Carbon::now()->addYears(10);

            // Optionally add a note about dismissal
            $dismissalNote = "[Reminder dismissed at " . Carbon::now()->format('Y-m-d H:i:s') . "]";
            if ($followUp->notes) {
                $followUp->notes .= "\n" . $dismissalNote;
            } else {
                $followUp->notes = $dismissalNote;
            }

            $followUp->save();

            return response()->json([
                'success' => true,
                'message' => 'Reminder dismissed successfully',
                'data' => [
                    'follow_up_id' => $followUp->id,
                    'dismissed_at' => Carbon::now()->format('Y-m-d H:i:s'),
                    'status' => $followUp->status,
                    'note' => 'Follow-up remains pending but reminder has been dismissed',
                ],
            ]);

        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Follow-up not found or you do not have permission to dismiss it',
            ], 404);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error dismissing reminder: ' . $e->getMessage(),
            ], 500);
        }
    }
}
