<?php

use App\Domain\Collaboration\Enums\CollaborationStatus;
use App\Domain\Collaboration\Models\Collaboration;
use App\Domain\MasterData\Models\PaymentType;
use App\Domain\Payment\Models\PaymentRequest;
use App\Domain\Payment\Models\PaymentTerm;
use App\Domain\Setting\Actions\UpdateSettings;
use App\Domain\Setting\Enums\SettingKey;
use App\Domain\User\Enums\Role;
use App\Models\User;
use Carbon\CarbonImmutable;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    // 13 Des 2026 pukul 07.00 WIB, jadwal pengingat harian.
    $this->travelTo(CarbonImmutable::parse('2026-12-13 00:00:00', 'UTC'));
    $this->admin = userWithRole(Role::Admin);
    $this->finance = userWithRole(Role::Finance);
    $this->type = PaymentType::create(['name' => 'Fee KOL', 'code' => 'fee-kol', 'is_active' => true, 'required_document_categories' => []]);
    $this->collaboration = Collaboration::factory()->status(CollaborationStatus::InProgress)->create();
    $this->pic = $this->collaboration->pic;
});

/**
 * Pengajuan dengan termin pada jatuh tempo tertentu (null = tanpa jatuh tempo).
 *
 * @param  list<?string>  $dues
 */
function requestDue(array $dues, int $amount = 1_000_000, ?Collaboration $collaboration = null): PaymentRequest
{
    $request = PaymentRequest::factory()->terms(array_fill(0, count($dues), $amount))->create([
        'collaboration_id' => ($collaboration ?? test()->collaboration)->id,
        'payment_type_id' => test()->type->id,
        'created_by' => test()->admin->id,
    ]);
    foreach ($request->terms()->orderBy('sequence')->get() as $i => $term) {
        $term->update(['due_date' => $dues[$i]]);
    }

    return $request;
}

/**
 * @return list<array{type: string, read: bool, title: string, body: string, url: ?string}>
 */
function reminderRows(User $user, string $code): array
{
    return $user->notifications()->where('type', $code)->latest()->get()
        ->map(fn ($n) => ['type' => $n->type, 'read' => $n->read_at !== null, ...$n->data])->all();
}

test('N-19: termin terlambat dikirim sebagai satu ringkasan per penerima', function () {
    $first = requestDue(['2026-12-01', '2026-12-10']);
    requestDue(['2026-12-12'], 500_000);
    $inactive = userWithRole(Role::Finance, ['is_active' => false]);

    $this->artisan('app:kirim-pengingat')->assertSuccessful();

    $rows = reminderRows($this->finance, 'N-19');
    expect($rows)->toHaveCount(1)
        ->and($rows[0]['title'])->toBe('Termin lewat jatuh tempo')
        ->and($rows[0]['body'])->toBe("3 termin, total Rp2.500.000 sudah lewat jatuh tempo. Terlama: {$first->reference_no} · Termin 1 (lewat 12 hari).")
        ->and($rows[0]['url'])->toBe('/app/keuangan/termin?jatuh_tempo=lewat')
        ->and(reminderRows($this->admin, 'N-19')[0]['body'])->toContain('3 termin, total Rp2.500.000 dari pengajuan Anda')
        ->and(reminderRows($this->pic, 'N-19'))->toHaveCount(1)
        ->and($inactive->notifications()->count())->toBe(0)
        // Termin terlambat tidak lagi diberi pengingat "mendekati jatuh tempo".
        ->and(PaymentTerm::query()->whereNull('due_soon_notified_at')->whereNotNull('due_date')->count())->toBe(0);

    // Hari berikutnya tanpa termin baru yang terlambat: tidak ada pengingat lagi.
    $this->travel(1)->days();
    $this->artisan('app:kirim-pengingat')->assertSuccessful();
    expect(reminderRows($this->finance, 'N-19'))->toHaveCount(1);
});

test('Admin dan PIC hanya menerima ringkasan pengajuan miliknya; Finance menerima semuanya', function () {
    $otherPic = userWithRole(Role::Admin);
    $otherCollaboration = Collaboration::factory()->status(CollaborationStatus::InProgress)->create(['pic_user_id' => $otherPic->id]);
    requestDue(['2026-12-10']);
    requestDue(['2026-12-11'], collaboration: $otherCollaboration)->forceFill(['created_by' => $otherPic->id])->save();

    $this->artisan('app:kirim-pengingat')->assertSuccessful();

    expect(reminderRows($this->finance, 'N-19')[0]['body'])->toStartWith('2 termin, total Rp2.000.000 sudah')
        ->and(reminderRows($this->pic, 'N-19')[0]['body'])->toStartWith('1 termin, total Rp1.000.000 dari pengajuan Anda')
        ->and(reminderRows($otherPic, 'N-19')[0]['body'])->toStartWith('1 termin, total Rp1.000.000 dari pengajuan Anda');
});

