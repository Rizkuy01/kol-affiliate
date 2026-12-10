<?php

use App\Domain\Campaign\Models\Campaign;
use App\Domain\Collaboration\Enums\CollaborationStatus;
use App\Domain\Collaboration\Models\Collaboration;
use App\Domain\Content\Enums\DeliverableStatus;
use App\Domain\Content\Models\Deliverable;
use App\Domain\Content\Models\DeliverableNote;
use App\Domain\MasterData\Models\ContentFormat;
use App\Domain\MasterData\Models\Platform;
use App\Domain\User\Enums\Role;
use Carbon\CarbonImmutable;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Activitylog\Models\Activity;

beforeEach(function () {
    $this->admin = userWithRole(Role::Admin);
    $this->platform = Platform::create(['name' => 'TikTok', 'code' => 'tiktok', 'is_active' => true]);
    $this->format = ContentFormat::create(['name' => 'Video pendek', 'code' => 'video-pendek', 'is_active' => true]);
    $this->collaboration = Collaboration::factory()->status(CollaborationStatus::InProgress)->create();
});

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function deliverablePayload(array $overrides = []): array
{
    return array_merge([
        'platform_id' => test()->platform->id,
        'content_format_id' => test()->format->id,
        'title' => 'Reels',
        'brief' => 'Tampilkan produk di awal video.',
        'deadline' => Deliverable::today()->addDays(7)->toDateString(),
        'quantity' => 1,
    ], $overrides);
}

function deliverableFor(Collaboration $collaboration, DeliverableStatus $status = DeliverableStatus::NotStarted, array $attributes = []): Deliverable
{
    return Deliverable::factory()->status($status)->create([
        'collaboration_id' => $collaboration->id,
        'platform_id' => test()->platform->id,
        'content_format_id' => test()->format->id,
        ...$attributes,
    ]);
}

function changeDeliverableStatus(Deliverable $deliverable, string $status, array $data = [])
{
    return test()->actingAs(test()->admin)->post("/app/konten/{$deliverable->ulid}/status", ['status' => $status, ...$data]);
}

describe('akses', function () {
    test('Superadmin, Admin, dan Management melihat konten; Finance tidak', function (Role $role, int $status) {
        $deliverable = deliverableFor($this->collaboration);
        $user = userWithRole($role);

        $this->actingAs($user)->get('/app/konten')->assertStatus($status);
        $this->actingAs($user)->get("/app/konten/{$deliverable->ulid}")->assertStatus($status);
    })->with([
        [Role::Superadmin, 200],
        [Role::Admin, 200],
        [Role::Management, 200],
        [Role::Finance, 403],
    ]);

    test('Management tidak dapat mengelola konten', function () {
        $deliverable = deliverableFor($this->collaboration);
        $user = userWithRole(Role::Management);

        $this->actingAs($user)->post("/app/collaboration/{$this->collaboration->ulid}/konten", deliverablePayload())->assertForbidden();
        $this->actingAs($user)->post("/app/konten/{$deliverable->ulid}/status", ['status' => 'in_progress'])->assertForbidden();
        $this->actingAs($user)->post("/app/konten/{$deliverable->ulid}/catatan", ['visibility' => 'internal', 'body' => 'x'])->assertForbidden();
        $this->actingAs($user)->delete("/app/konten/{$deliverable->ulid}")->assertForbidden();
    });

    test('Superadmin dapat mengelola konten', function () {
        $this->actingAs(userWithRole(Role::Superadmin))
            ->post("/app/collaboration/{$this->collaboration->ulid}/konten", deliverablePayload())
            ->assertSessionHasNoErrors();

        expect(Deliverable::count())->toBe(1);
    });

    test('konten hanya dibuat untuk kerja sama Disepakati atau Berjalan', function (CollaborationStatus $status, bool $allowed) {
        $this->collaboration->forceFill(['status' => $status])->save();

        $response = $this->actingAs($this->admin)->post("/app/collaboration/{$this->collaboration->ulid}/konten", deliverablePayload());

        $allowed ? $response->assertSessionHasNoErrors() : $response->assertForbidden();
    })->with([
        [CollaborationStatus::Draft, false],
        [CollaborationStatus::Agreed, true],
        [CollaborationStatus::InProgress, true],
        [CollaborationStatus::OnHold, false],
    ]);
});

