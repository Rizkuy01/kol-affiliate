<?php

use App\Domain\Collaboration\Enums\CollaborationStatus;
use App\Domain\Collaboration\Models\Collaboration;
use App\Domain\Content\Enums\DeliverableStatus;
use App\Domain\Content\Models\Deliverable;
use App\Domain\MasterData\Models\ContentFormat;
use App\Domain\MasterData\Models\Courier;
use App\Domain\MasterData\Models\PaymentType;
use App\Domain\MasterData\Models\Platform;
use App\Domain\Notification\Notifications\CollaborationStarted;
use App\Domain\Notification\Notifications\ContentSubmitted;
use App\Domain\Notification\Notifications\PaymentRequestSubmitted;
use App\Domain\Notification\Notifications\PaymentTermStatusChanged;
use App\Domain\Notification\Notifications\ShipmentReceiptConfirmed;
use App\Domain\Notification\Notifications\ShipmentShipped;
use App\Domain\Payment\Enums\PaymentRequestStatus;
use App\Domain\Payment\Models\PaymentRequest;
use App\Domain\Product\Models\Product;
use App\Domain\Shipment\Enums\ShipmentStatus;
use App\Domain\Shipment\Models\Shipment;
use App\Domain\Talent\Models\Talent;
use App\Domain\Talent\Notifications\TalentInvitationNotification;
use App\Domain\User\Enums\Role;
use App\Models\User;
use Carbon\CarbonImmutable;
use Database\Seeders\MasterDataSeeder;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Notification;
use Spatie\Activitylog\Models\Activity;

/*
|--------------------------------------------------------------------------
| BRD §19 butir 2: satu siklus kerja sama dari ujung ke ujung
|--------------------------------------------------------------------------
| Talent diundang dan mengaktifkan akun → kerja sama → alokasi produk →
| pengiriman → talent mengonfirmasi terima → talent mengirim URL konten →
| Admin memverifikasi → pengajuan pembayaran DP dan pelunasan → Finance
| menandai Paid → kerja sama selesai.
|
| Setiap langkah lewat HTTP, dengan aktor yang sesuai, persis seperti di aplikasi.
*/

beforeEach(function () {
    Notification::fake();
    $this->travelTo(CarbonImmutable::parse('2026-12-01 03:00:00', 'UTC')); // 10.00 WIB
    $this->seed(MasterDataSeeder::class);

    $this->admin = userWithRole(Role::Admin);
    $this->finance = userWithRole(Role::Finance);
    $this->product = Product::create(['sku' => 'LJ-PTM-SLM', 'name' => 'Potamix Salmon', 'category' => 'MPASI siap saji', 'reference_value' => 49_000, 'is_active' => true]);

    $this->talent = Talent::factory()->create(['name' => 'Laras Utami', 'email' => 'laras@contoh.test', 'phone' => '081234500001', 'is_kol' => true]);
    $this->address = $this->talent->addresses()->create([
        'label' => 'Rumah', 'recipient_name' => 'Laras Utami', 'phone' => '081234500001',
        'address_line' => 'Jl. Kenanga No. 3', 'city' => 'Bandung', 'province' => 'Jawa Barat', 'postal_code' => '40115', 'is_primary' => true,
    ]);

    // Talent lain dengan data sendiri, untuk memastikan isolasi portal.
    $this->otherTalentUser = userWithRole(Role::Talent);
});

