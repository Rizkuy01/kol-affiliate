import ChartPanel, { ChartTable } from '@/components/charts/chart-panel';
import ColumnChart from '@/components/charts/column-chart';
import SegmentedBar from '@/components/charts/segmented-bar';
import { FilterCard, FilterSelect } from '@/components/internal/list-filter-controls';
import PaymentRequestList from '@/components/internal/payment/payment-request-list';
import PresetFilterChip, { type PresetFilter } from '@/components/internal/preset-filter-chip';
import ExportMenu from '@/components/internal/report/export-menu';
import PageHeader from '@/components/page-header';
import Pagination from '@/components/pagination';
import SegmentedTabs from '@/components/segmented-tabs';
import StatCard from '@/components/stat-card';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { useListFilters } from '@/hooks/use-list-filters';
import InternalLayout from '@/layouts/internal-layout';
import { CHART_COLORS, CHART_TEXT } from '@/lib/chart';
import { formatNumber, formatRupiah } from '@/lib/format';
import { type Option, type Paginated } from '@/types';
import { type PaymentRequestSummary } from '@/types/payment';
import { Head, Link } from '@inertiajs/react';
import { MagnifyingGlassIcon, XIcon } from '@phosphor-icons/react';
import { type FormEventHandler } from 'react';

interface Filters {
    cari: string;
    status: string;
    jenis: string;
    jatuh_tempo: string;
    dari: string;
    sampai: string;
    campaign: string;
    pic: string;
}

interface Props {
    presetFilter: PresetFilter | null;
    requests: Paginated<PaymentRequestSummary>;
    filters: Filters;
    summary: { unpaid: number; partially_paid: number; outstanding: number; overdue_terms: number };
    charts: {
        monthly: { month: string; label: string; paid: number; unpaid: number }[];
        statuses: { value: string; label: string; count: number }[];
    };
    statuses: Option[];
    types: Option[];
    campaigns: Option[];
    pics: Option[];
}

const STATUS_COLORS: Record<string, { color: string; textColor: string }> = {
    unpaid: { color: CHART_COLORS.warning, textColor: CHART_TEXT.onLight },
    partially_paid: { color: CHART_COLORS.primary, textColor: CHART_TEXT.onDark },
    paid: { color: CHART_COLORS.success, textColor: CHART_TEXT.onDark },
    cancelled: { color: CHART_COLORS.muted, textColor: CHART_TEXT.onLight },
};

const MONTHLY_SERIES = [
    { key: 'paid', label: 'Sudah dibayar', color: CHART_COLORS.primary },
    { key: 'unpaid', label: 'Belum dibayar', color: CHART_COLORS.primaryLight },
];

const DUE_OPTIONS: Option[] = [
    { value: 'lewat', label: 'Lewat jatuh tempo' },
    { value: '7hari', label: 'Jatuh tempo ≤ 7 hari' },
];

