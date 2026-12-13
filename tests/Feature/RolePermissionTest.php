<?php

use App\Domain\User\Enums\Role;
use App\Domain\User\Permissions;
use Database\Seeders\RolePermissionSeeder;
use Spatie\Permission\Models\Permission;

test('seeder membuat seluruh role dan permission SRS Lampiran A', function () {
    expect(Spatie\Permission\Models\Role::pluck('name')->sort()->values()->all())
        ->toBe(collect(Role::values())->sort()->values()->all())
        ->and(Permission::count())->toBe(count(Permissions::DEFAULTS));
});

test('seeder aman dijalankan berulang kali', function () {
    $this->seed(RolePermissionSeeder::class);

    expect(Permission::count())->toBe(count(Permissions::DEFAULTS));
});

test('Finance dapat menandai Paid tetapi tidak dapat membuat pengajuan', function () {
    $finance = userWithRole(Role::Finance);

    expect($finance->can('payments.mark_paid'))->toBeTrue()
        ->and($finance->can('payments.create'))->toBeFalse();
});

test('hanya Finance yang dapat menandai Paid (NFR-SEC-11)', function (Role $role) {
    expect(userWithRole($role)->can('payments.mark_paid'))->toBeFalse();
})->with([Role::Superadmin, Role::Admin, Role::Management, Role::Talent]);

test('Superadmin tidak mendapat bypass otorisasi global (SRS §3.5, BRL-17)', function () {
    $superadmin = userWithRole(Role::Superadmin);

    expect($superadmin->can('users.manage'))->toBeTrue()
        ->and($superadmin->can('talents.view_sensitive'))->toBeFalse()
        ->and($superadmin->can('payments.view_bank'))->toBeFalse()
        ->and($superadmin->can('payments.mark_paid'))->toBeFalse()
        ->and($superadmin->can('izin-yang-tidak-ada'))->toBeFalse();
});

test('Management dan Superadmin tidak memiliki akses data sensitif', function (Role $role) {
    $user = userWithRole($role);

    expect($user->can('talents.view_sensitive'))->toBeFalse()
        ->and($user->can('payments.view_bank'))->toBeFalse();
})->with([Role::Superadmin, Role::Management]);

test('Superadmin dapat mengelola seluruh data operasional', function (string $permission) {
    expect(userWithRole(Role::Superadmin)->can($permission))->toBeTrue();
})->with([
    'talents.manage', 'talents.invite', 'campaigns.manage', 'collaborations.manage',
    'products.manage', 'shipments.manage', 'deliverables.manage', 'payments.create',
]);
