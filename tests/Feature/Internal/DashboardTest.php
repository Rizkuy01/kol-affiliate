<?php

use App\Domain\Campaign\Models\Campaign;
use App\Domain\Collaboration\Enums\CollaborationStatus;
use App\Domain\Collaboration\Models\Collaboration;
use App\Domain\Content\Enums\DeliverableStatus;
use App\Domain\Content\Models\Deliverable;
use App\Domain\Shipment\Enums\ShipmentStatus;
use App\Domain\Shipment\Models\Shipment;
use App\Domain\Talent\Enums\TalentStatus;
use App\Domain\Talent\Models\Talent;
use App\Domain\User\Enums\Role;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;

it('menampilkan ringkasan talent per status untuk role non-admin', function () {
    Talent::factory()->count(3)->create(['status' => TalentStatus::Active]);
    Talent::factory()->count(2)->create(['status' => TalentStatus::Prospect]);
    Talent::factory()->create(['status' => TalentStatus::Inactive]);

    // userWithRole(Role::Talent) membuat satu talent aktif yang terhubung ke portal.
    userWithRole(Role::Talent);

    $this->actingAs(userWithRole(Role::Management))
        ->get('/app')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('internal/dashboard')
            ->where('talentStats.total', 7)
            ->where('talentStats.prospect', 2)
            ->where('talentStats.portal', 1)
            ->where('admin', null)
        );
});

it('menampilkan dashboard admin dengan periode bawaan bulan berjalan', function () {
    $collaboration = Collaboration::factory()->status(CollaborationStatus::InProgress)->create();
    Shipment::factory()->for($collaboration)->status(ShipmentStatus::InTransit)->create();
    Shipment::factory()->for($collaboration)->status(ShipmentStatus::Failed)->create();
    Shipment::factory()->for($collaboration)->status(ShipmentStatus::Delivered)->create();
    Deliverable::factory()->for($collaboration)->deadlineIn(-2)->create();
    Deliverable::factory()->for($collaboration)->deadlineIn(2)->create();
    Deliverable::factory()->for($collaboration)->status(DeliverableStatus::Published)->create(['deadline' => Deliverable::today()]);

    $this->actingAs(userWithRole(Role::Admin))
        ->get('/app')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('internal/dashboard')
            ->where('talentStats', null)
            ->where('filters.dari', now()->startOfMonth()->toDateString())
            ->where('filters.sampai', now()->endOfMonth()->toDateString())
            ->where('admin.stats.active_collaborations', 1)
            ->where('admin.stats.shipments_open', 1)
            ->where('admin.stats.deliverables_open', 2)
            ->where('admin.actions', fn ($actions) => collect($actions)->pluck('count', 'key')->only(['shipment_problem', 'overdue', 'due_soon', 'received_not_published'])->all()
                === ['shipment_problem' => 1, 'received_not_published' => 2, 'overdue' => 1, 'due_soon' => 1])
            ->where('admin.distributions.shipments', fn ($rows) => collect($rows)->firstWhere('value', 'delivered')['count'] === 1)
            ->has('filterOptions.campaigns')
            ->has('filterOptions.pics')
        );
});

it('menyaring angka dengan campaign dan PIC serta meneruskannya ke tautan', function () {
    $campaign = Campaign::factory()->create();
    $pic = userWithRole(Role::Admin);
    $mine = Collaboration::factory()->status(CollaborationStatus::Agreed)->create(['campaign_id' => $campaign->id, 'pic_user_id' => $pic->id]);
    Collaboration::factory()->status(CollaborationStatus::Agreed)->create();
    Deliverable::factory()->for($mine)->deadlineIn(-1)->create();
    Deliverable::factory()->deadlineIn(-1)->create();

    $this->actingAs($pic)
        ->get("/app?campaign={$campaign->id}&pic={$pic->id}")
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('admin.stats.active_collaborations', 1)
            ->where('admin.actions', function ($actions) use ($campaign, $pic) {
                $overdue = collect($actions)->firstWhere('key', 'overdue');

                return $overdue['count'] === 1
                    && str_contains($overdue['href'], "campaign={$campaign->id}")
                    && str_contains($overdue['href'], "pic={$pic->id}");
            })
        );
});

