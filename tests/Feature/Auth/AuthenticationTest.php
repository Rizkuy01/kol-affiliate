<?php

use App\Domain\User\Enums\Role;
use App\Models\User;
use Illuminate\Support\Facades\RateLimiter;
use Inertia\Testing\AssertableInertia as Assert;

test('halaman login dapat ditampilkan', function () {
    $this->get('/login')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('auth/login')->where('canResetPassword', true));
});

test('tamu yang membuka / diarahkan ke login', function () {
    $this->get('/')->assertRedirect('/login');
});

test('pengguna internal diarahkan ke /app setelah login', function (Role $role) {
    $user = userWithRole($role);

    $this->post('/login', ['email' => $user->email, 'password' => 'password'])
        ->assertRedirect('/app');

    $this->assertAuthenticatedAs($user);
    expect($user->fresh()->last_login_at)->not->toBeNull();
})->with([Role::Superadmin, Role::Admin, Role::Finance, Role::Management]);

test('talent diarahkan ke /portal setelah login', function () {
    $user = userWithRole(Role::Talent);

    $this->post('/login', ['email' => $user->email, 'password' => 'password'])
        ->assertRedirect('/portal');
});

test('email login tidak peka huruf besar/kecil', function () {
    $user = userWithRole(Role::Admin, ['email' => 'rani@kol.test']);

    $this->post('/login', ['email' => '  Rani@KOL.test ', 'password' => 'password'])
        ->assertRedirect('/app');

    $this->assertAuthenticatedAs($user);
});

test('URL tujuan sebelumnya dipakai jika berada di area role tersebut', function () {
    $user = userWithRole(Role::Superadmin);

    $this->get('/app/pengaturan/pengguna')->assertRedirect('/login');

    $this->post('/login', ['email' => $user->email, 'password' => 'password'])
        ->assertRedirect('/app/pengaturan/pengguna');
});

test('URL tujuan di area lain diabaikan agar tidak berakhir di 403', function () {
    $talent = userWithRole(Role::Talent);

    $this->get('/app/akun')->assertRedirect('/login');

    $this->post('/login', ['email' => $talent->email, 'password' => 'password'])
        ->assertRedirect('/portal');
});

test('login gagal dengan password salah', function () {
    $user = userWithRole(Role::Admin);

    $this->post('/login', ['email' => $user->email, 'password' => 'salah-password'])
        ->assertSessionHasErrors(['email' => 'Email atau password salah.']);

    $this->assertGuest();
});

test('akun nonaktif tidak dapat login (FR-AUTH-03)', function () {
    $user = User::factory()->role(Role::Admin)->inactive()->create();

    $this->post('/login', ['email' => $user->email, 'password' => 'password'])
        ->assertSessionHasErrors(['email' => 'Akun tidak aktif. Hubungi admin.']);

    $this->assertGuest();
});

test('akun yang dinonaktifkan saat sedang login langsung dikeluarkan', function () {
    $user = userWithRole(Role::Admin);

    $this->actingAs($user)->get('/app')->assertOk();

    $user->update(['is_active' => false]);

    $this->actingAs($user)->get('/app')
        ->assertRedirect('/login')
        ->assertSessionHasErrors('email');

    $this->assertGuest();
});

test('login dibatasi 5 percobaan gagal per email + IP (FR-AUTH-02)', function () {
    $user = userWithRole(Role::Admin);

    foreach (range(1, 5) as $_) {
        $this->post('/login', ['email' => $user->email, 'password' => 'salah-password']);
    }

    $this->post('/login', ['email' => $user->email, 'password' => 'password'])
        ->assertSessionHasErrors('email');

    $this->assertGuest();
    expect(RateLimiter::tooManyAttempts(strtolower($user->email).'|127.0.0.1', 5))->toBeTrue();
});

test('"Ingat saya" berlaku 30 hari (FR-AUTH-06)', function () {
    $user = userWithRole(Role::Talent);

    $response = $this->post('/login', ['email' => $user->email, 'password' => 'password', 'remember' => true]);

    $cookie = collect($response->headers->getCookies())
        ->first(fn ($cookie) => str_starts_with($cookie->getName(), 'remember_web_'));

    expect($cookie)->not->toBeNull()
        ->and($cookie->getExpiresTime())->toBeGreaterThan(now()->addDays(29)->timestamp)
        ->and($cookie->getExpiresTime())->toBeLessThanOrEqual(now()->addDays(30)->timestamp + 5);
});

test('pengguna dapat keluar', function () {
    $user = userWithRole(Role::Admin);

    $this->actingAs($user)->post('/logout')->assertRedirect('/login');

    $this->assertGuest();
});

test('pengguna yang sudah login dan membuka /login diarahkan ke halaman awalnya', function () {
    $this->actingAs(userWithRole(Role::Talent))->get('/login')->assertRedirect('/portal');
    $this->actingAs(userWithRole(Role::Finance))->get('/')->assertRedirect('/app');
});
