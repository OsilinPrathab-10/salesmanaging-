<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use App\Models\WhatsappTemplate;
use App\Models\WhatsappMessage;

class GallaboxService
{
    protected $apiKey;
    protected $apiSecret;
    protected $accountId;
    protected $channelId;
    protected $baseUrl;
    protected $enabled;

    public function __construct()
    {
        $this->apiKey = config('services.gallabox.api_key');
        $this->apiSecret = config('services.gallabox.api_secret');
        $this->accountId = config('services.gallabox.account_id');
        $this->channelId = config('services.gallabox.channel_id');
        $this->baseUrl = config('services.gallabox.base_url');
        $this->enabled = config('services.gallabox.enabled');
    }

    public function fetchTemplates()
    {
        if (!$this->enabled) {
            return [
                'success' => false,
                'message' => 'Gallabox service is disabled',
                'data' => []
            ];
        }

        if (!$this->accountId) {
            return [
                'success' => false,
                'message' => 'Gallabox Account ID is not configured',
                'data' => []
            ];
        }

        try {
            $response = Http::timeout(15)->withHeaders([
                'apiKey' => $this->apiKey,
                'apiSecret' => $this->apiSecret,
                'Content-Type' => 'application/json',
            ])->get("{$this->baseUrl}/accounts/{$this->accountId}/whatsappTemplates");

            if ($response->successful()) {
                $templates = $response->json();

                return [
                    'success' => true,
                    'message' => 'Templates fetched successfully',
                    'data' => $templates
                ];
            }

            // Log::error('Gallabox API Error: ' . $response->body());

            return [
                'success' => false,
                'message' => 'Failed to fetch templates from Gallabox',
                'error' => $response->json(),
                'data' => []
            ];

        } catch (\Exception $e) {
            // Log::error('Gallabox Service Error: ' . $e->getMessage());

            return [
                'success' => false,
                'message' => 'An error occurred while fetching templates',
                'error' => $e->getMessage(),
                'data' => []
            ];
        }
    }

    public function syncTemplatesToDatabase($templates)
    {
        try {
            $synced = 0;

            foreach ($templates as $template) {
                WhatsappTemplate::updateOrCreate(
                    ['template_id' => $template['id'] ?? $template['elementName'] ?? uniqid()],
                    [
                        'template_name' => $template['elementName'] ?? $template['name'] ?? 'Unknown',
                        'category' => $template['category'] ?? null,
                        'language' => $template['language'] ?? 'en',
                        'status' => $template['status'] ?? 'UNKNOWN',
                        'header' => $this->extractHeaderText($template),
                        'body' => $this->extractBodyText($template),
                        'footer' => $this->extractFooterText($template),
                        'buttons' => $this->extractButtons($template),
                        'body_variables' => $this->extractBodyVariables($template),
                        'header_variables' => $this->extractHeaderVariables($template),
                        'raw_data' => $template,
                        'last_synced_at' => now(),
                    ]
                );
                $synced++;
            }

            return [
                'success' => true,
                'message' => "Successfully synced {$synced} templates",
                'count' => $synced
            ];

        } catch (\Exception $e) {
            // Log::error('Template Sync Error: ' . $e->getMessage());

            return [
                'success' => false,
                'message' => 'Failed to sync templates to database',
                'error' => $e->getMessage()
            ];
        }
    }

