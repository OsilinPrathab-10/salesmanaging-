<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Spatie\Permission\Models\Permission;

class PermissionManagementController extends Controller
{
    public function index(Request $request)
    {
        if ($request->ajax()) {
            $permissions = Permission::all()->map(function($p) {
                return [
                    'id' => $p->id,
                    'name' => $p->name,
                    'module' => explode('.', $p->name)[0] ?? 'general',
                    'created_at' => $p->created_at->format('Y-m-d'),
                ];
            });
            return response()->json(['success' => true, 'data' => $permissions]);
        }
        return view('admin.roles.permissions-index');
    }

    public function create()
    {
        $html = view('admin.roles.partials.permission-modal')->render();
        return response()->json(['success' => true, 'html' => $html]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|unique:permissions,name',
        ]);

        $permission = Permission::create(['name' => $validated['name']]);

        app()->make(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();

        return response()->json([
            'success' => true,
            'message' => 'Permission created successfully!',
            'data' => $permission
        ]);
    }

    public function destroy(Permission $permission)
    {
        $permission->delete();
        app()->make(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();
        return response()->json(['success' => true, 'message' => 'Permission deleted!']);
    }
}
