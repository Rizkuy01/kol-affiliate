<?php

use App\Domain\Campaign\Enums\CampaignStatus;
use App\Domain\Campaign\Models\Campaign;
use App\Domain\Collaboration\Enums\CollaborationStatus;
use App\Domain\Collaboration\Enums\CollaborationType;
use App\Domain\Collaboration\Models\Collaboration;
use App\Domain\Collaboration\Support\CompletionBlockers;
use App\Domain\Talent\Models\Talent;
use App\Domain\User\Enums\Role;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Activitylog\Models\Activity;

beforeEach(function () {
    $this->admin = userWithRole(Role::Admin);
    $this->talent = Talent::factory()->create(['name' => 'Rina Kartika', 'is_kol' => true, 'is_affiliate' => false]);
});

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function collaborationPayload(array $overrides = []): array
{
    return array_merge([
        'talent_id' => test()->talent->id,
        'campaign_id' => null,
        'type' => 'kol',
        'agreement_date' => '2026-12-05',
        'pic_user_id' => test()->admin->id,
        'internal_notes' => 'Fee sudah dinegosiasikan.',
        'notes_for_talent' => 'Unggah konten sebelum 20 Desember.',
    ], $overrides);
}

describe('akses (SRS Lampiran A)', function () {
    test('Superadmin, Admin, dan Management dapat melihat daftar dan detail', function (Role $role) {
        $collaboration = Collaboration::factory()->create();

        $this->actingAs(userWithRole($role))->get('/app/collaboration')->assertOk();
        $this->actingAs(userWithRole($role))->get("/app/collaboration/{$collaboration->ulid}")->assertOk();
    })->with([Role::Superadmin, Role::Admin, Role::Management]);

    test('Finance hanya melihat kerja sama dengan pengajuan pembayaran', function () {
        $collaboration = Collaboration::factory()->create();
        $finance = userWithRole(Role::Finance);

        $this->actingAs($finance)->get('/app/collaboration')->assertOk()->assertInertia(fn (Assert $page) => $page
            ->where('limitedToPayments', true)
            ->has('collaborations.data', 0)
            ->where('summary.total', 0));

        $this->actingAs($finance)->get("/app/collaboration/{$collaboration->ulid}")->assertForbidden();
    });

    test('talent tidak dapat membuka area kerja sama', function () {
        $this->actingAs(userWithRole(Role::Talent))->get('/app/collaboration')->assertForbidden();
    });

    test('hanya Admin dan Superadmin yang dapat membuat dan mengubah kerja sama', function (Role $role) {
        $user = userWithRole($role);
        $collaboration = Collaboration::factory()->create();

        $this->actingAs($user)->get('/app/collaboration/create')->assertForbidden();
        $this->actingAs($user)->post('/app/collaboration', collaborationPayload())->assertForbidden();
        $this->actingAs($user)->put("/app/collaboration/{$collaboration->ulid}", collaborationPayload())->assertForbidden();
        $this->actingAs($user)->patch("/app/collaboration/{$collaboration->ulid}/status", ['status' => 'agreed'])->assertForbidden();
        $this->actingAs($user)->delete("/app/collaboration/{$collaboration->ulid}")->assertForbidden();
    })->with([Role::Finance, Role::Management]);
});

