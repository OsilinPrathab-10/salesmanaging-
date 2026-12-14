<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\WhatsappAutomation;
use App\Models\WhatsappMessage;
use App\Models\WhatsappTemplate;
use App\Services\GallaboxService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class WhatsappSettingsController extends Controller
{
    /**
     * Display WhatsApp settings dashboard
     */
    public function index()
    {
        $automations = WhatsappAutomation::orderBy('is_active', 'desc')
            ->orderBy('name')
            ->get();

        // Attach message counts per automation (by template_name)
        $messageCounts = WhatsappMessage::select('template_name', DB::raw('count(*) as total'))
            ->whereNotNull('template_name')
            ->groupBy('template_name')
            ->pluck('total', 'template_name')
            ->toArray();

        $automations->each(function ($automation) use ($messageCounts) {
            $automation->messages_sent = $messageCounts[$automation->template_name] ?? 0;
        });

        // Get statistics
        $stats = [
            'total_messages' => WhatsappMessage::count(),
            'messages_today' => WhatsappMessage::whereDate('created_at', today())->count(),
            'messages_this_week' => WhatsappMessage::whereBetween('created_at', [
                now()->startOfWeek(),
                now()->endOfWeek()
            ])->count(),
            'messages_this_month' => WhatsappMessage::whereMonth('created_at', now()->month)
                ->whereYear('created_at', now()->year)
                ->count(),
            'failed_messages' => WhatsappMessage::where('delivery_status', 'failed')->count(),
            'active_automations' => WhatsappAutomation::where('is_active', true)->count(),
        ];

        // Get delivery stats
        $deliveryStats = WhatsappMessage::select('delivery_status', DB::raw('count(*) as count'))
            ->groupBy('delivery_status')
            ->pluck('count', 'delivery_status')
            ->toArray();

        // Get template stats
        $templateStats = WhatsappMessage::select('template_name', DB::raw('count(*) as count'))
            ->whereNotNull('template_name')
            ->groupBy('template_name')
            ->orderBy('count', 'desc')
            ->limit(10)
            ->get();

        return view('admin.whatsapp.index', compact('automations', 'stats', 'deliveryStats', 'templateStats'));
    }

    /**
     * Show automation create form
     */
    public function createAutomation()
    {
        return view('admin.whatsapp.create-automation');
    }

    /**
     * Store record in storage
     */
    public function storeAutomation(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'trigger_event' => 'required|string|max:255',
            'template_name' => 'required|string|max:255',
            'is_active' => 'boolean',
            'delay_minutes' => 'required|integer',
            'description' => 'nullable|string',
            'conditions' => 'nullable|json',
            'image' => 'nullable|image|mimes:jpeg,png,jpg,gif,webp|max:5120',
        ]);

        // Handle image upload
        if ($request->hasFile('image')) {
            $path = $request->file('image')->store('whatsapp-automation-images', 'public');
            $validated['image_path'] = $path;
        }

        // Parse conditions JSON if provided
        if (isset($validated['conditions'])) {
            $validated['conditions'] = json_decode($validated['conditions'], true);
        }

        unset($validated['image']);

        WhatsappAutomation::create($validated);

        return redirect()->route('admin.whatsapp.index')
            ->with('success', 'Automation created successfully');
    }

    /**
     * Show automation edit form
     */
    public function editAutomation($id)
    {
        $automation = WhatsappAutomation::findOrFail($id);

        return view('admin.whatsapp.edit-automation', compact('automation'));
    }

    /**
     * Update automation
     */
    public function updateAutomation(Request $request, $id)
    {
        $automation = WhatsappAutomation::findOrFail($id);

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'trigger_event' => 'required|string|max:255',
            'template_name' => 'required|string|max:255',
            'is_active' => 'boolean',
            'delay_minutes' => 'required|integer',
            'description' => 'nullable|string',
            'conditions' => 'nullable|json',
            'image' => 'nullable|image|mimes:jpeg,png,jpg,gif,webp|max:5120',
            'remove_image' => 'nullable|boolean',
        ]);

        // Handle image removal
        if ($request->boolean('remove_image') && $automation->image_path) {
            Storage::disk('public')->delete($automation->image_path);
            $validated['image_path'] = null;
        }

        // Handle new image upload — store locally only.
        // The public URL (generated from image_path at send time) is passed
        // directly to Gallabox as headerValues.mediaUrl.
        // Gallabox does NOT have a media pre-upload API endpoint.
        if ($request->hasFile('image')) {
            if ($automation->image_path) {
                Storage::disk('public')->delete($automation->image_path);
            }
            $path = $request->file('image')->store('whatsapp-automation-images', 'public');
            $validated['image_path'] = $path;
        }

        // Parse conditions JSON if provided
        if (isset($validated['conditions'])) {
            $validated['conditions'] = json_decode($validated['conditions'], true);
        }

        // Remove non-fillable keys
        unset($validated['image'], $validated['remove_image']);

        $automation->update($validated);

        return redirect()->route('admin.whatsapp.index')
            ->with('success', 'Automation updated successfully');
    }

    /**
     * Toggle automation status
     */
    public function toggleAutomation($id)
    {
        $automation = WhatsappAutomation::findOrFail($id);
        $automation->is_active = !$automation->is_active;
        $automation->save();

        return redirect()->route('admin.whatsapp.index')
            ->with('success', "Automation " . ($automation->is_active ? 'enabled' : 'disabled') . " successfully");
    }

    /**
     * Delete automation
     */
    public function deleteAutomation($id)
    {
        $automation = WhatsappAutomation::findOrFail($id);

        // Delete image if exists
        if ($automation->image_path) {
            Storage::disk('public')->delete($automation->image_path);
        }

        $automation->delete();

        return redirect()->route('admin.whatsapp.index')
            ->with('success', 'Automation deleted successfully');
    }

    /**
     * Show message history
     */
    public function messageHistory(Request $request)
    {
        $query = WhatsappMessage::with(['lead', 'user'])
            ->orderBy('created_at', 'desc');

        // Filter by status
        if ($request->has('status') && $request->status != '') {
            $query->where('delivery_status', $request->status);
        }

        // Filter by template
        if ($request->has('template') && $request->template != '') {
            $query->where('template_name', $request->template);
        }

        // Filter by date range
        if ($request->has('date_from') && $request->date_from != '') {
            $query->whereDate('created_at', '>=', $request->date_from);
        }
        if ($request->has('date_to') && $request->date_to != '') {
            $query->whereDate('created_at', '<=', $request->date_to);
        }

        $messages = $query->paginate(50);

        // Get unique templates for filter
        $templates = WhatsappMessage::select('template_name')
            ->whereNotNull('template_name')
            ->distinct()
            ->pluck('template_name');

        return view('admin.whatsapp.message-history', compact('messages', 'templates'));
    }

    /**
     * Show analytics dashboard
     */
    public function analytics(Request $request)
    {
        $days = $request->input('days', 30);
        $startDate = now()->subDays($days);

        // Messages per day
        $messagesPerDay = WhatsappMessage::select(
            DB::raw('DATE(created_at) as date'),
            DB::raw('count(*) as count')
        )
            ->where('created_at', '>=', $startDate)
            ->groupBy('date')
            ->orderBy('date')
            ->get();

        // Delivery rate by template
        $templatePerformance = WhatsappMessage::select(
            'template_name',
            DB::raw('count(*) as total'),
            DB::raw('SUM(CASE WHEN delivery_status = "delivered" THEN 1 ELSE 0 END) as delivered'),
            DB::raw('SUM(CASE WHEN delivery_status = "failed" THEN 1 ELSE 0 END) as failed')
        )
            ->whereNotNull('template_name')
            ->where('created_at', '>=', $startDate)
            ->groupBy('template_name')
            ->get()
            ->map(function ($item) {
                $item->delivery_rate = $item->total > 0
                    ? round(($item->delivered / $item->total) * 100, 2)
                    : 0;
                return $item;
            });

        // Hourly distribution
        $hourlyDistribution = WhatsappMessage::select(
            DB::raw('HOUR(created_at) as hour'),
            DB::raw('count(*) as count')
        )
            ->where('created_at', '>=', $startDate)
            ->groupBy('hour')
            ->orderBy('hour')
            ->get();

        return view('admin.whatsapp.analytics', compact(
            'messagesPerDay',
            'templatePerformance',
            'hourlyDistribution',
            'days'
        ));
    }

    /**
     * Test automation — fires the specific automation directly,
     * bypassing the is_active filter so any automation can be tested.
     */
    public function testAutomation(Request $request, $id)
    {
        $automation = WhatsappAutomation::findOrFail($id);

        $validated = $request->validate([
            'phone' => 'required|string|max:10',
            'lead_id' => 'required|exists:leads,id',
        ]);

        try {
            $lead = \App\Models\Lead::findOrFail($validated['lead_id']);

            $whatsappService = app(\App\Services\WhatsAppAutomationService::class);
            $gallaboxService = app(\App\Services\GallaboxService::class);

            // Use the same variable building logic as the real service
            $variables = $whatsappService->buildVariables($lead, $automation);

            // Resolve public image URL (same as production path).
            // Gallabox fetches this URL to get the image — must be public HTTPS.
            $imageUrl = $automation->image_path
                ? url(Storage::url($automation->image_path))
                : null;

            // Send directly — bypasses is_active check so testing always works
            $result = $gallaboxService->sendTemplateMessage(
                $validated['phone'],
                $automation->template_name,
                $variables,
                $lead->id,
                $imageUrl
            );

            if ($result['success']) {
                return redirect()->back()
                    ->with('success', "✅ Test message sent via template '{$automation->template_name}'. Check message history.");
            }

            return redirect()->back()
                ->with('error', '❌ Failed: ' . ($result['error']['message'] ?? $result['message'] ?? 'Unknown error'));

        } catch (\Exception $e) {
            return redirect()->back()
                ->with('error', 'Error: ' . $e->getMessage());
        }
    }

    /**
     * Show general settings
     */
    public function settings()
    {
        $gallaboxConfig = config('services.gallabox');

        return view('admin.whatsapp.settings', compact('gallaboxConfig'));
    }

    /**
     * Get WhatsApp templates list (AJAX)
     */
    public function getTemplates(Request $request)
    {
        $query = WhatsappTemplate::query();

        // Filter by status
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        // Filter by category
        if ($request->filled('category')) {
            $query->where('category', $request->category);
        }

        // Search by name
        if ($request->filled('search')) {
            $query->where('template_name', 'like', '%' . $request->search . '%');
        }

        $templates = $query->orderBy('template_name')->paginate(15);

        return response()->json([
            'success' => true,
            'data' => $templates->items(),
            'pagination' => [
                'current_page' => $templates->currentPage(),
                'last_page' => $templates->lastPage(),
                'total' => $templates->total(),
                'per_page' => $templates->perPage(),
            ],
            'last_synced' => WhatsappTemplate::max('last_synced_at'),
        ]);
    }

    /**
     * Sync templates from Gallabox (AJAX)
     */
    public function syncTemplates(Request $request)
    {
        try {
            $gallaboxService = app(GallaboxService::class);

            // Fetch templates from Gallabox API
            $result = $gallaboxService->fetchTemplates();

            if (!$result['success']) {
                return response()->json([
                    'success' => false,
                    'message' => $result['message'] ?? 'Failed to fetch templates from Gallabox',
                ]);
            }

            $templates = $result['data'];

            // Handle nested data structures from Gallabox API
            if (isset($templates['whatsappTemplates'])) {
                $templates = $templates['whatsappTemplates'];
            } elseif (isset($templates['data'])) {
                $templates = $templates['data'];
            }

            if (!is_array($templates)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Unexpected response format from Gallabox API',
                ]);
            }

            // Sync to database
            $syncResult = $gallaboxService->syncTemplatesToDatabase($templates);

            return response()->json([
                'success' => $syncResult['success'],
                'message' => $syncResult['message'],
                'count' => $syncResult['count'] ?? 0,
                'last_synced' => now()->toDateTimeString(),
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Sync failed: ' . $e->getMessage(),
            ], 500);
        }
    }
}
