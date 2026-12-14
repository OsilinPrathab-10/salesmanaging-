<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Lead;
use App\Models\Conversion;
use App\Models\Product;
use App\Models\Team;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

class UserManagementController extends Controller
{
    /**
     * Display users listing (AJAX DataTable)
     */
    public function index(Request $request)
    {
        if ($request->ajax()) {
            $query = User::with(['roles', 'primaryLanguage', 'secondaryLanguage', 'otherLanguage']);

            // Apply filters
            if ($request->filled('role')) {
                $query->role($request->role);
            }

            if ($request->filled('status')) {
                $isActive = $request->status === 'active';
                $query->where('is_active', $isActive);
            }

            if ($request->filled('search')) {
                $search = $request->search;
                $query->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%");
                });
            }

            $users = $query->latest()->paginate($request->get('per_page', 25));

            return response()->json([
                'success' => true,
                'data' => $users->map(function ($user) {
                    return [
                        'id' => $user->id,
                        'name' => $user->name,
                        'email' => $user->email,
                        'phone' => $user->phone ?? 'N/A',
                        'roles' => $user->roles->pluck('name')->implode(', '),
                        'languages' => collect([
                            $user->primaryLanguage?->name,
                            $user->secondaryLanguage?->name,
                            $user->otherLanguage?->name
                        ])->filter()->implode(', ') ?: 'None',
                        'is_active' => $user->is_active,
                        'created_at' => $user->created_at->format('Y-m-d'),
                        'assigned_leads_count' => $user->assignedLeads()->count(),
                        'conversions_count' => $user->conversions()->count(),
                    ];
                }),
                'pagination' => [
                    'total' => $users->total(),
                    'per_page' => $users->perPage(),
                    'current_page' => $users->currentPage(),
                    'last_page' => $users->lastPage(),
                ]
            ]);
        }

        return view('admin.users.index');
    }

    /**
     * Show create form in modal (AJAX)
     */
    public function create()
    {
        $roles = Role::all(['id', 'name']);
        $languages = \App\Models\Language::where('is_active', true)->orderBy('display_order')->get(['id', 'name']);
        $products = Product::where('is_active', true)->orderBy('display_order')->get(['id', 'name']);
        $teams = Team::orderBy('name')->get(['id', 'name']);

        return response()->json([
            'success' => true,
            'html' => view('admin.users.partials.create-form', compact('roles', 'languages', 'products', 'teams'))->render()
        ]);
    }

    /**
     * Store new user (AJAX)
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255', 'regex:/^[a-zA-Z\s]+$/'],
            'email' => 'required|email|unique:users,email',
            'phone' => ['nullable', 'string', 'digits:10'],
            'password' => 'required|string|min:8|confirmed',
            'role' => 'required|exists:roles,name',
            'is_active' => 'nullable',
            'primary_language_id' => 'nullable|exists:languages,id',
            'secondary_language_id' => 'nullable|exists:languages,id',
            'other_language_id' => 'nullable|exists:languages,id',
            'product_ids' => 'nullable|array',
            'product_ids.*' => 'exists:products,id',
            'team_id' => 'nullable|exists:teams,id',
        ], [
            'name.regex' => 'Name should only contain alphabets and spaces.',
            'phone.digits' => 'Phone number must be exactly 10 digits.',
        ]);

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'],
            'password' => Hash::make($validated['password']),
            'is_active' => $request->boolean('is_active'),
            'primary_language_id' => $request->filled('primary_language_id') ? $request->primary_language_id : null,
            'secondary_language_id' => $request->filled('secondary_language_id') ? $request->secondary_language_id : null,
            'other_language_id' => $request->filled('other_language_id') ? $request->other_language_id : null,
            'team_id' => $request->filled('team_id') ? $request->team_id : null,
        ]);

        $user->assignRole($validated['role']);

        // Sync product assignments
        $user->products()->sync($request->input('product_ids', []));

        return response()->json([
            'success' => true,
            'message' => 'User created successfully!',
            'data' => $user
        ]);
    }

    /**
     * Show user details in modal (AJAX)
     */
    public function show($id)
    {
        $user = User::with(['roles', 'primaryLanguage', 'secondaryLanguage', 'otherLanguage'])->findOrFail($id);

        return response()->json([
            'success' => true,
            'html' => view('admin.users.partials.view-modal', compact('user'))->render()
        ]);
    }

    /**
     * Show edit form in modal (AJAX)
     */
    public function edit($id)
    {
        $user = User::with(['roles', 'products'])->findOrFail($id);
        $roles = Role::all(['id', 'name']);
        $languages = \App\Models\Language::where('is_active', true)->orderBy('display_order')->get(['id', 'name']);
        $products = Product::where('is_active', true)->orderBy('display_order')->get(['id', 'name']);
        $teams = Team::orderBy('name')->get(['id', 'name']);

        return response()->json([
            'success' => true,
            'html' => view('admin.users.partials.edit-form', compact('user', 'roles', 'languages', 'products', 'teams'))->render()
        ]);
    }

    /**
     * Update user (AJAX)
     */
    public function update(Request $request, $id)
    {
        $user = User::findOrFail($id);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255', 'regex:/^[a-zA-Z\s]+$/'],
            'email' => 'required|email|unique:users,email,' . $id,
            'phone' => ['nullable', 'string', 'digits:10'],
            'password' => 'nullable|string|min:8|confirmed',
            'role' => 'required|exists:roles,name',
            'is_active' => 'nullable',
            'primary_language_id' => 'nullable|exists:languages,id',
            'secondary_language_id' => 'nullable|exists:languages,id',
            'other_language_id' => 'nullable|exists:languages,id',
            'product_ids' => 'nullable|array',
            'product_ids.*' => 'exists:products,id',
            'team_id' => 'nullable|exists:teams,id',
        ], [
            'name.regex' => 'Name should only contain alphabets and spaces.',
            'phone.digits' => 'Phone number must be exactly 10 digits.',
        ]);

        $updateData = [
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'],
            'is_active' => $request->boolean('is_active'),
            'primary_language_id' => $request->filled('primary_language_id') ? $request->primary_language_id : null,
            'secondary_language_id' => $request->filled('secondary_language_id') ? $request->secondary_language_id : null,
            'other_language_id' => $request->filled('other_language_id') ? $request->other_language_id : null,
            'team_id' => $request->filled('team_id') ? $request->team_id : null,
        ];

        if (!empty($validated['password'])) {
            $updateData['password'] = Hash::make($validated['password']);
        }

        $user->update($updateData);
        $user->syncRoles([$validated['role']]);

        // Sync product assignments
        $user->products()->sync($request->input('product_ids', []));

        return response()->json([
            'success' => true,
            'message' => 'User updated successfully!',
            'data' => $user
        ]);
    }

    /**
     * Delete user (AJAX)
     */
    public function destroy($id)
    {
        $user = User::findOrFail($id);

        // Check if user has assigned leads
        $assignedLeadsCount = $user->assignedLeads()->count();

        if ($assignedLeadsCount > 0) {
            return response()->json([
                'success' => false,
                'message' => "Cannot delete user. They have {$assignedLeadsCount} assigned leads. Please reassign them first."
            ], 400);
        }

        $user->delete();

        return response()->json([
            'success' => true,
            'message' => 'User deleted successfully!'
        ]);
    }

    /**
     * Toggle user active status (AJAX)
     */
    public function toggleStatus($id)
    {
        $user = User::findOrFail($id);
        $user->is_active = !$user->is_active;
        $user->save();

        return response()->json([
            'success' => true,
            'message' => 'User status updated successfully!',
            'is_active' => $user->is_active
        ]);
    }

    /**
     * Get user performance data (AJAX)
     */
    public function performance(Request $request)
    {
        $userId = $request->get('user_id');
        $dateFrom = $request->get('date_from', now()->subDays(30)->format('Y-m-d'));
        $dateTo = $request->get('date_to', now()->format('Y-m-d'));

        $query = User::role(['Sales Executive', 'Manager'])
            ->with(['assignedLeads', 'conversions']);

        if ($userId) {
            $query->where('id', $userId);
        }

        $users = $query->get()->map(function ($user) use ($dateFrom, $dateTo) {
            // Get leads assigned to this user in the date range
            $leads = $user->assignedLeads()
                ->whereBetween('created_at', [$dateFrom, $dateTo]);

            $assignedLeads = (clone $leads)->count();

            // Count conversions based on Lead Status = 4 (Converted)
            // This matches the logic in ReportController
            $conversions = (clone $leads)->where('lead_status_id', 4)->count();

            // Calculate conversion rate
            $conversionRate = $assignedLeads > 0 ? round(($conversions / $assignedLeads) * 100, 2) : 0;

            // Calculate total conversion value
            // Use the revenues relationship to sum approved final_amount
            $totalConversionValue = $user->revenues()
                ->where('status', 'approved')
                ->whereBetween('created_at', [$dateFrom, $dateTo])
                ->sum('final_amount');

            return [
                'id' => $user->id,
                'name' => $user->name,
                'assigned_leads' => $assignedLeads,
                'conversions' => $conversions,
                'conversion_rate' => $conversionRate,
                'total_conversion_value' => $totalConversionValue,
            ];
        });

        if ($request->ajax()) {
            return response()->json([
                'html' => view('admin.users.partials.performance-table', compact('users'))->render()
            ]);
        }

        return view('admin.users.performance', compact('users'));
    }
}

