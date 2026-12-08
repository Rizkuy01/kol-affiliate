<?php

use App\Domain\User\Enums\Role;
use App\Http\Resources\AuthUserResource;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

test('tamu diarahkan ke login dari kedua area', function (string $url) {
    $this->get($url)->assertRedirect('/login');
})->with(['/app', '/portal']);

test('role internal dapat membuka /app', function (Role $role) {
    $this->actingAs(userWithRole($role))
        ->get('/app')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('internal/dashboard'));
})->with([Role::Superadmin, Role::Admin, Role::Finance, Role::Management]);

test('talent dapat membuka /portal', function () {
    $this->actingAs(userWithRole(Role::Talent))
        ->get('/portal')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('portal/home'));
});

test('talent yang membuka /app menerima 403 (SRS §3.3)', function () {
    $this->actingAs(userWithRole(Role::Talent))->get('/app')->assertForbidden();
    $this->actingAs(userWithRole(Role::Talent))->get('/app/akun')->assertForbidden();
});

test('pengguna internal yang membuka /portal menerima 403', function (Role $role) {
    $this->actingAs(userWithRole($role))->get('/portal')->assertForbidden();
})->with([Role::Superadmin, Role::Admin, Role::Finance, Role::Management]);

test('user tanpa role tidak dapat membuka area mana pun', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->get('/app')->assertForbidden();
    $this->actingAs($user)->get('/portal')->assertForbidden();
});

test('props auth.user hanya berisi field yang aman (SRS §3.4)', function () {
    $user = userWithRole(Role::Finance);

    $this->actingAs($user)
        ->get('/app')
        ->assertInertia(fn (Assert $page) => $page
            ->where('auth.user.ulid', $user->ulid)
            ->where('auth.user.role', 'finance')
            ->where('auth.user.role_label', 'Finance')
            ->where('auth.user.permissions', fn ($permissions) => collect($permissions)->contains('payments.mark_paid'))
            ->missing('auth.user.id')
            ->missing('auth.user.password')
            ->missing('auth.user.remember_token')
            ->missing('auth.user.is_active'));

    expect(array_keys(AuthUserResource::make($user)->resolve()))
        ->toBe(['ulid', 'name', 'email', 'role', 'role_label', 'permissions']);
});
