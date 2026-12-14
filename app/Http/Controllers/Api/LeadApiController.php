<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\LeadResource;
use App\Models\Lead;
use App\Models\LeadStatus;
use App\Models\LeadFilter;
use App\Models\Product;
use App\Models\Campaign;
use App\Models\LeadAssignment;
use App\Models\User;
use App\Models\CallLog;
use App\Services\FcmService;
use App\Services\FilterService;
use App\Models\RoundRobinTracker;
use App\Models\Language;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class LeadApiController extends Controller
{
    public function __construct(
        private FcmService $fcmService,
        private \App\Services\WhatsAppAutomationService $whatsappAutomationService
    ) {
    }
    /**
     * Get leads filtered by status (only assigned to authenticated user)
     * Supports saved filters via filter_id parameter
     * 
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function index(Request $request, FilterService $filterService)
    {
        // Get authenticated user
        $user = $request->user();
        $userId = $user->id;

        // Query only leads assigned to this user (exclude blocked and reported leads by default)
        $query = Lead::with(['assignedUser', 'followUps', 'firstCallLog'])
            ->where('assigned_to', $userId)
            ->where('is_blocked', false)
            ->where('is_reported', false);

        // Search filter (by name, email, or phone)
        if ($request->has('search') && !empty($request->search)) {
            $searchTerm = $request->search;
            $query->where(function ($q) use ($searchTerm) {
                $q->where('full_name', 'LIKE', "%{$searchTerm}%")
                    ->orWhere('email', 'LIKE', "%{$searchTerm}%")
                    ->orWhere('phone', 'LIKE', "%{$searchTerm}%");
            });
        }

        // Location filters (by ID)
        if ($request->has('city_id') && !empty($request->city_id)) {
            $query->where('city_id', $request->city_id);
        }

        if ($request->has('state_id') && !empty($request->state_id)) {
            $query->where('state_id', $request->state_id);
        }

        if ($request->has('location_id') && !empty($request->location_id)) {
            $query->where('location_id', $request->location_id);
        }

        // Product filter
        if ($request->has('product_id') && !empty($request->product_id)) {
            $query->where('product_id', $request->product_id);
        }

        // Date range filter (by created_at)
        if ($request->has('start_date') && !empty($request->start_date)) {
            $query->whereDate('created_at', '>=', $request->start_date);
        }

        if ($request->has('end_date') && !empty($request->end_date)) {
            $query->whereDate('created_at', '<=', $request->end_date);
        }

        // Outsource filter (is_outsource)
        if ($request->has('is_outsource') && $request->is_outsource !== null && $request->is_outsource !== '') {
            $isOutsource = filter_var($request->is_outsource, FILTER_VALIDATE_BOOLEAN);
            $query->where('is_outsource', $isOutsource);
        }

        // --- START STATS CALCULATION ---
        // Clone query for stats before status filter is applied
        $statsQuery = clone $query;

        // Get status IDs by slugs for dynamic calculation
        $statuses = LeadStatus::all()->keyBy('slug');

        // Calculate leading counts for each status (respecting current search/location/date filters)
        $statusCounts = [
            'total' => $statsQuery->count(),
            'new' => isset($statuses['new']) ? (clone $statsQuery)->where('lead_status_id', $statuses['new']->id)->count() : 0,
            'contacted' => isset($statuses['follow-up']) ? (clone $statsQuery)->where('lead_status_id', $statuses['follow-up']->id)->count() : 0,
            'qualified' => isset($statuses['interested']) ? (clone $statsQuery)->where('lead_status_id', $statuses['interested']->id)->count() : 0,
            'converted' => isset($statuses['converted']) ? (clone $statsQuery)->where('lead_status_id', $statuses['converted']->id)->count() : 0,
            'lost' => isset($statuses['mark-as-lost']) ? (clone $statsQuery)->where('lead_status_id', $statuses['mark-as-lost']->id)->count() : 0,
        ];
        // --- END STATS CALCULATION ---

        // Status filter (by ID)
        if ($request->has('status_id') && !empty($request->status_id)) {
            $query->where('lead_status_id', $request->status_id);
        }

        $appliedFilters = [];
        $mergedConditions = [];

        // Check if multiple filters are requested (NEW: Support for multiple filters)
        if ($request->has('filter_ids')) {
            $filterIds = $request->input('filter_ids');

            // Ensure it's an array
            if (!is_array($filterIds)) {
                $filterIds = [$filterIds];
            }

            // Fetch all requested filters
            $filters = LeadFilter::active()
                ->availableFor($userId)
                ->whereIn('id', $filterIds)
                ->get();

            if ($filters->isEmpty()) {
                return response()->json([
                    'success' => false,
                    'message' => 'No valid filters found or not accessible',
                    'debug' => [
                        'requested_filter_ids' => $filterIds,
                        'user_id' => $userId,
                    ]
                ], 404);
            }

            // Merge conditions from all filters
            foreach ($filters as $filter) {
                $conditions = $filter->filter_conditions;

                // Merge each condition type
                foreach ($conditions as $key => $value) {
                    if ($key === 'date_range') {
                        // For date range, use the most restrictive (latest start, earliest end)
                        if (!isset($mergedConditions['date_range'])) {
                            $mergedConditions['date_range'] = $value;
                        } else {
                            // Keep the latest start date
                            if (isset($value['start']) && isset($mergedConditions['date_range']['start'])) {
                                if ($value['start'] > $mergedConditions['date_range']['start']) {
                                    $mergedConditions['date_range']['start'] = $value['start'];
                                }
                            }
                            // Keep the earliest end date
                            if (isset($value['end']) && isset($mergedConditions['date_range']['end'])) {
                                if ($value['end'] < $mergedConditions['date_range']['end']) {
                                    $mergedConditions['date_range']['end'] = $value['end'];
                                }
                            }
                        }
                    } elseif (is_array($value)) {
                        // For array conditions (status, priority, source_platform, etc.), merge arrays
                        if (!isset($mergedConditions[$key])) {
                            $mergedConditions[$key] = $value;
                        } else {
                            // Merge and remove duplicates
                            $mergedConditions[$key] = array_unique(array_merge($mergedConditions[$key], $value));
                        }
                    } elseif (is_bool($value)) {
                        // For boolean conditions, use OR logic (if any filter has it true, it's true)
                        if (!isset($mergedConditions[$key])) {
                            $mergedConditions[$key] = $value;
                        } else {
                            $mergedConditions[$key] = $mergedConditions[$key] || $value;
                        }
                    } else {
                        // For other types, just set it
                        $mergedConditions[$key] = $value;
                    }
                }

                // Track applied filters for response
                $appliedFilters[] = [
                    'id' => $filter->id,
                    'name' => $filter->name,
                    'conditions_summary' => $filter->getConditionsSummary(),
                ];
            }

            // Check if any conditions were actually set
            if (empty($mergedConditions)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Selected filters have no conditions defined',
                    'debug' => [
                        'filters_found' => $appliedFilters,
                        'merged_conditions' => $mergedConditions,
                    ]
                ], 400);
            }

            // Apply merged conditions
            $query = $filterService->applyConditions($query, $mergedConditions, $user);

        }
        // Check if a single saved filter is requested (backward compatibility)
        elseif ($request->has('filter_id')) {
            $filterId = $request->input('filter_id');

            $filter = LeadFilter::active()
                ->availableFor($userId)
                ->find($filterId);

            if (!$filter) {
                return response()->json([
                    'success' => false,
                    'message' => 'Filter not found or not accessible',
                ], 404);
            }

            // Apply the saved filter
            $query = $filterService->applyFilter($query, $filter, $user);

            $appliedFilters = [
                [
                    'id' => $filter->id,
                    'name' => $filter->name,
                    'conditions_summary' => $filter->getConditionsSummary(),
                ]
            ];
        }
        // Backward compatibility: Filter by status parameter
        else {
            $status = $request->input('status', 'all');

            if ($status !== 'all') {
                // Mapping for backward compatibility or simple string filters
                $statuses = LeadStatus::all()->keyBy('slug');
                $statusMap = [
                    'new' => $statuses['new']->id ?? 1,
                    'contacted' => $statuses['follow-up']->id ?? 6,
                    'qualified' => $statuses['interested']->id ?? 4,
                    'converted' => $statuses['converted']->id ?? 3,
                    'lost' => $statuses['mark-as-lost']->id ?? 8
                ];

                if (isset($statusMap[$status])) {
                    $query->where('lead_status_id', $statusMap[$status]);
                } elseif (is_numeric($status)) {
                    $query->where(function ($q) use ($status) {
                        $q->where('lead_status_id', $status)
                          ->orWhere('sub_status_id', $status);
                    });
                } else {
                    return response()->json([
                        'success' => false,
                        'message' => 'Invalid status. Valid values are: ' . implode(', ', array_keys($statusMap)) . ', status_id, all',
                    ], 400);
                }
            }
        }

        // Get paginated results
        $perPage = $request->input('per_page', 25);
        $leads = $query->latest()->paginate($perPage);

        $meta = [
            'current_page' => $leads->currentPage(),
            'last_page' => $leads->lastPage(),
            'per_page' => $leads->perPage(),
            'total' => $leads->total(),
            'from' => $leads->firstItem(),
            'to' => $leads->lastItem(),
            'assigned_to_user_id' => $userId,
            'stats' => $statusCounts,
        ];

        // Add filter info if applied
        if (!empty($appliedFilters)) {
            $meta['filters_applied'] = $appliedFilters;
            $meta['total_filters'] = count($appliedFilters);

            // Add merged conditions summary if multiple filters
            if (count($appliedFilters) > 1) {
                $meta['merged_conditions'] = $mergedConditions;
            }
        }

        return response()->json([
            'success' => true,
            'data' => LeadResource::collection($leads),
            'meta' => $meta,
        ]);
    }

    /**
     * Get a single lead by ID with all related data
     * Timeline limited to 5 latest items
     * 
     * @param Request $request
     * @param int $id
     * @return \Illuminate\Http\JsonResponse
     */
    public function show(Request $request, $id)
    {
        // Get lead with basic relationships
        $lead = Lead::with(['assignedUser:id,name,email'])
            ->find($id);

        if (!$lead) {
            return response()->json([
                'success' => false,
                'message' => 'Lead not found',
            ], 404);
        }

        // Get 5 latest timeline items
        $timeline = $this->getLatestTimeline($lead, 5);

        // Get documents
        $documents = $this->getDocumentsData($lead);

        // Get product documents (brochures etc)
        $productDocuments = $this->getProductDocumentsData($lead);

        // Build response
        return response()->json([
            'success' => true,
            'data' => new LeadResource($lead),
            'timeline' => $timeline,
            'notes' => $lead->notes,
            'documents' => $documents,
            'product_documents' => $productDocuments,
        ]);
    }

    /**
     * Get product documents for a lead
     * 
     * @param Lead $lead
     * @return array
     */
    private function getProductDocumentsData(Lead $lead): array
    {
        if (!$lead->product_id) {
            return [];
        }

        $productDocuments = \App\Models\ProductDocument::where('product_id', $lead->product_id)
            ->where('is_active', true)
            ->get();

        return $productDocuments->map(function ($doc) {
            return [
                'id' => $doc->id,
                'title' => $doc->title,
                'file_name' => $doc->file_name,
                'file_url' => $doc->file_url,
                'file_size' => $doc->file_size,
                'formatted_file_size' => $doc->formatted_file_size,
                'mime_type' => $doc->mime_type,
            ];
        })->toArray();
    }

    /**
     * Get latest timeline items for a lead
     * 
     * @param Lead $lead
     * @param int $limit
     * @return array
     */
    private function getLatestTimeline(Lead $lead, int $limit = 5): array
    {
        $timeline = [];

        // Add lead creation event
        $timeline[] = [
            'id' => $lead->id,
            'type' => 'lead_created',
            'title' => 'Lead Created',
            'description' => 'Lead was created in the system',
            'created_at' => $lead->created_at->format('Y-m-d h:i A'),
        ];

        // Add follow-ups
        $followUps = $lead->followUps()
            ->with('user:id,name')
            ->orderBy('created_at', 'desc')
            ->get();

        foreach ($followUps as $followUp) {
            $timeline[] = [
                'id' => $followUp->id,
                'type' => 'follow_up',
                'follow_up_type' => $followUp->follow_up_type,
                'title' => ucfirst($followUp->follow_up_type) . ' Follow-up',
                'description' => $followUp->notes,
                'status' => $followUp->status,
                'scheduled_at' => $followUp->scheduled_at?->format('Y-m-d h:i A'),
                'completed_at' => $followUp->completed_at?->format('Y-m-d h:i A'),
                'created_at' => $followUp->created_at->format('Y-m-d h:i A'),
                'updated_at' => $followUp->updated_at->format('Y-m-d h:i A'),
                'user' => $followUp->user ? [
                    'id' => $followUp->user->id,
                    'name' => $followUp->user->name,
                ] : null,
            ];
        }

        // Add call logs
        $callLogs = $lead->callLogs()
            ->orderBy('created_at', 'desc')
            ->get();

        foreach ($callLogs as $callLog) {
            $timeline[] = [
                'id' => $callLog->id,
                'type' => 'call',
                'title' => 'Phone Call',
                'description' => $callLog->notes,
                'duration' => $callLog->duration,
                'call_status' => $callLog->call_status,
                'created_at' => $callLog->created_at->format('Y-m-d h:i A'),
            ];
        }

        // Add WhatsApp messages
        $whatsappMessages = $lead->whatsappMessages()
            ->orderBy('created_at', 'desc')
            ->get();

        foreach ($whatsappMessages as $message) {
            $timeline[] = [
                'id' => $message->id,
                'type' => 'whatsapp',
                'title' => 'WhatsApp Message',
                'description' => $message->message,
                'direction' => $message->direction,
                'status' => $message->status,
                'created_at' => $message->created_at->format('Y-m-d h:i A'),
            ];
        }

        // Sort timeline by created_at descending
        usort($timeline, function ($a, $b) {
            return strtotime($b['created_at']) - strtotime($a['created_at']);
        });

        // Return only the latest N items
        return array_slice($timeline, 0, $limit);
    }

    /**
     * Get timeline data for a lead
     * 
     * @param Lead $lead
     * @return array
     */
    private function getTimelineData(Lead $lead): array
    {
        $timeline = [];

        // Add lead creation event
        $timeline[] = [
            'id' => $lead->id,
            'type' => 'lead_created',
            'title' => 'Lead Created',
            'description' => 'Lead was created in the system',
            'created_at' => $lead->created_at->format('Y-m-d h:i A'),
        ];

        // Add follow-ups
        $followUps = $lead->followUps()
            ->orderBy('created_at', 'desc')
            ->get();

        foreach ($followUps as $followUp) {
            $timeline[] = [
                'id' => $followUp->id,
                'type' => 'follow_up',
                'follow_up_type' => $followUp->follow_up_type,
                'title' => ucfirst($followUp->follow_up_type) . ' Follow-up',
                'description' => $followUp->notes,
                'status' => $followUp->status,
                'scheduled_at' => $followUp->scheduled_at?->format('Y-m-d h:i A'),
                'completed_at' => $followUp->completed_at?->format('Y-m-d h:i A'),
                'created_at' => $followUp->created_at->format('Y-m-d h:i A'),
                'updated_at' => $followUp->updated_at->format('Y-m-d h:i A'),
                'user' => $followUp->user ? [
                    'id' => $followUp->user->id,
                    'name' => $followUp->user->name,
                ] : null,
            ];
        }

        // Add call logs
        $callLogs = $lead->callLogs()
            ->orderBy('created_at', 'desc')
            ->get();

        foreach ($callLogs as $callLog) {
            $timeline[] = [
                'id' => $callLog->id,
                'type' => 'call',
                'title' => 'Phone Call',
                'description' => $callLog->notes,
                'duration' => $callLog->duration,
                'call_status' => $callLog->call_status,
                'created_at' => $callLog->created_at->format('Y-m-d h:i A'),
            ];
        }

        // Add WhatsApp messages
        $whatsappMessages = $lead->whatsappMessages()
            ->orderBy('created_at', 'desc')
            ->get();

        foreach ($whatsappMessages as $message) {
            $timeline[] = [
                'id' => $message->id,
                'type' => 'whatsapp',
                'title' => 'WhatsApp Message',
                'description' => $message->message,
                'direction' => $message->direction,
                'status' => $message->status,
                'created_at' => $message->created_at->format('Y-m-d h:i A'),
            ];
        }

        // Sort timeline by created_at descending
        usort($timeline, function ($a, $b) {
            return strtotime($b['created_at']) - strtotime($a['created_at']);
        });

        return $timeline;
    }

    /**
     * Get documents data for a lead
     * 
     * @param Lead $lead
     * @return array
     */
    private function getDocumentsData(Lead $lead): array
    {
        $attachments = $lead->attachments()
            ->orderBy('created_at', 'desc')
            ->get();

        return $attachments->map(function ($attachment) {
            return [
                'id' => $attachment->id,
                'filename' => $attachment->filename,
                'original_filename' => $attachment->original_filename,
                'file_path' => $attachment->file_path,
                'file_url' => $attachment->file_url,
                'file_size' => $attachment->file_size,
                'mime_type' => $attachment->mime_type,
                'attachment_type' => $attachment->attachment_type,
                'title' => $attachment->title,
                'notes' => $attachment->notes,
                'uploaded_by' => $attachment->uploadedBy ? [
                    'id' => $attachment->uploadedBy->id,
                    'name' => $attachment->uploadedBy->name,
                ] : null,
                'created_at' => $attachment->created_at->format('Y-m-d h:i A'),
            ];
        })->toArray();
    }

    /**
     * Mark a lead as saved/unsaved to device contacts
     * 
     * @param Request $request
     * @param int $leadId
     * @return \Illuminate\Http\JsonResponse
     */
    public function markContactSaved(Request $request, $leadId)
    {
        $validated = $request->validate([
            'is_contact_saved' => 'required|boolean',
        ]);

        $lead = Lead::find($leadId);

        if (!$lead) {
            return response()->json([
                'success' => false,
                'message' => 'Lead not found',
            ], 404);
        }

        $lead->is_contact_saved = $validated['is_contact_saved'];
        $lead->save();

        return response()->json([
            'success' => true,
            'message' => $validated['is_contact_saved']
                ? 'Lead marked as saved to contacts'
                : 'Lead marked as not saved to contacts',
            'data' => [
                'id' => $lead->id,
                'is_contact_saved' => $lead->is_contact_saved,
            ],
        ]);
    }

    /**
     * Create a new lead (automatically assigned to authenticated user)
     * 
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function store(Request $request)
    {
        // Check permission
        if (!$request->user()->can('leads.create')) {
            return response()->json([
                'success' => false,
                'message' => 'You do not have permission to create leads.',
            ], 403);
        }

        $validated = $request->validate([
            'full_name' => 'required|string|max:255',
            'phone' => 'required|string|max:10',
            'email' => 'nullable|email|max:255',
            'source_platform' => 'required|in:facebook,google,instagram,whatsapp,landing_page,manual,website,referral,other',
            'campaign_id' => 'nullable|exists:campaigns,id',
            'campaign_name' => 'nullable|string|max:255',
            'ad_name' => 'nullable|string|max:255',
            'utm_source' => 'nullable|string|max:255',
            'utm_campaign' => 'nullable|string|max:255',
            'utm_medium' => 'nullable|string|max:255',
            'utm_term' => 'nullable|string|max:255',
            'utm_content' => 'nullable|string|max:255',
            'lead_status_id' => 'nullable|exists:lead_statuses,id',
            'sub_status_id' => 'nullable|exists:lead_statuses,id',
            'lead_stage' => 'nullable|string', // Backward compatibility for "new", "contacted" strings
            'assigned_to' => 'nullable|exists:users,id', // Optional, but will be overridden
            'priority' => 'nullable|in:low,medium,high',

            // Location fields - can be provided directly or via IDs
            'state_id' => 'nullable|exists:states,id',
            'city_id' => 'nullable|exists:cities,id',
            'location' => 'nullable|string|max:255',
            'city' => 'nullable|string|max:255',
            'state' => 'nullable|string|max:255',
            'country' => 'nullable|string|max:255',
            'language_id' => 'nullable|exists:languages,id',
            'language' => 'nullable|string|max:50',
            'pincode' => 'nullable|string|max:10',

            // Product field
            'product_id' => 'nullable|exists:products,id',
            'interested_product' => 'nullable|string|max:255',
            'notes' => 'nullable|string',
            'description' => 'nullable|string',
            'ticket_size' => 'nullable|integer',
            'device_type' => 'nullable|string|max:50',
            'ip_address' => 'nullable|ip',

            // Attachment validation (array format - for web/multiple files)
            'attachments' => 'nullable|array|max:5',
            'attachments.*.file' => 'required_with:attachments|file|mimes:jpg,jpeg,png,pdf,doc,docx|max:10240',
            'attachments.*.title' => 'required_with:attachments|string|max:255',
            'attachments.*.notes' => 'nullable|string',

            // Single file upload (for Flutter app)
            'file' => 'nullable|file|mimes:jpg,jpeg,png,pdf,doc,docx|max:10240',
        ]);

        // Set default status ID
        $statusId = $validated['lead_status_id'] ?? 1;

        // Detect if lead_status_id is a child status (Flutter compatibility: they send child IDs via lead_status_id)
        if (isset($validated['lead_status_id'])) {
            $status = LeadStatus::find($validated['lead_status_id']);
            if ($status && $status->parent_id) {
                // If it's a child status passed in lead_status_id
                $validated['sub_status_id'] = $status->id;
                $statusId = $status->parent_id;
            } else {
                // If it's a parent status, clear sub_status_id
                $validated['sub_status_id'] = null;
                $statusId = $status->id ?? $statusId;
            }
        } elseif (isset($validated['sub_status_id'])) {
            // Fallback for sub_status_id if explicitly provided
            $subStatus = LeadStatus::find($validated['sub_status_id']);
            if ($subStatus) {
                $statusId = $subStatus->parent_id ?? $subStatus->id;
                $validated['sub_status_id'] = $subStatus->id;
            }
            // Map string lead_stage to ID if provided
            $statuses = LeadStatus::all()->keyBy('slug');
            $statusMap = [
                'new' => $statuses['new']->id ?? 1,
                'contacted' => $statuses['follow-up']->id ?? 6,
                'qualified' => $statuses['interested']->id ?? 4,
                'converted' => $statuses['converted']->id ?? 3,
                'lost' => $statuses['mark-as-lost']->id ?? 8
            ];
            $statusId = $statusMap[strtolower($validated['lead_stage'])] ?? $statusId;
        }

        $validated['lead_status_id'] = $statusId;
        $validated['priority'] = $validated['priority'] ?? 'medium';
        $validated['ip_address'] = $validated['ip_address'] ?? $request->ip();
        $validated['device_type'] = $validated['device_type'] ?? $request->userAgent();

        // Automatically assign to authenticated user
        $validated['assigned_to'] = $request->user()->id;
        $validated['assigned_at'] = now();
        $validated['reassigned_at'] = now();

        // Populate location fields from India DB if valid state_id or city_id provided
        if (!empty($validated['state_id'])) {
            $stateName = \App\Models\State::find($validated['state_id'])?->name;
            if ($stateName) {
                $validated['state'] = $stateName;
            }
        }
        if (!empty($validated['city_id'])) {
            $cityName = \App\Models\City::find($validated['city_id'])?->name;
            if ($cityName) {
                $validated['city'] = $cityName;
            }
        }
        $validated['country'] = 'India';

        // Auto-fill product_id and campaign_name from campaign_id if not provided
        if (isset($validated['campaign_id'])) {
            $campaign = Campaign::find($validated['campaign_id']);
            if ($campaign) {
                if (empty($validated['campaign_name'])) {
                    $validated['campaign_name'] = $campaign->name;
                }
                // Auto-fill product_id if not provided
                if (empty($validated['product_id']) && $campaign->product_id) {
                    $validated['product_id'] = $campaign->product_id;
                    if (empty($validated['interested_product'])) {
                        $validated['interested_product'] = $campaign->product?->name;
                    }
                }
            }
        }

        // Auto-fill interested_product name if product_id is provided but name is empty
        if (isset($validated['product_id']) && empty($validated['interested_product'])) {
            $validated['interested_product'] = Product::find($validated['product_id'])?->name;
        }

        // Populate language name from ID if provided to keep them in sync
        if (isset($validated['language_id'])) {
            $languageObj = \App\Models\Language::find($validated['language_id']);
            $validated['language'] = $languageObj ? $languageObj->name : null;
        }

        // Initial assignment logic if not provided or provided but overridden (though logic below overrides it anyway)
        // Kept existing logic structure where possible

        // Handle single file upload from Flutter (convert to attachments array format)
        if ($request->hasFile('file') && !isset($validated['attachments'])) {
            $validated['attachments'] = [
                [
                    'file' => $request->file('file'),
                    'title' => $request->file('file')->getClientOriginalName(),
                    'notes' => $validated['notes'] ?? null,
                ]
            ];
        }

        // Clean phone number: remove non-numeric and keep only last 10 digits
        $rawPhone = $validated['phone'];
        $cleanPhone = preg_replace('/[^0-9]/', '', $rawPhone);
        $phone = substr($cleanPhone, -10);

        if (empty($phone) || strlen($phone) < 10) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid phone number format. Please provide a 10-digit number.',
            ], 422);
        }

        $validated['phone'] = $phone;

        // Check for duplicate phone (including deleted ones)
        $existingLead = Lead::withTrashed()->where('phone', $phone)->first();
        if ($existingLead) {
            if ($existingLead->trashed()) {
                // If the existing lead is soft-deleted, force delete it to allow creating a new one with this phone number
                $existingLead->forceDelete();
            } else {
                return response()->json([
                    'success' => false,
                    'message' => 'A lead with this phone number already exists.',
                    'errors' => [
                        'phone' => ['A lead with this phone number already exists.']
                    ],
                    'data' => [
                        'lead_id' => $existingLead->id,
                        'full_name' => $existingLead->full_name,
                    ]
                ], 422);
            }
        }

        // Remove attachments from lead data
        $attachmentsData = $validated['attachments'] ?? [];
        unset($validated['attachments'], $validated['file']); // Remove both attachments and file

        $lead = Lead::create($validated);

        // Process attachments if provided
        $uploadedAttachments = [];
        if (!empty($attachmentsData)) {
            foreach ($attachmentsData as $attachmentData) {
                $file = $attachmentData['file'];

                // Generate unique filename
                $filename = time() . '_' . uniqid() . '_' . $file->getClientOriginalName();

                // Store file in lead-specific directory
                $filePath = $file->storeAs(
                    'lead_attachments/' . $lead->id,
                    $filename,
                    'public'
                );

                // Determine attachment type based on MIME type
                $mimeType = $file->getMimeType();
                $attachmentType = match (true) {
                    str_starts_with($mimeType, 'image/') => 'image',
                    in_array($mimeType, [
                        'application/pdf',
                        'application/msword',
                        'application/vnd.openxmlformats-officedocument.wordprocessingml.document'
                    ]) => 'document',
                    default => 'other'
                };

                // Create attachment record
                $attachment = $lead->attachments()->create([
                    'attachment_type' => $attachmentType,
                    'file_name' => $file->getClientOriginalName(),
                    'file_path' => $filePath,
                    'file_size' => $file->getSize(),
                    'mime_type' => $mimeType,
                    'title' => $attachmentData['title'],
                    'notes' => $attachmentData['notes'] ?? null,
                    'uploaded_by' => $request->user()->id,
                ]);

                $uploadedAttachments[] = [
                    'id' => $attachment->id,
                    'title' => $attachment->title,
                    'file_name' => $attachment->file_name,
                    'file_url' => $attachment->file_url,
                    'file_size' => $attachment->file_size,
                    'formatted_file_size' => $attachment->formatted_file_size,
                    'mime_type' => $attachment->mime_type,
                    'attachment_type' => $attachment->attachment_type,
                ];
            }
        }

        // Load relationships for response
        $lead->load(['assignedUser', 'followUps']);

        // Trigger WhatsApp automation for lead creation
        try {
            $this->whatsappAutomationService->sendWelcomeMessage($lead);
            $this->whatsappAutomationService->sendLeadAssignedNotification($lead);
        } catch (\Exception $e) {
            // Don't fail lead creation if WhatsApp fails
            \Log::warning('Failed to trigger WhatsApp welcome message', [
                'lead_id' => $lead->id,
                'error' => $e->getMessage()
            ]);
        }

        $message = 'Lead created successfully and assigned to you';
        if (count($uploadedAttachments) > 0) {
            $message .= ' with ' . count($uploadedAttachments) . ' attachment(s)';
        }

        return response()->json([
            'success' => true,
            'message' => $message,
            'data' => [
                'lead' => new LeadResource($lead),
                'attachments' => $uploadedAttachments,
            ],
        ], 201);
    }

    /**
     * Get lead statistics by status (only for authenticated user's assigned leads)
     * 
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function statistics(Request $request)
    {
        // Get authenticated user
        $userId = $request->user()->id;

        $baseQuery = Lead::where('assigned_to', $userId);

        // Outsource filter (is_outsource)
        if ($request->has('is_outsource') && $request->is_outsource !== null && $request->is_outsource !== '') {
            $isOutsource = filter_var($request->is_outsource, FILTER_VALIDATE_BOOLEAN);
            $baseQuery->where('is_outsource', $isOutsource);
        }

        // Calculate stats only for leads assigned to this user
        $statuses = LeadStatus::all()->keyBy('slug');
        $stats = [
            'total' => (clone $baseQuery)->count(),
            'by_status' => [
                'new' => (clone $baseQuery)->where('lead_status_id', $statuses['new']->id ?? 1)->count(),
                'contacted' => (clone $baseQuery)->where('lead_status_id', $statuses['follow-up']->id ?? 6)->count(),
                'qualified' => (clone $baseQuery)->where('lead_status_id', $statuses['interested']->id ?? 4)->count(),
                'converted' => (clone $baseQuery)->where('lead_status_id', $statuses['converted']->id ?? 3)->count(),
                'lost' => (clone $baseQuery)->where('lead_status_id', $statuses['mark-as-lost']->id ?? 8)->count(),
            ],
            'by_priority' => [
                'low' => (clone $baseQuery)->where('priority', 'low')->count(),
                'medium' => (clone $baseQuery)->where('priority', 'medium')->count(),
                'high' => (clone $baseQuery)->where('priority', 'high')->count(),
            ],
            'overdue' => (clone $baseQuery)->overdue(48)->count(),
            'unattended' => (clone $baseQuery)->unattended()->count(),
            'assigned_to_user_id' => $userId, // Added for clarity
        ];

        return response()->json([
            'success' => true,
            'data' => $stats,
        ]);
    }

    /**
     * Update lead details (Sales Executive side)
     * 
     * @param Request $request
     * @param int $id
     * @return \Illuminate\Http\JsonResponse
     */
    public function update(Request $request, $id)
    {
        try {
            $user = $request->user();

            // Check permission
            if (!$user->can('leads.edit')) {
                return response()->json([
                    'success' => false,
                    'message' => 'You do not have permission to edit leads.',
                ], 403);
            }

            // Only allow updating leads assigned to the user
            $lead = Lead::where('id', $id)->where('assigned_to', $user->id)->firstOrFail();

            $validated = $request->validate([
                'full_name' => 'sometimes|required|string|max:255',
                'phone' => 'sometimes|required|string|max:15',
                'email' => 'nullable|email|max:255',
                'lead_status_id' => 'sometimes|required|exists:lead_statuses,id',
                'sub_status_id' => 'sometimes|required|exists:lead_statuses,id',
                'priority' => 'sometimes|required|in:low,medium,high',
                'location' => 'nullable|string|max:255',
                'city' => 'nullable|string|max:255',
                'state' => 'nullable|string|max:255',
                'country' => 'nullable|string|max:255',
                'city_id' => 'nullable|exists:cities,id',
                'state_id' => 'nullable|exists:states,id',
                'interested_product' => 'nullable|string|max:255',
                'product_id' => 'nullable|exists:products,id',
                'notes' => 'nullable|string',
                'description' => 'nullable|string',
                'ticket_size' => 'nullable|integer',
                'language_id' => 'nullable|exists:languages,id',
                'language' => 'nullable|string|max:50',
            ]);

            // Clean phone number if provided
            if (isset($validated['phone'])) {
                $cleanPhone = preg_replace('/[^0-9]/', '', $validated['phone']);
                $validated['phone'] = substr($cleanPhone, -10);
            }

            // Populate location fields from India DB if valid state_id or city_id provided
            if (!empty($validated['state_id'])) {
                $stateName = \App\Models\State::find($validated['state_id'])?->name;
                if ($stateName) {
                    $validated['state'] = $stateName;
                }
            }
            if (!empty($validated['city_id'])) {
                $cityName = \App\Models\City::find($validated['city_id'])?->name;
                if ($cityName) {
                    $validated['city'] = $cityName;
                }
            }

            // Populate language name from ID if provided to keep them in sync
            if (isset($validated['language_id'])) {
                $languageObj = \App\Models\Language::find($validated['language_id']);
                $validated['language'] = $languageObj ? $languageObj->name : null;
            }
            $validated['country'] = 'India';

            // Detect if lead_status_id is a child status (Flutter compatibility)
            if (isset($validated['lead_status_id'])) {
                $status = LeadStatus::find($validated['lead_status_id']);
                if ($status) {
                    if ($status->parent_id) {
                        // If it's a child status passed in lead_status_id
                        $validated['sub_status_id'] = $status->id;
                        $validated['lead_status_id'] = $status->parent_id;
                    } else {
                        // If it's a parent status, clear sub_status_id
                        $validated['sub_status_id'] = null;
                    }
                }
            } elseif (isset($validated['sub_status_id'])) {
                // Fallback for sub_status_id
                $subStatus = LeadStatus::find($validated['sub_status_id']);
                if ($subStatus) {
                    $validated['sub_status_id'] = $subStatus->id;
                    $validated['lead_status_id'] = $subStatus->parent_id ?? $subStatus->id;
                }
            }

            // ---------------------------------------------------------------
            // Outgoing call count restriction
            // Check that the user has made enough outgoing calls to this lead
            // before they are allowed to move it to the requested status.
            // ---------------------------------------------------------------
            if (isset($validated['lead_status_id'])) {
                // Determine which status to check requirement against.
                // Priority: sub_status (child) → parent status
                $targetStatusId = $validated['sub_status_id'] ?? $validated['lead_status_id'];
                $targetStatus = LeadStatus::find($targetStatusId);

                if ($targetStatus && $targetStatus->min_outgoing_calls > 0) {
                    $outgoingCallsMade = \App\Models\CallLog::where('lead_id', $lead->id)
                        ->where('user_id', $user->id)
                        ->where('call_type', 'outgoing')
                        ->count();

                    if ($outgoingCallsMade < $targetStatus->min_outgoing_calls) {
                        return response()->json([
                            'success' => false,
                            'message' => "You need at least {$targetStatus->min_outgoing_calls} outgoing call(s) to this lead to set the status \"{$targetStatus->name}\". You have made {$outgoingCallsMade} so far.",
                            'errors' => [
                                'lead_status_id' => [
                                    "Requires {$targetStatus->min_outgoing_calls} outgoing call(s). You have made {$outgoingCallsMade}."
                                ]
                            ],
                            'meta' => [
                                'required_outgoing_calls' => $targetStatus->min_outgoing_calls,
                                'actual_outgoing_calls' => $outgoingCallsMade,
                                'status_name' => $targetStatus->name,
                            ],
                        ], 422);
                    }
                }
            }

            // Store old status for comparison (for automation triggers)
            $oldStatusId = $lead->lead_status_id;

            $lead->update($validated);

            // Trigger WhatsApp automations if status changed
            if (isset($validated['lead_status_id']) && $oldStatusId != $validated['lead_status_id']) {
                try {
                    $convertedStatus = LeadStatus::where('slug', 'converted')->first();
                    $isConverted = $convertedStatus && $validated['lead_status_id'] == $convertedStatus->id;

                    // Check if lead was changed to converted
                    if ($isConverted) {
                        $this->whatsappAutomationService->sendConversionCongratulations($lead);
                    } else {
                        // Regular status change notification
                        $this->whatsappAutomationService->sendStatusChangeNotification(
                            $lead,
                            $oldStatusId,
                            $validated['lead_status_id']
                        );
                    }
                } catch (\Exception $e) {
                    // Don't fail lead update if WhatsApp fails
                    \Log::warning('Failed to trigger WhatsApp status change notification', [
                        'lead_id' => $lead->id,
                        'old_status' => $oldStatusId,
                        'new_status' => $validated['lead_status_id'],
                        'error' => $e->getMessage()
                    ]);
                }
            }

            return response()->json([
                'success' => true,
                'message' => 'Lead updated successfully',
                'data' => new LeadResource($lead),
            ]);

        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Lead not found or you are not authorized to edit it',
            ], 404);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $e->errors(),
            ], 422);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to update lead: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Get list of eligible sales users based on language with smart prioritization
     * Uses the same multi-tier logic as LeadAssignmentService:
     * 1. Primary language match + lowest lead count
     * 2. Secondary/other language match + lowest lead count
     * 3. All sales users + lowest lead count (if no language provided)
     * 
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function getEligibleSalesUsers(Request $request)
    {
        try {
            $languageId = $request->query('language_id');

            // Early return if no language_id is provided
            if (!$languageId) {
                return response()->json([
                    'success' => true,
                    'data' => [],
                    'message' => 'No language_id provided'
                ]);
            }

            // Active lead statuses for workload calculation
            $activeStatusIds = [1, 2, 3]; // New, Contacted, Qualified

            // Tier 1: Primary language match
            $primaryUsers = User::role(['Sales Executive'])
                ->where('is_active', true)
                ->where('primary_language_id', $languageId)
                ->get();

            $eligibleUsers = null;
            $matchTier = null;

            if ($primaryUsers->isNotEmpty()) {
                $eligibleUsers = $primaryUsers;
                $matchTier = 'primary';
            } else {
                // Tier 2: Secondary/other language match
                $secondaryUsers = User::role(['Sales Executive'])
                    ->where('is_active', true)
                    ->where(function ($q) use ($languageId) {
                        $q->where('secondary_language_id', $languageId)
                            ->orWhere('other_language_id', $languageId);
                    })
                    ->get();

                if ($secondaryUsers->isNotEmpty()) {
                    $eligibleUsers = $secondaryUsers;
                    $matchTier = 'secondary';
                } else {
                    // Tier 3: All sales users (no language match)
                    $allUsers = User::role(['Sales Executive'])
                        ->where('is_active', true)
                        ->get();

                    $eligibleUsers = $allUsers;
                    $matchTier = 'no_match';
                }
            }

            if ($eligibleUsers->isEmpty()) {
                return response()->json([
                    'success' => true,
                    'data' => [],
                    'message' => 'No eligible sales users found',
                ]);
            }

            // Calculate active lead count for each user and prepare response
            $usersWithCounts = $eligibleUsers->map(function ($user) use ($activeStatusIds, $matchTier) {
                $activeLeadCount = Lead::where('assigned_to', $user->id)
                    ->whereIn('lead_status_id', $activeStatusIds)
                    ->count();

                return [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'profile_image' => $user->profile_image ? url('storage/' . $user->profile_image) : null,
                    'active_lead_count' => $activeLeadCount,
                    'match_tier' => $matchTier,
                    'primary_language_id' => $user->primary_language_id,
                    'secondary_language_id' => $user->secondary_language_id,
                    'other_language_id' => $user->other_language_id,
                ];
            });

            // Sort by active lead count (ascending), then by user ID for ties
            $sortedUsers = $usersWithCounts->sortBy([
                ['active_lead_count', 'asc'],
                ['id', 'asc']
            ])->values();

            // Mark the recommended user (lowest count)
            $recommendedUserId = $sortedUsers->first()['id'];
            $finalData = $sortedUsers->map(function ($user) use ($recommendedUserId) {
                $user['is_recommended'] = $user['id'] === $recommendedUserId;
                return $user;
            });

            $language = Language::find($languageId);

            return response()->json([
                'success' => true,
                'data' => $finalData,
                'meta' => [
                    'language' => $language ? [
                        'id' => $language->id,
                        'name' => $language->name,
                        'code' => $language->code,
                    ] : null,
                    'total_eligible' => $finalData->count(),
                    'match_tier' => $matchTier,
                    'match_tier_description' => $this->getMatchTierDescription($matchTier),
                    'recommended_user_id' => $recommendedUserId,
                ],
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch eligible sales users: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Get human-readable description for match tier
     */
    private function getMatchTierDescription($tier)
    {
        $descriptions = [
            'primary' => 'Users with primary language match',
            'secondary' => 'Users with secondary/other language match',
            'no_match' => 'All active sales users (no language match found)',
        ];

        return $descriptions[$tier] ?? 'Unknown';
    }

    /**
     * Reassign lead to another sales user
     * 
     * @param Request $request
     * @param int $id
     * @return \Illuminate\Http\JsonResponse
     */
    public function reassign(Request $request, $id)
    {
        DB::beginTransaction();
        try {
            $user = $request->user();

            // Only allow reassigning leads assigned to the current user
            $lead = Lead::where('id', $id)->where('assigned_to', $user->id)->firstOrFail();

            $validated = $request->validate([
                'to_user_id' => 'required|exists:users,id',
                'reason' => 'required|string|max:500',
            ]);

            $newOwnerId = $validated['to_user_id'];
            $oldOwnerId = $lead->assigned_to;

            // Ensure not reassigning to self
            if ($newOwnerId == $user->id) {
                return response()->json([
                    'success' => false,
                    'message' => 'You cannot reassign a lead to yourself',
                ], 422);
            }

            // Create assignment record
            LeadAssignment::create([
                'lead_id' => $lead->id,
                'assigned_from' => $oldOwnerId,
                'assigned_to' => $newOwnerId,
                'reason' => $validated['reason'],
                'assigned_by' => $user->id,
            ]);

            // Update lead
            $lead->update([
                'assigned_to' => $newOwnerId,
                'reassigned_at' => now(),
                'assigned_at' => now(),
                'created_at' => now(),
            ]);

            DB::commit();

            // Send push notification to the new owner
            $this->fcmService->sendLeadAssignmentNotification($newOwnerId, $lead, 'REASSIGNED');

            // Send WhatsApp automation matching the assignment event
            $this->whatsappAutomationService->sendLeadReassignedNotification($lead);

            return response()->json([
                'success' => true,
                'message' => 'Lead reassigned successfully',
            ]);

        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Lead not found or you are not authorized to reassign it',
            ], 404);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Failed to reassign lead: ' . $e->getMessage(),
            ], 500);
        }
    }


    /**
     * Upload a document/attachment to a lead
     * 
     * @param Request $request
     * @param int $leadId
     * @return \Illuminate\Http\JsonResponse
     */
    public function uploadDocument(Request $request, $leadId = null)
    {
        try {
            $id = $leadId ?? $request->input('lead_id');
            $lead = Lead::findOrFail($id);

            $validated = $request->validate([
                'file' => 'required|file|mimes:jpg,jpeg,png,pdf,doc,docx,xls,xlsx|max:10240', // 10MB max
                'title' => 'required|string|max:255',
                'notes' => 'nullable|string',
            ]);

            $file = $request->file('file');

            // Generate unique filename
            $filename = time() . '_' . uniqid() . '_' . $file->getClientOriginalName();

            // Store file in lead-specific directory
            $filePath = $file->storeAs(
                'lead_attachments/' . $lead->id,
                $filename,
                'public'
            );

            // Determine attachment type based on MIME type
            $mimeType = $file->getMimeType();
            $attachmentType = match (true) {
                str_starts_with($mimeType, 'image/') => 'image',
                in_array($mimeType, [
                    'application/pdf',
                    'application/msword',
                    'application/vnd.openxmlformats-officedocument.wordprocessingml.document'
                ]) => 'document',
                in_array($mimeType, [
                    'application/vnd.ms-excel',
                    'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'
                ]) => 'spreadsheet',
                default => 'other'
            };

            // Create attachment record
            $attachment = $lead->attachments()->create([
                'attachment_type' => $attachmentType,
                'file_name' => $file->getClientOriginalName(),
                'file_path' => $filePath,
                'file_size' => $file->getSize(),
                'mime_type' => $mimeType,
                'title' => $validated['title'],
                'notes' => $validated['notes'] ?? null,
                'uploaded_by' => $request->user()->id,
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Document uploaded successfully',
                'data' => [
                    'id' => $attachment->id,
                    'title' => $attachment->title,
                    'file_name' => $attachment->file_name,
                    'file_url' => $attachment->file_url,
                    'file_size' => $attachment->file_size,
                    'formatted_file_size' => $attachment->formatted_file_size,
                    'mime_type' => $attachment->mime_type,
                    'attachment_type' => $attachment->attachment_type,
                    'uploaded_at' => $attachment->created_at->format('Y-m-d h:i A'),
                ],
            ], 201);

        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Lead not found',
            ], 404);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to upload document: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Update lead notes
     * 
     * @param Request $request
     * @param int $leadId
     * @return \Illuminate\Http\JsonResponse
     */
    public function updateNotes(Request $request, $leadId)
    {
        try {
            $lead = Lead::findOrFail($leadId);

            $validated = $request->validate([
                'notes' => 'required|string',
            ]);

            $oldNotes = $lead->notes;
            $lead->notes = $validated['notes'];
            $lead->save();

            return response()->json([
                'success' => true,
                'message' => 'Lead notes updated successfully',
                'data' => [
                    'lead_id' => $lead->id,
                    'notes' => $lead->notes,
                    'updated_at' => $lead->updated_at->format('Y-m-d h:i A'),
                    'previous_notes' => $oldNotes,
                ],
            ]);

        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Lead not found',
            ], 404);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to update notes: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Get lead timeline (all activities)
     * 
     * @param Request $request
     * @param int $leadId
     * @return \Illuminate\Http\JsonResponse
     */
    public function getTimeline(Request $request, $leadId)
    {
        try {
            $lead = Lead::with([
                'followUps.user',
                'callLogs.user',
                'whatsappMessages.user',
                'attachments.uploadedBy',
                'assignments.assignedBy',
                'assignments.assignedTo',
                'assignments.assignedFrom',
            ])->findOrFail($leadId);

            $timeline = [];

            // Add lead creation event
            $timeline[] = [
                'type' => 'lead_created',
                'title' => 'Lead Created',
                'description' => 'Lead was created in the system',
                'timestamp' => $lead->created_at?->toIso8601String(),
                'timestamp_formatted' => $lead->created_at?->format('Y-m-d h:i A'),
                'user' => $lead->assignedUser ? [
                    'id' => $lead->assignedUser->id,
                    'name' => $lead->assignedUser->name,
                ] : null,
                'metadata' => [
                    'source_platform' => $lead->source_platform,
                    'priority' => $lead->priority,
                ],
            ];

            // Add follow-ups
            foreach ($lead->followUps as $followUp) {
                $timeline[] = [
                    'type' => 'follow_up',
                    'title' => 'Follow-up',
                    'description' => $followUp->notes ?? 'Follow-up scheduled',
                    'timestamp' => $followUp->created_at?->toIso8601String(),
                    'timestamp_formatted' => $followUp->created_at?->format('Y-m-d h:i A'),
                    'user' => $followUp->user ? [
                        'id' => $followUp->user->id,
                        'name' => $followUp->user->name,
                    ] : null,
                    'metadata' => [
                        'follow_up_id' => $followUp->id,
                        'status' => $followUp->status,
                        'scheduled_at' => $followUp->scheduled_at?->format('Y-m-d h:i A'),
                        'follow_up_type' => $followUp->follow_up_type,
                    ],
                ];
            }

            // Add call logs
            foreach ($lead->callLogs as $callLog) {
                $timeline[] = [
                    'type' => 'call',
                    'title' => ucfirst($callLog->call_type) . ' Call',
                    'description' => $callLog->notes ?? 'Call ' . $callLog->status,
                    'timestamp' => $callLog->called_at?->toIso8601String(),
                    'timestamp_formatted' => $callLog->called_at?->format('Y-m-d h:i A'),
                    'user' => $callLog->user ? [
                        'id' => $callLog->user->id,
                        'name' => $callLog->user->name,
                    ] : null,
                    'metadata' => [
                        'call_id' => $callLog->id,
                        'call_type' => $callLog->call_type,
                        'status' => $callLog->status,
                        'duration' => $callLog->duration,
                        'duration_formatted' => $callLog->duration_formatted,
                        'has_recording' => $callLog->recording_url ? true : false,
                    ],
                ];
            }

            // Add WhatsApp messages
            foreach ($lead->whatsappMessages as $message) {
                // Prefer sent_at when set (it's nullable), fall back to created_at
                $msgTimestamp = $message->sent_at ?? $message->created_at;

                $timeline[] = [
                    'type' => 'whatsapp',
                    'title' => ucfirst($message->direction ?? 'outgoing') . ' WhatsApp Message',
                    'description' => $message->message_content,
                    'timestamp' => $msgTimestamp?->toIso8601String(),
                    'timestamp_formatted' => $msgTimestamp?->format('Y-m-d h:i A'),
                    'user' => $message->user ? [
                        'id' => $message->user->id,
                        'name' => $message->user->name,
                    ] : null,
                    'metadata' => [
                        'message_id' => $message->id,
                        'direction' => $message->direction,
                        'status' => $message->status,
                        'has_media' => $message->media_url ? true : false,
                    ],
                ];
            }

            // Add attachments
            foreach ($lead->attachments as $attachment) {
                $timeline[] = [
                    'type' => 'attachment',
                    'title' => 'Document Uploaded',
                    'description' => $attachment->title,
                    'timestamp' => $attachment->created_at?->toIso8601String(),
                    'timestamp_formatted' => $attachment->created_at?->format('Y-m-d h:i A'),
                    'user' => $attachment->uploadedBy ? [
                        'id' => $attachment->uploadedBy->id,
                        'name' => $attachment->uploadedBy->name,
                    ] : null,
                    'metadata' => [
                        'attachment_id' => $attachment->id,
                        'file_name' => $attachment->file_name,
                        'file_url' => $attachment->file_url,
                        'attachment_type' => $attachment->attachment_type,
                        'file_size' => $attachment->formatted_file_size,
                    ],
                ];
            }

            // Add assignments
            foreach ($lead->assignments as $assignment) {
                $timeline[] = [
                    'type' => 'assignment',
                    'title' => 'Lead Assigned',
                    'description' => $assignment->reason ?? 'Lead was assigned to a new user',
                    'timestamp' => $assignment->created_at?->toIso8601String(),
                    'timestamp_formatted' => $assignment->created_at?->format('Y-m-d h:i A'),
                    'user' => $assignment->assignedBy ? [
                        'id' => $assignment->assignedBy->id,
                        'name' => $assignment->assignedBy->name,
                    ] : null,
                    'metadata' => [
                        'assignment_id' => $assignment->id,
                        'assigned_to' => $assignment->assignedTo ? [
                            'id' => $assignment->assignedTo->id,
                            'name' => $assignment->assignedTo->name,
                        ] : null,
                        'assigned_from' => $assignment->assignedFrom ? [
                            'id' => $assignment->assignedFrom->id,
                            'name' => $assignment->assignedFrom->name,
                        ] : null,
                    ],
                ];
            }

            // Sort timeline by timestamp (newest first)
            usort($timeline, function ($a, $b) {
                return strtotime($b['timestamp']) - strtotime($a['timestamp']);
            });

            return response()->json([
                'success' => true,
                'data' => [
                    'lead_id' => $lead->id,
                    'lead_name' => $lead->full_name,
                    'lead_phone' => $lead->phone,
                    'timeline' => $timeline,
                    'total_activities' => count($timeline),
                ],
            ]);

        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Lead not found',
            ], 404);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to retrieve timeline: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Get a specific document/attachment for a lead
     * 
     * @param Request $request
     * @param int $leadId
     * @param int $documentId
     * @return \Illuminate\Http\JsonResponse
     */
    public function getDocument(Request $request, $leadId, $documentId)
    {
        try {
            $lead = Lead::findOrFail($leadId);

            $attachment = $lead->attachments()
                ->with('uploadedBy:id,name')
                ->findOrFail($documentId);

            return response()->json([
                'success' => true,
                'data' => [
                    'id' => $attachment->id,
                    'lead_id' => $attachment->lead_id,
                    'title' => $attachment->title,
                    'notes' => $attachment->notes,
                    'file_name' => $attachment->file_name,
                    'file_url' => $attachment->file_url,
                    'file_path' => $attachment->file_path,
                    'file_size' => $attachment->file_size,
                    'formatted_file_size' => $attachment->formatted_file_size,
                    'mime_type' => $attachment->mime_type,
                    'attachment_type' => $attachment->attachment_type,
                    'uploaded_by' => $attachment->uploadedBy ? [
                        'id' => $attachment->uploadedBy->id,
                        'name' => $attachment->uploadedBy->name,
                    ] : null,
                    'uploaded_at' => $attachment->created_at->format('Y-m-d h:i A'),
                    'updated_at' => $attachment->updated_at->format('Y-m-d h:i A'),
                ],
            ]);

        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Lead or document not found',
            ], 404);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to retrieve document: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Get all documents/attachments for a lead
     * 
     * @param Request $request
     * @param int $leadId
     * @return \Illuminate\Http\JsonResponse
     */
    public function getAllDocuments(Request $request, $leadId)
    {
        try {
            $lead = Lead::findOrFail($leadId);

            $attachments = $lead->attachments()
                ->with('uploadedBy:id,name')
                ->latest()
                ->get();

            $documents = $attachments->map(function ($attachment) {
                return [
                    'id' => $attachment->id,
                    'lead_id' => $attachment->lead_id,
                    'title' => $attachment->title,
                    'notes' => $attachment->notes,
                    'file_name' => $attachment->file_name,
                    'file_url' => $attachment->file_url,
                    'file_size' => $attachment->file_size,
                    'formatted_file_size' => $attachment->formatted_file_size,
                    'mime_type' => $attachment->mime_type,
                    'attachment_type' => $attachment->attachment_type,
                    'uploaded_by' => $attachment->uploadedBy ? [
                        'id' => $attachment->uploadedBy->id,
                        'name' => $attachment->uploadedBy->name,
                    ] : null,
                    'uploaded_at' => $attachment->created_at->format('Y-m-d h:i A'),
                ];
            });

            return response()->json([
                'success' => true,
                'data' => [
                    'lead_id' => $lead->id,
                    'lead_name' => $lead->full_name,
                    'documents' => $documents,
                    'total_documents' => $documents->count(),
                ],
            ]);

        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Lead not found',
            ], 404);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to retrieve documents: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Block a lead (mark as blocked by salesman)
     * 
     * @param Request $request
     * @param int $leadId
     * @return \Illuminate\Http\JsonResponse
     */
    public function blockLead(Request $request, $leadId)
    {
        try {
            $lead = Lead::findOrFail($leadId);
            $user = $request->user();

            // Validate request
            $validated = $request->validate([
                'reason' => 'required|string|max:500',
            ]);

            // Check if already blocked
            if ($lead->is_blocked) {
                return response()->json([
                    'success' => false,
                    'message' => 'Lead is already blocked',
                    'data' => [
                        'lead_id' => $lead->id,
                        'is_blocked' => true,
                        'blocked_at' => $lead->blocked_at?->format('Y-m-d h:i A'),
                    ]
                ], 400);
            }

            // Block the lead
            $lead->is_blocked = true;
            $lead->blocked_at = now();
            $lead->blocked_by = $user->id;
            $lead->block_reason = $validated['reason'];
            $lead->save();

            return response()->json([
                'success' => true,
                'message' => 'Lead blocked successfully',
                'data' => [
                    'lead_id' => $lead->id,
                    'lead_name' => $lead->full_name,
                    'is_blocked' => true,
                    'blocked_at' => $lead->blocked_at->format('Y-m-d h:i A'),
                    'blocked_by' => [
                        'id' => $user->id,
                        'name' => $user->name,
                    ],
                    'block_reason' => $lead->block_reason,
                ],
            ]);

        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Lead not found',
            ], 404);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $e->errors(),
            ], 422);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to block lead: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Unblock a lead (remove block status)
     * 
     * @param Request $request
     * @param int $leadId
     * @return \Illuminate\Http\JsonResponse
     */
    public function unblockLead(Request $request, $leadId)
    {
        try {
            $lead = Lead::findOrFail($leadId);

            // Check if not blocked
            if (!$lead->is_blocked) {
                return response()->json([
                    'success' => false,
                    'message' => 'Lead is not blocked',
                ], 400);
            }

            // Unblock the lead
            $lead->is_blocked = false;
            $lead->blocked_at = null;
            $lead->blocked_by = null;
            $lead->block_reason = null;
            $lead->save();

            return response()->json([
                'success' => true,
                'message' => 'Lead unblocked successfully',
                'data' => [
                    'lead_id' => $lead->id,
                    'lead_name' => $lead->full_name,
                    'is_blocked' => false,
                ],
            ]);

        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Lead not found',
            ], 404);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to unblock lead: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Report a lead (mark as reported by salesman)
     * 
     * @param Request $request
     * @param int $leadId
     * @return \Illuminate\Http\JsonResponse
     */
    public function reportLead(Request $request, $leadId)
    {
        try {
            $lead = Lead::findOrFail($leadId);
            $user = $request->user();

            // Validate request
            $validated = $request->validate([
                'reason' => 'required|string|max:500',
            ]);

            // Check if already reported
            if ($lead->is_reported) {
                return response()->json([
                    'success' => false,
                    'message' => 'Lead is already reported',
                    'data' => [
                        'lead_id' => $lead->id,
                        'is_reported' => true,
                        'reported_at' => $lead->reported_at?->format('Y-m-d h:i A'),
                    ]
                ], 400);
            }

            // Report the lead
            $lead->is_reported = true;
            $lead->reported_at = now();
            $lead->reported_by = $user->id;
            $lead->report_reason = $validated['reason'];
            $lead->save();

            return response()->json([
                'success' => true,
                'message' => 'Lead reported successfully. Admin will review it.',
                'data' => [
                    'lead_id' => $lead->id,
                    'lead_name' => $lead->full_name,
                    'is_reported' => true,
                    'reported_at' => $lead->reported_at->format('Y-m-d h:i A'),
                    'reported_by' => [
                        'id' => $user->id,
                        'name' => $user->name,
                    ],
                    'report_reason' => $lead->report_reason,
                    'report_category' => $lead->report_category,
                ],
            ]);

        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Lead not found',
            ], 404);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $e->errors(),
            ], 422);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to report lead: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Unreport a lead (remove report status)
     * 
     * @param Request $request
     * @param int $leadId
     * @return \Illuminate\Http\JsonResponse
     */
    public function unreportLead(Request $request, $leadId)
    {
        try {
            $lead = Lead::findOrFail($leadId);

            // Check if not reported
            if (!$lead->is_reported) {
                return response()->json([
                    'success' => false,
                    'message' => 'Lead is not reported',
                ], 400);
            }

            // Unreport the lead
            $lead->is_reported = false;
            $lead->reported_at = null;
            $lead->reported_by = null;
            $lead->report_reason = null;
            $lead->save();

            return response()->json([
                'success' => true,
                'message' => 'Lead unreported successfully',
                'data' => [
                    'lead_id' => $lead->id,
                    'lead_name' => $lead->full_name,
                    'is_reported' => false,
                ],
            ]);

        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Lead not found',
            ], 404);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to unreport lead: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Get all blocked leads for the authenticated user
     * 
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function getBlockedLeads(Request $request)
    {
        try {
            $userId = $request->user()->id;

            // Get blocked leads assigned to this user
            $query = Lead::with(['assignedUser:id,name', 'blockedBy:id,name'])
                ->where('assigned_to', $userId)
                ->where('is_blocked', true);

            // Optional: Filter by block date range
            if ($request->has('blocked_from')) {
                $query->where('blocked_at', '>=', $request->blocked_from);
            }
            if ($request->has('blocked_to')) {
                $query->where('blocked_at', '<=', $request->blocked_to);
            }

            // Get paginated results
            $perPage = $request->input('per_page', 25);
            $leads = $query->latest('blocked_at')->paginate($perPage);

            return response()->json([
                'success' => true,
                'data' => LeadResource::collection($leads),
                'meta' => [
                    'current_page' => $leads->currentPage(),
                    'last_page' => $leads->lastPage(),
                    'per_page' => $leads->perPage(),
                    'total' => $leads->total(),
                    'from' => $leads->firstItem(),
                    'to' => $leads->lastItem(),
                    'assigned_to_user_id' => $userId,
                ],
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to retrieve blocked leads: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Get all reported leads for the authenticated user
     * 
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function getReportedLeads(Request $request)
    {
        try {
            $userId = $request->user()->id;

            // Get reported leads assigned to this user
            $query = Lead::with(['assignedUser:id,name', 'reportedBy:id,name'])
                ->where('assigned_to', $userId)
                ->where('is_reported', true);

            // Optional: Filter by report category
            if ($request->has('category')) {
                $query->where('report_category', $request->category);
            }

            // Optional: Filter by report date range
            if ($request->has('reported_from')) {
                $query->where('reported_at', '>=', $request->reported_from);
            }
            if ($request->has('reported_to')) {
                $query->where('reported_at', '<=', $request->reported_to);
            }

            // Get paginated results
            $perPage = $request->input('per_page', 25);
            $leads = $query->latest('reported_at')->paginate($perPage);

            // Group by category for summary
            $allReported = Lead::where('assigned_to', $userId)
                ->where('is_reported', true)
                ->get();

            $summary = [
                'total' => $allReported->count(),
                'by_category' => [
                    'spam' => $allReported->where('report_category', 'spam')->count(),
                    'fake' => $allReported->where('report_category', 'fake')->count(),
                    'duplicate' => $allReported->where('report_category', 'duplicate')->count(),
                    'inappropriate' => $allReported->where('report_category', 'inappropriate')->count(),
                    'other' => $allReported->where('report_category', 'other')->count(),
                ],
            ];

            return response()->json([
                'success' => true,
                'data' => LeadResource::collection($leads),
                'summary' => $summary,
                'meta' => [
                    'current_page' => $leads->currentPage(),
                    'last_page' => $leads->lastPage(),
                    'per_page' => $leads->perPage(),
                    'total' => $leads->total(),
                    'from' => $leads->firstItem(),
                    'to' => $leads->lastItem(),
                    'assigned_to_user_id' => $userId,
                ],
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to retrieve reported leads: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Get call history for the authenticated salesman
     * Returns all calls made by the salesman to their leads
     * 
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function getCallHistory(Request $request, $leadId)
    {
        try {
            $user = $request->user();

            // Get pagination parameters
            $perPage = $request->input('per_page', 20);
            $page = $request->input('page', 1);

            // Get filter parameters
            $startDate = $request->input('start_date');
            $endDate = $request->input('end_date');
            $callType = $request->input('call_type'); // incoming/outgoing
            $status = $request->input('status'); // answered/missed/rejected

            // Build query
            $query = \App\Models\CallLog::with(['lead:id,full_name,phone', 'user:id,name'])
                ->where('user_id', $user->id)
                ->orderBy('called_at', 'desc');

            // Apply filters
            if ($leadId) {
                $query->where('lead_id', $leadId);
            }

            if ($startDate) {
                $query->whereDate('called_at', '>=', $startDate);
            }

            if ($endDate) {
                $query->whereDate('called_at', '<=', $endDate);
            }

            if ($callType) {
                $query->where('call_type', $callType);
            }

            if ($status) {
                $query->where('status', $status);
            }

            // Paginate results
            $callLogs = $query->paginate($perPage, ['*'], 'page', $page);

            // Format response
            $data = $callLogs->map(function ($callLog) {
                return [
                    'id' => $callLog->id,
                    'lead' => [
                        'id' => $callLog->lead->id,
                        'name' => $callLog->lead->full_name,
                        'phone' => $callLog->lead->phone,
                    ],
                    'call_type' => $callLog->call_type,
                    'duration' => $callLog->duration,
                    'status' => $callLog->status,
                    'recording_url' => $callLog->recording_url ? Storage::disk('public')->url($callLog->recording_url) : null,
                    'called_at' => $callLog->called_at->format('Y-m-d h:i A'),
                    'called_end' => $callLog->called_end?->format('Y-m-d h:i A'),
                    'created_at' => $callLog->created_at->format('Y-m-d h:i A'),
                ];
            });

            return response()->json([
                'success' => true,
                'data' => $data,
                'pagination' => [
                    'current_page' => $callLogs->currentPage(),
                    'last_page' => $callLogs->lastPage(),
                    'per_page' => $callLogs->perPage(),
                    'total' => $callLogs->total(),
                    'from' => $callLogs->firstItem(),
                    'to' => $callLogs->lastItem(),
                ],
                'stats' => [
                    'total_calls' => $callLogs->total(),
                    'total_duration' => CallLog::where('user_id', $user->id)
                        ->when($leadId, fn($q) => $q->where('lead_id', $leadId))
                        ->when($startDate, fn($q) => $q->where('called_at', '>=', $startDate))
                        ->when($endDate, fn($q) => $q->where('called_at', '<=', $endDate))
                        ->when($callType, fn($q) => $q->where('call_type', $callType))
                        ->when($status, fn($q) => $q->where('status', $status))
                        ->sum('duration') ?? 0,
                    'answered' => (clone $query)->where('status', 'answered')->count(),
                    'missed' => (clone $query)->where('status', 'missed')->count(),
                    'busy' => (clone $query)->where('status', 'busy')->count(),
                    'failed' => (clone $query)->where('status', 'failed')->count(),
                ],
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to retrieve call history: ' . $e->getMessage(),
            ], 500);
        }
    }



    /**
     * Get list of all active products
     * 
     * @return \Illuminate\Http\JsonResponse
     */
    public function getProducts()
    {
        $products = Product::active()
            ->with([
                'documents' => function ($query) {
                    $query->where('is_active', true);
                }
            ])
            ->get(['id', 'name', 'description', 'display_order']);

        return response()->json([
            'success' => true,
            'data' => $products,
            'meta' => [
                'total' => $products->count(),
            ],
        ]);
    }

    /**
     * Get all active languages
     * 
     * @return \Illuminate\Http\JsonResponse
     */
    public function getLanguages()
    {
        try {
            $languages = Language::orderBy('display_order')
                ->get(['id', 'name', 'code', 'is_active']);

            return response()->json([
                'success' => true,
                'data' => $languages,
                'meta' => [
                    'total' => $languages->count(),
                ],
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch languages: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Mark a lead as proper/improper
     * 
     * @param Request $request
     * @param int $leadId
     * @return \Illuminate\Http\JsonResponse
     */
    public function markProperLead(Request $request, $leadId)
    {
        try {
            $lead = Lead::findOrFail($leadId);

            // Validate request
            $validated = $request->validate([
                'is_proper' => 'required|boolean',
            ]);

            // Update the lead
            $lead->is_proper = $validated['is_proper'];
            $lead->save();

            return response()->json([
                'success' => true,
                'message' => $lead->is_proper ? 'Lead marked as proper' : 'Lead marked as improper',
                'data' => [
                    'lead_id' => $lead->id,
                    'is_proper' => (bool) $lead->is_proper,
                ],
            ]);

        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Lead not found',
            ], 404);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to mark lead: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Sync lead data to customers table when converted
     * 
     * @param Lead $lead
     * @return \App\Models\Customer|null
     */
    private function syncToCustomer($lead)
    {
        try {
            return \App\Models\Customer::updateOrCreate(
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
            \Log::error('Error syncing lead to customer in API: ' . $e->getMessage(), [
                'lead_id' => $lead->id
            ]);
            return null;
        }
    }
}