/** Daftar pengajuan pembayaran (FR-PAY-11). Pengajuan baru dibuat dari tab Pembayaran kerja sama. */
export default function PaymentRequestIndex({ requests, filters, presetFilter, summary, charts, statuses, types, campaigns, pics }: Props) {
    const { form, setFilter, setFilters, setSearch, apply } = useListFilters<Filters>(route('internal.keuangan.pengajuan.index'), filters);

    const submitSearch: FormEventHandler = (e) => {
        e.preventDefault();
        apply();
    };

    const hasFilters = Object.values(filters).some((value) => value !== '');
    const hasPeriod = form.dari !== '' || form.sampai !== '';

    return (
        <InternalLayout breadcrumbs={[{ title: 'Keuangan' }, { title: 'Pengajuan' }]}>
            <Head title="Pengajuan pembayaran" />

            <PageHeader
                title="Pengajuan pembayaran"
                description="Semua pengajuan pembayaran ke talent. Pengajuan baru dibuat Admin dari tab Pembayaran di detail kerja sama."
                actions={<ExportMenu routeName="internal.keuangan.pengajuan.export" />}
            />

            <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                <FilterCard
                    active={form.status === 'unpaid'}
                    onClick={() => setFilter('status', form.status === 'unpaid' ? '' : 'unpaid')}
                    card={<StatCard label="Belum dibayar" value={summary.unpaid} hint="Pengajuan tanpa termin dibayar" />}
                />
                <FilterCard
                    active={form.status === 'partially_paid'}
                    onClick={() => setFilter('status', form.status === 'partially_paid' ? '' : 'partially_paid')}
                    card={<StatCard label="Dibayar sebagian" value={summary.partially_paid} hint="Masih ada termin tersisa" />}
                />
                <StatCard label="Sisa belum dibayar" value={formatRupiah(summary.outstanding)} hint="Total termin belum dibayar" />
                <FilterCard
                    active={form.jatuh_tempo === 'lewat'}
                    onClick={() => setFilter('jatuh_tempo', form.jatuh_tempo === 'lewat' ? '' : 'lewat')}
                    card={<StatCard label="Termin lewat jatuh tempo" value={summary.overdue_terms} hint="Perlu segera dibayar" />}
                />
            </div>

            <div className="grid gap-4 lg:grid-cols-3">
                <ChartPanel
                    className="lg:col-span-2"
                    title="Nilai pengajuan per bulan"
                    description="Total termin menurut bulan pengajuan dibuat, 6 bulan terakhir. Pengajuan dibatalkan tidak dihitung."
                    empty={charts.monthly.every((m) => m.paid + m.unpaid === 0) ? 'Belum ada pengajuan dalam 6 bulan terakhir.' : null}
                    table={
                        <ChartTable
                            head={['Bulan', 'Sudah dibayar', 'Belum dibayar', 'Total']}
                            rows={charts.monthly.map((m) => [m.label, formatRupiah(m.paid), formatRupiah(m.unpaid), formatRupiah(m.paid + m.unpaid)])}
                        />
                    }
                >
                    <ColumnChart data={charts.monthly} series={MONTHLY_SERIES} />
                </ChartPanel>
                <ChartPanel
                    title="Status pengajuan"
                    description="Semua pengajuan. Klik status untuk menyaring daftar."
                    empty={charts.statuses.every((s) => s.count === 0) ? 'Belum ada pengajuan.' : null}
                    table={<ChartTable head={['Status', 'Jumlah']} rows={charts.statuses.map((s) => [s.label, formatNumber(s.count)])} />}
                >
                    <SegmentedBar
                        unit="pengajuan"
                        segments={charts.statuses.map((s) => ({ key: s.value, label: s.label, value: s.count, ...STATUS_COLORS[s.value] }))}
                        activeKey={form.status || undefined}
                        onSelect={(key) => setFilter('status', key)}
                    />
                </ChartPanel>
            </div>

            <PresetFilterChip filter={presetFilter} />

            <section className="panel overflow-hidden">
                <div className="p-4 md:p-5">
                    <SegmentedTabs
                        label="Status pengajuan"
                        options={[{ value: '', label: 'Semua' }, ...statuses]}
                        value={form.status}
                        onChange={(v) => setFilter('status', v)}
                        className="self-start"
                    />
                </div>

                <form onSubmit={submitSearch} className="grid gap-3 px-4 pb-4 md:grid-cols-2 md:px-5 xl:grid-cols-[1fr_auto_190px_190px]">
                    <div className="md:col-span-2 xl:col-span-1">
                        <Label htmlFor="cari" className="sr-only">
                            Cari pengajuan
                        </Label>
                        <div className="relative">
                            <MagnifyingGlassIcon
                                className="text-on-surface-variant absolute top-1/2 left-3 size-4 -translate-y-1/2"
                                aria-hidden="true"
                            />
                            <Input
                                id="cari"
                                type="search"
                                placeholder="Cari nomor pengajuan, talent, penerima, atau kerja sama"
                                className="pl-9"
                                value={form.cari}
                                onChange={(e) => setSearch('cari', e.target.value)}
                            />
                        </div>
                    </div>
                    <fieldset className="flex items-center gap-2">
                        <legend className="sr-only">Tanggal pengajuan</legend>
                        <Label htmlFor="dari" className="sr-only">
                            Diajukan dari tanggal
                        </Label>
                        <Input id="dari" type="date" className="w-[150px]" value={form.dari} onChange={(e) => setFilter('dari', e.target.value)} />
                        <span className="text-on-surface-variant text-body-md">–</span>
                        <Label htmlFor="sampai" className="sr-only">
                            Sampai tanggal
                        </Label>
                        <Input
                            id="sampai"
                            type="date"
                            className="w-[150px]"
                            value={form.sampai}
                            min={form.dari || undefined}
                            onChange={(e) => setFilter('sampai', e.target.value)}
                        />
                        {hasPeriod && (
                            <Button
                                type="button"
                                variant="ghost"
                                size="icon"
                                aria-label="Hapus filter tanggal"
                                onClick={() => setFilters({ dari: '', sampai: '' })}
                            >
                                <XIcon />
                            </Button>
                        )}
                    </fieldset>
                    <FilterSelect
                        id="jenis"
                        label="Jenis pembayaran"
                        placeholder="Semua jenis"
                        value={form.jenis}
                        options={types}
                        onChange={(v) => setFilter('jenis', v)}
                    />
                    <FilterSelect
                        id="jatuh_tempo"
                        label="Jatuh tempo"
                        placeholder="Semua jatuh tempo"
                        value={form.jatuh_tempo}
                        options={DUE_OPTIONS}
                        onChange={(v) => setFilter('jatuh_tempo', v)}
                    />
                    <FilterSelect
                        id="campaign"
                        label="Campaign"
                        placeholder="Semua campaign"
                        value={form.campaign}
                        options={campaigns}
                        onChange={(v) => setFilter('campaign', v)}
                    />
                    <FilterSelect
                        id="pic"
                        label="PIC"
                        placeholder="Semua PIC"
                        value={form.pic}
                        options={pics}
                        onChange={(v) => setFilter('pic', v)}
                    />
                </form>

                {requests.data.length === 0 ? (
                    <div className="border-outline-variant border-t px-6 py-12 text-center">
                        <p className="text-title-md text-on-surface">{hasFilters ? 'Tidak ada pengajuan yang cocok' : 'Belum ada pengajuan'}</p>
                        <p className="text-body-md text-on-surface-variant mt-1">
                            {hasFilters ? (
                                'Ubah kata kunci atau filter pencarian.'
                            ) : (
                                <>
                                    Pengajuan dibuat dari tab Pembayaran di{' '}
                                    <Link href={route('internal.collaboration.index')} className="text-primary font-medium hover:underline">
                                        detail kerja sama
                                    </Link>
                                    .
                                </>
                            )}
                        </p>
                    </div>
                ) : (
                    <PaymentRequestList requests={requests.data} showCollaboration />
                )}

                <div className="border-outline-variant border-t px-5 py-3.5">
                    <Pagination meta={requests} />
                </div>
            </section>
        </InternalLayout>
    );
}
