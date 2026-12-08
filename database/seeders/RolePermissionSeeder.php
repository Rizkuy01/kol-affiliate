<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolePermissionSeeder extends Seeder
{
    public const ROLES = ['superadmin', 'admin', 'finance', 'management', 'talent'];

    /**
     * Permission => daftar role yang memilikinya (SRS Lampiran A).
     */
    public const MATRIX = [
        'users.manage'            => ['superadmin'],
        'settings.manage'         => ['superadmin'],
        'master.view'             => ['superadmin', 'admin', 'finance', 'management'],

        'talents.view'            => ['superadmin', 'admin', 'finance', 'management'],
        'talents.manage'          => ['admin'],
        'talents.view_sensitive'  => ['admin', 'finance'],
        'talents.invite'          => ['admin'],
        'talents.anonymize'       => ['superadmin'],

        'campaigns.view'          => ['superadmin', 'admin', 'finance', 'management'],
        'campaigns.manage'        => ['admin'],

        'collaborations.view'     => ['superadmin', 'admin', 'finance', 'management'],
        'collaborations.manage'   => ['admin'],

        'products.view'           => ['superadmin', 'admin', 'finance', 'management'],
        'products.manage'         => ['admin'],

        'shipments.view'          => ['superadmin', 'admin', 'management'],
        'shipments.manage'        => ['admin'],

        'deliverables.view'       => ['superadmin', 'admin', 'management'],
        'deliverables.manage'     => ['admin'],

        'payments.view'           => ['superadmin', 'admin', 'finance', 'management'],
        'payments.create'         => ['admin'],
        'payments.view_bank'      => ['admin', 'finance'],
        'payments.mark_paid'      => ['finance'],
        'payments.add_note'       => ['finance'],

        'reports.operational'     => ['admin', 'management'],
        'reports.finance'         => ['admin', 'finance', 'management'],
        'reports.management'      => ['management'],

        'export.data'             => ['superadmin', 'admin', 'finance', 'management'],
        'activity_log.view'       => ['superadmin', 'admin', 'finance', 'management'],
        'system.jobs.view'        => ['superadmin'],

        'portal.access'           => ['talent'],
    ];

    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (self::ROLES as $role) {
            Role::findOrCreate($role, 'web');
        }

        foreach (array_keys(self::MATRIX) as $permission) {
            Permission::findOrCreate($permission, 'web');
        }

        foreach (self::ROLES as $role) {
            $permissions = collect(self::MATRIX)
                ->filter(fn (array $roles) => in_array($role, $roles, true))
                ->keys()
                ->all();

            Role::findByName($role, 'web')->syncPermissions($permissions);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}