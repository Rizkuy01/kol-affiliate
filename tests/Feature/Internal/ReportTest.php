<?php

use App\Domain\Campaign\Models\Campaign;
use App\Domain\Collaboration\Enums\CollaborationStatus;
use App\Domain\Collaboration\Models\Collaboration;
use App\Domain\Content\Enums\DeliverableStatus;
use App\Domain\Content\Models\Deliverable;
use App\Domain\Payment\Models\PaymentRequest;
use App\Domain\Product\Models\ProductAllocation;
use App\Domain\Shipment\Enums\ShipmentStatus;
use App\Domain\Shipment\Models\Shipment;
use App\Domain\Talent\Models\Talent;
use App\Domain\User\Enums\Role;
use Carbon\CarbonImmutable;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;

/*
| Laporan RPT-01..07 (FR-RPT): angka per laporan, filter periode/campaign/PIC,
| dan akses per role (SRS §5.14).
*/

function reportPeriod(): string
{
    return 'dari='.now()->subDays(30)->toDateString().'&sampai='.now()->addDays(30)->toDateString();
}

it('merekap kerja sama per status, campaign, dan PIC dalam periode', function () {
    $campaign = Campaign::factory()->create();
    $pic = userWithRole(Role::Admin);
    $today = now()->toDateString();
    Collaboration::factory()->status(CollaborationStatus::InProgress)->create(['campaign_id' => $campaign->id, 'pic_user_id' => $pic->id, 'agreement_date' => $today]);
    Collaboration::factory()->status(CollaborationStatus::Completed)->create(['campaign_id' => $campaign->id, 'pic_user_id' => $pic->id, 'agreement_date' => $today]);
    Collaboration::factory()->status(CollaborationStatus::Cancelled)->create(['agreement_date' => $today]);
    // Di luar periode: tidak dihitung.
    Collaboration::factory()->status(CollaborationStatus::Completed)->create(['agreement_date' => now()->subYear()->toDateString()]);

    $this->actingAs(userWithRole(Role::Admin))
        ->get('/app/laporan/kerja-sama?'.reportPeriod())
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('internal/laporan/kerja-sama')
            ->where('report.title', 'Rekap kerja sama')
            ->where('stats.total', 3)
            ->where('stats.open', 1)
            ->where('stats.completed', 1)
            ->where('stats.cancelled', 1)
            ->where('byCampaign', fn ($rows) => collect($rows)->firstWhere('key', $campaign->ulid)['total'] === 2
                && collect($rows)->firstWhere('key', 'tanpa')['total'] === 1)
            ->where('byPic', fn ($rows) => collect($rows)->firstWhere('key', (string) $pic->id)['completed'] === 1)
            ->where('series', fn ($buckets) => collect($buckets)->sum('value') === 3)
        );

    $this->actingAs(userWithRole(Role::Management))
        ->get('/app/laporan/kerja-sama?'.reportPeriod()."&campaign={$campaign->id}&pic={$pic->id}")
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('stats.total', 2)
            ->where('statuses', fn ($rows) => str_contains(collect($rows)->firstWhere('value', 'completed')['href'], "campaign={$campaign->id}")));
});

it('merekap produk barter tanpa kerja sama yang dibatalkan', function () {
    $collaboration = Collaboration::factory()->status(CollaborationStatus::InProgress)->create(['agreement_date' => now()->toDateString()]);
    $allocation = ProductAllocation::factory()->for($collaboration)->create(['quantity' => 3, 'unit_value' => 100_000]);
    $cancelled = Collaboration::factory()->status(CollaborationStatus::Cancelled)->create(['agreement_date' => now()->toDateString()]);
    ProductAllocation::factory()->for($cancelled)->create(['quantity' => 9, 'unit_value' => 100_000]);

    $shipment = Shipment::factory()->for($collaboration)->status(ShipmentStatus::Delivered)->create();
    $shipment->items()->create(['product_allocation_id' => $allocation->id, 'quantity' => 2]);

    $this->actingAs(userWithRole(Role::Finance))
        ->get('/app/laporan/produk-barter?'.reportPeriod())
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('internal/laporan/produk-barter')
            ->where('stats.quantity', 3)
            ->where('stats.total_value', 300_000)
            ->where('stats.delivered', 2)
            ->where('stats.delivered_value', 200_000)
            ->where('byProduct.count', 1)
            ->where('byProduct.rows.0.quantity', 3)
            ->where('byTalent.rows.0.total_value', 300_000)
        );
});

