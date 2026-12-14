<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;

class RolePermissionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Reset cached roles and permissions
        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();

        // Create Permissions
        $permissions = [
            // Lead Management
            'view-leads',
            'create-leads',
            'edit-leads',
            'delete-leads',
            'assign-leads',
            
            // Follow-up Management
            'view-follow-ups',
            'create-follow-ups',
            'edit-follow-ups',
            'delete-follow-ups',
            
            // Conversion Management
            'view-conversions',
            'create-conversions',
            'edit-conversions',
            'delete-conversions',
            
            // User Management
            'view-users',
            'create-users',
            'edit-users',
            'delete-users',
            
            // Campaign Management
            'view-campaigns',
            'create-campaigns',
            'edit-campaigns',
            'delete-campaigns',
            
            // Reports
            'view-reports',
            'export-reports',
            
            // SLA Management
            'view-sla-configurations',
            'manage-sla-configurations',
            'view-sla-reports',
            'export-sla-reports',
            
            // Settings
            'manage-settings',
        ];

        foreach ($permissions as $permission) {
            Permission::firstOrCreate(['name' => $permission]);
        }

        // Create Roles and Assign Permissions

        // Admin Role - Full Access
        $adminRole = Role::firstOrCreate(['name' => 'Admin']);
        $adminRole->syncPermissions(Permission::all());

        // Manager Role - Team Management
        $managerRole = Role::firstOrCreate(['name' => 'Manager']);
        $managerRole->syncPermissions([
            'view-leads',
            'create-leads',
            'edit-leads',
            'assign-leads',
            'view-follow-ups',
            'create-follow-ups',
            'edit-follow-ups',
            'view-conversions',
            'create-conversions',
            'edit-conversions',
            'view-users',
            'view-campaigns',
            'view-reports',
            'export-reports',
            'view-sla-configurations',
            'manage-sla-configurations',
            'view-sla-reports',
            'export-sla-reports',
        ]);

        // Team Lead Role - Lead Management + Team Assignment
        $teamLeadRole = Role::firstOrCreate(['name' => 'Team Lead']);
        $teamLeadRole->syncPermissions([
            'view-leads',
            'create-leads',
            'edit-leads',
            'assign-leads',
            'view-follow-ups',
            'create-follow-ups',
            'edit-follow-ups',
            'view-conversions',
            'create-conversions',
            'edit-conversions',
            'view-users',
            'view-reports',
        ]);

        // Sales Executive Role - Lead Management
        $salesRole = Role::firstOrCreate(['name' => 'Sales Executive']);
        $salesRole->syncPermissions([
            'view-leads',
            'create-leads',
            'edit-leads',
            'view-follow-ups',
            'create-follow-ups',
            'edit-follow-ups',
            'view-conversions',
            'create-conversions',
        ]);

        $this->command->info('Roles and permissions created successfully!');
    }
}

