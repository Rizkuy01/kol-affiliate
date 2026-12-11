import { PeriodColumns, StatusBars, type PeriodGrouping, type StatusBarItem } from '@/components/internal/dashboard/charts';
import DashboardFilterBar, { type DashboardFilterValues } from '@/components/internal/dashboard/dashboard-filter-bar';
import { MarkPaidDialog } from '@/components/internal/payment/payment-dialogs';
import TermTable from '@/components/internal/payment/term-table';
import SectionCard from '@/components/section-card';
import StatCard from '@/components/stat-card';
import { useCan } from '@/hooks/use-can';
import { formatDate, formatNumber, formatRupiah } from '@/lib/format';
import { type Option } from '@/types';
import { type PaymentTermRow } from '@/types/payment';
import { Link } from '@inertiajs/react';
import { ArrowRight, CalendarClock, ChartColumn, CircleDollarSign, FileClock, HandCoins, Receipt, Wallet, type LucideIcon } from 'lucide-react';
import { useState, type ReactNode } from 'react';

export interface FinanceData {
    stats: {
        unpaid_count: number;
        unpaid_amount: number;
        partial_count: number;
        partial_amount: number;
        outstanding_amount: number;
        outstanding_terms: number;
        overdue_amount: number;
        overdue_terms: number;
        paid_amount: number;
        paid_terms: number;
    };
    upcoming_terms: PaymentTermRow[];
    recent_payments: PaymentTermRow[];
    paid_period: { grouping: PeriodGrouping; series: { start: string; end: string; amount: number }[] };
    due_ahead: { start: string; end: string; amount: number }[];
    statuses: StatusBarItem[];
    links: { unpaid: string; partial: string; terms: string; overdue: string; history: string; history_period: string };
}

