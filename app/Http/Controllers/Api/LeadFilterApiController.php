<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\LeadFilter;
use App\Services\FilterService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class LeadFilterApiController extends Controller
{
    protected $filterService;

    public function __construct(FilterService $filterService)
    {
        $this->filterService = $filterService;
    }

    /**
     * List all filters available to the authenticated user
     * (Global filters + user's personal filters)
     */
    public function index(Request $request)
    {
        $user = $request->user();
        $grouped = $request->input('grouped', false);

        $filters = LeadFilter::getAvailableFilters($user->id);

        $filterData = $filters->map(function ($filter) {
            return [
                'id' => $filter->id,
                'name' => $filter->name,
                'group_title' => $filter->group_title,
                'description' => $filter->description,
                'is_global' => $filter->is_global,
                'conditions_summary' => $filter->getConditionsSummary(),
                'created_at' => $filter->created_at->format('Y-m-d H:i:s'),
            ];
        });

        // If grouped format requested, group by group_title
        if ($grouped) {
            $groupedFilters = $filterData->groupBy('group_title')->map(function ($items, $groupTitle) {
                return [
                    'group_title' => $groupTitle ?? 'Other',
                    'filters' => $items->values(),
                ];
            })->values();

            return response()->json([
                'success' => true,
                'data' => $groupedFilters,
                'meta' => [
                    'total' => $filters->count(),
                    'groups_count' => $groupedFilters->count(),
                    'global_count' => $filters->where('is_global', true)->count(),
                    'personal_count' => $filters->where('is_global', false)->count(),
                ],
            ]);
        }

        return response()->json([
            'success' => true,
            'data' => $filterData,
            'meta' => [
                'total' => $filters->count(),
                'global_count' => $filters->where('is_global', true)->count(),
                'personal_count' => $filters->where('is_global', false)->count(),
            ],
        ]);
    }

    /**
     * Get a specific filter by ID
     */
    public function show(Request $request, $id)
    {
        $user = $request->user();

        $filter = LeadFilter::active()
            ->availableFor($user->id)
            ->find($id);

        if (!$filter) {
            return response()->json([
                'success' => false,
                'message' => 'Filter not found or not accessible',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data' => [
                'id' => $filter->id,
                'name' => $filter->name,
                'group_title' => $filter->group_title,
                'description' => $filter->description,
                'filter_conditions' => $filter->filter_conditions,
                'is_global' => $filter->is_global,
                'conditions_summary' => $filter->getConditionsSummary(),
                'created_at' => $filter->created_at->format('Y-m-d H:i:s'),
                'updated_at' => $filter->updated_at->format('Y-m-d H:i:s'),
            ],
        ]);
    }

    /**
     * Create a new personal filter
     */
    public function store(Request $request)
    {
        $user = $request->user();

        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'group_title' => 'nullable|string|max:100',
            'description' => 'nullable|string',
            'filter_conditions' => 'required|array',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors(),
            ], 422);
        }

        // Validate filter conditions structure
        $conditionErrors = $this->filterService->validateConditions($request->filter_conditions);
        if (!empty($conditionErrors)) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid filter conditions',
                'errors' => $conditionErrors,
            ], 422);
        }

        // Create personal filter (is_global = false)
        $filter = LeadFilter::create([
            'name' => $request->name,
            'group_title' => $request->group_title,
            'description' => $request->description,
            'filter_conditions' => $request->filter_conditions,
            'is_global' => false,
            'created_by' => $user->id,
            'is_active' => true,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Filter created successfully',
            'data' => [
                'id' => $filter->id,
                'name' => $filter->name,
                'description' => $filter->description,
                'filter_conditions' => $filter->filter_conditions,
                'is_global' => $filter->is_global,
                'conditions_summary' => $filter->getConditionsSummary(),
            ],
        ], 201);
    }

    /**
     * Update a personal filter
     */
    public function update(Request $request, $id)
    {
        $user = $request->user();
        $isAdmin = $user->hasRole('admin');

        $filter = LeadFilter::find($id);

        if (!$filter) {
            return response()->json([
                'success' => false,
                'message' => 'Filter not found',
            ], 404);
        }

        // Check permissions
        if (!$filter->canEdit($user->id, $isAdmin)) {
            return response()->json([
                'success' => false,
                'message' => 'You do not have permission to edit this filter',
            ], 403);
        }

        $validator = Validator::make($request->all(), [
            'name' => 'sometimes|required|string|max:255',
            'group_title' => 'nullable|string|max:100',
            'description' => 'nullable|string',
            'filter_conditions' => 'sometimes|required|array',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors(),
            ], 422);
        }

        // Validate filter conditions if provided
        if ($request->has('filter_conditions')) {
            $conditionErrors = $this->filterService->validateConditions($request->filter_conditions);
            if (!empty($conditionErrors)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Invalid filter conditions',
                    'errors' => $conditionErrors,
                ], 422);
            }
        }

        // Update filter
        $filter->update($request->only(['name', 'group_title', 'description', 'filter_conditions']));

        return response()->json([
            'success' => true,
            'message' => 'Filter updated successfully',
            'data' => [
                'id' => $filter->id,
                'name' => $filter->name,
                'description' => $filter->description,
                'filter_conditions' => $filter->filter_conditions,
                'is_global' => $filter->is_global,
                'conditions_summary' => $filter->getConditionsSummary(),
            ],
        ]);
    }

    /**
     * Delete a personal filter
     */
    public function destroy(Request $request, $id)
    {
        $user = $request->user();
        $isAdmin = $user->hasRole('admin');

        $filter = LeadFilter::find($id);

        if (!$filter) {
            return response()->json([
                'success' => false,
                'message' => 'Filter not found',
            ], 404);
        }

        // Check permissions
        if (!$filter->canDelete($user->id, $isAdmin)) {
            return response()->json([
                'success' => false,
                'message' => 'You do not have permission to delete this filter',
            ], 403);
        }

        $filter->delete();

        return response()->json([
            'success' => true,
            'message' => 'Filter deleted successfully',
        ]);
    }
}