it('menghitung rata-rata lama kirim dan daftar pengiriman bermasalah', function () {
    $collaboration = Collaboration::factory()->status(CollaborationStatus::InProgress)->create();
    Shipment::factory()->for($collaboration)->status(ShipmentStatus::Delivered)->create([
        'shipped_at' => now()->subDays(4)->toDateString(), 'received_at' => now()->subDay()->toDateString(),
    ]);
    Shipment::factory()->for($collaboration)->status(ShipmentStatus::Delivered)->create([
        'shipped_at' => now()->subDays(3)->toDateString(), 'received_at' => now()->subDays(1)->toDateString(),
    ]);
    Shipment::factory()->for($collaboration)->status(ShipmentStatus::InTransit)->unchangedFor(Shipment::stuckAfterDays() + 1)->create();
    Shipment::factory()->for($collaboration)->status(ShipmentStatus::Failed)->create();

    $this->actingAs(userWithRole(Role::Admin))
        ->get('/app/laporan/pengiriman?'.reportPeriod())
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('internal/laporan/pengiriman')
            ->where('stats.total', 4)
            ->where('stats.delivered', 2)
            ->where('stats.avg_days', 2.5)
            ->where('stats.problem', 2)
            ->where('problems.count', 2)
            ->where('byCourier.0.avg_days', 2.5)
        );
});

it('menghitung persentase konten tayang tepat waktu dan daftar terlambat', function () {
    $today = Deliverable::today();
    Deliverable::factory()->status(DeliverableStatus::Published)->create(['deadline' => $today->subDays(2), 'published_at' => $today->subDays(3)]);
    Deliverable::factory()->status(DeliverableStatus::Published)->create(['deadline' => $today->subDays(2), 'published_at' => $today->subDays(2)]);
    Deliverable::factory()->status(DeliverableStatus::Published)->create(['deadline' => $today->subDays(5), 'published_at' => $today->subDays(1)]);
    Deliverable::factory()->deadlineIn(-3)->create();
    Deliverable::factory()->deadlineIn(5)->create();

    $this->actingAs(userWithRole(Role::Admin))
        ->get('/app/laporan/konten?'.reportPeriod())
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('internal/laporan/konten')
            ->where('stats.total', 5)
            ->where('stats.published', 3)
            ->where('stats.on_time', 2)
            ->where('stats.late_published', 1)
            ->where('stats.overdue', 1)
            ->where('stats.on_time_rate', 0.6667)
            ->where('late.count', 2)
            ->where('late.rows', fn ($rows) => collect($rows)->pluck('days_late')->sort()->values()->all() === [3, 4])
        );
});

it('merekap pengajuan, pembayaran, sisa, dan termin lewat jatuh tempo', function () {
    PaymentRequest::factory()->terms([1_000_000, 500_000], paid: 1)->create();
    $overdue = PaymentRequest::factory()->terms([2_000_000])->create();
    $overdue->terms()->update(['due_date' => PaymentRequest::today()->subDays(3)->toDateString()]);
    PaymentRequest::factory()->cancelled()->create(['total_amount' => 9_000_000]);

    $this->actingAs(userWithRole(Role::Finance))
        ->get('/app/laporan/pembayaran?'.reportPeriod())
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('internal/laporan/pembayaran')
            ->where('stats.count', 3)
            ->where('stats.submitted_amount', 3_500_000)
            ->where('stats.paid_amount', 1_000_000)
            ->where('stats.outstanding_amount', 2_500_000)
            ->where('stats.overdue_amount', 2_000_000)
            ->where('stats.overdue_terms', 1)
            ->where('overdue.rows.0.days_overdue', 3)
            ->where('byType.0.amount', 3_500_000)
        );
});

