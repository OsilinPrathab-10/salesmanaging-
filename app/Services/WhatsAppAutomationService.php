<?php

namespace App\Services;

use App\Models\Lead;
use App\Models\FollowUp;
use App\Models\WhatsappAutomation;
use App\Services\GallaboxService;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class WhatsAppAutomationService
{
    protected $gallaboxService;

    public function __construct(GallaboxService $gallaboxService)
    {
        $this->gallaboxService = $gallaboxService;
    }

    /**
     * Trigger automation based on event
     * 
     * @param string $event Event name (e.g., 'lead_created', 'follow_up_due')
     * @param Lead $lead Lead model
     * @param array $additionalData Additional data for condition matching and variables
     * @return array Results of triggered automations
     */
    public function triggerAutomation($event, $lead, $additionalData = [])
    {
        try {
            // Get active automations for this event
            $automations = WhatsappAutomation::getActiveForEvent($event);

            Log::info("[WhatsApp] triggerAutomation called", [
                'event' => $event,
                'lead_id' => $lead->id ?? null,
                'automations_found' => $automations->count(),
            ]);

            if ($automations->isEmpty()) {
                Log::warning("[WhatsApp] No ACTIVE automations found for event: {$event}. Check whatsapp_automations.is_active in DB.");
                return ['success' => true, 'triggered' => 0];
            }

            $results = [];
            $triggered = 0;

            foreach ($automations as $automation) {
                // Build condition-matching data (lead fields + extra data)
                $conditionData = array_merge([
                    'source_platform' => $lead->source_platform,
                    'lead_status_id' => $lead->lead_status_id,
                    'product_id' => $lead->product_id,
                ], $additionalData);

                Log::info("[WhatsApp] Checking automation '{$automation->name}'", [
                    'automation_id' => $automation->id,
                    'template' => $automation->template_name,
                    'event' => $event,
                    'conditions' => $automation->conditions,
                    'condition_data' => $conditionData,
                ]);

                if (!$automation->matchesConditions($conditionData)) {
                    Log::warning("[WhatsApp] SKIPPED automation '{$automation->name}' — conditions NOT met.", [
                        'automation_id' => $automation->id,
                        'stored_conditions' => $automation->conditions,
                        'data_passed' => $conditionData,
                        'hint' => 'Edit the automation conditions in Admin > WhatsApp Settings to fix this.',
                    ]);
                    continue;
                }

                Log::info("[WhatsApp] Conditions met for '{$automation->name}' — sending message.");

                // Build template variables
                $variables = $this->buildVariables($lead, $automation, $additionalData);

                // Send (delay_minutes scheduling is TODO — currently always sends immediately)
                $result = $this->sendAutomationMessage($lead, $automation, $variables);
                $results[] = $result;

                if ($result['success']) {
                    $triggered++;
                    Log::info("[WhatsApp] Successfully sent '{$automation->template_name}' to lead #{$lead->id}");
                } else {
                    Log::error("[WhatsApp] Failed to send '{$automation->template_name}' to lead #{$lead->id}", [
                        'error' => $result['error'] ?? $result['message'] ?? 'Unknown',
                    ]);
                }
            }

            return [
                'success' => true,
                'triggered' => $triggered,
                'results' => $results,
            ];

        } catch (\Exception $e) {
            Log::error("[WhatsApp] Exception in triggerAutomation for event '{$event}': " . $e->getMessage(), [
                'lead_id' => $lead->id ?? null,
                'trace' => substr($e->getTraceAsString(), 0, 500),
            ]);

            return [
                'success' => false,
                'error' => $e->getMessage(),
            ];
        }
    }

    /**
     * Send automation message
     * 
     * @param Lead $lead
     * @param WhatsappAutomation $automation
     * @param array $variables
     * @return array
     */
    protected function sendAutomationMessage($lead, $automation, $variables)
    {
        Log::info("Sending automation message", [
            'automation' => $automation->name,
            'template' => $automation->template_name,
            'lead_id' => $lead->id,
            'variables' => $variables,
            'has_image' => !empty($automation->image_path),
        ]);

        // Resolve the stored image path to a full public HTTPS URL.
        // On production (sales.slpe.in) this generates: https://sales.slpe.in/storage/...
        // Gallabox fetches this URL server-side to get the image bytes.
        // Do NOT use localhost URLs — Gallabox cannot reach them.
        $imageUrl = $automation->image_path
            ? url(Storage::url($automation->image_path))
            : null;

        return $this->gallaboxService->sendTemplateMessage(
            $lead->phone,
            $automation->template_name,
            $variables,
            $lead->id,
            $imageUrl
        );
    }

    /**
     * Build variables array for template
     * 
     * @param Lead $lead
     * @param WhatsappAutomation $automation
     * @param array $additionalData
     * @return array
     */
    public function buildVariables(\App\Models\Lead $lead, \App\Models\WhatsappAutomation $automation, array $additionalData = [])
    {
        // Load relationships if needed
        if (!$lead->relationLoaded('product')) {
            $lead->load('product');
        }
        if (!$lead->relationLoaded('assignedUser')) {
            $lead->load('assignedUser');
        }

        // Common variables
        $firstName = explode(' ', trim($lead->full_name))[0];
        $companyName = config('app.name', 'Our Company');
        $productName = $lead->product->name ?? $lead->interested_product ?? 'our services';

        // Ensure we don't send completely empty strings to Gallabox as they often reject them
        $userName = trim($lead->assignedUser->name ?? '') ?: 'our team';
        $userPhone = trim($lead->assignedUser->phone ?? '') ?: config('app.support_phone', '9840697692');

        // Build variables based on event type to match actual Gallabox templates
        switch ($automation->trigger_event) {
            case 'lead_created':
                // Template: welcome_message_lead
                // Expects named variables: lead_name, company_name, sales_name, sales_mobile
                return [
                    'lead_name' => $lead->full_name ?: 'Customer',
                    'company_name' => $companyName,
                    'sales_name' => $userName,
                    'sales_mobile' => $userPhone,
                ];

            case 'lead_assigned':
                // Template: lead_new_assigned_with_contact_1
                // Expects named variables: lead_name, user_name, phone
                return [
                    'lead_name' => $lead->full_name,
                    'user_name' => $userName,
                    'phone' => $userPhone,
                ];

            case 'follow_up_due':
                // Template: lead_followup_notification
                // Expects named variables: lead_name, user_name, followup_time, phone
                $followUpTime = $additionalData['follow_up_time'] ?? 'soon';
                return [
                    'lead_name' => $lead->full_name,
                    'user_name' => $userName,
                    'followup_time' => $followUpTime,
                    'phone' => $userPhone,
                ];

            case 'status_changed':
                // Template: lead_interested_update
                // Expects named variables: lead_name, product
                return [
                    'lead_name' => $lead->full_name,
                    'product' => $productName,
                ];

            case 'follow_up_missed':
                // Template: new_lead_alert
                // Expects: full_name, phone_number, user_city, user_pincode, user_callback_timing_title, selected_product
                return [
                    'full_name' => $lead->full_name ?: 'Customer',
                    'phone_number' => $lead->phone ?: '---',
                    'user_city' => 'Not specified',
                    'user_pincode' => '000000',
                    'user_callback_timing_title' => 'ASAP',
                    'selected_product' => $productName,
                ];

            case 'lead_converted':
                // Template: kyc_verified
                // Expects positional: {{1}}
                return [
                    '1' => $lead->full_name,
                ];

            case 'reassigned_lead':
                // Template: lead_reassigned_language_preference
                // Expects named variables: lead_name, sales_name, sales_mobile
                return [
                    'lead_name' => $lead->full_name,
                    'sales_name' => $userName,
                    'sales_mobile' => $userPhone,
                ];

            default:
                // Default variables for other templates
                return [
                    'lead_name' => $lead->full_name,
                    'product' => $productName,
                    'user_name' => $userName,
                    'phone' => $userPhone,
                ];
        }
    }

    /**
     * Send welcome message to new lead
     * 
     * @param Lead $lead
     * @return array
     */
    public function sendWelcomeMessage($lead)
    {
        return $this->triggerAutomation('lead_created', $lead);
    }

    /**
     * Send follow-up reminder
     * 
     * @param FollowUp $followUp
     * @return array
     */
    public function sendFollowUpReminder($followUp)
    {
        $lead = $followUp->lead;

        if (!$lead) {
            return ['success' => false, 'message' => 'Lead not found'];
        }

        // Use scheduled_at (the correct DB column) and handle null safely
        $followUpDate = $followUp->scheduled_at ?? $followUp->created_at;
        $followUpTime = $followUpDate ? $followUpDate->format('M d, Y \a\t h:i A') : 'soon';

        return $this->triggerAutomation('follow_up_due', $lead, [
            'follow_up_time' => $followUpTime,
            'follow_up_id' => $followUp->id,
        ]);
    }

    /**
     * Send status change notification
     * 
     * @param Lead $lead
     * @param int $oldStatusId
     * @param int $newStatusId
     * @return array
     */
    public function sendStatusChangeNotification($lead, $oldStatusId, $newStatusId)
    {
        $newStatus = \App\Models\LeadStatus::find($newStatusId);

        return $this->triggerAutomation('status_changed', $lead, [
            'old_status_id' => $oldStatusId,
            'new_status_id' => $newStatusId,
            // Pass BOTH id and name so condition matching works regardless
            // of how the condition was stored (e.g., 'new_status' => ['Interested', 'Qualified'])
            'new_status' => $newStatus->name ?? '',
            'new_status_slug' => $newStatus->slug ?? '',
            'new_status_name' => $newStatus->name ?? 'Updated',
        ]);
    }

    /**
     * Send missed follow-up alert
     * 
     * @param FollowUp $followUp
     * @return array
     */
    public function sendMissedFollowUpAlert($followUp)
    {
        $lead = $followUp->lead;

        if (!$lead) {
            return ['success' => false, 'message' => 'Lead not found'];
        }

        return $this->triggerAutomation('follow_up_missed', $lead, [
            'follow_up_id' => $followUp->id,
        ]);
    }

    /**
     * Send conversion congratulations
     * 
     * @param Lead $lead
     * @return array
     */
    public function sendConversionCongratulations($lead)
    {
        return $this->triggerAutomation('lead_converted', $lead);
    }

    /**
     * Send lead assignment notification
     * 
     * @param Lead $lead
     * @return array
     */
    public function sendLeadAssignedNotification($lead)
    {
        return $this->triggerAutomation('lead_assigned', $lead);
    }

    public function sendLeadReassignedNotification($lead)
    {
        return $this->triggerAutomation('reassigned_lead', $lead);
    }
}