describe('membuat dan mengubah (FR-COL-01, FR-COL-02)', function () {
    test('kerja sama baru berstatus Draft dengan nomor berurutan per tahun', function () {
        $this->travelTo(now()->setDate(2026, 12, 8));

        $this->actingAs($this->admin)->post('/app/collaboration', collaborationPayload())->assertRedirect();
        $this->actingAs($this->admin)->post('/app/collaboration', collaborationPayload(['type' => 'affiliate']))->assertRedirect();

        $collaborations = Collaboration::query()->orderBy('id')->get();

        expect($collaborations->pluck('reference_no')->all())->toBe(['COL-2026-00001', 'COL-2026-00002'])
            ->and($collaborations->first()->status)->toBe(CollaborationStatus::Draft)
            ->and($collaborations->first()->type)->toBe(CollaborationType::Kol)
            ->and($collaborations->first()->talent_id)->toBe($this->talent->id)
            ->and($collaborations->first()->internal_notes)->toBe('Fee sudah dinegosiasikan.');
    });

    test('form create mengisi talent dan campaign dari query string', function () {
        $campaign = Campaign::factory()->create(['status' => CampaignStatus::Active]);

        $this->actingAs($this->admin)
            ->get("/app/collaboration/create?talent={$this->talent->ulid}&campaign={$campaign->ulid}")
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('internal/collaboration/form')
                ->where('initialTalent.id', $this->talent->id)
                ->where('initialCampaignId', $campaign->id)
                ->where('defaultPicId', $this->admin->id));
    });

    test('campaign yang sudah selesai atau dibatalkan tidak dapat dipilih', function (CampaignStatus $status) {
        $campaign = Campaign::factory()->create(['status' => $status]);

        $this->actingAs($this->admin)
            ->post('/app/collaboration', collaborationPayload(['campaign_id' => $campaign->id]))
            ->assertSessionHasErrors('campaign_id');

        expect(Collaboration::count())->toBe(0);
    })->with([CampaignStatus::Completed, CampaignStatus::Cancelled]);

    test('campaign yang sudah selesai tetap boleh dipertahankan saat mengubah', function () {
        $campaign = Campaign::factory()->create(['status' => CampaignStatus::Active]);
        $collaboration = Collaboration::factory()->create(['talent_id' => $this->talent->id, 'campaign_id' => $campaign->id]);
        $campaign->update(['status' => CampaignStatus::Completed]);

        $this->actingAs($this->admin)
            ->put("/app/collaboration/{$collaboration->ulid}", collaborationPayload(['campaign_id' => $campaign->id]))
            ->assertSessionHasNoErrors();
    });

    test('talent yang sudah dihapus dan PIC nonaktif ditolak', function () {
        $this->talent->delete();
        $inactive = userWithRole(Role::Admin, ['is_active' => false]);

        $this->actingAs($this->admin)
            ->post('/app/collaboration', collaborationPayload(['pic_user_id' => $inactive->id]))
            ->assertSessionHasErrors(['talent_id', 'pic_user_id']);
    });

    test('perubahan tercatat di riwayat', function () {
        $collaboration = Collaboration::factory()->create(['talent_id' => $this->talent->id]);

        $this->actingAs($this->admin)
            ->put("/app/collaboration/{$collaboration->ulid}", collaborationPayload(['type' => 'affiliate']))
            ->assertRedirect("/app/collaboration/{$collaboration->ulid}");

        $activity = Activity::query()->where('subject_id', $collaboration->id)->where('event', 'updated')->latest('id')->first();

        expect($activity)->not->toBeNull()
            ->and($activity->causer_id)->toBe($this->admin->id);
    });
});

describe('status (FR-COL-03)', function () {
    test('alur Draft → Disepakati → Berjalan → Selesai', function () {
        $collaboration = Collaboration::factory()->create();

        foreach (['agreed', 'in_progress', 'completed'] as $status) {
            $this->actingAs($this->admin)
                ->patch("/app/collaboration/{$collaboration->ulid}/status", ['status' => $status])
                ->assertSessionHasNoErrors();
        }

        expect($collaboration->fresh()->status)->toBe(CollaborationStatus::Completed);
    });

    test('lompatan status yang tidak sah ditolak', function () {
        $collaboration = Collaboration::factory()->create();

        $this->actingAs($this->admin)
            ->patch("/app/collaboration/{$collaboration->ulid}/status", ['status' => 'completed'])
            ->assertSessionHasErrors('status');

        expect($collaboration->fresh()->status)->toBe(CollaborationStatus::Draft);
    });

    test('kerja sama yang ditunda dilanjutkan ke status sebelumnya', function () {
        $collaboration = Collaboration::factory()->status(CollaborationStatus::InProgress)->create();

        $this->actingAs($this->admin)->patch("/app/collaboration/{$collaboration->ulid}/status", ['status' => 'on_hold']);

        $collaboration->refresh();
        expect($collaboration->status)->toBe(CollaborationStatus::OnHold)
            ->and($collaboration->status_before_hold)->toBe(CollaborationStatus::InProgress)
            ->and(array_map(fn ($s) => $s->value, $collaboration->nextStatuses()))->toBe(['in_progress', 'cancelled']);

        $this->actingAs($this->admin)
            ->patch("/app/collaboration/{$collaboration->ulid}/status", ['status' => 'agreed'])
            ->assertSessionHasErrors('status');

        $this->actingAs($this->admin)->patch("/app/collaboration/{$collaboration->ulid}/status", ['status' => 'in_progress']);

        $collaboration->refresh();
        expect($collaboration->status)->toBe(CollaborationStatus::InProgress)
            ->and($collaboration->status_before_hold)->toBeNull();
    });

    test('kerja sama yang selesai atau dibatalkan terkunci', function (CollaborationStatus $status) {
        $collaboration = Collaboration::factory()->status($status)->create(['talent_id' => $this->talent->id]);

        $this->actingAs($this->admin)->put("/app/collaboration/{$collaboration->ulid}", collaborationPayload())->assertForbidden();
        $this->actingAs($this->admin)->patch("/app/collaboration/{$collaboration->ulid}/status", ['status' => 'draft'])->assertForbidden();
    })->with([CollaborationStatus::Completed, CollaborationStatus::Cancelled]);

    test('menutup dengan kewajiban terbuka wajib disertai catatan pengecualian (FR-COL-07)', function () {
        $this->app->instance(CompletionBlockers::class, new class extends CompletionBlockers
        {
            public function for(Collaboration $collaboration): array
            {
                return ['Deliverable "TikTok Review" masih Draft'];
            }
        });

        $collaboration = Collaboration::factory()->status(CollaborationStatus::InProgress)->create();

        $this->actingAs($this->admin)
            ->get("/app/collaboration/{$collaboration->ulid}")
            ->assertInertia(fn (Assert $page) => $page->where('completionBlockers', ['Deliverable "TikTok Review" masih Draft']));

        $this->actingAs($this->admin)
            ->patch("/app/collaboration/{$collaboration->ulid}/status", ['status' => 'completed'])
            ->assertSessionHasErrors('completion_exception_note');

        $this->actingAs($this->admin)
            ->patch("/app/collaboration/{$collaboration->ulid}/status", [
                'status' => 'completed',
                'completion_exception_note' => 'Talent sakit, konten dibatalkan atas kesepakatan.',
            ])
            ->assertSessionHasNoErrors();

        expect($collaboration->fresh())
            ->status->toBe(CollaborationStatus::Completed)
            ->completion_exception_note->toBe('Talent sakit, konten dibatalkan atas kesepakatan.');
    });

    test('hanya Draft atau Dibatalkan yang dapat dihapus', function () {
        $draft = Collaboration::factory()->create();
        $running = Collaboration::factory()->status(CollaborationStatus::InProgress)->create();

        $this->actingAs($this->admin)->delete("/app/collaboration/{$running->ulid}")->assertForbidden();
        $this->actingAs($this->admin)->delete("/app/collaboration/{$draft->ulid}")->assertRedirect('/app/collaboration');

        expect($draft->fresh()->trashed())->toBeTrue()
            ->and($running->fresh()->trashed())->toBeFalse();
    });
});

