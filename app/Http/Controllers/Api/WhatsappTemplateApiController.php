<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\WhatsappTemplate;
use App\Models\Lead;
use App\Services\GallaboxService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class WhatsappTemplateApiController extends Controller
{
    protected $gallaboxService;

    public function __construct(GallaboxService $gallaboxService)
    {
        $this->gallaboxService = $gallaboxService;
    }

    /**
     * Send WhatsApp assignment notification to a lead
     * Called automatically when a lead is assigned to a sales user
     */
    public function sendAssignmentNotification($lead, $assignedUser)
    {
        try {
            // Check if auto-notify is enabled
            if (!config('services.gallabox.auto_notify_enabled', true)) {
                Log::info('WhatsApp auto-notify is disabled');
                return ['success' => false, 'message' => 'Auto-notify disabled'];
            }

            // Get template name from config
            $templateName = config('services.gallabox.assignment_template_name', 'lead_assignment_notification');

            // Load lead relationships
            $lead->load(['product', 'assignedUser']);

            // Prepare variables for the template
            $firstName = explode(' ', trim($lead->full_name))[0];
            $productName = $lead->product->name ?? $lead->interested_product ?? 'our services';
            $userPhone = $assignedUser->phone ?? 'our office';

            // Variables array in order for template {{1}}, {{2}}, {{3}}, {{4}}
            $variables = [
                $lead->full_name,           // {{1}} - lead_name
                $productName,                // {{2}} - product_name  
                $assignedUser->name,         // {{3}} - user_name
                $userPhone                   // {{4}} - phone
            ];

            Log::info('Sending WhatsApp assignment notification', [
                'lead_id' => $lead->id,
                'lead_phone' => $lead->phone,
                'assigned_to' => $assignedUser->name,
                'template' => $templateName,
                'variables' => $variables
            ]);

            // Send the template message
            $result = $this->gallaboxService->sendTemplateMessage(
                $lead->phone,
                $templateName,
                $variables,
                $lead->id  // Pass lead ID for logging
            );

            if ($result['success']) {
                Log::info('WhatsApp assignment notification sent successfully', [
                    'lead_id' => $lead->id
                ]);
            } else {
                Log::warning('Failed to send WhatsApp assignment notification', [
                    'lead_id' => $lead->id,
                    'error' => $result['message'] ?? 'Unknown error'
                ]);
            }

            return $result;

        } catch (\Exception $e) {
            Log::error('Error sending WhatsApp assignment notification: ' . $e->getMessage(), [
                'lead_id' => $lead->id ?? null,
                'trace' => $e->getTraceAsString()
            ]);

            return [
                'success' => false,
                'message' => 'Exception: ' . $e->getMessage()
            ];
        }
    }

    /**
     * List all synchronized templates with optional search filter
     */
    public function index(Request $request)
    {
        $query = WhatsappTemplate::query();

        // Search across multiple fields using a single 'search' parameter
        if ($request->has('search') && $request->search) {
            $searchTerm = $request->search;

            $query->where(function ($q) use ($searchTerm) {
                $q->where('template_name', 'LIKE', '%' . $searchTerm . '%')
                    ->orWhere('category', 'LIKE', '%' . $searchTerm . '%')
                    ->orWhere('header', 'LIKE', '%' . $searchTerm . '%')
                    ->orWhere('body', 'LIKE', '%' . $searchTerm . '%');
            });
        }

        $templates = $query->orderBy('template_name')->get();

        return response()->json([
            'success' => true,
            'data' => $templates
        ]);
    }

    /**
     * Sync templates from Gallabox to local database
     */
    public function sync()
    {
        $result = $this->gallaboxService->fetchTemplates();

        if (!$result['success']) {
            return response()->json($result, 400);
        }

        $syncResult = $this->gallaboxService->syncTemplatesToDatabase($result['data']);

        return response()->json($syncResult);
    }

    /**
     * Send WhatsApp template message
     */
    public function send(Request $request)
    {
        $validated = $request->validate([
            'phone' => 'nullable|string',
            'lead_id' => 'nullable|integer|exists:leads,id',
            'template_name' => 'required|string',
            'variables' => 'nullable|array',
        ]);

        $phone = $validated['phone'] ?? null;
        $variables = $validated['variables'] ?? [];

        // If lead_id is provided, fetch lead data
        if ($request->has('lead_id') && $request->lead_id) {
            $lead = Lead::find($request->lead_id);
            if ($lead) {
                // Use lead's phone if phone is not provided
                if (!$phone) {
                    $phone = $lead->phone;
                }

                // Process variables for placeholders if provided, 
                // or default to [name] if empty
                if (empty($variables)) {
                    $variables = [$lead->full_name];
                } else {
                    // Load relationships
                    $lead->load(['product', 'assignedUser']);

                    $firstName = explode(' ', trim($lead->full_name))[0];
                    $productName = $lead->product->name ?? $lead->interested_product ?? 'N/A';
                    $assignedUserName = $lead->assignedUser->name ?? 'N/A';
                    $assignedUserPhone = $lead->assignedUser->phone ?? 'N/A';

                    $replacements = [
                        '{{full_name}}' => $lead->full_name,
                        '{{name}}' => $lead->full_name,
                        '{{lead_name}}' => $lead->full_name,
                        '{{first_name}}' => $firstName,
                        '{{phone}}' => $lead->phone,
                        '{{city}}' => $lead->city ?? 'N/A',
                        '{{interested_product}}' => $lead->interested_product ?? 'N/A',
                        '{{product_name}}' => $productName,
                        '{{location}}' => $lead->location ?? 'N/A',
                        '{{user_name}}' => $assignedUserName,
                        '{{assigned_user_phone}}' => $assignedUserPhone,
                    ];

                    foreach ($variables as $key => $value) {
                        if (is_string($value)) {
                            $variables[$key] = strtr($value, $replacements);
                        }
                    }
                }
            }
        }

        if (!$phone) {
            return response()->json([
                'success' => false,
                'message' => 'Phone number is required (or lead_id with a valid phone)'
            ], 400);
        }

        $result = $this->gallaboxService->sendTemplateMessage(
            $phone,
            $validated['template_name'],
            $variables,
            $request->lead_id ?? null  // Pass lead ID for logging if provided
        );

        if ($result['success']) {
            return response()->json($result);
        }

        return response()->json($result, 400);
    }
}
