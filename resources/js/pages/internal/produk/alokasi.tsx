import ClickableRow from '@/components/internal/clickable-row';
import ProductThumb from '@/components/internal/product/product-thumb';
import PageHeader from '@/components/page-header';
import Pagination from '@/components/pagination';
import SegmentedTabs from '@/components/segmented-tabs';
import StatCard from '@/components/stat-card';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { NativeSelect } from '@/components/ui/native-select';
import { useListFilters } from '@/hooks/use-list-filters';
import InternalLayout from '@/layouts/internal-layout';
import { formatNumber, formatRupiah } from '@/lib/format';
import { type Option, type Paginated } from '@/types';
import { Head, Link } from '@inertiajs/react';
import { Boxes, Handshake, Megaphone, Package, Search, Wallet, X } from 'lucide-react';
import { type FormEventHandler, type ReactNode } from 'react';

interface Filters {
    per: string;
    cari: string;
    dari: string;
    sampai: string;
    campaign: string;
    kategori: string;
}

interface Row {
    ulid: string | null;
    sku?: string;
    name: string | null;
    category?: string | null;
    code?: string | null;
    quantity: number;
    total_value: number;
    collaborations: number;
    talents?: number;
    products?: number;
    cover_url?: string | null;
}

interface Props {
    rows: Paginated<Row>;
    totals: { quantity: number; total_value: number; collaborations: number; products: number };
    filters: Filters;
    campaigns: Option[];
    categories: string[];
}

/** Rekap alokasi produk per produk atau per campaign (FR-PRD-05). */
export default function AllocationReport({ rows, totals, filters, campaigns, categories }: Props) {
    const { form, setFilter, setFilters, setSearch, apply } = useListFilters<Filters>(route('internal.produk.alokasi'), filters);
    const perProduct = form.per !== 'campaign';

    const submitSearch: FormEventHandler = (e) => {
        e.preventDefault();
        apply();
    };

    const hasPeriod = form.dari !== '' || form.sampai !== '';

    return (
        <InternalLayout breadcrumbs={[{ title: 'Produk', href: route('internal.produk.index') }, { title: 'Rekap alokasi' }]}>
            <Head title="Rekap alokasi produk" />

            <PageHeader
                title="Rekap alokasi"
                description="Jumlah dan nilai barter produk yang dialokasikan ke kerja sama. Kerja sama yang dibatalkan tidak dihitung."
            />

            <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                <StatCard icon={Wallet} label="Total nilai barter" value={formatRupiah(totals.total_value)} tone="emerald" />
                <StatCard icon={Boxes} label="Unit dialokasikan" value={totals.quantity} tone="primary" />
                <StatCard icon={Package} label="Jenis produk" value={totals.products} tone="violet" />
                <StatCard icon={Handshake} label="Kerja sama" value={totals.collaborations} tone="sky" />
            </div>

            <section className="panel overflow-hidden">
                <div className="flex flex-col gap-3 p-4 md:p-5">
                    <SegmentedTabs
                        label="Kelompokkan rekap"
                        options={[
                            { value: 'produk', label: 'Per produk' },
                            { value: 'campaign', label: 'Per campaign' },
                        ]}
                        value={perProduct ? 'produk' : 'campaign'}
                        onChange={(v) => setFilter('per', v)}
                        className="self-start"
                    />
                </div>

                <form onSubmit={submitSearch} className="grid gap-3 px-4 pb-4 md:grid-cols-2 md:px-5 xl:grid-cols-[1fr_auto_200px_180px]">
                    <div className="md:col-span-2 xl:col-span-1">
                        <Label htmlFor="cari" className="sr-only">
                            Cari
                        </Label>
                        <div className="relative">
                            <Search className="text-on-surface-variant absolute top-1/2 left-3 size-4 -translate-y-1/2" aria-hidden="true" />
                            <Input
                                id="cari"
                                type="search"
                                placeholder="Cari SKU, produk, kategori, atau campaign"
                                className="pl-9"
                                value={form.cari}
                                onChange={(e) => setSearch('cari', e.target.value)}
                            />
                        </div>
                    </div>
                    <fieldset className="flex items-center gap-2">
                        <legend className="sr-only">Periode kesepakatan</legend>
                        <Label htmlFor="dari" className="sr-only">
                            Dari tanggal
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
                                aria-label="Hapus filter periode"
                                onClick={() => setFilters({ dari: '', sampai: '' })}
                            >
                                <X />
                            </Button>
                        )}
                    </fieldset>
                    <div>
                        <Label htmlFor="campaign" className="sr-only">
                            Campaign
                        </Label>
                        <NativeSelect id="campaign" value={form.campaign} onChange={(e) => setFilter('campaign', e.target.value)}>
                            <option value="">Semua campaign</option>
                            <option value="tanpa">Tanpa campaign</option>
                            {campaigns.map((option) => (
                                <option key={option.value} value={option.value}>
                                    {option.label}
                                </option>
                            ))}
                        </NativeSelect>
                    </div>
                    <div>
                        <Label htmlFor="kategori" className="sr-only">
                            Kategori
                        </Label>
                        <NativeSelect id="kategori" value={form.kategori} onChange={(e) => setFilter('kategori', e.target.value)}>
                            <option value="">Semua kategori</option>
                            {categories.map((category) => (
                                <option key={category} value={category}>
                                    {category}
                                </option>
                            ))}
                        </NativeSelect>
                    </div>
                </form>
                <p className="text-body-sm text-on-surface-variant px-4 pb-3 md:px-5">
                    Periode mengikuti tanggal kesepakatan kerja sama (atau tanggal alokasi bila tanggal kesepakatan kosong).
                </p>

                {rows.data.length === 0 ? (
                    <div className="border-outline-variant border-t px-6 py-12 text-center">
                        <p className="text-title-md text-on-surface">Belum ada alokasi</p>
                        <p className="text-body-md text-on-surface-variant mt-1">Tidak ada alokasi produk yang cocok dengan filter ini.</p>
                    </div>
                ) : (
                    <div className="overflow-x-auto">
                        <table className="w-full min-w-[640px] text-left">
                            <thead className="bg-surface-container-low/60 border-outline-variant border-y">
                                <tr className="text-label-sm text-outline tracking-wider uppercase">
                                    <th scope="col" className="px-5 py-3.5">
                                        {perProduct ? 'Produk' : 'Campaign'}
                                    </th>
                                    <th scope="col" className="px-5 py-3.5 text-right">
                                        Unit
                                    </th>
                                    <th scope="col" className="px-5 py-3.5 text-right">
                                        Nilai barter
                                    </th>
                                    <th scope="col" className="px-5 py-3.5 text-right">
                                        Kerja sama
                                    </th>
                                    <th scope="col" className="px-5 py-3.5 text-right">
                                        {perProduct ? 'Talent' : 'Jenis produk'}
                                    </th>
                                </tr>
                            </thead>
                            <tbody className="divide-outline-variant/60 divide-y">
                                {rows.data.map((row, index) => (
                                    <RowShell key={row.ulid ?? `tanpa-${index}`} href={detailHref(row, perProduct)}>
                                        <td className="px-5 py-3.5">{perProduct ? <ProductCell row={row} /> : <CampaignCell row={row} />}</td>
                                        <td className="text-on-surface tabular px-5 py-3.5 text-right">{formatNumber(row.quantity)}</td>
                                        <td className="text-on-surface tabular px-5 py-3.5 text-right font-semibold whitespace-nowrap">
                                            {formatRupiah(row.total_value)}
                                        </td>
                                        <td className="text-on-surface tabular px-5 py-3.5 text-right">{formatNumber(row.collaborations)}</td>
                                        <td className="text-on-surface tabular px-5 py-3.5 text-right">
                                            {formatNumber(perProduct ? (row.talents ?? 0) : (row.products ?? 0))}
                                        </td>
                                    </RowShell>
                                ))}
                            </tbody>
                        </table>
                    </div>
                )}

                <div className="border-outline-variant border-t px-5 py-3.5">
                    <Pagination meta={rows} />
                </div>
            </section>
        </InternalLayout>
    );
}