it('menjalankan satu siklus kerja sama penuh sesuai BRD §19', function () {
    // 1. Admin mengundang talent; talent mengaktifkan akun dan menyetujui privasi.
    $this->actingAs($this->admin)->post(route('internal.talent.undangan', $this->talent->ulid))->assertSessionHas('success');

    $token = null;
    Notification::assertSentOnDemand(TalentInvitationNotification::class, function ($notification, $channels, AnonymousNotifiable $notifiable) use (&$token) {
        $token = $notification->token;

        return array_key_first($notifiable->routes['mail']) === 'laras@contoh.test';
    });

    $this->post('/logout');
    $this->post("/invitation/{$token}", ['password' => 'PasswordAman123', 'password_confirmation' => 'PasswordAman123', 'privacy' => true])
        ->assertRedirect('/portal');
    $talentUser = User::query()->where('email', 'laras@contoh.test')->sole();
    expect($this->talent->fresh()->user_id)->toBe($talentUser->id)
        ->and($talentUser->privacy_accepted_at)->not->toBeNull();
    $this->post('/logout');

    // 2. Admin membuat kerja sama, menambah alokasi produk, lalu menyepakati dan menjalankannya.
    $this->actingAs($this->admin)->post(route('internal.collaboration.store'), [
        'talent_id' => $this->talent->id,
        'campaign_id' => null,
        'type' => 'kol',
        'agreement_date' => '2026-12-01',
        'pic_user_id' => $this->admin->id,
        'notes_for_talent' => 'Tag @littlejoyindonesia di konten.',
    ])->assertSessionHasNoErrors();
    $collaboration = Collaboration::query()->where('talent_id', $this->talent->id)->sole();

    $this->post(route('internal.collaboration.produk.store', $collaboration->ulid), ['product_id' => $this->product->id, 'quantity' => 2])
        ->assertSessionHasNoErrors();
    $allocation = $collaboration->allocations()->sole();

    $this->patch(route('internal.collaboration.status', $collaboration->ulid), ['status' => 'agreed'])->assertSessionHasNoErrors();
    $this->patch(route('internal.collaboration.status', $collaboration->ulid), ['status' => 'in_progress'])->assertSessionHasNoErrors();
    expect($collaboration->fresh()->status)->toBe(CollaborationStatus::InProgress);
    Notification::assertSentTo($talentUser, CollaborationStarted::class);

    // 3. Pengiriman: dikemas, siap kirim, lalu dikirim dengan resi.
    $this->post(route('internal.collaboration.pengiriman.store', $collaboration->ulid), [
        'courier_id' => Courier::query()->where('code', 'jne')->value('id'),
        'talent_address_id' => $this->address->id,
        'status' => ShipmentStatus::Packing->value,
        'items' => [['allocation' => $allocation->ulid, 'quantity' => 2]],
    ])->assertSessionHasNoErrors();
    $shipment = Shipment::query()->where('collaboration_id', $collaboration->id)->sole();

    $this->post(route('internal.pengiriman.status', $shipment->ulid), ['status' => ShipmentStatus::Ready->value])->assertSessionHasNoErrors();
    $this->travel(1)->days();
    $this->post(route('internal.pengiriman.status', $shipment->ulid), [
        'status' => ShipmentStatus::InTransit->value,
        'awb_number' => 'JNE1234567890',
        'shipped_at' => now()->toDateString(),
    ])->assertSessionHasNoErrors();
    Notification::assertSentTo($talentUser, ShipmentShipped::class);

    // 4. Talent mengonfirmasi terima dari portal; Admin memverifikasi.
    $this->travel(3)->days();
    $this->post('/logout');
    $this->actingAs($talentUser)->post(route('portal.pengiriman.konfirmasi', $shipment->ulid), [
        'received_at' => now()->toDateString(),
        'note' => 'Paket aman.',
    ])->assertSessionHasNoErrors();
    Notification::assertSentTo($this->admin, ShipmentReceiptConfirmed::class);

    // Talent lain tidak bisa melihat pengiriman ini (BRD §19 butir 3).
    $this->post('/logout');
    $this->actingAs($this->otherTalentUser)->post(route('portal.pengiriman.konfirmasi', $shipment->ulid), ['received_at' => now()->toDateString()])
        ->assertNotFound();

    $this->post('/logout');
    $confirmation = $shipment->receiptConfirmations()->sole();
    $this->actingAs($this->admin)->post(route('internal.pengiriman.konfirmasi.verifikasi', [$shipment->ulid, $confirmation->id]))
        ->assertSessionHasNoErrors();
    expect($shipment->fresh()->status)->toBe(ShipmentStatus::Delivered);

    // 5. Konten: Admin membuat deliverable; talent mengirim draft; Admin menyetujui;
    //    talent mengirim link tayang; Admin memverifikasi.
    $this->post(route('internal.collaboration.konten.store', $collaboration->ulid), [
        'platform_id' => Platform::query()->where('code', 'instagram')->value('id'),
        'content_format_id' => ContentFormat::query()->where('code', 'video-pendek')->value('id'),
        'title' => 'Reels resep MPASI dengan Potamix Salmon',
        'deadline' => now()->addDays(10)->toDateString(),
        'quantity' => 1,
    ])->assertSessionHasNoErrors();
    $deliverable = Deliverable::query()->where('collaboration_id', $collaboration->id)->sole();

    $this->post('/logout');
    $this->actingAs($talentUser)->post(route('portal.konten.draft', $deliverable->ulid), ['url' => 'https://drive.google.com/file/d/draft-laras/view'])
        ->assertSessionHasNoErrors();
    expect($deliverable->fresh()->status)->toBe(DeliverableStatus::InReview);
    Notification::assertSentTo($this->admin, ContentSubmitted::class);

    $this->post('/logout');
    $draft = $deliverable->submissions()->sole();
    $this->actingAs($this->admin)->post(route('internal.konten.kiriman.terima', [$deliverable->ulid, $draft->id]))->assertSessionHasNoErrors();
    expect($deliverable->fresh()->status)->toBe(DeliverableStatus::Approved);

    $this->travel(2)->days();
    $this->post('/logout');
    $this->actingAs($talentUser)->post(route('portal.konten.tayang', $deliverable->ulid), [
        'url' => 'https://www.instagram.com/littlejoyindonesia/reel/DgxVZrLx6Vm/',
        'published_at' => now()->toDateString(),
    ])->assertSessionHasNoErrors();

    $this->post('/logout');
    $final = $deliverable->submissions()->where('type', 'final')->sole();
    $this->actingAs($this->admin)->post(route('internal.konten.kiriman.terima', [$deliverable->ulid, $final->id]))->assertSessionHasNoErrors();
    $deliverable->refresh();
    expect($deliverable->status)->toBe(DeliverableStatus::Published)
        ->and($deliverable->content_url)->toBe('https://www.instagram.com/littlejoyindonesia/reel/DgxVZrLx6Vm/');

    // 6. Pengajuan pembayaran dengan DP dan pelunasan; Finance menerima N-01.
    $this->post(route('internal.collaboration.pembayaran.store', $collaboration->ulid), [
        'payment_type_id' => PaymentType::query()->where('code', 'fee-kol')->value('id'),
        'reason' => 'Fee konten Reels sesuai kesepakatan.',
        'recipient_name' => 'Laras Utami',
        'bank_name' => 'BCA',
        'bank_account_number' => '1234567890',
        'bank_account_holder' => 'Laras Utami',
        'terms' => [
            ['name' => 'DP', 'amount' => 1_000_000, 'due_date' => now()->toDateString()],
            ['name' => 'Pelunasan', 'amount' => 1_500_000, 'due_date' => now()->addDays(7)->toDateString()],
        ],
    ])->assertSessionHasNoErrors();
    $payment = PaymentRequest::query()->where('collaboration_id', $collaboration->id)->sole();
    expect((float) $payment->total_amount)->toBe(2_500_000.0)
        ->and($payment->status)->toBe(PaymentRequestStatus::Unpaid);
    Notification::assertSentTo($this->finance, PaymentRequestSubmitted::class);

    // Admin tidak boleh menandai Paid (pemisahan tugas BRL-09).
    [$dp, $settlement] = $payment->terms()->orderBy('sequence')->get()->all();
    $this->post(route('internal.keuangan.termin.bayar', $dp->ulid), ['paid_at' => now()->toDateString(), 'payment_reference' => 'X'])->assertForbidden();

    // 7. Finance menandai DP lalu pelunasan sebagai Paid.
    $this->post('/logout');
    $this->actingAs($this->finance)->post(route('internal.keuangan.termin.bayar', $dp->ulid), ['paid_at' => now()->toDateString(), 'payment_reference' => 'TRF001'])
        ->assertSessionHasNoErrors();
    expect($payment->fresh()->status)->toBe(PaymentRequestStatus::PartiallyPaid);

    $this->travel(7)->days();
    $this->post(route('internal.keuangan.termin.bayar', $settlement->ulid), ['paid_at' => now()->toDateString(), 'payment_reference' => 'TRF002'])
        ->assertSessionHasNoErrors();
    expect($payment->fresh()->status)->toBe(PaymentRequestStatus::Paid);
    Notification::assertSentTo($this->admin, PaymentTermStatusChanged::class);

    // 8. Admin menutup kerja sama tanpa catatan pengecualian: semua kewajiban tuntas (BRL-07).
    $this->post('/logout');
    $this->actingAs($this->admin)->patch(route('internal.collaboration.status', $collaboration->ulid), ['status' => 'completed'])
        ->assertSessionHasNoErrors();
    $collaboration->refresh();
    expect($collaboration->status)->toBe(CollaborationStatus::Completed)
        ->and($collaboration->completion_exception_note)->toBeNull();

    // Riwayat mencatat setiap langkah utama.
    $events = Activity::query()->pluck('description')->implode(' | ');
    expect($events)->toContain('Kerja sama')->toContain('Pengiriman')->toContain('Konten');

    // Portal talent menampilkan kerja sama yang sudah selesai; rekening tidak tampil ke talent lain.
    $this->post('/logout');
    $this->actingAs($talentUser)->get(route('portal.kerja-sama'))->assertOk()->assertSee($collaboration->reference_no);
    $this->post('/logout');
    $this->actingAs($this->otherTalentUser)->get(route('portal.kerja-sama'))->assertOk()->assertDontSee($collaboration->reference_no);
    $this->actingAs($this->otherTalentUser)->get(route('portal.pembayaran'))->assertOk()->assertDontSee('1234567890');
});
