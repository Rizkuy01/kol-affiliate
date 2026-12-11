import InitialsAvatar from '@/components/initials-avatar';
import ClickableRow from '@/components/internal/clickable-row';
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
import { type Campaign, type CampaignStatusValue } from '@/types/campaign';
import { Head, Link } from '@inertiajs/react';
import { CalendarCheck, ChevronRight, FilePen, Megaphone, Plus, Rocket, Search } from 'lucide-react';
import { type FormEventHandler } from 'react';

interface Filters {
    cari: string;
    status: string;
    pic: string;
}

interface Props {
    campaigns: Paginated<Campaign>;
    filters: Filters;
    summary: Record<CampaignStatusValue | 'total', number>;
    statuses: Option[];
    pics: Option[];
    canCreate: boolean;
}

export default function CampaignIndex({ campaigns, filters, summary, statuses, pics, canCreate }: Props) {
    const { form, setFilter, setSearch, apply } = useListFilters<Filters>(route('internal.campaign.index'), filters);

    const submitSearch: FormEventHandler = (e) => {
        e.preventDefault();
        apply();
    };

    const hasFilters = filters.cari !== '' || filters.status !== '' || filters.pic !== '';

    return (
        <InternalLayout breadcrumbs={[{ title: 'Campaign' }]}>
            <Head title="Campaign" />

            <PageHeader
                title="Campaign"
                description="Kelompokkan kerja sama talent dalam satu periode dan tujuan yang sama."
                actions={
                    <>
                        <ExportMenu routeName="internal.campaign.export" />
                        {canCreate && (
                            <Button asChild>
                                <Link href={route('internal.campaign.create')}>
                                    <Plus />
                                    Buat Campaign
                                </Link>
                            </Button>
                        )}
                    </>
                }
            />

            <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                <StatCard icon={Megaphone} label="Total campaign" value={summary.total} tone="primary" />
                <StatCard icon={Rocket} label="Berjalan" value={summary.active} tone="emerald" />
                <StatCard icon={FilePen} label="Draft" value={summary.draft} tone="amber" />
                <StatCard icon={CalendarCheck} label="Selesai" value={summary.completed} tone="sky" />
            </div>

            <section className="panel overflow-hidden">
                <div className="flex flex-col gap-3 p-4 md:p-5">
                    <SegmentedTabs
                        label="Status campaign"
                        options={[{ value: '', label: 'Semua' }, ...statuses]}
                        value={form.status}
                        onChange={(v) => setFilter('status', v)}
                        className="self-start"
                    />
                </div>

                <form onSubmit={submitSearch} className="grid gap-3 px-4 pb-4 md:grid-cols-[1fr_240px] md:px-5">
                    <div>
                        <Label htmlFor="cari" className="sr-only">
                            Cari campaign
                        </Label>
                        <div className="relative">
                            <Search className="text-on-surface-variant absolute top-1/2 left-3 size-4 -translate-y-1/2" aria-hidden="true" />
                            <Input
                                id="cari"
                                type="search"
                                placeholder="Cari kode, nama, tujuan, PIC, atau status"
                                className="pl-9"
                                value={form.cari}
                                onChange={(e) => setSearch('cari', e.target.value)}
                            />
                        </div>
                    </div>
                    <div>
                        <Label htmlFor="pic" className="sr-only">
                            PIC
                        </Label>
                        <NativeSelect id="pic" value={form.pic} onChange={(e) => setFilter('pic', e.target.value)}>
                            <option value="">Semua PIC</option>
                            {pics.map((pic) => (
                                <option key={pic.value} value={pic.value}>
                                    {pic.label}
                                </option>
                            ))}
                        </NativeSelect>
                    </div>
                </form>

                {campaigns.data.length === 0 ? (
                    <div className="border-outline-variant border-t px-6 py-12 text-center">
                        <p className="text-title-md text-on-surface">{hasFilters ? 'Tidak ada campaign yang cocok' : 'Belum ada campaign'}</p>
                        <p className="text-body-md text-on-surface-variant mt-1">
                            {hasFilters
                                ? 'Ubah kata kunci atau filter pencarian.'
                                : canCreate
                                  ? 'Buat campaign pertama untuk mengelompokkan kerja sama.'
                                  : 'Data campaign akan tampil di sini.'}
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
                                            Campaign
                                        </th>
                                        <th scope="col" className="px-5 py-3.5">
                                            Periode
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
                                    {campaigns.data.map((campaign) => (
                                        <ClickableRow
                                            key={campaign.ulid}
                                            href={route('internal.campaign.show', campaign.ulid)}
                                            className="text-body-md"
                                        >
                                            <td className="px-5 py-3.5">
                                                <CampaignIdentity campaign={campaign} />
                                            </td>
                                            <td className="text-on-surface tabular px-5 py-3.5 whitespace-nowrap">
                                                <Period campaign={campaign} />
                                            </td>
                                            <td className="px-5 py-3.5">
                                                {campaign.pic ? (
                                                    <span className="flex items-center gap-2">
                                                        <InitialsAvatar name={campaign.pic.name} size="sm" />
                                                        <span className="text-on-surface">{campaign.pic.name}</span>
                                                    </span>
                                                ) : (
                                                    '—'
                                                )}
                                            </td>
                                            <td className="px-5 py-3.5">
                                                <Badge variant={campaign.status.badge} dot>
                                                    {campaign.status.label}
                                                </Badge>
                                            </td>
                                            <td className="px-5 py-3.5 text-right">
                                                <Button variant="ghost" size="sm" className="text-primary" asChild>
                                                    <Link href={route('internal.campaign.show', campaign.ulid)}>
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
                        <ul className="divide-outline-variant/60 border-outline-variant divide-y border-t md:hidden">
                            {campaigns.data.map((campaign) => (
                                <li key={campaign.ulid}>
                                    <Link
                                        href={route('internal.campaign.show', campaign.ulid)}
                                        className="hover:bg-surface-container-low/60 flex items-start justify-between gap-3 px-4 py-3.5"
                                    >
                                        <div className="min-w-0">
                                            <CampaignIdentity campaign={campaign} />
                                            <p className="text-body-sm text-on-surface-variant tabular mt-1">
                                                <Period campaign={campaign} />
                                                {campaign.pic && <> · {campaign.pic.name}</>}
                                            </p>
                                        </div>
                                        <Badge variant={campaign.status.badge} dot className="shrink-0">
                                            {campaign.status.label}
                                        </Badge>
                                    </Link>
                                </li>
                            ))}
                        </ul>
                    </>
                )}

                <div className="border-outline-variant border-t px-5 py-3.5">
                    <Pagination meta={campaigns} />
                </div>
            </section>
        </InternalLayout>
    );
}

function CampaignIdentity({ campaign }: { campaign: Campaign }) {
    return (
        <div className="min-w-0">
            <p className="text-title-sm text-on-surface truncate">{campaign.name}</p>
            <p className="text-label-sm text-on-surface-variant font-mono">{campaign.code}</p>
        </div>
    );
}

function Period({ campaign }: { campaign: Campaign }) {
    return (
        <>
            {formatDate(campaign.start_date)} – {formatDate(campaign.end_date)}
        </>
    );
}
