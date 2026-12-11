import { StatusBars, type StatusBarItem } from '@/components/internal/dashboard/charts';
import ReportPage, { type ReportPageProps } from '@/components/internal/report/report-page';
import { formatPercent, NameCell, ReportTablePanel } from '@/components/internal/report/report-table';
import SectionCard from '@/components/section-card';
import StatCard from '@/components/stat-card';
import { Badge, type BadgeProps } from '@/components/ui/badge';
import { formatDate, formatNumber } from '@/lib/format';
import { Link } from '@inertiajs/react';
import { ArrowRight, CalendarClock, ChartPie, CircleCheck, FileVideo, Gauge, MonitorSmartphone, TriangleAlert } from 'lucide-react';

interface PlatformRow {
    key: string;
    label: string;
    total: number;
    published: number;
    on_time: number;
    late: number;
    on_time_rate: number | null;
}

interface LateRow {
    ulid: string;
    title: string;
    talent: string | null;
    platform: string | null;
    deadline: string;
    published_at: string | null;
    days_late: number | null;
    status_label: string;
    status_badge: BadgeProps['variant'];
}

interface Props extends ReportPageProps {
    stats: {
        total: number;
        published: number;
        on_time: number;
        late_published: number;
        overdue: number;
        open: number;
        cancelled: number;
        on_time_rate: number | null;
    };
    statuses: StatusBarItem[];
    byPlatform: PlatformRow[];
    late: { rows: LateRow[]; count: number; overdue_href: string };
}

/** RPT-04 Penyelesaian konten: status, ketepatan waktu tayang, dan daftar terlambat. */
export default function ContentReport({ stats, statuses, byPlatform, late, ...page }: Props) {
    const rate = stats.on_time_rate;

    return (
        <ReportPage
            {...page}
            description="Sebaran status konten, persentase tayang tepat waktu, dan konten yang terlambat."
            basis="Periode memakai deadline konten; tepat waktu = tanggal tayang ≤ deadline"
        >
            <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                <StatCard icon={FileVideo} label="Konten dengan deadline" value={stats.total} hint={`${formatNumber(stats.open)} belum tayang`} />
                <StatCard icon={CircleCheck} label="Sudah tayang" value={stats.published} tone="emerald" />
                <StatCard
                    icon={Gauge}
                    label="Tayang tepat waktu"
                    value={formatPercent(rate)}
                    tone="sky"
                    hint={`${formatNumber(stats.on_time)} dari ${formatNumber(stats.published)} konten tayang`}
                />
                <StatCard
                    icon={TriangleAlert}
                    label="Terlambat"
                    value={stats.late_published + stats.overdue}
                    tone="rose"
                    hint={`${formatNumber(stats.late_published)} tayang telat · ${formatNumber(stats.overdue)} lewat deadline`}
                />
            </div>

            <div className="grid gap-4 lg:grid-cols-[minmax(0,1fr)_minmax(0,1.2fr)]">
                <SectionCard title="Sebaran status" icon={ChartPie} description="Klik untuk membuka daftar konten">
                    <StatusBars items={statuses} caption="Konten per status" />
                </SectionCard>
                <ReportTablePanel
                    title="Per platform"
                    icon={MonitorSmartphone}
                    description="Tidak termasuk konten dibatalkan"
                    rows={byPlatform}
                    rowKey={(r) => r.key}
                    minWidth={520}
                    columns={[
                        { key: 'name', label: 'Platform', render: (r) => <NameCell label={r.label} /> },
                        {
                            key: 'total',
                            label: 'Konten',
                            align: 'right',
                            render: (r) => <span className="font-semibold">{formatNumber(r.total)}</span>,
                        },
                        { key: 'published', label: 'Tayang', align: 'right', render: (r) => formatNumber(r.published) },
                        { key: 'rate', label: 'Tepat waktu', align: 'right', render: (r) => formatPercent(r.on_time_rate) },
                        { key: 'late', label: 'Terlambat', align: 'right', render: (r) => formatNumber(r.late) },
                    ]}
                />
            </div>

            <ReportTablePanel
                title="Konten terlambat"
                icon={CalendarClock}
                description="Tayang melewati deadline, atau belum tayang padahal deadline sudah lewat"
                rows={late.rows}
                total={late.count}
                rowKey={(r) => r.ulid}
                rowHref={(r) => route('internal.konten.show', r.ulid)}
                empty="Tidak ada konten terlambat dalam periode ini."
                minWidth={760}
                action={
                    <Link href={late.overdue_href} className="text-label-md text-primary hover:text-primary-strong inline-flex items-center gap-1">
                        Yang lewat deadline
                        <ArrowRight className="size-3.5" aria-hidden="true" />
                    </Link>
                }
                columns={[
                    {
                        key: 'title',
                        label: 'Konten',
                        render: (r) => (
                            <NameCell
                                label={r.title}
                                sublabel={[r.talent, r.platform].filter(Boolean).join(' · ')}
                                href={route('internal.konten.show', r.ulid)}
                            />
                        ),
                    },
                    {
                        key: 'status',
                        label: 'Status',
                        render: (r) => (
                            <Badge variant={r.status_badge} dot>
                                {r.status_label}
                            </Badge>
                        ),
                    },
                    { key: 'deadline', label: 'Deadline', className: 'whitespace-nowrap', render: (r) => formatDate(r.deadline) },
                    { key: 'published', label: 'Tayang', className: 'whitespace-nowrap', render: (r) => formatDate(r.published_at) },
                    {
                        key: 'late',
                        label: 'Terlambat',
                        align: 'right',
                        render: (r) => (r.days_late === null ? '—' : <span className="text-error font-semibold">{r.days_late} hari</span>),
                    },
                ]}
            />
        </ReportPage>
    );
}
