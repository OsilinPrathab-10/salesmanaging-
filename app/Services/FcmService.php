<?php

namespace App\Services;

use App\Models\DeviceToken;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;
use App\Models\User;
use App\Notifications\LeadAssignmentNotification;
use App\Notifications\LeadRemovedNotification;
use App\Notifications\SalesTargetNotification;

class FcmService
{
    private string $fcmUrl = 'https://fcm.googleapis.com/v1/projects/{project-id}/messages:send';
    private ?string $accessToken = null;

    /**
     * Send a high-priority message (data or notification+data) to a device.
     *
     * @param string $deviceToken FCM device token
     * @param array $data Data payload to send
     * @param array|null $notification Optional notification payload (title, body)
     * @param string $priority Message priority (high or normal)
     * @return array Response with success status and message ID
     */
    public function sendDataMessage(string $deviceToken, array $data, ?array $notification = null, string $priority = 'high'): array
    {
        try {
            $accessToken = $this->getAccessToken();

            if (!$accessToken) {
                throw new \Exception('Failed to get FCM access token');
            }

            $message = [
                'message' => [
                    'token' => $deviceToken,
                    'data' => $this->convertDataToStrings($data),
                    'android' => [
                        'priority' => 'high',
                        'ttl' => '0s', // Immediate delivery
                    ],
                    'apns' => [
                        'headers' => [
                            'apns-push-type' => 'background',
                            'apns-priority' => '10', // Highest priority to wake device
                        ],
                        'payload' => [
                            'aps' => [
                                'content-available' => 1, // Crucial for background wake-up
                            ],
                        ],
                    ],
                ],
            ];

            if ($notification) {
                $message['message']['notification'] = $notification;
            }

            $response = Http::timeout(15)->withHeaders([
                'Authorization' => 'Bearer ' . $accessToken,
                'Content-Type' => 'application/json',
            ])->post($this->getFcmUrl(), $message);

            if ($response->successful()) {
                $responseData = $response->json();

                return [
                    'success' => true,
                    'message_id' => $responseData['name'] ?? null,
                ];
            }

            Log::error('FCM send failed', [
                'status' => $response->status(),
                'response' => $response->body(),
            ]);

            // If token is unregistered, deactivate it in our database
            if ($response->status() === 404) {
                $errorData = $response->json();
                $isUnregistered = false;

                if (isset($errorData['error']['details'])) {
                    foreach ($errorData['error']['details'] as $detail) {
                        if (isset($detail['errorCode']) && $detail['errorCode'] === 'UNREGISTERED') {
                            $isUnregistered = true;
                            break;
                        }
                    }
                }

                if ($isUnregistered) {
                    DeviceToken::where('device_token', $deviceToken)->update(['is_active' => false]);
                    Log::warning('FCM token detected as UNREGISTERED, deactivating in database', [
                        'token_prefix' => substr($deviceToken, 0, 20) . '...'
                    ]);
                }
            }

            return [
                'success' => false,
                'error' => $response->body(),
            ];

        } catch (\Exception $e) {
            Log::error('FCM exception', [
                'message' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return [
                'success' => false,
                'error' => $e->getMessage(),
            ];
        }
    }

    /**
     * Send alarm scheduling notification to user's device.
     *
     * @param int $userId User ID
     * @param \App\Models\FollowUp $followUp Follow-up instance
     * @return array Response with success status
     */
    public function sendAlarmScheduleNotification(int $userId, $followUp): array
    {
        // Check if lead has Lost status - skip FCM notification but create DB notification
        if ($followUp->lead) {
            $leadStatus = $followUp->lead->status;

            // Check if status is "Mark as Lost" (slug: mark-as-lost) or any child of "Mark as Lost" (parent_id = 8)
            if ($leadStatus && ($leadStatus->slug === 'mark-as-lost' || $leadStatus->parent_id === 8)) {
                Log::info('Skipping FCM alarm notification for Lost lead', [
                    'follow_up_id' => $followUp->id,
                    'lead_id' => $followUp->lead_id,
                    'lead_status' => $leadStatus->name,
                    'lead_status_slug' => $leadStatus->slug,
                ]);

                // Still create database notification so user can see it in-app
                $user = User::find($userId);
                if ($user) {
                    $user->notify(new \App\Notifications\FollowUpAlarmNotification($followUp));
                }

                return [
                    'success' => true,
                    'message' => 'Skipped FCM notification for Lost lead (database notification created)',
                    'skipped' => true,
                ];
            }
        }

        $deviceToken = DeviceToken::forUser($userId)->active()->first();

        // Create Database Notification (even if no device token)
        $user = User::find($userId);
        if ($user) {
            $user->notify(new \App\Notifications\FollowUpAlarmNotification($followUp));
        }

        if (!$deviceToken) {
            return [
                'success' => false,
                'error' => 'No active device token found for user',
            ];
        }

        $data = [
            'type' => 'LEAD_ALARM',
            'lead_id' => $followUp->lead_id ? (string) $followUp->lead_id : '',
            'lead_name' => $followUp->lead?->full_name ?? ($followUp->phone ?? 'Unknown'),
            'mobile' => $followUp->lead?->phone ?? ($followUp->phone ?? ''),
            'followup_time' => $followUp->scheduled_at->format('Y-m-d\TH:i:s'),
            'early_alarm_time' => $followUp->scheduled_at->copy()->subMinutes(10)->format('Y-m-d\TH:i:s'),
            'timezone' => 'Asia/Kolkata',
            'action' => 'SCHEDULE',
            'version' => '1',
            'follow_up_id' => (string) $followUp->id,
            'notes' => $followUp->notes ?? '',
        ];

        $result = $this->sendDataMessage($deviceToken->device_token, $data);

        if ($result['success']) {
            $deviceToken->markAsUsed();
        }

        return $result;
    }

    /**
     * Send a reminder FCM message for an upcoming follow-up.
     * This is intended to be sent near the actual early_alarm_time or alarm_time.
     *
     * @param int $userId User ID
     * @param \App\Models\FollowUp $followUp Follow-up instance
     * @param bool $isEarly Whether this is an early reminder (e.g. 10 mins before)
     * @return array Response
     */
    public function sendFollowUpReminder(int $userId, \App\Models\FollowUp $followUp, bool $isEarly = true): array
    {
        $deviceToken = DeviceToken::forUser($userId)->active()->first();

        if (!$deviceToken) {
            return [
                'success' => false,
                'error' => 'No active device token found for user',
            ];
        }

        $leadName = $followUp->lead?->full_name ?? ($followUp->phone ?? 'Unknown');
        $timeStr = $followUp->scheduled_at->format('h:i A');
        
        $title = $isEarly ? "Upcoming Follow-up in 10 mins" : "Follow-up Now";
        $body = "Follow-up with {$leadName} at {$timeStr}";

        $data = [
            'type' => 'FOLLOW_UP_REMINDER',
            'lead_id' => $followUp->lead_id ? (string) $followUp->lead_id : '',
            'lead_name' => $leadName,
            'mobile' => $followUp->lead?->phone ?? ($followUp->phone ?? ''),
            'follow_up_id' => (string) $followUp->id,
            'scheduled_at' => $followUp->scheduled_at->format('Y-m-d H:i:s'),
            'is_early' => (string) $isEarly,
            'action' => 'TRIGGER',
        ];

        $notification = [
            'title' => $title,
            'body' => $body,
        ];

        $result = $this->sendDataMessage($deviceToken->device_token, $data, $notification);

        if ($result['success']) {
            $deviceToken->markAsUsed();
        }

        return $result;
    }

    /**
     * Send lead assignment notification to user.
     *
     * @param int $userId User ID to notify
     * @param \App\Models\Lead $lead Lead instance
     * @param string $type Type of assignment (ASSIGNED or REASSIGNED)
     * @return array Response
     */
    public function sendLeadAssignmentNotification(int $userId, $lead, string $type = 'ASSIGNED'): array
    {
        $deviceToken = DeviceToken::forUser($userId)->active()->first();

        if (!$deviceToken) {
            // Even if no token, create a DB notification so they see it in-app
            $user = User::find($userId);
            if ($user) {
                $user->notify(new LeadAssignmentNotification($lead, $type));
            }

            return [
                'success' => false,
                'error' => 'No active device token found for user',
            ];
        }

        // Create Database Notification
        $user = User::find($userId);
        if ($user) {
            $user->notify(new LeadAssignmentNotification($lead, $type));
        }

        $data = [
            'type' => $type === 'REASSIGNED' ? 'LEAD_REASSIGNED' : 'LEAD_ASSIGNED',
            'lead_id' => (string) $lead->id,
            'lead_name' => $lead->full_name ?? 'New Lead',
            'phone' => $lead->phone ?? '',
            'source' => $lead->source_platform ?? 'manual',
            'priority' => $lead->priority ?? 'medium',
        ];

        $notification = [
            'title' => $type === 'REASSIGNED' ? 'Lead Reassigned' : 'New Lead Assigned',
            'body' => $type === 'REASSIGNED'
                ? "Lead {$lead->full_name} has been reassigned to you by the admin."
                : "A new lead {$lead->full_name} has been assigned to you.",
        ];

        $result = $this->sendDataMessage($deviceToken->device_token, $data, $notification);

        if ($result['success']) {
            $deviceToken->markAsUsed();
        }

        return $result;
    }

    /**
     * Send bulk lead assignment notification (count only).
     *
     * @param int $userId User ID to notify
     * @param int $count Number of leads reassigned
     * @return array Response
     */
    public function sendBulkLeadAssignmentNotification(int $userId, int $count): array
    {
        $deviceToken = DeviceToken::forUser($userId)->active()->first();
        $user = User::find($userId);

        if ($user) {
             // Create a simplified notification record
             $user->notify(new \App\Notifications\BulkAssignmentNotification($count));
        }

        if (!$deviceToken) {
            return ['success' => false, 'error' => 'No active device token'];
        }

        $data = [
            'type' => 'LEAD_REASSIGNED_BULK',
            'count' => (string)$count,
        ];

        $notification = [
            'title' => 'Bulk Reassignment',
            'body' => "{$count} leads have been reassigned to you by the admin.",
        ];

        $result = $this->sendDataMessage($deviceToken->device_token, $data, $notification);
        if ($result['success']) {
            $deviceToken->markAsUsed();
        }

        return $result;
    }

    /**
     * Notify the PREVIOUS owner that their lead has been reassigned away.
     *
     * @param int    $fromUserId  ID of the user who lost the lead
     * @param mixed  $lead        Lead model instance
     * @param string $toUserName  Name of the new assignee
     */
    public function sendLeadRemovedNotification(int $fromUserId, $lead, string $toUserName): array
    {
        $user = User::find($fromUserId);
        if (!$user) {
            return ['success' => false, 'error' => 'From-user not found'];
        }

        // Always write a DB notification so it shows in-app notification bell
        $user->notify(new LeadRemovedNotification($lead, $toUserName));

        // Also push via FCM if a device token exists
        $deviceToken = DeviceToken::forUser($fromUserId)->active()->first();
        if (!$deviceToken) {
            return ['success' => false, 'error' => 'No active device token for from-user'];
        }

        $data = [
            'type'      => 'LEAD_REMOVED',
            'lead_id'   => (string) $lead->id,
            'lead_name' => $lead->full_name ?? 'Lead',
            'phone'     => $lead->phone ?? '',
            'to_user'   => $toUserName,
        ];

        $notification = [
            'title' => 'Lead Reassigned Away',
            'body'  => "Lead \"{$lead->full_name}\" has been reassigned from you to {$toUserName}.",
        ];

        $result = $this->sendDataMessage($deviceToken->device_token, $data, $notification);

        if ($result['success']) {
            $deviceToken->markAsUsed();
        }

        return $result;
    }

    /**
     * Send sales target notification to user.
     *
     * @param int $userId User ID to notify
     * @param \App\Models\SalesTarget $target Sales target instance
     * @return array Response
     */
    public function sendSalesTargetNotification(int $userId, $target): array
    {
        $deviceToken = DeviceToken::forUser($userId)->active()->first();

        if (!$deviceToken) {
            // Even if no token, create a DB notification so they see it in-app
            $user = User::find($userId);
            if ($user) {
                $user->notify(new SalesTargetNotification($target));
            }

            return [
                'success' => false,
                'error' => 'No active device token found for user',
            ];
        }

        // Create Database Notification
        $user = User::find($userId);
        if ($user) {
            $user->notify(new SalesTargetNotification($target));
        }

        $data = [
            'type' => 'SALES_TARGET_SET',
            'target_id' => (string) $target->id,
            'period' => (string) $target->period_type,
            'target_leads' => (string) $target->target_leads,
            'target_revenue' => (string) $target->target_revenue,
            'start_date' => Carbon::parse($target->start_date)->format('Y-m-d'),
            'end_date' => Carbon::parse($target->end_date)->format('Y-m-d'),
        ];

        $notification = [
            'title' => 'New Sales Target Set',
            'body' => "A new {$target->period_type} target has been set for you.",
        ];

        $result = $this->sendDataMessage($deviceToken->device_token, $data, $notification);

        if ($result['success']) {
            $deviceToken->markAsUsed();
        }

        return $result;
    }

    /**
     * Send lead update notification to assigned user.
     *
     * @param int $userId User ID to notify
     * @param \App\Models\Lead $lead Lead instance
     * @param array $updatedFields Fields that were updated
     * @param string $updatedBy Name of user who updated
     * @return array Response
     */
    public function sendLeadUpdateNotification(int $userId, $lead, array $updatedFields, string $updatedBy): array
    {
        $deviceToken = DeviceToken::forUser($userId)->active()->first();

        // Create Database Notification (even if no device token)
        $user = User::find($userId);
        if ($user) {
            $user->notify(new \App\Notifications\LeadUpdatedNotification($lead, $updatedFields, $updatedBy));
        }

        if (!$deviceToken) {
            return [
                'success' => false,
                'error' => 'No active device token found for user',
            ];
        }

        $fieldsList = implode(', ', array_keys($updatedFields));

        $data = [
            'type' => 'LEAD_UPDATED',
            'lead_id' => (string) $lead->id,
            'lead_name' => $lead->full_name ?? 'Unknown',
            'updated_fields' => json_encode($updatedFields),
            'updated_by' => $updatedBy,
        ];

        $notification = [
            'title' => 'Lead Updated',
            'body' => "Lead {$lead->full_name} was updated. Fields: {$fieldsList}",
        ];

        $result = $this->sendDataMessage($deviceToken->device_token, $data, $notification);

        if ($result['success']) {
            $deviceToken->markAsUsed();
        }

        return $result;
    }

    /**
     * Send follow-up update notification to assigned user.
     *
     * @param int $userId User ID to notify
     * @param \App\Models\FollowUp $followUp Follow-up instance
     * @param string $updatedBy Name of user who updated
     * @return array Response
     */
    public function sendFollowUpUpdateNotification(int $userId, $followUp, string $updatedBy): array
    {
        $deviceToken = DeviceToken::forUser($userId)->active()->first();

        // Create Database Notification (even if no device token)
        $user = User::find($userId);
        if ($user) {
            $user->notify(new \App\Notifications\FollowUpUpdatedNotification($followUp, $updatedBy));
        }

        if (!$deviceToken) {
            return [
                'success' => false,
                'error' => 'No active device token found for user',
            ];
        }

        $leadName = $followUp->lead?->full_name ?? ($followUp->phone ?? 'Unknown');

        $data = [
            'type' => 'FOLLOW_UP_UPDATED',
            'follow_up_id' => (string) $followUp->id,
            'lead_id' => $followUp->lead_id ? (string) $followUp->lead_id : '',
            'lead_name' => $leadName,
            'scheduled_at' => $followUp->scheduled_at->format('Y-m-d H:i:s'),
            'updated_by' => $updatedBy,
        ];

        $notification = [
            'title' => 'Follow-up Updated',
            'body' => "Follow-up for {$leadName} was updated by {$updatedBy}",
        ];

        $result = $this->sendDataMessage($deviceToken->device_token, $data, $notification);

        if ($result['success']) {
            $deviceToken->markAsUsed();
        }

        return $result;
    }

    /**
     * Send bulk notifications to multiple devices.
     *
     * @param array $tokens Array of device tokens
     * @param array $data Data payload
     * @return array Results for each token
     */
    public function sendBulkNotifications(array $tokens, array $data): array
    {
        $results = [];

        foreach ($tokens as $token) {
            $results[$token] = $this->sendDataMessage($token, $data);
        }

        return $results;
    }

    /**
     * Get OAuth2 access token for FCM.
     * 
     * @return string|null Access token
     */
    private function getAccessToken(): ?string
    {
        if ($this->accessToken) {
            return $this->accessToken;
        }

        try {
            $credentialsPath = config('fcm.credentials_path');

            if (!file_exists($credentialsPath)) {
                Log::error('FCM credentials file not found', ['path' => $credentialsPath]);
                return null;
            }

            $content = file_get_contents($credentialsPath);
            $credentials = json_decode($content, true);

            if ($credentials === null) {
                Log::error('FCM credentials JSON decode failed', [
                    'error' => json_last_error_msg(),
                    'path' => $credentialsPath
                ]);
                return null;
            }

            if (!isset($credentials['private_key'])) {
                Log::error('FCM credentials missing private_key', [
                    'keys' => array_keys($credentials),
                    'path' => $credentialsPath
                ]);
                return null;
            }

            // Generate JWT for OAuth2 exchange
            $now = time();
            $header = json_encode(['alg' => 'RS256', 'typ' => 'JWT']);
            $payload = json_encode([
                'iss' => $credentials['client_email'],
                'scope' => 'https://www.googleapis.com/auth/firebase.messaging',
                'aud' => 'https://oauth2.googleapis.com/token',
                'exp' => $now + 3600,
                'iat' => $now,
            ]);

            $base64UrlHeader = $this->base64UrlEncode($header);
            $base64UrlPayload = $this->base64UrlEncode($payload);

            $signature = '';
            openssl_sign($base64UrlHeader . "." . $base64UrlPayload, $signature, $credentials['private_key'], OPENSSL_ALGO_SHA256);
            $base64UrlSignature = $this->base64UrlEncode($signature);

            $jwt = $base64UrlHeader . "." . $base64UrlPayload . "." . $base64UrlSignature;

            // Exchange JWT for access token
            $response = Http::timeout(15)->asForm()->post('https://oauth2.googleapis.com/token', [
                'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
                'assertion' => $jwt,
            ]);

            if ($response->successful()) {
                $this->accessToken = $response->json('access_token');
                return $this->accessToken;
            }

            Log::error('Failed to exchange JWT for FCM access token', [
                'status' => $response->status(),
                'response' => $response->body(),
            ]);

            return null;

        } catch (\Exception $e) {
            Log::error('Failed to generate FCM access token', ['error' => $e->getMessage()]);
            return null;
        }
    }

    /**
     * Base64Url encode string.
     */
    private function base64UrlEncode(string $data): string
    {
        return str_replace(['+', '/', '='], ['-', '_', ''], base64_encode($data));
    }

    /**
     * Get FCM URL with project ID.
     *
     * @return string FCM API URL
     */
    private function getFcmUrl(): string
    {
        $projectId = config('fcm.project_id');
        return str_replace('{project-id}', $projectId, $this->fcmUrl);
    }

    /**
     * Convert all data values to strings (FCM requirement).
     *
     * @param array $data Data array
     * @return array Converted data
     */
    private function convertDataToStrings(array $data): array
    {
        return array_map(function ($value) {
            return (string) $value;
        }, $data);
    }

    /**
     * Send "Start Live Mic" FCM data message to a sales user's device.
     * The mobile app will begin recording and POST chunks to /api/live-mic/chunk.
     *
     * FCM data payload:
     * {
     *   "action":     "start_live_mic",
     *   "session_id": "<uuid>",
     *   "wss_url":    "ws(s)://your-domain.com:8080",
     *   "token":      "<user-sanctum-token>"   ← passed separately after FCM receipt
     * }
     *
     * @param int    $userId    The sales user to notify
     * @param string $sessionId The live session UUID
     * @param string $wssUrl    WebSocket URL of the Reverb server
     * @return array
     */
    public function sendStartLiveMic(int $userId, string $sessionId, string $wssUrl): array
    {
        $deviceToken = DeviceToken::forUser($userId)->active()->first();

        if (! $deviceToken) {
            Log::warning('sendStartLiveMic: no active device token', ['user_id' => $userId]);
            return ['success' => false, 'error' => 'No active device token for user'];
        }

        $data = [
            'action'     => 'start_live_mic',
            'session_id' => $sessionId,
            'wss_url'    => $wssUrl,
            // The app must use its locally-stored Sanctum bearer token
            // to POST chunks to /api/live-mic/chunk.
        ];

        $notification = [
            'title' => 'Live Monitoring Started',
            'body'  => 'Your microphone is being monitored by the admin.',
        ];

        $result = $this->sendDataMessage($deviceToken->device_token, $data, $notification, 'high');

        if ($result['success']) {
            $deviceToken->markAsUsed();
        }

        Log::info('sendStartLiveMic FCM sent', [
            'user_id'    => $userId,
            'session_id' => $sessionId,
            'success'    => $result['success'],
        ]);

        return $result;
    }

    /**
     * Send "Stop Live Mic" FCM data message so the mobile app stops recording.
     *
     * @param int    $userId    The sales user to notify
     * @param string $sessionId The live session UUID
     * @return array
     */
    public function sendStopLiveMic(int $userId, string $sessionId): array
    {
        $deviceToken = DeviceToken::forUser($userId)->active()->first();

        if (! $deviceToken) {
            return ['success' => false, 'error' => 'No active device token for user'];
        }

        $data = [
            'action'     => 'stop_live_mic',
            'session_id' => $sessionId,
        ];

        $result = $this->sendDataMessage($deviceToken->device_token, $data, null, 'high');

        if ($result['success']) {
            $deviceToken->markAsUsed();
        }

        return $result;
    }

    /**
     * Validate an FCM token (basic sanity check).
     */
    public function validateToken(?string $token): bool
    {
        return !empty($token) && strlen($token) > 20;
    }
}
