<?php

use App\Domain\Collaboration\Actions\ChangeCollaborationStatus;
use App\Domain\Collaboration\Enums\CollaborationStatus;
use App\Domain\Collaboration\Models\Collaboration;
use App\Domain\Content\Actions\ChangeDeliverableStatus;
use App\Domain\Content\Enums\DeliverableStatus;
use App\Domain\Content\Models\Deliverable;
use App\Domain\MasterData\Models\PaymentType;
use App\Domain\Notification\Notifications\PaymentRequestSubmitted;
use App\Domain\Payment\Models\PaymentRequest;
use App\Domain\Shipment\Actions\ChangeShipmentStatus;
use App\Domain\Shipment\Enums\ShipmentStatus;
use App\Domain\Shipment\Models\Shipment;
use App\Domain\User\Enums\Role;
use App\Models\User;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->admin = userWithRole(Role::Admin);
    $this->finance = userWithRole(Role::Finance);
    $this->talentUser = userWithRole(Role::Talent);
    $this->collaboration = Collaboration::factory()->status(CollaborationStatus::InProgress)->create([
        'talent_id' => $this->talentUser->talent->id,
    ]);
    $this->pic = $this->collaboration->pic;
});

/** Kode notifikasi yang diterima pengguna, terbaru lebih dulu. */
function codesFor(User $user): array
{
    return $user->notifications()->latest()->pluck('type')->all();
}

describe('pembayaran', function () {
    test('N-01: pengajuan baru masuk ke semua Finance aktif', function () {
        $inactive = userWithRole(Role::Finance, ['is_active' => false]);
        $type = PaymentType::create(['name' => 'Fee KOL', 'code' => 'fee-kol', 'is_active' => true, 'required_document_categories' => []]);

        $this->actingAs($this->admin)->post("/app/collaboration/{$this->collaboration->ulid}/pembayaran", [
            'payment_type_id' => $type->id,
            'reason' => 'Fee konten.',
            'recipient_name' => 'Nadia',
            'bank_name' => 'BCA',
            'bank_account_number' => '123',
            'bank_account_holder' => 'Nadia',
            'terms' => [['name' => 'Pembayaran penuh', 'amount' => 1000000, 'due_date' => null]],
        ])->assertSessionHasNoErrors();

        $request = PaymentRequest::query()->sole();
        $notification = $this->finance->notifications()->sole();
        expect($notification->type)->toBe('N-01')
            ->and($notification->data['title'])->toBe('Pengajuan pembayaran baru')
            ->and($notification->data['body'])->toContain($request->reference_no)
            ->and($notification->data['url'])->toBe("/app/keuangan/pengajuan/{$request->ulid}")
            ->and(codesFor($inactive))->toBe([])
            ->and(codesFor($this->admin))->toBe([]);
    });

    test('N-02: termin dibayar dan dikoreksi dikabarkan ke pembuat, PIC, dan talent', function () {
        $request = PaymentRequest::factory()->terms([1_000_000])->create(['collaboration_id' => $this->collaboration->id, 'created_by' => $this->admin->id]);
        $term = $request->terms()->sole();

        $this->actingAs($this->finance)->post("/app/keuangan/termin/{$term->ulid}/bayar", [
            'paid_at' => now()->toDateString(),
            'payment_reference' => 'TRF001',
        ])->assertSessionHasNoErrors();
        $this->actingAs($this->finance)->post("/app/keuangan/termin/{$term->ulid}/koreksi", ['reason' => 'Salah termin'])->assertSessionHasNoErrors();

        foreach ([$this->admin, $this->pic, $this->talentUser] as $user) {
            expect(codesFor($user))->toBe(['N-02', 'N-02']);
        }
        $talentNote = $this->talentUser->notifications()->get()->first(fn ($n) => $n->data['title'] === 'Termin dibayar');
        expect($talentNote->data['url'])->toBe('/portal/pembayaran')
            ->and($talentNote->data['body'])->toContain('sudah ditransfer')
            ->and($this->admin->notifications()->pluck('data')->pluck('title')->sort()->values()->all())->toBe(['Tanda dibayar dikoreksi', 'Termin dibayar'])
            ->and(codesFor($this->finance))->toBe([]);
    });

    test('N-03: catatan Finance ke pembuat dan PIC; PIC nonaktif diganti semua Admin', function () {
        $otherAdmin = userWithRole(Role::Admin);
        $this->pic->forceFill(['is_active' => false])->save();
        $request = PaymentRequest::factory()->terms()->create(['collaboration_id' => $this->collaboration->id, 'created_by' => $this->admin->id]);

        $this->actingAs($this->finance)->post("/app/keuangan/pengajuan/{$request->ulid}/catatan", ['body' => 'Menunggu invoice.'])->assertSessionHasNoErrors();

        expect(codesFor($this->admin))->toBe(['N-03'])
            ->and(codesFor($otherAdmin))->toBe(['N-03'])
            ->and(codesFor($this->pic))->toBe([])
            ->and(codesFor($this->talentUser))->toBe([])
            ->and($this->admin->notifications()->sole()->data['body'])->toContain('Menunggu invoice.');
    });
});

