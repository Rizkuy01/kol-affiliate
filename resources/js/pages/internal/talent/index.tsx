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
import { formatNumber, formatPhone } from '@/lib/format';
import { type Option, type Paginated } from '@/types';
import { type TalentListItem } from '@/types/talent';
import { Head, Link } from '@inertiajs/react';
import { BadgeCheck, ChevronRight, Plus, Search, UserRoundSearch, Users } from 'lucide-react';
import { type FormEventHandler } from 'react';

interface Filters {
    tipe: string;
    cari: string;
    status: string;
    niche: string;
    platform: string;
}

interface Props {
    presetFilter: PresetFilter | null;
    talents: Paginated<TalentListItem>;
    filters: Filters;
    summary: { total: number; active: number; prospect: number };
    statuses: Option[];
    niches: Option[];
    platforms: Option[];
    canCreate: boolean;
}

/** Tab tipe (SRS §6.1). "KOL" juga memuat talent yang sekaligus Affiliate. */
const TYPE_TABS: Option[] = [
    { value: '', label: 'Semua' },
    { value: 'kol', label: 'KOL' },
    { value: 'affiliate', label: 'Affiliate' },
    { value: 'keduanya', label: 'KOL & Affiliate' },
];

export default function TalentIndex({ talents, filters, presetFilter, summary, statuses, niches, platforms, canCreate }: Props) {
    const { form, setFilter: changeFilter, setSearch, apply } = useListFilters<Filters>(route('internal.talent.index'), filters);

    const submitSearch: FormEventHandler = (e) => {
        e.preventDefault();
        apply();
    };

    const hasFilters = Object.entries(filters).some(([key, value]) => key !== 'tipe' && value !== '');

    return (
        <InternalLayout breadcrumbs={[{ title: 'Talent' }]}>
            <Head title="Talent" />

            <PageHeader
                title="Talent"
                description="Database KOL dan Affiliate beserta akun sosial, niche, dan alamat pengiriman."
                actions={
                    <>
                        <ExportMenu routeName="internal.talent.export" />
                        {canCreate && (
                            <Button asChild>
                                <Link href={route('internal.talent.create')}>
                                    <Plus />
                                    Tambah Talent
                                </Link>
                            </Button>
                        )}
                    </>
                }
            />

            <div className="grid gap-4 sm:grid-cols-3">
                <StatCard icon={Users} label="Total talent" value={summary.total} tone="primary" />
                <StatCard icon={BadgeCheck} label="Aktif" value={summary.active} tone="emerald" />
                <StatCard icon={UserRoundSearch} label="Prospek" value={summary.prospect} tone="amber" />
            </div>

            <PresetFilterChip filter={presetFilter} />

            <section className="panel overflow-hidden">
                <div className="flex flex-col gap-3 p-4 md:p-5">
                    <SegmentedTabs
                        label="Tipe talent"
                        options={TYPE_TABS}
                        value={filters.tipe}
                        onChange={(v) => changeFilter('tipe', v)}
                        className="self-start"
                    />
                </div>

                <form onSubmit={submitSearch} className="grid gap-3 px-4 pb-4 md:grid-cols-2 md:px-5 xl:grid-cols-[1fr_170px_200px_170px]">
                    <div className="md:col-span-2 xl:col-span-1">
                        <Label htmlFor="cari" className="sr-only">
                            Cari talent
                        </Label>
                        <div className="relative">
                            <Search className="text-on-surface-variant absolute top-1/2 left-3 size-4 -translate-y-1/2" aria-hidden="true" />
                            <Input
                                id="cari"
                                type="search"
                                placeholder="Cari nama, kontak, akun sosial, niche, tipe, atau status"
                                className="pl-9"
                                value={form.cari}
                                onChange={(e) => setSearch('cari', e.target.value)}
                            />
                        </div>
                    </div>
                    <FilterSelect
                        id="status"
                        label="Status"
                        value={form.status}
                        placeholder="Semua status"
                        options={statuses}
                        onChange={(v) => changeFilter('status', v)}
                    />
                    <FilterSelect
                        id="niche"
                        label="Niche"
                        value={form.niche}
                        placeholder="Semua niche"
                        options={niches}
                        onChange={(v) => changeFilter('niche', v)}
                    />
                    <FilterSelect
                        id="platform"
                        label="Platform"
                        value={form.platform}
                        placeholder="Semua platform"
                        options={platforms}
                        onChange={(v) => changeFilter('platform', v)}
                    />
                </form>

                <p className="text-body-sm text-on-surface-variant px-5 pb-3" aria-live="polite">
                    Menampilkan {formatNumber(talents.total)} talent
                </p>

                {talents.data.length === 0 ? (
                    <div className="px-6 py-12 text-center">
                        <p className="text-title-md text-on-surface">{hasFilters ? 'Tidak ada talent yang cocok' : 'Belum ada talent'}</p>
                        <p className="text-body-md text-on-surface-variant mt-1">
                            {hasFilters
                                ? 'Ubah kata kunci atau filter pencarian.'
                                : canCreate
                                  ? 'Tambahkan talent pertama.'
                                  : 'Data talent akan tampil di sini.'}
                        </p>
                    </div>
                ) : (
                    <>
                        {/* Desktop: tabel */}
                        <div className="hidden overflow-x-auto md:block">
                            <table className="w-full text-left">
                                <thead className="bg-surface-container-low/60 border-outline-variant border-y">
                                    <tr className="text-label-sm text-outline tracking-wider uppercase">
                                        <th scope="col" className="px-5 py-3.5">
                                            Talent
                                        </th>
                                        <th scope="col" className="px-5 py-3.5">
                                            Tipe
                                        </th>
                                        <th scope="col" className="px-5 py-3.5">
                                            Platform &amp; niche
                                        </th>
                                        <th scope="col" className="px-5 py-3.5">
                                            Status
                                        </th>
                                        <th scope="col" className="px-5 py-3.5">
                                            Kontak
                                        </th>
                                        <th scope="col" className="px-5 py-3.5">
                                            <span className="sr-only">Aksi</span>
                                        </th>
                                    </tr>
                                </thead>
                                <tbody className="divide-outline-variant/60 divide-y">
                                    {talents.data.map((talent) => (
                                        <ClickableRow key={talent.ulid} href={route('internal.talent.show', talent.ulid)} className="text-body-md">
                                            <td className="px-5 py-3.5">
                                                <TalentIdentity talent={talent} />
                                            </td>
                                            <td className="px-5 py-3.5">
                                                <Badge variant="secondary">{talent.type_label ?? '—'}</Badge>
                                            </td>
                                            <td className="px-5 py-3.5">
                                                <p className="text-on-surface">{talent.platforms.join(', ') || '—'}</p>
                                                <p className="text-body-sm text-on-surface-variant">{talent.niches.join(', ') || '—'}</p>
                                            </td>
                                            <td className="px-5 py-3.5">
                                                <Badge variant={talent.status.badge} dot>
                                                    {talent.status.label}
                                                </Badge>
                                            </td>
                                            <td className="px-5 py-3.5">
                                                <p className="text-on-surface tabular">{formatPhone(talent.phone)}</p>
                                                <p className="text-body-sm text-on-surface-variant truncate">{talent.email ?? '—'}</p>
                                            </td>
                                            <td className="px-5 py-3.5 text-right">
                                                <Button variant="ghost" size="sm" asChild className="text-primary hover:text-primary">
                                                    <Link href={route('internal.talent.show', talent.ulid)}>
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

                        {/* Mobile: kartu */}
                        <ul className="divide-outline-variant/60 divide-y md:hidden">
                            {talents.data.map((talent) => (
                                <li key={talent.ulid}>
                                    <Link
                                        href={route('internal.talent.show', talent.ulid)}
                                        className="hover:bg-surface-container-low/60 flex items-start gap-3 p-4"
                                    >
                                        <div className="min-w-0 flex-1">
                                            <TalentIdentity talent={talent} />
                                            <div className="mt-2 flex flex-wrap gap-1.5">
                                                <Badge variant={talent.status.badge} dot>
                                                    {talent.status.label}
                                                </Badge>
                                                {talent.type_label && <Badge variant="secondary">{talent.type_label}</Badge>}
                                            </div>
                                            <p className="text-body-sm text-on-surface-variant mt-2">
                                                {[talent.platforms.join(', '), talent.niches.join(', ')].filter(Boolean).join(' · ') || '—'}
                                            </p>
                                        </div>
                                        <ChevronRight className="text-on-surface-variant mt-2 size-5 shrink-0" aria-hidden="true" />
                                    </Link>
                                </li>
                            ))}
                        </ul>
                    </>
                )}

                <div className="border-outline-variant border-t px-5 py-3.5">
                    <Pagination meta={talents} />
                </div>
            </section>
        </InternalLayout>
    );
}

function TalentIdentity({ talent }: { talent: TalentListItem }) {
    return (
        <div className="flex min-w-0 items-center gap-3">
            <InitialsAvatar name={talent.name} />
            <div className="min-w-0">
                <p className="text-title-sm text-on-surface truncate">{talent.name}</p>
                <p className="text-body-sm text-on-surface-variant truncate">{talent.username ?? 'Belum ada akun sosial'}</p>
            </div>
        </div>
    );
}

function FilterSelect({
    id,
    label,
    value,
    placeholder,
    options,
    onChange,
}: {
    id: string;
    label: string;
    value: string;
    placeholder: string;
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
