<?php

use App\Domain\Content\Enums\DeliverableStatus;
use App\Domain\Content\Models\Deliverable;
use App\Domain\Setting\Enums\SettingKey;
use App\Domain\Setting\Models\Setting;
use App\Domain\Setting\Settings;
use App\Domain\Shipment\Enums\ShipmentStatus;
use App\Domain\Shipment\Models\Shipment;
use App\Domain\Talent\Actions\SendTalentInvitation;
use App\Domain\Talent\Models\Talent;
use App\Domain\User\Enums\Role;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Activitylog\Models\Activity;
use Spatie\Permission\Models\Role as RoleModel;
use Spatie\Permission\PermissionRegistrar;

/*
| Pengaturan → Sistem (FR-SET-03/04): ambang batas dan job gagal.
*/

beforeEach(function () {
    $this->superadmin = userWithRole(Role::Superadmin);
});

function defaultSettings(array $overrides = []): array
{
    return [
        'deadline_warning_days' => 3,
        'payment_due_warning_days' => 3,
        'shipment_stuck_days' => 3,
        'invitation_expiry_hours' => 72,
        ...$overrides,
    ];
}

function failedJob(string $displayName, string $exception, ?string $failedAt = null): string
{
    $uuid = (string) Str::uuid();

    DB::table('failed_jobs')->insert([
        'uuid' => $uuid,
        'connection' => 'database',
        'queue' => 'default',
        'payload' => json_encode(['uuid' => $uuid, 'displayName' => $displayName, 'data' => []]),
        'exception' => $exception,
        'failed_at' => $failedAt ?? now(),
    ]);

    return $uuid;
}

function setRolePermission(Role $role, string $permission, bool $grant): void
{
    $model = RoleModel::findByName($role->value);
    $grant ? $model->givePermissionTo($permission) : $model->revokePermissionTo($permission);
    app(PermissionRegistrar::class)->forgetCachedPermissions();
}

describe('akses halaman', function () {
    test('Superadmin melihat ambang batas, antrean, dan info server', function () {
        $this->actingAs($this->superadmin)
            ->get('/app/pengaturan/sistem')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('internal/pengaturan/sistem')
                ->has('settings', 4)
                ->where('settings.0.key', 'deadline_warning_days')
                ->where('settings.0.value', 3)
                ->where('settings.1.key', 'payment_due_warning_days')
                ->where('settings.3.value', 72)
                ->where('canManageSettings', true)
                ->where('queue.failed', 0)
                ->has('failedJobs.data', 0)
                ->where('system.environment', 'testing'));
    });

    test('role lain tidak dapat membuka halaman sistem', function (Role $role) {
        $this->actingAs(userWithRole($role))->get('/app/pengaturan/sistem')->assertForbidden();
        $this->actingAs(userWithRole($role))->put('/app/pengaturan/sistem', defaultSettings())->assertForbidden();
    })->with([Role::Admin, Role::Finance, Role::Management]);

    test('pemilik "Pantau sistem" saja melihat antrean tetapi tidak dapat mengubah ambang batas', function () {
        setRolePermission(Role::Admin, 'system.jobs.view', true);
        $admin = userWithRole(Role::Admin);

        $this->actingAs($admin)
            ->get('/app/pengaturan/sistem')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->where('canManageSettings', false)->has('queue')->has('failedJobs'));

        $this->actingAs($admin)
            ->put('/app/pengaturan/sistem', defaultSettings(['shipment_stuck_days' => 5]))
            ->assertForbidden();

        expect(Setting::count())->toBe(0);
    });

    test('tanpa "Pantau sistem" bagian antrean tidak dikirim', function () {
        setRolePermission(Role::Superadmin, 'system.jobs.view', false);
        failedJob('App\\Jobs\\Contoh', 'RuntimeException: rahasia');

        $this->actingAs($this->superadmin)
            ->get('/app/pengaturan/sistem')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('queue', null)
                ->where('failedJobs', null)
                ->where('system', null)
                ->where('canManageSettings', true));
    });
});

