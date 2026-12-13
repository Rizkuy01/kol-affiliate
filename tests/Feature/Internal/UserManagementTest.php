<?php

use App\Domain\User\Enums\Role;
use App\Domain\User\Notifications\AccountCreatedNotification;
use App\Models\User;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->superadmin = userWithRole(Role::Superadmin, ['name' => 'Super Admin']);
});

test('superadmin melihat daftar pengguna internal saja', function () {
    userWithRole(Role::Admin, ['name' => 'Rani Admin']);
    userWithRole(Role::Talent, ['name' => 'Talent Nadia']);

    $this->actingAs($this->superadmin)
        ->get('/app/pengaturan/pengguna')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('internal/pengaturan/pengguna/index')
            ->has('users.data', 2)
            ->where('users.data.0.name', 'Rani Admin')
            ->where('users.data.1.is_self', true)
            ->missing('users.data.0.id')
            ->has('roles', 4));
});

test('daftar pengguna dapat dicari dan difilter', function () {
    userWithRole(Role::Admin, ['name' => 'Rani Admin', 'email' => 'rani@kol.test']);
    userWithRole(Role::Finance, ['name' => 'Budi Finance', 'is_active' => false]);

    $this->actingAs($this->superadmin)
        ->get('/app/pengaturan/pengguna?cari=RANI')
        ->assertInertia(fn (Assert $page) => $page->has('users.data', 1)->where('users.data.0.email', 'rani@kol.test'));

    $this->actingAs($this->superadmin)
        ->get('/app/pengaturan/pengguna?role=finance&status=nonaktif')
        ->assertInertia(fn (Assert $page) => $page->has('users.data', 1)->where('users.data.0.name', 'Budi Finance'));
});

test('role selain superadmin tidak dapat mengelola pengguna', function (Role $role) {
    $target = userWithRole(Role::Finance);
    $user = userWithRole($role);

    $this->actingAs($user)->get('/app/pengaturan/pengguna')->assertForbidden();
    $this->actingAs($user)->post('/app/pengaturan/pengguna', ['name' => 'X', 'email' => 'x@kol.test', 'role' => 'admin'])->assertForbidden();
    $this->actingAs($user)->patch("/app/pengaturan/pengguna/{$target->ulid}/status")->assertForbidden();
})->with([Role::Admin, Role::Finance, Role::Management]);

test('superadmin membuat akun internal dan tautan password dikirim', function () {
    Notification::fake();

    $this->actingAs($this->superadmin)
        ->post('/app/pengaturan/pengguna', ['name' => 'Rani Pratama', 'email' => ' Rani@KOL.test ', 'role' => 'admin'])
        ->assertRedirect('/app/pengaturan/pengguna')
        ->assertSessionHas('success');

    $user = User::where('email', 'rani@kol.test')->firstOrFail();

    expect($user->role())->toBe(Role::Admin)
        ->and($user->is_active)->toBeTrue()
        ->and($user->ulid)->toHaveLength(26);

    Notification::assertSentTo($user, AccountCreatedNotification::class);
});

test('akun talent tidak dapat dibuat dari menu pengguna', function () {
    $this->actingAs($this->superadmin)
        ->post('/app/pengaturan/pengguna', ['name' => 'Talent', 'email' => 't@kol.test', 'role' => 'talent'])
        ->assertSessionHasErrors('role');

    expect(User::where('email', 't@kol.test')->exists())->toBeFalse();
});

test('email harus unik tanpa membedakan huruf besar/kecil', function () {
    userWithRole(Role::Admin, ['email' => 'rani@kol.test']);

    $this->actingAs($this->superadmin)
        ->post('/app/pengaturan/pengguna', ['name' => 'Rani 2', 'email' => 'RANI@kol.test', 'role' => 'finance'])
        ->assertSessionHasErrors(['email' => 'Email sudah digunakan.']);
});

test('superadmin mengubah nama, email, dan role pengguna', function () {
    $user = userWithRole(Role::Admin);

    $this->actingAs($this->superadmin)
        ->put("/app/pengaturan/pengguna/{$user->ulid}", ['name' => 'Nama Baru', 'email' => 'baru@kol.test', 'role' => 'management'])
        ->assertRedirect('/app/pengaturan/pengguna');

    $user->refresh();
    expect($user->name)->toBe('Nama Baru')
        ->and($user->email)->toBe('baru@kol.test')
        ->and($user->role())->toBe(Role::Management)
        ->and($user->getRoleNames()->all())->toBe(['management']);
});

test('superadmin tidak dapat mengubah role akunnya sendiri', function () {
    $this->actingAs($this->superadmin)
        ->put("/app/pengaturan/pengguna/{$this->superadmin->ulid}", ['name' => 'Super', 'email' => $this->superadmin->email, 'role' => 'admin'])
        ->assertSessionHasErrors('role');

    expect($this->superadmin->fresh()->role())->toBe(Role::Superadmin);
});

test('superadmin menonaktifkan dan mengaktifkan kembali akun', function () {
    $user = userWithRole(Role::Admin);

    $this->actingAs($this->superadmin)->patch("/app/pengaturan/pengguna/{$user->ulid}/status")->assertSessionHas('success');
    expect($user->fresh()->is_active)->toBeFalse();

    $this->actingAs($this->superadmin)->patch("/app/pengaturan/pengguna/{$user->ulid}/status");
    expect($user->fresh()->is_active)->toBeTrue();
});

test('superadmin tidak dapat menonaktifkan akunnya sendiri', function () {
    $this->actingAs($this->superadmin)
        ->patch("/app/pengaturan/pengguna/{$this->superadmin->ulid}/status")
        ->assertSessionHas('error');

    expect($this->superadmin->fresh()->is_active)->toBeTrue();
});

test('akun talent tidak dapat diakses dari menu pengguna', function () {
    $talent = userWithRole(Role::Talent);

    $this->actingAs($this->superadmin)->get("/app/pengaturan/pengguna/{$talent->ulid}/edit")->assertNotFound();
    $this->actingAs($this->superadmin)->patch("/app/pengaturan/pengguna/{$talent->ulid}/status")->assertNotFound();
});

test('URL memakai ULID, bukan ID numerik', function () {
    $user = userWithRole(Role::Admin);

    $this->actingAs($this->superadmin)->get("/app/pengaturan/pengguna/{$user->id}/edit")->assertNotFound();
    $this->actingAs($this->superadmin)->get("/app/pengaturan/pengguna/{$user->ulid}/edit")->assertOk();
});

test('superadmin mengirim ulang tautan password', function () {
    Notification::fake();
    $user = userWithRole(Role::Finance);

    $this->actingAs($this->superadmin)
        ->post("/app/pengaturan/pengguna/{$user->ulid}/tautan-password")
        ->assertSessionHas('success');

    Notification::assertSentTo($user, AccountCreatedNotification::class);
});

test('tautan password tidak dikirim ke akun nonaktif', function () {
    Notification::fake();
    $user = User::factory()->role(Role::Finance)->inactive()->create();

    $this->actingAs($this->superadmin)
        ->post("/app/pengaturan/pengguna/{$user->ulid}/tautan-password")
        ->assertSessionHas('error');

    Notification::assertNothingSent();
});
