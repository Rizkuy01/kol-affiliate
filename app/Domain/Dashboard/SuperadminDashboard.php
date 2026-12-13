<?php

namespace App\Domain\Dashboard;

use App\Domain\ActivityLog\ActivityRecorder;
use App\Domain\Setting\Models\SystemError;
use App\Domain\Talent\Models\Talent;
use App\Domain\User\Enums\Role;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Spatie\Activitylog\Models\Activity;

/**
 * Dashboard Superadmin (FR-DSH-04): kondisi sistem, bukan data operasional.
 * Pengguna per role, akun nonaktif, antrean job, backup, aktivitas login, dan konfigurasi.
 */
class SuperadminDashboard
{
    /** Job yang menunggu lebih lama dari ini menandakan worker antrean tidak berjalan. */
    public const STALE_JOB_MINUTES = 10;

    private const LOGIN_DAYS = 14;

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'users' => $this->users(),
            'queue' => $this->queue(),
            'backup' => $this->backup(),
            'logins' => $this->logins(),
            'environment' => $this->environment(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function users(): array
    {
        $rows = DB::table('users')
            ->join('model_has_roles', fn ($join) => $join->on('model_has_roles.model_id', '=', 'users.id')->where('model_has_roles.model_type', (new User)->getMorphClass()))
            ->join('roles', 'roles.id', '=', 'model_has_roles.role_id')
            ->selectRaw('roles.name as role, users.is_active, count(*) as total')
            ->groupBy('roles.name', 'users.is_active')
            ->get();

        $count = fn (string $role, bool $active) => (int) ($rows->first(fn ($r) => $r->role === $role && (bool) $r->is_active === $active)->total ?? 0);

        $roles = array_map(fn (Role $role) => [
            'value' => $role->value,
            'label' => $role->label(),
            'active' => $count($role->value, true),
            'inactive' => $count($role->value, false),
            'href' => $role->isInternal() ? route('internal.pengaturan.pengguna.index', ['role' => $role->value], false) : route('internal.talent.index', [], false),
        ], Role::cases());

        $internal = array_filter($roles, fn ($r) => $r['value'] !== Role::Talent->value);

        return [
            'roles' => $roles,
            'internal_active' => array_sum(array_column($internal, 'active')),
            'internal_inactive' => array_sum(array_column($internal, 'inactive')),
            'talent_active' => $count(Role::Talent->value, true),
            'talent_inactive' => $count(Role::Talent->value, false),
            'talent_pending' => Talent::query()->pendingActivation()->count(),
            'inactive_href' => route('internal.pengaturan.pengguna.index', ['status' => 'nonaktif'], false),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function queue(): array
    {
        $pending = DB::table('jobs')->count();
        $oldest = DB::table('jobs')->min('created_at');
        $oldestAt = $oldest ? CarbonImmutable::createFromTimestamp((int) $oldest) : null;

        $failed = DB::table('failed_jobs')->latest('failed_at')->limit(5)->get()->map(fn ($job) => [
            'uuid' => $job->uuid,
            'queue' => $job->queue,
            'job' => class_basename((string) (json_decode($job->payload, true)['displayName'] ?? 'Job')),
            'error' => Str::limit(trim(strtok((string) $job->exception, "\n") ?: ''), 160),
            'failed_at' => CarbonImmutable::parse($job->failed_at)->toIso8601String(),
        ])->all();

        return [
            'connection' => config('queue.default'),
            'pending' => $pending,
            'oldest_pending_at' => $oldestAt?->toIso8601String(),
            'sync_in_production' => config('queue.default') === 'sync' && app()->environment('production'),
            'stale' => $oldestAt !== null && $oldestAt->lt(CarbonImmutable::now()->subMinutes(self::STALE_JOB_MINUTES)),
            'failed_total' => DB::table('failed_jobs')->count(),
            'errors_unresolved' => SystemError::query()->unresolved()->count(),
            'failed_recent' => $failed,
        ];
    }

    /**
     * Sistem backup dipasang saat persiapan go-live (NFR-07); sampai saat itu belum dikonfigurasi.
     *
     * @return array{configured: bool, last_at: string|null}
     */
    private function backup(): array
    {
        return ['configured' => false, 'last_at' => null];
    }

    /**
     * Login berhasil dan gagal per hari selama 14 hari terakhir, serta percobaan gagal terbaru.
     *
     * @return array<string, mixed>
     */
    private function logins(): array
    {
        $start = CarbonImmutable::today()->subDays(self::LOGIN_DAYS - 1);
        $events = Activity::query()
            ->where('log_name', ActivityRecorder::LOG_AUTH)
            ->whereIn('event', ['login', 'login_failed'])
            ->where('created_at', '>=', $start)
            ->get(['event', 'created_at']);

        $series = [];
        for ($day = $start; $day->lte(CarbonImmutable::today()); $day = $day->addDay()) {
            $onDay = $events->filter(fn (Activity $a) => $a->created_at->isSameDay($day));
            $series[] = [
                'date' => $day->toDateString(),
                'success' => $onDay->where('event', 'login')->count(),
                'failed' => $onDay->where('event', 'login_failed')->count(),
            ];
        }

        $recentFailed = Activity::query()
            ->where('log_name', ActivityRecorder::LOG_AUTH)
            ->where('event', 'login_failed')
            ->latest('id')
            ->limit(5)
            ->get()
            ->map(fn (Activity $a) => [
                'email' => $a->properties['context']['email'] ?? null,
                'ip' => $a->properties['context']['ip'] ?? null,
                'at' => $a->created_at->toIso8601String(),
            ])->all();

        return [
            'days' => self::LOGIN_DAYS,
            'series' => $series,
            'success' => $events->where('event', 'login')->count(),
            'failed' => $events->where('event', 'login_failed')->count(),
            'recent_failed' => $recentFailed,
        ];
    }

    /**
     * Konfigurasi penting untuk go-live, dengan peringatan bila tidak aman untuk produksi.
     *
     * @return list<array{label: string, value: string, warning: string|null}>
     */
    private function environment(): array
    {
        $production = app()->environment('production');
        $mailer = (string) config('mail.default');

        return [
            ['label' => 'Lingkungan', 'value' => (string) app()->environment(), 'warning' => null],
            [
                'label' => 'Mode debug',
                'value' => config('app.debug') ? 'Aktif' : 'Nonaktif',
                'warning' => $production && config('app.debug') ? 'Matikan APP_DEBUG di produksi agar detail error tidak terlihat pengguna.' : null,
            ],
            [
                'label' => 'Email',
                'value' => $mailer,
                'warning' => in_array($mailer, ['log', 'array'], true) ? 'Email tidak benar-benar dikirim (hanya dicatat).' : null,
            ],
            ['label' => 'Versi', 'value' => 'Laravel '.app()->version().' · PHP '.PHP_VERSION, 'warning' => null],
        ];
    }
}
