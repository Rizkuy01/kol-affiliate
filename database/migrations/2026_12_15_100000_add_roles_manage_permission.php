<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Permission `roles.manage` untuk halaman Pengaturan → Hak akses, diberikan ke Superadmin.
 * Instalasi baru (belum ada role) dilewati: RolePermissionSeeder yang membuatnya.
 */
return new class extends Migration
{
    public function up(): void
    {
        $superadmin = Role::query()->where(['name' => 'superadmin', 'guard_name' => 'web'])->first();

        if (! $superadmin) {
            return;
        }

        $permission = Permission::findOrCreate('roles.manage', 'web');
        $superadmin->givePermissionTo($permission);

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        DB::table('permissions')->where(['name' => 'roles.manage', 'guard_name' => 'web'])->delete();

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
