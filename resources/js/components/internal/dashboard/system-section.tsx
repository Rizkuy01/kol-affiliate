import { PeriodColumns, StatusBars } from '@/components/internal/dashboard/charts';
import SectionCard from '@/components/section-card';
import StatCard from '@/components/stat-card';
import { formatDateTime, formatNumber, formatRelativeTime } from '@/lib/format';
import { cn } from '@/lib/utils';
import { Link } from '@inertiajs/react';
import {
    CircleAlert,
    CircleCheck,
    DatabaseBackup,
    KeyRound,
    ListChecks,
    Server,
    ShieldAlert,
    UserRoundCheck,
    UserRoundX,
    Users,
    type LucideIcon,
} from 'lucide-react';
import { type ReactNode } from 'react';

export interface SystemData {
    users: {
        roles: { value: string; label: string; active: number; inactive: number; href: string }[];
        internal_active: number;
        internal_inactive: number;
        talent_active: number;
        talent_inactive: number;
        talent_pending: number;
        inactive_href: string;
    };
    queue: {
        connection: string;
        pending: number;
        oldest_pending_at: string | null;
        stale: boolean;
        sync_in_production: boolean;
        failed_total: number;
        failed_recent: { uuid: string; queue: string; job: string; error: string; failed_at: string }[];
    };
    backup: { configured: boolean; last_at: string | null };
    logins: {
        days: number;
        series: { date: string; success: number; failed: number }[];
        success: number;
        failed: number;
        recent_failed: { email: string | null; ip: string | null; at: string }[];
    };
    environment: { label: string; value: string; warning: string | null }[];
}

/** Dashboard Superadmin (FR-DSH-04): kondisi sistem, bukan data operasional. */
export default function SystemSection({ data }: { data: SystemData }) {
    const { users, queue, backup, logins, environment } = data;
    const inactive = users.internal_inactive + users.talent_inactive;
    const warnings =
        environment.filter((e) => e.warning).length +
        (queue.stale || queue.sync_in_production ? 1 : 0) +
        (queue.failed_total > 0 ? 1 : 0) +
        (backup.configured ? 0 : 1);

    return (
        <>
            <div className="grid gap-3 sm:grid-cols-2 md:gap-4 xl:grid-cols-4">
                <StatLink href={route('internal.pengaturan.pengguna.index')}>
                    <StatCard
                        icon={Users}
                        label="Pengguna internal aktif"
                        value={users.internal_active}
                        tone="primary"
                        hint="Superadmin, Admin, Finance, Management"
                    />
                </StatLink>
                <StatLink href={users.inactive_href}>
                    <StatCard
                        icon={UserRoundX}
                        label="Akun nonaktif"
                        value={inactive}
                        tone={inactive > 0 ? 'amber' : 'violet'}
                        hint={`${formatNumber(users.internal_inactive)} internal · ${formatNumber(users.talent_inactive)} talent`}
                    />
                </StatLink>
                <StatLink href={route('internal.talent.index', { portal: 'belum' })}>
                    <StatCard
                        icon={UserRoundCheck}
                        label="Akun portal talent aktif"
                        value={users.talent_active}
                        tone="emerald"
                        hint={`${formatNumber(users.talent_pending)} undangan belum dipakai`}
                    />
                </StatLink>
                <StatCard
                    icon={queue.failed_total > 0 ? CircleAlert : ListChecks}
                    label="Job antrean gagal"
                    value={queue.failed_total}
                    tone={queue.failed_total > 0 ? 'rose' : 'emerald'}
                    hint={queue.failed_total > 0 ? 'Periksa detail di bawah' : 'Tidak ada kegagalan'}
                />
            </div>

            <div className="grid items-start gap-6 lg:grid-cols-[minmax(0,1fr)_minmax(0,1fr)]">
                <SectionCard
                    title="Kesehatan sistem"
                    icon={Server}
                    tone={warnings > 0 ? 'amber' : 'emerald'}
                    description={warnings > 0 ? `${warnings} hal perlu diperhatikan.` : 'Tidak ada peringatan.'}
                >
                    <ul className="divide-outline-variant -my-1 flex flex-col divide-y">
                        <HealthRow
                            icon={ListChecks}
                            label="Antrean job"
                            value={queue.connection}
                            status={queue.stale || queue.sync_in_production ? 'warning' : 'ok'}
                            detail={
                                queue.sync_in_production
                                    ? 'Antrean sync membuat email dikirim saat request berjalan; gunakan database/redis dengan worker.'
                                    : queue.pending === 0
                                      ? 'Tidak ada job menunggu.'
                                      : `${formatNumber(queue.pending)} job menunggu, tertua ${formatRelativeTime(queue.oldest_pending_at)}.` +
                                        (queue.stale ? ' Worker antrean kemungkinan tidak berjalan (jalankan queue:work).' : '')
                            }
                        />
                        <HealthRow
                            icon={DatabaseBackup}
                            label="Backup terakhir"
                            value={backup.configured ? formatDateTime(backup.last_at) : 'Belum dikonfigurasi'}
                            status={backup.configured ? 'ok' : 'warning'}
                            detail={backup.configured ? null : 'Backup otomatis dipasang saat persiapan go-live.'}
                        />
                        {environment.map((item) => (
                            <HealthRow
                                key={item.label}
                                icon={Server}
                                label={item.label}
                                value={item.value}
                                status={item.warning ? 'warning' : 'ok'}
                                detail={item.warning}
                            />
                        ))}
                    </ul>
                </SectionCard>

                <SectionCard title="Pengguna per role" icon={Users} tone="primary" description="Akun aktif; klik untuk melihat daftarnya.">
                    <StatusBars
                        items={users.roles.map((role) => ({ value: role.value, label: role.label, count: role.active, href: role.href }))}
                        caption="Jumlah akun aktif per role"
                    />
                    {users.roles.some((role) => role.inactive > 0) && (
                        <p className="text-body-sm text-on-surface-variant mt-3">
                            Nonaktif:{' '}
                            {users.roles
                                .filter((role) => role.inactive > 0)
                                .map((role) => `${role.label} ${formatNumber(role.inactive)}`)
                                .join(', ')}
                            .
                        </p>
                    )}
                </SectionCard>
            </div>

            <div className="grid items-start gap-6 lg:grid-cols-[minmax(0,1fr)_minmax(0,1fr)]">
                <SectionCard
                    title="Aktivitas login"
                    icon={KeyRound}
                    tone="sky"
                    description={`${logins.days} hari terakhir · ${formatNumber(logins.failed)} percobaan gagal`}
                >
                    <PeriodColumns
                        title="Login berhasil"
                        unit="login"
                        total={logins.success}
                        grouping="day"
                        buckets={logins.series.map((day) => ({ start: day.date, end: day.date, value: day.success }))}
                    />
                    <div className="mt-6">
                        <h3 className="text-title-sm text-on-surface">Login gagal terbaru</h3>
                        {logins.recent_failed.length === 0 ? (
                            <p className="text-body-sm text-on-surface-variant mt-2">Belum ada percobaan login gagal.</p>
                        ) : (
                            <ul className="divide-outline-variant mt-2 flex flex-col divide-y">
                                {logins.recent_failed.map((attempt, index) => (
                                    <li key={index} className="flex items-center justify-between gap-3 py-2">
                                        <span className="min-w-0">
                                            <span className="text-body-md text-on-surface block truncate">
                                                {attempt.email ?? 'Email tidak diisi'}
                                            </span>
                                            <span className="text-body-sm text-on-surface-variant font-mono">{attempt.ip ?? '—'}</span>
                                        </span>
                                        <span className="text-body-sm text-on-surface-variant shrink-0">{formatRelativeTime(attempt.at)}</span>
                                    </li>
                                ))}
                            </ul>
                        )}
                    </div>
                </SectionCard>

                <SectionCard
                    title="Job gagal terbaru"
                    icon={ShieldAlert}
                    tone={queue.failed_total > 0 ? 'rose' : 'neutral'}
                    description="Email dan notifikasi dikirim lewat antrean."
                >
                    {queue.failed_recent.length === 0 ? (
                        <div className="bg-emerald-soft/50 text-on-emerald-soft flex items-center gap-3 rounded-xl p-4">
                            <CircleCheck className="size-5 shrink-0" aria-hidden="true" />
                            <p className="text-body-md">Tidak ada job yang gagal.</p>
                        </div>
                    ) : (
                        <ul className="divide-outline-variant -my-1 flex flex-col divide-y">
                            {queue.failed_recent.map((job) => (
                                <li key={job.uuid} className="py-3">
                                    <div className="flex items-baseline justify-between gap-3">
                                        <span className="text-title-sm text-on-surface truncate">{job.job}</span>
                                        <span className="text-body-sm text-on-surface-variant shrink-0">{formatRelativeTime(job.failed_at)}</span>
                                    </div>
                                    <p className="text-body-sm text-on-surface-variant mt-0.5 break-words">{job.error || 'Tanpa pesan error'}</p>
                                    <p className="text-body-sm text-outline mt-0.5 font-mono">
                                        {job.queue} · {job.uuid}
                                    </p>
                                </li>
                            ))}
                        </ul>
                    )}
                    {queue.failed_total > queue.failed_recent.length && (
                        <p className="text-body-sm text-on-surface-variant mt-3">
                            {formatNumber(queue.failed_total - queue.failed_recent.length)} job gagal lainnya. Jalankan{' '}
                            <code className="font-mono">php artisan queue:retry all</code> setelah penyebabnya diperbaiki.
                        </p>
                    )}
                </SectionCard>
            </div>
        </>
    );
}

