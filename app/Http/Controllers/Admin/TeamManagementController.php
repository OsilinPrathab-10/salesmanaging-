<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Team;
use Illuminate\Http\Request;

class TeamManagementController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        if ($request->ajax()) {
            $query = Team::withCount(['users', 'campaigns']);

            if ($request->filled('search')) {
                $search = $request->search;
                $query->where('name', 'like', "%{$search}%");
            }

            if ($request->filled('type')) {
                $isInternal = $request->type === 'internal';
                $query->where('is_internal', $isInternal);
            }

            $teams = $query->latest()->paginate($request->get('per_page', 25));

            return response()->json([
                'success' => true,
                'data' => $teams->map(function ($team) {
                    return [
                        'id' => $team->id,
                        'name' => $team->name,
                        'is_internal' => $team->is_internal,
                        'users_count' => $team->users_count,
                        'campaigns_count' => $team->campaigns_count,
                        'created_at' => $team->created_at->format('Y-m-d'),
                    ];
                }),
                'pagination' => [
                    'total' => $teams->total(),
                    'per_page' => $teams->perPage(),
                    'current_page' => $teams->currentPage(),
                    'last_page' => $teams->lastPage(),
                ]
            ]);
        }

        return view('admin.marketing-teams.index');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255|unique:teams,name',
            'is_internal' => 'nullable|boolean',
        ]);

        $team = Team::create([
            'name' => $validated['name'],
            'is_internal' => $request->boolean('is_internal'),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Team created successfully!',
            'data' => $team
        ]);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Team $team)
    {
        return response()->json([
            'success' => true,
            'data' => $team
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Team $team)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255|unique:teams,name,' . $team->id,
            'is_internal' => 'nullable|boolean',
        ]);

        $team->update([
            'name' => $validated['name'],
            'is_internal' => $request->boolean('is_internal'),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Team updated successfully!',
            'data' => $team
        ]);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Team $team)
    {
        if ($team->users()->count() > 0 || $team->campaigns()->count() > 0) {
            return response()->json([
                'success' => false,
                'message' => 'Cannot delete team with assigned users or campaigns.'
            ], 400);
        }

        $team->delete();

        return response()->json([
            'success' => true,
            'message' => 'Team deleted successfully!'
        ]);
    }
}
