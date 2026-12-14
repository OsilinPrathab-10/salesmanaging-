<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Campaign;
use App\Models\Lead;
use App\Services\LeadAssignmentService;
use App\Services\WhatsAppAutomationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class GoogleFormWebhookController extends Controller
{
    protected LeadAssignmentService $assignmentService;
    protected WhatsAppAutomationService $whatsappService;

    public function __construct(
        LeadAssignmentService $assignmentService,
        WhatsAppAutomationService $whatsappService
    ) {
        $this->assignmentService = $assignmentService;
        $this->whatsappService = $whatsappService;
    }

    /**
     * Receive lead data from Google Apps Script (Google Form submission)
     *
     * Expected POST body (JSON):
     * {
     *   "secret": "your-google-form-webhook-secret",
     *   "full_name": "John Doe",
     *   "phone": "9876543210",
     *   "email": "john@example.com",
     *   "city": "Chennai",
     *   "state": "Tamil Nadu",
     *   "notes": "Any extra answers from form",
     *   "campaign_form_id": "optional-campaign-identifier",
     *   "form_title": "Google Form Title",
     *   "submitted_at": "2026-02-23 14:00:00"
     * }
     */
    public function handle(Request $request)
    {
        Log::channel('google_form')->info('Google Form webhook received', [
            'ip' => $request->ip(),
            'payload' => $request->all(),
        ]);

        // ── 1. Verify secret token ─────────────────────────────────────────
        $secret = $request->input('secret');
        $expectedSecret = config('services.google_form.webhook_secret');

        if (empty($secret) || $secret !== $expectedSecret) {
            Log::channel('google_form')->warning('Google Form webhook: invalid secret', [
                'received' => $secret,
            ]);
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 401);
        }

        // ── 2. Extract & validate required fields ──────────────────────────
        $fullName = trim($request->input('full_name', ''));
        $rawPhone = trim($request->input('phone', ''));

        if (empty($fullName)) {
            return response()->json(['success' => false, 'message' => 'full_name is required'], 422);
        }

        if (empty($rawPhone)) {
            return response()->json(['success' => false, 'message' => 'phone is required'], 422);
        }

        // ── 3. Clean phone number (keep last 10 digits) ────────────────────
        $cleanPhone = preg_replace('/[^0-9]/', '', $rawPhone);
        $phone = substr($cleanPhone, -10);

        if (strlen($phone) < 10) {
            Log::channel('google_form')->warning('Google Form: invalid phone', ['raw' => $rawPhone]);
            return response()->json(['success' => false, 'message' => 'Invalid phone number (must be 10 digits)'], 422);
        }

        // ── 4. Duplicate detection ─────────────────────────────────────────
        $existingLead = Lead::withTrashed()->where('phone', $phone)->first();
        if ($existingLead) {
            if ($existingLead->trashed()) {
                // If the existing lead is soft-deleted, force delete it
                $existingLead->forceDelete();
            } else {
                Log::channel('google_form')->info('Google Form: duplicate phone, skipping', [
                    'phone' => $phone,
                    'lead_id' => $existingLead->id,
                ]);
                return response()->json([
                    'success' => false,
                    'message' => 'Lead with this phone number already exists',
                    'data' => ['lead_id' => $existingLead->id],
                ], 409);
            }
        }

        // ── 5. Find campaign by google_form_id (optional) ──────────────────
        $campaign = null;
        $campaignFormId = $request->input('campaign_form_id');
        $campaignId = null;
        $campaignName = null;
        $productId = null;

        if ($campaignFormId) {
            $campaign = Campaign::where('google_form_id', $campaignFormId)
                ->where('status', 'active')
                ->first();

            if ($campaign) {
                $campaignId = $campaign->id;
                $campaignName = $campaign->name;
                $productId = $campaign->product_id;
            }
        }

        // ── 6. Build notes from extra answers ─────────────────────────────
        $notesFromForm = trim($request->input('notes', ''));
        $formTitle = $request->input('form_title', 'Google Form');
        $submittedAt = $request->input('submitted_at', now()->toDateTimeString());

        $notesLines = ["Source: {$formTitle}", "Submitted at: {$submittedAt}"];
        if ($notesFromForm) {
            $notesLines[] = '';
            $notesLines[] = 'Form Answers:';
            $notesLines[] = $notesFromForm;
        }

        // ── 7. Create lead ─────────────────────────────────────────────────
        try {
            $leadData = [
                'full_name' => substr($fullName, 0, 255),
                'phone' => $phone,
                'email' => substr($request->input('email', ''), 0, 255) ?: null,
                'source_platform' => 'google',
                'city' => substr($request->input('city', ''), 0, 255) ?: null,
                'state' => substr($request->input('state', ''), 0, 255) ?: null,
                'country' => $request->input('country', 'India'),
                'notes' => implode("\n", $notesLines),
                'lead_status_id' => 1,    // New
                'priority' => 'medium',
                'campaign_id' => $campaignId,
                'campaign_name' => $campaignName,
                'product_id' => $productId,
            ];

            $lead = Lead::create($leadData);

            Log::channel('google_form')->info('Google Form: lead created', [
                'lead_id' => $lead->id,
                'phone' => $phone,
                'full_name' => $fullName,
                'campaign' => $campaignName,
            ]);
        } catch (\Exception $e) {
            Log::channel('google_form')->error('Google Form: failed to create lead', [
                'error' => $e->getMessage(),
                'data' => $request->except('secret'),
            ]);
            return response()->json(['success' => false, 'message' => 'Failed to create lead'], 500);
        }

        // ── 8. Auto-assign ─────────────────────────────────────────────────
        try {
            $assignedUser = $this->assignmentService->autoAssign($lead);
            $lead->refresh();

            Log::channel('google_form')->info('Google Form: lead assigned', [
                'lead_id' => $lead->id,
                'assigned_to' => $assignedUser?->name ?? 'Unassigned',
            ]);
        } catch (\Exception $e) {
            Log::channel('google_form')->warning('Google Form: auto-assign failed', [
                'lead_id' => $lead->id,
                'error' => $e->getMessage(),
            ]);
        }

        // ── 9. Increment campaign lead count ──────────────────────────────
        if ($campaign) {
            $campaign->increment('total_leads');
        }

        return response()->json([
            'success' => true,
            'message' => 'Lead created successfully',
            'data' => [
                'lead_id' => $lead->id,
                'full_name' => $lead->full_name,
                'phone' => $lead->phone,
                'assigned_to' => $lead->assignedUser?->name ?? 'Pending',
                'campaign' => $campaignName,
            ],
        ], 201);
    }
}