describe('operasional', function () {
    test('N-10: talent dikabari saat kerja sama keluar dari Draft', function () {
        $collaboration = Collaboration::factory()->status(CollaborationStatus::Draft)->create(['talent_id' => $this->collaboration->talent_id]);

        $this->actingAs($this->admin);
        app(ChangeCollaborationStatus::class)->handle($collaboration, CollaborationStatus::Agreed);

        expect(codesFor($this->talentUser))->toBe(['N-10'])
            ->and($this->talentUser->notifications()->sole()->data['url'])->toBe('/portal/kerja-sama');
    });

    test('N-09 ke PIC saat gagal kirim; N-11 ke talent saat mulai dikirim', function () {
        $shipment = Shipment::factory()->status(ShipmentStatus::Ready)->create(['collaboration_id' => $this->collaboration->id]);
        $change = app(ChangeShipmentStatus::class);

        $change->handle($shipment, ShipmentStatus::InTransit, ['awb_number' => 'JP123'], $this->admin);
        $change->handle($shipment->fresh(), ShipmentStatus::Failed, ['note' => 'Alamat tidak ditemukan'], $this->admin);

        expect(codesFor($this->talentUser))->toBe(['N-11'])
            ->and($this->talentUser->notifications()->sole()->data['body'])->toContain('JP123')
            ->and(codesFor($this->pic))->toBe(['N-09']);
    });

    test('kerja sama Draft tidak mengirim notifikasi ke talent', function () {
        $draft = Collaboration::factory()->status(CollaborationStatus::Draft)->create(['talent_id' => $this->collaboration->talent_id]);
        $shipment = Shipment::factory()->status(ShipmentStatus::Ready)->create(['collaboration_id' => $draft->id]);

        app(ChangeShipmentStatus::class)->handle($shipment, ShipmentStatus::InTransit, ['awb_number' => 'JP1'], $this->admin);

        expect(codesFor($this->talentUser))->toBe([]);
    });

    test('N-12: talent menerima catatan revisi', function () {
        $deliverable = Deliverable::factory()->status(DeliverableStatus::InReview)->create(['collaboration_id' => $this->collaboration->id]);

        app(ChangeDeliverableStatus::class)->handle($deliverable, DeliverableStatus::RevisionRequired, ['note' => 'Tambahkan kode promo.'], $this->admin);

        $notification = $this->talentUser->notifications()->sole();
        expect($notification->type)->toBe('N-12')
            ->and($notification->data['body'])->toContain('Tambahkan kode promo.')
            ->and($notification->data['url'])->toBe('/portal/konten');
    });

    test('pelaku tidak menerima notifikasinya sendiri', function () {
        $shipment = Shipment::factory()->status(ShipmentStatus::InTransit)->create(['collaboration_id' => $this->collaboration->id]);

        app(ChangeShipmentStatus::class)->handle($shipment, ShipmentStatus::Failed, [], $this->pic);

        expect(codesFor($this->pic))->toBe([]);
    });
});

