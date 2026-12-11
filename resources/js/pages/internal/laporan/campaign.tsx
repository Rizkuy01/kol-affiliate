import ReportPage, { type ReportPageProps } from '@/components/internal/report/report-page';
import { formatPercent, NameCell, ReportTablePanel } from '@/components/internal/report/report-table';
import StatCard from '@/components/stat-card';
import { Badge, type BadgeProps } from '@/components/ui/badge';
import { formatDate, formatNumber, formatRupiah } from '@/lib/format';
import { FileVideo, HandCoins, Megaphone, Wallet } from 'lucide-react';

interface Row {
    ulid: string;
    code: string;
    name: string;
    status_label: string;
    status_badge: BadgeProps['variant'];
    start_date: string;
    end_date: string;
    pic: string | null;
    talents: number;
    collaborations: number;
    barter_value: number;
    payment_amount: number;
    paid_amount: number;
    deliverables: number;
    published: number;
    progress: number | null;
    href: string;
}

interface Props extends ReportPageProps {
    stats: {
        campaigns: number;
        active: number;
        collaborations: number;
        barter_value: number;
        payment_amount: number;
        paid_amount: number;
        deliverables: number;
        published: number;
        progress: number | null;
    };
    rows: Row[];
}

/** Bilah progres tipis; angka tetap tampil sebagai teks. */
function Progress({ value, published, total }: { value: number | null; published: number; total: number }) {
    return (
        <span className="flex min-w-32 items-center justify-end gap-2.5">
            <span className="bg-surface-container-low h-2 w-16 overflow-hidden rounded-full" aria-hidden="true">
                {value !== null && value > 0 && (
                    <span className="block h-full rounded-full" style={{ width: `${value * 100}%`, backgroundColor: '#0a8fb0' }} />
                )}
            </span>
            <span className="tabular w-16 text-right" title={`${published} dari ${total} konten tayang`}>
                {formatPercent(value)}
            </span>
        </span>
    );
}

/** RPT-06 Ringkasan campaign: talent, kerja sama, nilai barter, pembayaran, dan progres konten. */
export default function CampaignReport({ stats, rows, ...page }: Props) {
    return (
        <ReportPage
            {...page}
            description="Ringkasan per campaign: talent, kerja sama, nilai barter, pembayaran, dan progres konten."
            basis="Campaign yang tanggal berjalannya bersinggungan dengan periode; kerja sama dibatalkan tidak dihitung"
        >
            <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                <StatCard
                    icon={Megaphone}
                    label="Campaign"
                    value={stats.campaigns}
                    hint={`${formatNumber(stats.active)} aktif · ${formatNumber(stats.collaborations)} kerja sama`}
                />
                <StatCard icon={Wallet} label="Nilai barter" value={formatRupiah(stats.barter_value)} tone="emerald" />
                <StatCard
                    icon={HandCoins}
                    label="Pembayaran diajukan"
                    value={formatRupiah(stats.payment_amount)}
                    tone="amber"
                    hint={`${formatRupiah(stats.paid_amount)} sudah dibayar`}
                />
                <StatCard
                    icon={FileVideo}
                    label="Progres konten"
                    value={formatPercent(stats.progress)}
                    tone="sky"
                    hint={`${formatNumber(stats.published)} dari ${formatNumber(stats.deliverables)} konten tayang`}
                />
            </div>

            <ReportTablePanel
                title="Per campaign"
                icon={Megaphone}
                rows={rows}
                rowKey={(r) => r.ulid}
                rowHref={(r) => r.href}
                empty="Tidak ada campaign yang berjalan dalam periode ini."
                minWidth={1080}
                columns={[
                    {
                        key: 'name',
                        label: 'Campaign',
                        render: (r) => (
                            <span className="block min-w-48">
                                <NameCell label={r.name} sublabel={r.code} mono href={r.href} />
                                <span className="text-body-sm text-on-surface-variant mt-1 flex flex-wrap items-center gap-x-2 gap-y-1">
                                    <Badge variant={r.status_badge} dot>
                                        {r.status_label}
                                    </Badge>
                                    {formatDate(r.start_date)} – {formatDate(r.end_date)}
                                </span>
                            </span>
                        ),
                    },
                    { key: 'talents', label: 'Talent', align: 'right', render: (r) => formatNumber(r.talents) },
                    { key: 'collaborations', label: 'Kerja sama', align: 'right', render: (r) => formatNumber(r.collaborations) },
                    { key: 'barter', label: 'Nilai barter', align: 'right', render: (r) => formatRupiah(r.barter_value) },
                    {
                        key: 'payment',
                        label: 'Pembayaran',
                        align: 'right',
                        render: (r) => <span className="font-semibold">{formatRupiah(r.payment_amount)}</span>,
                    },
                    { key: 'paid', label: 'Dibayar', align: 'right', render: (r) => formatRupiah(r.paid_amount) },
                    {
                        key: 'progress',
                        label: 'Konten tayang',
                        align: 'right',
                        render: (r) => <Progress value={r.progress} published={r.published} total={r.deliverables} />,
                    },
                ]}
            />
        </ReportPage>
    );
}
