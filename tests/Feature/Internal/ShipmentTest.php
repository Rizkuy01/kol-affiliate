<?php

use App\Domain\Collaboration\Enums\CollaborationStatus;
use App\Domain\Collaboration\Models\Collaboration;
use App\Domain\MasterData\Models\Courier;
use App\Domain\Product\Models\ProductAllocation;
use App\Domain\Shipment\Enums\ShipmentStatus;
use App\Domain\Shipment\Models\Shipment;
use App\Domain\Shipment\Policies\ShipmentPolicy;
use App\Domain\Talent\Models\Talent;
use App\Domain\User\Enums\Role;
use Carbon\CarbonImmutable;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Activitylog\Models\Activity;

beforeEach(function () {
    Storage::fake('local');
    $this->admin = userWithRole(Role::Admin);
    $this->courier = Courier::create(['name' => 'Ninja Xpress', 'code' => 'ninja', 'tracking_url_template' => 'https://ninja.test/tracking?id={awb}', 'is_active' => true]);

    $this->collaboration = Collaboration::factory()->status(CollaborationStatus::InProgress)->create();
    $this->address = $this->collaboration->talent->addresses()->create([
        'label' => 'Rumah',
        'recipient_name' => 'Nadia Kusuma',
        'phone' => '081234567890',
        'address_line' => 'Jl. Melati No. 5',
        'city' => 'Bandung',
        'province' => 'Jawa Barat',
        'postal_code' => '40115',
        'is_primary' => true,
    ]);
    $this->serum = ProductAllocation::factory()->create(['collaboration_id' => $this->collaboration->id, 'quantity' => 3]);
    $this->lipstick = ProductAllocation::factory()->create(['collaboration_id' => $this->collaboration->id, 'quantity' => 2]);
});

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function shipmentPayload(array $overrides = []): array
{
    return array_merge([
        'status' => 'packing',
        'courier_id' => test()->courier->id,
        'talent_address_id' => test()->address->id,
        'items' => [['allocation' => test()->serum->ulid, 'quantity' => 2]],
    ], $overrides);
}

function createShipment(array $overrides = []): Shipment
{
    test()->actingAs(test()->admin)
        ->post('/app/collaboration/'.test()->collaboration->ulid.'/pengiriman', shipmentPayload($overrides))
        ->assertSessionHasNoErrors();

    return Shipment::query()->latest('id')->firstOrFail();
}

function changeStatus(Shipment $shipment, string $status, array $data = [])
{
    return test()->actingAs(test()->admin)->post("/app/pengiriman/{$shipment->ulid}/status", ['status' => $status, ...$data]);
}

describe('akses', function () {
    test('Superadmin, Admin, dan Management melihat pengiriman; Finance tidak', function (Role $role, int $status) {
        $shipment = Shipment::factory()->create();
        $user = userWithRole($role);

        $this->actingAs($user)->get('/app/pengiriman')->assertStatus($status);
        $this->actingAs($user)->get("/app/pengiriman/{$shipment->ulid}")->assertStatus($status);
    })->with([
        [Role::Superadmin, 200],
        [Role::Admin, 200],
        [Role::Management, 200],
        [Role::Finance, 403],
    ]);

    test('Superadmin dapat mengubah status pengiriman', function () {
        $shipment = Shipment::factory()->create();

        $this->actingAs(userWithRole(Role::Superadmin))
            ->post("/app/pengiriman/{$shipment->ulid}/status", ['status' => 'ready'])
            ->assertSessionHasNoErrors()->assertRedirect();

        expect($shipment->fresh()->status)->toBe(ShipmentStatus::Ready);
    });

    test('hanya Admin dan Superadmin yang membuat dan mengubah status pengiriman', function (Role $role) {
        $shipment = Shipment::factory()->create();
        $user = userWithRole($role);

        $this->actingAs($user)->post("/app/collaboration/{$this->collaboration->ulid}/pengiriman", shipmentPayload())->assertForbidden();
        $this->actingAs($user)->post("/app/pengiriman/{$shipment->ulid}/status", ['status' => 'ready'])->assertForbidden();
        $this->actingAs($user)->post("/app/pengiriman/{$shipment->ulid}/catatan", ['body' => 'cek'])->assertForbidden();
    })->with([Role::Management]);

    test('tab Pengiriman tidak dikirim ke Finance', function () {
        $this->actingAs(userWithRole(Role::Finance));

        expect(app(ShipmentPolicy::class)->viewAny(auth()->user()))->toBeFalse();
    });

    test('pengiriman hanya dapat dibuat untuk kerja sama Disepakati atau Berjalan', function (CollaborationStatus $status, bool $allowed) {
        $this->collaboration->forceFill(['status' => $status])->save();

        $response = $this->actingAs($this->admin)->post("/app/collaboration/{$this->collaboration->ulid}/pengiriman", shipmentPayload());

        $allowed ? $response->assertSessionHasNoErrors()->assertRedirect() : $response->assertForbidden();
    })->with([
        [CollaborationStatus::Draft, false],
        [CollaborationStatus::Agreed, true],
        [CollaborationStatus::InProgress, true],
        [CollaborationStatus::OnHold, false],
        [CollaborationStatus::Completed, false],
    ]);
});

