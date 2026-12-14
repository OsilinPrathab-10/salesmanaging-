<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;
use App\Models\User;

class BasicRbacSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Reset cached roles and permissions
        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();

        // 1. Create Permissions
        $permissions = [
            // User & Role Management
            'manage-users',
            'manage-roles',
            'manage-teams',
            
            // Lead Operations
            'view-leads',
            'create-leads',
            'edit-leads',
            'delete-leads',
            'assign-leads',
            'export-leads',
            'import-leads',
            
            // Content Management
            'manage-campaigns',
            'manage-products',
            'manage-whatsapp',
            
            // Specialized Tools
            'access-live-mic',
            'view-reports',
            'manage-settings',
        ];

        foreach ($permissions as $permission) {
            Permission::findOrCreate($permission);
        }

        // 2. Create Roles and Assign Permissions
        
        // Super Admin (All permissions)
        $superAdmin = Role::findOrCreate('Super Admin');
        $superAdmin->givePermissionTo(Permission::all());

        // Admin (Operational management)
        $admin = Role::findOrCreate('Admin');
        $admin->givePermissionTo([
            'manage-users',
            'manage-teams',
            'view-leads',
            'create-leads',
            'edit-leads',
            'assign-leads',
            'export-leads',
            'import-leads',
            'manage-campaigns',
            'manage-products',
            'manage-whatsapp',
            'view-reports',
            'manage-settings'
        ]);

        // Manager (Mid-level oversight)
        $manager = Role::findOrCreate('Manager');
        $manager->givePermissionTo([
            'view-leads',
            'create-leads',
            'edit-leads',
            'assign-leads',
            'export-leads',
            'view-reports',
        ]);

        // Sales Executive (Frontend user)
        $executive = Role::findOrCreate('Sales Executive');
        $executive->givePermissionTo([
            'view-leads',
            'create-leads',
            'edit-leads',
        ]);

        // 3. Assign Super Admin to the first user
        $firstUser = User::first();
        if ($firstUser) {
            $firstUser->assignRole('Super Admin');
        }
    }
}