describe('pengingat terjadwal', function () {
    test('N-06, N-07, N-08 dikirim sekali per kondisi', function () {
        $soon = Deliverable::factory()->deadlineIn(2)->create(['collaboration_id' => $this->collaboration->id]);
        Deliverable::factory()->deadlineIn(-1)->create(['collaboration_id' => $this->collaboration->id]);
        Deliverable::factory()->deadlineIn(10)->create(['collaboration_id' => $this->collaboration->id]);
        Deliverable::factory()->status(DeliverableStatus::Published)->deadlineIn(-5)->create(['collaboration_id' => $this->collaboration->id]);
        Shipment::factory()->status(ShipmentStatus::InTransit)->unchangedFor(Shipment::stuckAfterDays() + 1)->create(['collaboration_id' => $this->collaboration->id]);
        // Kerja sama ditunda tidak diingatkan.
        $onHold = Collaboration::factory()->status(CollaborationStatus::OnHold)->create(['pic_user_id' => $this->pic->id]);
        Deliverable::factory()->deadlineIn(-1)->create(['collaboration_id' => $onHold->id]);

        $this->artisan('app:kirim-pengingat')->assertSuccessful();
        $this->artisan('app:kirim-pengingat')->assertSuccessful();

        expect(collect(codesFor($this->pic))->sort()->values()->all())->toBe(['N-06', 'N-07', 'N-08'])
            ->and(collect(codesFor($this->talentUser))->sort()->values()->all())->toBe(['N-06', 'N-07']);

        // Deadline diundur: pengingat berlaku lagi.
        $this->actingAs($this->admin)->put("/app/konten/{$soon->ulid}", [
            'platform_id' => $soon->platform_id,
            'content_format_id' => $soon->content_format_id,
            'title' => $soon->title,
            'deadline' => Deliverable::today()->addDays(1)->toDateString(),
        ])->assertSessionHasNoErrors();
        expect($soon->fresh()->due_soon_notified_at)->toBeNull();

        $this->artisan('app:kirim-pengingat')->assertSuccessful();
        expect($this->pic->notifications()->where('type', 'N-06')->count())->toBe(2);
    });

    test('pengiriman yang macet lagi setelah status berubah diingatkan lagi', function () {
        $shipment = Shipment::factory()->status(ShipmentStatus::InTransit)->unchangedFor(Shipment::stuckAfterDays() + 1)->create(['collaboration_id' => $this->collaboration->id]);
        $this->artisan('app:kirim-pengingat');
        $this->artisan('app:kirim-pengingat');
        expect($this->pic->notifications()->where('type', 'N-08')->count())->toBe(1);

        // Gagal kirim lalu dikirim ulang: periode macet baru.
        $change = app(ChangeShipmentStatus::class);
        $change->handle($shipment->fresh(), ShipmentStatus::Failed, [], $this->admin);
        $change->handle($shipment->fresh(), ShipmentStatus::InTransit, [], $this->admin);
        $shipment->refresh()->forceFill(['last_status_changed_at' => now()->subDays(Shipment::stuckAfterDays() + 1)])->save();
        $this->artisan('app:kirim-pengingat');

        expect($this->pic->notifications()->where('type', 'N-08')->count())->toBe(2);
    });

    test('notifikasi lebih dari 90 hari dihapus', function () {
        Notification::sendNow($this->finance, new PaymentRequestSubmitted(PaymentRequest::factory()->terms()->create(['collaboration_id' => $this->collaboration->id])));
        Notification::sendNow($this->finance, new PaymentRequestSubmitted(PaymentRequest::factory()->terms()->create(['collaboration_id' => $this->collaboration->id])));
        $this->finance->notifications()->first()->forceFill(['created_at' => now()->subDays(91)])->save();

        $this->artisan('app:hapus-notifikasi-lama')->assertSuccessful();

        expect($this->finance->notifications()->count())->toBe(1);
    });
});

