<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\CallLog;
use App\Models\LeadAttachment;
use App\Models\Lead;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Carbon\Carbon;

class CallRecordingController extends Controller
{
    /**
     * Upload call recording from Flutter app (user_id automatically from authenticated user)
     * 
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function uploadRecording(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'lead_id' => 'required|exists:leads,id',
            // user_id removed - will be auto-filled from authenticated user
            'call_type' => 'required|in:incoming,outgoing',
            'duration' => 'required|integer|min:0',
            'status' => 'required|in:answered,missed,busy,failed',
            'notes' => 'nullable|string',
            'recording' => 'required|file|mimes:mp3,wav,m4a,ogg,aac,webm|max:51200', // Max 50MB
            'called_at' => 'nullable|date',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors(),
            ], 422);
        }

        DB::beginTransaction();
        try {
            // Get authenticated user's ID
            $userId = $request->user()->id;
            
            $lead = Lead::findOrFail($request->lead_id);
            $file = $request->file('recording');
            
            // Generate unique filename
            $timestamp = now()->format('YmdHis');
            $randomString = substr(md5(uniqid()), 0, 8);
            $extension = $file->getClientOriginalExtension();
            $fileName = "recording_{$timestamp}_{$randomString}.{$extension}";
            
            // Store file in public disk
            $filePath = $file->storeAs(
                "attachments/calls/{$request->lead_id}",
                $fileName,
                'public'
            );
            
            // Create Call Log
            $callLog = CallLog::create([
                'lead_id'      => $request->lead_id,
                'user_id'      => $userId,
                'call_type'    => $request->call_type,
                'duration'     => $request->duration,
                'status'       => $request->status,
                'call_source'  => in_array($request->call_source, ['dialer', 'whatsapp', 'manual'])
                                      ? $request->call_source
                                      : 'dialer',
                'notes'        => $request->notes,
                'recording_url' => $filePath,
                'called_at'    => $request->called_at
                    ? Carbon::parse($request->called_at, 'Asia/Kolkata')
                    : now(),
            ]);
            
            // Create Attachment Record
            $attachment = LeadAttachment::create([
                'lead_id' => $request->lead_id,
                'attachment_type' => 'call_recording',
                'file_name' => $file->getClientOriginalName(),
                'file_path' => $filePath,
                'file_size' => $file->getSize(),
                'mime_type' => $file->getMimeType(),
                'url' => null,
                'title' => ucfirst($request->call_type) . ' Call Recording - ' . now()->format('Y-m-d H:i'),
                'notes' => $request->notes ?? 'Call recording from ' . $request->call_type . ' call',
                'uploaded_by' => $userId, // Auto-filled from authenticated user
            ]);
            
            DB::commit();
            
            // Generate public URL
            $publicUrl = Storage::disk('public')->url($filePath);
            
            return response()->json([
                'success' => true,
                'message' => 'Call recording uploaded successfully',
                'data' => [
                    'call_log_id' => $callLog->id,
                    'attachment_id' => $attachment->id,
                    'file_path' => $filePath,
                    'public_url' => $publicUrl,
                    'file_size' => $attachment->formatted_file_size,
                    'uploaded_by_user_id' => $userId, // Added for clarity
                ],
            ], 201);
            
        } catch (\Exception $e) {
            DB::rollBack();
            
            // Delete uploaded file if exists
            if (isset($filePath) && Storage::disk('public')->exists($filePath)) {
                Storage::disk('public')->delete($filePath);
            }
            
            return response()->json([
                'success' => false,
                'message' => 'Error uploading recording: ' . $e->getMessage(),
            ], 500);
        }
    }
    
    /**
     * Get call recording details
     * 
     * @param int $id Call log ID
     * @return \Illuminate\Http\JsonResponse
     */
    public function getRecording($id)
    {
        try {
            $callLog = CallLog::with(['lead', 'user'])->findOrFail($id);
            
            // Get attachment details
            $attachment = LeadAttachment::where('lead_id', $callLog->lead_id)
                ->where('attachment_type', 'call_recording')
                ->where(function($query) use ($callLog) {
                    $query->where('file_path', $callLog->recording_url)
                          ->orWhere('url', $callLog->recording_url);
                })
                ->first();
            
            $publicUrl = null;
            if ($callLog->recording_url) {
                if (filter_var($callLog->recording_url, FILTER_VALIDATE_URL)) {
                    // External URL
                    $publicUrl = $callLog->recording_url;
                } else {
                    // Local file
                    $publicUrl = Storage::disk('public')->url($callLog->recording_url);
                }
            }
            
            return response()->json([
                'success' => true,
                'data' => [
                    'call_log' => [
                        'id' => $callLog->id,
                        'call_type' => $callLog->call_type,
                        'duration' => $callLog->duration,
                        'status' => $callLog->status,
                        'notes' => $callLog->notes,
                        'called_at' => $callLog->called_at,
                    ],
                    'recording' => [
                        'url' => $publicUrl,
                        'file_name' => $attachment->file_name ?? null,
                        'file_size' => $attachment->formatted_file_size ?? null,
                        'mime_type' => $attachment->mime_type ?? null,
                    ],
                    'lead' => [
                        'id' => $callLog->lead->id,
                        'full_name' => $callLog->lead->full_name,
                        'phone' => $callLog->lead->phone,
                    ],
                ],
            ]);
            
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Recording not found: ' . $e->getMessage(),
            ], 404);
        }
    }
    
    /**
     * Get all recordings for a lead
     * 
     * @param int $leadId
     * @return \Illuminate\Http\JsonResponse
     */
    public function getLeadRecordings($leadId)
    {
        try {
            $lead = Lead::findOrFail($leadId);
            
            $recordings = LeadAttachment::where('lead_id', $leadId)
                ->where('attachment_type', 'call_recording')
                ->with('uploadedBy:id,name')
                ->orderBy('created_at', 'desc')
                ->get()
                ->map(function ($attachment) {
                    $url = null;
                    if ($attachment->url) {
                        $url = $attachment->url;
                    } elseif ($attachment->file_path) {
                        $url = Storage::disk('public')->url($attachment->file_path);
                    }
                    
                    return [
                        'id' => $attachment->id,
                        'title' => $attachment->title,
                        'url' => $url,
                        'file_name' => $attachment->file_name,
                        'file_size' => $attachment->formatted_file_size,
                        'mime_type' => $attachment->mime_type,
                        'notes' => $attachment->notes,
                        'uploaded_by' => $attachment->uploadedBy->name ?? 'Unknown',
                        'created_at' => $attachment->created_at->format('Y-m-d H:i:s'),
                    ];
                });
            
            return response()->json([
                'success' => true,
                'data' => $recordings,
            ]);
            
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error fetching recordings: ' . $e->getMessage(),
            ], 500);
        }
    }
}
