import ClickableRow from '@/components/internal/clickable-row';
import BulkDeliverableStatusDialog from '@/components/internal/content/bulk-status-dialog';
import { DeliverableBadges, PublishedNote } from '@/components/internal/content/deliverable-badges';
import ExportMenu from '@/components/internal/report/export-menu';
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
import { type DeliverableListItem, type DeliverableStatus } from '@/types/content';
import { Head, Link } from '@inertiajs/react';
import { CalendarClock, CircleCheckBig, ExternalLink, Eye, RefreshCw, Search, TriangleAlert, X } from 'lucide-react';
import { type FormEventHandler, useEffect, useMemo, useState } from 'react';

interface Filters {
    cari: string;
    status: string;
    platform: string;
    pic: string;
    campaign: string;
    penanda: string;
    dari: string;
    sampai: string;
}

interface Props {
    deliverables: Paginated<DeliverableListItem>;
    filters: Filters;
    summary: { in_review: number; due_soon: number; overdue: number; published_this_month: number };
    dueSoonDays: number;
    statuses: Option[];
    statusOptions: DeliverableStatus[];
    platforms: Option[];
    campaigns: Option[];
    pics: Option[];
    canBulkChangeStatus: boolean;
}

const FLAG_OPTIONS: Option[] = [
    { value: 'terlambat', label: 'Terlambat' },
    { value: 'mendekati', label: 'Mendekati deadline' },
    { value: 'review', label: 'Menunggu review' },
    { value: 'kiriman', label: 'Kiriman talent menunggu dicek' },
    { value: 'diterima', label: 'Produk diterima, belum tayang' },
];