function detailHref(row: Row, perProduct: boolean): string | null {
    if (!row.ulid) {
        return null;
    }

    return perProduct ? route('internal.produk.show', row.ulid) : route('internal.campaign.show', row.ulid);
}

/** Baris dengan halaman detail dapat diklik; baris "Tanpa campaign" tidak punya detail. */
function RowShell({ href, children }: { href: string | null; children: ReactNode }) {
    return href ? (
        <ClickableRow href={href} className="text-body-md">
            {children}
        </ClickableRow>
    ) : (
        <tr className="text-body-md">{children}</tr>
    );
}

function ProductCell({ row }: { row: Row }) {
    return (
        <Link href={route('internal.produk.show', row.ulid ?? '')} className="group flex min-w-0 items-center gap-3">
            <ProductThumb url={row.cover_url ?? null} />
            <div className="min-w-0">
                <p className="text-title-sm text-on-surface group-hover:text-primary">{row.name}</p>
                <p className="text-body-sm text-on-surface-variant">
                    <span className="font-mono">{row.sku}</span>
                    {row.category && <> · {row.category}</>}
                </p>
            </div>
        </Link>
    );
}

function CampaignCell({ row }: { row: Row }) {
    if (!row.ulid) {
        return <span className="text-on-surface-variant">Tanpa campaign</span>;
    }

    return (
        <Link href={route('internal.campaign.show', row.ulid)} className="group flex min-w-0 items-center gap-2.5">
            <Megaphone className="text-on-surface-variant size-4 shrink-0" aria-hidden="true" />
            <span className="min-w-0">
                <span className="text-title-sm text-on-surface group-hover:text-primary block">{row.name}</span>
                <span className="text-body-sm text-on-surface-variant font-mono">{row.code}</span>
            </span>
        </Link>
    );
}