describe('ambang batas (FR-SET-03)', function () {
    test('menyimpan hanya nilai yang berubah dan mencatat nilai lama serta baru', function () {
        $this->actingAs($this->superadmin)
            ->put('/app/pengaturan/sistem', defaultSettings(['shipment_stuck_days' => 5]))
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success', 'Ambang batas disimpan.');

        expect(Setting::count())->toBe(1)
            ->and(Setting::sole()->only(['key', 'value', 'updated_by']))->toBe(['key' => 'shipment_stuck_days', 'value' => '5', 'updated_by' => $this->superadmin->id])
            ->and(Settings::int(SettingKey::ShipmentStuckDays))->toBe(5);

        $activity = Activity::query()->where('subject_type', (new Setting)->getMorphClass())->sole();
        expect($activity->description)->toBe('Batas pengiriman macet diubah')
            ->and($activity->causer_id)->toBe($this->superadmin->id)
            ->and($activity->properties['attributes'])->toBe(['Batas pengiriman macet' => '5 hari'])
            ->and($activity->properties['old'])->toBe(['Batas pengiriman macet' => '3 hari']);

        $this->actingAs($this->superadmin)
            ->get('/app/pengaturan/sistem')
            ->assertInertia(fn (Assert $page) => $page
                ->where('settings.2.value', 5)
                ->has('activities', 1)
                ->where('activities.0.description', 'Batas pengiriman macet diubah')
                ->where('activities.0.changes.0.old', '3 hari')
                ->where('activities.0.changes.0.new', '5 hari'));
    });

    test('menyimpan tanpa perubahan tidak mencatat apa pun', function () {
        $this->actingAs($this->superadmin)
            ->put('/app/pengaturan/sistem', defaultSettings())
            ->assertSessionHas('success', 'Tidak ada perubahan ambang batas.');

        expect(Setting::count())->toBe(0)
            ->and(Activity::query()->where('subject_type', (new Setting)->getMorphClass())->count())->toBe(0);
    });

    test('nilai di luar rentang ditolak dan tidak ada yang tersimpan', function (array $input, string $field) {
        $this->actingAs($this->superadmin)
            ->put('/app/pengaturan/sistem', defaultSettings(['deadline_warning_days' => 5, ...$input]))
            ->assertSessionHasErrors($field);

        expect(Setting::count())->toBe(0);
    })->with([
        'nol hari' => [['shipment_stuck_days' => 0], 'shipment_stuck_days'],
        'lebih dari 30 hari' => [['deadline_warning_days' => 31], 'deadline_warning_days'],
        'lebih dari 7 hari undangan' => [['invitation_expiry_hours' => 169], 'invitation_expiry_hours'],
        'bukan angka' => [['invitation_expiry_hours' => 'abc'], 'invitation_expiry_hours'],
        'pecahan' => [['shipment_stuck_days' => 2.5], 'shipment_stuck_days'],
        'kosong' => [['shipment_stuck_days' => ''], 'shipment_stuck_days'],
    ]);

    test('batas mendekati deadline mengikuti pengaturan', function () {
        $deliverable = Deliverable::factory()->status(DeliverableStatus::NotStarted)->create(['deadline' => Deliverable::today()->addDays(5)]);
        expect($deliverable->isDueSoon())->toBeFalse();

        $this->actingAs($this->superadmin)->put('/app/pengaturan/sistem', defaultSettings(['deadline_warning_days' => 5]));

        expect($deliverable->fresh()->isDueSoon())->toBeTrue()
            ->and(Deliverable::query()->dueSoon()->pluck('id')->all())->toBe([$deliverable->id]);
    });

    test('batas pengiriman macet mengikuti pengaturan', function () {
        $shipment = Shipment::factory()->status(ShipmentStatus::InTransit)->unchangedFor(4)->create();
        expect($shipment->isStuck())->toBeTrue();

        $this->actingAs($this->superadmin)->put('/app/pengaturan/sistem', defaultSettings(['shipment_stuck_days' => 7]));

        expect($shipment->fresh()->isStuck())->toBeFalse()
            ->and(Shipment::query()->stuck()->count())->toBe(0);
    });

    test('masa berlaku undangan baru mengikuti pengaturan', function () {
        Notification::fake();
        $this->actingAs($this->superadmin)->put('/app/pengaturan/sistem', defaultSettings(['invitation_expiry_hours' => 24]));

        $talent = Talent::factory()->create(['email' => 'nadia@contoh.id']);
        $invitation = app(SendTalentInvitation::class)->handle($talent, userWithRole(Role::Admin));

        expect((int) round(now()->diffInHours($invitation->expires_at)))->toBe(24);
    });
});