describe('dokumen (FR-COL-05)', function () {
    test('Admin dapat mengunggah, mengunduh, dan menghapus dokumen', function () {
        Storage::fake('local');
        $collaboration = Collaboration::factory()->create();

        $this->actingAs($this->admin)
            ->post("/app/collaboration/{$collaboration->ulid}/dokumen", [
                'category' => 'contract',
                'file' => UploadedFile::fake()->create('kontrak.pdf', 120, 'application/pdf'),
            ])
            ->assertSessionHasNoErrors();

        $attachment = $collaboration->attachments()->firstOrFail();
        Storage::disk($attachment->disk)->assertExists($attachment->path);

        $this->actingAs(userWithRole(Role::Management))
            ->get("/app/collaboration/{$collaboration->ulid}/dokumen/{$attachment->ulid}")
            ->assertOk()
            ->assertDownload('kontrak.pdf');

        $this->actingAs($this->admin)
            ->get("/app/collaboration/{$collaboration->ulid}")
            ->assertInertia(fn (Assert $page) => $page
                ->has('documents', 1)
                ->where('documents.0.original_name', 'kontrak.pdf')
                ->where('documents.0.category', 'Kontrak / dokumen kesepakatan'));

        $this->actingAs($this->admin)
            ->delete("/app/collaboration/{$collaboration->ulid}/dokumen/{$attachment->ulid}")
            ->assertRedirect();

        expect($collaboration->attachments()->count())->toBe(0)
            ->and(Activity::query()->where('subject_id', $collaboration->id)->pluck('event')->all())
            ->toContain('document_uploaded', 'document_deleted');
    });

    test('jenis dokumen dan tipe file divalidasi', function () {
        Storage::fake('local');
        $collaboration = Collaboration::factory()->create();

        $this->actingAs($this->admin)
            ->post("/app/collaboration/{$collaboration->ulid}/dokumen", [
                'category' => 'ktp',
                'file' => UploadedFile::fake()->create('script.exe', 10),
            ])
            ->assertSessionHasErrors(['category', 'file']);
    });

    test('Management tidak dapat mengunggah dokumen', function () {
        Storage::fake('local');
        $collaboration = Collaboration::factory()->create();

        $this->actingAs(userWithRole(Role::Management))
            ->post("/app/collaboration/{$collaboration->ulid}/dokumen", [
                'category' => 'other',
                'file' => UploadedFile::fake()->create('brief.pdf', 10, 'application/pdf'),
            ])
            ->assertForbidden();
    });
});

