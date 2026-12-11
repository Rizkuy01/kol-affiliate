import ReportPage, { type ReportPageProps } from '@/components/internal/report/report-page';
import { formatPercent, NameCell, ReportTablePanel } from '@/components/internal/report/report-table';
import Pagination from '@/components/pagination';
import SegmentedTabs from '@/components/segmented-tabs';
import StatCard from '@/components/stat-card';
import { Badge, type BadgeProps } from '@/components/ui/badge';
import { formatDateTime, formatNumber } from '@/lib/format';
import { type Paginated } from '@/types';
import { router } from '@inertiajs/react';
import { MailCheck, UserCheck, UserRound, Users } from 'lucide-react';

interface Row {
    ulid: string;
    name: string;
    email: string | null;
    type: string | null;
    portal_status: string;
    portal_label: string;
    portal_badge: BadgeProps['variant'];
    invited_at: string | null;
    expires_at: string | null;
    activated_at: string | null;
    last_login_at: string | null;
}

interface Props extends ReportPageProps {
    stats: { total: number; invited: number; activated: number; activation_rate: number | null };
    statuses: { value: string; label: string; count: number }[];
    status: string;
    rows: Paginated<Row>;
}

/** RPT-07 Aktivasi portal talent: status akun portal tiap talent. */
export default function PortalReport({ stats, statuses, status, rows, ...page }: Props) {
    const count = (value: string) => statuses.find((s) => s.value === value)?.count ?? 0;

    return (
        <ReportPage
            {...page}
            description="Status akun portal tiap talent: belum diundang, menunggu aktivasi, kedaluwarsa, atau aktif."
            exportParams={{ status }}
        >
            <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                <StatCard icon={Users} label="Total talent" value={stats.total} hint={`${formatNumber(count('not_invited'))} belum diundang`} />
                <StatCard icon={MailCheck} label="Sudah diundang" value={stats.invited} tone="violet" />
                <StatCard
                    icon={UserCheck}
                    label="Akun aktif"
                    value={count('active')}
                    tone="emerald"
                    hint={`${formatNumber(count('inactive'))} nonaktif`}
                />
                <StatCard
                    icon={UserRound}
                    label="Tingkat aktivasi"
                    value={formatPercent(stats.activation_rate)}
                    tone="sky"
                    hint={`${formatNumber(count('invited'))} menunggu · ${formatNumber(count('expired'))} kedaluwarsa`}
                />
            </div>

            <SegmentedTabs
                label="Saring status portal"
                options={[
                    { value: '', label: `Semua (${formatNumber(stats.total)})` },
                    ...statuses.map((s) => ({ value: s.value, label: `${s.label} (${formatNumber(s.count)})` })),
                ]}
                value={status}
                onChange={(value) =>
                    router.get(route('internal.laporan.portal-talent'), value ? { status: value } : {}, {
                        preserveScroll: true,
                        preserveState: true,
                        replace: true,
                    })
                }
                className="self-start overflow-x-auto"
            />

            <ReportTablePanel
                title="Daftar talent"
                icon={Users}
                rows={rows.data}
                rowKey={(r) => r.ulid}
                rowHref={(r) => route('internal.talent.show', r.ulid)}
                empty="Tidak ada talent dengan status ini."
                minWidth={880}
                footer={<Pagination meta={rows} />}
                columns={[
                    {
                        key: 'name',
                        label: 'Talent',
                        render: (r) => <NameCell label={r.name} sublabel={r.email} href={route('internal.talent.show', r.ulid)} />,
                    },
                    { key: 'type', label: 'Tipe', className: 'whitespace-nowrap', render: (r) => r.type ?? '—' },
                    {
                        key: 'status',
                        label: 'Status portal',
                        render: (r) => (
                            <Badge variant={r.portal_badge} dot>
                                {r.portal_label}
                            </Badge>
                        ),
                    },
                    {
                        key: 'invited',
                        label: 'Diundang',
                        className: 'whitespace-nowrap text-on-surface-variant',
                        render: (r) => formatDateTime(r.invited_at),
                    },
                    {
                        key: 'activity',
                        label: 'Aktivasi / login terakhir',
                        className: 'whitespace-nowrap text-on-surface-variant',
                        render: (r) =>
                            r.activated_at
                                ? `${formatDateTime(r.activated_at)}${r.last_login_at ? ` · login ${formatDateTime(r.last_login_at)}` : ''}`
                                : r.expires_at
                                  ? `Berlaku s.d. ${formatDateTime(r.expires_at)}`
                                  : '—',
                    },
                ]}
            />
        </ReportPage>
    );
}