describe('membuat pengiriman', function () {
    test('alamat disalin, nomor referensi dibuat, dan riwayat status dimulai', function () {
        $shipment = createShipment();

        expect($shipment->reference_no)->toMatch('/^SHP-\d{4}-\d{5}$/')
            ->and($shipment->status)->toBe(ShipmentStatus::Packing)
            ->and($shipment->recipient_name)->toBe('Nadia Kusuma')
            ->and($shipment->address_text)->toBe("Jl. Melati No. 5\nBandung, Jawa Barat 40115")
            ->and($shipment->items()->sole()->quantity)->toBe(2)
            ->and($shipment->statusHistories()->sole()->to_status)->toBe(ShipmentStatus::Packing)
            ->and($this->serum->fresh()->shippedQuantity())->toBe(2);

        // Snapshot: alamat talent yang berubah tidak mengubah pengiriman.
        $this->address->update(['address_line' => 'Jl. Mawar No. 9']);
        expect($shipment->fresh()->address_text)->toStartWith('Jl. Melati');
    });

    test('jumlah tidak boleh melebihi sisa alokasi; pengiriman batal tidak dihitung', function () {
        $first = createShipment(['items' => [['allocation' => $this->serum->ulid, 'quantity' => 3]]]);

        $this->actingAs($this->admin)
            ->post("/app/collaboration/{$this->collaboration->ulid}/pengiriman", shipmentPayload(['items' => [['allocation' => $this->serum->ulid, 'quantity' => 1]]]))
            ->assertSessionHasErrors(['items.0.quantity']);

        changeStatus($first, 'cancelled')->assertSessionHasNoErrors();

        createShipment(['items' => [['allocation' => $this->serum->ulid, 'quantity' => 3]]]);
        expect($this->serum->fresh()->shippedQuantity())->toBe(3);
    });

    test('produk dari kerja sama lain ditolak', function () {
        $other = ProductAllocation::factory()->create();

        $this->actingAs($this->admin)
            ->post("/app/collaboration/{$this->collaboration->ulid}/pengiriman", shipmentPayload(['items' => [['allocation' => $other->ulid, 'quantity' => 1]]]))
            ->assertSessionHasErrors('items.0.quantity');

        expect(Shipment::count())->toBe(0);
    });

    test('alamat milik talent lain ditolak', function () {
        $foreign = Talent::factory()->create()->addresses()->create([
            'label' => 'Kantor', 'recipient_name' => 'X', 'phone' => '0811111111', 'address_line' => 'Jl. A', 'city' => 'Bogor', 'province' => 'Jawa Barat',
        ]);

        $this->actingAs($this->admin)
            ->post("/app/collaboration/{$this->collaboration->ulid}/pengiriman", shipmentPayload(['talent_address_id' => $foreign->id]))
            ->assertSessionHasErrors('talent_address_id');
    });

    test('langsung Dalam pengiriman wajib nomor resi dan tanggal kirim terisi hari ini', function () {
        $this->actingAs($this->admin)
            ->post("/app/collaboration/{$this->collaboration->ulid}/pengiriman", shipmentPayload(['status' => 'in_transit']))
            ->assertSessionHasErrors('awb_number');

        $shipment = createShipment(['status' => 'in_transit', 'awb_number' => 'NV123']);

        expect($shipment->shipped_at->toDateString())->toBe(CarbonImmutable::today()->toDateString())
            ->and($shipment->trackingUrl())->toBe('https://ninja.test/tracking?id=NV123');
    });

    test('alokasi yang sudah dikirim tidak dapat dihapus atau dikurangi di bawah jumlah terkirim', function () {
        createShipment();

        $this->actingAs($this->admin)
            ->delete("/app/collaboration/{$this->collaboration->ulid}/produk/{$this->serum->ulid}")
            ->assertSessionHasErrors('allocation');
        $this->actingAs($this->admin)
            ->put("/app/collaboration/{$this->collaboration->ulid}/produk/{$this->serum->ulid}", ['quantity' => 1, 'unit_value' => 10000])
            ->assertSessionHasErrors('quantity');
    });
});

