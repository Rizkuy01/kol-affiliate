import ProductThumb from '@/components/internal/product/product-thumb';
import ReportPage, { type ReportPageProps } from '@/components/internal/report/report-page';
import { NameCell, ReportTablePanel, type ReportColumn } from '@/components/internal/report/report-table';
import StatCard from '@/components/stat-card';
import { formatNumber, formatRupiah } from '@/lib/format';
import { Link } from '@inertiajs/react';
import { Boxes, Handshake, Megaphone, Package, PackageCheck, UserRound, Wallet } from 'lucide-react';

interface Row {
    key: string;
    label: string;
    sublabel: string | null;
    href: string | null;
    cover_url?: string | null;
    secondary: number;
    quantity: number;
    total_value: number;
    delivered: number;
    collaborations: number;
}

interface Group {
    rows: Row[];
    count: number;
}

interface Props extends ReportPageProps {
    stats: {
        quantity: number;
        total_value: number;
        delivered: number;
        delivered_value: number;
        collaborations: number;
        talents: number;
        products: number;
    };
    byProduct: Group;
    byCampaign: Group;
    byTalent: Group;
}

function columns(secondaryLabel: string): ReportColumn<Row>[] {
    return [
        { key: 'quantity', label: 'Unit', align: 'right', render: (r) => formatNumber(r.quantity) },
        { key: 'delivered', label: 'Diterima', align: 'right', render: (r) => formatNumber(r.delivered) },
        { key: 'value', label: 'Nilai barter', align: 'right', render: (r) => <span className="font-semibold">{formatRupiah(r.total_value)}</span> },
        { key: 'collaborations', label: 'Kerja sama', align: 'right', render: (r) => formatNumber(r.collaborations) },
        { key: 'secondary', label: secondaryLabel, align: 'right', render: (r) => formatNumber(r.secondary) },
    ];
}

/** RPT-02 Rekap produk barter per produk, campaign, dan talent. */
export default function BarterReport({ stats, byProduct, byCampaign, byTalent, ...page }: Props) {
    const deliveredShare = stats.quantity > 0 ? Math.round((stats.delivered / stats.quantity) * 100) : 0;

    return (
        <ReportPage
            {...page}
            description="Kuantitas dan nilai produk barter per produk, campaign, dan talent. Kerja sama yang dibatalkan tidak dihitung."
            basis="Periode memakai tanggal kesepakatan kerja sama; nilai = unit × nilai satuan saat dialokasikan"
        >
            <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                <StatCard
                    icon={Wallet}
                    label="Nilai barter"
                    value={formatRupiah(stats.total_value)}
                    tone="emerald"
                    hint={`${formatNumber(stats.collaborations)} kerja sama`}
                />
                <StatCard icon={Boxes} label="Unit dialokasikan" value={stats.quantity} hint={`${formatNumber(stats.products)} jenis produk`} />
                <StatCard
                    icon={PackageCheck}
                    label="Unit sudah diterima talent"
                    value={stats.delivered}
                    tone="sky"
                    hint={`${deliveredShare}% unit · ${formatRupiah(stats.delivered_value)}`}
                />
                <StatCard icon={UserRound} label="Talent penerima" value={stats.talents} tone="violet" />
            </div>

            <ReportTablePanel
                title="Per produk"
                icon={Package}
                rows={byProduct.rows}
                total={byProduct.count}
                rowKey={(r) => r.key}
                rowHref={(r) => r.href}
                minWidth={760}
                columns={[
                    {
                        key: 'name',
                        label: 'Produk',
                        render: (r) => (
                            <Link href={r.href ?? '#'} className="group flex min-w-0 items-center gap-3">
                                <ProductThumb url={r.cover_url ?? null} />
                                <NameCell label={r.label} sublabel={r.sublabel} mono />
                            </Link>
                        ),
                    },
                    ...columns('Talent'),
                ]}
            />

            <div className="grid gap-4">
                <ReportTablePanel
                    title="Per campaign"
                    icon={Megaphone}
                    rows={byCampaign.rows}
                    total={byCampaign.count}
                    rowKey={(r) => r.key}
                    rowHref={(r) => r.href}
                    minWidth={680}
                    columns={[
                        { key: 'name', label: 'Campaign', render: (r) => <NameCell label={r.label} sublabel={r.sublabel} mono href={r.href} /> },
                        ...columns('Produk'),
                    ]}
                />
                <ReportTablePanel
                    title="Per talent"
                    icon={Handshake}
                    description="Diurutkan dari nilai barter terbesar"
                    rows={byTalent.rows}
                    total={byTalent.count}
                    rowKey={(r) => r.key}
                    rowHref={(r) => r.href}
                    minWidth={680}
                    columns={[{ key: 'name', label: 'Talent', render: (r) => <NameCell label={r.label} href={r.href} /> }, ...columns('Produk')]}
                />
            </div>
        </ReportPage>
    );
}