test('ringkasan yang belum dibaca diperbarui, bukan ditambah; setelah dibaca baris baru dibuat', function () {
    requestDue(['2026-12-12', '2026-12-13', '2026-12-14']);

    $this->artisan('app:kirim-pengingat')->assertSuccessful();
    expect(reminderRows($this->finance, 'N-19'))->toHaveCount(1);

    // Esok hari termin kedua terlambat: baris yang sama diperbarui dan naik ke atas.
    $this->travel(1)->days();
    $this->artisan('app:kirim-pengingat')->assertSuccessful();
    $rows = reminderRows($this->finance, 'N-19');
    expect($rows)->toHaveCount(1)
        ->and($rows[0]['body'])->toStartWith('2 termin')
        ->and($this->finance->notifications()->where('type', 'N-19')->value('created_at')->toDateTimeString())->toBe(now()->toDateTimeString());

    // Sudah dibaca, lalu termin ketiga terlambat: baris baru.
    $this->finance->unreadNotifications->markAsRead();
    $this->travel(1)->days();
    $this->artisan('app:kirim-pengingat')->assertSuccessful();
    $rows = reminderRows($this->finance, 'N-19');
    expect($rows)->toHaveCount(2)
        ->and($rows[0]['read'])->toBeFalse()
        ->and($rows[0]['body'])->toStartWith('3 termin');
});

test('N-18: termin mendekati jatuh tempo mengikuti ambang di Pengaturan → Sistem', function () {
    $soon = requestDue(['2026-12-15']);
    requestDue(['2026-12-18', null]);

    $this->artisan('app:kirim-pengingat')->assertSuccessful();
    $rows = reminderRows($this->finance, 'N-18');
    expect($rows)->toHaveCount(1)
        ->and($rows[0]['body'])->toBe("1 termin, total Rp1.000.000 segera jatuh tempo. Terdekat: {$soon->reference_no} · Pembayaran penuh (2 hari lagi).");

    // Ambang dinaikkan menjadi 5 hari: termin 18 Des ikut terpicu, termin 15 Des tidak diulang.
    app(UpdateSettings::class)->handle([SettingKey::PaymentDueWarningDays->value => 5], userWithRole(Role::Superadmin));
    app()->forgetScopedInstances();

    $this->artisan('app:kirim-pengingat')->assertSuccessful();
    $rows = reminderRows($this->finance, 'N-18');
    expect($rows)->toHaveCount(1)
        ->and($rows[0]['body'])->toStartWith('2 termin, total Rp2.000.000');
});

test('termin dibayar, dibatalkan, atau tanpa jatuh tempo tidak diingatkan', function () {
    PaymentRequest::factory()->terms([1_000_000], paid: 1)->create(['collaboration_id' => $this->collaboration->id, 'payment_type_id' => $this->type->id])
        ->terms()->update(['due_date' => '2026-12-01']);
    PaymentRequest::factory()->terms([1_000_000])->cancelled()->create(['collaboration_id' => $this->collaboration->id, 'payment_type_id' => $this->type->id])
        ->terms()->update(['due_date' => '2026-12-01']);
    requestDue([null]);

    $this->artisan('app:kirim-pengingat')->assertSuccessful();

    expect($this->finance->notifications()->count())->toBe(0);
});

test('jatuh tempo diubah atau tanda dibayar dikoreksi: termin dapat diingatkan lagi', function () {
    $request = requestDue(['2026-12-10']);
    $this->artisan('app:kirim-pengingat')->assertSuccessful();
    $term = $request->terms()->sole();
    expect($term->overdue_notified_at)->not->toBeNull();

    $this->actingAs($this->admin)->put("/app/keuangan/pengajuan/{$request->ulid}", [
        'payment_type_id' => $this->type->id,
        'reason' => 'Fee konten.',
        'recipient_name' => 'Nadia',
        'bank_name' => 'BCA',
        'bank_account_number' => '8830123456',
        'bank_account_holder' => 'Nadia',
        'terms' => [['ulid' => $term->ulid, 'name' => 'Pembayaran penuh', 'amount' => 1_000_000, 'due_date' => '2026-12-14']],
    ])->assertSessionHasNoErrors();
    expect($term->refresh()->overdue_notified_at)->toBeNull()->and($term->due_soon_notified_at)->toBeNull();

    $this->actingAs($this->finance)->post("/app/keuangan/termin/{$term->ulid}/bayar", ['paid_at' => '2026-12-13', 'payment_reference' => 'TRF1'])->assertSessionHasNoErrors();
    $term->forceFill(['due_soon_notified_at' => now(), 'overdue_notified_at' => now()])->save();
    $this->actingAs($this->finance)->post("/app/keuangan/termin/{$term->ulid}/koreksi", ['reason' => 'Salah tandai.'])->assertSessionHasNoErrors();
    expect($term->refresh()->overdue_notified_at)->toBeNull()->and($term->due_soon_notified_at)->toBeNull();
});

test('angka penanda menu: jumlah termin lewat jatuh tempo untuk pemilik akses pembayaran', function () {
    requestDue(['2026-12-10', '2026-12-11', '2026-12-20']);

    $this->actingAs($this->finance)->get('/app')->assertInertia(fn (Assert $page) => $page
        ->where('navBadges', ['internal.keuangan.termin' => ['count' => 2, 'label' => '2 termin lewat jatuh tempo']]));

    $talent = userWithRole(Role::Talent);
    $this->actingAs($talent)->get('/portal')->assertInertia(fn (Assert $page) => $page->where('navBadges', []));
});

test('ambang jatuh tempo pembayaran tampil dan dapat diubah di halaman Sistem', function () {
    $superadmin = userWithRole(Role::Superadmin);

    $this->actingAs($superadmin)->get('/app/pengaturan/sistem')->assertInertia(fn (Assert $page) => $page
        ->where('settings', fn ($settings) => collect($settings)->contains('key', SettingKey::PaymentDueWarningDays->value)));

    expect(PaymentTerm::dueWarningDays())->toBe(3);
});
