import { PeriodColumns, StatusBars, type StatusBarItem } from '@/components/internal/dashboard/charts';
import DashboardFilterBar, { type DashboardFilterValues } from '@/components/internal/dashboard/dashboard-filter-bar';
import FinanceSection, { type FinanceData } from '@/components/internal/dashboard/finance-section';
import SystemSection, { type SystemData } from '@/components/internal/dashboard/system-section';
import PageHeader from '@/components/page-header';
import SectionCard from '@/components/section-card';
import StatCard from '@/components/stat-card';
import { Button } from '@/components/ui/button';
import { useCan } from '@/hooks/use-can';
import InternalLayout from '@/layouts/internal-layout';
import { formatDate, formatNumber, formatRupiah } from '@/lib/format';
import { cn } from '@/lib/utils';
import { type AuthenticatedSharedData, type Option } from '@/types';
import { Head, Link, usePage } from '@inertiajs/react';
import { CaretRightIcon, PlusIcon, SealCheckIcon } from '@phosphor-icons/react';

interface ActionItem {
    key: string;
    label: string;
    hint: string;
    count: number;
    href: string;
    /** Tingkat urgensi dari server: menentukan warna angka. */
    tone: 'critical' | 'warning' | 'neutral';
}

interface AdminData {
    stats: {
        active_collaborations: number;
        shipments_open: number;
        deliverables_open: number;
        payments_open: number;
        payments_outstanding: number;
    };
    actions: ActionItem[];
    distributions: { shipments: StatusBarItem[]; deliverables: StatusBarItem[]; payments: StatusBarItem[] };
    period: {
        delivered: number;
        published: number;
        on_time: number;
        on_time_rate: number | null;
        grouping: 'week' | 'month';
        series: { start: string; end: string; delivered: number; published: number }[];
    };
}

interface Props {
    /** Null untuk Admin (diganti ringkasan operasional) atau jika tidak memiliki `talents.view`. */
    talentStats: { total: number; active: number; prospect: number; portal: number } | null;
    admin: AdminData | null;
    /** Hanya untuk Superadmin. */
    system: SystemData | null;
    /** Hanya untuk Finance. */
    finance: FinanceData | null;
    filters: DashboardFilterValues | null;
    filterOptions: { campaigns: Option[]; pics: Option[] } | null;
}

/**
 * Dashboard sesuai role (FR-DSH-01..05). Bagian Admin: kondisi saat ini,
 * daftar perlu tindakan, hasil periode, dan sebaran status.
 */
