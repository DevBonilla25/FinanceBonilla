<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolesAndPermissionsSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $permissions = [
            'access_panel', 'view_companies', 'manage_companies',
            'view_customers', 'view_portfolio', 'create_cutoffs', 'assign_cutoffs',
            'manage_collection_actions', 'manage_payment_promises',
            'report_collections', 'reconcile_collections', 'view_kpis',
            'manage_users', 'manage_roles', 'run_morfeus_sync',
        ];

        foreach ($permissions as $permission) {
            Permission::findOrCreate($permission, 'web');
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        Role::findOrCreate('administrador', 'web')->syncPermissions($permissions);
        Role::findOrCreate('supervisor', 'web')->syncPermissions([
            'access_panel', 'view_companies', 'view_customers', 'view_portfolio',
            'create_cutoffs', 'assign_cutoffs', 'manage_collection_actions',
            'manage_payment_promises', 'report_collections', 'reconcile_collections',
            'view_kpis', 'run_morfeus_sync',
        ]);
        Role::findOrCreate('gestor', 'web')->syncPermissions([
            'access_panel', 'view_customers', 'view_portfolio',
            'manage_collection_actions', 'manage_payment_promises', 'report_collections',
        ]);
        Role::findOrCreate('auditor', 'web')->syncPermissions([
            'access_panel', 'view_companies', 'view_customers', 'view_portfolio', 'view_kpis',
        ]);

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