describe('status pengiriman', function () {
    test('alur normal sampai diterima beserta bukti terima', function () {
        $shipment = createShipment();

        changeStatus($shipment, 'ready')->assertSessionHasNoErrors();
        changeStatus($shipment, 'in_transit')->assertSessionHasErrors('awb_number');
        changeStatus($shipment, 'in_transit', ['awb_number' => 'NV999', 'note' => 'Dijemput kurir'])->assertSessionHasNoErrors();
        changeStatus($shipment, 'delivered')->assertSessionHasErrors('received_at');
        changeStatus($shipment, 'delivered', [
            'received_at' => CarbonImmutable::today()->toDateString(),
            'proof' => UploadedFile::fake()->image('terima.jpg'),
        ])->assertSessionHasNoErrors();

        $shipment->refresh();
        expect($shipment->status)->toBe(ShipmentStatus::Delivered)
            ->and($shipment->awb_number)->toBe('NV999')
            ->and($shipment->received_at)->not->toBeNull()
            ->and($shipment->statusHistories()->count())->toBe(4)
            ->and($shipment->attachments()->sole()->category->value)->toBe('receipt_proof')
            ->and(Activity::query()->where('event', 'status_changed')->count())->toBe(3);
        Storage::disk('local')->assertExists($shipment->attachments()->sole()->path);
    });

    test('transisi yang tidak diizinkan ditolak', function () {
        $shipment = createShipment();

        changeStatus($shipment, 'delivered', ['received_at' => now()->toDateString()])->assertSessionHasErrors('status');
        expect($shipment->fresh()->status)->toBe(ShipmentStatus::Packing);
    });

    test('gagal kirim dapat dikirim ulang', function () {
        $shipment = createShipment(['status' => 'in_transit', 'awb_number' => 'NV1']);

        changeStatus($shipment, 'failed')->assertSessionHasNoErrors();
        changeStatus($shipment, 'in_transit', ['awb_number' => 'NV2'])->assertSessionHasNoErrors();

        expect($shipment->fresh()->awb_number)->toBe('NV2');
    });

    test('koreksi status final wajib disertai alasan', function () {
        $shipment = createShipment(['status' => 'in_transit', 'awb_number' => 'NV1']);
        changeStatus($shipment, 'delivered', ['received_at' => now()->toDateString()]);

        changeStatus($shipment, 'returned')->assertSessionHasErrors('note');
        changeStatus($shipment, 'returned', ['note' => 'Salah input, barang ternyata dikembalikan'])->assertSessionHasNoErrors();

        $shipment->refresh();
        expect($shipment->status)->toBe(ShipmentStatus::Returned)
            ->and($shipment->received_at)->toBeNull()
            ->and($shipment->statusHistories()->first()->is_correction)->toBeTrue();
    });

    test('mengaktifkan lagi pengiriman batal ditolak bila sisa alokasi sudah terpakai', function () {
        $cancelled = createShipment(['items' => [['allocation' => $this->serum->ulid, 'quantity' => 3]]]);
        changeStatus($cancelled, 'cancelled');
        createShipment(['items' => [['allocation' => $this->serum->ulid, 'quantity' => 2]]]);

        changeStatus($cancelled, 'packing', ['note' => 'Batal dibatalkan'])->assertSessionHasErrors('status');
    });

    test('perubahan status memperbarui waktu perubahan terakhir dan penanda Macet', function () {
        $stuck = Shipment::factory()->status(ShipmentStatus::InTransit)->unchangedFor(Shipment::stuckAfterDays() + 1)->create();
        $fresh = Shipment::factory()->status(ShipmentStatus::InTransit)->unchangedFor(1)->create();
        $packing = Shipment::factory()->unchangedFor(10)->create();

        expect($stuck->isStuck())->toBeTrue()
            ->and($fresh->isStuck())->toBeFalse()
            ->and($packing->isStuck())->toBeFalse()
            ->and(Shipment::query()->stuck()->pluck('id')->all())->toBe([$stuck->id]);

        $this->actingAs($this->admin)->get('/app/pengiriman?macet=1')->assertInertia(fn (Assert $page) => $page
            ->has('shipments.data', 1)
            ->where('shipments.data.0.ulid', $stuck->ulid)
            ->where('shipments.data.0.is_stuck', true)
            ->where('summary.stuck', 1));

        $this->actingAs($this->admin)->post("/app/pengiriman/{$stuck->ulid}/status", ['status' => 'delivered', 'received_at' => now()->toDateString()]);
        expect($stuck->fresh()->isStuck())->toBeFalse();
    });
});

