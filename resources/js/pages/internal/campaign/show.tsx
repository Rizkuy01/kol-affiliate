import ConfirmDialog from '@/components/confirm-dialog';
import InitialsAvatar from '@/components/initials-avatar';
import ActivityTimeline from '@/components/internal/activity-timeline';
import CollaborationList from '@/components/internal/collaboration/collaboration-list';
import { PublishedGallery } from '@/components/internal/content/content-preview';
import SectionCard from '@/components/section-card';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { DropdownMenu, DropdownMenuContent, DropdownMenuItem, DropdownMenuTrigger } from '@/components/ui/dropdown-menu';
import InternalLayout from '@/layouts/internal-layout';
import { formatDate, formatNumber, formatRupiah } from '@/lib/format';
import { type ActivityEntry } from '@/types';
import { type Campaign, type CampaignStatusValue, type CampaignSummary } from '@/types/campaign';
import { type Collaboration } from '@/types/collaboration';
import { type DeliverableSummary } from '@/types/content';
import { Head, Link, router } from '@inertiajs/react';
import {
    Ban,
    CalendarDays,
    CalendarRange,
    CircleCheckBig,
    Ellipsis,
    Handshake,
    History,
    Images,
    Megaphone,
    Pencil,
    Play,
    Plus,
    Target,
    Trash2,
    UserRound,
    type LucideIcon,
} from 'lucide-react';
import { useState, type ReactNode } from 'react';

interface Props {
    campaign: Campaign;
    summary: CampaignSummary;
    collaborations: Collaboration[];
    publishedDeliverables: DeliverableSummary[] | null;
    activities: ActivityEntry[] | null;
    can: { update: boolean; changeStatus: boolean; delete: boolean; createCollaboration: boolean };
}

type PendingAction = { type: 'status'; status: CampaignStatusValue } | { type: 'delete' } | null;

/** Teks tombol dan dialog untuk setiap status tujuan (FR-CMP-02). */
const STATUS_ACTIONS: Record<
    CampaignStatusValue,
    { label: string; icon: LucideIcon; title: string; description: string; destructive?: boolean } | undefined
> = {
    draft: undefined,
    active: {
        label: 'Mulai campaign',
        icon: Play,
        title: 'Mulai campaign?',
        description: 'Status berubah menjadi Berjalan. Kerja sama dapat dihubungkan ke campaign ini.',
    },
    completed: {
        label: 'Tandai selesai',
        icon: CircleCheckBig,
        title: 'Tandai campaign selesai?',
        description: 'Status berubah menjadi Selesai dan campaign tidak dapat diubah lagi.',
    },
    cancelled: {
        label: 'Batalkan campaign',
        icon: Ban,
        title: 'Batalkan campaign?',
        description: 'Status berubah menjadi Dibatalkan dan campaign tidak dapat diubah lagi.',
        destructive: true,
    },
};