function StatLink({ href, children }: { href: string; children: ReactNode }) {
    return (
        <Link
            href={href}
            className="focus-visible:ring-ring rounded-lg transition-shadow hover:shadow-[var(--shadow-raised)] focus-visible:ring-2 focus-visible:outline-none [&>*]:h-full"
        >
            {children}
        </Link>
    );
}

function HealthRow({
    icon: Icon,
    label,
    value,
    status,
    detail,
}: {
    icon: LucideIcon;
    label: string;
    value: string;
    status: 'ok' | 'warning';
    detail: string | null;
}) {
    return (
        <li className="flex items-start gap-3 py-3">
            <Icon className="text-on-surface-variant mt-0.5 size-4 shrink-0" aria-hidden="true" />
            <div className="min-w-0 flex-1">
                <div className="flex items-baseline justify-between gap-3">
                    <span className="text-body-md text-on-surface">{label}</span>
                    <span className={cn('text-label-md text-right', status === 'warning' ? 'text-on-amber-soft' : 'text-on-surface')}>{value}</span>
                </div>
                {detail && <p className="text-body-sm text-on-surface-variant mt-0.5">{detail}</p>}
            </div>
            <StatusDot status={status} />
        </li>
    );
}

function StatusDot({ status }: { status: 'ok' | 'warning' }): ReactNode {
    return status === 'ok' ? (
        <CircleCheck className="text-on-emerald-soft mt-0.5 size-4 shrink-0" aria-label="Baik" />
    ) : (
        <CircleAlert className="text-on-amber-soft mt-0.5 size-4 shrink-0" aria-label="Perlu perhatian" />
    );
}