describe('mengubah pengiriman', function () {
    test('barang dapat diubah selama belum diserahkan ke ekspedisi', function () {
        $shipment = createShipment();

        $this->actingAs($this->admin)->put("/app/pengiriman/{$shipment->ulid}", [
            'courier_id' => $this->courier->id,
            'talent_address_id' => $this->address->id,
            'items' => [['allocation' => $this->serum->ulid, 'quantity' => 3], ['allocation' => $this->lipstick->ulid, 'quantity' => 2]],
        ])->assertSessionHasNoErrors();

        expect($shipment->items()->pluck('quantity')->all())->toBe([3, 2])
            ->and(Activity::query()->where('event', 'items_changed')->exists())->toBeTrue();
    });

    test('setelah dikirim, barang tidak berubah walau dikirim di form', function () {
        $shipment = createShipment(['status' => 'in_transit', 'awb_number' => 'NV1']);

        $this->actingAs($this->admin)->put("/app/pengiriman/{$shipment->ulid}", [
            'courier_id' => $this->courier->id,
            'awb_number' => 'NV1-BARU',
            'items' => [['allocation' => $this->serum->ulid, 'quantity' => 1]],
        ])->assertSessionHasNoErrors();

        expect($shipment->fresh()->awb_number)->toBe('NV1-BARU')
            ->and($shipment->items()->sole()->quantity)->toBe(2);
    });

    test('pengiriman final tidak dapat diubah', function () {
        $shipment = Shipment::factory()->status(ShipmentStatus::Delivered)->create();

        $this->actingAs($this->admin)->put("/app/pengiriman/{$shipment->ulid}", ['courier_id' => $this->courier->id])->assertForbidden();
    });

    test('catatan kendala tercatat dan tampil di detail', function () {
        $shipment = createShipment();

        $this->actingAs($this->admin)->post("/app/pengiriman/{$shipment->ulid}/catatan", ['body' => 'Talent minta kirim sore'])->assertSessionHasNoErrors();

        $this->actingAs($this->admin)->get("/app/pengiriman/{$shipment->ulid}")->assertInertia(fn (Assert $page) => $page
            ->component('internal/pengiriman/show')
            ->where('notes.0.body', 'Talent minta kirim sore')
            ->where('shipment.tracking', null)
            ->missing('timeline'));
    });
});

