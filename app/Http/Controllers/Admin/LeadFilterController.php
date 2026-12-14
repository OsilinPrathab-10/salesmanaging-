<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\LeadFilter;
use App\Models\Campaign;
use App\Models\Product;
use App\Models\User;
use App\Models\LeadStatus;
use App\Services\FilterService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class LeadFilterController extends Controller
{
    protected $filterService;

    public function __construct(FilterService $filterService)
    {
        $this->filterService = $filterService;
    }

    /**
     * Display a listing of all filters
     */
    public function index(Request $request)
    {
        // Check if AJAX request
        if ($request->ajax() || $request->input('ajax')) {
            $query = LeadFilter::with('creator')
                ->orderBy('is_global', 'desc')
                ->orderBy('sort_order')
                ->orderBy('name');

            // Apply filters
            if ($request->has('type')) {
                if ($request->type === 'global') {
                    $query->where('is_global', true);
                } elseif ($request->type === 'personal') {
                    $query->where('is_global', false);
                }
            }

            if ($request->has('status')) {
                if ($request->status === 'active') {
                    $query->where('is_active', true);
                } elseif ($request->status === 'inactive') {
                    $query->where('is_active', false);
                }
            }

            if ($request->has('search') && $request->search) {
                $query->where(function ($q) use ($request) {
                    $q->where('name', 'like', '%' . $request->search . '%')
                        ->orWhere('description', 'like', '%' . $request->search . '%');
                });
            }

            $filters = $query->paginate($request->input('per_page', 15));

            // Add conditions_summary to each filter
            $filters->getCollection()->transform(function ($filter) {
                $filter->conditions_summary = $filter->getConditionsSummary();
                return $filter;
            });

            return response()->json([
                'success' => true,
                'data' => $filters->items(),
                'pagination' => [
                    'current_page' => $filters->currentPage(),
                    'last_page' => $filters->lastPage(),
                    'per_page' => $filters->perPage(),
                    'total' => $filters->total(),
                ]
            ]);
        }

        // Regular page load
        $filters = LeadFilter::with('creator')
            ->orderBy('is_global', 'desc')
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        return view('admin.filters.index', compact('filters'));
    }

    /**
     * Show the form for creating a new filter
     */
    public function create()
    {
        $leadStatuses = LeadStatus::all();
        $campaigns = Campaign::where('status', 'active')->get();
        $products = Product::all();
        $users = User::all();

        $filterOptions = $this->filterService->getFilterOptions();

        return view('admin.filters.create', compact('leadStatuses', 'campaigns', 'products', 'users', 'filterOptions'));
    }

    /**
     * Store a newly created filter
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'group_title' => 'nullable|string|max:100',
            'description' => 'nullable|string',
            'is_global' => 'required|boolean',
            'is_active' => 'required|boolean',
            'sort_order' => 'nullable|integer|min:0',

            // Filter conditions
            'conditions.status' => 'nullable|array',
            'conditions.priority' => 'nullable|array',
            'conditions.source_platform' => 'nullable|array',
            'conditions.campaign_id' => 'nullable|array',
            'conditions.product_id' => 'nullable|array',
            'conditions.assigned_to' => 'nullable|array',
            'conditions.city' => 'nullable|array',
            'conditions.state' => 'nullable|array',
            'conditions.country' => 'nullable|array',
            'conditions.date_range.field' => 'nullable|in:created_at,updated_at',
            'conditions.date_range.start' => 'nullable|date',
            'conditions.date_range.end' => 'nullable|date|after_or_equal:conditions.date_range.start',
            'conditions.has_follow_up' => 'nullable|boolean',
            'conditions.is_overdue' => 'nullable|boolean',
            'conditions.is_proper' => 'nullable|boolean',
            'conditions.search' => 'nullable|string|max:255',
        ]);

        // Build filter conditions array
        $filterConditions = $this->buildFilterConditions($request->input('conditions', []));

        // Validate conditions
        $conditionErrors = $this->filterService->validateConditions($filterConditions);
        if (!empty($conditionErrors)) {
            return back()->withErrors(['conditions' => $conditionErrors])->withInput();
        }

        $filter = LeadFilter::create([
            'name' => $validated['name'],
            'group_title' => $validated['group_title'] ?? null,
            'description' => $validated['description'] ?? null,
            'filter_conditions' => $filterConditions,
            'is_global' => $validated['is_global'],
            'created_by' => $validated['is_global'] ? null : Auth::id(),
            'is_active' => $validated['is_active'],
            'sort_order' => $validated['sort_order'] ?? 0,
        ]);

        // Check if AJAX request
        if ($request->ajax() || $request->input('ajax')) {
            return response()->json([
                'success' => true,
                'message' => 'Filter created successfully',
                'data' => $filter
            ]);
        }

        return redirect()->route('admin.filters.index')
            ->with('success', 'Filter created successfully');
    }

    /**
     * Display the specified filter
     */
    public function show($id)
    {
        $filter = LeadFilter::with('creator')->findOrFail($id);

        // Get preview count
        $user = Auth::user();
        $previewCount = $this->filterService->getFilteredCount($filter->filter_conditions, $user);

        return view('admin.filters.show', compact('filter', 'previewCount'));
    }

    /**
     * Show the form for editing the specified filter
     */
    public function edit(Request $request, $id)
    {
        $filter = LeadFilter::findOrFail($id);

        // Check if AJAX request
        if ($request->ajax() || $request->input('ajax')) {
            return response()->json([
                'success' => true,
                'data' => $filter
            ]);
        }

        $leadStatuses = LeadStatus::all();
        $campaigns = Campaign::where('status', 'active')->get();
        $products = Product::all();
        $users = User::all();
        $filterOptions = $this->filterService->getFilterOptions();

        return view('admin.filters.edit', compact('filter', 'leadStatuses', 'campaigns', 'products', 'users', 'filterOptions'));
    }

    /**
     * Update the specified filter
     */
    public function update(Request $request, $id)
    {
        $filter = LeadFilter::findOrFail($id);

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'group_title' => 'nullable|string|max:100',
            'description' => 'nullable|string',
            'is_global' => 'required|boolean',
            'is_active' => 'required|boolean',
            'sort_order' => 'nullable|integer|min:0',

            // Filter conditions
            'conditions.status' => 'nullable|array',
            'conditions.priority' => 'nullable|array',
            'conditions.source_platform' => 'nullable|array',
            'conditions.campaign_id' => 'nullable|array',
            'conditions.product_id' => 'nullable|array',
            'conditions.assigned_to' => 'nullable|array',
            'conditions.city' => 'nullable|array',
            'conditions.state' => 'nullable|array',
            'conditions.country' => 'nullable|array',
            'conditions.date_range.field' => 'nullable|in:created_at,updated_at',
            'conditions.date_range.start' => 'nullable|date',
            'conditions.date_range.end' => 'nullable|date|after_or_equal:conditions.date_range.start',
            'conditions.has_follow_up' => 'nullable|boolean',
            'conditions.is_overdue' => 'nullable|boolean',
            'conditions.is_proper' => 'nullable|boolean',
            'conditions.search' => 'nullable|string|max:255',
        ]);

        // Build filter conditions array
        $filterConditions = $this->buildFilterConditions($request->input('conditions', []));

        // Validate conditions
        $conditionErrors = $this->filterService->validateConditions($filterConditions);
        if (!empty($conditionErrors)) {
            return back()->withErrors(['conditions' => $conditionErrors])->withInput();
        }

        $filter->update([
            'name' => $validated['name'],
            'group_title' => $validated['group_title'] ?? null,
            'description' => $validated['description'] ?? null,
            'filter_conditions' => $filterConditions,
            'is_global' => $validated['is_global'],
            'created_by' => $validated['is_global'] ? null : ($filter->created_by ?? Auth::id()),
            'is_active' => $validated['is_active'],
            'sort_order' => $validated['sort_order'] ?? 0,
        ]);

        // Check if AJAX request
        if ($request->ajax() || $request->input('ajax')) {
            return response()->json([
                'success' => true,
                'message' => 'Filter updated successfully',
                'data' => $filter
            ]);
        }

        return redirect()->route('admin.filters.index')
            ->with('success', 'Filter updated successfully');
    }

    /**
     * Remove the specified filter
     */
    public function destroy(Request $request, $id)
    {
        $filter = LeadFilter::findOrFail($id);
        $filter->delete();

        // Check if AJAX request
        if ($request->ajax() || $request->input('ajax')) {
            return response()->json([
                'success' => true,
                'message' => 'Filter deleted successfully'
            ]);
        }

        return redirect()->route('admin.filters.index')
            ->with('success', 'Filter deleted successfully');
    }

    /**
     * Toggle filter active status
     */
    public function toggleActive(Request $request, $id)
    {
        $filter = LeadFilter::findOrFail($id);
        $filter->is_active = !$filter->is_active;
        $filter->save();

        // Check if AJAX request
        if ($request->ajax() || $request->input('ajax')) {
            return response()->json([
                'success' => true,
                'message' => 'Filter status updated successfully'
            ]);
        }

        return back()->with('success', 'Filter status updated successfully');
    }

    /**
     * Preview filter results (AJAX)
     */
    public function preview(Request $request)
    {
        $conditions = $this->buildFilterConditions($request->input('conditions', []));

        $user = Auth::user();
        $count = $this->filterService->getFilteredCount($conditions, $user);

        return response()->json([
            'success' => true,
            'count' => $count,
            'message' => "This filter will return {$count} lead(s)",
        ]);
    }

    /**
     * Build filter conditions array from request
     */
    protected function buildFilterConditions(array $conditions): array
    {
        $filterConditions = [];

        // Remove empty arrays and null values
        foreach ($conditions as $key => $value) {
            if ($key === 'date_range' && is_array($value)) {
                // Handle date range specially
                $dateRange = [];
                if (!empty($value['field']))
                    $dateRange['field'] = $value['field'];
                if (!empty($value['start']))
                    $dateRange['start'] = $value['start'];
                if (!empty($value['end']))
                    $dateRange['end'] = $value['end'];

                if (!empty($dateRange)) {
                    $filterConditions['date_range'] = $dateRange;
                }
            } elseif (is_array($value) && !empty($value)) {
                $filterConditions[$key] = array_values($value); // Re-index array
            } elseif (is_bool($value) || ($value !== null && $value !== '')) {
                $filterConditions[$key] = $value;
            }
        }

        return $filterConditions;
    }
}
