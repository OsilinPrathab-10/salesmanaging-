<?php

namespace App\Services;

use App\Models\MetaCredential;
use App\Models\MetaFormMapping;
use App\Models\Campaign;
use App\Models\Lead;
use App\Services\LeadAssignmentService;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Exception;

class MetaLeadAdsService
{
    protected $credentials;
    protected $apiVersion;
    protected $baseUrl;
    protected $assignmentService;

    public function __construct(LeadAssignmentService $assignmentService)
    {
        $this->credentials = MetaCredential::getActive();
        $this->apiVersion = config('services.meta.api_version', 'v18.0');
        $this->baseUrl = "https://graph.facebook.com/{$this->apiVersion}";
        $this->assignmentService = $assignmentService;
    }

    /**
     * Fetch lead data from Meta Graph API
     */
    public function fetchLead(string $leadgenId): ?array
    {
        if (!$this->credentials) {
            Log::error('Meta credentials not configured');
            return null;
        }

        try {
            $response = Http::get("{$this->baseUrl}/{$leadgenId}", [
                'access_token' => $this->credentials->page_access_token,
                'fields' => 'id,created_time,ad_id,ad_name,form_id,field_data,platform,campaign_id,campaign_name'
            ]);

            if ($response->successful()) {
                $data = $response->json();
                Log::channel('meta')->info('Meta Lead Data fetched successfully', [
                    'leadgen_id' => $leadgenId,
                    'data' => $data
                ]);
                return $data;
            }

            Log::error('Failed to fetch lead from Meta', [
                'leadgen_id' => $leadgenId,
                'response' => $response->json()
            ]);

            return null;
        } catch (Exception $e) {
            Log::error('Exception fetching lead from Meta', [
                'leadgen_id' => $leadgenId,
                'error' => $e->getMessage()
            ]);

            return null;
        }
    }

    /**
     * Transform Meta lead data to application lead schema
     */
    public function transformLeadData(array $metaLead, ?Campaign $campaign = null): array
    {
        $leadData = [
            'facebook_leadgen_id' => $metaLead['id'],
            'source_platform' => $this->mapPlatform($metaLead['platform'] ?? 'facebook'),
            'ad_name' => $metaLead['ad_name'] ?? null,
        ];

        // If campaign is provided, associate it
        if ($campaign) {
            $leadData['campaign_id'] = $campaign->id;
            $leadData['campaign_name'] = $campaign->name;

            // Auto-fill product_id if not in Meta data
            if (empty($leadData['product_id']) && $campaign->product_id) {
                $leadData['product_id'] = $campaign->product_id;
            }

            // Propagate team_id from campaign and flag as outsource if team is set
            if ($campaign->team_id) {
                $leadData['team_id'] = $campaign->team_id;
                $leadData['is_outsource'] = true;
            }
        }

        // Get form ID and fetch mappings
        $formId = $metaLead['form_id'] ?? null;
        $mappings = [];

        if ($formId) {
            $mappings = MetaFormMapping::getMappingsForForm($formId);
        }

        // Process field_data array from Meta
        $additionalData = [];
        if (isset($metaLead['field_data']) && is_array($metaLead['field_data'])) {
            foreach ($metaLead['field_data'] as $field) {
                $fieldName = $field['name'] ?? null;
                $fieldValue = $field['values'][0] ?? null;

                if (!$fieldName || $fieldValue === null) {
                    continue;
                }

                // Sanitize the field value (handles Meta test lead placeholders & length limits)
                $fieldValue = $this->sanitizeFieldValue($fieldName, $fieldValue);

                // Check if we have a custom mapping
                if (isset($mappings[$fieldName])) {
                    $mapping = $mappings[$fieldName];
                    $leadFieldName = $mapping['lead_field'];

                    // Apply transformation if specified
                    if ($mapping['transformation']) {
                        $fieldValue = $this->applyTransformation($fieldValue, $mapping['transformation']);
                    }

                    $leadData[$leadFieldName] = $fieldValue;
                } else {
                    // Use default mapping based on common field names
                    $leadData = $this->applyDefaultMapping($fieldName, $fieldValue, $leadData);
                    
                    // Add to additional_data if not a standard field
                    $defaultMappings = ['full_name', 'first_name', 'last_name', 'email', 'phone_number', 'phone', 'city', 'state', 'country', 'zip_code', 'street_address'];
                    if (!in_array(strtolower($fieldName), $defaultMappings)) {
                        $additionalData[$fieldName] = $fieldValue;
                    }
                }
            }
        }
        
        if (!empty($additionalData)) {
            $leadData['additional_data'] = $additionalData;
        }

        // Set default values if not provided
        $leadData['lead_status_id'] = $leadData['lead_status_id'] ?? \App\Models\LeadStatus::where('slug', 'new')->value('id') ?? 1;
        $leadData['priority'] = $leadData['priority'] ?? 'medium';

        return $leadData;
    }

