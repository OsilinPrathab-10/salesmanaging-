<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;

class MigratePermissionsFormat extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'permissions:migrate-format';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Migrate old string-based permissions (view-leads) to the new dot-notation format (leads.view)';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $oldNewMap = [
            'view-leads' => 'leads.view',
            'create-leads' => 'leads.create',
            'edit-leads' => 'leads.edit',
            'delete-leads' => 'leads.delete',
            'assign-leads' => 'leads.assign',
            'export-leads' => 'leads.export',
            'import-leads' => 'leads.import',
            'view-users' => 'users.view',
            'create-users' => 'users.create',
            'edit-users' => 'users.edit',
            'delete-users' => 'users.delete',
            'view-campaigns' => 'campaigns.view',
            'create-campaigns' => 'campaigns.create',
            'edit-campaigns' => 'campaigns.edit',
            'delete-campaigns' => 'campaigns.delete',
            'view-reports' => 'reports.view',
            'export-reports' => 'reports.export',
            'manage-settings' => 'settings.view',
            'manage-roles' => 'roles.view',
            'manage-products' => 'products.view',
            'manage-whatsapp' => 'whatsapp.view',
            'manage-teams' => 'teams.view',
            'manage-campaigns' => 'campaigns.view',
            'manage-users' => 'users.view',
            'view-conversions' => 'conversions.view',
            'create-conversions' => 'conversions.create',
            'edit-conversions' => 'conversions.edit',
            'delete-conversions' => 'conversions.delete',
            'view-follow-ups' => 'follow-ups.view',
            'create-follow-ups' => 'follow-ups.create',
            'edit-follow-ups' => 'follow-ups.edit',
            'delete-follow-ups' => 'follow-ups.delete',
            'view-sla-configurations' => 'sla-configurations.view',
            'manage-sla-configurations' => 'sla-configurations.manage',
            'view-sla-reports' => 'sla-reports.view',
            'export-sla-reports' => 'sla-reports.export',
        ];

        $this->info('Ensuring new permissions exist...');
        foreach (array_values($oldNewMap) as $newPerm) {
            Permission::firstOrCreate(['name' => $newPerm, 'guard_name' => 'web']);
        }

        $this->info('Updating roles with new permissions...');
        $updatesCount = 0;
        foreach (Role::all() as $role) {
            $perms = $role->permissions->pluck('name')->toArray();
            $newPerms = [];
            $changed = false;
            
            foreach ($perms as $perm) {
                if (isset($oldNewMap[$perm])) {
                    if (!in_array($oldNewMap[$perm], $newPerms)) {
                        $newPerms[] = $oldNewMap[$perm];
                    }
                    $changed = true;
                } else {
                    if (!in_array($perm, $newPerms)) {
                        $newPerms[] = $perm;
                    }
                }
            }
            
            if ($changed) {
                $role->syncPermissions($newPerms);
                $this->line("Updated role: {$role->name}");
                $updatesCount++;
            }
        }

        $this->info('Deleting old permissions...');
        $deletedCount = 0;
        foreach (array_keys($oldNewMap) as $oldPerm) {
            $permission = Permission::where('name', $oldPerm)->first();
            if ($permission) {
                $permission->delete();
                $deletedCount++;
            }
        }

        // Clear Spatie cache
        app()->make(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();

        $this->info("Migration complete! Roles updated: $updatesCount. Old permissions deleted: $deletedCount.");
    }
}
