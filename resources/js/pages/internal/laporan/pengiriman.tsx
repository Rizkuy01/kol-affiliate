import { PeriodColumns, StatusBars, type PeriodBucket, type PeriodGrouping, type StatusBarItem } from '@/components/internal/dashboard/charts';
import ReportPage, { type ReportPageProps } from '@/components/internal/report/report-page';
import { NameCell, ReportTablePanel } from '@/components/internal/report/report-table';
import SectionCard from '@/components/section-card';
import StatCard from '@/components/stat-card';
import { Badge, type BadgeProps } from '@/components/ui/badge';
import { formatDateTime, formatNumber } from '@/lib/format';
import { Link } from '@inertiajs/react';
import { ArrowRight, ChartPie, Clock, PackageCheck, TrendingUp, TriangleAlert, Truck } from 'lucide-react';

interface CourierRow {
    key: string;
    label: string;
    total: number;
    delivered: number;
    problem: number;
    avg_days: number | null;
}

interface ProblemRow {
    ulid: string;
    reference_no: string;
    talent: string | null;
    courier: string | null;
    awb_number: string | null;
    status_label: string;
    status_badge: BadgeProps['variant'];
    stuck_days: number | null;
    last_status_changed_at: string | null;
}

interface Props extends ReportPageProps {
    stats: { total: number; delivered: number; in_progress: number; problem: number; avg_days: number | null; measured: number };
    statuses: StatusBarItem[];
    byCourier: CourierRow[];
    problems: { rows: ProblemRow[]; count: number; href: string };
    series: PeriodBucket[];
    grouping: PeriodGrouping;
    stuckDays: number;
}

function days(value: number | null): string {
    return value === null ? '—' : `${value.toLocaleString('id-ID', { maximumFractionDigits: 1 })} hari`;
}

/** RPT-03 Status pengiriman: sebaran status, daftar bermasalah, dan lama pengiriman. */
export default function ShipmentReport({ stats, statuses, byCourier, problems, series, grouping, stuckDays, ...page }: Props) {
    return (
        <ReportPage
            {...page}
            description="Sebaran status pengiriman, pengiriman bermasalah, dan rata-rata lama pengiriman."
            basis="Periode memakai tanggal kirim, atau tanggal dibuat untuk paket yang belum dikirim"
        >
            <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                <StatCard icon={Truck} label="Total pengiriman" value={stats.total} hint={`${formatNumber(stats.in_progress)} masih diproses`} />
                <StatCard icon={PackageCheck} label="Diterima talent" value={stats.delivered} tone="emerald" />
                <StatCard
                    icon={Clock}
                    label="Rata-rata lama kirim"
                    value={days(stats.avg_days)}
                    tone="sky"
                    hint={`Dari tanggal kirim ke diterima · ${formatNumber(stats.measured)} paket`}
                />
                <StatCard
                    icon={TriangleAlert}
                    label="Bermasalah"
                    value={stats.problem}
                    tone="rose"
                    hint={`Macet > ${stuckDays} hari, gagal, dikembalikan`}
                />
            </div>

            <div className="grid gap-4 lg:grid-cols-2">
                <SectionCard title="Sebaran status" icon={ChartPie} description="Klik untuk membuka daftar pengiriman">
                    <StatusBars items={statuses} caption="Pengiriman per status" />
                </SectionCard>
                <SectionCard title="Pengiriman per periode" icon={TrendingUp} tone="violet">
                    <PeriodColumns title="Paket dalam periode" total={stats.total} unit="paket" buckets={series} grouping={grouping} />
                </SectionCard>
            </div>

            <ReportTablePanel
                title="Per ekspedisi"
                icon={Truck}
                rows={byCourier}
                rowKey={(r) => r.key}
                minWidth={560}
                columns={[
                    { key: 'name', label: 'Ekspedisi', render: (r) => <NameCell label={r.label} /> },
                    { key: 'total', label: 'Paket', align: 'right', render: (r) => <span className="font-semibold">{formatNumber(r.total)}</span> },
                    { key: 'delivered', label: 'Diterima', align: 'right', render: (r) => formatNumber(r.delivered) },
                    { key: 'problem', label: 'Bermasalah', align: 'right', render: (r) => formatNumber(r.problem) },
                    { key: 'avg', label: 'Rata-rata lama', align: 'right', render: (r) => days(r.avg_days) },
                ]}
            />

            <ReportTablePanel
                title="Pengiriman bermasalah saat ini"
                icon={TriangleAlert}
                description="Kondisi terkini sesuai filter campaign & PIC, tidak dibatasi periode"
                rows={problems.rows}
                total={problems.count}
                rowKey={(r) => r.ulid}
                rowHref={(r) => route('internal.pengiriman.show', r.ulid)}
                empty="Tidak ada pengiriman bermasalah."
                minWidth={760}
                action={
                    <Link href={problems.href} className="text-label-md text-primary hover:text-primary-strong inline-flex items-center gap-1">
                        Buka daftar
                        <ArrowRight className="size-3.5" aria-hidden="true" />
                    </Link>
                }
                columns={[
                    {
                        key: 'ref',
                        label: 'Pengiriman',
                        render: (r) => (
                            <NameCell label={r.talent ?? '—'} sublabel={r.reference_no} mono href={route('internal.pengiriman.show', r.ulid)} />
                        ),
                    },
                    {
                        key: 'courier',
                        label: 'Ekspedisi',
                        render: (r) => (
                            <span className="block">
                                {r.courier ?? '—'}
                                {r.awb_number && <span className="text-body-sm text-on-surface-variant block font-mono">{r.awb_number}</span>}
                            </span>
                        ),
                    },
                    {
                        key: 'status',
                        label: 'Status',
                        render: (r) => (
                            <span className="flex flex-wrap items-center gap-1.5">
                                <Badge variant={r.status_badge} dot>
                                    {r.status_label}
                                </Badge>
                                {r.stuck_days !== null && <Badge variant="error">Macet {r.stuck_days} hari</Badge>}
                            </span>
                        ),
                    },
                    {
                        key: 'changed',
                        label: 'Status terakhir berubah',
                        className: 'whitespace-nowrap text-on-surface-variant',
                        render: (r) => formatDateTime(r.last_status_changed_at),
                    },
                ]}
            />
        </ReportPage>
    );
}
