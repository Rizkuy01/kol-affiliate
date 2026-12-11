import { PeriodColumns, StatusBars, type StatusBarItem } from '@/components/internal/dashboard/charts';
import DashboardFilterBar, { type DashboardFilterValues } from '@/components/internal/dashboard/dashboard-filter-bar';
import FinanceSection, { type FinanceData } from '@/components/internal/dashboard/finance-section';
import SystemSection, { type SystemData } from '@/components/internal/dashboard/system-section';
import SectionCard, { SECTION_TONES } from '@/components/section-card';
import StatCard from '@/components/stat-card';
import { Button } from '@/components/ui/button';
import { useCan } from '@/hooks/use-can';
import InternalLayout from '@/layouts/internal-layout';
import { formatDate, formatNumber, formatRupiah } from '@/lib/format';
import { cn } from '@/lib/utils';
import { type AuthenticatedSharedData, type Option } from '@/types';
import { Head, Link, usePage } from '@inertiajs/react';
import {
    ArrowRight,
    BadgeCheck,
    ChartColumn,
    ChevronRight,
    CircleCheck,
    ClipboardList,
    Contact,
    Database,
    FileVideo,
    Handshake,
    Layers,
    Megaphone,
    Package,
    Plus,
    Sparkles,
    Truck,
    UserRoundCheck,
    UserRoundSearch,
    Users,
    Wallet,
    type LucideIcon,
} from 'lucide-react';

interface ActionItem {
    key: string;
    label: string;
    hint: string;
    count: number;
    href: string;
    tone: keyof typeof SECTION_TONES;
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

            <section className="relative overflow-hidden rounded-2xl bg-gradient-to-br from-[#0a8fb0] via-[#00708c] to-[#00536a] p-6 text-white shadow-[var(--shadow-raised)] md:p-8">
                <div className="pointer-events-none absolute -top-20 -right-10 size-64 rounded-full bg-white/10 blur-2xl" aria-hidden="true" />
                <div className="pointer-events-none absolute -bottom-24 left-1/3 size-56 rounded-full bg-[#7dd3e8]/25 blur-3xl" aria-hidden="true" />
                <div className="relative flex flex-col gap-5 md:flex-row md:items-end md:justify-between">
                    <div>
                        <p className="text-label-md inline-flex items-center gap-1.5 text-white/75">
                            <Sparkles className="size-3.5" aria-hidden="true" />
                            {today}
                        </p>
                        <h1 className="text-headline-lg mt-2">Halo, {auth.user.name}</h1>
                        <p className="text-body-lg mt-1 text-white/80">Anda masuk sebagai {auth.user.role_label}.</p>
                    </div>
                    {can('talents.manage') && (
                        <Button asChild className="text-primary-strong bg-white shadow-none hover:bg-white/90">
                            <Link href={route('internal.talent.create')}>
                                <Plus />
                                Tambah talent
                            </Link>
                        </Button>
                    )}
                </div>
            </section>

            {talentStats && (
                <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                    <StatCard icon={Contact} label="Total talent" value={talentStats.total} tone="primary" />
                    <StatCard icon={CircleCheck} label="Talent aktif" value={talentStats.active} tone="emerald" />
                    <StatCard icon={UserRoundSearch} label="Prospek" value={talentStats.prospect} tone="amber" />
                    <StatCard icon={UserRoundCheck} label="Terhubung ke portal" value={talentStats.portal} tone="violet" />
                </div>
            )}

            {system && <SystemSection data={system} />}

            {finance && filters && filterOptions && <FinanceSection data={finance} filters={filters} options={filterOptions} />}

            {admin && filters && filterOptions && <AdminSection data={admin} filters={filters} options={filterOptions} />}

            <SectionCard title="Akses cepat" icon={Layers} tone="sky" description="Menu yang sering dipakai.">
                <div className="grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
                    {can('talents.view') && (
                        <QuickLink href={route('internal.talent.index')} icon={Contact} title="Data talent" text="Cari dan kelola KOL & affiliate." />
                    )}
                    {can('campaigns.view') && (
                        <QuickLink
                            href={route('internal.campaign.index')}
                            icon={Megaphone}
                            title="Campaign"
                            text="Periode, tujuan, dan PIC campaign."
                        />
                    )}
                    {can('collaborations.view') && (
                        <QuickLink
                            href={route('internal.collaboration.index')}
                            icon={Handshake}
                            title="Kerja sama"
                            text="Kesepakatan, dokumen, dan status kerja sama."
                        />
                    )}
                    {can('products.view') && (
                        <QuickLink
                            href={route('internal.produk.index')}
                            icon={Package}
                            title="Produk"
                            text="Master produk barter dan rekap alokasinya."
                        />
                    )}
                    {can('master.view') && (
                        <QuickLink
                            href={route('internal.pengaturan.master.home')}
                            icon={Database}
                            title="Master data"
                            text="Platform, niche, ekspedisi, dan lainnya."
                        />
                    )}
                    {can('users.manage') && (
                        <QuickLink
                            href={route('internal.pengaturan.pengguna.index')}
                            icon={Users}
                            title="Pengguna"
                            text="Kelola akun tim internal dan role."
                        />
                    )}
                </div>
            </SectionCard>
        </InternalLayout>
    );
}

