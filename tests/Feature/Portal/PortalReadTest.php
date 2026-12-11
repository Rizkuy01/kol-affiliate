<?php

use App\Domain\Collaboration\Enums\CollaborationStatus;
use App\Domain\Collaboration\Models\Collaboration;
use App\Domain\Content\Enums\DeliverableStatus;
use App\Domain\Content\Models\Deliverable;
use App\Domain\Content\Models\DeliverableNote;
use App\Domain\Payment\Models\PaymentRequest;
use App\Domain\Shipment\Enums\ShipmentStatus;
use App\Domain\Shipment\Models\Shipment;
use App\Domain\User\Enums\Role;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->user = userWithRole(Role::Talent);
    $this->talent = $this->user->talent;
    $this->collaboration = Collaboration::factory()->status(CollaborationStatus::InProgress)->create([
        'talent_id' => $this->talent->id,
        'internal_notes' => 'RAHASIA-INTERNAL nego harga',
        'notes_for_talent' => 'Gunakan hashtag #GlowUp',
    ]);

    $this->other = userWithRole(Role::Talent);
    $this->otherCollaboration = Collaboration::factory()->status(CollaborationStatus::InProgress)->create(['talent_id' => $this->other->talent->id]);
});

test('daftar kerja sama hanya milik talent sendiri dan tanpa Draft', function () {
    Collaboration::factory()->status(CollaborationStatus::Draft)->create(['talent_id' => $this->talent->id]);
    Collaboration::factory()->status(CollaborationStatus::Cancelled)->create(['talent_id' => $this->talent->id]);

    $this->actingAs($this->user)->get('/portal/kerja-sama')->assertInertia(fn (Assert $page) => $page
        ->component('portal/kerja-sama/index')
        ->has('collaborations', 2)
        ->where('collaborations.0.ulid', $this->collaboration->ulid)
        ->where('collaborations.1.status.value', 'cancelled'));
});

test('detail kerja sama talent lain atau Draft tidak dapat dibuka', function () {
    $draft = Collaboration::factory()->status(CollaborationStatus::Draft)->create(['talent_id' => $this->talent->id]);

    $this->actingAs($this->user)->get("/portal/kerja-sama/{$this->otherCollaboration->ulid}")->assertNotFound();
    $this->actingAs($this->user)->get("/portal/kerja-sama/{$draft->ulid}")->assertNotFound();
});

test('detail kerja sama memuat catatan untuk talent tanpa data internal', function () {
    Shipment::factory()->status(ShipmentStatus::InTransit)->create(['collaboration_id' => $this->collaboration->id]);
    $request = PaymentRequest::factory()->terms([1_000_000, 500_000], paid: 1)->create([
        'collaboration_id' => $this->collaboration->id,
        'bank_account_number' => '9988776655',
    ]);
    $request->notes()->create(['author_id' => userWithRole(Role::Finance)->id, 'body' => 'CATATAN-FINANCE internal']);

    $response = $this->actingAs($this->user)->get("/portal/kerja-sama/{$this->collaboration->ulid}");

    $response->assertInertia(fn (Assert $page) => $page
        ->component('portal/kerja-sama/show')
        ->where('collaboration.notes_for_talent', 'Gunakan hashtag #GlowUp')
        ->has('shipments', 1)
        ->has('payments', 1)
        ->where('payments.0.paid_amount', 1000000)
        ->has('payments.0.terms', 2)
        ->missing('collaboration.internal_notes')
        ->missing('payments.0.bank'));

    $html = $response->getContent();
    expect($html)->not->toContain('RAHASIA-INTERNAL')
        ->and($html)->not->toContain('9988776655')
        ->and($html)->not->toContain('CATATAN-FINANCE')
        ->and($html)->not->toContain($this->collaboration->pic->email);
});

test('konten dikelompokkan dan catatan internal tidak tampil', function () {
    $revision = Deliverable::factory()->status(DeliverableStatus::RevisionRequired)->create(['collaboration_id' => $this->collaboration->id]);
    $revision->notes()->create(['visibility' => DeliverableNote::VISIBILITY_TALENT, 'body' => 'Tambahkan kode promo']);
    $revision->notes()->create(['visibility' => DeliverableNote::VISIBILITY_INTERNAL, 'body' => 'INTERNAL-ONLY talent sering telat']);
    Deliverable::factory()->status(DeliverableStatus::InReview)->create(['collaboration_id' => $this->collaboration->id]);
    Deliverable::factory()->status(DeliverableStatus::Published)->create(['collaboration_id' => $this->collaboration->id]);
    Deliverable::factory()->create(['collaboration_id' => $this->otherCollaboration->id]);

    $this->actingAs($this->user)->get('/portal/konten')->assertInertia(fn (Assert $page) => $page
        ->component('portal/konten/index')
        ->has('deliverables', 3));

    $response = $this->actingAs($this->user)->get("/portal/konten/{$revision->ulid}");
    $response->assertInertia(fn (Assert $page) => $page
        ->where('deliverable.group', 'todo')
        ->has('deliverable.notes', 1)
        ->where('deliverable.notes.0.body', 'Tambahkan kode promo'));
    expect($response->getContent())->not->toContain('INTERNAL-ONLY');
});

test('konten talent lain tidak dapat dibuka', function () {
    $foreign = Deliverable::factory()->create(['collaboration_id' => $this->otherCollaboration->id]);

    $this->actingAs($this->user)->get("/portal/konten/{$foreign->ulid}")->assertNotFound();
});

test('pembayaran hanya milik talent, yang dibatalkan di bawah', function () {
    PaymentRequest::factory()->terms([300_000])->cancelled()->create(['collaboration_id' => $this->collaboration->id]);
    PaymentRequest::factory()->terms([1_000_000], paid: 1)->create(['collaboration_id' => $this->collaboration->id]);
    PaymentRequest::factory()->terms([700_000])->create(['collaboration_id' => $this->otherCollaboration->id]);

    $this->actingAs($this->user)->get('/portal/pembayaran')->assertInertia(fn (Assert $page) => $page
        ->component('portal/pembayaran')
        ->has('payments', 2)
        ->where('payments.1.status.value', 'cancelled')
        ->where('summary.total', 1000000)
        ->where('summary.paid', 1000000));
});

test('beranda merangkum paket, konten terdekat, dan pembayaran', function () {
    Shipment::factory()->status(ShipmentStatus::InTransit)->create(['collaboration_id' => $this->collaboration->id]);
    Deliverable::factory()->deadlineIn(-1)->create(['collaboration_id' => $this->collaboration->id]);
    Deliverable::factory()->deadlineIn(5)->create(['collaboration_id' => $this->collaboration->id]);
    PaymentRequest::factory()->terms([1_000_000, 2_000_000], paid: 1)->create(['collaboration_id' => $this->collaboration->id]);

    $this->actingAs($this->user)->get('/portal')->assertInertia(fn (Assert $page) => $page
        ->component('portal/home')
        ->where('activeCollaborations', 1)
        ->has('shipments', 1)
        ->has('deliverables', 2)
        ->where('deliverableCounts.todo', 2)
        ->where('deliverableCounts.overdue', 1)
        ->where('payment.outstanding', 2000000)
        ->where('payment.last_paid.amount', 1000000));
});

test('pengguna internal tidak dapat membuka portal', function () {
    $this->actingAs(userWithRole(Role::Admin))->get('/portal/kerja-sama')->assertForbidden();
});
