<?php

use App\Domain\Collaboration\Enums\CollaborationStatus;
use App\Domain\Collaboration\Models\Collaboration;
use App\Domain\MasterData\Models\Platform;
use App\Domain\User\Enums\Role;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Activitylog\Models\Activity;

beforeEach(function () {
    $this->admin = userWithRole(Role::Admin);
    $this->pic = userWithRole(Role::Admin);
    $this->user = userWithRole(Role::Talent);
    $this->talent = $this->user->talent;
    Collaboration::factory()->status(CollaborationStatus::InProgress)->create(['talent_id' => $this->talent->id, 'pic_user_id' => $this->pic->id]);
});

function addressPayload(array $overrides = []): array
{
    return array_merge([
        'label' => 'Rumah',
        'recipient_name' => 'Nadia',
        'phone' => '0812-3456-7890',
        'address_line' => 'Jl. Melati No. 5',
        'city' => 'Bandung',
        'province' => 'Jawa Barat',
        'postal_code' => '40111',
    ], $overrides);
}

test('halaman profil hanya menampilkan data talent sendiri', function () {
    $this->talent->addresses()->create(addressPayload(['is_primary' => true]));
    $other = userWithRole(Role::Talent);
    $other->talent->addresses()->create(addressPayload(['label' => 'ALAMAT-LAIN']));

    $response = $this->actingAs($this->user)->get('/portal/profil');

    $response->assertInertia(fn (Assert $page) => $page
        ->component('portal/profil')
        ->where('profile.email', $this->user->email)
        ->has('addresses', 1)
        ->where('addresses.0.is_primary', true)
        ->missing('profile.bank_account_number'));
    expect($response->getContent())->not->toContain('ALAMAT-LAIN');
});

test('ubah nomor telepon tercatat dan PIC kerja sama berjalan diberi tahu', function () {
    $this->actingAs($this->user)->patch('/portal/profil/telepon', ['phone' => 'abc'])->assertSessionHasErrors('phone');
    $this->actingAs($this->user)->patch('/portal/profil/telepon', ['phone' => '0813-1111-2222'])->assertSessionHasNoErrors();

    expect($this->talent->fresh()->phone)->not->toBeNull()
        ->and($this->pic->notifications()->where('type', 'N-13')->count())->toBe(1)
        ->and($this->admin->notifications()->count())->toBe(0)
        ->and(Activity::query()->where('subject_type', $this->talent->getMorphClass())->where('subject_id', $this->talent->id)->where('causer_id', $this->user->id)->exists())->toBeTrue();
});

test('tanpa kerja sama berjalan, perubahan dikabarkan ke semua Admin', function () {
    $this->talent->collaborations()->update(['status' => CollaborationStatus::Completed->value]);

    $this->actingAs($this->user)->post('/portal/profil/alamat', addressPayload())->assertSessionHasNoErrors();

    expect($this->admin->notifications()->where('type', 'N-13')->count())->toBe(1)
        ->and($this->pic->notifications()->where('type', 'N-13')->count())->toBe(1);
});

test('tambah, ubah, jadikan utama, dan hapus alamat', function () {
    $this->actingAs($this->user)->post('/portal/profil/alamat', addressPayload(['postal_code' => '12']))->assertSessionHasErrors('postal_code');

    $this->actingAs($this->user)->post('/portal/profil/alamat', addressPayload())->assertSessionHasNoErrors();
    $first = $this->talent->addresses()->sole();
    expect($first->is_primary)->toBeTrue();

    $this->actingAs($this->user)->post('/portal/profil/alamat', addressPayload(['label' => 'Kantor']))->assertSessionHasNoErrors();
    $second = $this->talent->addresses()->where('label', 'Kantor')->sole();
    expect($second->is_primary)->toBeFalse();

    $this->actingAs($this->user)->put("/portal/profil/alamat/{$second->id}", addressPayload(['label' => 'Kantor', 'city' => 'Jakarta']))->assertSessionHasNoErrors();
    expect($second->fresh()->city)->toBe('Jakarta');

    // Alamat utama tidak dapat dihapus.
    $this->actingAs($this->user)->delete("/portal/profil/alamat/{$first->id}")->assertSessionHasErrors('address');

    $this->actingAs($this->user)->post("/portal/profil/alamat/{$second->id}/utama")->assertSessionHasNoErrors();
    expect($second->fresh()->is_primary)->toBeTrue()->and($first->fresh()->is_primary)->toBeFalse();

    $this->actingAs($this->user)->delete("/portal/profil/alamat/{$first->id}")->assertSessionHasNoErrors();
    expect($this->talent->addresses()->count())->toBe(1);
});