describe('membuat dan mengubah (FR-CNT-01, FR-CNT-04)', function () {
    test('jumlah lebih dari satu membuat deliverable bernomor', function () {
        $this->actingAs($this->admin)
            ->post("/app/collaboration/{$this->collaboration->ulid}/konten", deliverablePayload(['quantity' => 3]))
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success', '3 konten ditambahkan.');

        $deliverables = Deliverable::query()->orderBy('id')->get();
        expect($deliverables->pluck('title')->all())->toBe(['Reels #1', 'Reels #2', 'Reels #3'])
            ->and($deliverables->every(fn (Deliverable $d) => $d->status === DeliverableStatus::NotStarted))->toBeTrue()
            ->and($deliverables->first()->statusHistories()->count())->toBe(1)
            ->and(Activity::query()->where('event', 'deliverables_created')->value('description'))->toBe('3 konten Reels ditambahkan');
    });

    test('validasi data konten', function () {
        $this->actingAs($this->admin)
            ->post("/app/collaboration/{$this->collaboration->ulid}/konten", deliverablePayload([
                'title' => '', 'deadline' => '', 'quantity' => 21, 'draft_url' => 'bukan-link',
            ]))
            ->assertSessionHasErrors(['title', 'deadline', 'quantity', 'draft_url']);
    });

    test('mengubah konten mencatat riwayat perubahan', function () {
        $deliverable = deliverableFor($this->collaboration);

        $this->actingAs($this->admin)
            ->put("/app/konten/{$deliverable->ulid}", deliverablePayload(['title' => 'Reels utama', 'deadline' => Deliverable::today()->addDays(9)->toDateString()]))
            ->assertSessionHasNoErrors();

        expect($deliverable->fresh()->title)->toBe('Reels utama')
            ->and(Activity::query()->where('subject_id', $deliverable->id)->where('event', 'updated')->exists())->toBeTrue();
    });

    test('link konten tayang dapat dikoreksi dan wajib terisi', function () {
        $deliverable = deliverableFor($this->collaboration, DeliverableStatus::Published);

        $this->actingAs($this->admin)
            ->put("/app/konten/{$deliverable->ulid}", deliverablePayload(['content_url' => '', 'published_at' => '']))
            ->assertSessionHasErrors('content_url');

        $this->actingAs($this->admin)
            ->put("/app/konten/{$deliverable->ulid}", deliverablePayload(['content_url' => 'https://tiktok.com/@a/video/1', 'published_at' => Deliverable::today()->toDateString()]))
            ->assertSessionHasNoErrors();

        expect($deliverable->fresh()->content_url)->toBe('https://tiktok.com/@a/video/1');
    });

    test('konten yang dibatalkan tidak dapat diubah', function () {
        $deliverable = deliverableFor($this->collaboration, DeliverableStatus::Cancelled);

        $this->actingAs($this->admin)->put("/app/konten/{$deliverable->ulid}", deliverablePayload())->assertForbidden();
    });

    test('hanya konten yang belum mulai yang dapat dihapus', function () {
        $started = deliverableFor($this->collaboration, DeliverableStatus::InProgress);
        $fresh = deliverableFor($this->collaboration);

        $this->actingAs($this->admin)->delete("/app/konten/{$started->ulid}")->assertForbidden();
        $this->actingAs($this->admin)->delete("/app/konten/{$fresh->ulid}")
            ->assertRedirect(route('internal.collaboration.show', ['collaboration' => $this->collaboration, 'tab' => 'konten']));

        expect(Deliverable::find($fresh->id))->toBeNull()
            ->and(Activity::query()->where('event', 'deliverable_deleted')->where('subject_id', $this->collaboration->id)->exists())->toBeTrue();
    });
});

