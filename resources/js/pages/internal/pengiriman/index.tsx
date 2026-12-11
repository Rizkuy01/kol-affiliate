import ClickableRow from '@/components/internal/clickable-row';
import PresetFilterChip, { type PresetFilter } from '@/components/internal/preset-filter-chip';
import ExportMenu from '@/components/internal/report/export-menu';
import AwbLink from '@/components/internal/shipment/awb-link';
import BulkStatusDialog from '@/components/internal/shipment/bulk-status-dialog';
import { StatusBadges } from '@/components/internal/shipment/shipments-tab';
import PageHeader from '@/components/page-header';
import Pagination from '@/components/pagination';
import SegmentedTabs from '@/components/segmented-tabs';
import StatCard from '@/components/stat-card';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { NativeSelect } from '@/components/ui/native-select';
import { useListFilters } from '@/hooks/use-list-filters';
import InternalLayout from '@/layouts/internal-layout';
import { formatDate } from '@/lib/format';
import { cn } from '@/lib/utils';
import { type Option, type Paginated } from '@/types';
import { type ShipmentListItem, type ShipmentStatus } from '@/types/shipment';
import { Head, Link } from '@inertiajs/react';
import { CircleCheckBig, Clock, PackageCheck, PackageOpen, RefreshCw, Search, TriangleAlert, Truck, X } from 'lucide-react';
import { type FormEventHandler, useEffect, useMemo, useState } from 'react';

interface Filters {
    cari: string;
    status: string;
    ekspedisi: string;
    pic: string;
    macet: string;
    konfirmasi: string;
    dari: string;
    sampai: string;
}

interface Props {
    presetFilter: PresetFilter | null;
    shipments: Paginated<ShipmentListItem>;
    filters: Filters;
    summary: { preparing: number; in_transit: number; stuck: number; awaiting_confirmation: number; problem: number; delivered_this_month: number };
    stuckDays: number;
    statuses: Option[];
    couriers: Option[];
    pics: Option[];
    statusOptions: ShipmentStatus[];
    canBulkChangeStatus: boolean;
}