it('meringkas campaign yang berjalan dalam periode', function () {
    $campaign = Campaign::factory()->create(['start_date' => now()->subDays(5), 'end_date' => now()->addDays(5)]);
    Campaign::factory()->create(['start_date' => now()->subYears(2), 'end_date' => now()->subYears(2)->addMonth()]);
    $collaboration = Collaboration::factory()->status(CollaborationStatus::InProgress)->create(['campaign_id' => $campaign->id]);
    Collaboration::factory()->status(CollaborationStatus::Cancelled)->create(['campaign_id' => $campaign->id]);
    ProductAllocation::factory()->for($collaboration)->create(['quantity' => 2, 'unit_value' => 50_000]);
    Deliverable::factory()->for($collaboration)->status(DeliverableStatus::Published)->create();
    Deliverable::factory()->for($collaboration)->create();
    PaymentRequest::factory()->terms([400_000, 600_000], paid: 1)->create(['collaboration_id' => $collaboration->id]);

    $this->actingAs(userWithRole(Role::Management))
        ->get('/app/laporan/campaign?'.reportPeriod())
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('internal/laporan/campaign')
            ->where('stats.campaigns', 1)
            ->where('rows.0.ulid', $campaign->ulid)
            ->where('rows.0.collaborations', 1)
            ->where('rows.0.barter_value', 100_000)
            ->where('rows.0.payment_amount', 1_000_000)
            ->where('rows.0.paid_amount', 400_000)
            ->where('rows.0.progress', 0.5)
        );
});

it('menampilkan aktivasi portal talent per status', function () {
    Talent::factory()->count(2)->create();
    $invited = Talent::factory()->create();
    $invited->invitations()->create(['email' => 'a@contoh.test', 'token_hash' => Str::random(64), 'expires_at' => now()->addDays(3)]);
    $expired = Talent::factory()->create();
    $expired->invitations()->create(['email' => 'b@contoh.test', 'token_hash' => Str::random(64), 'expires_at' => now()->subDay()]);
    userWithRole(Role::Talent);

    $this->actingAs(userWithRole(Role::Admin))
        ->get('/app/laporan/portal-talent')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('internal/laporan/portal-talent')
            ->where('filters', null)
            ->where('stats.total', 5)
            ->where('stats.invited', 3)
            ->where('stats.activated', 1)
            ->where('statuses', fn ($rows) => collect($rows)->pluck('count', 'value')->all() === [
                'not_invited' => 2, 'invited' => 1, 'expired' => 1, 'active' => 1, 'inactive' => 0,
            ])
            ->where('rows.total', 5)
        );

    $this->actingAs(userWithRole(Role::Admin))
        ->get('/app/laporan/portal-talent?status=expired')
        ->assertInertia(fn (Assert $page) => $page
            ->where('rows.total', 1)
            ->where('rows.data.0.ulid', $expired->ulid));
});

it('membatasi laporan sesuai role', function (Role $role, string $url, int $status) {
    $this->actingAs(userWithRole($role))->get($url)->assertStatus($status);
})->with([
    'Finance tidak melihat ringkasan campaign' => [Role::Finance, '/app/laporan/campaign', 403],
    'Finance tidak export rekap kerja sama' => [Role::Finance, '/app/laporan/kerja-sama/export', 403],
    'Management tidak export aktivasi portal' => [Role::Management, '/app/laporan/portal-talent/export', 403],
    'Talent tidak melihat laporan' => [Role::Talent, '/app/laporan/pembayaran', 403],
]);

it('memakai periode bawaan bulan berjalan', function () {
    $this->actingAs(userWithRole(Role::Admin))
        ->get('/app/laporan/konten')
        ->assertInertia(fn (Assert $page) => $page
            ->where('filters.dari', CarbonImmutable::now()->startOfMonth()->toDateString())
            ->where('filters.sampai', CarbonImmutable::now()->endOfMonth()->toDateString())
            ->has('filterOptions.campaigns'));
});