export default function CampaignShow({ campaign, summary, collaborations, publishedDeliverables, activities, can }: Props) {
    const [pending, setPending] = useState<PendingAction>(null);
    const [processing, setProcessing] = useState(false);

    const runPending = () => {
        if (!pending) return;
        const options = {
            preserveScroll: true,
            onStart: () => setProcessing(true),
            onFinish: () => {
                setProcessing(false);
                setPending(null);
            },
        };

        if (pending.type === 'delete') {
            router.delete(route('internal.campaign.destroy', campaign.ulid), options);
        } else {
            router.patch(route('internal.campaign.status', campaign.ulid), { status: pending.status }, options);
        }
    };

    const forwardStatus = campaign.next_statuses.find((s) => s.value !== 'cancelled');
    const canCancel = campaign.next_statuses.some((s) => s.value === 'cancelled');
    const forwardAction = forwardStatus ? STATUS_ACTIONS[forwardStatus.value] : undefined;
    const pendingAction = pending?.type === 'status' ? STATUS_ACTIONS[pending.status] : undefined;
    const showMenu = (can.changeStatus && canCancel) || can.delete;

    return (
        <InternalLayout breadcrumbs={[{ title: 'Campaign', href: route('internal.campaign.index') }, { title: campaign.code }]}>
            <Head title={campaign.name} />

            <section className="panel overflow-hidden">
                <div className="h-16 bg-gradient-to-r from-[#d9f1f8] via-[#e6f0fb] to-[#efe9ff]" aria-hidden="true" />
                <div className="flex flex-col gap-5 px-5 pb-5 md:px-6 md:pb-6">
                    <div className="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                        <div className="flex min-w-0 items-start gap-4">
                            <span
                                className="bg-primary-soft text-on-primary-soft ring-surface-container-lowest -mt-8 inline-flex size-16 shrink-0 items-center justify-center rounded-2xl ring-4"
                                aria-hidden="true"
                            >
                                <Megaphone className="size-7" />
                            </span>
                            <div className="min-w-0 pt-2">
                                <p className="text-label-md text-on-surface-variant font-mono">{campaign.code}</p>
                                <h1 className="text-headline-md md:text-headline-lg text-on-surface">{campaign.name}</h1>
                                <div className="mt-1.5">
                                    <Badge variant={campaign.status.badge} dot>
                                        {campaign.status.label}
                                    </Badge>
                                </div>
                            </div>
                        </div>

                        <div className="flex shrink-0 flex-wrap gap-2 sm:pt-4">
                            {can.changeStatus && forwardStatus && forwardAction && (
                                <Button onClick={() => setPending({ type: 'status', status: forwardStatus.value })}>
                                    <forwardAction.icon />
                                    {forwardAction.label}
                                </Button>
                            )}
                            {can.update && (
                                <Button variant="outline" asChild>
                                    <Link href={route('internal.campaign.edit', campaign.ulid)}>
                                        <Pencil />
                                        Ubah
                                    </Link>
                                </Button>
                            )}
                            {showMenu && (
                                <DropdownMenu>
                                    <DropdownMenuTrigger asChild>
                                        <Button variant="outline" size="icon" aria-label="Aksi lainnya">
                                            <Ellipsis />
                                        </Button>
                                    </DropdownMenuTrigger>
                                    <DropdownMenuContent align="end">
                                        {can.changeStatus && canCancel && (
                                            <DropdownMenuItem
                                                className="cursor-pointer"
                                                onSelect={() => setPending({ type: 'status', status: 'cancelled' })}
                                            >
                                                <Ban className="mr-2 size-4" />
                                                Batalkan campaign
                                            </DropdownMenuItem>
                                        )}
                                        {can.delete && (
                                            <DropdownMenuItem
                                                className="text-error focus:text-error cursor-pointer"
                                                onSelect={() => setPending({ type: 'delete' })}
                                            >
                                                <Trash2 className="mr-2 size-4" />
                                                Hapus campaign
                                            </DropdownMenuItem>
                                        )}
                                    </DropdownMenuContent>
                                </DropdownMenu>
                            )}
                        </div>
                    </div>

                    <dl className="border-outline-variant grid gap-4 border-t pt-5 sm:grid-cols-2 xl:grid-cols-4">
                        <Fact icon={CalendarRange} label="Periode">
                            <span className="tabular">
                                {formatDate(campaign.start_date)} – {formatDate(campaign.end_date)}
                            </span>
                        </Fact>
                        <Fact icon={CalendarDays} label="Waktu">
                            <PeriodHint campaign={campaign} />
                        </Fact>
                        <Fact icon={UserRound} label="PIC">
                            {campaign.pic ? (
                                <span className="flex items-center gap-2">
                                    <InitialsAvatar name={campaign.pic.name} size="sm" />
                                    {campaign.pic.name}
                                </span>
                            ) : (
                                '—'
                            )}
                        </Fact>
                        <Fact icon={Handshake} label="Kerja sama">
                            <span className="tabular">{formatNumber(summary.collaborations)}</span>
                        </Fact>
                    </dl>
                </div>
            </section>

            <div className="grid items-start gap-6 lg:grid-cols-[minmax(0,1fr)_340px]">
                <div className="flex min-w-0 flex-col gap-6">
                    <SectionCard
                        title="Ringkasan"
                        icon={Target}
                        tone="emerald"
                        description="Terisi otomatis dari kerja sama, produk, konten, dan pembayaran yang terhubung."
                    >
                        <dl className="grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
                            <Metric label="Talent unik" value={formatNumber(summary.talents)} />
                            <Metric label="Nilai barter" value={formatRupiah(summary.barter_value)} />
                            <Metric
                                label="Progres konten"
                                value={`${formatNumber(summary.deliverables_published)} / ${formatNumber(summary.deliverables_total)}`}
                                hint="tayang / total"
                            />
                            <Metric label="Pembayaran diajukan" value={formatRupiah(summary.payment_submitted)} />
                            <Metric label="Pembayaran dibayar" value={formatRupiah(summary.payment_paid)} />
                        </dl>
                    </SectionCard>

                    <SectionCard
                        title="Kerja sama"
                        icon={Handshake}
                        tone="violet"
                        action={
                            can.createCollaboration && (
                                <Button variant="outline" size="sm" asChild>
                                    <Link href={route('internal.collaboration.create', { campaign: campaign.ulid })}>
                                        <Plus />
                                        Buat kerja sama
                                    </Link>
                                </Button>
                            )
                        }
                    >
                        <CollaborationList collaborations={collaborations} show="talent" emptyText="Belum ada kerja sama di campaign ini." />
                    </SectionCard>

                    {publishedDeliverables && (
                        <SectionCard
                            title="Galeri konten tayang"
                            icon={Images}
                            tone="sky"
                            description={
                                publishedDeliverables.length > 0
                                    ? `${formatNumber(publishedDeliverables.length)} konten tayang dari talent di campaign ini. Klik pratinjau untuk membuka kontennya.`
                                    : 'Konten yang sudah tayang dari talent di campaign ini akan tampil di sini.'
                            }
                        >
                            {publishedDeliverables.length > 0 ? (
                                <PublishedGallery deliverables={publishedDeliverables} showTalent heading={false} />
                            ) : (
                                <p className="text-body-md text-on-surface-variant">Belum ada konten yang tayang.</p>
                            )}
                        </SectionCard>
                    )}

                    {activities && (
                        <SectionCard title="Riwayat" icon={History} tone="sky">
                            <ActivityTimeline activities={activities} />
                        </SectionCard>
                    )}
                </div>

                <SectionCard title="Tujuan & deskripsi" icon={Megaphone} tone="amber">
                    <div className="flex flex-col gap-4">
                        <TextBlock label="Tujuan">{campaign.objective}</TextBlock>
                        <TextBlock label="Deskripsi">{campaign.description}</TextBlock>
                    </div>
                </SectionCard>
            </div>

            <ConfirmDialog
                open={pending !== null}
                onOpenChange={(open) => !open && !processing && setPending(null)}
                processing={processing}
                destructive={pending?.type === 'delete' || pendingAction?.destructive}
                title={pending?.type === 'delete' ? 'Hapus campaign?' : (pendingAction?.title ?? '')}
                description={
                    pending?.type === 'delete' ? (
                        <>
                            <strong>{campaign.name}</strong> tidak akan tampil lagi di daftar campaign. Riwayatnya tetap tersimpan.
                        </>
                    ) : (
                        pendingAction?.description
                    )
                }
                confirmLabel={pending?.type === 'delete' ? 'Hapus' : (pendingAction?.label ?? 'Lanjutkan')}
                onConfirm={runPending}
            />
        </InternalLayout>
    );
}

