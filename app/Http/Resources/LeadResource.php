<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class LeadResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'full_name' => $this->full_name,
            'phone' => $this->phone,
            'email' => $this->email,
            'source_platform' => ucfirst($this->source_platform),
            'source_icon' => (function () {
                static $settings = null;
                if ($settings === null) {
                    $settings = \App\Models\AppSetting::getSettings();
                }

                $iconPath = match (strtolower($this->source_platform)) {
                    'facebook' => $settings->facebook_icon_url,
                    'google' => $settings->google_icon_url,
                    'instagram' => $settings->instagram_icon_url,
                    'whatsapp' => $settings->whatsapp_icon_url,
                    'website' => $settings->website_icon_url,
                    'referral' => $settings->referral_icon_url,
                    default => $settings->other_icon_url,
                };

                return $iconPath ? url($iconPath) : null;
            })(),
            'campaign_name' => $this->campaign_name ?? 'N/A',
            'utm_source' => $this->utm_source,
            'utm_medium' => $this->utm_medium,
            'utm_campaign' => $this->utm_campaign,
            'lead_status_id' => $this->lead_status_id,
            'sub_status_id' => $this->sub_status_id,
            'language_id' => $this->language_id,
            'status' => $this->when($this->relationLoaded('status') || $this->status, [
                'id' => $this->status?->id,
                'name' => $this->status?->name,
                'color' => $this->status?->color,
            ]),
            'sub_status' => $this->when($this->relationLoaded('subStatus') || $this->subStatus, [
                'id' => $this->subStatus?->id,
                'name' => $this->subStatus?->name,
                'color' => $this->subStatus?->color,
            ]),
            'lead_stage' => $this->status?->name ?? 'Unknown', // Keep for backward compatibility if needed, but ideally mobile app should switch to 'status' object
            'priority' => $this->priority,
            'first_call_diff' => (function () {
                $firstCall = $this->firstCallLog;
                if (!$firstCall || !$firstCall->called_at) return null;
                $diffSeconds = $this->created_at->diffInSeconds($firstCall->called_at);
                $h = floor($diffSeconds / 3600);
                $m = floor(($diffSeconds % 3600) / 60);
                $s = $diffSeconds % 60;
                if ($h > 0) return "{$h}h {$m}m";
                if ($m > 0) return "{$m}m {$s}s";
                return "{$s}s";
            })(),
            'assigned_to' => $this->when($this->relationLoaded('assignedUser') || $this->assignedUser, [
                'id' => $this->assignedUser?->id,
                'name' => $this->assignedUser?->name,
                'email' => $this->assignedUser?->email,
                'assigned_since' => $this->assigned_at?->format('Y-m-d H:i:s'),
                'reassigned_at' => $this->reassigned_at?->format('Y-m-d H:i:s'),
            ]),
            'location' => [
                'city' => $this->city,
                'state' => $this->state,
                'country' => $this->country,
                'pincode' => $this->pincode,
                'language' => $this->language,
                'language_id' => $this->language_id,
            ],
            'whatsapp_welcome_message' => (function () {
                static $msgSettings = null;
                if ($msgSettings === null) {
                    $msgSettings = \App\Models\AppSetting::getSettings();
                }
                return $msgSettings->default_whatsapp_message;
            })(),
            'interested_product' => $this->interested_product,
            'notes' => $this->notes,
            'description' => $this->description,
            'ticket_size' => $this->ticket_size,
            'additional_data' => $this->additional_data,

            // Block status
            'is_blocked' => (bool) $this->is_blocked,
            'blocked_at' => $this->blocked_at?->format('Y-m-d H:i:s'),
            'block_reason' => $this->block_reason,

            // Report status
            'is_reported' => (bool) $this->is_reported,
            'reported_at' => $this->reported_at?->format('Y-m-d H:i:s'),
            'report_reason' => $this->report_reason,
            'report_category' => $this->report_category,

            // Contact saved status
            'is_contact_saved' => (bool) $this->is_contact_saved,

            // Proper lead status
            'is_proper' => (bool) $this->is_proper,

            // Outsource status & team
            'is_outsource' => (bool) $this->is_outsource,
            'team_id' => $this->team_id,

            'device_type' => $this->device_type,
            'ip_address' => $this->ip_address,
            'days_old' => $this->days_since_creation,
            'is_overdue' => $this->isOverdue(),
            'last_follow_up' => $this->when($this->relationLoaded('lastFollowUp') || $this->lastFollowUp, [
                'date' => $this->lastFollowUp?->follow_up_date,
                'notes' => $this->lastFollowUp?->notes,
                'status' => $this->lastFollowUp?->status,
            ]),
            'attachments' => $this->when($this->relationLoaded('attachments'), [
                'count' => $this->attachments?->count() ?? 0,
                'items' => LeadAttachmentResource::collection($this->attachments),
            ]),
            'created_at' => $this->created_at->format('Y-m-d H:i:s'),
            'updated_at' => $this->updated_at->format('Y-m-d H:i:s'),
        ];
    }
}