it('menghitung hasil periode per minggu dan persentase tepat waktu', function () {
    $collaboration = Collaboration::factory()->status(CollaborationStatus::InProgress)->create();
    Deliverable::factory()->for($collaboration)->status(DeliverableStatus::Published)->create(['published_at' => '2026-03-03', 'deadline' => '2026-03-05']);
    Deliverable::factory()->for($collaboration)->status(DeliverableStatus::Published)->create(['published_at' => '2026-03-20', 'deadline' => '2026-03-10']);
    Deliverable::factory()->for($collaboration)->status(DeliverableStatus::Published)->create(['published_at' => '2026-05-01', 'deadline' => '2026-05-10']);
    Shipment::factory()->for($collaboration)->status(ShipmentStatus::Delivered)->create(['received_at' => '2026-03-02']);

    $this->actingAs(userWithRole(Role::Admin))
        ->get('/app?dari=2026-03-01&sampai=2026-03-31')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('admin.period.published', 2)
            ->where('admin.period.delivered', 1)
            ->where('admin.period.on_time', 1)
            ->where('admin.period.on_time_rate', 50)
            ->where('admin.period.grouping', 'week')
            ->where('admin.period.series.0.start', '2026-03-01')
            ->where('admin.period.series.0.end', '2026-03-01')
            ->where('admin.period.series.1.delivered', 1)
            ->where('admin.period.series.1.published', 1)
        );

    $this->actingAs(userWithRole(Role::Admin))
        ->get('/app?dari=2026-01-01&sampai=2026-06-30')
        ->assertInertia(fn (Assert $page) => $page
            ->where('admin.period.grouping', 'month')
            ->has('admin.period.series', 6)
            ->where('admin.period.series.2.published', 2)
        );
});

it('menolak rentang tanggal terbalik', function () {
    $this->actingAs(userWithRole(Role::Admin))
        ->get('/app?dari=2026-03-10&sampai=2026-03-01')
        ->assertSessionHasErrors('sampai');
});

it('menampilkan kondisi sistem untuk Superadmin tanpa data operasional', function () {
    userWithRole(Role::Admin);
    userWithRole(Role::Finance, ['is_active' => false]);
    DB::table('failed_jobs')->insert([
        'uuid' => (string) Str::uuid(),
        'connection' => 'database',
        'queue' => 'default',
        'payload' => json_encode(['displayName' => 'App\\Notifications\\Contoh']),
        'exception' => "RuntimeException: SMTP tidak dapat dihubungi\n#0 trace",
        'failed_at' => now(),
    ]);
    $this->post('/login', ['email' => 'tidak.ada@kol.test', 'password' => 'salah']);

    $this->actingAs(userWithRole(Role::Superadmin))
        ->get('/app')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('admin', null)
            ->where('talentStats', null)
            ->where('system.users.internal_active', 2)
            ->where('system.users.internal_inactive', 1)
            ->where('system.users.roles', fn ($roles) => collect($roles)->firstWhere('value', 'finance')['inactive'] === 1)
            ->where('system.queue.failed_total', 1)
            ->where('system.queue.failed_recent.0.job', 'Contoh')
            ->where('system.queue.failed_recent.0.error', 'RuntimeException: SMTP tidak dapat dihubungi')
            ->where('system.backup.configured', false)
            ->where('system.logins.failed', 1)
            ->where('system.logins.recent_failed.0.email', 'tidak.ada@kol.test')
            ->has('system.logins.series', 14)
        );
});

it('dashboard sistem tidak diberikan ke role lain', function () {
    $this->actingAs(userWithRole(Role::Admin))->get('/app')->assertInertia(fn (Assert $page) => $page->where('system', null));
    $this->actingAs(userWithRole(Role::Management))->get('/app')->assertInertia(fn (Assert $page) => $page->where('system', null));
});