/** "Mulai 3 hari lagi", "Hari ke-5 dari 30", atau "Berakhir 2 hari lalu". */
function PeriodHint({ campaign }: { campaign: Campaign }) {
    const day = 24 * 60 * 60 * 1000;
    const today = new Date();
    today.setHours(0, 0, 0, 0);
    const start = new Date(`${campaign.start_date}T00:00:00`);
    const end = new Date(`${campaign.end_date}T00:00:00`);
    const total = Math.round((end.getTime() - start.getTime()) / day) + 1;

    if (today < start) {
        const days = Math.round((start.getTime() - today.getTime()) / day);
        return <>Mulai {days === 1 ? 'besok' : `${days} hari lagi`}</>;
    }

    if (today > end) {
        const days = Math.round((today.getTime() - end.getTime()) / day);
        return <>Periode berakhir {days === 1 ? 'kemarin' : `${days} hari lalu`}</>;
    }

    const current = Math.round((today.getTime() - start.getTime()) / day) + 1;
    return (
        <span className="flex flex-col gap-1.5">
            <span className="tabular">
                Hari ke-{current} dari {total}
            </span>
            <span className="bg-surface-container h-1.5 w-full max-w-40 overflow-hidden rounded-full" aria-hidden="true">
                <span className="bg-primary block h-full rounded-full" style={{ width: `${Math.round((current / total) * 100)}%` }} />
            </span>
        </span>
    );
}

function Fact({ icon: Icon, label, children }: { icon: LucideIcon; label: string; children: ReactNode }) {
    return (
        <div className="flex min-w-0 items-start gap-3">
            <span
                className="bg-surface-container-low text-on-surface-variant inline-flex size-9 shrink-0 items-center justify-center rounded-lg"
                aria-hidden="true"
            >
                <Icon className="size-4" />
            </span>
            <div className="min-w-0 flex-1">
                <dt className="text-label-sm text-outline tracking-wide uppercase">{label}</dt>
                <dd className="text-body-md text-on-surface mt-0.5 break-words">{children}</dd>
            </div>
        </div>
    );
}

function Metric({ label, value, hint }: { label: string; value: string; hint?: string }) {
    return (
        <div className="bg-surface-container-low/70 rounded-xl px-4 py-3">
            <dt className="text-label-md text-on-surface-variant">{label}</dt>
            <dd className="font-heading text-on-surface tabular mt-1 text-[20px] leading-tight font-bold">
                {value}
                {hint && <span className="text-body-sm text-on-surface-variant ml-1.5 font-normal">{hint}</span>}
            </dd>
        </div>
    );
}

function TextBlock({ label, children }: { label: string; children: string | null }) {
    return (
        <div>
            <p className="text-label-md text-on-surface-variant">{label}</p>
            <p className="text-body-md text-on-surface mt-1 whitespace-pre-line">{children || <span className="text-on-surface-variant">—</span>}</p>
        </div>
    );
}