export default function ContentIndex({
    deliverables,
    filters,
    summary,
    dueSoonDays,
    statuses,
    statusOptions,
    platforms,
    campaigns,
    pics,
    canBulkChangeStatus,
}: Props) {
    const { form, setFilter, setFilters, setSearch, apply } = useListFilters<Filters>(route('internal.konten.index'), filters);

    const [selected, setSelected] = useState<string[]>([]);
    const [bulkOpen, setBulkOpen] = useState(false);
    const pageUlids = useMemo(() => deliverables.data.map((d) => d.ulid), [deliverables.data]);
    const selectedItems = useMemo(() => deliverables.data.filter((d) => selected.includes(d.ulid)), [deliverables.data, selected]);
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
        <InternalLayout breadcrumbs={[{ title: 'Konten' }]}>
            <Head title="Konten" />

            <PageHeader
                title="Konten"
                description="Semua konten yang wajib dibuat talent. Konten baru ditambahkan dari tab Konten di detail kerja sama."
                actions={<ExportMenu routeName="internal.konten.export" />}
            />

            <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                <FlagCard
                    active={form.penanda === 'review'}
                    onClick={() => setFilter('penanda', form.penanda === 'review' ? '' : 'review')}
                    card={<StatCard icon={Eye} label="Menunggu review" value={summary.in_review} tone="violet" hint="Draft perlu dicek tim" />}
                />
                <FlagCard
                    active={form.penanda === 'mendekati'}
                    onClick={() => setFilter('penanda', form.penanda === 'mendekati' ? '' : 'mendekati')}
                    card={
                        <StatCard
                            icon={CalendarClock}
                            label="Mendekati deadline"
                            value={summary.due_soon}
                            tone="amber"
                            hint={`Deadline ≤ ${dueSoonDays} hari lagi`}
                        />
                    }
                />
                <FlagCard
                    active={form.penanda === 'terlambat'}
                    onClick={() => setFilter('penanda', form.penanda === 'terlambat' ? '' : 'terlambat')}
                    card={<StatCard icon={TriangleAlert} label="Terlambat" value={summary.overdue} tone="rose" hint="Lewat deadline, belum tayang" />}
                />
                <StatCard icon={CircleCheckBig} label="Tayang bulan ini" value={summary.published_this_month} tone="emerald" />
            </div>

            <section className="panel overflow-hidden">
                <div className="p-4 md:p-5">
                    <SegmentedTabs
                        label="Status konten"
                        options={[{ value: '', label: 'Semua' }, ...statuses]}
                        value={form.status}
                        onChange={(v) => setFilter('status', v)}
                        className="self-start"
                    />
                </div>

                <form onSubmit={submitSearch} className="grid gap-3 px-4 pb-4 md:grid-cols-2 md:px-5 xl:grid-cols-[1fr_auto_170px_170px]">
                    <div className="md:col-span-2 xl:col-span-1">
                        <Label htmlFor="cari" className="sr-only">
                            Cari konten
                        </Label>
                        <div className="relative">
                            <Search className="text-on-surface-variant absolute top-1/2 left-3 size-4 -translate-y-1/2" aria-hidden="true" />
                            <Input
                                id="cari"
                                type="search"
                                placeholder="Cari judul, talent, kerja sama, platform, link, atau status"
                                className="pl-9"
                                value={form.cari}
                                onChange={(e) => setSearch('cari', e.target.value)}
                            />
                        </div>
                    </div>
                    <fieldset className="flex items-center gap-2">
                        <legend className="sr-only">Periode deadline</legend>
                        <Label htmlFor="dari" className="sr-only">
                            Deadline dari tanggal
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
                        id="penanda"
                        label="Penanda"
                        placeholder="Semua penanda"
                        value={form.penanda}
                        options={FLAG_OPTIONS}
                        onChange={(v) => setFilter('penanda', v)}
                    />
                    <FilterSelect
                        id="platform"
                        label="Platform"
                        placeholder="Semua platform"
                        value={form.platform}
                        options={platforms}
                        onChange={(v) => setFilter('platform', v)}
                    />
                    <div className="grid gap-3 md:col-span-2 md:grid-cols-2 xl:col-span-4">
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
                    </div>
                </form>

                {deliverables.data.length === 0 ? (
                    <div className="border-outline-variant border-t px-6 py-12 text-center">
                        <p className="text-title-md text-on-surface">{hasFilters ? 'Tidak ada konten yang cocok' : 'Belum ada konten'}</p>
                        <p className="text-body-md text-on-surface-variant mt-1">
                            {hasFilters ? 'Ubah kata kunci atau filter pencarian.' : 'Konten ditambahkan dari tab Konten di detail kerja sama.'}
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
                                                    aria-label="Pilih semua konten di halaman ini"
                                                    checked={allSelected ? true : someSelected ? 'indeterminate' : false}
                                                    onCheckedChange={(value) => toggleAll(value === true)}
                                                />
                                            </th>
                                        )}
                                        <th scope="col" className="px-5 py-3.5">
                                            Konten
                                        </th>
                                        <th scope="col" className="px-5 py-3.5">
                                            Talent
                                        </th>
                                        <th scope="col" className="px-5 py-3.5 whitespace-nowrap">
                                            Deadline
                                        </th>
                                        <th scope="col" className="px-5 py-3.5">
                                            Status
                                        </th>
                                        <th scope="col" className="px-5 py-3.5">
                                            <span className="sr-only">Link</span>
                                        </th>
                                    </tr>
                                </thead>
                                <tbody className="divide-outline-variant/60 divide-y">
                                    {deliverables.data.map((deliverable) => (
                                        <ClickableRow
                                            key={deliverable.ulid}
                                            href={route('internal.konten.show', deliverable.ulid)}
                                            className={cn(
                                                'text-body-md align-top',
                                                deliverable.deadline_flag === 'overdue' && 'bg-error-container/20',
                                                selected.includes(deliverable.ulid) && 'bg-primary-soft/40',
                                            )}
                                        >
                                            {canBulkChangeStatus && (
                                                <td className="py-3.5 pr-0 pl-5" data-row-ignore>
                                                    <Checkbox
                                                        aria-label={`Pilih ${deliverable.title} (${deliverable.collaboration.talent})`}
                                                        checked={selected.includes(deliverable.ulid)}
                                                        onCheckedChange={(value) => toggle(deliverable.ulid, value === true)}
                                                    />
                                                </td>
                                            )}
                                            <td className="px-5 py-3.5">
                                                <Link
                                                    href={route('internal.konten.show', deliverable.ulid)}
                                                    className="text-title-sm text-on-surface hover:text-primary"
                                                >
                                                    {deliverable.title}
                                                </Link>
                                                <p className="text-body-sm text-on-surface-variant">
                                                    {deliverable.platform} · {deliverable.format}
                                                </p>
                                            </td>
                                            <td className="px-5 py-3.5">
                                                <p className="text-on-surface">{deliverable.collaboration.talent}</p>
                                                <p className="text-body-sm text-on-surface-variant">
                                                    <span className="font-mono">{deliverable.collaboration.reference_no}</span>
                                                    {deliverable.collaboration.pic && <> · PIC {deliverable.collaboration.pic}</>}
                                                </p>
                                            </td>
                                            <td className="text-on-surface tabular px-5 py-3.5 whitespace-nowrap">
                                                {formatDate(deliverable.deadline)}
                                                {deliverable.published_at && (
                                                    <span className="text-body-sm block">
                                                        <span className="text-on-surface-variant">
                                                            Tayang {formatDate(deliverable.published_at)} ·{' '}
                                                        </span>
                                                        <PublishedNote deliverable={deliverable} />
                                                    </span>
                                                )}
                                            </td>
                                            <td className="px-5 py-3.5">
                                                <div className="flex flex-col items-start gap-1">
                                                    <DeliverableBadges deliverable={deliverable} />
                                                </div>
                                            </td>
                                            <td className="px-5 py-3.5 text-right">
                                                {deliverable.content_url && (
                                                    <a
                                                        href={deliverable.content_url}
                                                        target="_blank"
                                                        rel="noopener noreferrer"
                                                        className="text-primary text-body-sm inline-flex items-center gap-1 font-medium whitespace-nowrap hover:underline"
                                                    >
                                                        Lihat konten
                                                        <ExternalLink className="size-3.5" aria-hidden="true" />
                                                        <span className="sr-only">(tab baru)</span>
                                                    </a>
                                                )}
                                            </td>
                                        </ClickableRow>
                                    ))}
                                </tbody>
                            </table>
                        </div>

                        <ul className="divide-outline-variant/60 border-outline-variant divide-y border-t md:hidden">
                            {deliverables.data.map((deliverable) => (
                                <li
                                    key={deliverable.ulid}
                                    className={cn(
                                        'flex items-start',
                                        deliverable.deadline_flag === 'overdue' && 'bg-error-container/20',
                                        selected.includes(deliverable.ulid) && 'bg-primary-soft/40',
                                    )}
                                >
                                    {canBulkChangeStatus && (
                                        <span className="py-3.5 pl-4">
                                            <Checkbox
                                                aria-label={`Pilih ${deliverable.title} (${deliverable.collaboration.talent})`}
                                                checked={selected.includes(deliverable.ulid)}
                                                onCheckedChange={(value) => toggle(deliverable.ulid, value === true)}
                                            />
                                        </span>
                                    )}
                                    <Link
                                        href={route('internal.konten.show', deliverable.ulid)}
                                        className="hover:bg-surface-container-low/60 flex min-w-0 flex-1 flex-col gap-1.5 px-4 py-3.5"
                                    >
                                        <span className="flex items-center justify-between gap-2">
                                            <span className="text-title-sm text-on-surface">{deliverable.title}</span>
                                            <span className="text-body-sm text-on-surface-variant shrink-0">{formatDate(deliverable.deadline)}</span>
                                        </span>
                                        <span className="flex flex-wrap gap-1.5">
                                            <DeliverableBadges deliverable={deliverable} />
                                        </span>
                                        <span className="text-body-sm text-on-surface-variant">
                                            {deliverable.collaboration.talent} · {deliverable.platform}
                                        </span>
                                    </Link>
                                </li>
                            ))}
                        </ul>
                    </>
                )}

                <div className="border-outline-variant border-t px-5 py-3.5">
                    <Pagination meta={deliverables} />
                </div>
            </section>

            {canBulkChangeStatus && selected.length > 0 && (
                <div
                    role="region"
                    aria-label="Aksi konten terpilih"
                    className="bg-inverse-surface text-inverse-on-surface sticky bottom-4 z-20 mx-auto flex w-full max-w-xl items-center gap-3 rounded-2xl px-4 py-3 shadow-lg"
                >
                    <p className="text-title-sm flex-1" aria-live="polite">
                        {selected.length} <span className="max-sm:sr-only">konten</span> dipilih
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
                <BulkDeliverableStatusDialog
                    open={bulkOpen}
                    onClose={() => setBulkOpen(false)}
                    onDone={finishBulk}
                    deliverables={selectedItems}
                    statusOptions={statusOptions}
                />
            )}
        </InternalLayout>
    );
}

/** Kartu ringkasan yang sekaligus menjadi filter penanda. */
function FlagCard({ active, onClick, card }: { active: boolean; onClick: () => void; card: React.ReactNode }) {
    return (
        <button
            type="button"
            aria-pressed={active}
            onClick={onClick}
            className={cn(
                'focus-visible:ring-ring rounded-lg text-left transition-shadow focus-visible:ring-2 focus-visible:outline-none [&>*]:h-full',
                active && 'ring-primary ring-2',
            )}
        >
            {card}
        </button>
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