export default function ShipmentIndex({
    shipments,
    filters,
    presetFilter,
    summary,
    stuckDays,
    statuses,
    couriers,
    pics,
    statusOptions,
    canBulkChangeStatus,
}: Props) {
    const { form, setFilter, setFilters, setSearch, apply } = useListFilters<Filters>(route('internal.pengiriman.index'), filters);

    // Pilihan untuk ubah status massal; hanya pengiriman di halaman yang sedang tampil.
    const [selected, setSelected] = useState<string[]>([]);
    const [bulkOpen, setBulkOpen] = useState(false);
    const pageUlids = useMemo(() => shipments.data.map((s) => s.ulid), [shipments.data]);
    const selectedShipments = useMemo(() => shipments.data.filter((s) => selected.includes(s.ulid)), [shipments.data, selected]);
    const allSelected = pageUlids.length > 0 && pageUlids.every((ulid) => selected.includes(ulid));
    const someSelected = selected.length > 0 && !allSelected;

    // Filter, halaman, atau data berubah: buang pilihan yang tidak lagi tampil.
    useEffect(() => {
        if (bulkOpen) return;
        setSelected((current) => current.filter((ulid) => pageUlids.includes(ulid)));
    }, [pageUlids, bulkOpen]);

    const toggle = (ulid: string, checked: boolean) =>
        setSelected((current) => (checked ? [...new Set([...current, ulid])] : current.filter((value) => value !== ulid)));
    const toggleAll = (checked: boolean) => setSelected(checked ? pageUlids : []);
    const finishBulk = () => {
        setBulkOpen(false);
        setSelected([]);
    };

    const submitSearch: FormEventHandler = (e) => {
        e.preventDefault();
        apply();
    };

    const hasFilters = Object.values(filters).some((value) => value !== '');
    const hasPeriod = form.dari !== '' || form.sampai !== '';

    return (
        <InternalLayout breadcrumbs={[{ title: 'Pengiriman' }]}>
            <Head title="Pengiriman" />

            <PageHeader
                title="Pengiriman"
                description="Semua pengiriman produk ke talent. Pengiriman baru dibuat dari tab Pengiriman di detail kerja sama."
                actions={<ExportMenu routeName="internal.pengiriman.export" />}
            />

            <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                <StatCard icon={PackageOpen} label="Perlu dikirim" value={summary.preparing} tone="violet" hint="Dikemas atau siap kirim" />
                <StatCard icon={Truck} label="Dalam pengiriman" value={summary.in_transit} tone="primary" />
                <StatCard
                    icon={TriangleAlert}
                    label="Macet atau bermasalah"
                    value={summary.stuck + summary.problem}
                    tone="amber"
                    hint={`${summary.stuck} macet > ${stuckDays} hari · ${summary.problem} gagal/kembali`}
                />
                <StatCard icon={CircleCheckBig} label="Diterima bulan ini" value={summary.delivered_this_month} tone="emerald" />
            </div>

            <PresetFilterChip filter={presetFilter} />

            <section className="panel overflow-hidden">
                <div className="flex flex-col gap-3 p-4 md:flex-row md:items-center md:justify-between md:p-5">
                    <SegmentedTabs
                        label="Status pengiriman"
                        options={[{ value: '', label: 'Semua' }, ...statuses]}
                        value={form.status}
                        onChange={(v) => setFilter('status', v)}
                        className="min-w-0 self-start md:self-auto"
                    />
                    <div className="flex flex-wrap gap-2 self-start md:shrink-0 md:flex-nowrap">
                        <Button
                            type="button"
                            variant={form.konfirmasi === '1' ? 'default' : 'outline'}
                            size="sm"
                            aria-pressed={form.konfirmasi === '1'}
                            onClick={() => setFilter('konfirmasi', form.konfirmasi === '1' ? '' : '1')}
                        >
                            <PackageCheck />
                            Menunggu verifikasi
                            {summary.awaiting_confirmation > 0 && (
                                <span className="bg-error tabular rounded-full px-1.5 text-[11px] leading-4 font-semibold text-white">
                                    {summary.awaiting_confirmation}
                                </span>
                            )}
                        </Button>
                        <Button
                            type="button"
                            variant={form.macet === '1' ? 'default' : 'outline'}
                            size="sm"
                            aria-pressed={form.macet === '1'}
                            onClick={() => setFilter('macet', form.macet === '1' ? '' : '1')}
                        >
                            <Clock />
                            Hanya yang macet
                        </Button>
                    </div>
                </div>

                <form onSubmit={submitSearch} className="grid gap-3 px-4 pb-4 md:grid-cols-2 md:px-5 xl:grid-cols-[1fr_auto_180px_180px]">
                    <div className="md:col-span-2 xl:col-span-1">
                        <Label htmlFor="cari" className="sr-only">
                            Cari pengiriman
                        </Label>
                        <div className="relative">
                            <Search className="text-on-surface-variant absolute top-1/2 left-3 size-4 -translate-y-1/2" aria-hidden="true" />
                            <Input
                                id="cari"
                                type="search"
                                placeholder="Cari nomor, resi, talent, penerima, ekspedisi, atau status"
                                className="pl-9"
                                value={form.cari}
                                onChange={(e) => setSearch('cari', e.target.value)}
                            />
                        </div>
                    </div>
                    <fieldset className="flex items-center gap-2">
                        <legend className="sr-only">Periode kirim</legend>
                        <Label htmlFor="dari" className="sr-only">
                            Dikirim dari tanggal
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
                    <FilterSelect
                        id="ekspedisi"
                        label="Ekspedisi"
                        placeholder="Semua ekspedisi"
                        value={form.ekspedisi}
                        options={couriers}
                        onChange={(v) => setFilter('ekspedisi', v)}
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

                {shipments.data.length === 0 ? (
                    <div className="border-outline-variant border-t px-6 py-12 text-center">
                        <p className="text-title-md text-on-surface">{hasFilters ? 'Tidak ada pengiriman yang cocok' : 'Belum ada pengiriman'}</p>
                        <p className="text-body-md text-on-surface-variant mt-1">
                            {hasFilters ? 'Ubah kata kunci atau filter pencarian.' : 'Pengiriman dibuat dari tab Pengiriman di detail kerja sama.'}
                        </p>
                    </div>
                ) : (
                    <>
                        <div className="hidden overflow-x-auto md:block">
                            <table className="w-full text-left">
                                <thead className="bg-surface-container-low/60 border-outline-variant border-y">
                                    <tr className="text-label-sm text-outline tracking-wider uppercase">
                                        {canBulkChangeStatus && (
                                            <th scope="col" className="w-10 py-3.5 pr-0 pl-5">
                                                <Checkbox
                                                    aria-label="Pilih semua pengiriman di halaman ini"
                                                    checked={allSelected ? true : someSelected ? 'indeterminate' : false}
                                                    onCheckedChange={(value) => toggleAll(value === true)}
                                                />
                                            </th>
                                        )}
                                        <th scope="col" className="px-5 py-3.5">
                                            Pengiriman
                                        </th>
                                        <th scope="col" className="px-5 py-3.5">
                                            Talent
                                        </th>
                                        <th scope="col" className="px-5 py-3.5">
                                            Ekspedisi & resi
                                        </th>
                                        <th scope="col" className="px-5 py-3.5">
                                            Barang
                                        </th>
                                        <th scope="col" className="px-5 py-3.5 whitespace-nowrap">
                                            Dikirim
                                        </th>
                                        <th scope="col" className="px-5 py-3.5">
                                            Status
                                        </th>
                                    </tr>
                                </thead>
                                <tbody className="divide-outline-variant/60 divide-y">
                                    {shipments.data.map((shipment) => (
                                        <ClickableRow
                                            key={shipment.ulid}
                                            href={route('internal.pengiriman.show', shipment.ulid)}
                                            className={cn(
                                                'text-body-md align-top',
                                                shipment.is_stuck && 'bg-warning-container/25',
                                                selected.includes(shipment.ulid) && 'bg-primary-soft/40',
                                            )}
                                        >
                                            {canBulkChangeStatus && (
                                                <td className="py-3.5 pr-0 pl-5" data-row-ignore>
                                                    <Checkbox
                                                        aria-label={`Pilih ${shipment.reference_no}`}
                                                        checked={selected.includes(shipment.ulid)}
                                                        onCheckedChange={(value) => toggle(shipment.ulid, value === true)}
                                                    />
                                                </td>
                                            )}
                                            <td className="px-5 py-3.5">
                                                <Link
                                                    href={route('internal.pengiriman.show', shipment.ulid)}
                                                    className="text-title-sm text-on-surface hover:text-primary font-mono"
                                                >
                                                    {shipment.reference_no}
                                                </Link>
                                                <p className="text-body-sm text-on-surface-variant font-mono">
                                                    {shipment.collaboration.reference_no}
                                                </p>
                                            </td>
                                            <td className="px-5 py-3.5">
                                                <p className="text-on-surface">{shipment.collaboration.talent}</p>
                                                {shipment.collaboration.pic && (
                                                    <p className="text-body-sm text-on-surface-variant">PIC {shipment.collaboration.pic}</p>
                                                )}
                                            </td>
                                            <td className="px-5 py-3.5">
                                                <p className="text-on-surface">{shipment.courier}</p>
                                                <AwbLink
                                                    awb={shipment.awb_number}
                                                    tracking={shipment.tracking}
                                                    courier={shipment.courier}
                                                    className="text-body-sm"
                                                />
                                            </td>
                                            <td className="text-on-surface px-5 py-3.5">
                                                {shipment.items.map((item, index) => (
                                                    <span key={index} className="block">
                                                        {item.name} <span className="text-on-surface-variant tabular">× {item.quantity}</span>
                                                    </span>
                                                ))}
                                            </td>
                                            <td className="text-on-surface tabular px-5 py-3.5 whitespace-nowrap">
                                                {formatDate(shipment.shipped_at)}
                                                {shipment.received_at ? (
                                                    <span className="text-body-sm text-on-surface-variant block">
                                                        Diterima {formatDate(shipment.received_at)}
                                                    </span>
                                                ) : (
                                                    shipment.estimated_arrival && (
                                                        <span className="text-body-sm text-on-surface-variant block">
                                                            Estimasi {formatDate(shipment.estimated_arrival)}
                                                        </span>
                                                    )
                                                )}
                                            </td>
                                            <td className="px-5 py-3.5">
                                                <div className="flex flex-col items-start gap-1">
                                                    <StatusBadges shipment={shipment} />
                                                </div>
                                            </td>
                                        </ClickableRow>
                                    ))}
                                </tbody>
                            </table>
                        </div>

                        <ul className="divide-outline-variant/60 border-outline-variant divide-y border-t md:hidden">
                            {shipments.data.map((shipment) => (
                                <li
                                    key={shipment.ulid}
                                    className={cn(
                                        'flex items-start',
                                        shipment.is_stuck && 'bg-warning-container/25',
                                        selected.includes(shipment.ulid) && 'bg-primary-soft/40',
                                    )}
                                >
                                    {canBulkChangeStatus && (
                                        <span className="py-3.5 pl-4">
                                            <Checkbox
                                                aria-label={`Pilih ${shipment.reference_no}`}
                                                checked={selected.includes(shipment.ulid)}
                                                onCheckedChange={(value) => toggle(shipment.ulid, value === true)}
                                            />
                                        </span>
                                    )}
                                    <Link
                                        href={route('internal.pengiriman.show', shipment.ulid)}
                                        className="hover:bg-surface-container-low/60 flex min-w-0 flex-1 flex-col gap-1.5 px-4 py-3.5"
                                    >
                                        <span className="flex items-center justify-between gap-2">
                                            <span className="text-title-sm text-on-surface">{shipment.collaboration.talent}</span>
                                            <span className="text-body-sm text-on-surface-variant font-mono">{shipment.reference_no}</span>
                                        </span>
                                        <span className="flex flex-wrap gap-1.5">
                                            <StatusBadges shipment={shipment} />
                                        </span>
                                        <span className="text-body-sm text-on-surface-variant">
                                            {shipment.courier}
                                            {shipment.awb_number && <span className="font-mono"> · {shipment.awb_number}</span>}
                                            {shipment.shipped_at && <> · dikirim {formatDate(shipment.shipped_at)}</>}
                                        </span>
                                    </Link>
                                </li>
                            ))}
                        </ul>
                    </>
                )}

                <div className="border-outline-variant border-t px-5 py-3.5">
                    <Pagination meta={shipments} />
                </div>
            </section>

            {canBulkChangeStatus && selected.length > 0 && (
                <div
                    role="region"
                    aria-label="Aksi pengiriman terpilih"
                    className="bg-inverse-surface text-inverse-on-surface sticky bottom-4 z-20 mx-auto flex w-full max-w-xl items-center gap-3 rounded-2xl px-4 py-3 shadow-lg"
                >
                    <p className="text-title-sm flex-1" aria-live="polite">
                        {selected.length} <span className="max-sm:sr-only">pengiriman</span> dipilih
                    </p>
                    <Button
                        type="button"
                        variant="ghost"
                        size="sm"
                        className="text-inverse-on-surface hover:text-inverse-on-surface hover:bg-white/10"
                        onClick={() => setSelected([])}
                    >
                        Batal pilih
                    </Button>
                    <Button type="button" size="sm" onClick={() => setBulkOpen(true)}>
                        <RefreshCw />
                        Ubah status
                    </Button>
                </div>
            )}

            {canBulkChangeStatus && (
                <BulkStatusDialog
                    open={bulkOpen}
                    onClose={() => setBulkOpen(false)}
                    onDone={finishBulk}
                    shipments={selectedShipments}
                    statusOptions={statusOptions}
                />
            )}
        </InternalLayout>
    );
}

function FilterSelect({
    id,
    label,
    placeholder,
    value,
    options,
    onChange,
}: {
    id: string;
    label: string;
    placeholder: string;
    value: string;
    options: Option[];
    onChange: (value: string) => void;
}) {
    return (
        <div>
            <Label htmlFor={id} className="sr-only">
                {label}
            </Label>
            <NativeSelect id={id} value={value} onChange={(e) => onChange(e.target.value)}>
                <option value="">{placeholder}</option>
                {options.map((option) => (
                    <option key={option.value} value={option.value}>
                        {option.label}
                    </option>
                ))}
            </NativeSelect>
        </div>
    );
}