test('alamat talent lain tidak dapat diubah', function () {
    $other = userWithRole(Role::Talent);
    $address = $other->talent->addresses()->create(addressPayload());

    $this->actingAs($this->user)->put("/portal/profil/alamat/{$address->id}", addressPayload(['city' => 'X']))->assertNotFound();
    $this->actingAs($this->user)->post("/portal/profil/alamat/{$address->id}/utama")->assertNotFound();
    $this->actingAs($this->user)->delete("/portal/profil/alamat/{$address->id}")->assertNotFound();
    expect($address->fresh()->city)->toBe('Bandung');
});

test('ganti password wajib password lama yang benar', function () {
    $this->actingAs($this->user)->put('/portal/profil/password', [
        'current_password' => 'salah',
        'password' => 'PasswordBaru123!',
        'password_confirmation' => 'PasswordBaru123!',
    ])->assertSessionHasErrors('current_password');

    $this->actingAs($this->user)->put('/portal/profil/password', [
        'current_password' => 'password',
        'password' => 'PasswordBaru123!',
        'password_confirmation' => 'PasswordBaru123!',
    ])->assertSessionHasNoErrors();

    expect(Hash::check('PasswordBaru123!', $this->user->fresh()->password))->toBeTrue();
});

test('talent dapat menambah, mengubah, dan menghapus akun sosial media', function () {
    $platform = Platform::create(['name' => 'Instagram', 'code' => 'instagram', 'is_active' => true]);

    $this->actingAs($this->user)->post('/portal/profil/sosmed', ['platform_id' => $platform->id, 'username' => 'nama spasi'])->assertSessionHasErrors('username');
    $this->actingAs($this->user)->post('/portal/profil/sosmed', ['platform_id' => $platform->id, 'username' => '@Nadia.Glow', 'followers' => 12000])->assertSessionHasNoErrors();

    $account = $this->talent->socialAccounts()->sole();
    expect($account->username)->toBe('nadia.glow')
        ->and($this->pic->notifications()->where('type', 'N-13')->count())->toBe(1);

    // Akun yang sama tidak boleh didaftarkan dua kali.
    $this->actingAs($this->user)->post('/portal/profil/sosmed', ['platform_id' => $platform->id, 'username' => 'nadia.glow'])->assertSessionHasErrors('username');

    $this->actingAs($this->user)->put("/portal/profil/sosmed/{$account->id}", [
        'platform_id' => $platform->id, 'username' => 'nadia.glow', 'url' => 'https://www.instagram.com/nadia.glow', 'followers' => 15000,
    ])->assertSessionHasNoErrors();
    expect($account->fresh()->followers)->toBe(15000);

    $this->actingAs($this->user)->get('/portal/profil')->assertInertia(fn (Assert $page) => $page
        ->where('profile.social_accounts.0.followers', 15000)
        ->has('platforms'));

    $this->actingAs($this->user)->delete("/portal/profil/sosmed/{$account->id}")->assertSessionHasNoErrors();
    expect($this->talent->socialAccounts()->count())->toBe(0);
});

test('akun sosial media talent lain tidak dapat diubah', function () {
    $platform = Platform::create(['name' => 'Instagram', 'code' => 'instagram', 'is_active' => true]);
    $other = userWithRole(Role::Talent);
    $account = $other->talent->socialAccounts()->create(['platform_id' => $platform->id, 'username' => 'orang.lain']);

    $this->actingAs($this->user)->put("/portal/profil/sosmed/{$account->id}", ['platform_id' => $platform->id, 'username' => 'x'])->assertNotFound();
    $this->actingAs($this->user)->delete("/portal/profil/sosmed/{$account->id}")->assertNotFound();
});