describe('status (FR-CNT-02..04)', function () {
    test('alur wajib approve: belum disetujui tidak bisa langsung tayang', function () {
        $deliverable = deliverableFor($this->collaboration, DeliverableStatus::InProgress);

        changeDeliverableStatus($deliverable, 'published', ['content_url' => 'https://x.com/a', 'published_at' => Deliverable::today()->toDateString()])
            ->assertSessionHasErrors(['status' => 'Status tidak dapat diubah dari Dikerjakan ke Tayang.']);
    });

    test('menunggu review menyimpan link draft', function () {
        $deliverable = deliverableFor($this->collaboration, DeliverableStatus::InProgress);

        changeDeliverableStatus($deliverable, 'in_review', ['draft_url' => 'https://drive.google.com/x'])->assertSessionHasNoErrors();

        expect($deliverable->fresh())
            ->status->toBe(DeliverableStatus::InReview)
            ->draft_url->toBe('https://drive.google.com/x');
    });

    test('perlu revisi wajib catatan dan catatannya tampil untuk talent', function () {
        $deliverable = deliverableFor($this->collaboration, DeliverableStatus::InReview);

        changeDeliverableStatus($deliverable, 'revision_required')->assertSessionHasErrors(['note' => 'Catatan revisi untuk talent wajib diisi.']);
        changeDeliverableStatus($deliverable, 'revision_required', ['note' => 'Logo kurang jelas'])->assertSessionHasNoErrors();

        $note = $deliverable->notes()->first();
        expect($deliverable->fresh()->status)->toBe(DeliverableStatus::RevisionRequired)
            ->and($note->visibility)->toBe(DeliverableNote::VISIBILITY_TALENT)
            ->and($note->body)->toBe('Logo kurang jelas');
    });

    test('tayang wajib link dan tanggal, lalu ditandai terverifikasi', function () {
        $deliverable = deliverableFor($this->collaboration, DeliverableStatus::Approved);

        changeDeliverableStatus($deliverable, 'published')->assertSessionHasErrors('content_url');
        changeDeliverableStatus($deliverable, 'published', ['content_url' => 'https://tiktok.com/@a/video/9'])->assertSessionHasErrors('published_at');
        changeDeliverableStatus($deliverable, 'published', [
            'content_url' => 'https://tiktok.com/@a/video/9',
            'published_at' => Deliverable::today()->addDay()->toDateString(),
        ])->assertSessionHasErrors('published_at');

        changeDeliverableStatus($deliverable, 'published', [
            'content_url' => 'https://tiktok.com/@a/video/9',
            'published_at' => Deliverable::today()->toDateString(),
        ])->assertSessionHasNoErrors();

        expect($deliverable->fresh())
            ->status->toBe(DeliverableStatus::Published)
            ->content_url->toBe('https://tiktok.com/@a/video/9')
            ->verified_by->toBe($this->admin->id)
            ->and($deliverable->fresh()->verified_at)->not->toBeNull();
    });

    test('koreksi status final wajib alasan dan menghapus tanda tayang', function () {
        $deliverable = deliverableFor($this->collaboration, DeliverableStatus::Published);

        changeDeliverableStatus($deliverable, 'approved')->assertSessionHasErrors('note');
        changeDeliverableStatus($deliverable, 'approved', ['note' => 'Postingan dihapus talent'])->assertSessionHasNoErrors();

        $fresh = $deliverable->fresh();
        expect($fresh->status)->toBe(DeliverableStatus::Approved)
            ->and($fresh->published_at)->toBeNull()
            ->and($fresh->verified_at)->toBeNull()
            ->and($deliverable->statusHistories()->first()->is_correction)->toBeTrue()
            ->and(Activity::query()->where('subject_id', $deliverable->id)->where('event', 'status_changed')->value('description'))
            ->toBe('Status dikoreksi: Tayang → Disetujui. Catatan: Postingan dihapus talent');
    });

    test('catatan internal dan untuk talent', function () {
        $deliverable = deliverableFor($this->collaboration);

        $this->actingAs($this->admin)->post("/app/konten/{$deliverable->ulid}/catatan", ['visibility' => 'internal', 'body' => 'Cek ulang brief'])->assertSessionHasNoErrors();
        $this->actingAs($this->admin)->post("/app/konten/{$deliverable->ulid}/catatan", ['visibility' => 'publik', 'body' => 'x'])->assertSessionHasErrors('visibility');

        expect($deliverable->notes()->pluck('visibility')->all())->toBe(['internal']);
    });
});

describe('penanda deadline (FR-CNT-06)', function () {
    test('terlambat dan mendekati deadline dihitung dari tanggal WIB', function () {
        $overdue = deliverableFor($this->collaboration, DeliverableStatus::InProgress, ['deadline' => Deliverable::today()->subDay()]);
        $soon = deliverableFor($this->collaboration, DeliverableStatus::NotStarted, ['deadline' => Deliverable::today()->addDays(Deliverable::DUE_SOON_DAYS)]);
        $later = deliverableFor($this->collaboration, DeliverableStatus::NotStarted, ['deadline' => Deliverable::today()->addDays(Deliverable::DUE_SOON_DAYS + 1)]);
        $publishedLate = deliverableFor($this->collaboration, DeliverableStatus::Published, ['deadline' => Deliverable::today()->subDays(5)]);

        expect($overdue->deadlineFlag())->toBe(Deliverable::FLAG_OVERDUE)
            ->and($overdue->daysToDeadline())->toBe(-1)
            ->and($soon->deadlineFlag())->toBe(Deliverable::FLAG_DUE_SOON)
            ->and($later->deadlineFlag())->toBeNull()
            ->and($publishedLate->deadlineFlag())->toBeNull()
            ->and(Deliverable::query()->overdue()->pluck('id')->all())->toBe([$overdue->id])
            ->and(Deliverable::query()->dueSoon()->pluck('id')->all())->toBe([$soon->id]);
    });

    test('tanggal WIB dipakai walau jam server UTC masih kemarin', function () {
        // 18.30 UTC = 01.30 WIB keesokan harinya.
        CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-12-10 18:30:00', 'UTC'));
        $deliverable = deliverableFor($this->collaboration, DeliverableStatus::InProgress, ['deadline' => '2026-12-10']);

        expect($deliverable->isOverdue())->toBeTrue();

        CarbonImmutable::setTestNow();
    });
});