describe('halaman dan lonceng', function () {
    beforeEach(function () {
        foreach (range(1, 3) as $i) {
            Notification::sendNow($this->finance, new PaymentRequestSubmitted(PaymentRequest::factory()->terms()->create(['collaboration_id' => $this->collaboration->id])));
        }
    });

    test('jumlah belum dibaca dibagikan ke setiap halaman dan ringkasan lonceng', function () {
        $this->actingAs($this->finance)->get('/app/keuangan/pengajuan')->assertInertia(fn (Assert $page) => $page->where('unreadNotifications', 3));

        $this->actingAs($this->finance)->getJson('/app/notifikasi/ringkas')
            ->assertOk()
            ->assertJsonPath('unread', 3)
            ->assertJsonCount(3, 'items')
            ->assertJsonPath('items.0.code', 'N-01');
    });

    test('daftar notifikasi dengan filter belum dibaca', function () {
        $this->finance->notifications()->first()->markAsRead();

        $this->actingAs($this->finance)->get('/app/notifikasi?status=belum')->assertInertia(fn (Assert $page) => $page
            ->component('internal/notifikasi')
            ->has('notifications.data', 2)
            ->where('unreadCount', 2)
            ->where('filters.status', 'belum'));
    });

    test('membuka notifikasi menandai dibaca lalu menuju halaman terkait', function () {
        $notification = $this->finance->notifications()->first();

        $this->actingAs($this->finance)->get("/app/notifikasi/{$notification->id}/buka")
            ->assertRedirect($notification->data['url']);

        expect($notification->fresh()->read_at)->not->toBeNull();
    });

    test('tandai satu dan semua dibaca', function () {
        $first = $this->finance->notifications()->first();

        $this->actingAs($this->finance)->post("/app/notifikasi/{$first->id}/dibaca")->assertRedirect();
        expect($this->finance->unreadNotifications()->count())->toBe(2);

        $this->actingAs($this->finance)->post('/app/notifikasi/dibaca-semua')->assertRedirect();
        expect($this->finance->unreadNotifications()->count())->toBe(0);
    });

    test('notifikasi milik pengguna lain tidak dapat dibuka', function () {
        $notification = $this->finance->notifications()->first();

        $this->actingAs($this->admin)->get("/app/notifikasi/{$notification->id}/buka")->assertNotFound();
        $this->actingAs($this->admin)->post("/app/notifikasi/{$notification->id}/dibaca")->assertNotFound();
        expect($notification->fresh()->read_at)->toBeNull();
    });

    test('tautan di luar aplikasi tidak diikuti', function () {
        $notification = $this->finance->notifications()->first();
        $notification->forceFill(['data' => [...$notification->data, 'url' => 'https://contoh.test/phishing']])->save();

        $this->actingAs($this->finance)->get("/app/notifikasi/{$notification->id}/buka")->assertRedirect('/app/notifikasi');
    });

    test('talent melihat notifikasinya di portal dan tidak dapat membuka area internal', function () {
        Notification::sendNow($this->talentUser, new PaymentRequestSubmitted(PaymentRequest::factory()->terms()->create(['collaboration_id' => $this->collaboration->id])));

        $this->actingAs($this->talentUser)->get('/portal/notifikasi')->assertInertia(fn (Assert $page) => $page
            ->component('portal/notifikasi')
            ->has('notifications.data', 1));
        $this->actingAs($this->talentUser)->get('/app/notifikasi')->assertForbidden();
        expect(DatabaseNotification::query()->count())->toBe(4);
    });
});
