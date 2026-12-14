<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreFollowUpRequest;
use App\Models\FollowUp;
use App\Models\Lead;
use App\Models\LeadStatus;
use App\Models\Customer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;
use App\Services\WhatsAppAutomationService;

class FollowUpController extends Controller
{
    protected $whatsappService;

    public function __construct(WhatsAppAutomationService $whatsappService)
    {
        $this->whatsappService = $whatsappService;
    }

    /**
     * Display a listing of personal follow-ups.
     */
    public function index(Request $request): JsonResponse
    {
        try {
            $userId = Auth::id();
            $query = FollowUp::with(['lead'])->where('user_id', $userId);

            // Filter by lead
            if ($request->has('lead_id')) {
                $query->where('lead_id', $request->lead_id);
            }

            // Filter by status
            if ($request->has('status')) {
                $query->where('status', $request->status);
            }

            // Search filter (Lead name, phone, or direct phone in follow_ups)
            if ($request->filled('search')) {
                $search = $request->search;
                $query->where(function ($q) use ($search) {
                    // Search phone column directly
                    $q->where('phone', 'like', "%{$search}%")
                        // Or search in lead relationship if exists
                        ->orWhereHas('lead', function ($subQ) use ($search) {
                            $subQ->where('full_name', 'like', "%{$search}%")
                                ->orWhere('phone', 'like', "%{$search}%")
                                ->orWhere('email', 'like', "%{$search}%");
                        });
                });
            }

            // Filter by date range (supports date_from/date_to or start_date/end_date)
            $dateFrom = $request->input('date_from') ?? $request->input('start_date');
            $dateTo = $request->input('date_to') ?? $request->input('end_date');
            $hasDateFilter = false;

            if ($dateFrom) {
                $query->where('scheduled_at', '>=', Carbon::parse($dateFrom)->startOfDay());
                $hasDateFilter = true;
            }

            if ($dateTo) {
                $query->where('scheduled_at', '<=', Carbon::parse($dateTo)->endOfDay());
                $hasDateFilter = true;
            }

            // Default to TODAY if no date filter AND no search is provided
            if (!$hasDateFilter && !$request->filled('search')) {
                $query->whereDate('scheduled_at', Carbon::today());
            }

            $perPage = $request->get('per_page', 20);
            $followUps = $query->orderBy('scheduled_at', 'asc')->paginate($perPage);

            return response()->json([
                'success' => true,
                'data' => [
                    'follow_ups' => $followUps->items(),
                    'pagination' => [
                        'current_page' => $followUps->currentPage(),
                        'total' => $followUps->total(),
                        'per_page' => $followUps->perPage(),
                        'last_page' => $followUps->lastPage(),
                    ],
                ],
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error fetching follow-ups: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Store a newly created follow-up in storage.
     */
    public function store(StoreFollowUpRequest $request): JsonResponse
    {
        try {
            $userId = Auth::id();
            $data = $request->validated();
            // Find lead by phone number
            $lead = Lead::where('phone', $data['phone'])->first();

            // Update lead status only if lead exists
            if ($lead) {
                if ($request->filled('lead_status_id')) {
                    $status = LeadStatus::find($request->lead_status_id);
                    if ($status) {
                        $oldStatusId = $lead->lead_status_id;
                        if ($status->parent_id) {
                            // If this is a child status, set it as sub_status_id and its parent as main lead_status_id
                            $lead->sub_status_id = $status->id;
                            $lead->lead_status_id = $status->parent_id;
                        } else {
                            // If it's a parent status, set it as main lead_status_id and clear sub_status_id
                            $lead->lead_status_id = $status->id;
                            $lead->sub_status_id = null;
                        }
                        $lead->save();

                        // Trigger status change notification if not converted
                        $convertedStatus = LeadStatus::where('slug', 'converted')->first();
                        if (!$convertedStatus || $lead->lead_status_id != $convertedStatus->id) {
                            $this->whatsappService->sendStatusChangeNotification($lead, $oldStatusId, $lead->lead_status_id);
                        }
                    }
                } elseif ($request->filled('sub_status_id')) {
                    // Fallback for sub_status_id if explicitly provided
                    $subStatus = LeadStatus::find($request->sub_status_id);
                    if ($subStatus) {
                        $oldStatusId = $lead->lead_status_id;
                        $lead->sub_status_id = $subStatus->id;
                        $lead->lead_status_id = $subStatus->parent_id ?? $subStatus->id;
                        $lead->save();

                        // Trigger status change notification if not converted
                        $convertedStatus = LeadStatus::where('slug', 'converted')->first();
                        if (!$convertedStatus || $lead->lead_status_id != $convertedStatus->id) {
                            $this->whatsappService->sendStatusChangeNotification($lead, $oldStatusId, $lead->lead_status_id);
                        }
                    }
                }

                // If status is converted, add to customers table
                $convertedStatus = LeadStatus::where('slug', 'converted')->first();
                if ($convertedStatus && $lead->lead_status_id == $convertedStatus->id) {
                    $this->whatsappService->sendConversionCongratulations($lead);
                    $this->syncToCustomer($lead);
                }
            }

            $data['user_id'] = $userId;
            $data['lead_id'] = $lead?->id;
            $data['status'] = $data['status'] ?? 'pending';

            // Check if we should skip creating the follow-up based on the lead's current status
            if ($lead) {
                $restrictedStatusIds = LeadStatus::whereIn('slug', ['converted', 'not-interested', 'mark-as-lost'])->pluck('id')->toArray();
                if (in_array($lead->lead_status_id, $restrictedStatusIds)) {
                    return response()->json([
                        'success' => true,
                        'message' => 'Lead status updated successfully. Follow-up skipped for terminal status.',
                        'data' => $lead->fresh(['status', 'subStatus']),
                    ], 200);
                }
            }

            // Remove lead_status_id and sub_status_id from data as they're not columns in follow_ups table
            unset($data['lead_status_id'], $data['sub_status_id']);

            // If scheduled_at is null or empty, just return success (status update already happened above)
            if (empty($data['scheduled_at'])) {
                return response()->json([
                    'success' => true,
                    'message' => 'Lead status updated successfully' . ($lead ? '' : ' (Lead not found by phone)'),
                    'data' => $lead ? $lead->fresh(['status', 'subStatus']) : null,
                ], 200);
            }

            $followUp = FollowUp::create($data);

            // Schedule alarm and send FCM
            $alarmService = app(\App\Services\AlarmSchedulingService::class);
            $alarmResult = $alarmService->scheduleAlarm($followUp);

            return response()->json([
                'success' => true,
                'message' => 'Follow-up scheduled successfully' . ($alarmResult['success'] ? '' : ' (FCM failing: ' . ($alarmResult['error'] ?? 'Unknown error') . ')'),
                'data' => $followUp->load('lead'),
                'alarm_status' => $alarmResult['success'],
            ], 201);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error creating follow-up: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Display the specified follow-up.
     */
    public function show($id): JsonResponse
    {
        try {
            $followUp = FollowUp::with(['lead', 'user:id,name'])->findOrFail($id);

            if ($followUp->user_id !== Auth::id()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthorized access',
                ], 403);
            }

            return response()->json([
                'success' => true,
                'data' => $followUp,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Follow-up not found',
            ], 404);
        }
    }

    /**
     * Update the specified follow-up (e.g., mark as completed).
     */
    public function update(Request $request, $id): JsonResponse
    {
        try {
            $followUp = FollowUp::findOrFail($id);

            if ($followUp->user_id !== Auth::id()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthorized access',
                ], 403);
            }

            $validated = $request->validate([
                'follow_up_type' => 'sometimes|in:call,whatsapp,email,meeting',
                'scheduled_at' => 'sometimes|date',
                'status' => 'sometimes|in:pending,completed,cancelled',
                'notes' => 'nullable|string',
                'outcome' => 'nullable|string',
                'completed_at' => 'nullable|date',
                'lead_status_id' => 'sometimes|exists:lead_statuses,id',
                'sub_status_id' => 'sometimes|exists:lead_statuses,id',
            ]);

            if (isset($validated['status']) && $validated['status'] === 'completed' && !isset($validated['completed_at'])) {
                $validated['completed_at'] = now();
            }

            // Update lead status if provided (only if lead exists)
            if (isset($validated['lead_status_id']) && $followUp->lead) {
                $status = LeadStatus::find($validated['lead_status_id']);
                if ($status) {
                    $oldStatusId = $followUp->lead->lead_status_id;
                    $updateFields = [];
                    if ($status->parent_id) {
                        // If it's a child status passed in lead_status_id
                        $updateFields['sub_status_id'] = $status->id;
                        $updateFields['lead_status_id'] = $status->parent_id;
                    } else {
                        // If it's a parent status
                        $updateFields['lead_status_id'] = $status->id;
                        $updateFields['sub_status_id'] = null;
                    }
                    $followUp->lead->update($updateFields);

                    // Trigger status change notification if not converted
                    $convertedStatus = LeadStatus::where('slug', 'converted')->first();
                    if (!$convertedStatus || $followUp->lead->lead_status_id != $convertedStatus->id) {
                        $this->whatsappService->sendStatusChangeNotification($followUp->lead, $oldStatusId, $followUp->lead->lead_status_id);
                    }
                }
                unset($validated['lead_status_id'], $validated['sub_status_id']);
            } elseif (isset($validated['sub_status_id']) && $followUp->lead) {
                // Fallback for sub_status_id
                $subStatus = LeadStatus::find($validated['sub_status_id']);
                if ($subStatus) {
                    $oldStatusId = $followUp->lead->lead_status_id;
                    $followUp->lead->update([
                        'sub_status_id' => $subStatus->id,
                        'lead_status_id' => $subStatus->parent_id ?? $subStatus->id
                    ]);

                    // Trigger status change notification if not converted
                    $convertedStatus = LeadStatus::where('slug', 'converted')->first();
                    if (!$convertedStatus || $followUp->lead->lead_status_id != $convertedStatus->id) {
                        $this->whatsappService->sendStatusChangeNotification($followUp->lead, $oldStatusId, $followUp->lead->lead_status_id);
                    }
                }
                unset($validated['sub_status_id']);
            }

            // If lead status is now converted, add to customers table
            $convertedStatus = LeadStatus::where('slug', 'converted')->first();
            if ($followUp->lead && $convertedStatus && $followUp->lead->lead_status_id == $convertedStatus->id) {
                $this->whatsappService->sendConversionCongratulations($followUp->lead);
                $this->syncToCustomer($followUp->lead);
            }

            $oldScheduledAt = $followUp->scheduled_at;

            // If lead is in a terminal status, skip updating the follow-up record unless it's being marked as completed/cancelled
            if ($followUp->lead) {
                $restrictedStatusIds = LeadStatus::whereIn('slug', ['converted', 'not-interested', 'mark-as-lost'])->pluck('id')->toArray();
                if (in_array($followUp->lead->lead_status_id, $restrictedStatusIds)) {
                    // Only allow updating the status to completed/cancelled or outcome/notes, skip rescheduling
                    if (isset($validated['scheduled_at'])) {
                        unset($validated['scheduled_at']);
                    }
                }
            }

            $followUp->update($validated);

            // If scheduled_at changed, update the alarm
            if (isset($validated['scheduled_at']) && $oldScheduledAt != $followUp->scheduled_at) {
                $alarmService = app(\App\Services\AlarmSchedulingService::class);
                $alarmService->updateAlarmTime($followUp, Carbon::parse($validated['scheduled_at']));
            }

            // Send notification to assigned user about follow-up update
            if ($followUp->lead && $followUp->lead->assigned_to && $followUp->lead->assigned_to !== Auth::id()) {
                $fcmService = app(\App\Services\FcmService::class);
                $updatedBy = Auth::user()->name ?? 'User';

                $fcmService->sendFollowUpUpdateNotification(
                    $followUp->lead->assigned_to,
                    $followUp->fresh(['lead']),
                    $updatedBy
                );
            }

            return response()->json([
                'success' => true,
                'message' => 'Follow-up updated successfully',
                'data' => $followUp->load('lead'),
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error updating follow-up: ' . $e->getMessage(),
            ], 500);
        }
    }

    public function missedUpdates(Request $request)
    {
        $userId = auth()->id();
        $delayMinutes = $request->get('delay', 15); // optional

        $followUps = FollowUp::query()
            ->where('follow_ups.user_id', $userId)
            ->where('follow_ups.status', 'pending')
            ->whereExists(function ($query) use ($delayMinutes) {
                $query->select(DB::raw(1))
                    ->from('call_logs')
                    ->where(function ($q) {
                        // Match by lead_id if both have it, or by phone if either is null
                        $q->where(function ($subQ) {
                            $subQ->whereColumn('call_logs.lead_id', 'follow_ups.lead_id')
                                ->whereNotNull('call_logs.lead_id')
                                ->whereNotNull('follow_ups.lead_id');
                        })
                            ->orWhere(function ($subQ) {
                            // Match by phone when either lead_id is null
                            $subQ->whereColumn('call_logs.phone', 'follow_ups.phone');
                        });
                    })
                    ->whereColumn('call_logs.user_id', 'follow_ups.user_id')
                    ->whereRaw('call_logs.called_at > follow_ups.updated_at')
                    ->where(
                        'call_logs.called_at',
                        '<',
                        now()->subMinutes($delayMinutes)
                    );
            })
            ->with('lead:id,name') // optional
            ->get();

        return response()->json([
            'count' => $followUps->count(),
            'data' => $followUps
        ]);
    }

    /**
     * Get recent follow-ups for the authenticated user
     * 
     * @param Request $request
     * @return JsonResponse
     */
    public function recent(Request $request): JsonResponse
    {
        try {
            $userId = $request->user()->id;


            // Validate request parameters
            $validated = $request->validate([
                'limit' => 'nullable|integer|min:1|max:100',
                'status' => 'nullable|in:pending,completed,cancelled,all',
                'days' => 'nullable|integer|min:1|max:365',
            ]);

            $limit = $validated['limit'] ?? 20;
            $status = $validated['status'] ?? 'all';
            $days = $validated['days'] ?? 30; // Default to last 30 days

            // Build query
            $query = FollowUp::with(['lead:id,full_name,phone,email,source_platform,priority', 'user:id,name'])
                ->where('user_id', $userId);

            // Filter by status
            if ($status !== 'all') {
                $query->where('status', $status);
            }

            // Search filter (Lead name, phone)
            if ($request->filled('search')) {
                $search = $request->search;
                $query->whereHas('lead', function ($q) use ($search) {
                    $q->where('full_name', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                });
            }

            // Filter by date range (last X days)
            $query->where('created_at', '>=', now()->subDays($days));

            // Get recent follow-ups ordered by creation date (newest first)
            $followUps = $query->orderBy('created_at', 'desc')
                ->limit($limit)
                ->get();

            // Group by status for summary
            $summary = [
                'total' => $followUps->count(),
                'pending' => $followUps->where('status', 'pending')->count(),
                'completed' => $followUps->where('status', 'completed')->count(),
                'cancelled' => $followUps->where('status', 'cancelled')->count(),
            ];

            return response()->json([
                'success' => true,
                'data' => $followUps,
                'summary' => $summary,
                'meta' => [
                    'limit' => $limit,
                    'status_filter' => $status,
                    'days_range' => $days,
                    'user_id' => $userId,
                ],
            ]);

        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $e->errors(),
            ], 422);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error fetching recent follow-ups: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Sync lead data to customers table when converted
     * 
     * @param Lead $lead
     * @return Customer|null
     */
    private function syncToCustomer($lead)
    {
        try {
            return Customer::updateOrCreate(
                ['lead_id' => $lead->id],
                [
                    'name' => $lead->full_name,
                    'phone' => $lead->phone,
                    'email' => $lead->email,
                    'city' => $lead->city,
                    'city_id' => $lead->city_id,
                    'state' => $lead->state,
                    'state_id' => $lead->state_id,
                    'country' => $lead->country,
                    'assigned_to' => $lead->assigned_to,
                    'product_id' => $lead->product_id,
                    'is_active' => true,
                ]
            );
        } catch (\Exception $e) {
            Log::error('Error syncing lead to customer: ' . $e->getMessage(), [
                'lead_id' => $lead->id
            ]);
            return null;
        }
    }
}
