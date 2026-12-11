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
import { formatRupiah } from '@/lib/format';
import { type Option, type Paginated } from '@/types';
import { type PaymentRequestSummary } from '@/types/payment';
import { Head, Link } from '@inertiajs/react';
import { CalendarX2, Clock, HandCoins, Search, WalletCards, X } from 'lucide-react';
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
    statuses: Option[];
    types: Option[];
    campaigns: Option[];
    pics: Option[];
}

const DUE_OPTIONS: Option[] = [
    { value: 'lewat', label: 'Lewat jatuh tempo' },
    { value: '7hari', label: 'Jatuh tempo ≤ 7 hari' },
];

/** Daftar pengajuan pembayaran (FR-PAY-11). Pengajuan baru dibuat dari tab Pembayaran kerja sama. */
export default function PaymentRequestIndex({ requests, filters, presetFilter, summary, statuses, types, campaigns, pics }: Props) {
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
                    card={<StatCard icon={Clock} label="Belum dibayar" value={summary.unpaid} tone="amber" hint="Pengajuan tanpa termin dibayar" />}
                />
                <FilterCard
                    active={form.status === 'partially_paid'}
                    onClick={() => setFilter('status', form.status === 'partially_paid' ? '' : 'partially_paid')}
                    card={
                        <StatCard
                            icon={HandCoins}
                            label="Dibayar sebagian"
                            value={summary.partially_paid}
                            tone="primary"
                            hint="Masih ada termin tersisa"
                        />
                    }
                />
                <StatCard
                    icon={WalletCards}
                    label="Sisa belum dibayar"
                    value={formatRupiah(summary.outstanding)}
                    tone="violet"
                    hint="Total termin belum dibayar"
                />
                <FilterCard
                    active={form.jatuh_tempo === 'lewat'}
                    onClick={() => setFilter('jatuh_tempo', form.jatuh_tempo === 'lewat' ? '' : 'lewat')}
                    card={
                        <StatCard
                            icon={CalendarX2}
                            label="Termin lewat jatuh tempo"
                            value={summary.overdue_terms}
                            tone="rose"
                            hint="Perlu segera dibayar"
                        />
                    }
                />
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
                            <Search className="text-on-surface-variant absolute top-1/2 left-3 size-4 -translate-y-1/2" aria-hidden="true" />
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
                                <X />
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