describe('kerja sama', function () {
    test('detail kerja sama menampilkan pengiriman dan sisa alokasi', function () {
        createShipment();

        $this->actingAs($this->admin)->get("/app/collaboration/{$this->collaboration->ulid}")->assertInertia(fn (Assert $page) => $page
            ->has('shipments', 1)
            ->where('can.createShipment', true)
            ->where('allocations.0.shipped_quantity', 2)
            ->where('shipmentForm.allocations.0.available', 1));
    });

    test('pengiriman yang belum final menahan penutupan kerja sama', function () {
        createShipment();

        $this->actingAs($this->admin)
            ->patch("/app/collaboration/{$this->collaboration->ulid}/status", ['status' => 'completed'])
            ->assertSessionHasErrors('completion_exception_note');
    });

    test('pencarian daftar pengiriman mencakup nomor resi dan nama talent', function () {
        createShipment(['status' => 'in_transit', 'awb_number' => 'NVXYZ77']);
        Shipment::factory()->create();

        $this->actingAs($this->admin)->get('/app/pengiriman?cari=nvxyz')->assertInertia(fn (Assert $page) => $page->has('shipments.data', 1));
        $this->actingAs($this->admin)->get('/app/pengiriman?cari='.urlencode($this->collaboration->talent->name))
            ->assertInertia(fn (Assert $page) => $page->has('shipments.data', 1));
    });
});

