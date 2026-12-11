import InitialsAvatar from '@/components/initials-avatar';
import ClickableRow from '@/components/internal/clickable-row';
import PresetFilterChip, { type PresetFilter } from '@/components/internal/preset-filter-chip';
import ExportMenu from '@/components/internal/report/export-menu';
import PageHeader from '@/components/page-header';
import Pagination from '@/components/pagination';
import SegmentedTabs from '@/components/segmented-tabs';
import StatCard from '@/components/stat-card';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { NativeSelect } from '@/components/ui/native-select';
import { useListFilters } from '@/hooks/use-list-filters';
import InternalLayout from '@/layouts/internal-layout';
import { formatDate } from '@/lib/format';
import { type Option, type Paginated } from '@/types';
import { type Collaboration } from '@/types/collaboration';
import { Head, Link } from '@inertiajs/react';
import { ChevronRight, CircleCheckBig, FilePen, Handshake, Info, Plus, Rocket, Search } from 'lucide-react';
import { type FormEventHandler } from 'react';

interface Filters {
    cari: string;
    status: string;
    jenis: string;
    campaign: string;
    pic: string;
}

interface Props {
    presetFilter: PresetFilter | null;
    collaborations: Paginated<Collaboration>;
    filters: Filters;
    summary: { total: number; open: number; draft: number; completed: number };
    statuses: Option[];
    types: Option[];
    campaigns: Option[];
    pics: Option[];
    limitedToPayments: boolean;
    canCreate: boolean;
}