    /**
     * Apply default field mapping for common Meta form fields
     */
    protected function applyDefaultMapping(string $metaField, $value, array $leadData): array
    {
        $defaultMappings = [
            'full_name' => 'full_name',
            'first_name' => 'full_name', // Will be combined if last_name exists
            'last_name' => 'full_name',
            'email' => 'email',
            'phone_number' => 'phone',
            'phone' => 'phone',
            'city' => 'city',
            'state' => 'state',
            'country' => 'country',
            'zip_code' => 'location',
            'street_address' => 'location',
        ];

        $metaFieldLower = strtolower($metaField);

        // Handle name combination
        if ($metaFieldLower === 'first_name') {
            $leadData['_temp_first_name'] = $value;
            if (isset($leadData['_temp_last_name'])) {
                $leadData['full_name'] = trim($value . ' ' . $leadData['_temp_last_name']);
            }
        } elseif ($metaFieldLower === 'last_name') {
            $leadData['_temp_last_name'] = $value;
            if (isset($leadData['_temp_first_name'])) {
                $leadData['full_name'] = trim($leadData['_temp_first_name'] . ' ' . $value);
            }
        } elseif (isset($defaultMappings[$metaFieldLower])) {
            $leadData[$defaultMappings[$metaFieldLower]] = $value;
        }

        return $leadData;
    }

    /**
     * Sanitize a field value from Meta, handling test lead placeholders and length limits
     *
     * Meta test leads send values like: "<test lead: dummy data for phone>"
     * These are too long for some DB columns and contain angle brackets.
     * For production leads, we still enforce DB column length limits.
     */
    protected function sanitizeFieldValue(string $fieldName, string $value): string
    {
        // Detect Meta test lead dummy values (e.g. "<test lead: dummy data for phone>")
        if (preg_match('/^<test lead:/i', $value)) {
            // Return a recognisable placeholder that fits any column
            return 'TEST_LEAD_' . strtoupper($fieldName);
        }

        $fieldLower = strtolower($fieldName);

        // Enforce DB column length limits per field type
        $maxLengths = [
            'phone' => 20,
            'phone_number' => 20,
            'full_name' => 255,
            'first_name' => 100,
            'last_name' => 100,
            'email' => 255,
            'city' => 255,
            'state' => 255,
            'country' => 255,
            'zip_code' => 20,
        ];

        if (isset($maxLengths[$fieldLower])) {
            $value = substr($value, 0, $maxLengths[$fieldLower]);
        }

        // Strip Indian country code prefix (+91 or 91) from phone fields
        if (in_array($fieldLower, ['phone', 'phone_number'])) {
            $value = trim($value);
            // Remove non-digit characters except leading +
            $digitsOnly = preg_replace('/[^\d]/', '', $value);
            // If the number starts with 91 and has more than 10 digits, strip the 91 prefix
            if (strlen($digitsOnly) > 10 && str_starts_with($digitsOnly, '91')) {
                $value = substr($digitsOnly, 2);
            }
        }

        return trim($value);
    }