describe('ubah status massal', function () {
    test('daftar memuat status tujuan tiap baris dan izin ubah massal', function (Role $role, bool $can) {
        Shipment::factory()->status(ShipmentStatus::Ready)->create();

        $this->actingAs(userWithRole($role))->get('/app/pengiriman')->assertInertia(fn (Assert $page) => $page
            ->where('canBulkChangeStatus', $can)
            ->where('shipments.data.0.next_statuses', ['packing', 'in_transit', 'cancelled'])
            ->has('statusOptions', count(ShipmentStatus::cases())));
    })->with([
        [Role::Admin, true],
        [Role::Superadmin, true],
        [Role::Management, false],
    ]);

    test('mengubah banyak pengiriman ke Dalam pengiriman dengan resi masing-masing', function () {
        [$a, $b, $c] = Shipment::factory()->count(3)->status(ShipmentStatus::Ready)->create()->all();

        $this->actingAs($this->admin)->post('/app/pengiriman/status-massal', [
            'shipments' => [$a->ulid, $b->ulid, $c->ulid],
            'status' => 'in_transit',
            'shipped_at' => CarbonImmutable::yesterday()->toDateString(),
            'note' => 'diserahkan ke kurir',
            'awb_numbers' => [$a->ulid => 'RESI-A', $b->ulid => 'RESI-B', $c->ulid => ''],
        ])
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success', '2 pengiriman diubah menjadi Dalam pengiriman. 1 dilewati.')
            ->assertSessionHas('bulkResult', [
                'status' => 'Dalam pengiriman',
                'changed' => [$a->reference_no, $b->reference_no],
                'skipped' => [['reference_no' => $c->reference_no, 'reason' => 'Nomor resi wajib diisi.']],
            ]);

        expect($a->fresh())
            ->status->toBe(ShipmentStatus::InTransit)
            ->awb_number->toBe('RESI-A')
            ->and($a->fresh()->shipped_at->toDateString())->toBe(CarbonImmutable::yesterday()->toDateString())
            ->and($c->fresh()->status)->toBe(ShipmentStatus::Ready)
            ->and($a->statusHistories()->first())->note->toBe('diserahkan ke kurir')->changed_by->toBe($this->admin->id)
            ->and(Activity::query()->where('subject_id', $b->id)->where('event', 'status_changed')->exists())->toBeTrue();
    });

    test('pengiriman yang tidak lolos aturan dilewati dengan alasannya', function () {
        $ok = Shipment::factory()->status(ShipmentStatus::InTransit)->create();
        $wrongStep = Shipment::factory()->create();
        $early = Shipment::factory()->status(ShipmentStatus::InTransit)->create(['shipped_at' => CarbonImmutable::today()]);
        $done = Shipment::factory()->status(ShipmentStatus::Delivered)->create();

        $this->actingAs($this->admin)->post('/app/pengiriman/status-massal', [
            'shipments' => [$ok->ulid, $wrongStep->ulid, $early->ulid, $done->ulid],
            'status' => 'delivered',
            'received_at' => CarbonImmutable::yesterday()->toDateString(),
        ])->assertSessionHas('bulkResult', fn (array $result) => $result['changed'] === [$ok->reference_no]
            && $result['skipped'] === [
                ['reference_no' => $wrongStep->reference_no, 'reason' => 'Status tidak dapat diubah dari Dikemas ke Diterima.'],
                ['reference_no' => $early->reference_no, 'reason' => 'Tanggal diterima tidak boleh sebelum tanggal kirim.'],
                ['reference_no' => $done->reference_no, 'reason' => 'Statusnya sudah Diterima.'],
            ]);

        expect($ok->fresh()->status)->toBe(ShipmentStatus::Delivered)
            ->and($early->fresh()->status)->toBe(ShipmentStatus::InTransit);
    });

    test('koreksi status final secara massal wajib alasan', function () {
        $delivered = Shipment::factory()->status(ShipmentStatus::Delivered)->create();

        $this->actingAs($this->admin)
            ->post('/app/pengiriman/status-massal', ['shipments' => [$delivered->ulid], 'status' => 'failed'])
            ->assertSessionHas('error', 'Tidak ada pengiriman yang diubah.')
            ->assertSessionHas('bulkResult.skipped.0.reason', 'Alasan koreksi wajib diisi karena status sebelumnya sudah final.');

        $this->actingAs($this->admin)
            ->post('/app/pengiriman/status-massal', ['shipments' => [$delivered->ulid], 'status' => 'failed', 'note' => 'salah input'])
            ->assertSessionHas('bulkResult.changed', [$delivered->reference_no]);

        expect($delivered->statusHistories()->first()->is_correction)->toBeTrue();
    });

    test('pengiriman dari kerja sama yang dihapus dilewati', function () {
        $shipment = Shipment::factory()->status(ShipmentStatus::Ready)->create();
        $shipment->collaboration->delete();

        $this->actingAs($this->admin)
            ->post('/app/pengiriman/status-massal', ['shipments' => [$shipment->ulid], 'status' => 'cancelled'])
            ->assertSessionHas('bulkResult.skipped.0.reason', 'Tidak dapat diubah (kerja sama sudah dihapus).');

        expect($shipment->fresh()->status)->toBe(ShipmentStatus::Ready);
    });

    test('pilihan pengiriman wajib dan dibatasi', function () {
        $this->actingAs($this->admin)
            ->post('/app/pengiriman/status-massal', ['shipments' => [], 'status' => 'ready'])
            ->assertSessionHasErrors(['shipments' => 'Pilih minimal satu pengiriman.']);

        $this->actingAs($this->admin)
            ->post('/app/pengiriman/status-massal', ['shipments' => array_fill(0, 101, 'x'), 'status' => 'ready'])
            ->assertSessionHasErrors('shipments');
    });

    test('Management dan Finance tidak dapat mengubah status massal', function (Role $role) {
        $shipment = Shipment::factory()->create();

        $this->actingAs(userWithRole($role))
            ->post('/app/pengiriman/status-massal', ['shipments' => [$shipment->ulid], 'status' => 'ready'])
            ->assertForbidden();

        expect($shipment->fresh()->status)->toBe(ShipmentStatus::Packing);
    })->with([Role::Management, Role::Finance]);
});
