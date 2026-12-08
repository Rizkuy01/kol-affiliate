<?php

use App\Domain\User\Enums\Role;
use Database\Seeders\RolePermissionSeeder;

it('membedakan role internal dan talent', function () {
    expect(Role::internal())->toBe([Role::Superadmin, Role::Admin, Role::Finance, Role::Management])
        ->and(Role::Talent->isInternal())->toBeFalse()
        ->and(Role::internalMiddleware())->toBe('superadmin|admin|finance|management');
});

it('sinkron dengan daftar role di seeder', function () {
    expect(RolePermissionSeeder::ROLES)->toBe(Role::values());
});
