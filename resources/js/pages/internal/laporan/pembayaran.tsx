import { PeriodColumns, StatusBars, type PeriodBucket, type PeriodGrouping, type StatusBarItem } from '@/components/internal/dashboard/charts';
import ReportPage, { type ReportPageProps } from '@/components/internal/report/report-page';
import { NameCell, ReportTablePanel } from '@/components/internal/report/report-table';
import SectionCard from '@/components/section-card';
import StatCard from '@/components/stat-card';
import { formatDate, formatNumber, formatRupiah } from '@/lib/format';
import { Link } from '@inertiajs/react';
import { ArrowRight, Banknote, CalendarX, ChartPie, HandCoins, Receipt, TrendingUp, Wallet } from 'lucide-react';

interface TypeRow {
    key: string;
    label: string;
    count: number;
    amount: number;
    paid: number;
    outstanding: number;
}

interface OverdueRow {
    key: string;
    request_ulid: string | null;
    reference_no: string | null;
    talent: string | null;
    name: string;
    amount: number;
    due_date: string | null;
    days_overdue: number;
}

interface Props extends ReportPageProps {
    stats: {
        count: number;
        submitted_amount: number;
        paid_amount: number;
        outstanding_amount: number;
        overdue_amount: number;
        overdue_terms: number;
        cancelled: number;
    };
    statuses: (StatusBarItem & { amount: number })[];
    byType: TypeRow[];
    overdue: { rows: OverdueRow[]; count: number; href: string };
    paidSeries: PeriodBucket[];
    grouping: PeriodGrouping;
}

/** RPT-05 Pengajuan & pembayaran: status, total diajukan/dibayar/sisa, dan termin lewat jatuh tempo. */
export default function PaymentReport({ stats, statuses, byType, overdue, paidSeries, grouping, ...page }: Props) {
    const paidTotal = paidSeries.reduce((sum, b) => sum + b.value, 0);

    return (
        <ReportPage
            {...page}
            description="Pengajuan pembayaran per status beserta total diajukan, dibayar, dan sisa, serta termin yang lewat jatuh tempo."
            basis="Periode memakai tanggal pengajuan dibuat; pengajuan dibatalkan tidak dihitung dalam total"
        >
            <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                <StatCard
                    icon={Receipt}
                    label="Total diajukan"
                    value={formatRupiah(stats.submitted_amount)}
                    hint={`${formatNumber(stats.count)} pengajuan · ${formatNumber(stats.cancelled)} dibatalkan`}
                />
                <StatCard icon={HandCoins} label="Sudah dibayar" value={formatRupiah(stats.paid_amount)} tone="emerald" />
                <StatCard icon={Wallet} label="Sisa belum dibayar" value={formatRupiah(stats.outstanding_amount)} tone="amber" />
                <StatCard
                    icon={CalendarX}
                    label="Lewat jatuh tempo"
                    value={formatRupiah(stats.overdue_amount)}
                    tone="rose"
                    hint={`${formatNumber(stats.overdue_terms)} termin`}
                />
            </div>

            <div className="grid gap-4 lg:grid-cols-2">
                <SectionCard title="Sebaran status" icon={ChartPie} description="Jumlah pengajuan · klik untuk membuka daftar">
                    <StatusBars items={statuses} caption="Pengajuan per status" />
                </SectionCard>
                <SectionCard
                    title="Pembayaran per periode"
                    icon={TrendingUp}
                    tone="emerald"
                    description="Termin yang dibayar dalam periode, menurut tanggal bayar"
                >
                    <PeriodColumns title="Dibayar" total={paidTotal} unit="" buckets={paidSeries} grouping={grouping} format={formatRupiah} />
                </SectionCard>
            </div>

            <ReportTablePanel
                title="Per jenis pembayaran"
                icon={Banknote}
                description="Tidak termasuk pengajuan dibatalkan"
                rows={byType}
                rowKey={(r) => r.key}
                minWidth={640}
                columns={[
                    { key: 'name', label: 'Jenis', render: (r) => <NameCell label={r.label} /> },
                    { key: 'count', label: 'Pengajuan', align: 'right', render: (r) => formatNumber(r.count) },
                    {
                        key: 'amount',
                        label: 'Diajukan',
                        align: 'right',
                        render: (r) => <span className="font-semibold">{formatRupiah(r.amount)}</span>,
                    },
                    { key: 'paid', label: 'Dibayar', align: 'right', render: (r) => formatRupiah(r.paid) },
                    { key: 'outstanding', label: 'Sisa', align: 'right', render: (r) => formatRupiah(r.outstanding) },
                ]}
            />

            <ReportTablePanel
                title="Termin lewat jatuh tempo"
                icon={CalendarX}
                description="Dari pengajuan dalam periode yang belum lunas"
                rows={overdue.rows}
                total={overdue.count}
                rowKey={(r) => r.key}
                rowHref={(r) => (r.request_ulid ? route('internal.keuangan.pengajuan.show', r.request_ulid) : null)}
                empty="Tidak ada termin yang lewat jatuh tempo."
                minWidth={680}
                action={
                    <Link href={overdue.href} className="text-label-md text-primary hover:text-primary-strong inline-flex items-center gap-1">
                        Buka daftar
                        <ArrowRight className="size-3.5" aria-hidden="true" />
                    </Link>
                }
                columns={[
                    {
                        key: 'ref',
                        label: 'Pengajuan',
                        render: (r) => (
                            <NameCell
                                label={r.talent ?? '—'}
                                sublabel={r.reference_no}
                                mono
                                href={r.request_ulid ? route('internal.keuangan.pengajuan.show', r.request_ulid) : null}
                            />
                        ),
                    },
                    { key: 'term', label: 'Termin', render: (r) => r.name },
                    { key: 'due', label: 'Jatuh tempo', className: 'whitespace-nowrap', render: (r) => formatDate(r.due_date) },
                    {
                        key: 'days',
                        label: 'Terlambat',
                        align: 'right',
                        render: (r) => <span className="text-error font-semibold">{r.days_overdue} hari</span>,
                    },
                    {
                        key: 'amount',
                        label: 'Nominal',
                        align: 'right',
                        render: (r) => <span className="font-semibold">{formatRupiah(r.amount)}</span>,
                    },
                ]}
            />
        </ReportPage>
    );
}
