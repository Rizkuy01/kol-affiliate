<?php

use App\Domain\User\Enums\Role;
use App\Domain\User\Notifications\ResetPasswordNotification;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Inertia\Testing\AssertableInertia as Assert;

test('halaman lupa password dapat ditampilkan', function () {
    $this->get('/forgot-password')->assertOk()->assertInertia(fn (Assert $page) => $page->component('auth/forgot-password'));
});

test('tautan reset dikirim lewat queue dengan pesan yang tidak membocorkan akun', function () {
    Notification::fake();
    $user = userWithRole(Role::Admin);

    $this->post('/forgot-password', ['email' => strtoupper($user->email)])
        ->assertSessionHas('status', 'Jika email terdaftar, tautan untuk mengatur ulang password akan dikirim.');

    Notification::assertSentTo($user, ResetPasswordNotification::class);
    expect(new ResetPasswordNotification('x'))->toBeInstanceOf(ShouldQueue::class);
});

test('email yang tidak terdaftar mendapat pesan yang sama', function () {
    Notification::fake();

    $this->post('/forgot-password', ['email' => 'tidak-ada@kol.test'])
        ->assertSessionHas('status', 'Jika email terdaftar, tautan untuk mengatur ulang password akan dikirim.');

    Notification::assertNothingSent();
});

test('halaman reset password dapat ditampilkan', function () {
    $user = userWithRole(Role::Admin);
    $token = Password::createToken($user);

    $this->get("/reset-password/{$token}?email={$user->email}")
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('auth/reset-password')->where('email', $user->email));
});

test('password dapat direset dengan token yang valid', function () {
    $user = userWithRole(Role::Admin);
    $token = Password::createToken($user);

    $this->post('/reset-password', [
        'token' => $token,
        'email' => $user->email,
        'password' => 'PasswordBaru123',
        'password_confirmation' => 'PasswordBaru123',
    ])->assertRedirect('/login')->assertSessionHasNoErrors();

    $this->post('/login', ['email' => $user->email, 'password' => 'PasswordBaru123'])->assertRedirect('/app');
});

test('token reset hanya dapat dipakai sekali', function () {
    $user = userWithRole(Role::Admin);
    $token = Password::createToken($user);
    $payload = ['token' => $token, 'email' => $user->email, 'password' => 'PasswordBaru123', 'password_confirmation' => 'PasswordBaru123'];

    $this->post('/reset-password', $payload)->assertSessionHasNoErrors();
    $this->post('/reset-password', $payload)->assertSessionHasErrors('email');
});

test('password baru harus minimal 10 karakter dengan huruf dan angka (FR-AUTH-05)', function (string $password) {
    $user = userWithRole(Role::Admin);
    $token = Password::createToken($user);

    $this->post('/reset-password', [
        'token' => $token,
        'email' => $user->email,
        'password' => $password,
        'password_confirmation' => $password,
    ])->assertSessionHasErrors('password');
})->with([
    'terlalu pendek' => 'abc12345',
    'tanpa angka' => 'hanyahurufsaja',
    'tanpa huruf' => '12345678901',
]);
