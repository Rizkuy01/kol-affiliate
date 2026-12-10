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
     *
     * Superadmin ikut mengelola seluruh data operasional (keputusan pemilik produk),
     * tetapi tetap tanpa akses data sensitif dan tanpa hak menandai Paid (BRL-17, NFR-SEC-11).
     */
    public const MATRIX = [
        'users.manage' => ['superadmin'],
        'settings.manage' => ['superadmin'],
        'master.view' => ['superadmin', 'admin', 'finance', 'management'],

        'talents.view' => ['superadmin', 'admin', 'finance', 'management'],
        'talents.manage' => ['superadmin', 'admin'],
        'talents.view_sensitive' => ['admin', 'finance'],
        'talents.invite' => ['superadmin', 'admin'],
        'talents.anonymize' => ['superadmin'],

        'campaigns.view' => ['superadmin', 'admin', 'finance', 'management'],
        'campaigns.manage' => ['superadmin', 'admin'],

        'collaborations.view' => ['superadmin', 'admin', 'finance', 'management'],
        'collaborations.manage' => ['superadmin', 'admin'],

        'products.view' => ['superadmin', 'admin', 'finance', 'management'],
        'products.manage' => ['superadmin', 'admin'],

        'shipments.view' => ['superadmin', 'admin', 'management'],
        'shipments.manage' => ['superadmin', 'admin'],

        'deliverables.view' => ['superadmin', 'admin', 'management'],
        'deliverables.manage' => ['superadmin', 'admin'],

        'payments.view' => ['superadmin', 'admin', 'finance', 'management'],
        'payments.create' => ['superadmin', 'admin'],
        'payments.view_bank' => ['admin', 'finance'],
        'payments.mark_paid' => ['finance'],
        'payments.add_note' => ['finance'],

        'reports.operational' => ['admin', 'management'],
        'reports.finance' => ['admin', 'finance', 'management'],
        'reports.management' => ['management'],

        'export.data' => ['superadmin', 'admin', 'finance', 'management'],
        'activity_log.view' => ['superadmin', 'admin', 'finance', 'management'],
        'system.jobs.view' => ['superadmin'],

        'portal.access' => ['talent'],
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
