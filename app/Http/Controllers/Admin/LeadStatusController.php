<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\LeadStatus;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class LeadStatusController extends Controller
{
    /**
     * Display a listing of lead statuses with AJAX support
     */
    public function index(Request $request)
    {
        // Check if this is an AJAX request
        if ($request->ajax() || $request->wantsJson() || $request->expectsJson()) {
            $query = LeadStatus::with('parent');

            // Search
            if ($request->filled('search')) {
                $search = $request->search;
                $query->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                        ->orWhere('description', 'like', "%{$search}%");
                });
            }

            // Filter by status
            if ($request->filled('status')) {
                $query->where('is_active', $request->status == 'active' ? 1 : 0);
            }

            // Filter by parent
            if ($request->filled('parent_id')) {
                if ($request->parent_id == 'none') {
                    $query->onlyParents();
                } else {
                    $query->where('parent_id', $request->parent_id);
                }
            }

            if ($request->has('all')) {
                $statuses = $query->orderBy('order')->get();
                return response()->json([
                    'success' => true,
                    'data' => $statuses
                ]);
            }

            $statuses = $query->orderBy('order')->paginate(15);

            return response()->json([
                'success' => true,
                'data' => $statuses->items(),
                'pagination' => [
                    'current_page' => $statuses->currentPage(),
                    'last_page' => $statuses->lastPage(),
                    'per_page' => $statuses->perPage(),
                    'total' => $statuses->total(),
                ]
            ]);
        }

        return view('admin.lead-statuses.index');
    }

    /**
     * Get parent statuses for dropdowns
     */
    public function getParentStatuses()
    {
        $parents = LeadStatus::onlyParents()->active()->orderBy('order')->get(['id', 'name']);

        return response()->json([
            'success' => true,
            'data' => $parents
        ]);
    }

    /**
     * Store a newly created lead status
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'slug' => 'nullable|string|max:255|unique:lead_statuses,slug',
            'parent_id' => 'nullable|exists:lead_statuses,id',
            'color' => 'required|string|max:7', // Hex color code
            'description' => 'nullable|string',
            'order' => 'nullable|integer',
            'is_active' => 'nullable|boolean',
            'min_outgoing_calls' => 'nullable|integer|min:0',
            'show_followup_update_screen' => 'nullable|boolean',
        ]);

        // Auto-generate slug if not provided
        if (empty($validated['slug'])) {
            $validated['slug'] = Str::slug($validated['name']);
        }

        $validated['is_active'] = $request->boolean('is_active');
        $validated['show_followup_update_screen'] = $request->boolean('show_followup_update_screen');
        $validated['order'] = $validated['order'] ?? 0;
        $validated['min_outgoing_calls'] = $validated['min_outgoing_calls'] ?? 0;

        $status = LeadStatus::create($validated);

        return response()->json([
            'success' => true,
            'message' => 'Lead status created successfully',
            'data' => $status
        ]);
    }

    /**
     * Display the specified lead status
     */
    public function show($id)
    {
        $status = LeadStatus::with('parent')->findOrFail($id);

        return response()->json([
            'success' => true,
            'data' => $status
        ]);
    }

    /**
     * Update the specified lead status
     */
    public function update(Request $request, $id)
    {
        $status = LeadStatus::findOrFail($id);

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'slug' => 'nullable|string|max:255|unique:lead_statuses,slug,' . $id,
            'parent_id' => [
                'nullable',
                'exists:lead_statuses,id',
                function ($attribute, $value, $fail) use ($id) {
                    if ($value == $id) {
                        $fail('A lead status cannot be its own parent.');
                    }
                },
            ],
            'color' => 'required|string|max:7',
            'description' => 'nullable|string',
            'order' => 'nullable|integer',
            'is_active' => 'nullable|boolean',
            'min_outgoing_calls' => 'nullable|integer|min:0',
            'show_followup_update_screen' => 'nullable|boolean',
        ]);

        // Auto-generate slug if not provided
        if (empty($validated['slug'])) {
            $validated['slug'] = Str::slug($validated['name']);
        }

        $validated['is_active'] = $request->boolean('is_active');
        $validated['show_followup_update_screen'] = $request->boolean('show_followup_update_screen');
        $validated['order'] = $validated['order'] ?? 0;
        $validated['min_outgoing_calls'] = $validated['min_outgoing_calls'] ?? 0;

        $status->update($validated);

        return response()->json([
            'success' => true,
            'message' => 'Lead status updated successfully',
            'data' => $status
        ]);
    }

    /**
     * Remove the specified lead status
     */
    public function destroy($id)
    {
        $status = LeadStatus::findOrFail($id);

        // Check if has children
        if ($status->children()->count() > 0) {
            return response()->json([
                'success' => false,
                'message' => 'Cannot delete status. It has ' . $status->children()->count() . ' active sub-statuses. Delete them first.'
            ], 422);
        }

        // Check if any leads are using this status
        if ($status->leads()->count() > 0) {
            return response()->json([
                'success' => false,
                'message' => 'Cannot delete status. It is being used by ' . $status->leads()->count() . ' lead(s).'
            ], 422);
        }

        $status->delete();

        return response()->json([
            'success' => true,
            'message' => 'Lead status deleted successfully'
        ]);
    }

    /**
     * Toggle lead status active status
     */
    public function toggleStatus($id)
    {
        $status = LeadStatus::findOrFail($id);
        $status->is_active = !$status->is_active;
        $status->save();

        return response()->json([
            'success' => true,
            'message' => 'Lead status updated successfully',
            'data' => $status
        ]);
    }

    /**
     * Get children statuses for a parent
     */
    public function getChildren($parentId)
    {
        $children = LeadStatus::where('parent_id', $parentId)->active()->orderBy('order')->get(['id', 'name']);

        return response()->json([
            'success' => true,
            'data' => $children
        ]);
    }
}
