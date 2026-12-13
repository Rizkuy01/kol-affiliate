import BreakdownBars from '@/components/charts/breakdown-bars';
import ChartPanel, { ChartTable } from '@/components/charts/chart-panel';
import ColumnChart from '@/components/charts/column-chart';
import { FilterSelect } from '@/components/internal/list-filter-controls';
import TermTable from '@/components/internal/payment/term-table';
import ExportMenu from '@/components/internal/report/export-menu';
import PageHeader from '@/components/page-header';
import Pagination from '@/components/pagination';
import StatCard from '@/components/stat-card';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { useListFilters } from '@/hooks/use-list-filters';
import InternalLayout from '@/layouts/internal-layout';
import { CHART_COLORS, formatRupiahCompact } from '@/lib/chart';
import { formatNumber, formatRupiah } from '@/lib/format';
import { type Option, type Paginated } from '@/types';
import { type PaymentTermRow } from '@/types/payment';
import { Head } from '@inertiajs/react';
import { MagnifyingGlassIcon, XIcon } from '@phosphor-icons/react';
import { type FormEventHandler } from 'react';

interface Filters {
    cari: string;
    jenis: string;
    dari: string;
    sampai: string;
    campaign: string;
    pic: string;
}

interface Props {
    terms: Paginated<PaymentTermRow>;
    filters: Filters;
    summary: { count: number; amount: number };
    charts: {
        months: { month: string; label: string; amount: number; count: number }[];
        truncated: boolean;
        byType: { id: number | null; label: string; count: number; amount: number }[];
    };
    types: Option[];
    campaigns: Option[];
    pics: Option[];
}

/** Riwayat pembayaran: termin yang sudah dibayar beserta referensi dan bukti transfer. */
export default function PaymentHistory({ terms, filters, summary, charts, types, campaigns, pics }: Props) {
    const { form, setFilter, setFilters, setSearch, apply } = useListFilters<Filters>(route('internal.keuangan.riwayat'), filters);

    const submitSearch: FormEventHandler = (e) => {
        e.preventDefault();
        apply();
    };

    const hasFilters = Object.values(filters).some((value) => value !== '');
    const hasPeriod = form.dari !== '' || form.sampai !== '';

    return (
        <InternalLayout breadcrumbs={[{ title: 'Keuangan' }, { title: 'Riwayat pembayaran' }]}>
            <Head title="Riwayat pembayaran" />

            <PageHeader
                title="Riwayat pembayaran"
                description="Termin yang sudah dibayar Finance, terbaru lebih dulu."
                actions={<ExportMenu routeName="internal.keuangan.riwayat.export" />}
            />

            <div className="grid gap-4 sm:grid-cols-2">
                <StatCard
                    label={hasPeriod ? 'Dibayar pada periode ini' : 'Total dibayar'}
                    value={formatRupiah(summary.amount)}
                    hint={`${formatNumber(summary.count)} termin${hasFilters ? ' sesuai filter' : ''}`}
                />
            </div>

            <div className="grid gap-4 lg:grid-cols-3">
                <ChartPanel
                    className="lg:col-span-2"
                    title="Dibayar per bulan"
                    description={
                        hasPeriod
                            ? `Menurut tanggal bayar dalam periode yang dipilih${charts.truncated ? ', 24 bulan terakhir saja' : ''}.`
                            : 'Menurut tanggal bayar, 12 bulan terakhir.'
                    }
                    empty={charts.months.every((m) => m.amount === 0) ? 'Belum ada pembayaran pada rentang ini.' : null}
                    table={
                        <ChartTable
                            head={['Bulan', 'Termin', 'Nominal']}
                            rows={charts.months.map((m) => [m.label, formatNumber(m.count), formatRupiah(m.amount)])}
                        />
                    }
                >
                    <ColumnChart
                        data={charts.months}
                        series={[{ key: 'amount', label: 'Dibayar', color: CHART_COLORS.primary }]}
                        detail={(d) => `${formatNumber(Number(d.count))} termin`}
                    />
                </ChartPanel>
                <ChartPanel
                    title="Per jenis pembayaran"
                    description="Klik baris untuk menyaring."
                    empty={charts.byType.length === 0 ? 'Belum ada pembayaran.' : null}
                    table={
                        <ChartTable
                            head={['Jenis', 'Termin', 'Nominal']}
                            rows={charts.byType.map((t) => [t.label, formatNumber(t.count), formatRupiah(t.amount)])}
                        />
                    }
                >
                    <BreakdownBars
                        label="Nominal dibayar per jenis pembayaran"
                        items={charts.byType.map((t) => ({
                            key: String(t.id ?? 'lainnya'),
                            label: t.label,
                            value: t.amount,
                            display: formatRupiahCompact(t.amount),
                            hint: `${formatNumber(t.count)} termin`,
                            color: CHART_COLORS.primary,
                            active: t.id !== null && form.jenis === String(t.id),
                            onSelect: t.id !== null ? () => setFilter('jenis', form.jenis === String(t.id) ? '' : String(t.id)) : undefined,
                        }))}
                    />
                </ChartPanel>
            </div>

            <section className="panel overflow-hidden">
                <form onSubmit={submitSearch} className="grid gap-3 p-4 md:grid-cols-2 md:p-5 xl:grid-cols-[1fr_auto_200px]">
                    <div className="md:col-span-2 xl:col-span-1">
                        <Label htmlFor="cari" className="sr-only">
                            Cari pembayaran
                        </Label>
                        <div className="relative">
                            <MagnifyingGlassIcon
                                className="text-on-surface-variant absolute top-1/2 left-3 size-4 -translate-y-1/2"
                                aria-hidden="true"
                            />
                            <Input
                                id="cari"
                                type="search"
                                placeholder="Cari termin, referensi transfer, nomor pengajuan, atau talent"
                                className="pl-9"
                                value={form.cari}
                                onChange={(e) => setSearch('cari', e.target.value)}
                            />
                        </div>
                    </div>
                    <fieldset className="flex items-center gap-2">
                        <legend className="sr-only">Tanggal bayar</legend>
                        <Label htmlFor="dari" className="sr-only">
                            Dibayar dari tanggal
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

                {terms.data.length === 0 ? (
                    <div className="border-outline-variant border-t px-6 py-12 text-center">
                        <p className="text-title-md text-on-surface">{hasFilters ? 'Tidak ada pembayaran yang cocok' : 'Belum ada pembayaran'}</p>
                        <p className="text-body-md text-on-surface-variant mt-1">
                            {hasFilters ? 'Ubah kata kunci atau filter pencarian.' : 'Termin yang ditandai dibayar Finance akan tampil di sini.'}
                        </p>
                    </div>
                ) : (
                    <TermTable terms={terms.data} mode="paid" />
                )}

                <div className="border-outline-variant border-t px-5 py-3.5">
                    <Pagination meta={terms} />
                </div>
            </section>
        </InternalLayout>
    );
}
