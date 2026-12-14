<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreCallLogRequest;
use App\Models\CallLog;
use App\Models\Lead;
use App\Models\LeadStatus;
use App\Models\LeadAttachment;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;

class CallLogController extends Controller
{
    /**
     * Get all call logs for authenticated user
     * 
     * @param Request $request
     * @return JsonResponse
     */
    public function index(Request $request): JsonResponse
    {
        try {
            $userId = Auth::id();

            $query = CallLog::with(['lead:id,full_name,phone,email,lead_status_id', 'user:id,name'])
                ->where('user_id', $userId);

            // Filter by date range
            if ($request->has('date_from')) {
                $query->where('called_at', '>=', $request->date_from);
            }

            if ($request->has('date_to')) {
                $query->where('called_at', '<=', $request->date_to);
            }

            // Filter by call type
            if ($request->has('call_type')) {
                $query->where('call_type', $request->call_type);
            }

            // Filter by status
            if ($request->has('status')) {
                $query->where('status', $request->status);
            }

            // Search filter (Lead name, phone, or direct phone in call_logs)
            if ($request->filled('search')) {
                $searchTerm = $request->search;
                $query->where(function ($q) use ($searchTerm) {
                    // Search phone column directly
                    $q->where('phone', 'LIKE', "%{$searchTerm}%")
                        // Or search in lead relationship if exists
                        ->orWhereHas('lead', function ($subQ) use ($searchTerm) {
                            $subQ->where('full_name', 'LIKE', "%{$searchTerm}%")
                                ->orWhere('phone', 'LIKE', "%{$searchTerm}%")
                                ->orWhere('email', 'LIKE', "%{$searchTerm}%");
                        });
                });
            }

            // Pagination
            $perPage = $request->get('per_page', 20);
            $callLogs = $query->orderBy('called_at', 'desc')->paginate($perPage);

            return response()->json([
                'success' => true,
                'data' => [
                    'call_logs' => $callLogs->items(),
                    'pagination' => [
                        'current_page' => $callLogs->currentPage(),
                        'total' => $callLogs->total(),
                        'per_page' => $callLogs->perPage(),
                        'last_page' => $callLogs->lastPage(),
                    ],
                ],
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error fetching call logs: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Store a new call log (auto-create lead if phone doesn't exist)
     * 
     * @param StoreCallLogRequest $request
     * @return JsonResponse
     */
    public function store(StoreCallLogRequest $request): JsonResponse
    {
        DB::beginTransaction();

        try {
            $userId = Auth::id();

            // Clean phone number: remove non-numeric and keep only last 10 digits
            $rawPhone = $request->phone;
            $cleanPhone = preg_replace('/[^0-9]/', '', $rawPhone);
            $phone = substr($cleanPhone, -10);

            // Check if lead exists with this phone number AND is assigned to the current sales user
            $lead = Lead::where('phone', $phone)
                ->where('assigned_to', $userId)
                ->first();

            $filePath = null;
            if ($request->hasFile('recording_url')) {
                $file = $request->file('recording_url');
                $timestamp = now()->format('YmdHis');
                $randomString = substr(md5(uniqid()), 0, 8);
                $extension = $file->getClientOriginalExtension();
                $fileName = "recording_{$timestamp}_{$randomString}.{$extension}";

                // Use lead_id if available, otherwise use phone-based path
                $leadIdentifier = $lead ? $lead->id : "phone_{$phone}";
                $filePath = $file->storeAs(
                    "attachments/calls/{$leadIdentifier}",
                    $fileName,
                    'public'
                );

                // Create Attachment Record only if lead exists
                if ($lead) {
                    LeadAttachment::create([
                        'lead_id' => $lead->id,
                        'attachment_type' => 'call_recording',
                        'file_name' => $file->getClientOriginalName(),
                        'file_path' => $filePath,
                        'file_size' => $file->getSize(),
                        'mime_type' => $file->getMimeType(),
                        'url' => null,
                        'title' => ucfirst($request->call_type) . ' Call Recording - ' . now()->format('Y-m-d H:i'),
                        'notes' => 'Call recording from ' . $request->call_type . ' call via log',
                        'uploaded_by' => $userId,
                    ]);
                }
            }

            // Store timestamps directly in IST as sent from mobile without converting to UTC
            $calledAt  = $request->called_at
                ? Carbon::parse($request->called_at, 'Asia/Kolkata')
                : now();
            $calledEnd = $request->called_end
                ? Carbon::parse($request->called_end, 'Asia/Kolkata')
                : null;

            Log::info('CallLog Timestamps', [
                'raw_called_at'     => $request->called_at,
                'raw_called_end'    => $request->called_end,
                'parsed_called_at'  => $calledAt?->toDateTimeString(),
                'parsed_called_end' => $calledEnd?->toDateTimeString(),
                'user_id'           => $userId,
                'phone'             => $phone,
            ]);

            // Create call log
            $callLogData = [
                'lead_id' => $lead?->id,
                'user_id' => $userId,
                'phone' => $phone,
                'call_type' => $request->call_type,
                'duration' => $request->duration,
                'status' => $request->status,
                'call_source' => in_array($request->call_source, ['dialer', 'whatsapp', 'manual'])
                    ? $request->call_source
                    : 'dialer',
                'recording_url' => $filePath,
                'called_at' => $calledAt,
                'called_end' => $calledEnd,
            ];

            $callLog = CallLog::create($callLogData);

            // Update Lead status if lead_status_id is provided (only if lead exists)
            if ($lead && $request->filled('lead_status_id')) {
                $status = LeadStatus::find($request->lead_status_id);
                if ($status) {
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
                }
            } elseif ($lead && $request->filled('sub_status_id')) {
                // Fallback for sub_status_id if explicitly provided
                $subStatus = LeadStatus::find($request->sub_status_id);
                if ($subStatus) {
                    $lead->sub_status_id = $subStatus->id;
                    $lead->lead_status_id = $subStatus->parent_id ?? $subStatus->id;
                    $lead->save();
                }
            }

            DB::commit();

            // Generate public URL for response if file was uploaded
            $publicUrl = $filePath ? Storage::disk('public')->url($filePath) : null;

            // Load relationships
            $callLog->load(['lead:id,full_name,phone,email,source_platform,lead_status_id', 'user:id,name']);

            return response()->json([
                'success' => true,
                'message' => 'Call logged successfully.',
                'data' => [
                    'call_log' => [
                        'id' => $callLog->id,
                        'phone' => $phone,
                        'call_type' => $callLog->call_type,
                        'duration' => $callLog->duration,
                        'status' => $callLog->status,
                        'recording_url' => $publicUrl,
                        'called_at' => $callLog->called_at->format('Y-m-d H:i:s'),
                        'called_end' => $callLog->called_end ? $callLog->called_end->format('Y-m-d H:i:s') : null,
                    ],
                    'is_lead' => $lead !== null,   // true if phone exists in leads table, false otherwise
                    'lead' => $lead ? [
                        'id' => $lead->id,
                        'full_name' => $lead->full_name,
                        'phone' => $lead->phone,
                        'email' => $lead->email,
                        'source_platform' => $lead->source_platform,
                        'lead_status_id' => $lead->lead_status_id,
                        'sub_status_id' => $lead->sub_status_id,
                    ] : null,
                ],
            ], 201);

        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json([
                'success' => false,
                'message' => 'Error logging call: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Get specific call log details
     * 
     * @param int $id
     * @return JsonResponse
     */
    public function show($id): JsonResponse
    {
        try {
            $callLog = CallLog::with(['lead', 'user:id,name'])->findOrFail($id);

            // Check if user has access to this call log
            if ($callLog->user_id !== Auth::id()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthorized access to this call log.',
                ], 403);
            }

            return response()->json([
                'success' => true,
                'data' => [
                    'call_log' => [
                        'id' => $callLog->id,
                        'phone' => $callLog->phone,
                        'call_type' => $callLog->call_type,
                        'duration' => $callLog->duration,
                        'status' => $callLog->status,
                        'notes' => $callLog->notes,
                        'recording_url' => $callLog->recording_url,
                        'called_at' => $callLog->called_at->format('Y-m-d H:i:s'),
                        'created_at' => $callLog->created_at->format('Y-m-d H:i:s'),
                    ],
                    'lead' => $callLog->lead ? [
                        'id' => $callLog->lead->id,
                        'full_name' => $callLog->lead->full_name,
                        'phone' => $callLog->lead->phone,
                        'email' => $callLog->lead->email,
                        'source_platform' => $callLog->lead->source_platform,
                        'lead_status_id' => $callLog->lead->lead_status_id,
                        'assigned_to' => $callLog->lead->assigned_to,
                    ] : null,
                    'user' => [
                        'id' => $callLog->user->id,
                        'name' => $callLog->user->name,
                    ],
                ],
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Call log not found: ' . $e->getMessage(),
            ], 404);
        }
    }

    /**
     * Get call log analysis and statistics
     * 
     * @param Request $request
     * @return JsonResponse
     */
    public function analysis(Request $request): JsonResponse
    {
        try {
            $userId = Auth::id();

            $query = CallLog::where('user_id', $userId);

            // Filter by date range if provided
            if ($request->has('date_from')) {
                $query->where('called_at', '>=', $request->date_from);
            }

            if ($request->has('date_to')) {
                $query->where('called_at', '<=', $request->date_to);
            }

            // Total calls
            $totalCalls = $query->count();

            // Calls by type
            $incomingCalls = (clone $query)->where('call_type', 'incoming')->count();
            $outgoingCalls = (clone $query)->where('call_type', 'outgoing')->count();

            // Average duration
            $averageDuration = (clone $query)->avg('duration') ?? 0;

            // Status breakdown
            $statusBreakdown = [
                'answered' => (clone $query)->where('status', 'answered')->count(),
                'missed' => (clone $query)->where('status', 'missed')->count(),
                'busy' => (clone $query)->where('status', 'busy')->count(),
                'failed' => (clone $query)->where('status', 'failed')->count(),
            ];

            // Auto-created leads count (leads with source 'manual' and notes containing 'Auto-created')
            $autoCreatedLeads = Lead::where('assigned_to', $userId)
                ->where('source_platform', 'manual')
                ->where('notes', 'like', '%Auto-created from call log%')
                ->count();

            return response()->json([
                'success' => true,
                'data' => [
                    'total_calls' => $totalCalls,
                    'incoming_calls' => $incomingCalls,
                    'outgoing_calls' => $outgoingCalls,
                    'average_duration' => round($averageDuration, 2),
                    'status_breakdown' => $statusBreakdown,
                    'auto_created_leads' => $autoCreatedLeads,
                ],
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error generating analysis: ' . $e->getMessage(),
            ], 500);
        }
    }
}
