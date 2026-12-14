<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Language;
use App\Models\LeadStatus;
use App\Models\Product;
use App\Models\Campaign;
use Illuminate\Http\JsonResponse;

class LeadFormOptionsController extends Controller
{
    /**
     * Get all form options for lead creation
     * 
     * @return JsonResponse
     */
    public function index(): JsonResponse
    {
        try {
            $data = [
                'languages' => Language::active()->get(['id', 'name', 'code']),
                'products' => Product::active()->get(['id', 'name', 'description']),
                'lead_statuses' => LeadStatus::onlyParents()
                    ->active()
                    ->with([
                        'children' => function ($query) {
                            $query->active()->orderBy('order');
                        }
                    ])
                    ->orderBy('order')
                    ->get(['id', 'name', 'color', 'parent_id', 'show_followup_update_screen']),
                'priorities' => [
                    ['value' => 'low', 'label' => 'Low'],
                    ['value' => 'medium', 'label' => 'Medium'],
                    ['value' => 'high', 'label' => 'High'],
                ],
                'source_platforms' => [
                    ['value' => 'facebook', 'label' => 'Facebook'],
                    ['value' => 'google', 'label' => 'Google'],
                    ['value' => 'instagram', 'label' => 'Instagram'],
                    ['value' => 'whatsapp', 'label' => 'WhatsApp'],
                    ['value' => 'website', 'label' => 'Website'],
                    ['value' => 'referral', 'label' => 'Referral'],
                    ['value' => 'other', 'label' => 'Other'],
                ],
                'campaigns' => Campaign::active()->get(['id', 'name']),
            ];

            return response()->json([
                'success' => true,
                'data' => $data,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error fetching form options: ' . $e->getMessage(),
            ], 500);
        }
    }
}
