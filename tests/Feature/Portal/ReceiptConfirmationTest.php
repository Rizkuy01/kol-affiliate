<?php

use App\Domain\Collaboration\Enums\CollaborationStatus;
use App\Domain\Collaboration\Models\Collaboration;
use App\Domain\Shipment\Enums\ShipmentStatus;
use App\Domain\Shipment\Models\ReceiptConfirmation;
use App\Domain\Shipment\Models\Shipment;
use App\Domain\Shipment\Models\ShipmentStatusHistory;
use App\Domain\User\Enums\Role;
use Carbon\CarbonImmutable;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    Storage::fake('local');

    $this->admin = userWithRole(Role::Admin);
    $this->user = userWithRole(Role::Talent);
    $this->collaboration = Collaboration::factory()->status(CollaborationStatus::InProgress)->create([
        'talent_id' => $this->user->talent->id,
        'pic_user_id' => $this->admin->id,
    ]);
    $this->shipment = Shipment::factory()->status(ShipmentStatus::InTransit)->create(['collaboration_id' => $this->collaboration->id]);
    $this->confirmUrl = "/portal/pengiriman/{$this->shipment->ulid}/konfirmasi";
});

function confirmReceipt(array $overrides = []): array
{
    return array_merge(['received_at' => CarbonImmutable::today()->toDateString(), 'note' => 'Kemasan aman'], $overrides);
}

test('talent mengonfirmasi terima: menunggu verifikasi, status belum berubah, PIC diberi tahu', function () {
    $this->actingAs($this->user)
        ->post($this->confirmUrl, confirmReceipt(['photo' => UploadedFile::fake()->image('paket.jpg')]))
        ->assertSessionHasNoErrors();

    $confirmation = ReceiptConfirmation::sole();
    expect($confirmation->status)->toBe(ReceiptConfirmation::STATUS_PENDING)
        ->and($confirmation->note)->toBe('Kemasan aman')
        ->and($confirmation->attachment_id)->not->toBeNull()
        ->and($this->shipment->fresh()->status)->toBe(ShipmentStatus::InTransit)
        ->and($this->admin->notifications()->where('type', 'N-04')->count())->toBe(1);

    Storage::disk('local')->assertExists($confirmation->attachment->path);

    // Portal menampilkan status menunggu dan tombol konfirmasi hilang.
    $this->actingAs($this->user)->get("/portal/kerja-sama/{$this->collaboration->ulid}")->assertInertia(fn (Assert $page) => $page
        ->where('shipments.0.confirmation.status', 'pending')
        ->where('shipments.0.can_confirm', false));

    // Daftar internal menandai pengiriman yang menunggu verifikasi.
    $this->actingAs($this->admin)->get('/app/pengiriman?konfirmasi=1')->assertInertia(fn (Assert $page) => $page
        ->has('shipments.data', 1)
        ->where('shipments.data.0.awaiting_confirmation', true)
        ->where('summary.awaiting_confirmation', 1));
});

test('hanya satu konfirmasi menunggu per pengiriman', function () {
    $this->actingAs($this->user)->post($this->confirmUrl, confirmReceipt())->assertSessionHasNoErrors();
    $this->actingAs($this->user)->post($this->confirmUrl, confirmReceipt())->assertSessionHasErrors('received_at');

    expect(ReceiptConfirmation::count())->toBe(1);
});

test('konfirmasi ditolak untuk status selain dalam pengiriman, tanggal tidak sah, atau milik talent lain', function () {
    $this->actingAs($this->user)->post($this->confirmUrl, confirmReceipt(['received_at' => CarbonImmutable::tomorrow()->toDateString()]))
        ->assertSessionHasErrors('received_at');
    $this->actingAs($this->user)->post($this->confirmUrl, confirmReceipt(['received_at' => CarbonImmutable::today()->subDays(10)->toDateString()]))
        ->assertSessionHasErrors('received_at');
    $this->actingAs($this->user)->post($this->confirmUrl, confirmReceipt(['photo' => UploadedFile::fake()->create('doc.pdf', 10, 'application/pdf')]))
        ->assertSessionHasErrors('photo');

    $ready = Shipment::factory()->status(ShipmentStatus::Ready)->create(['collaboration_id' => $this->collaboration->id]);
    $this->actingAs($this->user)->post("/portal/pengiriman/{$ready->ulid}/konfirmasi", confirmReceipt())->assertSessionHasErrors('received_at');

    $other = userWithRole(Role::Talent);
    $this->actingAs($other)->post($this->confirmUrl, confirmReceipt())->assertNotFound();

    expect(ReceiptConfirmation::count())->toBe(0);
});

