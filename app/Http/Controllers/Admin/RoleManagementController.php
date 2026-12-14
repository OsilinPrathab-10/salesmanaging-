<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;
use Illuminate\Support\Facades\Log;

class RoleManagementController extends Controller
{
    /**
     * Display a listing of the roles.
     */
    public function index(Request $request)
    {
        if ($request->ajax()) {
            $roles = Role::withCount('permissions')->get();
            return response()->json(['success' => true, 'data' => $roles]);
        }
        return view('admin.roles.index');
    }

    /**
     * Show the form for creating a new role.
     */
    public function create()
    {
        $permissions = Permission::all()->groupBy(function($item) {
            return explode('.', $item->name)[0] ?? 'general';
        });
        
        $html = view('admin.roles.partials.role-modal', compact('permissions'))->render();
        return response()->json(['success' => true, 'html' => $html]);
    }

    /**
     * Store a newly created role in storage.
     */
    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|unique:roles,name',
            'permissions' => 'required|array',
        ]);

        $role = Role::create(['name' => $request->name]);
        $role->syncPermissions($request->permissions);

        app()->make(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();

        return response()->json(['success' => true, 'message' => 'Role created successfully!']);
    }

    /**
     * Show the form for editing the specified role.
     */
    public function edit(Role $role)
    {
        $rolePermissions = $role->permissions->pluck('name')->toArray();
        $permissions = Permission::all()->groupBy(function($item) {
            return explode('.', $item->name)[0] ?? 'general';
        });

        $html = view('admin.roles.partials.role-modal', compact('role', 'permissions', 'rolePermissions'))->render();
        return response()->json(['success' => true, 'html' => $html]);
    }

    /**
     * Update the specified role in storage.
     */
    public function update(Request $request, Role $role)
    {
        $request->validate([
            'name' => 'required|unique:roles,name,' . $role->id,
            'permissions' => 'required|array',
        ]);

        // Block renaming protected roles, but still allow permission updates
        if (in_array($role->name, ['Admin', 'Super Admin'])) {
            if ($request->name !== $role->name) {
                return response()->json(['success' => false, 'message' => $role->name . ' role name cannot be changed.'], 403);
            }
            // Allow syncing permissions only
            $role->syncPermissions($request->permissions);
            app()->make(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();
            return response()->json(['success' => true, 'message' => 'Permissions updated successfully!']);
        }

        $role->update(['name' => $request->name]);
        $role->syncPermissions($request->permissions);
        
        app()->make(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();

        return response()->json(['success' => true, 'message' => 'Role updated successfully!']);
    }

    /**
     * Remove the specified role from storage.
     */
    public function destroy(Role $role)
    {
        if ($role->name === 'Admin' || $role->name === 'Super Admin') {
            return response()->json(['success' => false, 'message' => 'Admin role cannot be deleted.'], 403);
        }

        $role->delete();
        
        app()->make(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();

        return response()->json(['success' => true, 'message' => 'Role deleted successfully!']);
    }
}
