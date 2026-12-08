<?php

use App\Domain\Talent\Models\Talent;
use App\Domain\User\Enums\Role;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
| Setiap Feature test memakai database bersih dan role/permission dari
| RolePermissionSeeder (SRS Lampiran A).
*/

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->beforeEach(fn () => $this->seed(RolePermissionSeeder::class))
    ->in('Feature');

/*
|--------------------------------------------------------------------------
| Helpers
|--------------------------------------------------------------------------
*/

/**
 * Buat user dengan satu role.
 *
 * @param  array<string, mixed>  $attributes
 */
function userWithRole(Role $role, array $attributes = []): User
{
    $user = User::factory()->role($role)->create($attributes);

    // Akun portal selalu tertaut ke data talent (middleware `talent.linked`).
    if ($role === Role::Talent) {
        Talent::factory()->forUser($user)->create();
    }

    return $user;
}