export default function Dashboard({ talentStats, admin, system, finance, filters, filterOptions }: Props) {
    const { auth } = usePage<AuthenticatedSharedData>().props;
    const can = useCan();
    const today = new Intl.DateTimeFormat('id-ID', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' }).format(new Date());

    return (
        <InternalLayout breadcrumbs={[{ title: 'Dashboard' }]}>
            <Head title="Dashboard" />

            <PageHeader
                title={`Halo, ${auth.user.name}`}
                description={`${today} · ${auth.user.role_label}`}
                actions={
                    can('talents.manage') && (
                        <Button asChild>
                            <Link href={route('internal.talent.create')}>
                                <PlusIcon />
                                Tambah talent
                            </Link>
                        </Button>
                    )
                }
            />

            {talentStats && (
                <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                    <StatCard label="Total talent" value={talentStats.total} />
                    <StatCard label="Talent aktif" value={talentStats.active} />
                    <StatCard label="Prospek" value={talentStats.prospect} />
                    <StatCard label="Terhubung ke portal" value={talentStats.portal} />
                </div>
            )}

            {system && <SystemSection data={system} />}

            {finance && filters && filterOptions && <FinanceSection data={finance} filters={filters} options={filterOptions} />}

            {admin && filters && filterOptions && <AdminSection data={admin} filters={filters} options={filterOptions} />}
        </InternalLayout>
    );
}

function AdminSection({
    data,
    filters,
    options,
}: {
    data: AdminData;
    filters: DashboardFilterValues;
    options: { campaigns: Option[]; pics: Option[] };
}) {
    const scope = { ...(filters.campaign ? { campaign: filters.campaign } : {}), ...(filters.pic ? { pic: filters.pic } : {}) };
    const picOnly = filters.pic ? { pic: filters.pic } : {};
    const { stats, period } = data;
    const pending = data.actions.filter((a) => a.count > 0);
    const done = data.actions.filter((a) => a.count === 0);

    return (
        <>
            <DashboardFilterBar filters={filters} campaigns={options.campaigns} pics={options.pics} />

            <div className="grid gap-3 sm:grid-cols-2 md:gap-4 xl:grid-cols-4">
                <StatCard
                    href={route('internal.collaboration.index', scope)}
                    label="Kerja sama aktif"
                    value={stats.active_collaborations}
                    hint="Disepakati & berjalan"
                />
                <StatCard
                    href={route('internal.pengiriman.index', picOnly)}
                    label="Pengiriman berjalan"
                    value={stats.shipments_open}
                    hint="Dikemas sampai dikirim"
                />
                <StatCard href={route('internal.konten.index', scope)} label="Konten berjalan" value={stats.deliverables_open} hint="Belum tayang" />
                <StatCard
                    href={route('internal.keuangan.pengajuan.index', scope)}
                    label="Pengajuan belum lunas"
                    value={stats.payments_open}
                    hint={<span className="tabular">{formatRupiah(stats.payments_outstanding)} tersisa</span>}
                />
            </div>

            <div className="grid items-start gap-6 lg:grid-cols-[minmax(0,1fr)_minmax(0,1fr)]">
                <SectionCard
                    title="Perlu tindakan"
                    description={pending.length > 0 ? `${pending.length} hal menunggu ditindaklanjuti.` : 'Tidak ada yang menunggu saat ini.'}
                >
                    {pending.length > 0 ? (
                        <ul className="divide-outline-variant -my-1 flex flex-col divide-y">
                            {pending.map((action) => (
                                <li key={action.key}>
                                    <ActionRow action={action} />
                                </li>
                            ))}
                        </ul>
                    ) : (
                        <div className="bg-success-container text-on-success-container flex items-center gap-3 rounded-xl p-4">
                            <SealCheckIcon className="size-5 shrink-0" aria-hidden="true" />
                            <p className="text-body-md">Semua beres. Tidak ada pekerjaan tertunda untuk filter ini.</p>
                        </div>
                    )}
                    {done.length > 0 && pending.length > 0 && (
                        <p className="text-body-sm text-on-surface-variant mt-4">
                            Tanpa antrean: {done.map((a) => a.label.toLowerCase()).join(', ')}.
                        </p>
                    )}
                </SectionCard>

                <SectionCard title="Hasil periode" description={`${formatDate(filters.dari)} – ${formatDate(filters.sampai)}`}>
                    <div className="flex flex-col gap-6">
                        <PeriodColumns
                            title="Paket diterima talent"
                            unit="paket"
                            total={period.delivered}
                            grouping={period.grouping}
                            buckets={period.series.map((b) => ({ start: b.start, end: b.end, value: b.delivered }))}
                        />
                        <PeriodColumns
                            title="Konten tayang"
                            unit="konten"
                            total={period.published}
                            grouping={period.grouping}
                            buckets={period.series.map((b) => ({ start: b.start, end: b.end, value: b.published }))}
                        />
                        <div className="bg-surface-container-low flex items-center gap-4 rounded-xl p-4">
                            <OnTimeMeter rate={period.on_time_rate} />
                            <div className="min-w-0">
                                <p className="text-title-sm text-on-surface">Tayang tepat waktu</p>
                                <p className="text-body-sm text-on-surface-variant">
                                    {period.on_time_rate === null
                                        ? 'Belum ada konten tayang di periode ini.'
                                        : `${formatNumber(period.on_time)} dari ${formatNumber(period.published)} konten tayang sebelum atau pada deadline.`}
                                </p>
                            </div>
                        </div>
                    </div>
                </SectionCard>
            </div>

            <div className="grid items-start gap-6 lg:grid-cols-3">
                <SectionCard title="Status pengiriman" description="Semua pengiriman, tanpa batas periode.">
                    <StatusBars items={data.distributions.shipments} caption="Jumlah pengiriman per status" />
                </SectionCard>
                <SectionCard title="Status konten" description="Semua konten, tanpa batas periode.">
                    <StatusBars items={data.distributions.deliverables} caption="Jumlah konten per status" />
                </SectionCard>
                <SectionCard title="Status pengajuan" description="Semua pengajuan pembayaran.">
                    <StatusBars items={data.distributions.payments} caption="Jumlah pengajuan pembayaran per status" />
                </SectionCard>
            </div>
        </>
    );
}

const URGENCY: Record<ActionItem['tone'], string> = {
    critical: 'bg-error-container text-on-error-container',
    warning: 'bg-warning-container text-on-warning-container',
    neutral: 'bg-surface-container text-on-surface',
};

function ActionRow({ action }: { action: ActionItem }) {
    return (
        <Link
            href={action.href}
            className="group hover:bg-surface-container-low -mx-2 flex items-center gap-3 rounded-lg px-2 py-3 transition-colors"
        >
            <span className="min-w-0 flex-1">
                <span className="text-title-sm text-on-surface block">{action.label}</span>
                <span className="text-body-sm text-on-surface-variant block">{action.hint}</span>
            </span>
            <span className={cn('text-label-lg tabular inline-flex min-w-8 justify-center rounded-full px-2.5 py-0.5', URGENCY[action.tone])}>
                {formatNumber(action.count)}
            </span>
            <CaretRightIcon className="text-outline group-hover:text-primary size-4 shrink-0" aria-hidden="true" />
        </Link>
    );
}

/** Meter persentase setengah lingkaran — satu nilai, bukan pembanding. */
function OnTimeMeter({ rate }: { rate: number | null }) {
    const value = rate ?? 0;
    const radius = 22;
    const circumference = 2 * Math.PI * radius;
    return (
        <div className="relative size-14 shrink-0" role="img" aria-label={rate === null ? 'Belum ada data' : `${rate}% tepat waktu`}>
            <svg viewBox="0 0 56 56" className="size-14 -rotate-90">
                <circle cx="28" cy="28" r={radius} fill="none" stroke="var(--color-outline-variant)" strokeWidth="6" />
                {rate !== null && value > 0 && (
                    <circle
                        cx="28"
                        cy="28"
                        r={radius}
                        fill="none"
                        stroke="var(--color-chart-1)"
                        strokeWidth="6"
                        strokeLinecap="round"
                        strokeDasharray={`${(value / 100) * circumference} ${circumference}`}
                    />
                )}
            </svg>
            <span className="text-label-md text-on-surface tabular absolute inset-0 flex items-center justify-center">
                {rate === null ? '–' : `${rate}%`}
            </span>
        </div>
    );
}