function QuickLink({ href, icon: Icon, title, text }: { href: string; icon: LucideIcon; title: string; text: string }) {
    return (
        <Link
            href={href}
            className="group border-outline-variant hover:border-primary/30 hover:bg-primary-soft/40 flex items-start gap-3 rounded-xl border p-4 transition-colors"
        >
            <span className="bg-surface-container-low text-primary inline-flex size-9 shrink-0 items-center justify-center rounded-lg">
                <Icon className="size-[18px]" aria-hidden="true" />
            </span>
            <span className="min-w-0 flex-1">
                <span className="text-title-sm text-on-surface block">{title}</span>
                <span className="text-body-sm text-on-surface-variant block">{text}</span>
            </span>
            <ArrowRight
                className="text-outline group-hover:text-primary mt-1 size-4 shrink-0 transition-transform group-hover:translate-x-0.5"
                aria-hidden="true"
            />
        </Link>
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
                <StatLink href={route('internal.collaboration.index', scope)}>
                    <StatCard
                        icon={Handshake}
                        label="Kerja sama aktif"
                        value={stats.active_collaborations}
                        tone="primary"
                        hint="Disepakati & berjalan"
                    />
                </StatLink>
                <StatLink href={route('internal.pengiriman.index', picOnly)}>
                    <StatCard icon={Truck} label="Pengiriman berjalan" value={stats.shipments_open} tone="sky" hint="Dikemas sampai dikirim" />
                </StatLink>
                <StatLink href={route('internal.konten.index', scope)}>
                    <StatCard icon={FileVideo} label="Konten berjalan" value={stats.deliverables_open} tone="violet" hint="Belum tayang" />
                </StatLink>
                <StatLink href={route('internal.keuangan.pengajuan.index', scope)}>
                    <StatCard
                        icon={Wallet}
                        label="Pengajuan belum lunas"
                        value={stats.payments_open}
                        tone="amber"
                        hint={<span className="tabular">{formatRupiah(stats.payments_outstanding)} tersisa</span>}
                    />
                </StatLink>
            </div>

            <div className="grid items-start gap-6 lg:grid-cols-[minmax(0,1fr)_minmax(0,1fr)]">
                <SectionCard
                    title="Perlu tindakan"
                    icon={ClipboardList}
                    tone="rose"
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
                        <div className="bg-emerald-soft/50 text-on-emerald-soft flex items-center gap-3 rounded-xl p-4">
                            <BadgeCheck className="size-5 shrink-0" aria-hidden="true" />
                            <p className="text-body-md">Semua beres. Tidak ada pekerjaan tertunda untuk filter ini.</p>
                        </div>
                    )}
                    {done.length > 0 && pending.length > 0 && (
                        <p className="text-body-sm text-on-surface-variant mt-4">
                            Tanpa antrean: {done.map((a) => a.label.toLowerCase()).join(', ')}.
                        </p>
                    )}
                </SectionCard>

                <SectionCard
                    title="Hasil periode"
                    icon={ChartColumn}
                    tone="emerald"
                    description={`${formatDate(filters.dari)} – ${formatDate(filters.sampai)}`}
                >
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
                <SectionCard title="Status pengiriman" icon={Truck} tone="sky" description="Semua pengiriman, tanpa batas periode.">
                    <StatusBars items={data.distributions.shipments} caption="Jumlah pengiriman per status" />
                </SectionCard>
                <SectionCard title="Status konten" icon={FileVideo} tone="violet" description="Semua konten, tanpa batas periode.">
                    <StatusBars items={data.distributions.deliverables} caption="Jumlah konten per status" />
                </SectionCard>
                <SectionCard title="Status pengajuan" icon={Wallet} tone="amber" description="Semua pengajuan pembayaran.">
                    <StatusBars items={data.distributions.payments} caption="Jumlah pengajuan pembayaran per status" />
                </SectionCard>
            </div>
        </>
    );
}

function StatLink({ href, children }: { href: string; children: React.ReactNode }) {
    return (
        <Link
            href={href}
            className="focus-visible:ring-ring rounded-lg transition-shadow hover:shadow-[var(--shadow-raised)] focus-visible:ring-2 focus-visible:outline-none [&>*]:h-full"
        >
            {children}
        </Link>
    );
}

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
            <span className={cn('text-label-lg tabular inline-flex min-w-8 justify-center rounded-full px-2.5 py-0.5', SECTION_TONES[action.tone])}>
                {formatNumber(action.count)}
            </span>
            <ChevronRight className="text-outline group-hover:text-primary size-4 shrink-0" aria-hidden="true" />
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
                        stroke="#0a8fb0"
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
