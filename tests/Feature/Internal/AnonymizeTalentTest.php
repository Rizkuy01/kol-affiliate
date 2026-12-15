<?php

use App\Domain\Collaboration\Enums\CollaborationStatus;
use App\Domain\Collaboration\Models\Collaboration;
use App\Domain\MasterData\Models\Platform;
use App\Domain\Payment\Models\PaymentRequest;
use App\Domain\Shared\Models\Attachment;
use App\Domain\Shipment\Models\Shipment;
use App\Domain\Talent\Actions\AnonymizeTalent;
use App\Domain\Talent\Enums\TalentStatus;
use App\Domain\Talent\Models\Talent;
use App\Domain\User\Enums\Role;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Spatie\Activitylog\Models\Activity;

beforeEach(function () {
    Storage::fake('local');
    $this->superadmin = userWithRole(Role::Superadmin);
    $this->admin = userWithRole(Role::Admin);
    $instagram = Platform::create(['name' => 'Instagram', 'code' => 'instagram']);

    // Data dibuat lewat HTTP/aksi aplikasi agar activity log berisi nilai lama yang nyata.
    $this->actingAs($this->admin);
    $this->talent = Talent::factory()->create(['name' => 'Nadia Kusuma', 'email' => 'nadia@contoh.test', 'phone' => '081234567890', 'internal_notes' => 'Suka balas malam.']);
    $this->talent->update(['phone' => '081299998888']);
    $this->talent->socialAccounts()->create(['platform_id' => $instagram->id, 'username' => 'nadiaskincare']);
    $this->talent->addresses()->create([
        'label' => 'Rumah', 'recipient_name' => 'Nadia Kusuma', 'phone' => '081234567890',
        'address_line' => 'Jl. Melati No. 7', 'city' => 'Bandung', 'province' => 'Jawa Barat', 'postal_code' => '40115', 'is_primary' => true,
    ]);
    $this->post("/app/talent/{$this->talent->ulid}/data-sensitif", [
        'npwp' => '445566778899001', 'bank_name' => 'BCA', 'bank_account_number' => '9988776655', 'bank_account_holder' => 'Nadia Kusuma',
        'ktp_file' => UploadedFile::fake()->image('ktp.jpg'),
    ])->assertSessionHasNoErrors();

    $this->portalUser = User::factory()->role(Role::Talent)->create(['name' => 'Nadia Kusuma', 'email' => 'nadia.portal@contoh.test']);
    $this->talent->forceFill(['user_id' => $this->portalUser->id])->save();
    $this->talent->invitations()->create(['email' => 'nadia@contoh.test', 'token_hash' => Str::random(64), 'expires_at' => now()->addDay()]);

    $this->collaboration = Collaboration::factory()->status(CollaborationStatus::Completed)->create(['talent_id' => $this->talent->id]);
    $this->shipment = Shipment::factory()->create([
        'collaboration_id' => $this->collaboration->id, 'recipient_name' => 'Nadia Kusuma', 'recipient_phone' => '081234567890', 'address_text' => 'Jl. Melati No. 7, Bandung',
    ]);
    $this->payment = PaymentRequest::factory()->terms([2_000_000], paid: 1)->create([
        'collaboration_id' => $this->collaboration->id, 'recipient_name' => 'Nadia Kusuma', 'bank_name' => 'BCA', 'bank_account_number' => '9988776655', 'bank_account_holder' => 'Nadia Kusuma',
    ]);

    DatabaseNotification::create([
        'id' => (string) Str::uuid(), 'type' => 'N-06', 'notifiable_type' => $this->admin->getMorphClass(), 'notifiable_id' => $this->admin->id,
        'data' => ['title' => 'Konten mendekati deadline', 'body' => 'Reels serum · Nadia Kusuma: deadline besok'],
    ]);
    $this->portalUser->notifications()->create(['id' => (string) Str::uuid(), 'type' => 'N-04', 'data' => ['title' => 'Paket dikirim']]);
});

function anonymize(array $payload = [])
{
    return test()->actingAs(test()->superadmin)->post(
        route('internal.talent.anonimkan', test()->talent->ulid),
        $payload + ['confirm_name' => 'Nadia Kusuma', 'reason' => 'Permintaan penghapusan data lewat email 15 Des 2026.'],
    );
}

it('menghapus semua data pribadi talent', function () {
    $ktp = Attachment::sole();
    Storage::disk('local')->assertExists($ktp->path);

    anonymize()->assertRedirect(route('internal.talent.show', $this->talent->ulid))->assertSessionHasNoErrors();

    $talent = $this->talent->fresh();
    expect($talent->name)->toBe("Talent anonim #{$talent->id}")
        ->and($talent->email)->toBeNull()
        ->and($talent->phone)->toBeNull()
        ->and($talent->npwp)->toBeNull()
        ->and($talent->bank_name)->toBeNull()
        ->and($talent->bank_account_number)->toBeNull()
        ->and($talent->bank_account_holder)->toBeNull()
        ->and($talent->internal_notes)->toBeNull()
        ->and($talent->status)->toBe(TalentStatus::Inactive)
        ->and($talent->anonymized_at)->not->toBeNull()
        ->and($talent->anonymized_by)->toBe($this->superadmin->id)
        ->and($talent->socialAccounts()->count())->toBe(0)
        ->and($talent->addresses()->count())->toBe(0)
        ->and(Attachment::count())->toBe(0);

    Storage::disk('local')->assertMissing($ktp->path);

    $invitation = $talent->invitations()->sole();
    expect($invitation->email)->not->toContain('nadia')->and($invitation->revoked_at)->not->toBeNull();

    $shipment = $this->shipment->fresh();
    expect([$shipment->recipient_name, $shipment->recipient_phone, $shipment->address_text])->each->toBe(AnonymizeTalent::MASK);
});