describe('pemilihan talent di form (FR-COL-01)', function () {
    test('pencarian talent mengembalikan JSON', function () {
        Talent::factory()->create(['name' => 'Budi Santoso']);

        $this->actingAs($this->admin)
            ->getJson('/app/talent/cari?q=rina')
            ->assertOk()
            ->assertJsonCount(1)
            ->assertJsonPath('0.name', 'Rina Kartika')
            ->assertJsonPath('0.is_kol', true);
    });

    test('talent baru dapat ditambahkan langsung dari form', function () {
        $this->actingAs($this->admin)
            ->postJson('/app/talent/cepat', ['name' => 'Sari Dewi', 'email' => 'sari@example.com', 'is_affiliate' => true])
            ->assertCreated()
            ->assertJsonPath('name', 'Sari Dewi')
            ->assertJsonPath('is_affiliate', true);

        expect(Talent::query()->where('name', 'Sari Dewi')->exists())->toBeTrue();
    });

    test('tambah cepat wajib memilih tipe dan memperingatkan data ganda', function () {
        $this->talent->update(['email' => 'rina@example.com']);

        $this->actingAs($this->admin)
            ->postJson('/app/talent/cepat', ['name' => 'Tanpa Tipe'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('is_kol');

        $this->actingAs($this->admin)
            ->postJson('/app/talent/cepat', ['name' => 'Rina K', 'email' => 'rina@example.com', 'is_kol' => true])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('duplicate');

        $this->actingAs($this->admin)
            ->postJson('/app/talent/cepat', ['name' => 'Rina K', 'email' => 'rina@example.com', 'is_kol' => true, 'confirm_duplicate' => true])
            ->assertCreated();
    });

    test('tambah cepat hanya untuk yang boleh membuat talent', function () {
        $this->actingAs(userWithRole(Role::Management))
            ->postJson('/app/talent/cepat', ['name' => 'Sari Dewi', 'is_kol' => true])
            ->assertForbidden();
    });
});

describe('daftar dan keterkaitan', function () {
    test('pencarian global dan filter', function () {
        $campaign = Campaign::factory()->create(['name' => 'Launching Serum']);
        Collaboration::factory()->create(['talent_id' => $this->talent->id, 'campaign_id' => $campaign->id]);
        // Nama tetap: nama acak faker (mis. "Marina") dapat ikut cocok dengan pencarian "rina".
        Collaboration::factory()->status(CollaborationStatus::Agreed)->create([
            'type' => CollaborationType::Affiliate,
            'talent_id' => Talent::factory()->create(['name' => 'Budi Santoso'])->id,
            'pic_user_id' => userWithRole(Role::Admin, ['name' => 'Dewi Lestari'])->id,
        ]);

        $count = fn (string $query) => $this->actingAs($this->admin)->get("/app/collaboration?{$query}")
            ->assertOk()
            ->viewData('page')['props']['collaborations']['data'];

        expect($count('cari=rina'))->toHaveCount(1)
            ->and($count('cari=serum'))->toHaveCount(1)
            ->and($count('cari=disepakati'))->toHaveCount(1)
            ->and($count('status=agreed'))->toHaveCount(1)
            ->and($count('jenis=affiliate'))->toHaveCount(1)
            ->and($count('campaign=tanpa'))->toHaveCount(1)
            ->and($count("campaign={$campaign->id}"))->toHaveCount(1);

        $this->actingAs($this->admin)->get('/app/collaboration')->assertInertia(fn (Assert $page) => $page
            ->where('summary.total', 2)
            ->where('summary.open', 1)
            ->where('summary.draft', 1));
    });

    test('detail talent dan campaign menampilkan kerja samanya', function () {
        $campaign = Campaign::factory()->create(['status' => CampaignStatus::Active]);
        Collaboration::factory()->create(['talent_id' => $this->talent->id, 'campaign_id' => $campaign->id]);

        $this->actingAs($this->admin)->get("/app/talent/{$this->talent->ulid}")->assertInertia(fn (Assert $page) => $page
            ->has('collaborations', 1)
            ->where('canCreateCollaboration', true));

        $this->actingAs($this->admin)->get("/app/campaign/{$campaign->ulid}")->assertInertia(fn (Assert $page) => $page
            ->has('collaborations', 1)
            ->where('summary.collaborations', 1)
            ->where('summary.talents', 1)
            ->where('can.createCollaboration', true));
    });
});
