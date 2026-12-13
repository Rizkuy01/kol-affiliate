<?php

namespace Database\Seeders;

use App\Domain\User\Permissions;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Membuat role dan permission (SRS Lampiran A, matriks di Permissions::DEFAULTS).
 *
 * Aman dijalankan ulang di server yang sudah berjalan: matriks default hanya dipasang
 * untuk permission yang baru dibuat. Hak akses yang sudah diatur Superadmin dari
 * Pengaturan → Hak akses tidak ditimpa.
 */
class RolePermissionSeeder extends Seeder
{
    public const ROLES = ['superadmin', 'admin', 'finance', 'management', 'talent'];

    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (self::ROLES as $role) {
            Role::findOrCreate($role, 'web');
        }

        foreach (Permissions::DEFAULTS as $name => $roles) {
            $permission = Permission::findOrCreate($name, 'web');

            if ($permission->wasRecentlyCreated) {
                $permission->syncRoles($roles);
            }
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