it('menonaktifkan akun portal dan menghapus notifikasinya', function () {
    anonymize();

    $user = $this->portalUser->fresh();
    expect($user->is_active)->toBeFalse()
        ->and($user->email)->not->toContain('nadia')
        ->and($user->name)->not->toContain('Nadia')
        ->and($user->notifications()->count())->toBe(0);

    $this->post('/logout');
    $this->post('/login', ['email' => 'nadia.portal@contoh.test', 'password' => 'password'])->assertSessionHasErrors();
});

it('menyimpan nama penerima dan bank di pengajuan, tetapi mengosongkan nomor rekening (A2)', function () {
    anonymize();

    $payment = $this->payment->fresh();
    expect($payment->recipient_name)->toBe('Nadia Kusuma')
        ->and($payment->bank_name)->toBe('BCA')
        ->and($payment->bank_account_number)->toBeNull()
        ->and($payment->bank_account_holder)->toBeNull()
        ->and($payment->total_amount)->toEqual(2_000_000)
        ->and($this->collaboration->fresh()->talent_id)->toBe($this->talent->id);
});

it('mengganti data pribadi di riwayat lama dan notifikasi (A3)', function () {
    expect(Activity::query()->where('subject_id', $this->talent->id)->where('subject_type', $this->talent->getMorphClass())->get()->toJson())
        ->toContain('6281299998888');

    anonymize();

    $logs = Activity::query()->where('subject_type', $this->talent->getMorphClass())->where('subject_id', $this->talent->id)->get();
    $json = $logs->toJson();
    foreach (['Nadia', 'nadia', '08123', '62812', 'Melati', 'nadiaskincare', 'Suka balas'] as $needle) {
        expect($json)->not->toContain($needle);
    }

    $entry = $logs->firstWhere('event', 'anonymized');
    expect($entry)->not->toBeNull()
        ->and($entry->causer_id)->toBe($this->superadmin->id)
        ->and($entry->properties['context']['Alasan'])->toContain('Permintaan penghapusan');

    $shipmentLogs = Activity::query()->where('subject_type', $this->shipment->getMorphClass())->where('subject_id', $this->shipment->id)->get()->toJson();
    expect($shipmentLogs)->not->toContain('Melati');

    expect(DatabaseNotification::query()->where('notifiable_id', $this->admin->id)->sole()->data['body'])
        ->toBe('Reels serum · '.AnonymizeTalent::MASK.': deadline besok');
});

it('menolak bila nama yang diketik tidak sama', function () {
    anonymize(['confirm_name' => 'Nadia'])->assertSessionHasErrors('confirm_name');

    expect($this->talent->fresh()->anonymized_at)->toBeNull();
});

it('mewajibkan alasan', function () {
    anonymize(['reason' => ''])->assertSessionHasErrors('reason');
});

it('menolak bila masih ada kerja sama aktif (A1)', function () {
    Collaboration::factory()->status(CollaborationStatus::InProgress)->create(['talent_id' => $this->talent->id]);

    anonymize()->assertSessionHasErrors('confirm_name');
    expect($this->talent->fresh()->anonymized_at)->toBeNull();
});

it('menolak bila masih ada termin belum dibayar (A1)', function () {
    PaymentRequest::factory()->terms([500_000])->create(['collaboration_id' => $this->collaboration->id]);

    anonymize()->assertSessionHasErrors('confirm_name');
    expect(AnonymizeTalent::blocker($this->talent))->toContain('termin');
});

it('hanya untuk pemilik izin talents.anonymize', function () {
    $this->actingAs($this->admin)
        ->post(route('internal.talent.anonimkan', $this->talent->ulid), ['confirm_name' => 'Nadia Kusuma', 'reason' => 'x'])
        ->assertForbidden();
});

it('mengunci talent yang sudah dianonimkan', function () {
    anonymize();
    $talent = $this->talent->fresh();

    expect($this->admin->can('update', $talent))->toBeFalse()
        ->and($this->admin->can('managePortalAccount', $talent))->toBeFalse()
        ->and($this->superadmin->can('anonymize', $talent))->toBeFalse();

    $this->actingAs($this->admin)->get(route('internal.talent.edit', $talent->ulid))->assertForbidden();
    $this->actingAs($this->admin)->getJson(route('internal.talent.lookup', ['q' => 'anonim']))->assertJsonCount(0);
});

it('menampilkan penanda dan kartu anonimisasi di halaman detail', function () {
    $this->actingAs($this->superadmin)->get(route('internal.talent.show', $this->talent->ulid))
        ->assertInertia(fn ($page) => $page->where('can.anonymize', true)->where('anonymizeBlocker', null)->where('talent.anonymized', null));

    $this->actingAs($this->admin)->get(route('internal.talent.show', $this->talent->ulid))
        ->assertInertia(fn ($page) => $page->where('can.anonymize', false));

    anonymize();

    $this->actingAs($this->superadmin)->get(route('internal.talent.show', $this->talent->ulid))
        ->assertInertia(fn ($page) => $page->where('can.anonymize', false)->where('talent.anonymized.by', $this->superadmin->name));
});
