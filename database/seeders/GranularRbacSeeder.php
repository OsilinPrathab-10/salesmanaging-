<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;
use App\Models\User;

class GranularRbacSeeder extends Seeder
{
    public function run(): void
    {
        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();

        // Define Modules and their Actions
        $modules = [
            'leads' => ['view', 'create', 'edit', 'delete', 'assign', 'import', 'export'],
            'campaigns' => ['view', 'create', 'edit', 'delete'],
            'customers' => ['view', 'create', 'edit', 'delete'],
            'users' => ['view', 'create', 'edit', 'delete'],
            'roles' => ['view', 'create', 'edit', 'delete'],
            'permissions' => ['view', 'create', 'edit', 'delete'],
            'reports' => ['view', 'export'],
            'live_mic' => ['access', 'monitor'],
            'settings' => ['view', 'update'],
        ];

        foreach ($modules as $module => $actions) {
            foreach ($actions as $action) {
                Permission::findOrCreate("$module.$action");
            }
        }

        // --- Role Definitions ---

        // 1. Admin: Everything
        $admin = Role::findOrCreate('Admin');
        $admin->syncPermissions(Permission::all());

        // 2. Manager: All Leads, All Reports, Team Assignments
        $manager = Role::findOrCreate('Manager');
        $manager->syncPermissions([
            'leads.view',
            'leads.create',
            'leads.edit',
            'leads.assign',
            'leads.export',
            'customers.view',
            'reports.view',
            'reports.export',
            'users.view',
        ]);

        // 3. Sales: Only Assigned Leads (Scoping handled in Controller)
        $sales = Role::findOrCreate('Sales Executive');
        $sales->syncPermissions([
            'leads.view',
            'leads.create',
            'leads.edit',
            'customers.view',
        ]);

        // 4. Digital Marketing: Campaigns + Leads Import
        $marketing = Role::findOrCreate('Digital Marketing');
        $marketing->syncPermissions([
            'campaigns.view',
            'campaigns.create',
            'campaigns.edit',
            'campaigns.delete',
            'leads.view',
            'leads.import',
            'reports.view',
        ]);

        // Assign Admin role to existing users for testing
        $firstUser = User::first();
        if ($firstUser) {
            $firstUser->syncRoles(['Admin']);
        }
    }
}

