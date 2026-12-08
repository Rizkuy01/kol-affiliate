<?php

use App\Domain\Campaign\Enums\CampaignStatus;
use App\Domain\Campaign\Models\Campaign;
use App\Domain\Shared\Support\ReferenceNumber;
use App\Domain\User\Enums\Role;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Activitylog\Models\Activity;

beforeEach(function () {
    $this->admin = userWithRole(Role::Admin);
});

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function campaignPayload(array $overrides = []): array
{
    return array_merge([
        'name' => 'Launching Serum',
        'description' => 'Review produk baru.',
        'objective' => 'Awareness produk.',
        'start_date' => '2026-12-01',
        'end_date' => '2026-12-31',
        'pic_user_id' => test()->admin->id,
    ], $overrides);
}

describe('akses (SRS Lampiran A)', function () {
    test('semua role internal dapat melihat daftar dan detail', function (Role $role) {
        $campaign = Campaign::factory()->create();

        $this->actingAs(userWithRole($role))->get('/app/campaign')->assertOk();
        $this->actingAs(userWithRole($role))->get("/app/campaign/{$campaign->ulid}")->assertOk();
    })->with([Role::Superadmin, Role::Admin, Role::Finance, Role::Management]);

    test('talent tidak dapat membuka area campaign', function () {
        $this->actingAs(userWithRole(Role::Talent))->get('/app/campaign')->assertForbidden();
    });

    test('hanya Admin yang dapat membuat dan mengubah campaign', function (Role $role) {
        $user = userWithRole($role);
        $campaign = Campaign::factory()->create();

        $this->actingAs($user)->get('/app/campaign/create')->assertForbidden();
        $this->actingAs($user)->post('/app/campaign', campaignPayload())->assertForbidden();
        $this->actingAs($user)->put("/app/campaign/{$campaign->ulid}", campaignPayload())->assertForbidden();
        $this->actingAs($user)->patch("/app/campaign/{$campaign->ulid}/status", ['status' => 'active'])->assertForbidden();
    })->with([Role::Superadmin, Role::Finance, Role::Management]);
});

describe('membuat dan mengubah (FR-CMP-01)', function () {
    test('campaign baru berstatus Draft dengan kode berurutan per tahun', function () {
        $this->travelTo(now()->setDate(2026, 12, 8));

        $this->actingAs($this->admin)->post('/app/campaign', campaignPayload())->assertRedirect();
        $this->actingAs($this->admin)->post('/app/campaign', campaignPayload(['name' => 'Kedua']))->assertRedirect();

        $campaigns = Campaign::query()->orderBy('id')->get();

        expect($campaigns->pluck('code')->all())->toBe(['CMP-2026-001', 'CMP-2026-002'])
            ->and($campaigns->first()->status)->toBe(CampaignStatus::Draft)
            ->and($campaigns->first()->pic_user_id)->toBe($this->admin->id);
    });

    test('nomor kode dimulai ulang setiap tahun', function () {
        expect(ReferenceNumber::next('CMP', 3, 2026))->toBe('CMP-2026-001')
            ->and(ReferenceNumber::next('CMP', 3, 2026))->toBe('CMP-2026-002')
            ->and(ReferenceNumber::next('CMP', 3, 2027))->toBe('CMP-2027-001')
            ->and(ReferenceNumber::next('COL', 5, 2026))->toBe('COL-2026-00001');
    });

    test('tanggal selesai tidak boleh sebelum tanggal mulai', function () {
        $this->actingAs($this->admin)
            ->post('/app/campaign', campaignPayload(['start_date' => '2026-12-10', 'end_date' => '2026-12-09']))
            ->assertSessionHasErrors(['end_date' => 'Tanggal selesai tidak boleh sebelum tanggal mulai.']);

        expect(Campaign::count())->toBe(0);
    });

    test('PIC harus pengguna internal yang aktif', function () {
        $inactive = userWithRole(Role::Admin, ['is_active' => false]);
        $talent = userWithRole(Role::Talent);

        $this->actingAs($this->admin)->post('/app/campaign', campaignPayload(['pic_user_id' => $inactive->id]))->assertSessionHasErrors('pic_user_id');
        $this->actingAs($this->admin)->post('/app/campaign', campaignPayload(['pic_user_id' => $talent->id]))->assertSessionHasErrors('pic_user_id');
    });

    test('PIC lama yang sudah nonaktif tetap boleh dipertahankan saat mengubah', function () {
        $pic = userWithRole(Role::Admin);
        $campaign = Campaign::factory()->create(['pic_user_id' => $pic->id]);
        $pic->update(['is_active' => false]);

        $this->actingAs($this->admin)
            ->put("/app/campaign/{$campaign->ulid}", campaignPayload(['name' => 'Nama baru', 'pic_user_id' => $pic->id]))
            ->assertSessionHasNoErrors();

        expect($campaign->fresh()->name)->toBe('Nama baru');
    });

    test('pembuatan dan perubahan tercatat di Riwayat', function () {
        $this->actingAs($this->admin)->post('/app/campaign', campaignPayload());
        $campaign = Campaign::firstOrFail();

        $this->actingAs($this->admin)->put("/app/campaign/{$campaign->ulid}", campaignPayload(['name' => 'Nama baru']));

        $logs = Activity::query()->whereMorphedTo('subject', $campaign)->orderBy('id')->get();

        expect($logs->pluck('event')->all())->toBe(['created', 'updated'])
            ->and($logs->last()->description)->toBe('Campaign diubah');
    });
});