describe('daftar konten (FR-CNT-07)', function () {
    test('filter penanda, status, dan pencarian', function () {
        deliverableFor($this->collaboration, DeliverableStatus::InProgress, ['deadline' => Deliverable::today()->subDay(), 'title' => 'Telat']);
        deliverableFor($this->collaboration, DeliverableStatus::InReview, ['title' => 'Review saya']);
        deliverableFor($this->collaboration, DeliverableStatus::Published, ['title' => 'Sudah tayang']);

        $this->actingAs($this->admin)->get('/app/konten?penanda=terlambat')->assertInertia(fn (Assert $page) => $page
            ->component('internal/konten/index')
            ->has('deliverables.data', 1)
            ->where('deliverables.data.0.title', 'Telat')
            ->where('deliverables.data.0.deadline_flag', 'overdue')
            ->where('summary.overdue', 1)
            ->where('summary.in_review', 1)
            ->where('canBulkChangeStatus', true));

        $this->actingAs($this->admin)->get('/app/konten?penanda=review')->assertInertia(fn (Assert $page) => $page->has('deliverables.data', 1));
        $this->actingAs($this->admin)->get('/app/konten?status=published')->assertInertia(fn (Assert $page) => $page->has('deliverables.data', 1));
        $this->actingAs($this->admin)->get('/app/konten?cari=menunggu')->assertInertia(fn (Assert $page) => $page
            ->has('deliverables.data', 1)
            ->where('deliverables.data.0.title', 'Review saya'));
    });

    test('konten yang masih berjalan tampil di atas yang final', function () {
        deliverableFor($this->collaboration, DeliverableStatus::Published, ['deadline' => Deliverable::today()->subDays(10), 'title' => 'Final']);
        deliverableFor($this->collaboration, DeliverableStatus::InProgress, ['deadline' => Deliverable::today()->addDays(5), 'title' => 'Berjalan']);

        $this->actingAs($this->admin)->get('/app/konten')->assertInertia(fn (Assert $page) => $page
            ->where('deliverables.data.0.title', 'Berjalan')
            ->where('deliverables.data.1.title', 'Final'));
    });
});

describe('ubah status massal', function () {
    test('menayangkan banyak konten dengan link masing-masing', function () {
        $a = deliverableFor($this->collaboration, DeliverableStatus::Approved, ['title' => 'A']);
        $b = deliverableFor($this->collaboration, DeliverableStatus::Scheduled, ['title' => 'B']);
        $c = deliverableFor($this->collaboration, DeliverableStatus::Approved, ['title' => 'C']);
        $talent = $this->collaboration->talent->name;

        $this->actingAs($this->admin)->post('/app/konten/status-massal', [
            'deliverables' => [$a->ulid, $b->ulid, $c->ulid],
            'status' => 'published',
            'published_at' => Deliverable::today()->toDateString(),
            'urls' => [$a->ulid => 'https://x.com/a', $b->ulid => 'https://x.com/b', $c->ulid => ''],
        ])
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success', '2 konten diubah menjadi Tayang. 1 dilewati.')
            ->assertSessionHas('bulkResult.skipped', [['reference_no' => "C · {$talent}", 'reason' => 'Link konten wajib diisi.']]);

        expect($a->fresh()->content_url)->toBe('https://x.com/a')
            ->and($b->fresh()->status)->toBe(DeliverableStatus::Published)
            ->and($c->fresh()->status)->toBe(DeliverableStatus::Approved);
    });

    test('revisi massal memakai satu catatan untuk semua', function () {
        $a = deliverableFor($this->collaboration, DeliverableStatus::InReview);
        $b = deliverableFor($this->collaboration, DeliverableStatus::InReview);

        $this->actingAs($this->admin)->post('/app/konten/status-massal', [
            'deliverables' => [$a->ulid, $b->ulid],
            'status' => 'revision_required',
            'note' => 'Tambahkan kode promo',
        ])->assertSessionHas('bulkResult.changed', fn ($changed) => count($changed) === 2);

        expect(DeliverableNote::query()->where('visibility', 'talent')->count())->toBe(2);
    });

    test('Management tidak dapat mengubah status massal', function () {
        $deliverable = deliverableFor($this->collaboration);

        $this->actingAs(userWithRole(Role::Management))
            ->post('/app/konten/status-massal', ['deliverables' => [$deliverable->ulid], 'status' => 'in_progress'])
            ->assertForbidden();
    });
});

