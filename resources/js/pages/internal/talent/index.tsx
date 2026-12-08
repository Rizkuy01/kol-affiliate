import PageHeader from '@/components/page-header';
import Pagination from '@/components/pagination';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { NativeSelect } from '@/components/ui/native-select';
import InternalLayout from '@/layouts/internal-layout';
import { formatNumber, formatPhone, initials } from '@/lib/format';
import { cn } from '@/lib/utils';
import { type Option, type Paginated } from '@/types';
import { type TalentListItem } from '@/types/talent';
import { Head, Link, router } from '@inertiajs/react';
import { BadgeCheck, ChevronRight, Plus, Search, UserRoundSearch, Users } from 'lucide-react';
import { FormEventHandler, useState, type ComponentType } from 'react';

interface Filters {
    tipe: string;
    cari: string;
    status: string;
    niche: string;
    platform: string;
}

interface Props {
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

export default function TalentIndex({ talents, filters, summary, statuses, niches, platforms, canCreate }: Props) {
    const [form, setForm] = useState<Filters>(filters);

    const applyFilters = (next: Filters) => {
        const query = Object.fromEntries(Object.entries(next).filter(([, value]) => value !== ''));
        router.get(route('internal.talent.index'), query, { preserveState: true, preserveScroll: true, replace: true });
    };

    const changeFilter = (key: keyof Filters, value: string) => {
        const next = { ...form, [key]: value };
        setForm(next);
        applyFilters(next);
    };

    const submitSearch: FormEventHandler = (e) => {
        e.preventDefault();
        applyFilters(form);
    };

    const hasFilters = Object.entries(filters).some(([key, value]) => key !== 'tipe' && value !== '');

    return (
        <InternalLayout breadcrumbs={[{ title: 'Talent' }]}>
            <Head title="Talent" />

            <PageHeader
                title="Talent"
                description="Database KOL dan Affiliate beserta akun sosial, niche, dan alamat pengiriman."
                actions={
                    canCreate && (
                        <Button asChild>
                            <Link href={route('internal.talent.create')}>
                                <Plus />
                                Tambah Talent
                            </Link>
                        </Button>
                    )
                }
            />

            <div className="grid gap-4 sm:grid-cols-3">
                <SummaryCard icon={Users} label="Total talent" value={summary.total} />
                <SummaryCard icon={BadgeCheck} label="Aktif" value={summary.active} />
                <SummaryCard icon={UserRoundSearch} label="Prospek" value={summary.prospect} />
            </div>

            <section className="bg-surface-container-lowest border-outline-variant rounded-lg border">
                <div className="border-outline-variant overflow-x-auto border-b px-4" role="tablist" aria-label="Tipe talent">
                    <div className="flex min-w-max gap-1">
                        {TYPE_TABS.map((tab) => {
                            const active = filters.tipe === tab.value;
                            return (
                                <button
                                    key={tab.value || 'semua'}
                                    type="button"
                                    role="tab"
                                    aria-selected={active}
                                    onClick={() => changeFilter('tipe', tab.value)}
                                    className={cn(
                                        'text-label-lg -mb-px cursor-pointer border-b-2 px-4 py-3 whitespace-nowrap transition-colors duration-100',
                                        active ? 'border-primary text-primary' : 'text-on-surface-variant hover:text-on-surface border-transparent',
                                    )}
                                >
                                    {tab.label}
                                </button>
                            );
                        })}
                    </div>
                </div>

                <form
                    onSubmit={submitSearch}
                    className="border-outline-variant grid gap-3 border-b p-4 md:grid-cols-2 xl:grid-cols-[1fr_170px_200px_170px]"
                >
                    <div className="md:col-span-2 xl:col-span-1">
                        <Label htmlFor="cari" className="sr-only">
                            Cari talent
                        </Label>
                        <div className="relative">
                            <Search className="text-on-surface-variant absolute top-1/2 left-3 size-4 -translate-y-1/2" aria-hidden="true" />
                            <Input
                                id="cari"
                                type="search"
                                placeholder="Cari nama, username, email, atau telepon"
                                className="pl-9"
                                value={form.cari}
                                onChange={(e) => setForm({ ...form, cari: e.target.value })}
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

                <p className="text-body-sm text-on-surface-variant px-4 pt-3" aria-live="polite">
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
                                <thead className="bg-surface-container-low">
                                    <tr className="text-label-md text-on-surface-variant">
                                        <th scope="col" className="px-4 py-3">
                                            Talent
                                        </th>
                                        <th scope="col" className="px-4 py-3">
                                            Tipe
                                        </th>
                                        <th scope="col" className="px-4 py-3">
                                            Platform &amp; niche
                                        </th>
                                        <th scope="col" className="px-4 py-3">
                                            Status
                                        </th>
                                        <th scope="col" className="px-4 py-3">
                                            Kontak
                                        </th>
                                        <th scope="col" className="px-4 py-3">
                                            <span className="sr-only">Aksi</span>
                                        </th>
                                    </tr>
                                </thead>
                                <tbody className="divide-outline-variant/60 divide-y">
                                    {talents.data.map((talent) => (
                                        <tr key={talent.ulid} className="text-body-md hover:bg-surface-container-low/60">
                                            <td className="px-4 py-3">
                                                <TalentIdentity talent={talent} />
                                            </td>
                                            <td className="px-4 py-3">
                                                <Badge variant="secondary">{talent.type_label ?? '—'}</Badge>
                                            </td>
                                            <td className="px-4 py-3">
                                                <p className="text-on-surface">{talent.platforms.join(', ') || '—'}</p>
                                                <p className="text-body-sm text-on-surface-variant">{talent.niches.join(', ') || '—'}</p>
                                            </td>
                                            <td className="px-4 py-3">
                                                <Badge variant={talent.status.badge}>{talent.status.label}</Badge>
                                            </td>
                                            <td className="px-4 py-3">
                                                <p className="text-on-surface tabular">{formatPhone(talent.phone)}</p>
                                                <p className="text-body-sm text-on-surface-variant truncate">{talent.email ?? '—'}</p>
                                            </td>
                                            <td className="px-4 py-3 text-right">
                                                <Button variant="outline" size="sm" asChild>
                                                    <Link href={route('internal.talent.show', talent.ulid)}>Detail</Link>
                                                </Button>
                                            </td>
                                        </tr>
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
                                                <Badge variant={talent.status.badge}>{talent.status.label}</Badge>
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

                <div className="border-outline-variant border-t p-4">
                    <Pagination meta={talents} />
                </div>
            </section>
        </InternalLayout>
    );
}

function TalentIdentity({ talent }: { talent: TalentListItem }) {
    return (
        <div className="flex min-w-0 items-center gap-3">
            <span
                className="bg-primary-soft text-on-primary-soft text-label-md flex size-9 shrink-0 items-center justify-center rounded-full"
                aria-hidden="true"
            >
                {initials(talent.name)}
            </span>
            <div className="min-w-0">
                <p className="text-title-sm text-on-surface truncate">{talent.name}</p>
                <p className="text-body-sm text-on-surface-variant truncate">{talent.username ?? 'Belum ada akun sosial'}</p>
            </div>
        </div>
    );
}

function SummaryCard({ icon: Icon, label, value }: { icon: ComponentType<{ className?: string }>; label: string; value: number }) {
    return (
        <div className="bg-surface-container-lowest border-outline-variant flex items-center gap-4 rounded-lg border p-4">
            <span className="bg-primary-soft text-primary flex size-10 shrink-0 items-center justify-center rounded-md" aria-hidden="true">
                <Icon className="size-5" />
            </span>
            <div>
                <p className="text-body-sm text-on-surface-variant">{label}</p>
                <p className="text-headline-md text-on-surface tabular">{formatNumber(value)}</p>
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