describe('status (FR-CMP-02)', function () {
    test('transisi yang diizinkan', function (CampaignStatus $from, CampaignStatus $to) {
        $campaign = Campaign::factory()->status($from)->create();

        $this->actingAs($this->admin)
            ->patch("/app/campaign/{$campaign->ulid}/status", ['status' => $to->value])
            ->assertSessionHasNoErrors();

        expect($campaign->fresh()->status)->toBe($to);
    })->with([
        [CampaignStatus::Draft, CampaignStatus::Active],
        [CampaignStatus::Draft, CampaignStatus::Cancelled],
        [CampaignStatus::Active, CampaignStatus::Completed],
        [CampaignStatus::Active, CampaignStatus::Cancelled],
    ]);

    test('transisi yang tidak diizinkan ditolak', function () {
        $campaign = Campaign::factory()->status(CampaignStatus::Draft)->create();

        $this->actingAs($this->admin)
            ->patch("/app/campaign/{$campaign->ulid}/status", ['status' => 'completed'])
            ->assertSessionHasErrors('status');

        expect($campaign->fresh()->status)->toBe(CampaignStatus::Draft);
    });

    test('campaign selesai atau dibatalkan tidak dapat diubah lagi', function (CampaignStatus $final) {
        $campaign = Campaign::factory()->status($final)->create();

        $this->actingAs($this->admin)->get("/app/campaign/{$campaign->ulid}/edit")->assertForbidden();
        $this->actingAs($this->admin)->put("/app/campaign/{$campaign->ulid}", campaignPayload())->assertForbidden();
        $this->actingAs($this->admin)->patch("/app/campaign/{$campaign->ulid}/status", ['status' => 'active'])->assertForbidden();
    })->with([CampaignStatus::Completed, CampaignStatus::Cancelled]);
});

describe('hapus', function () {
    test('hanya campaign Draft atau Dibatalkan yang dapat dihapus (soft delete)', function (CampaignStatus $status, bool $allowed) {
        $campaign = Campaign::factory()->status($status)->create();

        $response = $this->actingAs($this->admin)->delete("/app/campaign/{$campaign->ulid}");

        if ($allowed) {
            $response->assertRedirect('/app/campaign');
            expect(Campaign::count())->toBe(0)->and(Campaign::withTrashed()->count())->toBe(1);
        } else {
            $response->assertForbidden();
            expect(Campaign::count())->toBe(1);
        }
    })->with([
        'draft' => [CampaignStatus::Draft, true],
        'dibatalkan' => [CampaignStatus::Cancelled, true],
        'berjalan' => [CampaignStatus::Active, false],
        'selesai' => [CampaignStatus::Completed, false],
    ]);
});

describe('daftar', function () {
    test('pencarian global, filter status dan PIC, serta ringkasan', function () {
        $pic = userWithRole(Role::Admin, ['name' => 'Rina Marketing']);
        Campaign::factory()->status(CampaignStatus::Active)->create(['name' => 'Harbolnas', 'pic_user_id' => $pic->id]);
        Campaign::factory()->count(2)->status(CampaignStatus::Draft)->create();

        $this->actingAs($this->admin)->get('/app/campaign?cari=rina')
            ->assertInertia(fn (Assert $page) => $page
                ->component('internal/campaign/index')
                ->where('campaigns.total', 1)
                ->where('campaigns.data.0.name', 'Harbolnas')
                ->where('summary.total', 3)
                ->where('summary.active', 1)
                ->where('summary.draft', 2)
            );

        $this->actingAs($this->admin)->get('/app/campaign?cari=berjalan')
            ->assertInertia(fn (Assert $page) => $page->where('campaigns.total', 1));

        $this->actingAs($this->admin)->get("/app/campaign?status=draft&pic={$pic->id}")
            ->assertInertia(fn (Assert $page) => $page->where('campaigns.total', 0));
    });

    test('detail menampilkan tombol sesuai hak akses', function () {
        $campaign = Campaign::factory()->status(CampaignStatus::Active)->create();

        $this->actingAs($this->admin)->get("/app/campaign/{$campaign->ulid}")
            ->assertInertia(fn (Assert $page) => $page
                ->component('internal/campaign/show')
                ->where('can', ['createCollaboration' => true, 'update' => true, 'changeStatus' => true, 'delete' => false])
                ->where('campaign.next_statuses.0.value', 'completed')
            );

        $this->actingAs(userWithRole(Role::Finance))->get("/app/campaign/{$campaign->ulid}")
            ->assertInertia(fn (Assert $page) => $page->where('can', ['createCollaboration' => false, 'update' => false, 'changeStatus' => false, 'delete' => false]));
    });
});
