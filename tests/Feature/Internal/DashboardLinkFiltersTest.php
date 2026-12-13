<?php

use App\Domain\Collaboration\Enums\CollaborationStatus;
use App\Domain\Collaboration\Models\Collaboration;
use App\Domain\Content\Models\Deliverable;
use App\Domain\Payment\Models\PaymentRequest;
use App\Domain\Product\Models\ProductAllocation;
use App\Domain\Shipment\Enums\ShipmentStatus;
use App\Domain\Shipment\Models\Shipment;
use App\Domain\User\Enums\Role;
use Inertia\Testing\AssertableInertia as Assert;

// Daftar tujuan tautan dashboard menerima filter khusus dan menampilkan chip-nya.

it('menyaring kerja sama yang produknya belum dikirim', function () {
    $pending = Collaboration::factory()->status(CollaborationStatus::InProgress)->create();
    ProductAllocation::factory()->for($pending)->create(['quantity' => 2]);
    Collaboration::factory()->status(CollaborationStatus::InProgress)->create();

    $this->actingAs(userWithRole(Role::Admin))
        ->get('/app/collaboration?belum_kirim=1')
        ->assertInertia(fn (Assert $page) => $page
            ->has('collaborations.data', 1)
            ->where('collaborations.data.0.reference_no', $pending->reference_no)
            ->where('presetFilter.param', 'belum_kirim')
        );
});

it('menyaring pengiriman bermasalah', function () {
    Shipment::factory()->status(ShipmentStatus::Failed)->create();
    Shipment::factory()->status(ShipmentStatus::InTransit)->unchangedFor(30)->create();
    Shipment::factory()->status(ShipmentStatus::Delivered)->create();

    $this->actingAs(userWithRole(Role::Admin))
        ->get('/app/pengiriman?masalah=1')
        ->assertInertia(fn (Assert $page) => $page
            ->has('shipments.data', 2)
            ->where('presetFilter.param', 'masalah')
        );
});

it('menyaring pengajuan yang catatan terakhirnya dari Finance', function () {
    $finance = userWithRole(Role::Finance);
    $admin = userWithRole(Role::Admin);
    $waiting = PaymentRequest::factory()->create();
    $waiting->notes()->create(['author_id' => $finance->id, 'body' => 'Mohon lampirkan invoice.']);
    $replied = PaymentRequest::factory()->create();
    $replied->notes()->create(['author_id' => $finance->id, 'body' => 'Rekening salah?']);
    $replied->notes()->create(['author_id' => $admin->id, 'body' => 'Sudah diperbaiki.']);

    $this->actingAs($admin)
        ->get('/app/keuangan/pengajuan?catatan=finance')
        ->assertInertia(fn (Assert $page) => $page
            ->has('requests.data', 1)
            ->where('presetFilter.param', 'catatan')
        );
});

it('menyaring konten yang produknya sudah diterima tetapi belum tayang', function () {
    $received = Collaboration::factory()->status(CollaborationStatus::InProgress)->create();
    Shipment::factory()->for($received)->status(ShipmentStatus::Delivered)->create();
    Deliverable::factory()->for($received)->create();
    Deliverable::factory()->create();

    $this->actingAs(userWithRole(Role::Admin))
        ->get('/app/konten?penanda=diterima')
        ->assertInertia(fn (Assert $page) => $page->has('deliverables.data', 1));
});

it('menyaring pengajuan, termin, dan riwayat pembayaran dengan campaign dan PIC', function () {
    $pic = userWithRole(Role::Admin);
    $mine = Collaboration::factory()->status(CollaborationStatus::InProgress)->create(['pic_user_id' => $pic->id]);
    PaymentRequest::factory()->terms([100_000, 200_000], paid: 1)->create(['collaboration_id' => $mine->id]);
    PaymentRequest::factory()->terms([300_000, 400_000], paid: 1)->create();
    $finance = userWithRole(Role::Finance);

    $this->actingAs($finance)->get("/app/keuangan/pengajuan?pic={$pic->id}")
        ->assertInertia(fn (Assert $page) => $page->has('requests.data', 1)->where('filters.pic', (string) $pic->id)->has('pics'));
    $this->actingAs($finance)->get("/app/keuangan/termin?pic={$pic->id}")
        ->assertInertia(fn (Assert $page) => $page->has('terms.data', 1)->where('summary.amount', 200000)->has('campaigns'));
    $this->actingAs($finance)->get("/app/keuangan/riwayat?pic={$pic->id}")
        ->assertInertia(fn (Assert $page) => $page->has('terms.data', 1)->where('summary.amount', 100000));
});
