<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\LeadAttachmentResource;
use App\Models\Lead;
use App\Models\LeadAttachment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;

class LeadAttachmentApiController extends Controller
{
    /**
     * Get all attachments for a lead
     * 
     * @param int $leadId
     * @return \Illuminate\Http\JsonResponse
     */
    public function index($leadId)
    {
        $lead = Lead::find($leadId);

        if (!$lead) {
            return response()->json([
                'success' => false,
                'message' => 'Lead not found',
            ], 404);
        }

        $attachments = $lead->attachments()->with('uploadedBy')->latest()->get();

        return response()->json([
            'success' => true,
            'data' => LeadAttachmentResource::collection($attachments),
        ]);
    }

    /**
     * Upload a new attachment to a lead
     * 
     * @param Request $request
     * @param int $leadId
     * @return \Illuminate\Http\JsonResponse
     */
    public function store(Request $request, $leadId)
    {
        $lead = Lead::find($leadId);

        if (!$lead) {
            return response()->json([
                'success' => false,
                'message' => 'Lead not found',
            ], 404);
        }

        $validator = Validator::make($request->all(), [
            'attachment_type' => 'required|in:call_recording,document,image,link,other',
            'title' => 'required|string|max:255',
            'notes' => 'nullable|string',
            'file' => 'required_if:attachment_type,call_recording,document,image,other|file|max:51200', // 50MB max
            'url' => 'required_if:attachment_type,link|url|max:2048',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors(),
            ], 422);
        }

        $attachmentData = [
            'lead_id' => $leadId,
            'attachment_type' => $request->attachment_type,
            'title' => $request->title,
            'notes' => $request->notes,
            'uploaded_by' => auth()->id(),
        ];

        // Handle file upload
        if ($request->hasFile('file') && $request->attachment_type !== 'link') {
            $file = $request->file('file');

            // Validate file type based on attachment type
            $allowedMimeTypes = $this->getAllowedMimeTypes($request->attachment_type);
            if (!in_array($file->getMimeType(), $allowedMimeTypes)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Invalid file type for ' . $request->attachment_type,
                ], 422);
            }

            $fileName = time() . '_' . $file->getClientOriginalName();
            $filePath = $file->storeAs(
                'lead_attachments/' . $leadId,
                $fileName,
                'public'
            );

            $attachmentData['file_name'] = $file->getClientOriginalName();
            $attachmentData['file_path'] = $filePath;
            $attachmentData['file_size'] = $file->getSize();
            $attachmentData['mime_type'] = $file->getMimeType();
        }

        // Handle link attachment
        if ($request->attachment_type === 'link') {
            $attachmentData['url'] = $request->url;
        }

        $attachment = LeadAttachment::create($attachmentData);
        $attachment->load('uploadedBy');

        return response()->json([
            'success' => true,
            'message' => 'Attachment uploaded successfully',
            'data' => new LeadAttachmentResource($attachment),
        ], 201);
    }

    /**
     * Get all KYC documents for a lead
     * 
     * @param int $leadId
     * @return \Illuminate\Http\JsonResponse
     */
    public function indexKYC($leadId)
    {
        $lead = Lead::find($leadId);

        if (!$lead) {
            return response()->json([
                'success' => false,
                'message' => 'Lead not found',
            ], 404);
        }

        $attachments = $lead->attachments()
            ->where('attachment_type', 'kyc_document')
            ->with('uploadedBy')
            ->latest()
            ->get();

        return response()->json([
            'success' => true,
            'data' => LeadAttachmentResource::collection($attachments),
        ]);
    }

    /**
     * Upload a new KYC document to a lead
     * 
     * @param Request $request
     * @param int $leadId
     * @return \Illuminate\Http\JsonResponse
     */
    public function storeKYC(Request $request, $leadId)
    {
        $lead = Lead::find($leadId);

        if (!$lead) {
            return response()->json([
                'success' => false,
                'message' => 'Lead not found',
            ], 404);
        }

        $validator = Validator::make($request->all(), [
            'title' => 'required|string|max:255',
            'notes' => 'nullable|string',
            'file' => 'required|file|max:51200', // 50MB max
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors(),
            ], 422);
        }

        // Handle file upload
        if ($request->hasFile('file')) {
            $file = $request->file('file');

            // Validate file type
            $allowedMimeTypes = $this->getAllowedMimeTypes('kyc_document');
            if (!in_array($file->getMimeType(), $allowedMimeTypes)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Invalid file type for KYC document',
                ], 422);
            }

            $fileName = time() . '_kyc_' . $file->getClientOriginalName();
            $filePath = $file->storeAs(
                'lead_attachments/' . $leadId . '/kyc',
                $fileName,
                'public'
            );

            $attachment = LeadAttachment::create([
                'lead_id' => $leadId,
                'attachment_type' => 'kyc_document',
                'title' => $request->title,
                'notes' => $request->notes,
                'uploaded_by' => auth()->id(),
                'file_name' => $file->getClientOriginalName(),
                'file_path' => $filePath,
                'file_size' => $file->getSize(),
                'mime_type' => $file->getMimeType(),
            ]);

            $attachment->load('uploadedBy');

            return response()->json([
                'success' => true,
                'message' => 'KYC Document uploaded successfully',
                'data' => new LeadAttachmentResource($attachment),
            ], 201);
        }

        return response()->json([
            'success' => false,
            'message' => 'File is required',
        ], 422);
    }

    /**
     * Get a single attachment
     * 
     * @param int $id
     * @return \Illuminate\Http\JsonResponse
     */
    public function show($id)
    {
        $attachment = LeadAttachment::with(['lead', 'uploadedBy'])->find($id);

        if (!$attachment) {
            return response()->json([
                'success' => false,
                'message' => 'Attachment not found',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data' => new LeadAttachmentResource($attachment),
        ]);
    }

    /**
     * Delete an attachment
     * 
     * @param int $id
     * @return \Illuminate\Http\JsonResponse
     */
    public function destroy($id)
    {
        $attachment = LeadAttachment::find($id);

        if (!$attachment) {
            return response()->json([
                'success' => false,
                'message' => 'Attachment not found',
            ], 404);
        }

        // Delete file from storage (handled by model event)
        $attachment->delete();

        return response()->json([
            'success' => true,
            'message' => 'Attachment deleted successfully',
        ]);
    }

    /**
     * Get allowed MIME types for attachment type
     * 
     * @param string $type
     * @return array
     */
    private function getAllowedMimeTypes($type)
    {
        $mimeTypes = [
            'call_recording' => [
                'audio/mpeg',
                'audio/mp3',
                'audio/wav',
                'audio/x-wav',
                'audio/wave',
                'audio/x-m4a',
                'audio/m4a',
            ],
            'document' => [
                'application/pdf',
                'application/msword',
                'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                'application/vnd.ms-excel',
                'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                'text/plain',
            ],
            'image' => [
                'image/jpeg',
                'image/jpg',
                'image/png',
                'image/gif',
                'image/webp',
            ],
            'other' => [
                'application/pdf',
                'application/msword',
                'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                'image/jpeg',
                'image/jpg',
                'image/png',
                'audio/mpeg',
                'audio/mp3',
                'audio/wav',
            ],
            'kyc_document' => [
                'application/pdf',
                'application/msword',
                'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                'application/vnd.ms-excel',
                'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                'image/jpeg',
                'image/jpg',
                'image/png',
                'image/webp',
            ],
        ];

        return $mimeTypes[$type] ?? [];
    }
}
