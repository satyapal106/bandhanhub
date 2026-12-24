<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;
use App\Models\User;

class RolePermissionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Reset cached roles and permissions
        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();

        // Standard & Granular Permissions for Admin Panel Modules
        $permissions = [
            // User Management
            'users.view', 'users.create', 'users.edit', 'users.delete', 'users.block', 'users.verify',
            'view_users', 'edit_users', 'delete_users', 'block_users', 'suspend_users', 'verify_users', 'manage_users', 'export_users',

            // KYC & Moderation
            'kyc.view', 'kyc.approve', 'kyc.reject',

            // Subscriptions
            'subscriptions.view', 'subscriptions.manage', 'manage_subscriptions',

            // Payments
            'payments.view', 'payments.reconcile', 'payments.refund', 'manage_payments',

            // Reports & Logs
            'reports.view', 'reports.export', 'view_reports', 'view_activity_logs', 'manage_admin_notes',

            // Master Data
            'masters.view', 'masters.create', 'masters.edit', 'masters.delete', 'manage_master_data',

            // Content & Site Settings
            'content.view', 'content.manage', 'manage_settings',

            // Admin Management & Roles
            'admins.view', 'admins.create', 'admins.edit', 'admins.delete', 'manage_roles',
        ];

        foreach ($permissions as $permission) {
            Permission::firstOrCreate(['name' => $permission]);
        }

        // Roles
        $superAdmin = Role::firstOrCreate(['name' => 'Super Admin']);
        $superAdmin->givePermissionTo(Permission::all());

        $manager = Role::firstOrCreate(['name' => 'Manager']);
        $manager->givePermissionTo([
            'users.view', 'users.create', 'users.edit', 'users.block', 'users.verify',
            'kyc.view', 'kyc.approve', 'kyc.reject',
            'subscriptions.view', 'subscriptions.manage',
            'payments.view',
            'reports.view', 'reports.export',
            'masters.view', 'masters.create', 'masters.edit',
            'content.view', 'content.manage',
            'manage_users', 'block_users', 'suspend_users', 'verify_users', 'export_users',
            'view_activity_logs', 'manage_admin_notes', 'manage_master_data', 'view_reports'
        ]);

        $support = Role::firstOrCreate(['name' => 'Support']);
        $support->givePermissionTo([
            'users.view', 'kyc.view', 'reports.view',
            'manage_users', 'view_activity_logs'
        ]);

        // Find the first user (usually the primary admin) and assign Super Admin role
        $adminUser = User::first();
        if ($adminUser) {
            $adminUser->assignRole('Super Admin');
        }
    }
}