describe('job gagal (FR-SET-04)', function () {
    test('daftar job gagal menampilkan nama job dan baris pertama error, terbaru di atas', function () {
        failedJob('App\\Domain\\Notification\\Notifications\\ShipmentStuck', "Swift_TransportException: Koneksi SMTP ditolak\n#0 /var/www/vendor/a.php(12)", now()->subDay()->toDateTimeString());
        failedJob('App\\Mail\\Undangan', 'RuntimeException: Timeout', now()->toDateTimeString());
        failedJob('App\\Mail\\Lama', 'RuntimeException: Lama', now()->subDays(10)->toDateTimeString());

        $this->actingAs($this->superadmin)
            ->get('/app/pengaturan/sistem')
            ->assertInertia(fn (Assert $page) => $page
                ->where('queue.failed', 3)
                ->where('queue.failedLastWeek', 2)
                ->has('failedJobs.data', 3)
                ->where('failedJobs.data.0.name', 'Undangan')
                ->where('failedJobs.data.1.name', 'ShipmentStuck')
                ->where('failedJobs.data.1.error', 'Swift_TransportException: Koneksi SMTP ditolak')
                ->where('failedJobs.data.1.exception', null)
                ->where('selectedJob', null));
    });

    test('detail job gagal berisi error lengkap', function () {
        $uuid = failedJob('App\\Mail\\Undangan', "RuntimeException: Timeout\n#0 baris kedua");

        $this->actingAs($this->superadmin)
            ->get("/app/pengaturan/sistem?job={$uuid}")
            ->assertInertia(fn (Assert $page) => $page
                ->where('selectedJob.uuid', $uuid)
                ->where('selectedJob.class', 'App\\Mail\\Undangan')
                ->where('selectedJob.exception', "RuntimeException: Timeout\n#0 baris kedua"));

        $this->actingAs($this->superadmin)
            ->get('/app/pengaturan/sistem?job='.Str::uuid())
            ->assertInertia(fn (Assert $page) => $page->where('selectedJob', null));
    });

    test('antrean yang tertahan lebih dari 10 menit ditandai', function () {
        DB::table('jobs')->insert([
            'queue' => 'default',
            'payload' => '{}',
            'attempts' => 0,
            'reserved_at' => null,
            'available_at' => now()->subMinutes(25)->getTimestamp(),
            'created_at' => now()->subMinutes(25)->getTimestamp(),
        ]);
        config(['queue.default' => 'database']);

        $this->actingAs($this->superadmin)
            ->get('/app/pengaturan/sistem')
            ->assertInertia(fn (Assert $page) => $page
                ->where('queue.pending', 1)
                ->where('queue.oldestPendingMinutes', 25)
                ->where('queue.stale', true));
    });

    test('driver antrean selain database tidak dipantau jumlah antreannya', function () {
        $this->actingAs($this->superadmin)
            ->get('/app/pengaturan/sistem')
            ->assertInertia(fn (Assert $page) => $page
                ->where('queue.driver', 'sync')
                ->where('queue.pending', null)
                ->where('queue.stale', false));
    });
});
