import { PeriodColumns, StatusBars, type PeriodBucket, type PeriodGrouping, type StatusBarItem } from '@/components/internal/dashboard/charts';
import ReportPage, { type ReportPageProps } from '@/components/internal/report/report-page';
import { NameCell, ReportTablePanel, type ReportColumn } from '@/components/internal/report/report-table';
import SectionCard from '@/components/section-card';
import StatCard from '@/components/stat-card';
import { formatNumber } from '@/lib/format';
import { MegaphoneIcon, UserIcon } from '@phosphor-icons/react';

interface GroupRow {
    key: string;
    label: string;
    sublabel: string | null;
    href: string;
    total: number;
    open: number;
    completed: number;
    cancelled: number;
}

interface Props extends ReportPageProps {
    stats: { total: number; open: number; completed: number; cancelled: number; kol: number; affiliate: number };
    statuses: StatusBarItem[];
    byCampaign: GroupRow[];
    byPic: GroupRow[];
    series: PeriodBucket[];
    grouping: PeriodGrouping;
}

const measureColumns: ReportColumn<GroupRow>[] = [
    { key: 'total', label: 'Total', align: 'right', render: (r) => <span className="font-semibold">{formatNumber(r.total)}</span> },
    { key: 'open', label: 'Berjalan', align: 'right', render: (r) => formatNumber(r.open) },
    { key: 'completed', label: 'Selesai', align: 'right', render: (r) => formatNumber(r.completed) },
    { key: 'cancelled', label: 'Dibatalkan', align: 'right', render: (r) => formatNumber(r.cancelled) },
];

/** RPT-01 Rekap kerja sama per status, campaign, PIC, dan periode. */
export default function CollaborationReport({ stats, statuses, byCampaign, byPic, series, grouping, ...page }: Props) {
    return (
        <ReportPage
            {...page}
            description="Jumlah kerja sama per status, campaign, PIC, dan periode."
            basis="Periode memakai tanggal kesepakatan, atau tanggal dibuat bila belum diisi"
        >
            <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                <StatCard
                    label="Total kerja sama"
                    value={stats.total}
                    hint={`${formatNumber(stats.kol)} KOL · ${formatNumber(stats.affiliate)} affiliate`}
                />
                <StatCard label="Masih berjalan" value={stats.open} hint="Disepakati, berjalan, atau ditunda" />
                <StatCard label="Selesai" value={stats.completed} />
                <StatCard label="Dibatalkan" value={stats.cancelled} />
            </div>

            <div className="grid gap-4 lg:grid-cols-2">
                <SectionCard title="Sebaran status" description="Klik untuk membuka daftar kerja sama">
                    <StatusBars items={statuses} caption="Kerja sama per status" />
                </SectionCard>
                <SectionCard title="Kerja sama baru">
                    <PeriodColumns title="Kerja sama dalam periode" total={stats.total} unit="kerja sama" buckets={series} grouping={grouping} />
                </SectionCard>
            </div>

            <div className="grid gap-4 xl:grid-cols-2">
                <ReportTablePanel
                    title="Per campaign"
                    icon={MegaphoneIcon}
                    rows={byCampaign}
                    rowKey={(r) => r.key}
                    rowHref={(r) => r.href}
                    minWidth={560}
                    columns={[
                        { key: 'name', label: 'Campaign', render: (r) => <NameCell label={r.label} sublabel={r.sublabel} mono href={r.href} /> },
                        ...measureColumns,
                    ]}
                />
                <ReportTablePanel
                    title="Per PIC"
                    icon={UserIcon}
                    rows={byPic}
                    rowKey={(r) => r.key}
                    rowHref={(r) => r.href}
                    minWidth={520}
                    columns={[{ key: 'name', label: 'PIC', render: (r) => <NameCell label={r.label} href={r.href} /> }, ...measureColumns]}
                />
            </div>
        </ReportPage>
    );
}
