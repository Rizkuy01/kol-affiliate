import BreakdownBars from '@/components/charts/breakdown-bars';
import ChartPanel, { ChartTable } from '@/components/charts/chart-panel';
import { FilterCard, FilterSelect } from '@/components/internal/list-filter-controls';
import { MarkPaidDialog } from '@/components/internal/payment/payment-dialogs';
import TermTable from '@/components/internal/payment/term-table';
import ExportMenu from '@/components/internal/report/export-menu';
import PageHeader from '@/components/page-header';
import Pagination from '@/components/pagination';
import StatCard from '@/components/stat-card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { useListFilters } from '@/hooks/use-list-filters';
import InternalLayout from '@/layouts/internal-layout';
import { CHART_COLORS, type ChartTone, formatRupiahCompact, TONE_COLORS } from '@/lib/chart';
import { formatNumber, formatRupiah } from '@/lib/format';
import { type Option, type Paginated } from '@/types';
import { type PaymentTermRow } from '@/types/payment';
import { Head } from '@inertiajs/react';
import { MagnifyingGlassIcon } from '@phosphor-icons/react';
import { type FormEventHandler, useState } from 'react';

interface Filters {
    cari: string;
    jenis: string;
    jatuh_tempo: string;
    campaign: string;
    pic: string;
}

interface Props {
    terms: Paginated<PaymentTermRow>;
    filters: Filters;
    summary: { count: number; amount: number; overdue_count: number; overdue_amount: number };
    charts: {
        aging: { key: string; label: string; tone: ChartTone; filter: string | null; count: number; amount: number }[];
        byType: { id: number | null; label: string; count: number; amount: number }[];
    };
    types: Option[];
    campaigns: Option[];
    pics: Option[];
    canMarkPaid: boolean;
}

const DUE_OPTIONS: Option[] = [
    { value: 'lewat', label: 'Lewat jatuh tempo' },
    { value: '7hari', label: 'Jatuh tempo ≤ 7 hari' },
    { value: 'tanpa', label: 'Tanpa jatuh tempo' },
];

/** Termin belum dibayar, jatuh tempo terdekat lebih dulu (FR-PAY-11). Finance dapat langsung menandai dibayar. */
export default function UnpaidTerms({ terms, filters, summary, charts, types, campaigns, pics, canMarkPaid }: Props) {
    const { form, setFilter, setSearch, apply } = useListFilters<Filters>(route('internal.keuangan.termin'), filters);
    const [paying, setPaying] = useState<PaymentTermRow | null>(null);

    const submitSearch: FormEventHandler = (e) => {
        e.preventDefault();
        apply();
    };

    const hasFilters = Object.values(filters).some((value) => value !== '');

    return (
        <InternalLayout breadcrumbs={[{ title: 'Keuangan' }, { title: 'Termin belum dibayar' }]}>
            <Head title="Termin belum dibayar" />

            <PageHeader
                title="Termin belum dibayar"
                description="Termin dari pengajuan yang belum lunas, diurutkan dari jatuh tempo terdekat."
                actions={<ExportMenu routeName="internal.keuangan.termin.export" />}
            />

            <div className="grid gap-4 sm:grid-cols-2">
                <StatCard label="Belum dibayar" value={formatRupiah(summary.amount)} hint={`${formatNumber(summary.count)} termin`} />
                <FilterCard
                    active={form.jatuh_tempo === 'lewat'}
                    onClick={() => setFilter('jatuh_tempo', form.jatuh_tempo === 'lewat' ? '' : 'lewat')}
                    card={
                        <StatCard
                            label="Lewat jatuh tempo"
                            value={formatRupiah(summary.overdue_amount)}
                            hint={`${formatNumber(summary.overdue_count)} termin · klik untuk menyaring`}
                        />
                    }
                />
            </div>

            <div className="grid gap-4 lg:grid-cols-2">
                <ChartPanel
                    title="Umur termin"
                    description="Nominal belum dibayar menurut jarak ke jatuh tempo. Klik baris untuk menyaring."
                    empty={summary.count === 0 ? 'Tidak ada termin belum dibayar.' : null}
                    table={
                        <ChartTable
                            head={['Kelompok', 'Termin', 'Nominal']}
                            rows={charts.aging.map((a) => [a.label, formatNumber(a.count), formatRupiah(a.amount)])}
                        />
                    }
                >
                    <BreakdownBars
                        label="Nominal termin belum dibayar per umur"
                        items={charts.aging.map((a) => ({
                            key: a.key,
                            label: a.label,
                            value: a.amount,
                            display: formatRupiahCompact(a.amount),
                            hint: `${formatNumber(a.count)} termin`,
                            color: TONE_COLORS[a.tone],
                            active: a.filter !== null && form.jatuh_tempo === a.filter,
                            onSelect: a.filter
                                ? () => setFilter('jatuh_tempo', form.jatuh_tempo === a.filter ? '' : (a.filter as string))
                                : undefined,
                        }))}
                    />
                </ChartPanel>
                <ChartPanel
                    title="Per jenis pembayaran"
                    description="Nominal belum dibayar per jenis. Klik baris untuk menyaring."
                    empty={charts.byType.length === 0 ? 'Tidak ada termin belum dibayar.' : null}
                    table={
                        <ChartTable
                            head={['Jenis', 'Termin', 'Nominal']}
                            rows={charts.byType.map((t) => [t.label, formatNumber(t.count), formatRupiah(t.amount)])}
                        />
                    }
                >
                    <BreakdownBars
                        label="Nominal termin belum dibayar per jenis pembayaran"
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
                <form onSubmit={submitSearch} className="grid gap-3 p-4 md:grid-cols-[1fr_200px_200px] md:p-5">
                    <div>
                        <Label htmlFor="cari" className="sr-only">
                            Cari termin
                        </Label>
                        <div className="relative">
                            <MagnifyingGlassIcon
                                className="text-on-surface-variant absolute top-1/2 left-3 size-4 -translate-y-1/2"
                                aria-hidden="true"
                            />
                            <Input
                                id="cari"
                                type="search"
                                placeholder="Cari termin, nomor pengajuan, talent, atau penerima"
                                className="pl-9"
                                value={form.cari}
                                onChange={(e) => setSearch('cari', e.target.value)}
                            />
                        </div>
                    </div>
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

                {terms.data.length === 0 ? (
                    <div className="border-outline-variant border-t px-6 py-12 text-center">
                        <p className="text-title-md text-on-surface">{hasFilters ? 'Tidak ada termin yang cocok' : 'Semua termin sudah dibayar'}</p>
                        <p className="text-body-md text-on-surface-variant mt-1">
                            {hasFilters ? 'Ubah kata kunci atau filter pencarian.' : 'Termin baru muncul saat Admin membuat pengajuan pembayaran.'}
                        </p>
                    </div>
                ) : (
                    <TermTable terms={terms.data} mode="unpaid" onMarkPaid={canMarkPaid ? setPaying : undefined} />
                )}

                <div className="border-outline-variant border-t px-5 py-3.5">
                    <Pagination meta={terms} />
                </div>
            </section>

            {canMarkPaid && (
                <MarkPaidDialog
                    term={paying ? { ...paying, context: `${paying.request.reference_no} · ${paying.request.collaboration.talent}` } : null}
                    onClose={() => setPaying(null)}
                />
            )}
        </InternalLayout>
    );
}
