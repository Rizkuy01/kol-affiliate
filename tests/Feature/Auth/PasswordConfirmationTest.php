<?php

use App\Domain\User\Enums\Role;
use Inertia\Testing\AssertableInertia as Assert;

test('halaman konfirmasi password dapat ditampilkan', function () {
    $this->actingAs(userWithRole(Role::Admin))
        ->get('/confirm-password')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('auth/confirm-password'));
});

test('password dapat dikonfirmasi', function () {
    $this->actingAs(userWithRole(Role::Admin))
        ->post('/confirm-password', ['password' => 'password'])
        ->assertRedirect('/app')
        ->assertSessionHasNoErrors();
});

test('password salah tidak terkonfirmasi', function () {
    $this->actingAs(userWithRole(Role::Admin))
        ->post('/confirm-password', ['password' => 'salah-password'])
        ->assertSessionHasErrors('password');
});
