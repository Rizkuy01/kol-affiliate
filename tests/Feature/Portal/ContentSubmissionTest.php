<?php

use App\Domain\Collaboration\Enums\CollaborationStatus;
use App\Domain\Collaboration\Models\Collaboration;
use App\Domain\Content\Enums\DeliverableStatus;
use App\Domain\Content\Models\ContentSubmission;
use App\Domain\Content\Models\Deliverable;
use App\Domain\Content\Models\DeliverableNote;
use App\Domain\User\Enums\Role;
use Carbon\CarbonImmutable;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->admin = userWithRole(Role::Admin);
    $this->user = userWithRole(Role::Talent);
    $this->collaboration = Collaboration::factory()->status(CollaborationStatus::InProgress)->create([
        'talent_id' => $this->user->talent->id,
        'pic_user_id' => $this->admin->id,
    ]);
});

function portalDeliverable(DeliverableStatus $status): Deliverable
{
    return Deliverable::factory()->status($status)->create(['collaboration_id' => test()->collaboration->id]);
}

test('draft dari portal langsung Menunggu review dan PIC diberi tahu', function () {
    $deliverable = portalDeliverable(DeliverableStatus::InProgress);

    $this->actingAs($this->user)
        ->post("/portal/konten/{$deliverable->ulid}/draft", ['url' => 'https://drive.google.com/draft-1', 'note' => 'Versi pertama'])
        ->assertSessionHasNoErrors();

    $deliverable->refresh();
    $submission = ContentSubmission::sole();
    expect($deliverable->status)->toBe(DeliverableStatus::InReview)
        ->and($deliverable->draft_url)->toBe('https://drive.google.com/draft-1')
        ->and($submission->type)->toBe(ContentSubmission::TYPE_DRAFT)
        ->and($submission->status)->toBe(ContentSubmission::STATUS_PENDING)
        ->and($this->admin->notifications()->where('type', 'N-05')->count())->toBe(1);

    $this->actingAs($this->user)->get("/portal/konten/{$deliverable->ulid}")->assertInertia(fn (Assert $page) => $page
        ->where('deliverable.group', 'waiting')
        ->where('deliverable.submission.type', 'draft')
        ->where('deliverable.can_submit_draft', false));
});

test('draft disetujui atau diminta revisi lewat kartu kiriman', function () {
    $first = portalDeliverable(DeliverableStatus::NotStarted);
    $second = portalDeliverable(DeliverableStatus::RevisionRequired);
    $this->actingAs($this->user)->post("/portal/konten/{$first->ulid}/draft", ['url' => 'https://example.com/a']);
    $this->actingAs($this->user)->post("/portal/konten/{$second->ulid}/draft", ['url' => 'https://example.com/b']);
    [$a, $b] = [$first->pendingSubmission()->sole(), $second->pendingSubmission()->sole()];

    $this->actingAs($this->admin)->post("/app/konten/{$first->ulid}/kiriman/{$a->id}/terima")->assertSessionHasNoErrors();
    expect($first->fresh()->status)->toBe(DeliverableStatus::Approved)
        ->and($a->fresh()->status)->toBe(ContentSubmission::STATUS_ACCEPTED);

    $this->actingAs($this->admin)->post("/app/konten/{$second->ulid}/kiriman/{$b->id}/tolak", ['reason' => ''])->assertSessionHasErrors('reason');
    $this->actingAs($this->admin)->post("/app/konten/{$second->ulid}/kiriman/{$b->id}/tolak", ['reason' => 'Sebut kode promo'])->assertSessionHasNoErrors();
    expect($second->fresh()->status)->toBe(DeliverableStatus::RevisionRequired)
        ->and($b->fresh()->status)->toBe(ContentSubmission::STATUS_REJECTED)
        ->and($b->fresh()->review_note)->toBe('Sebut kode promo')
        ->and($second->notes()->where('visibility', DeliverableNote::VISIBILITY_TALENT)->value('body'))->toBe('Sebut kode promo')
        ->and($this->user->notifications()->where('type', 'N-12')->count())->toBe(1);

    // Talent dapat mengirim draft baru setelah revisi.
    $this->actingAs($this->user)->post("/portal/konten/{$second->ulid}/draft", ['url' => 'https://example.com/b2'])->assertSessionHasNoErrors();
});

test('ubah status manual menyelesaikan draft yang menunggu', function () {
    $deliverable = portalDeliverable(DeliverableStatus::InProgress);
    $this->actingAs($this->user)->post("/portal/konten/{$deliverable->ulid}/draft", ['url' => 'https://example.com/a']);

    $this->actingAs($this->admin)->post("/app/konten/{$deliverable->ulid}/status", ['status' => 'approved'])->assertSessionHasNoErrors();

    expect(ContentSubmission::sole()->status)->toBe(ContentSubmission::STATUS_ACCEPTED);
});