test('verifikasi menandai Diterima dengan tanggal dari talent', function () {
    $receivedAt = CarbonImmutable::today()->subDay()->toDateString();
    $this->actingAs($this->user)->post($this->confirmUrl, confirmReceipt(['received_at' => $receivedAt]));
    $confirmation = ReceiptConfirmation::sole();

    $this->actingAs($this->admin)->get("/app/pengiriman/{$this->shipment->ulid}")->assertInertia(fn (Assert $page) => $page
        ->where('receiptConfirmation.id', $confirmation->id)
        ->where('receiptConfirmation.can_verify', true));

    $this->actingAs($this->admin)
        ->post("/app/pengiriman/{$this->shipment->ulid}/konfirmasi/{$confirmation->id}/verifikasi")
        ->assertSessionHasNoErrors();

    $shipment = $this->shipment->fresh();
    expect($shipment->status)->toBe(ShipmentStatus::Delivered)
        ->and($shipment->received_at->toDateString())->toBe($receivedAt)
        ->and($confirmation->fresh()->status)->toBe(ReceiptConfirmation::STATUS_VERIFIED)
        ->and($confirmation->fresh()->reviewed_by)->toBe($this->admin->id)
        ->and($shipment->statusHistories()->latest('id')->first()->source)->toBe(ShipmentStatusHistory::SOURCE_TALENT);

    // Sudah diperiksa: tidak bisa diverifikasi atau ditolak lagi.
    $this->actingAs($this->admin)
        ->post("/app/pengiriman/{$this->shipment->ulid}/konfirmasi/{$confirmation->id}/tolak", ['reason' => 'x'])
        ->assertSessionHasErrors('confirmation');
});

test('tolak wajib alasan, menghapus foto, memberi tahu talent, dan talent dapat mengirim ulang', function () {
    $this->actingAs($this->user)->post($this->confirmUrl, confirmReceipt(['photo' => UploadedFile::fake()->image('paket.jpg')]));
    $confirmation = ReceiptConfirmation::sole();
    $path = $confirmation->attachment->path;
    $url = "/app/pengiriman/{$this->shipment->ulid}/konfirmasi/{$confirmation->id}/tolak";

    $this->actingAs($this->admin)->post($url, ['reason' => ''])->assertSessionHasErrors('reason');
    $this->actingAs($this->admin)->post($url, ['reason' => 'Resi masih di gudang ekspedisi'])->assertSessionHasNoErrors();

    $confirmation->refresh();
    expect($confirmation->status)->toBe(ReceiptConfirmation::STATUS_REJECTED)
        ->and($confirmation->review_note)->toBe('Resi masih di gudang ekspedisi')
        ->and($confirmation->attachment_id)->toBeNull()
        ->and($this->shipment->fresh()->status)->toBe(ShipmentStatus::InTransit)
        ->and($this->user->notifications()->where('type', 'N-14')->count())->toBe(1);
    Storage::disk('local')->assertMissing($path);

    $this->actingAs($this->user)->get("/portal/kerja-sama/{$this->collaboration->ulid}")->assertInertia(fn (Assert $page) => $page
        ->where('shipments.0.confirmation.status', 'rejected')
        ->where('shipments.0.confirmation.review_note', 'Resi masih di gudang ekspedisi')
        ->where('shipments.0.can_confirm', true));

    $this->actingAs($this->user)->post($this->confirmUrl, confirmReceipt())->assertSessionHasNoErrors();
    expect(ReceiptConfirmation::count())->toBe(2);
});

test('status Diterima yang diisi manual ikut menyelesaikan konfirmasi menunggu', function () {
    $this->actingAs($this->user)->post($this->confirmUrl, confirmReceipt());

    $this->actingAs($this->admin)->post("/app/pengiriman/{$this->shipment->ulid}/status", [
        'status' => 'delivered',
        'received_at' => CarbonImmutable::today()->toDateString(),
    ])->assertSessionHasNoErrors();

    expect(ReceiptConfirmation::sole()->status)->toBe(ReceiptConfirmation::STATUS_VERIFIED);
});

test('hanya pengelola pengiriman yang dapat memverifikasi', function () {
    $this->actingAs($this->user)->post($this->confirmUrl, confirmReceipt());
    $confirmation = ReceiptConfirmation::sole();

    $this->actingAs(userWithRole(Role::Finance))
        ->post("/app/pengiriman/{$this->shipment->ulid}/konfirmasi/{$confirmation->id}/verifikasi")
        ->assertForbidden();
});