    /**
     * Apply transformation to field value
     */
    protected function applyTransformation($value, string $transformation)
    {
        return match ($transformation) {
            'lowercase' => strtolower($value),
            'uppercase' => strtoupper($value),
            'trim' => trim($value),
            'phone_cleanup' => preg_replace('/[^0-9]/', '', $value),
            default => $value,
        };
    }

    /**
     * Map Meta platform to application platform enum
     */
    protected function mapPlatform(string $metaPlatform): string
    {
        $platformMap = [
            'facebook' => 'facebook',
            'instagram' => 'instagram',
            'messenger' => 'facebook',
        ];

        return $platformMap[strtolower($metaPlatform)] ?? 'facebook';
    }

    /**
     * Create or update lead from Meta data
     */
    public function createOrUpdateLead(array $metaLead, ?Campaign $campaign = null): ?Lead
    {
        try {
            $leadData = $this->transformLeadData($metaLead, $campaign);

            // Remove temporary name fields
            unset($leadData['_temp_first_name'], $leadData['_temp_last_name']);

            // Check for existing lead by facebook_leadgen_id (including deleted ones)
            $existingLead = Lead::withTrashed()->where('facebook_leadgen_id', $leadData['facebook_leadgen_id'])->first();

            if ($existingLead) {
                if ($existingLead->trashed()) {
                    // Soft-deleted → force-delete and allow fresh creation
                    $existingLead->forceDelete();
                } else {
                    Log::info('Meta lead re-entry: existing lead detected, re-assigning to same user', [
                        'leadgen_id' => $leadData['facebook_leadgen_id'],
                        'lead_id'    => $existingLead->id,
                    ]);

                    return $this->assignmentService->handleReturningLead($existingLead, [
                        'facebook_leadgen_id' => $leadData['facebook_leadgen_id'],
                        'campaign_id'   => $leadData['campaign_id']   ?? $existingLead->campaign_id,
                        'campaign_name' => $leadData['campaign_name'] ?? $existingLead->campaign_name,
                        'product_id'    => $leadData['product_id']    ?? $existingLead->product_id,
                        'ad_name'       => $leadData['ad_name']       ?? $existingLead->ad_name,
                        'team_id'       => $leadData['team_id']       ?? $existingLead->team_id,
                        'is_outsource'  => $leadData['is_outsource']  ?? $existingLead->is_outsource,
                    ]);
                }
            }

            if (isset($leadData['phone'])) {
                $phoneLead = Lead::withTrashed()->where('phone', $leadData['phone'])->first();
                if ($phoneLead) {
                    if ($phoneLead->trashed()) {
                        $phoneLead->forceDelete();
                    } else {
                        Log::info('Meta Webhook: Lead re-entry detected via phone. Re-assigning to same user.', [
                            'phone'          => $leadData['phone'],
                            'existing_lead_id' => $phoneLead->id,
                        ]);

                        return $this->assignmentService->handleReturningLead($phoneLead, [
                            'facebook_leadgen_id' => $leadData['facebook_leadgen_id'],
                            'campaign_id'   => $leadData['campaign_id']   ?? $phoneLead->campaign_id,
                            'campaign_name' => $leadData['campaign_name'] ?? $phoneLead->campaign_name,
                            'product_id'    => $leadData['product_id']    ?? $phoneLead->product_id,
                            'ad_name'       => $leadData['ad_name']       ?? $phoneLead->ad_name,
                            'team_id'       => $leadData['team_id']       ?? $phoneLead->team_id,
                            'is_outsource'  => $leadData['is_outsource']  ?? $phoneLead->is_outsource,
                        ]);
                    }
                }
            }

            // Create new lead
            $lead = Lead::create($leadData);

            // Trigger auto-assignment
            $this->assignmentService->autoAssign($lead);

            Log::info('Lead created from Meta', [
                'lead_id' => $lead->id,
                'leadgen_id' => $lead->facebook_leadgen_id
            ]);

            return $lead;
        } catch (Exception $e) {
            Log::error('Failed to create lead from Meta data', [
                'meta_lead' => $metaLead,
                'error' => $e->getMessage()
            ]);

            return null;
        }
    }