export default function CollaborationIndex({
    collaborations,
    filters,
    presetFilter,
    summary,
    statuses,
    types,
    campaigns,
    pics,
    limitedToPayments,
    canCreate,
}: Props) {
    const { form, setFilter, setSearch, apply } = useListFilters<Filters>(route('internal.collaboration.index'), filters);

    const submitSearch: FormEventHandler = (e) => {
        e.preventDefault();
        apply();
    };

    const hasFilters = Object.values(filters).some((value) => value !== '');

    return (
        <InternalLayout breadcrumbs={[{ title: 'Kerja sama' }]}>
            <Head title="Kerja sama" />

            <PageHeader
                title="Kerja sama"
                description="Pusat pencatatan kesepakatan dengan talent: produk, pengiriman, konten, dan pembayaran."
                actions={
                    <>
                        <ExportMenu routeName="internal.collaboration.export" />
                        {canCreate && (
                            <Button asChild>
                                <Link href={route('internal.collaboration.create')}>
                                    <Plus />
                                    Buat Kerja Sama
                                </Link>
                            </Button>
                        )}
                    </>
                }
            />

            {limitedToPayments && (
                <div className="bg-sky-soft text-on-sky-soft flex items-start gap-2.5 rounded-xl px-4 py-3" role="note">
                    <Info className="mt-0.5 size-4 shrink-0" aria-hidden="true" />
                    <p className="text-body-md">Sebagai Finance, Anda hanya melihat kerja sama yang memiliki pengajuan pembayaran.</p>
                </div>
            )}

            <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                <StatCard icon={Handshake} label="Total kerja sama" value={summary.total} tone="primary" />
                <StatCard icon={Rocket} label="Aktif" value={summary.open} tone="emerald" hint="Disepakati, berjalan, atau ditunda" />
                <StatCard icon={FilePen} label="Draft" value={summary.draft} tone="amber" />
                <StatCard icon={CircleCheckBig} label="Selesai" value={summary.completed} tone="sky" />
            </div>

            <PresetFilterChip filter={presetFilter} />

            <section className="panel overflow-hidden">
                <div className="flex flex-col gap-3 p-4 md:p-5">
                    <SegmentedTabs
                        label="Status kerja sama"
                        options={[{ value: '', label: 'Semua' }, ...statuses]}
                        value={form.status}
                        onChange={(v) => setFilter('status', v)}
                        className="self-start"
                    />
                </div>

                <form onSubmit={submitSearch} className="grid gap-3 px-4 pb-4 md:grid-cols-2 md:px-5 xl:grid-cols-[1fr_150px_220px_180px]">
                    <div className="md:col-span-2 xl:col-span-1">
                        <Label htmlFor="cari" className="sr-only">
                            Cari kerja sama
                        </Label>
                        <div className="relative">
                            <Search className="text-on-surface-variant absolute top-1/2 left-3 size-4 -translate-y-1/2" aria-hidden="true" />
                            <Input
                                id="cari"
                                type="search"
                                placeholder="Cari nomor, talent, campaign, PIC, jenis, atau status"
                                className="pl-9"
                                value={form.cari}
                                onChange={(e) => setSearch('cari', e.target.value)}
                            />
                        </div>
                    </div>
                    <FilterSelect
                        id="jenis"
                        label="Jenis"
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
                        options={[{ value: 'tanpa', label: 'Tanpa campaign' }, ...campaigns]}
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

                {collaborations.data.length === 0 ? (
                    <div className="border-outline-variant border-t px-6 py-12 text-center">
                        <p className="text-title-md text-on-surface">{hasFilters ? 'Tidak ada kerja sama yang cocok' : 'Belum ada kerja sama'}</p>
                        <p className="text-body-md text-on-surface-variant mt-1">
                            {hasFilters
                                ? 'Ubah kata kunci atau filter pencarian.'
                                : canCreate
                                  ? 'Buat kerja sama pertama dengan talent.'
                                  : 'Data kerja sama akan tampil di sini.'}
                        </p>
                    </div>
                ) : (
                    <>
                        <div className="hidden overflow-x-auto md:block">
                            <table className="w-full text-left">
                                <thead className="bg-surface-container-low/60 border-outline-variant border-y">
                                    <tr className="text-label-sm text-outline tracking-wider uppercase">
                                        <th scope="col" className="px-5 py-3.5">
                                            Kerja sama
                                        </th>
                                        <th scope="col" className="px-5 py-3.5">
                                            Campaign
                                        </th>
                                        <th scope="col" className="px-5 py-3.5">
                                            Kesepakatan
                                        </th>
                                        <th scope="col" className="px-5 py-3.5">
                                            PIC
                                        </th>
                                        <th scope="col" className="px-5 py-3.5">
                                            Status
                                        </th>
                                        <th scope="col" className="px-5 py-3.5">
                                            <span className="sr-only">Aksi</span>
                                        </th>
                                    </tr>
                                </thead>
                                <tbody className="divide-outline-variant/60 divide-y">
                                    {collaborations.data.map((collaboration) => (
                                        <ClickableRow
                                            key={collaboration.ulid}
                                            href={route('internal.collaboration.show', collaboration.ulid)}
                                            className="text-body-md"
                                        >
                                            <td className="px-5 py-3.5">
                                                <CollaborationIdentity collaboration={collaboration} />
                                            </td>
                                            <td className="px-5 py-3.5">
                                                {collaboration.campaign ? (
                                                    <span className="text-on-surface">{collaboration.campaign.name}</span>
                                                ) : (
                                                    <span className="text-on-surface-variant">Tanpa campaign</span>
                                                )}
                                            </td>
                                            <td className="text-on-surface tabular px-5 py-3.5 whitespace-nowrap">
                                                {formatDate(collaboration.agreement_date)}
                                            </td>
                                            <td className="px-5 py-3.5">
                                                {collaboration.pic ? (
                                                    <span className="flex items-center gap-2">
                                                        <InitialsAvatar name={collaboration.pic.name} size="sm" />
                                                        <span className="text-on-surface">{collaboration.pic.name}</span>
                                                    </span>
                                                ) : (
                                                    '—'
                                                )}
                                            </td>
                                            <td className="px-5 py-3.5">
                                                <Badge variant={collaboration.status.badge} dot>
                                                    {collaboration.status.label}
                                                </Badge>
                                            </td>
                                            <td className="px-5 py-3.5 text-right">
                                                <Button variant="ghost" size="sm" className="text-primary" asChild>
                                                    <Link href={route('internal.collaboration.show', collaboration.ulid)}>
                                                        Detail
                                                        <ChevronRight />
                                                    </Link>
                                                </Button>
                                            </td>
                                        </ClickableRow>
                                    ))}
                                </tbody>
                            </table>
                        </div>

                        <ul className="divide-outline-variant/60 border-outline-variant divide-y border-t md:hidden">
                            {collaborations.data.map((collaboration) => (
                                <li key={collaboration.ulid}>
                                    <Link
                                        href={route('internal.collaboration.show', collaboration.ulid)}
                                        className="hover:bg-surface-container-low/60 flex items-start justify-between gap-3 px-4 py-3.5"
                                    >
                                        <div className="min-w-0">
                                            <CollaborationIdentity collaboration={collaboration} />
                                            <p className="text-body-sm text-on-surface-variant mt-1">
                                                {collaboration.campaign?.name ?? 'Tanpa campaign'}
                                                {collaboration.pic && <> · {collaboration.pic.name}</>}
                                            </p>
                                        </div>
                                        <Badge variant={collaboration.status.badge} dot className="shrink-0">
                                            {collaboration.status.label}
                                        </Badge>
                                    </Link>
                                </li>
                            ))}
                        </ul>
                    </>
                )}

                <div className="border-outline-variant border-t px-5 py-3.5">
                    <Pagination meta={collaborations} />
                </div>
            </section>
        </InternalLayout>
    );
}

function CollaborationIdentity({ collaboration }: { collaboration: Collaboration }) {
    return (
        <div className="flex min-w-0 items-center gap-3">
            <InitialsAvatar name={collaboration.talent.name} />
            <div className="min-w-0">
                <p className="text-title-sm text-on-surface truncate">{collaboration.talent.name}</p>
                <p className="text-body-sm text-on-surface-variant">
                    <span className="font-mono">{collaboration.reference_no}</span> · {collaboration.type.label}
                </p>
            </div>
        </div>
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
