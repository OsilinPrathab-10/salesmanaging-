<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Campaign;
use App\Models\Product;
use App\Models\Team;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class CampaignController extends Controller
{
    /**
     * Display campaigns listing
     */
    public function index(Request $request)
    {
        if ($request->ajax()) {
            $query = Campaign::with(['product', 'team'])->withCount('leads');

            // Apply filters
            if ($request->filled('status')) {
                $query->where('status', $request->status);
            }

            if ($request->filled('search')) {
                $search = $request->search;
                $query->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                        ->orWhere('campaign_id', 'like', "%{$search}%");
                });
            }

            if ($request->has('all')) {
                $items = $query->latest()->get();
            } else {
                $campaigns = $query->latest()->paginate($request->get('per_page', 25));
                $items = $campaigns->items();
            }

            $mappedItems = collect($items)->map(function ($campaign) {
                // Determine conversions based on actual leads (matching the rate logic)
                $conversionsCount = $campaign->leads()->where('lead_status_id', 3)->count(); // 3 = Converted
                
                return [
                    'id' => $campaign->id,
                    'name' => $campaign->name,
                    'campaign_id' => $campaign->campaign_id,
                    'platform' => $campaign->platform,
                    'facebook_page_id' => $campaign->facebook_page_id,
                    'facebook_form_id' => $campaign->facebook_form_id,
                    'google_form_id' => $campaign->google_form_id,
                    'status' => $campaign->status,
                    'budget' => $campaign->budget ? number_format($campaign->budget, 2) : '0.00',
                    'start_date' => $campaign->start_date?->format('Y-m-d'),
                    'end_date' => $campaign->end_date?->format('Y-m-d'),
                    'total_leads' => $campaign->leads_count ?? $campaign->leads()->count(),
                    'total_conversions' => $conversionsCount,
                    'conversion_rate' => $campaign->conversion_rate,
                    'product_name' => $campaign->product?->name ?? 'N/A',
                    'product_id' => $campaign->product_id,
                    'team_id' => $campaign->team_id,
                    'team_name' => $campaign->team?->name ?? 'N/A',
                    'created_at' => $campaign->created_at->format('Y-m-d'),
                ];
            });

            if ($request->has('all')) {
                return response()->json([
                    'success' => true,
                    'data' => $mappedItems
                ]);
            }

            return response()->json([
                'success' => true,
                'data' => $mappedItems,
                'pagination' => [
                    'total' => $campaigns->total(),
                    'per_page' => $campaigns->perPage(),
                    'current_page' => $campaigns->currentPage(),
                    'last_page' => $campaigns->lastPage(),
                ]
            ]);
        }

        $products = Product::active()->get(['id', 'name']);
        $teams = Team::orderBy('name')->get(['id', 'name']);

        return view('admin.campaigns.index', compact('products', 'teams'));
    }

    /**
     * Store new campaign
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255', // Removed unique name check!
            'campaign_id' => 'nullable|string|max:255|unique:campaigns,campaign_id', // ID should be unique!
            'platform' => 'required|in:facebook,instagram,google,whatsapp,manual',
            'facebook_page_id' => 'nullable|string|max:255',
            'facebook_form_id' => 'nullable|string|max:255',
            'google_form_id' => 'nullable|string|max:255|unique:campaigns,google_form_id',
            'status' => 'required|in:active,paused,completed',
            'budget' => 'nullable|numeric|min:0',
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
            'product_id' => 'nullable|exists:products,id',
            'team_id' => 'nullable|exists:teams,id',
        ]);

        $campaign = Campaign::create($validated);

        return response()->json([
            'success' => true,
            'message' => 'Campaign created successfully!',
            'data' => $campaign
        ]);
    }

    /**
     * Update campaign
     */
    public function update(Request $request, $id)
    {
        $campaign = Campaign::findOrFail($id);

        $validated = $request->validate([
            'name' => 'required|string|max:255', // Removed unique name check!
            'campaign_id' => 'nullable|string|max:255|unique:campaigns,campaign_id,' . $id, // ID must be unique except for this record
            'platform' => 'required|in:facebook,instagram,google,whatsapp,manual',
            'facebook_page_id' => 'nullable|string|max:255',
            'facebook_form_id' => 'nullable|string|max:255',
            'google_form_id' => 'nullable|string|max:255|unique:campaigns,google_form_id,' . $id,
            'status' => 'required|in:active,paused,completed',
            'budget' => 'nullable|numeric|min:0',
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
            'product_id' => 'nullable|exists:products,id',
            'team_id' => 'nullable|exists:teams,id',
        ]);

        $campaign->update($validated);

        return response()->json([
            'success' => true,
            'message' => 'Campaign updated successfully!',
            'data' => $campaign
        ]);
    }

    /**
     * Helper to parse comma-separated IDs into a clean array
     */
    private function parseCampaignIds($input): array
    {
        if (empty($input)) return [];
        
        return array_values(array_filter(array_map('trim', explode(',', $input))));
    }

    /**
     * Get campaign details
     */
    public function show($id)
    {
        $campaign = Campaign::with(['slaConfiguration', 'team'])->findOrFail($id);

        return response()->json([
            'success' => true,
            'data' => $campaign
        ]);
    }

    /**
     * Delete campaign
     */
    public function destroy($id)
    {
        $campaign = Campaign::findOrFail($id);

        // Check if campaign has leads
        $leadsCount = $campaign->leads()->count();

        if ($leadsCount > 0) {
            return response()->json([
                'success' => false,
                'message' => "Cannot delete campaign. It has {$leadsCount} associated leads."
            ], 400);
        }

        $campaign->delete();

        return response()->json([
            'success' => true,
            'message' => 'Campaign deleted successfully!'
        ]);
    }

    /**
     * Get campaign statistics
     */
    public function stats($id)
    {
        // Get both total leads AND converted leads using distinct aliases
        $campaign = Campaign::withCount([
            'leads', // Total leads (will be in leads_count)
            'leads as converted_leads_count' => function($q) {
                $q->where('lead_status_id', 3); // Converted leads
            }
        ])->findOrFail($id);

        $totalLeads = $campaign->leads_count;
        $conversions = $campaign->converted_leads_count;

        $stats = [
            'total_leads' => $totalLeads,
            'total_conversions' => $conversions,
            'conversion_rate' => $campaign->conversion_rate,
            'cost_per_lead' => $campaign->cost_per_lead,
            'roi' => $campaign->calculateROI(),
        ];

        return response()->json(['success' => true, 'data' => $stats]);
    }
}
