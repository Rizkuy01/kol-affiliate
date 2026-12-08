<?php

use App\Domain\Talent\Models\Talent;
use App\Domain\Talent\Models\TalentInvitation;
use App\Domain\Talent\Notifications\TalentInvitationNotification;
use App\Domain\User\Enums\Role;
use App\Models\User;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    Notification::fake();
    $this->admin = userWithRole(Role::Admin);
    $this->talent = Talent::factory()->create(['name' => 'Nadia Kusuma', 'email' => 'nadia@contoh.id']);
});

/**
 * Kirim undangan lewat HTTP dan kembalikan token dari email yang terkirim.
 */
function inviteAndGetToken(Talent $talent, User $admin): string
{
    test()->actingAs($admin)->post("/app/talent/{$talent->ulid}/undangan")->assertSessionHas('success');

    $token = null;
    Notification::assertSentOnDemand(TalentInvitationNotification::class, function ($notification, $channels, AnonymousNotifiable $notifiable) use (&$token, $talent) {
        $token = $notification->token;

        return array_key_first($notifiable->routes['mail']) === $talent->email;
    });

    auth()->logout();

    return $token;
}

describe('mengirim undangan (FR-INV-01–03)', function () {
    test('token hanya disimpan hash-nya dan berlaku 72 jam', function () {
        $token = inviteAndGetToken($this->talent, $this->admin);
        $invitation = TalentInvitation::sole();

        expect($invitation->token_hash)->toBe(hash('sha256', $token))
            ->and($invitation->token_hash)->not->toBe($token)
            ->and((int) round(now()->diffInHours($invitation->expires_at)))->toBe(72)
            ->and($invitation->sent_by)->toBe($this->admin->id);
    });

    test('mengirim ulang membatalkan undangan sebelumnya', function () {
        $first = inviteAndGetToken($this->talent, $this->admin);
        inviteAndGetToken($this->talent, $this->admin);

        expect(TalentInvitation::whereNotNull('revoked_at')->count())->toBe(1);

        $this->get("/invitation/{$first}")
            ->assertInertia(fn (Assert $page) => $page->component('auth/invitation-invalid')->where('reason', 'revoked'));
    });

    test('talent tanpa email tidak dapat diundang', function () {
        $talent = Talent::factory()->create(['email' => null]);

        $this->actingAs($this->admin)->post("/app/talent/{$talent->ulid}/undangan")->assertSessionHas('error');
        Notification::assertNothingSent();
    });

    test('email yang sudah dipakai akun lain ditolak', function () {
        userWithRole(Role::Finance, ['email' => 'nadia@contoh.id']);

        $this->actingAs($this->admin)->post("/app/talent/{$this->talent->ulid}/undangan")->assertSessionHas('error');
        expect(TalentInvitation::count())->toBe(0);
    });

    test('hanya Admin yang dapat mengundang', function (Role $role) {
        $this->actingAs(userWithRole($role))->post("/app/talent/{$this->talent->ulid}/undangan")->assertForbidden();
    })->with([Role::Superadmin, Role::Finance, Role::Management]);
});

describe('aktivasi (FR-INV-04–06)', function () {
    test('halaman aktivasi menampilkan nama talent', function () {
        $token = inviteAndGetToken($this->talent, $this->admin);

        $this->get("/invitation/{$token}")
            ->assertInertia(fn (Assert $page) => $page
                ->component('auth/accept-invitation')
                ->where('name', 'Nadia Kusuma')
                ->where('email', 'nadia@contoh.id'));
    });

    test('aktivasi membuat akun talent, menautkannya, lalu login ke portal', function () {
        $token = inviteAndGetToken($this->talent, $this->admin);

        $this->post("/invitation/{$token}", [
            'password' => 'PasswordAman123',
            'password_confirmation' => 'PasswordAman123',
            'privacy' => true,
        ])->assertRedirect('/portal');

        $user = User::firstWhere('email', 'nadia@contoh.id');

        $this->assertAuthenticatedAs($user);
        expect($user->role())->toBe(Role::Talent)
            ->and($user->privacy_accepted_at)->not->toBeNull()
            ->and($this->talent->fresh()->user_id)->toBe($user->id)
            ->and(TalentInvitation::sole()->accepted_at)->not->toBeNull();

        $this->get('/portal')->assertOk()->assertInertia(fn (Assert $page) => $page->where('talentName', 'Nadia Kusuma'));
    });

    test('persetujuan privasi wajib', function () {
        $token = inviteAndGetToken($this->talent, $this->admin);

        $this->post("/invitation/{$token}", [
            'password' => 'PasswordAman123',
            'password_confirmation' => 'PasswordAman123',
        ])->assertSessionHasErrors('privacy');

        expect(User::where('email', 'nadia@contoh.id')->exists())->toBeFalse();
    });

    test('tautan hanya dapat dipakai sekali', function () {
        $token = inviteAndGetToken($this->talent, $this->admin);
        $payload = ['password' => 'PasswordAman123', 'password_confirmation' => 'PasswordAman123', 'privacy' => true];

        $this->post("/invitation/{$token}", $payload);
        auth()->logout();

        $this->get("/invitation/{$token}")
            ->assertInertia(fn (Assert $page) => $page->component('auth/invitation-invalid')->where('reason', 'used'));
        expect(User::where('email', 'nadia@contoh.id')->count())->toBe(1);
    });

    test('tautan kedaluwarsa setelah 72 jam', function () {
        $token = inviteAndGetToken($this->talent, $this->admin);

        $this->travel(73)->hours();

        $this->get("/invitation/{$token}")
            ->assertInertia(fn (Assert $page) => $page->component('auth/invitation-invalid')->where('reason', 'expired'));
    });

    test('token asal menampilkan pesan tidak valid', function () {
        $this->get('/invitation/'.str_repeat('a', 64))
            ->assertInertia(fn (Assert $page) => $page->component('auth/invitation-invalid')->where('reason', 'invalid'));
    });
});

describe('status akun portal (FR-INV-07, FR-INV-08)', function () {
    test('status di halaman detail mengikuti undangan dan akun', function () {
        $status = fn () => $this->actingAs($this->admin)->get("/app/talent/{$this->talent->ulid}")->viewData('page')['props']['talent']['portal']['status'];

        expect($status())->toBe('not_invited');

        inviteAndGetToken($this->talent, $this->admin);
        expect($status())->toBe('invited');

        $this->travel(73)->hours();
        expect($status())->toBe('expired');
    });

    test('Admin dapat menonaktifkan akun portal; talent tidak dapat login', function () {
        $user = userWithRole(Role::Talent);

        $this->actingAs($this->admin)->patch("/app/talent/{$user->talent->ulid}/akun-portal/status")->assertSessionHas('success');
        auth()->logout();

        expect($user->fresh()->is_active)->toBeFalse();
        $this->post('/login', ['email' => $user->email, 'password' => 'password'])->assertSessionHasErrors('email');
    });

    test('akun talent tanpa data talent tidak dapat membuka portal', function () {
        $user = User::factory()->role(Role::Talent)->create();

        $this->actingAs($user)->get('/portal')->assertForbidden();
    });
});