/** Dashboard Finance (FR-DSH-02, BR-DASH-03). */
export default function FinanceSection({
    data,
    filters,
    options,
}: {
    data: FinanceData;
    filters: DashboardFilterValues;
    options: { campaigns: Option[]; pics: Option[] };
}) {
    const can = useCan();
    const canMarkPaid = can('payments.mark_paid');
    const [paying, setPaying] = useState<PaymentTermRow | null>(null);
    const { stats, links } = data;

    return (
        <>
            <DashboardFilterBar filters={filters} campaigns={options.campaigns} pics={options.pics} />

            <div className="grid gap-3 sm:grid-cols-2 md:gap-4 xl:grid-cols-4">
                <StatLink href={links.unpaid}>
                    <StatCard
                        icon={FileClock}
                        label="Pengajuan belum dibayar"
                        value={stats.unpaid_count}
                        tone="amber"
                        hint={<span className="tabular">{formatRupiah(stats.unpaid_amount)}</span>}
                    />
                </StatLink>
                <StatLink href={links.partial}>
                    <StatCard
                        icon={HandCoins}
                        label="Dibayar sebagian"
                        value={stats.partial_count}
                        tone="sky"
                        hint={<span className="tabular">Sisa {formatRupiah(stats.partial_amount)}</span>}
                    />
                </StatLink>
                <StatLink href={stats.overdue_terms > 0 ? links.overdue : links.terms}>
                    <StatCard
                        icon={Wallet}
                        label="Sisa tagihan"
                        value={formatRupiah(stats.outstanding_amount)}
                        tone={stats.overdue_terms > 0 ? 'rose' : 'violet'}
                        hint={
                            stats.overdue_terms > 0 ? (
                                <span className="text-error tabular font-medium">
                                    {formatNumber(stats.overdue_terms)} termin lewat jatuh tempo · {formatRupiah(stats.overdue_amount)}
                                </span>
                            ) : (
                                `${formatNumber(stats.outstanding_terms)} termin, tidak ada yang lewat jatuh tempo`
                            )
                        }
                    />
                </StatLink>
                <StatLink href={links.history_period}>
                    <StatCard
                        icon={CircleDollarSign}
                        label="Dibayar dalam periode"
                        value={formatRupiah(stats.paid_amount)}
                        tone="emerald"
                        hint={`${formatNumber(stats.paid_terms)} termin · ${formatDate(filters.dari)} – ${formatDate(filters.sampai)}`}
                    />
                </StatLink>
            </div>

            <TablePanel
                title="Termin jatuh tempo terdekat"
                icon={CalendarClock}
                description="Belum dibayar, yang lewat jatuh tempo paling atas."
                href={links.terms}
                linkLabel="Semua termin"
            >
                {data.upcoming_terms.length === 0 ? (
                    <Empty>Tidak ada termin yang menunggu pembayaran.</Empty>
                ) : (
                    <TermTable terms={data.upcoming_terms} mode="unpaid" onMarkPaid={canMarkPaid ? setPaying : undefined} />
                )}
            </TablePanel>

            <div className="grid items-start gap-6 lg:grid-cols-[minmax(0,3fr)_minmax(0,2fr)]">
                <SectionCard title="Arus pembayaran" icon={ChartColumn} tone="emerald" description="Nominal per minggu atau bulan.">
                    <div className="flex flex-col gap-6">
                        <PeriodColumns
                            title="Dibayar dalam periode"
                            unit=""
                            total={stats.paid_amount}
                            format={formatRupiah}
                            grouping={data.paid_period.grouping}
                            buckets={data.paid_period.series.map((b) => ({ start: b.start, end: b.end, value: b.amount }))}
                        />
                        <PeriodColumns
                            title="Jatuh tempo 8 minggu ke depan"
                            unit=""
                            total={data.due_ahead.reduce((sum, b) => sum + b.amount, 0)}
                            format={formatRupiah}
                            grouping="week"
                            buckets={data.due_ahead.map((b) => ({ start: b.start, end: b.end, value: b.amount }))}
                        />
                    </div>
                </SectionCard>

                <SectionCard title="Status pengajuan" icon={Receipt} tone="amber" description="Semua pengajuan, tanpa batas periode.">
                    <StatusBars items={data.statuses} caption="Jumlah pengajuan pembayaran per status" />
                </SectionCard>
            </div>

            <TablePanel
                title="Pembayaran terakhir"
                icon={CircleDollarSign}
                description="Termin yang sudah ditandai dibayar, terbaru di atas."
                href={links.history}
                linkLabel="Riwayat pembayaran"
            >
                {data.recent_payments.length === 0 ? (
                    <Empty>Belum ada pembayaran yang dicatat.</Empty>
                ) : (
                    <TermTable terms={data.recent_payments} mode="paid" />
                )}
            </TablePanel>

            {canMarkPaid && (
                <MarkPaidDialog
                    term={paying ? { ...paying, context: `${paying.request.reference_no} · ${paying.request.collaboration.talent}` } : null}
                    onClose={() => setPaying(null)}
                />
            )}
        </>
    );
}

function TablePanel({
    title,
    icon: Icon,
    description,
    href,
    linkLabel,
    children,
}: {
    title: string;
    icon: LucideIcon;
    description: string;
    href: string;
    linkLabel: string;
    children: ReactNode;
}) {
    return (
        <section className="panel overflow-hidden">
            <div className="flex items-start justify-between gap-3 p-5 md:px-6">
                <div className="flex min-w-0 items-start gap-3">
                    <span
                        className="bg-primary-soft text-on-primary-soft inline-flex size-9 shrink-0 items-center justify-center rounded-xl"
                        aria-hidden="true"
                    >
                        <Icon className="size-[18px]" />
                    </span>
                    <div className="min-w-0 pt-0.5">
                        <h2 className="text-title-md text-on-surface">{title}</h2>
                        <p className="text-body-sm text-on-surface-variant mt-0.5">{description}</p>
                    </div>
                </div>
                <Link href={href} className="text-label-md text-primary hover:text-primary-strong inline-flex shrink-0 items-center gap-1 pt-1">
                    {linkLabel}
                    <ArrowRight className="size-3.5" aria-hidden="true" />
                </Link>
            </div>
            {children}
        </section>
    );
}

function Empty({ children }: { children: ReactNode }) {
    return <p className="text-body-md text-on-surface-variant border-outline-variant border-t px-6 py-10 text-center">{children}</p>;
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