describe('integrasi', function () {
    test('tab Konten di detail kerja sama', function () {
        deliverableFor($this->collaboration, DeliverableStatus::InReview);

        $this->actingAs($this->admin)->get("/app/collaboration/{$this->collaboration->ulid}")->assertInertia(fn (Assert $page) => $page
            ->has('deliverables', 1)
            ->has('deliverableForm.platforms')
            ->where('can.createDeliverable', true));

        $this->actingAs(userWithRole(Role::Management))->get("/app/collaboration/{$this->collaboration->ulid}")->assertInertia(fn (Assert $page) => $page
            ->has('deliverables', 1)
            ->where('deliverableForm', null));
    });

    test('tab Konten di detail talent menghitung konten lintas kerja sama', function () {
        $talent = $this->collaboration->talent;
        $other = Collaboration::factory()->status(CollaborationStatus::Agreed)->create(['talent_id' => $talent->id]);
        deliverableFor($this->collaboration, DeliverableStatus::NotStarted);
        deliverableFor($this->collaboration, DeliverableStatus::InReview);
        deliverableFor($other, DeliverableStatus::InProgress, ['deadline' => Deliverable::today()->subDay()]);
        deliverableFor($other, DeliverableStatus::Published);

        $this->actingAs($this->admin)->get("/app/talent/{$talent->ulid}")->assertInertia(fn (Assert $page) => $page
            ->has('deliverables', 4)
            ->where('deliverables.3.status.value', 'published')
            ->where('deliverableCounts.total', 4)
            ->where('deliverableCounts.not_started', 1)
            ->where('deliverableCounts.in_review', 1)
            ->where('deliverableCounts.overdue', 1)
            ->where('deliverableCounts.published', 1));
    });

    test('konten yang belum final menahan penutupan kerja sama', function () {
        deliverableFor($this->collaboration, DeliverableStatus::InProgress, ['title' => 'Reels #1']);

        $this->actingAs($this->admin)->get("/app/collaboration/{$this->collaboration->ulid}")->assertInertia(fn (Assert $page) => $page
            ->where('completionBlockers', ['Konten Reels #1 masih Dikerjakan']));
    });

    test('progres konten di campaign tidak menghitung yang dibatalkan', function () {
        $this->collaboration->forceFill(['campaign_id' => Campaign::factory()->create()->id])->save();
        deliverableFor($this->collaboration, DeliverableStatus::Published);
        deliverableFor($this->collaboration, DeliverableStatus::InProgress);
        deliverableFor($this->collaboration, DeliverableStatus::Cancelled);

        $this->actingAs($this->admin)->get("/app/campaign/{$this->collaboration->campaign->ulid}")->assertInertia(fn (Assert $page) => $page
            ->where('summary.deliverables_published', 1)
            ->where('summary.deliverables_total', 2));
    });

    test('detail campaign menampilkan galeri konten tayang dari kerja sama yang tidak dibatalkan', function () {
        $campaign = Campaign::factory()->create();
        $this->collaboration->forceFill(['campaign_id' => $campaign->id])->save();
        $cancelled = Collaboration::factory()->status(CollaborationStatus::Cancelled)->create(['campaign_id' => $campaign->id]);
        deliverableFor($this->collaboration, DeliverableStatus::Published, ['title' => 'Tayang', 'content_url' => 'https://www.instagram.com/reel/abc/']);
        deliverableFor($this->collaboration, DeliverableStatus::Approved, ['title' => 'Belum tayang']);
        deliverableFor($cancelled, DeliverableStatus::Published, ['title' => 'Kerja sama batal', 'content_url' => 'https://www.instagram.com/reel/def/']);

        $this->actingAs($this->admin)->get("/app/campaign/{$campaign->ulid}")->assertInertia(fn (Assert $page) => $page
            ->has('publishedDeliverables', 1)
            ->where('publishedDeliverables.0.title', 'Tayang')
            ->where('publishedDeliverables.0.content_url', 'https://www.instagram.com/reel/abc/'));
    });
});
