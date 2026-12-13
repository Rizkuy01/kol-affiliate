<?php

use App\Domain\User\Enums\Role;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia as Assert;

test('halaman akun dapat ditampilkan', function () {
    $this->actingAs(userWithRole(Role::Admin))
        ->get('/app/akun')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('internal/akun/profil'));
});

test('pengguna dapat mengubah nama, tetapi tidak email', function () {
    $user = userWithRole(Role::Admin, ['email' => 'asli@kol.test']);

    $this->actingAs($user)
        ->patch('/app/akun', ['name' => 'Nama Baru', 'email' => 'lain@kol.test'])
        ->assertRedirect('/app/akun')
        ->assertSessionHasNoErrors();

    expect($user->fresh())
        ->name->toBe('Nama Baru')
        ->email->toBe('asli@kol.test');
});

test('password dapat diubah', function () {
    $user = userWithRole(Role::Finance);

    $this->actingAs($user)
        ->from('/app/akun/password')
        ->put('/app/akun/password', [
            'current_password' => 'password',
            'password' => 'PasswordBaru123',
            'password_confirmation' => 'PasswordBaru123',
        ])
        ->assertRedirect('/app/akun/password')
        ->assertSessionHasNoErrors();

    expect(Hash::check('PasswordBaru123', $user->fresh()->password))->toBeTrue();
});

test('password saat ini harus benar', function () {
    $this->actingAs(userWithRole(Role::Finance))
        ->from('/app/akun/password')
        ->put('/app/akun/password', [
            'current_password' => 'salah-password',
            'password' => 'PasswordBaru123',
            'password_confirmation' => 'PasswordBaru123',
        ])
        ->assertSessionHasErrors(['current_password' => 'Password saat ini salah.']);
});

test('password baru mengikuti aturan minimal', function () {
    $this->actingAs(userWithRole(Role::Finance))
        ->from('/app/akun/password')
        ->put('/app/akun/password', [
            'current_password' => 'password',
            'password' => 'pendek1',
            'password_confirmation' => 'pendek1',
        ])
        ->assertSessionHasErrors('password');
});
