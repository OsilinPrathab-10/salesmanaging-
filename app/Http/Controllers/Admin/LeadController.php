<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Lead;
use App\Models\User;
use App\Models\LeadAssignment;
use App\Models\AuditLog;
use App\Models\LeadStatus;
use App\Models\LeadFilter;
use App\Models\Product;
use App\Models\Campaign;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use App\Services\LeadAssignmentService;
use App\Services\FcmService;
use App\Services\WhatsAppAutomationService;
use App\Services\FilterService;

class LeadController extends Controller
{
    protected $assignmentService;
    protected $fcmService;
    protected $whatsappService;
    protected $filterService;

    public function __construct(LeadAssignmentService $assignmentService, FcmService $fcmService, WhatsAppAutomationService $whatsappService, FilterService $filterService)
    {
        $this->assignmentService = $assignmentService;
        $this->fcmService = $fcmService;
        $this->whatsappService = $whatsappService;
        $this->filterService = $filterService;
    }

    /**
     * Display leads listing (AJAX DataTable)
     */
    public function index(Request $request)
    {
        // Only return JSON for actual AJAX requests
        if ($request->ajax() || $request->wantsJson()) {
            $query = Lead::with([
                'assignedUser',
                'product',
                'status',
                'subStatus',
                'firstCallLog',   // first call log (oldest by called_at)
                'latestCallLog',  // latest call log
            ])->withCount([
                'callLogs as incoming_count' => function ($q) {
                    $q->where('call_type', 'incoming');
                },
                'callLogs as outgoing_count' => function ($q) {
                    $q->where('call_type', 'outgoing');
                }
            ]);
            $user = Auth::user();

            // --- RBAC Scoping ---
            // Sales Executives can ONLY see their own assigned leads.
            if ($user->hasRole('Sales Executive')) {
                $query->where('assigned_to', $user->id);
            }

            // Apply saved filters if filter_ids or filter_id is provided
            $hasFilterIds = $request->filled('filter_ids');
            $hasFilterId = $request->filled('filter_id');

            if ($hasFilterIds || $hasFilterId) {
                $filterIds = [];
                if ($hasFilterIds) {
                    $filterIds = is_array($request->filter_ids) ? $request->filter_ids : [$request->filter_ids];
                } else if ($hasFilterId) {
                    $filterIds = is_array($request->filter_id) ? $request->filter_id : [$request->filter_id];
                }

                $savedFilters = LeadFilter::active()->whereIn('id', $filterIds)->get();

                $mergedConditions = [];
                foreach ($savedFilters as $savedFilter) {
                    $conditions = $savedFilter->filter_conditions;
                    if (!is_array($conditions))
                        continue;

                    foreach ($conditions as $key => $value) {
                        if (is_array($value)) {
                            // Merge array conditions like status, priority, etc.
                            $mergedConditions[$key] = array_unique(array_merge($mergedConditions[$key] ?? [], $value));
                        } else if ($value === true) {
                            $mergedConditions[$key] = true;
                        } else {
                            $mergedConditions[$key] = $value;
                        }
                    }
                }

                if (!empty($mergedConditions)) {
                    $this->filterService->applyConditions($query, $mergedConditions, $user);
                }
            }

            // Apply manual inline filters (these can stack on top of saved filters)
            if ($request->filled('stage')) {
                $stages = is_array($request->stage) ? $request->stage : [$request->stage];
                $query->where(function ($q) use ($stages) {
                    $q->whereIn('lead_status_id', $stages)
                      ->orWhereIn('sub_status_id', $stages);
                });
            }

            if ($request->filled('source')) {
                $sources = is_array($request->source) ? $request->source : [$request->source];
                $query->whereIn('source_platform', $sources);
            }

            if ($request->filled('assigned_to')) {
                $assignedTo = is_array($request->assigned_to) ? $request->assigned_to : [$request->assigned_to];
                $query->whereIn('assigned_to', $assignedTo);
            }

            if ($request->filled('product_id')) {
                $productsSelected = is_array($request->product_id) ? $request->product_id : [$request->product_id];
                
                $hasNullFilter = in_array('null', $productsSelected, true);
                $actualProductIds = array_filter($productsSelected, function($val) {
                    return $val !== 'null' && !empty($val);
                });

                if ($hasNullFilter && !empty($actualProductIds)) {
                    $query->where(function($q) use ($actualProductIds) {
                        $q->whereIn('product_id', $actualProductIds)
                          ->orWhereNull('product_id');
                    });
                } elseif ($hasNullFilter) {
                    $query->whereNull('product_id');
                } else {
                    $query->whereIn('product_id', $actualProductIds);
                }
            }

            if ($request->filled('date_from')) {
                $query->whereDate('created_at', '>=', $request->date_from);
            }

            if ($request->filled('date_to')) {
                $query->whereDate('created_at', '<=', $request->date_to);
            }

            if ($request->filled('search')) {
                $search = $request->search;
                $query->where(function ($q) use ($search) {
                    $q->where('full_name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%");
                });
            }

            $leads = $query->latest()->paginate($request->get('per_page', 25));

            return response()->json([
                'success' => true,
                'permissions' => [
                    'can_create' => $user->can('leads.create'),
                    'can_edit' => $user->can('leads.edit'),
                    'can_delete' => $user->can('leads.delete'),
                ],
                'data' => $leads->map(function ($lead) {
                    return [
                        'id' => $lead->id,
                        'full_name' => $lead->full_name,
                        'phone' => $lead->phone,
                        'is_blocked' => (bool)$lead->is_blocked,
                        'is_reported' => (bool)$lead->is_reported,
                        'is_proper' => (bool)$lead->is_proper,
                        'source_platform' => ucfirst($lead->source_platform),
                        'product_name' => $lead->product?->name ?? 'N/A',
                        'lead_status_id' => $lead->lead_status_id,
                        'lead_stage' => $lead->status?->name ?? 'Unknown',
                        'sub_status_id' => $lead->sub_status_id,
                        'sub_status' => $lead->subStatus?->name ?? null,
                        'assigned_to' => $lead->assignedUser?->name ?? 'Unassigned',
                        'assigned_to_id' => $lead->assigned_to,
                        'created_at' => $lead->created_at->format('Y-m-d H:i'),
                        'days_old' => $lead->days_since_creation,
                        'incoming_count' => $lead->incoming_count,
                        'outgoing_count' => $lead->outgoing_count,
                        'first_call_time' => $lead->firstCallLog?->called_at?->format('Y-m-d H:i') ?? null,
                        'first_call_diff' => (function () use ($lead) {
                            $firstCall = $lead->firstCallLog;
                            if (!$firstCall || !$firstCall->called_at) return null;
                            $diffSeconds = $lead->created_at->diffInSeconds($firstCall->called_at);
                            $h = floor($diffSeconds / 3600);
                            $m = floor(($diffSeconds % 3600) / 60);
                            $s = $diffSeconds % 60;
                            if ($h > 0) return "{$h}h {$m}m";
                            if ($m > 0) return "{$m}m {$s}s";
                            return "{$s}s";
                        })(),
                        'last_call_at' => $lead->latestCallLog?->called_at?->format('Y-m-d H:i') ?? null,
                        'last_call_note' => $lead->latestCallLog?->notes ?? null,
                        'reentry_count' => $lead->reentry_count ?? 0,
                    ];
                }),
                'pagination' => [
                    'total' => $leads->total(),
                    'per_page' => $leads->perPage(),
                    'current_page' => $leads->currentPage(),
                    'last_page' => $leads->lastPage(),
                ],
                'active_filter_id' => $request->filter_id ?? null,
            ]);
        }

        $statuses = LeadStatus::onlyParents()->active()->ordered()->with(['children' => function ($q) {
            $q->active()->ordered();
        }])->get();
        // Load available saved filters for the current user (global + personal)
        $savedFilters = LeadFilter::active()
            ->availableFor(Auth::id())
            ->orderBy('is_global', 'desc')   // global filters first
            ->orderByDesc('created_at')       // latest created first within each group
            ->get();

        $products = Product::orderBy('name')->get();
        return view('admin.leads.index', compact('statuses', 'savedFilters', 'products'));
    }

    /**
     * Show create form in modal (AJAX)
     */
    public function create()
    {
        abort_if(!auth()->user()->can('leads.create'), 403, 'You do not have permission to create leads.');

        $user = auth()->user();
        if ($user->hasRole('Sales Executive')) {
            $users = User::where('id', $user->id)->get(['id', 'name']);
        } else {
            $users = User::role(['Sales Executive', 'Manager'])
                ->where('is_active', true)
                ->get(['id', 'name']);
        }

        $statuses = LeadStatus::onlyParents()->active()->ordered()->with(['children' => function ($q) {
            $q->active()->ordered();
        }])->get();
        $products = Product::active()->orderBy('name')->get(['id', 'name']);
        $campaigns = Campaign::active()->orderBy('name')->get(['id', 'name']);
        $states = \App\Models\State::orderBy('name')->get(['id', 'name']);

        return response()->json([
            'success' => true,
            'html' => view('admin.leads.partials.create-form', compact('users', 'statuses', 'products', 'campaigns', 'states'))->render()
        ]);
    }

    /**
     * Store new lead (AJAX)
     */
    public function store(Request $request)
    {
        abort_if(!auth()->user()->can('leads.create'), 403, 'You do not have permission to create leads.');

        $validated = $request->validate([
            'full_name' => 'required|string|max:255',
            'phone' => 'required|string|max:20',
            'email' => 'nullable|email|max:255',
            'source_platform' => 'required|in:facebook,instagram,google,whatsapp,landing_page,manual,website,referral,other',
            'campaign_id' => 'nullable|exists:campaigns,id',
            'campaign_name' => 'nullable|string|max:255',
            'lead_status_id' => 'required|exists:lead_statuses,id',
            'priority' => 'required|in:low,medium,high',
            'assigned_to' => 'nullable|exists:users,id',
            'location' => 'nullable|string|max:255',
            'city_id' => 'nullable|exists:cities,id',
            'state_id' => 'nullable|exists:states,id',
            'city' => 'nullable|string|max:255',
            'state' => 'nullable|string|max:255',
            'country' => 'nullable|string|max:255',
            'product_id' => 'nullable|exists:products,id',
            'interested_product' => 'nullable|string|max:255',
            'notes' => 'nullable|string',
            'description' => 'nullable|string',
        ]);

        // Auto-fill names from IDs if not provided
        if (isset($validated['product_id']) && empty($validated['interested_product'])) {
            $validated['interested_product'] = Product::find($validated['product_id'])?->name;
        }
        if (isset($validated['campaign_id']) && empty($validated['campaign_name'])) {
            $campaign = Campaign::find($validated['campaign_id']);
            if ($campaign) {
                $validated['campaign_name'] = $campaign->name;
                // Auto-fill product_id if not provided
                if (empty($validated['product_id']) && $campaign->product_id) {
                    $validated['product_id'] = $campaign->product_id;
                    $validated['interested_product'] = $campaign->product?->name;
                }
            }
        }

        // Auto-fill City/State names from IDs
        if (isset($validated['state_id'])) {
            $validated['state'] = \App\Models\State::find($validated['state_id'])?->name;
        }
        if (isset($validated['city_id'])) {
            $validated['city'] = \App\Models\City::find($validated['city_id'])?->name;
        }
        $validated['country'] = 'India';

        // Clean phone number: remove non-numeric and keep only last 10 digits
        $rawPhone = $validated['phone'];
        $cleanPhone = preg_replace('/[^0-9]/', '', $rawPhone);
        $phone = substr($cleanPhone, -10);

        if (empty($phone) || strlen($phone) < 10) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid phone number format. Please provide a 10-digit number.'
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
                    'message' => 'A lead with this phone number already exists: ' . $existingLead->full_name
                ], 422);
            }
        }

        $validated['ip_address'] = $request->ip();

        if (isset($validated['assigned_to'])) {
            $validated['assigned_at'] = now();
            $validated['reassigned_at'] = now();
        }

        if (isset($validated['lead_status_id'])) {
            $selectedStatus = LeadStatus::find($validated['lead_status_id']);
            if ($selectedStatus) {
                if ($selectedStatus->parent_id) {
                    $validated['sub_status_id'] = $selectedStatus->id;
                    $validated['lead_status_id'] = $selectedStatus->parent_id;
                } else {
                    $validated['sub_status_id'] = null;
                }
            }
        }

        $lead = Lead::create($validated);

        // Log activity
        AuditLog::create([
            'user_id' => Auth::id(),
            'action' => 'created_lead',
            'model_type' => Lead::class,
            'model_id' => $lead->id,
            'new_values' => $validated,
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'created_at' => now(),
        ]);

        // Notify assigned user
        if ($lead->assigned_to) {
            $this->fcmService->sendLeadAssignmentNotification($lead->assigned_to, $lead);

            // Trigger WhatsApp automation for assignment if active
            $this->whatsappService->sendLeadAssignedNotification($lead);
        } else {
            // Trigger WhatsApp welcome message for new lead
            $this->whatsappService->sendWelcomeMessage($lead);
        }

        // If status is converted, send congratulations
        $convertedStatus = LeadStatus::where('slug', 'converted')->first();
        if ($convertedStatus && $lead->lead_status_id == $convertedStatus->id) {
            $this->whatsappService->sendConversionCongratulations($lead);
        }

        return response()->json([
            'success' => true,
            'message' => 'Lead created successfully!',
            'data' => $lead
        ]);
    }

    /**
     * Show edit form in modal (AJAX)
     */
    public function edit($id)
    {
        abort_if(!auth()->user()->can('leads.edit'), 403, 'You do not have permission to edit leads.');

        $lead = Lead::findOrFail($id);
        $user = auth()->user();
        if ($user->hasRole('Sales Executive')) {
            $users = User::where('id', $user->id)->get(['id', 'name']);
        } else {
            $users = User::role(['Sales Executive', 'Manager'])
                ->where('is_active', true)
                ->get(['id', 'name']);
        }

        if ($lead->assigned_to && !$users->contains('id', $lead->assigned_to)) {
            $assignee = $lead->assignedUser;
            if ($assignee) {
                $users->push($assignee);
            }
        }

        $statuses = LeadStatus::onlyParents()->active()->ordered()->with(['children' => function ($q) {
            $q->active()->ordered();
        }])->get();
        $products = Product::active()->orderBy('name')->get(['id', 'name']);
        $campaigns = Campaign::active()->orderBy('name')->get(['id', 'name']);
        $states = \App\Models\State::orderBy('name')->get(['id', 'name']);
        $lead->load('status.parent');

        return response()->json([
            'success' => true,
            'html' => view('admin.leads.partials.edit-form', compact('lead', 'users', 'statuses', 'products', 'campaigns', 'states'))->render()
        ]);
    }

    /**
     * Update lead (AJAX)
     */
    public function update(Request $request, $id)
    {
        abort_if(!auth()->user()->can('leads.edit'), 403, 'You do not have permission to edit leads.');

        $lead = Lead::findOrFail($id);
        $oldValues = $lead->toArray();

        $validated = $request->validate([
            'full_name' => 'required|string|max:255',
            'phone' => 'required|string|max:20',
            'email' => 'nullable|email|max:255',
            'source_platform' => 'required|in:facebook,instagram,google,whatsapp,landing_page,manual,website,referral,other',
            'campaign_id' => 'nullable|exists:campaigns,id',
            'campaign_name' => 'nullable|string|max:255',
            'lead_status_id' => 'required|exists:lead_statuses,id',
            'priority' => 'required|in:low,medium,high',
            'assigned_to' => 'nullable|exists:users,id',
            'location' => 'nullable|string|max:255',
            'city_id' => 'nullable|exists:cities,id',
            'state_id' => 'nullable|exists:states,id',
            'city' => 'nullable|string|max:255',
            'state' => 'nullable|string|max:255',
            'country' => 'nullable|string|max:255',
            'product_id' => 'nullable|exists:products,id',
            'interested_product' => 'nullable|string|max:255',
            'notes' => 'nullable|string',
            'description' => 'nullable|string',
        ]);



        // Auto-fill names from IDs if not provided
        if (isset($validated['product_id']) && empty($validated['interested_product'])) {
            $validated['interested_product'] = Product::find($validated['product_id'])?->name;
        }
        if (isset($validated['campaign_id']) && empty($validated['campaign_name'])) {
            $validated['campaign_name'] = Campaign::find($validated['campaign_id'])?->name;
        }

        // Auto-fill City/State names from IDs
        if (isset($validated['state_id'])) {
            $validated['state'] = \App\Models\State::find($validated['state_id'])?->name;
        }
        if (isset($validated['city_id'])) {
            $validated['city'] = \App\Models\City::find($validated['city_id'])?->name;
        }
        $validated['country'] = 'India';

        // Clean phone number: remove non-numeric and keep only last 10 digits
        $rawPhone = $validated['phone'];
        $cleanPhone = preg_replace('/[^0-9]/', '', $rawPhone);
        $phone = substr($cleanPhone, -10);

        if (empty($phone) || strlen($phone) < 10) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid phone number format. Please provide a 10-digit number.'
            ], 422);
        }

        $validated['phone'] = $phone;

        // Update assignment timestamps if changed
        if (isset($validated['assigned_to']) && $validated['assigned_to'] != $lead->assigned_to) {
            $validated['reassigned_at'] = now();
            if (empty($lead->assigned_at)) {
                $validated['assigned_at'] = now();
            }
        }

        // Check for duplicate phone (excluding current lead)
        $existingLead = Lead::where('phone', $phone)->where('id', '!=', $id)->first();
        if ($existingLead) {
            return response()->json([
                'success' => false,
                'message' => 'Another lead already exists with this phone number: ' . $existingLead->full_name
            ], 422);
        }

        if (isset($validated['lead_status_id'])) {
            $selectedStatus = LeadStatus::find($validated['lead_status_id']);
            if ($selectedStatus) {
                if ($selectedStatus->parent_id) {
                    $validated['sub_status_id'] = $selectedStatus->id;
                    $validated['lead_status_id'] = $selectedStatus->parent_id;
                } else {
                    $validated['sub_status_id'] = null;
                }
            }
        }

        $lead->update($validated);

        // If assignment changed, notify and log
        if (isset($validated['assigned_to']) && $validated['assigned_to'] != $oldValues['assigned_to']) {
            // Create assignment record
            \App\Models\LeadAssignment::create([
                'lead_id' => $lead->id,
                'assigned_from' => $oldValues['assigned_to'],
                'assigned_to' => $validated['assigned_to'],
                'reason' => 'Manually reassigned during lead update',
                'assigned_by' => Auth::id(),
            ]);

            // Notify newly assigned user
            if ($lead->assigned_to) {
                $this->fcmService->sendLeadAssignmentNotification($lead->assigned_to, $lead, 'REASSIGNED');
                $this->whatsappService->sendLeadReassignedNotification($lead);
            }
            // Notify the PREVIOUS owner that the lead was taken away
            if ($oldValues['assigned_to'] && $oldValues['assigned_to'] != $lead->assigned_to) {
                $toUser = \App\Models\User::find($lead->assigned_to);
                $this->fcmService->sendLeadRemovedNotification(
                    $oldValues['assigned_to'],
                    $lead,
                    $toUser->name ?? 'another user'
                );
            }
        }

        // Trigger WhatsApp automations if status changed
        if (isset($validated['lead_status_id']) && $validated['lead_status_id'] != $oldValues['lead_status_id']) {
            $convertedStatus = LeadStatus::where('slug', 'converted')->first();
            $isConverted = $convertedStatus && $validated['lead_status_id'] == $convertedStatus->id;

            if ($isConverted) { // Changed to Converted
                $this->whatsappService->sendConversionCongratulations($lead);
            } else { // Changed away from Converted or just a normal status change
                $this->whatsappService->sendStatusChangeNotification($lead, $oldValues['lead_status_id'], $validated['lead_status_id']);
            }
        }

        // Log activity
        AuditLog::create([
            'user_id' => Auth::id(),
            'action' => 'updated_lead',
            'model_type' => Lead::class,
            'model_id' => $lead->id,
            'old_values' => $oldValues,
            'new_values' => $validated,
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'created_at' => now(),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Lead updated successfully!',
            'data' => $lead
        ]);
    }

    /**
     * Delete lead (AJAX)
     */
    public function destroy($id)
    {
        $lead = Lead::findOrFail($id);

        // Log activity before deletion
        AuditLog::create([
            'user_id' => Auth::id(),
            'action' => 'deleted_lead',
            'model_type' => Lead::class,
            'model_id' => $lead->id,
            'old_values' => $lead->toArray(),
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
            'created_at' => now(),
        ]);

        $lead->delete();

        return response()->json([
            'success' => true,
            'message' => 'Lead deleted successfully!'
        ]);
    }

    /**
     * Reassign lead to another user (AJAX)
     */
    public function reassign(Request $request, $id)
    {
        $validated = $request->validate([
            'to_user_id' => 'required|exists:users,id',
            'reason' => 'nullable|string|max:500',
        ]);

        $lead = Lead::findOrFail($id);
        $fromUserId = $lead->assigned_to;

        // Create assignment record with correct column names
        LeadAssignment::create([
            'lead_id' => $lead->id,
            'assigned_from' => $fromUserId,
            'assigned_to' => $validated['to_user_id'],
            'reason' => $validated['reason'] ?? null,
            'assigned_by' => Auth::id(),
        ]);

        // Update lead
        $lead->update(['assigned_to' => $validated['to_user_id']]);

        // Log activity
        \Illuminate\Support\Facades\Log::info('Reassign Debug', [
            'lead_id' => $lead->id,
            'from_user_id' => $fromUserId,
            'to_user_id' => $validated['to_user_id'],
            'auth_id' => Auth::id()
        ]);

        AuditLog::create([
            'user_id' => Auth::id(),
            'action' => 'reassigned_lead',
            'model_type' => Lead::class,
            'model_id' => $lead->id,
            'old_values' => ['assigned_to' => $fromUserId],
            'new_values' => ['assigned_to' => $validated['to_user_id'], 'reason' => $validated['reason']],
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'created_at' => now(),
        ]);

        // Notify newly assigned user
        $this->fcmService->sendLeadAssignmentNotification($validated['to_user_id'], $lead, 'REASSIGNED');
        $this->whatsappService->sendLeadReassignedNotification($lead);

        // Notify the PREVIOUS owner that the lead was taken away
        if ($fromUserId && $fromUserId != $validated['to_user_id']) {
            $toUser = User::find($validated['to_user_id']);
            $this->fcmService->sendLeadRemovedNotification(
                (int)$fromUserId,
                $lead,
                $toUser->name ?? 'another user'
            );
        }

        return response()->json([
            'success' => true,
            'message' => 'Lead reassigned successfully!'
        ]);
    }

    /**
     * Bulk reassign leads to another user (AJAX)
     */
    public function bulkReassign(Request $request)
    {
        set_time_limit(300);
        $validated = $request->validate([
            'lead_ids' => 'required|array|min:1',
            'lead_ids.*' => 'exists:leads,id',
            'to_user_id' => 'required|exists:users,id',
            'reason' => 'nullable|string|max:500',
        ]);

        try {
            DB::beginTransaction();

            $successCount = 0;
            $failedCount = 0;
            $errors = [];

            foreach ($validated['lead_ids'] as $leadId) {
                try {
                    $lead = Lead::findOrFail($leadId);
                    $fromUserId = $lead->assigned_to;

                    // Create assignment record
                    LeadAssignment::create([
                        'lead_id' => $lead->id,
                        'assigned_from' => $fromUserId,
                        'assigned_to' => $validated['to_user_id'],
                        'reason' => $validated['reason'] ?? 'Bulk reassignment',
                        'assigned_by' => Auth::id(),
                    ]);

                    // Update lead
                    $lead->update([
                        'assigned_to' => $validated['to_user_id'],
                        'reassigned_at' => now(),
                    ]);

                    // Log activity
                    AuditLog::create([
                        'user_id' => Auth::id(),
                        'action' => 'bulk_reassigned_lead',
                        'model_type' => Lead::class,
                        'model_id' => $lead->id,
                        'old_values' => ['assigned_to' => $fromUserId],
                        'new_values' => ['assigned_to' => $validated['to_user_id'], 'reason' => $validated['reason']],
                        'ip_address' => $request->ip(),
                        'user_agent' => $request->userAgent(),
                        'created_at' => now(),
                    ]);

                    $successCount++;

                    // Trigger WhatsApp automation
                    $this->whatsappService->sendLeadReassignedNotification($lead);

                    // Notify the PREVIOUS owner that this specific lead was taken away
                    if ($fromUserId && $fromUserId != $validated['to_user_id']) {
                        $toUser = User::find($validated['to_user_id']);
                        $this->fcmService->sendLeadRemovedNotification(
                            $fromUserId,
                            $lead,
                            $toUser->name ?? 'another user'
                        );
                    }
                } catch (\Exception $e) {
                    $failedCount++;
                    $errors[] = "Lead ID {$leadId}: " . $e->getMessage();
                }
            }

            // Notify newly assigned user once with count
            if ($successCount > 0) {
                $user = User::find($validated['to_user_id']);
                // Send notification if method exists
                if (method_exists($this->fcmService, 'sendBulkLeadAssignmentNotification')) {
                    $this->fcmService->sendBulkLeadAssignmentNotification($validated['to_user_id'], $successCount);
                } else {
                    // Fallback: send individual notification for first lead
                    $firstLead = Lead::find($validated['lead_ids'][0]);
                    if ($firstLead) {
                        $this->fcmService->sendLeadAssignmentNotification($validated['to_user_id'], $firstLead, 'REASSIGNED');
                    }
                }
            }

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => "Successfully reassigned {$successCount} lead(s)!" . ($failedCount > 0 ? " {$failedCount} failed." : ''),
                'stats' => [
                    'success' => $successCount,
                    'failed' => $failedCount,
                ],
                'errors' => $errors
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Error performing bulk reassignment: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Bulk delete leads (AJAX)
     */
    public function bulkDelete(Request $request)
    {
        set_time_limit(300);
        $validated = $request->validate([
            'lead_ids' => 'required|array|min:1',
            'lead_ids.*' => 'exists:leads,id',
        ]);

        try {
            DB::beginTransaction();

            $leads = Lead::whereIn('id', $validated['lead_ids'])->get();
            $successCount = 0;

            foreach ($leads as $lead) {
                // Log activity before deletion
                AuditLog::create([
                    'user_id' => Auth::id(),
                    'action' => 'bulk_deleted_lead',
                    'model_type' => Lead::class,
                    'model_id' => $lead->id,
                    'old_values' => $lead->toArray(),
                    'ip_address' => $request->ip(),
                    'user_agent' => $request->userAgent(),
                    'created_at' => now(),
                ]);

                $lead->delete();
                $successCount++;
            }

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => "Successfully deleted {$successCount} lead(s)!"
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Error performing bulk deletion: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Bulk assign product to leads (AJAX)
     */
    public function bulkAssignProduct(Request $request)
    {
        set_time_limit(300);
        $validated = $request->validate([
            'lead_ids' => 'required|array|min:1',
            'lead_ids.*' => 'exists:leads,id',
            'product_id' => 'required|exists:products,id',
        ]);

        try {
            DB::beginTransaction();

            $product = Product::find($validated['product_id']);
            $successCount = 0;

            foreach ($validated['lead_ids'] as $leadId) {
                $lead = Lead::findOrFail($leadId);
                $oldProductId = $lead->product_id;

                $lead->update([
                    'product_id' => $product->id,
                    'interested_product' => $product->name,
                ]);

                // Log activity
                AuditLog::create([
                    'user_id' => Auth::id(),
                    'action' => 'bulk_product_assign_lead',
                    'model_type' => Lead::class,
                    'model_id' => $lead->id,
                    'old_values' => ['product_id' => $oldProductId],
                    'new_values' => ['product_id' => $product->id, 'interested_product' => $product->name],
                    'ip_address' => $request->ip(),
                    'user_agent' => $request->userAgent(),
                    'created_at' => now(),
                ]);

                $successCount++;
            }

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => "Successfully assigned {$product->name} to {$successCount} lead(s)!"
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Error performing bulk product assignment: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get overdue leads
     */
    public function overdueLeads(Request $request)
    {
        // Only return JSON for actual AJAX requests
        if ($request->ajax() || $request->wantsJson()) {
            $slaHours = $request->get('sla_hours', 48);
            $userId = $request->get('user_id');
            $overdueDuration = $request->get('overdue_duration');

            $query = Lead::overdue($slaHours)->with(['assignedUser', 'product', 'status', 'subStatus']);

            if (!empty($userId)) {
                $query->where('assigned_to', $userId);
            }

            if (!empty($overdueDuration)) {
                $targetDate = now()->subDays((int)$overdueDuration);
                $query->where(function($q) use ($targetDate) {
                    $q->where('assigned_at', '<=', $targetDate)
                      ->orWhere(function($sq) use ($targetDate) {
                          $sq->whereNull('assigned_at')
                             ->where('created_at', '<=', $targetDate);
                      });
                });
            }

            $leads = $query->latest()->paginate($request->get('per_page', 25));

            return response()->json([
                'success' => true,
                'permissions' => [
                    'can_create' => auth()->user()->can('leads.create'),
                    'can_edit' => auth()->user()->can('leads.edit'),
                    'can_delete' => auth()->user()->can('leads.delete'),
                ],
                'data' => $leads->map(function ($lead) {
                    return [
                        'id' => $lead->id,
                        'full_name' => $lead->full_name,
                        'phone' => $lead->phone,
                        'source_platform' => ucfirst($lead->source_platform),
                        'product_name' => $lead->product?->name ?? 'N/A',
                        'lead_status_id' => $lead->lead_status_id,
                        'lead_stage' => $lead->status?->name ?? 'Unknown',
                        'sub_status_id' => $lead->sub_status_id,
                        'sub_status' => $lead->subStatus?->name ?? null,
                        'priority' => $lead->priority,
                        'assigned_to' => $lead->assignedUser?->name ?? 'Unassigned',
                        'assigned_to_id' => $lead->assigned_to,
                        'created_at' => $lead->created_at->format('Y-m-d H:i'),
                        'days_old' => $lead->days_since_creation,
                    ];
                }),
                'pagination' => [
                    'total' => $leads->total(),
                    'per_page' => $leads->perPage(),
                    'current_page' => $leads->currentPage(),
                    'last_page' => $leads->lastPage(),
                ]
            ]);
        }

        $statuses = LeadStatus::onlyParents()->active()->ordered()->with(['children' => function ($q) {
            $q->active()->ordered();
        }])->get();
        $users = \App\Models\User::where('is_active', true)->orderBy('name')->get();
        return view('admin.leads.overdue', compact('statuses', 'users'));
    }

    /**
     * Get unattended leads
     */
    public function unattendedLeads(Request $request)
    {
        // Only return JSON for actual AJAX requests
        if ($request->ajax() || $request->wantsJson()) {
            $leads = Lead::unattended()
                ->with(['assignedUser', 'product', 'status', 'subStatus'])
                ->latest()
                ->paginate($request->get('per_page', 25));

            return response()->json([
                'success' => true,
                'permissions' => [
                    'can_create' => auth()->user()->can('leads.create'),
                    'can_edit' => auth()->user()->can('leads.edit'),
                    'can_delete' => auth()->user()->can('leads.delete'),
                ],
                'data' => $leads->map(function ($lead) {
                    return [
                        'id' => $lead->id,
                        'full_name' => $lead->full_name,
                        'phone' => $lead->phone,
                        'source_platform' => ucfirst($lead->source_platform),
                        'product_name' => $lead->product?->name ?? 'N/A',
                        'lead_status_id' => $lead->lead_status_id,
                        'lead_stage' => $lead->status?->name ?? 'Unknown',
                        'sub_status_id' => $lead->sub_status_id,
                        'sub_status' => $lead->subStatus?->name ?? null,
                        'priority' => $lead->priority,
                        'assigned_to' => $lead->assignedUser?->name ?? 'Unassigned',
                        'assigned_to_id' => $lead->assigned_to,
                        'created_at' => $lead->created_at->format('Y-m-d H:i'),
                        'days_old' => $lead->days_since_creation,
                    ];
                }),
                'pagination' => [
                    'total' => $leads->total(),
                    'per_page' => $leads->perPage(),
                    'current_page' => $leads->currentPage(),
                    'last_page' => $leads->lastPage(),
                ]
            ]);
        }

        $statuses = LeadStatus::onlyParents()->active()->ordered()->with(['children' => function ($q) {
            $q->active()->ordered();
        }])->get();
        return view('admin.leads.unattended', compact('statuses'));
    }

    /**
     * Get lead details (Full Page View or AJAX Modal)
     */
    public function show(Request $request, $id)
    {
        $lead = Lead::with([
            'assignedUser',
            'status',
            'subStatus',
            'product',
            'followUps' => function ($q) {
                $q->latest()->limit(50)->with('user');
            },
            'callLogs' => function ($q) {
                $q->latest('called_at')->limit(50)->with('user');
            },
            'whatsappMessages' => function ($q) {
                $q->latest()->limit(50)->with('user');
            },
            'assignments' => function ($q) {
                $q->latest()->limit(50)->with(['fromUser', 'toUser', 'assignedByUser']);
            },
            'attachments' => function ($q) {
                $q->latest()->limit(50)->with('uploadedBy');
            }
        ])
        ->withCount(['followUps', 'callLogs', 'whatsappMessages', 'assignments', 'attachments'])
        ->findOrFail($id);

        // If AJAX request, return modal view or partial content
        if ($request->ajax() || $request->wantsJson()) {
            if ($request->has('ajax_view')) {
                return response()->json([
                    'success' => true,
                    'html' => view('admin.leads.partials.full-details', compact('lead'))->render()
                ]);
            }
            return response()->json([
                'success' => true,
                'html' => view('admin.leads.partials.view-modal', compact('lead'))->render()
            ]);
        }

        // Otherwise return full page view
        return view('admin.leads.show', compact('lead'));
    }

    /**
     * Show import form
     */
    public function showImportForm()
    {
        $users = User::role(['Sales Executive', 'Manager'])
            ->where('is_active', true)
            ->get(['id', 'name']);

        return response()->json([
            'success' => true,
            'html' => view('admin.leads.partials.import-modal', compact('users'))->render()
        ]);
    }

    /**
     * Import leads from Excel file
     */
    public function import(Request $request)
    {
        // Increase execution time and memory for bulk imports
        set_time_limit(300); // 5 minutes
        ini_set('max_execution_time', 300);
        ini_set('memory_limit', '512M');

        $request->validate([
            'file' => 'required|file|mimes:xlsx,xls,csv|max:5120', // 5MB max
        ]);

        try {
            $file = $request->file('file');
            $successCount = 0;
            $failureCount = 0;
            $errors = [];

            // Import using Fast Excel
            $collection = (new \Rap2hpoutre\FastExcel\FastExcel)->import($file->getRealPath());

            $processedPhones = [];
            
            DB::beginTransaction();

            foreach ($collection as $index => $row) {
                $rowNumber = $index + 2; // +2 because index starts at 0 and row 1 is header

                try {
                    // Convert to array if it's an object
                    $rowData = is_array($row) ? $row : (array) $row;

                    // Skip empty rows
                    if (empty($rowData['full_name']) && empty($rowData['phone'])) {
                        continue;
                    }

                    // Validate required fields
                    if (empty($rowData['full_name'])) {
                        $errors[] = "Row {$rowNumber}: Full name is required";
                        $failureCount++;
                        continue;
                    }

                    // Clean phone number: remove non-numeric and keep only last 10 digits
                    $rawPhone = $rowData['phone'];
                    $cleanPhone = preg_replace('/[^0-9]/', '', $rawPhone);
                    $phone = substr($cleanPhone, -10);

                    if (empty($phone) || strlen($phone) < 10) {
                        $errors[] = "Row {$rowNumber}: Invalid phone number format ({$rawPhone})";
                        $failureCount++;
                        continue;
                    }

                    // Check if phone was already processed in this request
                    if (in_array($phone, $processedPhones)) {
                        $errors[] = "Row {$rowNumber}: Duplicate phone number {$phone} found in the same file (Skipped)";
                        $failureCount++;
                        continue;
                    }
                    $processedPhones[] = $phone;

                    // Check for duplicate phone in database (including deleted ones)
                    $existingLead = Lead::withTrashed()->where('phone', $phone)->first();
                    if ($existingLead) {
                        if ($existingLead->trashed()) {
                            // If the existing lead is soft-deleted, force delete it to allow creating a new one
                            $existingLead->forceDelete();
                        } else {
                            $errors[] = "Row {$rowNumber}: Lead already exists with phone {$phone} in database (Skipped)";
                            $failureCount++;
                            continue;
                        }
                    }

                    // Resolve status ID from lead_stage name
                    $defaultStatus = LeadStatus::where('slug', 'new')->first();
                    $statusId = $defaultStatus ? $defaultStatus->id : 1;

                    if (isset($rowData['lead_stage'])) {
                        $stage = strtolower($rowData['lead_stage']);
                        $statusMap = [
                            'new' => 'new',
                            'contacted' => 'follow-up',
                            'qualified' => 'interested',
                            'converted' => 'converted',
                            'lost' => 'mark-as-lost'
                        ];
                        $slug = $statusMap[$stage] ?? $stage;
                        $status = LeadStatus::where('slug', $slug)->first();
                        if ($status) {
                            $statusId = $status->id;
                        }
                    }

                    // Create lead
                    $lead = Lead::create([
                        'full_name' => $rowData['full_name'],
                        'phone' => $phone,
                        'email' => !empty($rowData['email']) ? $rowData['email'] : null,
                        'source_platform' => !empty($rowData['source_platform']) ? strtolower($rowData['source_platform']) : 'manual',
                        'campaign_name' => !empty($rowData['campaign_name']) ? $rowData['campaign_name'] : null,
                        'ad_name' => !empty($rowData['ad_name']) ? $rowData['ad_name'] : null,
                        'utm_source' => !empty($rowData['utm_source']) ? $rowData['utm_source'] : null,
                        'utm_campaign' => !empty($rowData['utm_campaign']) ? $rowData['utm_campaign'] : null,
                        'utm_medium' => !empty($rowData['utm_medium']) ? $rowData['utm_medium'] : null,
                        'lead_status_id' => $statusId,
                        'priority' => !empty($rowData['priority']) ? strtolower($rowData['priority']) : 'medium',
                        'city' => !empty($rowData['city']) ? $rowData['city'] : null,
                        'state' => !empty($rowData['state']) ? $rowData['state'] : null,
                        'country' => !empty($rowData['country']) ? $rowData['country'] : null,
                        'language' => !empty($rowData['language']) ? $rowData['language'] : null,
                        'interested_product' => !empty($rowData['interested_product']) ? $rowData['interested_product'] : null,
                        'notes' => !empty($rowData['notes']) ? $rowData['notes'] : null,
                        'description' => !empty($rowData['description']) ? $rowData['description'] : (!empty($rowData['company_notes']) ? $rowData['company_notes'] : null),
                    ]);

                    // Assign to selected user or trigger auto-assignment
                    if ($request->filled('assigned_to')) {
                        $lead->update([
                            'assigned_to' => $request->assigned_to,
                            'assigned_at' => now(),
                            'reassigned_at' => now(),
                        ]);

                        // Create assignment record
                        LeadAssignment::create([
                            'lead_id' => $lead->id,
                            'assigned_from' => null,
                            'assigned_to' => $request->assigned_to,
                            'reason' => 'Manually assigned during bulk upload',
                            'assigned_by' => Auth::id(),
                        ]);

                        // Notify assigned user
                        $this->fcmService->sendLeadAssignmentNotification($request->assigned_to, $lead);
                        $this->whatsappService->sendLeadAssignedNotification($lead);
                    } else {
                        // Trigger auto-assignment
                        $this->assignmentService->autoAssign($lead);
                    }

                    $successCount++;

                } catch (\Illuminate\Database\QueryException $e) {
                    // Handle duplicate entry (SQL error 1062)
                    if ($e->errorInfo[1] == 1062) {
                        $errors[] = "Row {$rowNumber}: Lead already exists (Database Unique Constraint Hit for {$phone})";
                    } else {
                        $errors[] = "Row {$rowNumber}: Database Error: " . $e->getMessage();
                    }
                    $failureCount++;
                } catch (\Exception $e) {
                    $errors[] = "Row {$rowNumber}: " . $e->getMessage();
                    $failureCount++;
                }
            }

            DB::commit();

            if ($failureCount > 0) {
                // If some succeeded, return success but with error details
                if ($successCount > 0) {
                    return response()->json([
                        'success' => true,
                        'message' => "Imported {$successCount} leads successfully. {$failureCount} rows failed.",
                        'errors' => $errors,
                        'stats' => [
                            'success' => $successCount,
                            'failed' => $failureCount,
                        ]
                    ]);
                }
                
                // If none succeeded, return failure
                return response()->json([
                    'success' => false,
                    'message' => "Failed to import leads. All {$failureCount} rows failed.",
                    'errors' => $errors,
                    'stats' => [
                        'success' => $successCount,
                        'failed' => $failureCount,
                    ]
                ], 422);
            }

            return response()->json([
                'success' => true,
                'message' => "Successfully imported {$successCount} leads!",
                'stats' => [
                    'success' => $successCount,
                    'failed' => $failureCount,
                ]
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Error importing file: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Download sample Excel template
     */
    public function downloadTemplate()
    {
        $data = \App\Exports\LeadsTemplateExport::getData();

        return (new \Rap2hpoutre\FastExcel\FastExcel($data))
            ->download('leads_import_template.xlsx');
    }

    /**
     * Export leads to Excel
     */
    public function exportExcel(Request $request)
    {
        $query = Lead::with(['assignedUser', 'status', 'product']);
        $user = Auth::user();

        // --- RBAC Scoping ---
        if ($user->hasRole('Sales Executive')) {
            $query->where('assigned_to', $user->id);
        }

        // Apply saved filters if filter_id is provided
        if ($request->filled('filter_id')) {
            $filterIds = is_array($request->filter_id) ? $request->filter_id : [$request->filter_id];
            $savedFilters = \App\Models\LeadFilter::active()->whereIn('id', $filterIds)->get();

            $mergedConditions = [];
            foreach ($savedFilters as $savedFilter) {
                $conditions = $savedFilter->filter_conditions;
                if (!is_array($conditions)) continue;

                foreach ($conditions as $key => $value) {
                    if (is_array($value)) {
                        $mergedConditions[$key] = array_unique(array_merge($mergedConditions[$key] ?? [], $value));
                    } else if ($value === true) {
                        $mergedConditions[$key] = true;
                    } else {
                        $mergedConditions[$key] = $value;
                    }
                }
            }

            if (!empty($mergedConditions)) {
                $this->filterService->applyConditions($query, $mergedConditions, $user);
            }
        }

        // Apply same inline filters as index method
        if ($request->filled('stage')) {
            $stages = is_array($request->stage) ? $request->stage : [$request->stage];
            $query->where(function ($q) use ($stages) {
                $q->whereIn('lead_status_id', $stages)
                  ->orWhereIn('sub_status_id', $stages);
            });
        }

        if ($request->filled('source')) {
            $sources = is_array($request->source) ? $request->source : [$request->source];
            $query->whereIn('source_platform', $sources);
        }

        if ($request->filled('assigned_to')) {
            $assignedTo = is_array($request->assigned_to) ? $request->assigned_to : [$request->assigned_to];
            $query->whereIn('assigned_to', $assignedTo);
        }

        if ($request->filled('product_id')) {
            $productsSelected = is_array($request->product_id) ? $request->product_id : [$request->product_id];
            
            $hasNullFilter = in_array('null', $productsSelected, true);
            $actualProductIds = array_filter($productsSelected, function($val) {
                return $val !== 'null' && !empty($val);
            });

            if ($hasNullFilter && !empty($actualProductIds)) {
                $query->where(function($q) use ($actualProductIds) {
                    $q->whereIn('product_id', $actualProductIds)
                      ->orWhereNull('product_id');
                });
            } elseif ($hasNullFilter) {
                $query->whereNull('product_id');
            } else {
                $query->whereIn('product_id', $actualProductIds);
            }
        }

        if ($request->filled('priority')) {
            $priorities = is_array($request->priority) ? $request->priority : [$request->priority];
            $query->whereIn('priority', $priorities);
        }

        if ($request->filled('date_from')) {
            $query->whereDate('created_at', '>=', $request->date_from);
        }

        if ($request->filled('date_to')) {
            $query->whereDate('created_at', '<=', $request->date_to);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('full_name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        $leads = $query->latest()->limit(10000)->get();

        $data = $leads->map(function ($lead) {
            return [
                'ID' => $lead->id,
                'Name' => $lead->full_name,
                'Phone' => $lead->phone,
                'Email' => $lead->email,
                'Source' => ucfirst($lead->source_platform ?? 'N/A'),
                'Campaign' => $lead->campaign_name ?? 'N/A',
                'Product' => $lead->product->name ?? $lead->interested_product ?? 'N/A',
                'Status' => $lead->status->name ?? 'Unknown',
                'Priority' => ucfirst($lead->priority ?? 'medium'),
                'Assigned To' => $lead->assignedUser->name ?? 'Unassigned',
                'City' => $lead->city ?? 'N/A',
                'Created At' => $lead->created_at->format('Y-m-d H:i:s'),
                'Days Old' => $lead->days_since_creation,
            ];
        });

        $filename = 'leads_' . now()->format('Y-m-d_His') . '.xlsx';

        return (new \Rap2hpoutre\FastExcel\FastExcel($data))->download($filename);
    }

    /**
     * Export leads to PDF
     */
    public function exportPDF(Request $request)
    {
        $query = Lead::with(['assignedUser', 'status', 'product']);

        // Apply same filters as index method
        if ($request->filled('stage')) {
            $stages = is_array($request->stage) ? $request->stage : [$request->stage];
            $query->where(function ($q) use ($stages) {
                $q->whereIn('lead_status_id', $stages)
                  ->orWhereIn('sub_status_id', $stages);
            });
        }

        if ($request->filled('source')) {
            $sources = is_array($request->source) ? $request->source : [$request->source];
            $query->whereIn('source_platform', $sources);
        }

        if ($request->filled('assigned_to')) {
            $assignedTo = is_array($request->assigned_to) ? $request->assigned_to : [$request->assigned_to];
            $query->whereIn('assigned_to', $assignedTo);
        }

        if ($request->filled('product_id')) {
            $productsSelected = is_array($request->product_id) ? $request->product_id : [$request->product_id];
            $query->whereIn('product_id', $productsSelected);
        }

        if ($request->filled('priority')) {
            $priorities = is_array($request->priority) ? $request->priority : [$request->priority];
            $query->whereIn('priority', $priorities);
        }

        if ($request->filled('date_from')) {
            $query->whereDate('created_at', '>=', $request->date_from);
        }

        if ($request->filled('date_to')) {
            $query->whereDate('created_at', '<=', $request->date_to);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('full_name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        $leads = $query->latest()->limit(1000)->get();

        $html = view('exports.leads-pdf', compact('leads'))->render();

        // Simple HTML to PDF using browser print
        return response($html)
            ->header('Content-Type', 'text/html')
            ->header('Content-Disposition', 'inline; filename="leads_' . now()->format('Y-m-d_His') . '.pdf"');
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
            \Log::error('Error syncing lead to customer in Admin: ' . $e->getMessage(), [
                'lead_id' => $lead->id
            ]);
            return null;
        }
    }
}