test('link tayang hanya setelah disetujui, satu menunggu, dan diverifikasi menjadi Tayang', function () {
    $notApproved = portalDeliverable(DeliverableStatus::InProgress);
    $this->actingAs($this->user)
        ->post("/portal/konten/{$notApproved->ulid}/tayang", ['url' => 'https://www.instagram.com/reel/ABC/', 'published_at' => CarbonImmutable::today()->toDateString()])
        ->assertSessionHasErrors('url');

    $deliverable = portalDeliverable(DeliverableStatus::Approved);
    $url = "/portal/konten/{$deliverable->ulid}/tayang";
    $this->actingAs($this->user)->post($url, ['url' => 'https://www.instagram.com/reel/ABC/', 'published_at' => CarbonImmutable::tomorrow()->toDateString()])
        ->assertSessionHasErrors('published_at');
    $this->actingAs($this->user)->post($url, ['url' => 'bukan-link', 'published_at' => CarbonImmutable::today()->toDateString()])
        ->assertSessionHasErrors('url');

    $publishedAt = CarbonImmutable::today()->subDay()->toDateString();
    $this->actingAs($this->user)->post($url, ['url' => 'https://www.instagram.com/reel/ABC/', 'published_at' => $publishedAt])->assertSessionHasNoErrors();
    $this->actingAs($this->user)->post($url, ['url' => 'https://www.instagram.com/reel/XYZ/', 'published_at' => $publishedAt])->assertSessionHasErrors('url');

    expect($deliverable->fresh()->status)->toBe(DeliverableStatus::Approved);
    $this->actingAs($this->user)->get('/portal/konten')->assertInertia(fn (Assert $page) => $page
        ->where('deliverables', fn ($items) => collect($items)->firstWhere('ulid', $deliverable->ulid)['group'] === 'waiting'));

    $submission = ContentSubmission::sole();
    $this->actingAs($this->admin)->get("/app/konten/{$deliverable->ulid}")->assertInertia(fn (Assert $page) => $page
        ->where('submission.id', $submission->id)
        ->where('submission.can_accept', true)
        ->where('deliverable.pending_submission', 'final'));

    $this->actingAs($this->admin)->post("/app/konten/{$deliverable->ulid}/kiriman/{$submission->id}/terima")->assertSessionHasNoErrors();

    $deliverable->refresh();
    expect($deliverable->status)->toBe(DeliverableStatus::Published)
        ->and($deliverable->content_url)->toBe('https://www.instagram.com/reel/ABC/')
        ->and($deliverable->published_at->toDateString())->toBe($publishedAt)
        ->and($deliverable->verified_by)->toBe($this->admin->id)
        ->and($submission->fresh()->status)->toBe(ContentSubmission::STATUS_ACCEPTED);
});

test('link tayang ditolak: status tetap, talent diberi tahu dan dapat mengirim ulang', function () {
    $deliverable = portalDeliverable(DeliverableStatus::Scheduled);
    $url = "/portal/konten/{$deliverable->ulid}/tayang";
    $this->actingAs($this->user)->post($url, ['url' => 'https://www.tiktok.com/@a/video/1', 'published_at' => CarbonImmutable::today()->toDateString()]);
    $submission = ContentSubmission::sole();

    $this->actingAs($this->admin)
        ->post("/app/konten/{$deliverable->ulid}/kiriman/{$submission->id}/tolak", ['reason' => 'Link mengarah ke video lain'])
        ->assertSessionHasNoErrors();

    expect($deliverable->fresh()->status)->toBe(DeliverableStatus::Scheduled)
        ->and($submission->fresh()->status)->toBe(ContentSubmission::STATUS_REJECTED)
        ->and($this->user->notifications()->where('type', 'N-15')->count())->toBe(1);

    $this->actingAs($this->user)->get("/portal/konten/{$deliverable->ulid}")->assertInertia(fn (Assert $page) => $page
        ->where('deliverable.group', 'todo')
        ->where('deliverable.submission.status', 'rejected')
        ->where('deliverable.submission.review_note', 'Link mengarah ke video lain')
        ->where('deliverable.can_submit_final', true));

    $this->actingAs($this->user)->post($url, ['url' => 'https://www.tiktok.com/@a/video/2', 'published_at' => CarbonImmutable::today()->toDateString()])
        ->assertSessionHasNoErrors();

    // Kiriman yang sudah diperiksa tidak dapat diperiksa lagi.
    $this->actingAs($this->admin)->post("/app/konten/{$deliverable->ulid}/kiriman/{$submission->id}/terima")->assertSessionHasErrors('submission');
});

test('kiriman konten talent lain ditolak dan hanya pengelola konten yang dapat memeriksa', function () {
    $deliverable = portalDeliverable(DeliverableStatus::InProgress);
    $other = userWithRole(Role::Talent);

    $this->actingAs($other)->post("/portal/konten/{$deliverable->ulid}/draft", ['url' => 'https://example.com/a'])->assertNotFound();

    $this->actingAs($this->user)->post("/portal/konten/{$deliverable->ulid}/draft", ['url' => 'https://example.com/a']);
    $submission = ContentSubmission::sole();
    $this->actingAs(userWithRole(Role::Finance))->post("/app/konten/{$deliverable->ulid}/kiriman/{$submission->id}/terima")->assertForbidden();
});