    /**
     * Upload a local media file to Gallabox's media API.
     *
     * Returns:
     *   ['success' => true,  'mediaHandle' => '...']
     *   ['success' => false, 'message' => '...']
     *
     * The returned mediaHandle is stored on the WhatsappAutomation and used
     * in template payloads so Gallabox/WhatsApp never needs to fetch a raw URL.
     *
     * @param  string $localFilePath  Absolute path to the image file (e.g. from Storage::path())
     * @param  string $mimeType       e.g. 'image/jpeg'
     * @return array
     */
    public function uploadMedia(string $localFilePath, string $mimeType = 'image/jpeg'): array
    {
        if (!$this->enabled) {
            return ['success' => false, 'message' => 'Gallabox service is disabled'];
        }

        if (!$this->accountId || !$this->channelId) {
            return ['success' => false, 'message' => 'Gallabox Account ID / Channel ID not configured'];
        }

        if (!file_exists($localFilePath)) {
            return ['success' => false, 'message' => 'Image file not found on server: ' . $localFilePath];
        }

        try {
            $fileName = basename($localFilePath);

            // Log::info('Uploading media to Gallabox', [
            //     'file' => $fileName,
            //     'mime' => $mimeType,
            //     'size' => filesize($localFilePath),
            // ]);

            $response = Http::timeout(30)->withHeaders([
                'apiKey' => $this->apiKey,
                'apiSecret' => $this->apiSecret,
            ])->attach(
                    'file',                             // form field name expected by Gallabox
                    file_get_contents($localFilePath),
                    $fileName,
                    ['Content-Type' => $mimeType]
                )->post("{$this->baseUrl}/accounts/{$this->accountId}/channels/{$this->channelId}/media");

            // Log::info('Gallabox media upload response', [
            //     'status' => $response->status(),
            //     'body' => $response->body(),
            // ]);

            if ($response->successful()) {
                $data = $response->json();

                // Gallabox returns the handle in different shapes depending on API version
                $handle = $data['mediaHandle']
                    ?? $data['handle']
                    ?? $data['media']['mediaHandle']
                    ?? $data['media']['handle']
                    ?? $data['id']
                    ?? null;

                if ($handle) {
                    return ['success' => true, 'mediaHandle' => $handle, 'response' => $data];
                }

                // Log::warning('Gallabox media upload succeeded but no handle found', ['body' => $data]);
                return [
                    'success' => false,
                    'message' => 'Media uploaded but no mediaHandle returned. Raw response: ' . json_encode($data),
                ];
            }

            $error = $response->json();
            // Log::error('Gallabox media upload failed', ['status' => $response->status(), 'body' => $error]);

            return [
                'success' => false,
                'message' => 'Gallabox media upload failed: ' . ($error['message'] ?? $response->body()),
                'error' => $error,
            ];

        } catch (\Exception $e) {
            // Log::error('Gallabox media upload exception: ' . $e->getMessage());
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }

    protected function extractHeaderText($template)
    {
        if (isset($template['components'])) {
            foreach ($template['components'] as $component) {
                if (isset($component['type']) && $component['type'] === 'HEADER') {
                    return $component['text'] ?? null;
                }
            }
        }
        return null;
    }

    protected function extractBodyText($template)
    {
        if (isset($template['components'])) {
            foreach ($template['components'] as $component) {
                if (isset($component['type']) && $component['type'] === 'BODY') {
                    return $component['text'] ?? '';
                }
            }
        }
        return '';
    }

    protected function extractFooterText($template)
    {
        if (isset($template['components'])) {
            foreach ($template['components'] as $component) {
                if (isset($component['type']) && $component['type'] === 'FOOTER') {
                    return $component['text'] ?? null;
                }
            }
        }
        return null;
    }

    protected function extractButtons($template)
    {
        if (isset($template['components'])) {
            foreach ($template['components'] as $component) {
                if (isset($component['type']) && $component['type'] === 'BUTTONS') {
                    return $component['buttons'] ?? [];
                }
            }
        }
        return [];
    }

    protected function extractBodyVariables($template)
    {
        $body = $this->extractBodyText($template);
        // Match both numeric {{1}} and named {{variable_name}}
        preg_match_all('/\{\{([\w\s]+)\}\}/', $body, $matches);
        return $matches[1] ?? []; // Return only the names/numbers without braces
    }

    protected function extractHeaderVariables($template)
    {
        if (isset($template['components'])) {
            foreach ($template['components'] as $component) {
                if (isset($component['type']) && $component['type'] === 'HEADER') {
                    $headerText = $component['text'] ?? '';
                    preg_match_all('/\{\{(\d+)\}\}/', $headerText, $matches);
                    return $matches[0] ?? [];
                }
            }
        }
        return [];
    }

    public function getTemplateById($templateId)
    {
        return WhatsappTemplate::where('template_id', $templateId)->first();
    }

    public function fetchTemplateFromApi($templateId)
    {
        if (!$this->enabled) {
            return [
                'success' => false,
                'message' => 'Gallabox service is disabled',
                'data' => null
            ];
        }

        if (!$this->accountId) {
            return [
                'success' => false,
                'message' => 'Gallabox Account ID is not configured',
                'data' => null
            ];
        }

        try {
            $response = Http::timeout(15)->withHeaders([
                'apiKey' => $this->apiKey,
                'apiSecret' => $this->apiSecret,
                'Content-Type' => 'application/json',
            ])->get("{$this->baseUrl}/accounts/{$this->accountId}/whatsappTemplates/{$templateId}");

            if ($response->successful()) {
                $template = $response->json();

                return [
                    'success' => true,
                    'message' => 'Template fetched successfully',
                    'data' => $template
                ];
            }

            Log::error('Gallabox API Error (Get Template): ' . $response->body());

            return [
                'success' => false,
                'message' => 'Failed to fetch template from Gallabox',
                'error' => $response->json(),
                'data' => null
            ];

        } catch (\Exception $e) {
            Log::error('Gallabox Service Error (Get Template): ' . $e->getMessage());

            return [
                'success' => false,
                'message' => 'An error occurred while fetching template',
                'error' => $e->getMessage(),
                'data' => null
            ];
        }
    }

    /**
     * Send WhatsApp template message to a customer
     *
     * @param string      $phoneNumber  Customer phone number
     * @param string      $templateName Template name from Gallabox
     * @param array       $variables    Template variables (e.g., [customer_name])
     * @param int|null    $leadId       Optional lead ID for logging
     * @param string|null $imageUrl     Full public HTTPS URL of the header image (must be accessible from internet)
     * @return array
     */
    public function sendTemplateMessage($phoneNumber, $templateName, $variables = [], $leadId = null, $imageUrl = null)
    {
        if (!$this->enabled) {
            // Log::warning('Gallabox service is disabled - WhatsApp message not sent');
            if ($leadId) {
                $this->logWhatsAppMessage($leadId, $templateName, $variables, [], 'failed', 'Gallabox service is disabled');
            }
            return ['success' => false, 'message' => 'Gallabox service is disabled'];
        }

        if (!$this->accountId) {
            // Log::error('Gallabox Account ID is not configured');
            if ($leadId) {
                $this->logWhatsAppMessage($leadId, $templateName, $variables, [], 'failed', 'Gallabox Account ID is not configured');
            }
            return ['success' => false, 'message' => 'Gallabox Account ID is not configured'];
        }

        try {
            // Get last 10 digits of phone number
            $phone = $this->getLastTenDigits($phoneNumber);

            // Build template parameters
            $templateParams = [];

            // Check if variables are associative
            if (count(array_filter(array_keys($variables), 'is_string')) > 0) {
                $templateParams = $variables;
            } else {
                foreach ($variables as $index => $value) {
                    $templateParams[(string) ($index + 1)] = (string) $value;
                }
            }

            // Build template definition
            $templateDefinition = [
                'templateName' => $templateName,
                'bodyValues' => $templateParams,
            ];

            // Determine template header type from synced DB record.
            // WhatsApp templates can have: TEXT, IMAGE, VIDEO, DOCUMENT, or no header.
            // For IMAGE headers, a URL MUST be provided at send-time if the header
            // contains a {{1}} variable; if it's a fixed sample image (no variable),
            // you must NOT pass headerValues — WhatsApp uses the approved sample.
            $dbTemplate = WhatsappTemplate::where('template_name', $templateName)->first();
            $headerType = null;
            $headerHasVariable = false;

            if ($dbTemplate && !empty($dbTemplate->raw_data)) {
                $raw = is_array($dbTemplate->raw_data)
                    ? $dbTemplate->raw_data
                    : json_decode($dbTemplate->raw_data, true);

                foreach ($raw['components'] ?? [] as $component) {
                    if (strtoupper($component['type'] ?? '') === 'HEADER') {
                        $headerType = strtoupper($component['format'] ?? $component['type'] ?? '');
                        // Check if the header has a variable placeholder
                        $headerHasVariable = !empty($component['example']['header_handle'])
                            || !empty($component['example']['header_url'])
                            || str_contains($component['text'] ?? '', '{{');
                        break;
                    }
                }
            }

            // Log::info('Template header analysis', [
            //     'template' => $templateName,
            //     'headerType' => $headerType,
            //     'headerHasVariable' => $headerHasVariable,
            //     'imageUrlProvided' => !empty($imageUrl),
            // ]);

            // Only set headerValues when we have an image URL AND the header is
            // an IMAGE type (with or without a variable). For fixed headers, DO NOT
            // pass headerValues — passing a URL for a fixed-image template causes 131053.
            if ($imageUrl && in_array($headerType, ['IMAGE', 'HEADER'])) {
                $mediaName = basename(parse_url($imageUrl, PHP_URL_PATH));

                // Log::info('Attaching image URL to WhatsApp template header', [
                //     'imageUrl' => $imageUrl,
                //     'mediaName' => $mediaName,
                //     'template' => $templateName,
                // ]);

                $templateDefinition['headerValues'] = [
                    'mediaUrl' => $imageUrl,
                    'mediaName' => $mediaName,
                ];
            } elseif ($imageUrl && $headerType === null) {
                // Unknown template (not synced yet) — try sending the image anyway
                $mediaName = basename(parse_url($imageUrl, PHP_URL_PATH));
                // Log::warning('Template header type unknown — sending image URL anyway', [
                //     'template' => $templateName,
                //     'imageUrl' => $imageUrl,
                // ]);
                $templateDefinition['headerValues'] = [
                    'mediaUrl' => $imageUrl,
                    'mediaName' => $mediaName,
                ];
            } elseif (!$imageUrl && in_array($headerType, ['IMAGE', 'VIDEO', 'DOCUMENT'])) {
                // Template has a media header but no URL was provided.
                // Do NOT pass headerValues — Gallabox will use the approved sample image.
                // Log::warning('Template has IMAGE/MEDIA header but no imageUrl provided — omitting headerValues', [
                //     'template' => $templateName,
                //     'headerType' => $headerType,
                // ]);
            }

            // Build request payload
            $payload = [
                'channelId' => $this->channelId,
                'channelType' => 'whatsapp',
                'recipient' => [
                    'name' => $variables[0] ?? ($variables['lead_name'] ?? 'Customer'),
                    'phone' => '91' . $phone,
                ],
                'whatsapp' => [
                    'type' => 'template',
                    'template' => $templateDefinition,
                ],
            ];

            // Log::info('Prepared WhatsApp template payload', [
            //     'payload' => $payload
            // ]);

            // Log::info('Sending WhatsApp template', [
            //     'phone' => '91' . $phone,
            //     'template' => $templateName,
            //     'variables' => $variables,
            //     'lead_id' => $leadId,
            //     'payload' => $payload
            // ]);

            // Use correct endpoint: /messages/whatsapp (base URL already has /devapi)
            $response = Http::timeout(15)->withHeaders([
                'apiKey' => $this->apiKey,
                'apiSecret' => $this->apiSecret,
                'Content-Type' => 'application/json',
            ])->post("{$this->baseUrl}/messages/whatsapp", $payload);

            if ($response->successful()) {
                $responseData = $response->json();

                // Log::info('WhatsApp template sent successfully', [
                //     'phone' => '91' . $phone,
                //     'template' => $templateName,
                //     'lead_id' => $leadId,
                //     'response' => $responseData
                // ]);

                // Log successful message
                if ($leadId) {
                    $this->logWhatsAppMessage($leadId, $templateName, $variables, $responseData, 'sent');
                }

                return [
                    'success' => true,
                    'message' => 'WhatsApp message sent successfully',
                    'data' => $responseData
                ];
            }

            $errorData = $response->json();
            $errorMessage = $errorData['message'] ?? 'Failed to send WhatsApp message';

            // Log::error('Gallabox API Error (Send Message): ' . $response->body(), [
            //     'phone' => '91' . $phone,
            //     'template' => $templateName,
            //     'lead_id' => $leadId
            // ]);

            // Log failed message
            if ($leadId) {
                $this->logWhatsAppMessage($leadId, $templateName, $variables, $errorData, 'failed', $errorMessage);
            }

            return [
                'success' => false,
                'message' => 'Failed to send WhatsApp message',
                'error' => $errorData
            ];

        } catch (\Exception $e) {
            $errorMessage = $e->getMessage();

            // Log::error('Gallabox Service Error (Send Message): ' . $errorMessage, [
            //     'phone' => $phoneNumber,
            //     'template' => $templateName,
            //     'lead_id' => $leadId
            // ]);

            // Log failed message
            if ($leadId) {
                $this->logWhatsAppMessage($leadId, $templateName, $variables, [], 'failed', $errorMessage);
            }

            return [
                'success' => false,
                'message' => 'An error occurred while sending WhatsApp message',
                'error' => $errorMessage
            ];
        }
    }

    /**
     * Get last 10 digits of phone number
     * 
     * @param string $phoneNumber
     * @return string
     */
    protected function getLastTenDigits($phoneNumber)
    {
        // Remove all non-digit characters and get last 10 digits
        return substr(preg_replace('/\D/', '', $phoneNumber), -10);
    }

    /**
     * Log WhatsApp message to database
     * 
     * @param int|null $leadId
     * @param string $templateName
     * @param array $variables
     * @param array $response
     * @param string $deliveryStatus
     * @param string|null $errorMessage
     * @return WhatsappMessage|null
     */
    protected function logWhatsAppMessage($leadId, $templateName, $variables, $response, $deliveryStatus = 'sent', $errorMessage = null)
    {
        try {
            $messageContent = $this->buildMessagePreview($templateName, $variables);

            return WhatsappMessage::create([
                'lead_id' => $leadId,
                'user_id' => auth()->id(),
                'message_type' => 'template',
                'template_name' => $templateName,
                'variables' => $variables,
                'message_content' => $messageContent,
                'status' => $deliveryStatus === 'failed' ? 'failed' : 'sent',
                'delivery_status' => $deliveryStatus,
                'external_message_id' => $response['messageId'] ?? $response['data']['messageId'] ?? null,
                'error_message' => $errorMessage,
            ]);
        } catch (\Exception $e) {
            // Log::error('Failed to log WhatsApp message: ' . $e->getMessage(), [
            //     'lead_id' => $leadId,
            //     'template' => $templateName
            // ]);
            return null;
        }
    }

    protected function buildMessagePreview($templateName, $variables)
    {
        // Try to get template from database
        $template = WhatsappTemplate::where('template_name', $templateName)->first();

        if ($template && $template->body) {
            $body = $template->body;

            // Replace variables
            foreach ($variables as $key => $value) {
                // Handle named variables like {{name}}
                if (is_string($key)) {
                    $body = str_replace('{{' . $key . '}}', (string) $value, $body);
                }

                // Handle positional variables like {{1}}
                // We check both the key and key+1 for compatibility
                if (is_numeric($key)) {
                    $body = str_replace('{{' . $key . '}}', (string) $value, $body);
                    $body = str_replace('{{' . ($key + 1) . '}}', (string) $value, $body);
                }
            }

            return $body;
        }

        // Fallback: just show template name and variables
        $varsString = is_array($variables) ? json_encode($variables) : (string) $variables;
        return "Template: {$templateName}\nVariables: {$varsString}";
    }
}