    /**
     * Verify webhook signature
     */
    public function verifySignature(string $signature, string $payload): bool
    {
        if (!$this->credentials) {
            return false;
        }

        $expectedSignature = 'sha256=' . hash_hmac('sha256', $payload, $this->credentials->app_secret);

        return hash_equals($expectedSignature, $signature);
    }

    /**
     * Test API connection
     */
    public function testConnection(): array
    {
        if (!$this->credentials) {
            return [
                'success' => false,
                'message' => 'Meta credentials not configured'
            ];
        }

        try {
            $response = Http::get("{$this->baseUrl}/me", [
                'access_token' => $this->credentials->page_access_token,
                'fields' => 'id,name'
            ]);

            if ($response->successful()) {
                return [
                    'success' => true,
                    'message' => 'Connection successful',
                    'data' => $response->json()
                ];
            }

            return [
                'success' => false,
                'message' => 'Failed to connect to Meta API',
                'error' => $response->json()
            ];
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => 'Exception during connection test',
                'error' => $e->getMessage()
            ];
        }
    }

    /**
     * Find campaign by Meta campaign ID and sync campaign data from the lead payload.
     *
     * Looks up an existing Campaign record whose `campaign_id` column matches the
     * Meta campaign ID returned by the Graph API.  When found, it refreshes
     * mutable campaign fields (name, facebook_form_id, platform) with the latest
     * values from the Meta lead so the local record stays up-to-date.
     *
     * @param  string      $metaCampaignId  The campaign_id value from the Meta lead payload.
     * @param  array       $metaLead        The full lead payload returned by fetchLead().
     * @return Campaign|null
     */
    public function findCampaignByFormId(?string $metaCampaignId, array $metaLead = []): ?Campaign
    {
        $campaign = null;

        if ($metaCampaignId) {
            // Match exactly, or within a JSON array/comma-separated string
            $campaign = Campaign::where('campaign_id', $metaCampaignId)
                ->orWhere('campaign_id', 'LIKE', '%' . $metaCampaignId . '%')
                ->first();
        }

        // Fallback to ad_id if campaign_id is not found or not provided by Meta
        if (!$campaign && !empty($metaLead['ad_id'])) {
            $campaign = Campaign::where('facebook_form_id', $metaLead['ad_id'])
                ->orWhere('facebook_form_id', 'LIKE', '%' . $metaLead['ad_id'] . '%')
                ->first();
            
            if ($campaign) {
                Log::info('Meta: Campaign found using fallback ad_id', [
                    'ad_id' => $metaLead['ad_id'],
                    'campaign_id' => $campaign->id
                ]);
            }
        }

        if (!$campaign) {
            Log::warning('Meta: No campaign found', [
                'meta_campaign_id' => $metaCampaignId,
                'ad_id' => $metaLead['ad_id'] ?? null
            ]);
            return null;
        }

        // Sync campaign data from the Meta lead payload
        $updateData = [];

        if (!empty($metaLead['campaign_name']) && $campaign->name !== $metaLead['campaign_name']) {
            $updateData['name'] = $metaLead['campaign_name'];
        }

        if (!empty($metaLead['ad_id']) && $campaign->facebook_form_id !== $metaLead['ad_id']) {
            $updateData['facebook_form_id'] = $metaLead['ad_id'];
        }

        if (!empty($metaLead['platform'])) {
            $mappedPlatform = $this->mapPlatform($metaLead['platform']);
            if ($campaign->platform !== $mappedPlatform) {
                $updateData['platform'] = $mappedPlatform;
            }
        }

        if (!empty($updateData)) {
            $campaign->update($updateData);
            $campaign->refresh();

            Log::info('Meta: Campaign data synced from lead payload', [
                'campaign_id'      => $campaign->id,
                'meta_campaign_id' => $metaCampaignId,
                'updated_fields'   => array_keys($updateData),
            ]);
        }

        return $campaign;
    }
}
