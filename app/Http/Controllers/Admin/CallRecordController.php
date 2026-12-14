<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CallLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class CallRecordController extends Controller
{
    /**
     * Display the call records page.
     */
    public function index()
    {
        $user = auth()->user();
        if ($user->hasRole('Sales Executive')) {
            $users = User::where('id', $user->id)->get(['id', 'name']);
        } else {
            $users = User::orderBy('name')->get(['id', 'name']);
        }
        return view('admin.call-records.index', compact('users'));
    }

    /**
     * Get filtered call records data via AJAX.
     */
    public function getData(Request $request)
    {
        $query = CallLog::with([
            'lead' => function ($q) {
                $q->select('id', 'full_name', 'phone')
                    ->with('lastFollowUp');
            },
            'user:id,name'
        ]);

        $user = auth()->user();
        
        // --- RBAC Scoping ---
        if ($user->hasRole('Sales Executive')) {
            $query->where('user_id', $user->id);
        }

        // --- Team Scoping for outsourced Digital Marketing users ---
        if ($this->isOutsourcedTeamUser($user)) {
            $query->whereHas('lead', function ($q) use ($user) {
                $q->where('team_id', $user->team_id);
            });
        }

        // Filter by salesman
        if ($request->filled('salesman')) {
            $query->where('user_id', $request->salesman);
        }

        // Filter by lead
        if ($request->filled('lead_id')) {
            $query->where('lead_id', $request->lead_id);
        }

        // Filter by date range
        if ($request->filled('date_from')) {
            $query->whereDate('called_at', '>=', $request->date_from);
        }

        if ($request->filled('date_to')) {
            $query->whereDate('called_at', '<=', $request->date_to);
        }

        // Search by lead name or phone
        if ($request->filled('search')) {
            $search = $request->search;
            $query->whereHas('lead', function ($q) use ($search) {
                $q->where('full_name', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        // Filter by call source
        if ($request->filled('call_source')) {
            $query->where('call_source', $request->call_source);
        }

        // Order by most recent first
        $query->orderBy('called_at', 'desc');

        // Paginate
        $perPage = $request->get('per_page', 25);
        $callLogs = $query->paginate($perPage);

        // Format data for response
        $data = $callLogs->map(function ($callLog) {
            $recordingUrl = null;
            if ($callLog->recording_url) {
                if (filter_var($callLog->recording_url, FILTER_VALIDATE_URL)) {
                    $recordingUrl = $callLog->recording_url;
                } else {
                    $recordingUrl = Storage::disk('public')->exists($callLog->recording_url)
                        ? url(Storage::url($callLog->recording_url))
                        : null;
                }
            }

            return [
                'id' => $callLog->id,
                'lead' => [
                    'id' => $callLog->lead->id ?? null,
                    'name' => $callLog->lead->full_name ?? 'Unknown',
                    'phone' => $callLog->phone ?? 'N/A',
                ],
                'salesman' => [
                    'id' => $callLog->user->id ?? null,
                    'name' => $callLog->user->name ?? 'Unknown',
                ],
                'call_type'          => $callLog->call_type,
                'call_source'        => $callLog->call_source ?? 'dialer',
                'called_at'          => $callLog->called_at->format('d M Y, h:i A'),
                'duration'           => $callLog->duration,
                'duration_formatted' => $this->formatDuration($callLog->duration),
                'status'             => $callLog->status,
                'recording_url'      => $recordingUrl,
                'has_recording'      => !is_null($recordingUrl),
                'notes'              => $callLog->notes,
                'followup_notes'     => $callLog->lead->lastFollowUp->notes ?? 'No followup notes',
            ];
        });

        return response()->json([
            'success' => true,
            'data' => $data,
            'pagination' => [
                'current_page' => $callLogs->currentPage(),
                'total_pages' => $callLogs->lastPage(),
                'total_records' => $callLogs->total(),
                'per_page' => $callLogs->perPage(),
                'from' => $callLogs->firstItem(),
                'to' => $callLogs->lastItem(),
            ],
        ]);
    }

    /**
     * Delete a call record.
     */
    public function destroy($id)
    {
        try {
            $callLog = CallLog::findOrFail($id);

            // Delete recording file if exists
            if ($callLog->recording_url && !filter_var($callLog->recording_url, FILTER_VALIDATE_URL)) {
                if (Storage::disk('public')->exists($callLog->recording_url)) {
                    Storage::disk('public')->delete($callLog->recording_url);
                }
            }

            // Delete associated attachment record
            \App\Models\LeadAttachment::where('lead_id', $callLog->lead_id)
                ->where('attachment_type', 'call_recording')
                ->where('file_path', $callLog->recording_url)
                ->delete();

            $callLog->delete();

            return response()->json([
                'success' => true,
                'message' => 'Call record deleted successfully',
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error deleting call record: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Get lead documents/attachments
     */
    public function getDocuments(Request $request)
    {
        $query = \App\Models\LeadAttachment::with(['lead:id,full_name', 'uploadedBy:id,name'])
            ->where('attachment_type', '!=', 'call_recording'); // Exclude call recordings

        $user = auth()->user();

        // --- Team Scoping for outsourced Digital Marketing users ---
        if ($this->isOutsourcedTeamUser($user)) {
            $query->whereHas('lead', function ($q) use ($user) {
                $q->where('team_id', $user->team_id);
            });
        }

        // Filter by salesman (uploaded_by)
        if ($request->filled('salesman')) {
            $query->where('uploaded_by', $request->salesman);
        }

        // Filter by date range
        if ($request->filled('date_from')) {
            $query->whereDate('created_at', '>=', $request->date_from);
        }

        if ($request->filled('date_to')) {
            $query->whereDate('created_at', '<=', $request->date_to);
        }

        // Search by lead name or document title
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('file_name', 'like', "%{$search}%")
                    ->orWhereHas('lead', function ($q2) use ($search) {
                        $q2->where('full_name', 'like', "%{$search}%");
                    });
            });
        }

        // Order by most recent first
        $query->orderBy('created_at', 'desc');

        // Paginate
        $perPage = $request->get('per_page', 25);
        $documents = $query->paginate($perPage);

        // Format data for response
        $data = $documents->map(function ($doc) {
            return [
                'id' => $doc->id,
                'lead_id' => $doc->lead_id,
                'lead_name' => $doc->lead->full_name ?? 'Unknown',
                'title' => $doc->title,
                'file_name' => $doc->file_name,
                'file_url' => $doc->file_url,
                'file_size' => $doc->file_size,
                'formatted_file_size' => $doc->formatted_file_size,
                'attachment_type' => $doc->attachment_type,
                'uploaded_by' => $doc->uploadedBy->name ?? 'Unknown',
                'uploaded_at' => $doc->created_at->format('d M Y, h:i A'),
            ];
        });

        return response()->json([
            'success' => true,
            'data' => $data,
            'pagination' => [
                'current_page' => $documents->currentPage(),
                'last_page' => $documents->lastPage(),
                'total' => $documents->total(),
                'per_page' => $documents->perPage(),
            ],
        ]);
    }

    /**
     * Check if the user belongs to an outsourced marketing team.
     */
    private function isOutsourcedTeamUser($user): bool
    {
        if (!$user->hasRole('Digital Marketing') || !$user->team_id) {
            return false;
        }
        $team = $user->team;
        return $team && !$team->is_internal;
    }

    /**
     * Format duration in seconds to MM:SS format.
     */
    private function formatDuration($seconds)
    {
        $minutes = floor($seconds / 60);
        $secs = $seconds % 60;
        return sprintf('%d:%02d', $minutes, $secs);
    }
}
