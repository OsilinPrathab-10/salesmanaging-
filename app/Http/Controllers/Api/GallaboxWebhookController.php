<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Campaign;
use App\Models\Lead;
use App\Models\LeadStatus;
use App\Models\Product;
use App\Services\LeadAssignmentService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class GallaboxWebhookController extends Controller
{
    protected $assignmentService;

    public function __construct(LeadAssignmentService $assignmentService)
    {
        $this->assignmentService = $assignmentService;
    }

    /**
     * Verify webhook (GET request from Gallabox)
     *
     * This endpoint is used by Gallabox to verify the webhook URL.
     */
    public function verify(Request $request)
    {
        $challenge = $request->query('challenge') ?? $request->query('hub_challenge');

        if ($challenge) {
            Log::info('Gallabox webhook verified successfully');
            return response($challenge, 200);
        }

        Log::warning('Gallabox webhook verification failed - no challenge provided');
        return response('OK', 200);
    }

    /**
     * Handle incoming lead webhook (POST request from Gallabox).
     *
     * Flow:
     *   1. Extract source_id from latestMessage.whatsapp.referral
     *   2. Resolve Campaign → Product via source_id (handles plain string & JSON-stored IDs)
     *   3. Parse WhatsApp form body into structured lead fields
     *   4. Duplicate-check / reassignment (existing flow)
     *   5. Create lead with campaign_id, product_id, and additional_data
     *   6. Auto-assign via LeadAssignmentService
     */
    public function handleLead(Request $request)
    {
        $payload  = $request->all();
        $sourceId = null; // declare early so catch block can reference it

        try {
            // ── 1. Extract source_id ─────────────────────────────────────────────
            //    Primary path: latestMessage.whatsapp.referral.source_id
            $sourceId = $payload['latestMessage']['whatsapp']['referral']['source_id'] ?? null;

            // Fallback: walk the full payload tree
            if (!$sourceId) {
                $sourceId = $this->extractSourceId($payload);
            }

            if (!$sourceId) {
                Log::warning('Gallabox Webhook: source_id missing', [
                    'top_level_keys' => array_keys($payload),
                ]);
                return response()->json(['status' => 'success', 'message' => 'No source_id found'], 200);
            }

            // ── 2. Resolve Campaign & Product ────────────────────────────────────
            //    The campaigns.campaign_id column was changed to TEXT (may store a
            //    JSON array like ["120246609716460297"]). We must handle both forms:
            //      a) plain string match  → "120246609716460297"
            //      b) JSON-encoded match  → JSON_CONTAINS / LIKE fallback
            $campaign = $this->findCampaignBySourceId($sourceId);
            $product  = null;

            if (!$campaign) {
                Log::warning('Gallabox Webhook: campaign not found for source_id', [
                    'source_id' => $sourceId,
                ]);
                // Continue — lead is still created, just without campaign/product
            } else {
                if ($campaign->product_id) {
                    $product = Product::find($campaign->product_id);
                }

                Log::info('Gallabox Webhook: campaign & product resolved', [
                    'source_id'   => $sourceId,
                    'campaign_id' => $campaign->id,
                    'product_id'  => $product?->id,
                ]);
            }

            // ── 3. Parse WhatsApp form body ───────────────────────────────────────
            $messageBody = $payload['latestMessage']['whatsapp']['text']['body']
                ?? $payload['latestMessage']['text']['body']
                ?? null;

            $formData   = [];
            $parsedLead = [];

            if ($messageBody) {
                try {
                    $formData   = $this->parseFormBody($messageBody);
                    $parsedLead = $this->mapFormDataToLead($formData);
                } catch (\Throwable $parseEx) {
                    Log::warning('Gallabox Webhook: message body parse failed', [
                        'source_id' => $sourceId,
                        'error'     => $parseEx->getMessage(),
                    ]);
                }
            }

            // Deep-search remaining contact fields (phone from whatsapp.from, etc.)
            $extractedData = $this->extractLeadData($payload);

            // Parsed form values win over generic extraction for contact fields
            $name  = $parsedLead['name']  ?? $extractedData['name']  ?? null;
            $phone = $parsedLead['phone'] ?? $extractedData['phone'] ?? null;
            $email = $parsedLead['email'] ?? $extractedData['email'] ?? null;
            $city  = $parsedLead['city']  ?? $extractedData['city']  ?? null;

            if ($phone) {
                $phone = $this->normalizePhone($phone);
            }

            if (!$phone && !$email) {
                Log::warning('Gallabox Webhook: no contact info extracted', [
                    'source_id' => $sourceId,
                ]);
                return response()->json(['status' => 'success', 'message' => 'Missing contact information'], 200);
            }

            // ── 4. Duplicate / returning lead check ──────────────────────────────
            $existingLead = $this->findExistingLead(['phone' => $phone, 'email' => $email]);

            if ($existingLead) {
                // Always update campaign & product on re-entry, even if unchanged
                $updateData = [
                    'notes'              => $messageBody ?? $existingLead->notes,
                    'campaign_id'        => $campaign?->id        ?? $existingLead->campaign_id,
                    'campaign_name'      => $campaign?->name      ?? $existingLead->campaign_name,
                    'product_id'         => $product?->id         ?? $existingLead->product_id,
                    'interested_product' => $product?->name       ?? $existingLead->interested_product,
                    'utm_source'         => $sourceId,
                ];

                // Merge new additional_data into any previously stored data
                if (!empty($formData)) {
                    $existing = is_array($existingLead->additional_data)
                        ? $existingLead->additional_data
                        : [];
                    $updateData['additional_data'] = array_merge(
                        $existing,
                        $this->buildAdditionalData($formData)
                    );
                }

                $existingLead = $this->assignmentService->handleReturningLead($existingLead, $updateData);

                Log::info('Gallabox Webhook: returning lead reassigned', [
                    'lead_id'     => $existingLead->id,
                    'source_id'   => $sourceId,
                    'campaign_id' => $existingLead->campaign_id,
                    'product_id'  => $existingLead->product_id,
                    'phone'       => $phone,
                    'action'      => 'lead_reassigned',
                ]);

                return response()->json([
                    'status'  => 'success',
                    'message' => 'Returning lead re-assigned to same sales user',
                    'lead_id' => $existingLead->id,
                ], 200);
            }

            // ── 5. Resolve lead status ────────────────────────────────────────────
            $statusId = LeadStatus::where('slug', 'new')->value('id');

            if (!$statusId) {
                $statusId = 1;
                if (!LeadStatus::where('id', 1)->exists()) {
                    $firstStatus = LeadStatus::active()->ordered()->first();
                    $statusId    = $firstStatus?->id;
                }
            }

            // ── 6. Create lead ────────────────────────────────────────────────────
            $additionalData = $this->buildAdditionalData($formData);

            $lead = Lead::create([
                'full_name'          => substr($name ?? 'Unknown', 0, 191),
                'phone'              => $phone,
                'email'              => $email,
                'city'               => $city,
                'source_platform'    => 'whatsapp',
                'source_url'         => $extractedData['source_url'] ?? null,
                'utm_medium'         => $extractedData['utm_medium']  ?? null,
                'ad_name'            => $extractedData['ad_name']     ?? null,
                'notes'              => $messageBody                   ?? null,
                'location'           => $extractedData['location']    ?? null,
                'language'           => $extractedData['language']    ?? null,
                // Campaign & product — always set when resolved
                'campaign_id'        => $campaign?->id,
                'campaign_name'      => $campaign?->name,
                'product_id'         => $product?->id,
                'interested_product' => $product?->name,
                'utm_source'         => $sourceId,
                'lead_status_id'     => $statusId,
                'additional_data'    => !empty($additionalData) ? $additionalData : null,
            ]);

            Log::info('Gallabox Webhook: lead created', [
                'lead_id'     => $lead->id,
                'source_id'   => $sourceId,
                'campaign_id' => $campaign?->id,
                'product_id'  => $product?->id,
                'phone'       => $phone,
                'action'      => 'lead_created',
            ]);

            // ── 7. Auto-assign lead ───────────────────────────────────────────────
            $assignedUser = $this->assignmentService->autoAssign($lead);

            if ($assignedUser) {
                Log::info('Gallabox Webhook: lead auto-assigned', [
                    'lead_id'     => $lead->id,
                    'assigned_to' => $assignedUser->id,
                ]);
            }

            return response()->json([
                'status'  => 'success',
                'message' => 'Lead created successfully',
                'lead_id' => $lead->id,
            ], 200);

        } catch (\Exception $e) {
            Log::error('Gallabox Webhook Error: ' . $e->getMessage(), [
                'source_id' => $sourceId,
                'trace'     => substr($e->getTraceAsString(), 0, 1000),
            ]);

            return response()->json([
                'status'  => 'error',
                'message' => 'Internal error processing webhook',
            ], 200);
        }
    }

    // ─────────────────────────────────────────────────────────────────────────
    // Campaign resolution
    // ─────────────────────────────────────────────────────────────────────────

    /**
     * Find a campaign whose campaign_id matches $sourceId.
     *
     * The campaigns.campaign_id column was changed to TEXT and may store:
     *   - A plain string: "120246609716460297"
     *   - A JSON array:   ["120246609716460297"]
     *
     * We try an exact match first, then a JSON-CONTAINS / LIKE fallback.
     *
     * @param  string $sourceId
     * @return Campaign|null
     */
    protected function findCampaignBySourceId(string $sourceId): ?Campaign
    {
        // 1. Exact string match (most common case)
        $campaign = Campaign::where('campaign_id', $sourceId)->first();

        if ($campaign) {
            return $campaign;
        }

        // 2. JSON array stored as text: ["120246609716460297"]
        //    Try JSON_CONTAINS (MySQL/MariaDB native)
        try {
            $campaign = Campaign::whereRaw(
                'JSON_CONTAINS(campaign_id, ?)',
                [json_encode($sourceId)]
            )->first();

            if ($campaign) {
                return $campaign;
            }
        } catch (\Throwable) {
            // JSON_CONTAINS may fail on non-JSON values — fall through to LIKE
        }

        // 3. LIKE fallback: covers both `"120246..."` and `["120246..."]`
        $campaign = Campaign::where('campaign_id', 'LIKE', '%' . $sourceId . '%')->first();

        return $campaign;
    }

    // ─────────────────────────────────────────────────────────────────────────
    // WhatsApp Form Body Parser
    // ─────────────────────────────────────────────────────────────────────────

    /**
     * Parse a structured WhatsApp form response body into key→value pairs.
     *
     * Expects lines in the format:  "Label?: Value"
     * Skips the common greeting sentence.
     */
    protected function parseFormBody(string $body): array
    {
        $lines  = preg_split('/\r?\n/', trim($body));
        $result = [];

        foreach ($lines as $line) {
            $line = trim($line);

            if ($line === '' || stripos($line, 'filled out your form') !== false) {
                continue;
            }

            $colonPos = strpos($line, ':');
            if ($colonPos === false) {
                continue;
            }

            $label = trim(substr($line, 0, $colonPos));
            $value = trim(substr($line, $colonPos + 1));

            if ($label !== '' && $value !== '') {
                $result[$label] = $value;
            }
        }

        return $result;
    }

    /**
     * Map raw label→value pairs to normalised lead field keys.
     *
     * Keys like 'name', 'phone', 'email', 'city' map to lead columns.
     * All others end up in additional_data.
     */
    protected function mapFormDataToLead(array $formData): array
    {
        $mapped = [];

        $fieldMap = [
            'full name'               => 'name',
            'name'                    => 'name',
            'phone'                   => 'phone',
            'phone number'            => 'phone',
            'mobile'                  => 'phone',
            'email'                   => 'email',
            'city'                    => 'city',
            'type of finance'         => 'finance_business_type',
            'finance business'        => 'finance_business_type',
            'how many customers'      => 'monthly_customers',
            'customers do you manage' => 'monthly_customers',
            'collection method'       => 'current_collection_method',
            'current collection'      => 'current_collection_method',
            'collection agents'       => 'collection_agents',
            'number of collection'    => 'collection_agents',
        ];

        foreach ($formData as $label => $value) {
            $lowerLabel = strtolower($label);
            $targetKey  = null;

            foreach ($fieldMap as $keyword => $key) {
                if (str_contains($lowerLabel, $keyword)) {
                    $targetKey = $key;
                    break;
                }
            }

            if ($targetKey) {
                $mapped[$targetKey] = $value;
            }
        }

        return $mapped;
    }

    /**
     * Build the additional_data array — excludes standard lead column fields
     * (name, phone, email, city) and folds in any unmapped raw labels.
     */
    protected function buildAdditionalData(array $formData): array
    {
        if (empty($formData)) {
            return [];
        }

        $leadColumnKeys = ['name', 'phone', 'email', 'city'];
        $mapped         = $this->mapFormDataToLead($formData);
        $additional     = array_diff_key($mapped, array_flip($leadColumnKeys));

        foreach ($formData as $label => $value) {
            $lowerLabel = strtolower($label);
            $isContact  = false;

            foreach (['full name', 'name', 'phone', 'mobile', 'email', 'city'] as $skip) {
                if (str_contains($lowerLabel, $skip)) {
                    $isContact = true;
                    break;
                }
            }

            if (!$isContact) {
                $key = trim(preg_replace('/[^a-z0-9]+/', '_', $lowerLabel), '_');
                if (!isset($additional[$key])) {
                    $additional[$key] = $value;
                }
            }
        }

        return $additional;
    }

    // ─────────────────────────────────────────────────────────────────────────
    // Payload extraction helpers
    // ─────────────────────────────────────────────────────────────────────────

    /**
     * Recursively search the payload for a referral source_id.
     */
    protected function extractSourceId(array $payload): ?string
    {
        if (isset($payload['whatsapp']['referral']['source_id'])) {
            return (string) $payload['whatsapp']['referral']['source_id'];
        }

        foreach ($payload as $value) {
            if (is_array($value)) {
                $found = $this->extractSourceId($value);
                if ($found) {
                    return $found;
                }
            }
        }

        return null;
    }

    /**
     * Deep-search the payload for contact fields (phone, name, email, etc.)
     * and referral metadata (source_url, ad_name, utm_medium).
     */
    protected function extractLeadData(array $payload): array
    {
        $nodesToCheck = $this->findRelevantNodes($payload);

        $collected = [
            'name'       => null,
            'phone'      => null,
            'email'      => null,
            'city'       => null,
            'location'   => null,
            'notes'      => null,
            'language'   => null,
            'source_id'  => null,
            'source_url' => null,
            'utm_medium' => null,
            'ad_name'    => null,
        ];

        foreach ($nodesToCheck as $node) {
            // Phone — prefer whatsapp.from, avoid nodes that also have an 'id' (contactId)
            if (!$collected['phone']) {
                if (isset($node['whatsapp']['from'])) {
                    $phone = $node['whatsapp']['from'];
                } elseif (isset($node['from']) && !isset($node['id'])) {
                    $phone = $node['from'];
                } else {
                    $phone = $node['phone'] ?? $node['phoneNumber'] ?? $node['whatsappNumber'] ?? null;

                    if (!$phone && isset($node['formattedPhone'][0]['phoneNumber'])) {
                        $phone = $node['formattedPhone'][0]['phoneNumber'];
                    }
                }

                if ($phone) {
                    $collected['phone'] = $this->normalizePhone($phone);
                }
            }

            if (!$collected['name']) {
                $collected['name'] = $node['name'] ?? $node['fullName'] ?? $node['contact']['name'] ?? null;
            }

            if (!$collected['email']) {
                $email = $node['email'] ?? null;
                $collected['email'] = is_array($email) ? ($email[0] ?? null) : $email;
            }

            if (!$collected['city'])
                $collected['city'] = $node['city'] ?? null;
            if (!$collected['location'])
                $collected['location'] = $node['location'] ?? $node['address'] ?? null;
            if (!$collected['language'])
                $collected['language'] = $node['language'] ?? $node['lang'] ?? null;

            // Referral metadata
            if (isset($node['whatsapp']['referral'])) {
                $referral = $node['whatsapp']['referral'];
                if (!$collected['source_id'])
                    $collected['source_id'] = $referral['source_id'] ?? null;
                if (!$collected['source_url'])
                    $collected['source_url'] = $referral['source_url'] ?? null;
                if (!$collected['ad_name'])
                    $collected['ad_name'] = $referral['headline'] ?? null;

                if ($collected['source_url'] && !$collected['utm_medium']) {
                    $lower = strtolower($collected['source_url']);
                    if (str_contains($lower, 'facebook.com')) {
                        $collected['utm_medium'] = 'facebook';
                    } elseif (str_contains($lower, 'instagram.com')) {
                        $collected['utm_medium'] = 'instagram';
                    }
                }
            }
        }

        // Final phone fallback
        if (!$collected['phone'] && isset($payload['whatsapp']['from'])) {
            $collected['phone'] = $this->normalizePhone($payload['whatsapp']['from']);
        }

        return $collected;
    }

    /**
     * Identify payload nodes that likely contain contact / lead data.
     */
    protected function findRelevantNodes($data): array
    {
        $nodes = [];
        if (!is_array($data)) {
            return $nodes;
        }

        $keys = ['name', 'phone', 'email', 'contact', 'payload', 'request', 'data', 'whatsapp', 'sender'];
        foreach ($keys as $key) {
            if (isset($data[$key])) {
                $nodes[] = $data;
                break;
            }
        }

        foreach ($data as $value) {
            if (is_array($value)) {
                $nodes = array_merge($nodes, $this->findRelevantNodes($value));
            }
        }

        return $nodes;
    }

    /**
     * Normalise a phone number to digits only, stripping the Indian country code (91).
     */
    protected function normalizePhone($phone): ?string
    {
        if (!$phone || is_array($phone)) {
            $phone = is_array($phone) && !empty($phone) ? $phone[0] : null;
        }

        if (!$phone || (!is_string($phone) && !is_numeric($phone))) {
            return null;
        }

        $phone = preg_replace('/\D/', '', (string) $phone);

        if (strlen($phone) > 10 && substr($phone, 0, 2) === '91') {
            $phone = substr($phone, 2);
        }

        return (strlen($phone) >= 10) ? $phone : null;
    }

    /**
     * Find existing (including soft-deleted) lead by phone or email.
     *
     * Force-deletes soft-deleted matches so the webhook can recreate them fresh.
     */
    protected function findExistingLead(array $leadData): ?Lead
    {
        $phone = $leadData['phone'] ?? null;
        $email = $leadData['email'] ?? null;

        if (!$phone && !$email) {
            return null;
        }

        $query = Lead::withTrashed();

        if ($phone) {
            $query->where(function ($q) use ($phone) {
                $q->where('phone', $phone);
            });
        }

        if ($email) {
            $query->orWhere('email', $email);
        }

        $existingLead = $query->first();

        if ($existingLead && $existingLead->trashed()) {
            $existingLead->forceDelete();
            return null;
        }

        return $existingLead;
    }
}
