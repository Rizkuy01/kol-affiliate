import ConfirmDialog from '@/components/confirm-dialog';
import InitialsAvatar from '@/components/initials-avatar';
import InputError from '@/components/input-error';
import ActivityTimeline from '@/components/internal/activity-timeline';
import ProductsTab from '@/components/internal/collaboration/products-tab';
import DeliverablesTab from '@/components/internal/content/deliverables-tab';
import PaymentsTab from '@/components/internal/payment/payments-tab';
import ShipmentsTab from '@/components/internal/shipment/shipments-tab';
import SectionCard from '@/components/section-card';
import SegmentedTabs from '@/components/segmented-tabs';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { DropdownMenu, DropdownMenuContent, DropdownMenuItem, DropdownMenuTrigger } from '@/components/ui/dropdown-menu';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { NativeSelect } from '@/components/ui/native-select';
import { Textarea } from '@/components/ui/textarea';
import InternalLayout from '@/layouts/internal-layout';
import { formatDate, formatDateTime, formatFileSize, formatNumber, formatRupiah } from '@/lib/format';
import { cn } from '@/lib/utils';
import { type ActivityEntry, type Option } from '@/types';
import { type Collaboration, type CollaborationDocument, type CollaborationStatusValue } from '@/types/collaboration';
import { type DeliverableFormOptions, type DeliverableSummary } from '@/types/content';
import { type PaymentFormOptions, type PaymentRequestSummary } from '@/types/payment';
import { type ProductAllocation, type ProductOption } from '@/types/product';
import { type ShipmentFormOptions, type ShipmentSummary } from '@/types/shipment';
import { Head, Link, router, useForm } from '@inertiajs/react';
import {
    Ban,
    CalendarDays,
    CircleCheckBig,
    CirclePause,
    Download,
    Ellipsis,
    FileText,
    Handshake,
    History,
    Lock,
    Megaphone,
    MessageSquareText,
    Package,
    Pencil,
    Play,
    Receipt,
    Rocket,
    Trash2,
    TriangleAlert,
    Truck,
    Upload,
    UserRound,
    Video,
    type LucideIcon,
} from 'lucide-react';
import { useState, type FormEventHandler, type ReactNode } from 'react';

interface Props {
    collaboration: Collaboration;
    talentUsername: string | null;
    documents: CollaborationDocument[];
    documentCategories: Option[];
    completionBlockers: string[];
    allocations: ProductAllocation[];
    productOptions: ProductOption[];
    /** null bila pengguna tidak berhak melihat pengiriman (Finance). */
    shipments: ShipmentSummary[] | null;
    shipmentForm: ShipmentFormOptions | null;
    /** null bila pengguna tidak berhak melihat konten (Finance). */
    deliverables: DeliverableSummary[] | null;
    deliverableForm: DeliverableFormOptions | null;
    /** null bila pengguna tidak berhak melihat pembayaran. */
    paymentRequests: PaymentRequestSummary[] | null;
    paymentForm: PaymentFormOptions | null;
    activities: ActivityEntry[] | null;
    can: {
        update: boolean;
        changeStatus: boolean;
        delete: boolean;
        manageDocuments: boolean;
        manageProducts: boolean;
        createShipment: boolean;
        createDeliverable: boolean;
        createPayment: boolean;
    };
}

type PendingAction =
    | { type: 'status'; status: CollaborationStatusValue }
    | { type: 'delete' }
    | { type: 'document'; document: CollaborationDocument }
    | null;

type Tab = 'ringkasan' | 'produk' | 'pengiriman' | 'konten' | 'pembayaran' | 'dokumen' | 'riwayat';
const TAB_VALUES: Tab[] = ['ringkasan', 'produk', 'pengiriman', 'konten', 'pembayaran', 'dokumen', 'riwayat'];

interface StatusAction {
    label: string;
    icon: LucideIcon;
    title: string;
    description: string;
    destructive?: boolean;
}

/** Teks tombol dan dialog untuk setiap status tujuan (FR-COL-03). */
const STATUS_ACTIONS: Record<CollaborationStatusValue, StatusAction | undefined> = {
    draft: undefined,
    agreed: {
        label: 'Tandai disepakati',
        icon: Handshake,
        title: 'Tandai kerja sama disepakati?',
        description: 'Kesepakatan dengan talent sudah final. Produk, konten, dan pembayaran dapat mulai dicatat.',
    },
    in_progress: {
        label: 'Mulai berjalan',
        icon: Play,
        title: 'Mulai kerja sama?',
        description: 'Status berubah menjadi Berjalan.',
    },
    on_hold: {
        label: 'Tunda',
        icon: CirclePause,
        title: 'Tunda kerja sama?',
        description: 'Status berubah menjadi Ditunda. Kerja sama dapat dilanjutkan ke status sebelumnya kapan saja.',
    },
    completed: {
        label: 'Tandai selesai',
        icon: CircleCheckBig,
        title: 'Tandai kerja sama selesai?',
        description: 'Status berubah menjadi Selesai dan kerja sama tidak dapat diubah lagi.',
    },
    cancelled: {
        label: 'Batalkan kerja sama',
        icon: Ban,
        title: 'Batalkan kerja sama?',
        description: 'Status berubah menjadi Dibatalkan dan kerja sama tidak dapat diubah lagi.',
        destructive: true,
    },
};

export default function CollaborationShow({
    collaboration,
    talentUsername,
    documents,
    documentCategories,
    completionBlockers,
    allocations,
    productOptions,
    shipments,
    shipmentForm,
    deliverables,
    deliverableForm,
    paymentRequests,
    paymentForm,
    activities,
    can,
}: Props) {
    // ?tab=konten dsb. membuka tab tertentu, mis. setelah menghapus konten.
    const [tab, setTab] = useState<Tab>(() => {
        const requested = typeof window === 'undefined' ? null : new URLSearchParams(window.location.search).get('tab');
        return requested && TAB_VALUES.includes(requested as Tab) ? (requested as Tab) : 'ringkasan';
    });
    const [pending, setPending] = useState<PendingAction>(null);
    const [processing, setProcessing] = useState(false);

    const isOnHold = collaboration.status.value === 'on_hold';
    const actionFor = (status: CollaborationStatusValue): StatusAction | undefined => {
        const action = STATUS_ACTIONS[status];
        if (!isOnHold || !action || status === 'cancelled') return action;

        return {
            ...action,
            label: 'Lanjutkan',
            icon: Rocket,
            title: 'Lanjutkan kerja sama?',
            description: `Status kembali menjadi ${collaboration.status_before_hold ?? 'status sebelumnya'}.`,
        };
    };

    const forwardStatus = collaboration.next_statuses.find((s) => s.value !== 'cancelled' && s.value !== 'on_hold');
    const canHold = collaboration.next_statuses.some((s) => s.value === 'on_hold');
    const canCancel = collaboration.next_statuses.some((s) => s.value === 'cancelled');
    const forwardAction = forwardStatus ? actionFor(forwardStatus.value) : undefined;
    const showMenu = (can.changeStatus && (canHold || canCancel)) || can.delete;

    const pendingStatus = pending?.type === 'status' ? pending.status : null;
    const needsExceptionNote = pendingStatus === 'completed' && completionBlockers.length > 0;
    const pendingAction = pendingStatus ? actionFor(pendingStatus) : undefined;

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
            router.delete(route('internal.collaboration.destroy', collaboration.ulid), options);
        } else if (pending.type === 'document') {
            router.delete(route('internal.collaboration.dokumen.destroy', [collaboration.ulid, pending.document.ulid]), options);
        } else {
            router.patch(route('internal.collaboration.status', collaboration.ulid), { status: pending.status }, options);
        }
    };

    const tabs: { value: Tab; label: string }[] = [
        { value: 'ringkasan', label: 'Ringkasan' },
        { value: 'produk', label: `Produk${allocations.length ? ` (${allocations.length})` : ''}` },
        ...(shipments ? [{ value: 'pengiriman' as Tab, label: `Pengiriman${shipments.length ? ` (${shipments.length})` : ''}` }] : []),
        ...(deliverables ? [{ value: 'konten' as Tab, label: `Konten${deliverables.length ? ` (${deliverables.length})` : ''}` }] : []),
        ...(paymentRequests
            ? [{ value: 'pembayaran' as Tab, label: `Pembayaran${paymentRequests.length ? ` (${paymentRequests.length})` : ''}` }]
            : []),
        { value: 'dokumen', label: `Dokumen${documents.length ? ` (${documents.length})` : ''}` },
        ...(activities ? [{ value: 'riwayat' as Tab, label: 'Riwayat' }] : []),
    ];

    return (
        <InternalLayout breadcrumbs={[{ title: 'Kerja sama', href: route('internal.collaboration.index') }, { title: collaboration.reference_no }]}>
            <Head title={`${collaboration.reference_no} · ${collaboration.talent.name}`} />

            <section className="panel overflow-hidden">
                <div className="h-16 bg-gradient-to-r from-[#e6f0fb] via-[#efe9ff] to-[#fdeef4]" aria-hidden="true" />
                <div className="flex flex-col gap-5 px-5 pb-5 md:px-6 md:pb-6">
                    <div className="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                        <div className="flex min-w-0 items-start gap-4">
                            <span
                                className="bg-violet-soft text-on-violet-soft ring-surface-container-lowest -mt-8 inline-flex size-16 shrink-0 items-center justify-center rounded-2xl ring-4"
                                aria-hidden="true"
                            >
                                <Handshake className="size-7" />
                            </span>
                            <div className="min-w-0 pt-2">
                                <p className="text-label-md text-on-surface-variant font-mono">{collaboration.reference_no}</p>
                                <h1 className="text-headline-md md:text-headline-lg text-on-surface">{collaboration.talent.name}</h1>
                                <div className="mt-1.5 flex flex-wrap items-center gap-2">
                                    <Badge variant={collaboration.status.badge} dot>
                                        {collaboration.status.label}
                                    </Badge>
                                    <Badge variant="neutral">{collaboration.type.label}</Badge>
                                    {isOnHold && collaboration.status_before_hold && (
                                        <span className="text-body-sm text-on-surface-variant">sebelumnya {collaboration.status_before_hold}</span>
                                    )}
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
                                    <Link href={route('internal.collaboration.edit', collaboration.ulid)}>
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
                                        {can.changeStatus && canHold && (
                                            <DropdownMenuItem
                                                className="cursor-pointer"
                                                onSelect={() => setPending({ type: 'status', status: 'on_hold' })}
                                            >
                                                <CirclePause className="mr-2 size-4" />
                                                Tunda kerja sama
                                            </DropdownMenuItem>
                                        )}
                                        {can.changeStatus && canCancel && (
                                            <DropdownMenuItem
                                                className="cursor-pointer"
                                                onSelect={() => setPending({ type: 'status', status: 'cancelled' })}
                                            >
                                                <Ban className="mr-2 size-4" />
                                                Batalkan kerja sama
                                            </DropdownMenuItem>
                                        )}
                                        {can.delete && (
                                            <DropdownMenuItem
                                                className="text-error focus:text-error cursor-pointer"
                                                onSelect={() => setPending({ type: 'delete' })}
                                            >
                                                <Trash2 className="mr-2 size-4" />
                                                Hapus kerja sama
                                            </DropdownMenuItem>
                                        )}
                                    </DropdownMenuContent>
                                </DropdownMenu>
                            )}
                        </div>
                    </div>

                    <dl className="border-outline-variant grid gap-4 border-t pt-5 sm:grid-cols-2 xl:grid-cols-4">
                        <Fact icon={UserRound} label="Talent">
                            <Link href={route('internal.talent.show', collaboration.talent.ulid)} className="text-primary hover:underline">
                                {collaboration.talent.name}
                            </Link>
                            {talentUsername && <span className="text-on-surface-variant block text-[13px]">{talentUsername}</span>}
                        </Fact>
                        <Fact icon={Megaphone} label="Campaign">
                            {collaboration.campaign ? (
                                <Link href={route('internal.campaign.show', collaboration.campaign.ulid)} className="text-primary hover:underline">
                                    {collaboration.campaign.name}
                                </Link>
                            ) : (
                                <span className="text-on-surface-variant">Tanpa campaign</span>
                            )}
                        </Fact>
                        <Fact icon={CalendarDays} label="Tanggal kesepakatan">
                            <span className="tabular">{formatDate(collaboration.agreement_date)}</span>
                        </Fact>
                        <Fact icon={UserRound} label="PIC">
                            {collaboration.pic ? (
                                <span className="flex items-center gap-2">
                                    <InitialsAvatar name={collaboration.pic.name} size="sm" />
                                    {collaboration.pic.name}
                                </span>
                            ) : (
                                '—'
                            )}
                        </Fact>
                    </dl>
                </div>
            </section>

            <SegmentedTabs label="Bagian kerja sama" options={tabs} value={tab} onChange={(v) => setTab(v as Tab)} className="self-start" />

            {tab === 'ringkasan' && (
                <SummaryTab
                    collaboration={collaboration}
                    allocations={allocations}
                    shipments={shipments}
                    deliverables={deliverables}
                    paymentRequests={paymentRequests}
                    onOpen={setTab}
                />
            )}
            {tab === 'produk' && (
                <ProductsTab collaboration={collaboration} allocations={allocations} productOptions={productOptions} canManage={can.manageProducts} />
            )}
            {tab === 'pengiriman' && shipments && (
                <ShipmentsTab
                    collaboration={collaboration}
                    shipments={shipments}
                    allocations={allocations}
                    formOptions={shipmentForm}
                    canCreate={can.createShipment}
                />
            )}
            {tab === 'konten' && deliverables && (
                <DeliverablesTab
                    collaboration={collaboration}
                    deliverables={deliverables}
                    formOptions={deliverableForm}
                    canCreate={can.createDeliverable}
                />
            )}
            {tab === 'pembayaran' && paymentRequests && (
                <PaymentsTab collaboration={collaboration} requests={paymentRequests} formOptions={paymentForm} canCreate={can.createPayment} />
            )}
            {tab === 'dokumen' && (
                <DocumentsTab
                    collaboration={collaboration}
                    documents={documents}
                    categories={documentCategories}
                    canManage={can.manageDocuments}
                    onDelete={(document) => setPending({ type: 'document', document })}
                />
            )}
            {tab === 'riwayat' && activities && (
                <SectionCard title="Riwayat" icon={History} tone="sky">
                    <ActivityTimeline activities={activities} />
                </SectionCard>
            )}

            <ConfirmDialog
                open={pending !== null && !needsExceptionNote}
                onOpenChange={(open) => !open && !processing && setPending(null)}
                processing={processing}
                destructive={pending?.type === 'delete' || pending?.type === 'document' || pendingAction?.destructive}
                title={
                    pending?.type === 'delete' ? 'Hapus kerja sama?' : pending?.type === 'document' ? 'Hapus dokumen?' : (pendingAction?.title ?? '')
                }
                description={
                    pending?.type === 'delete' ? (
                        <>
                            <strong>{collaboration.reference_no}</strong> tidak akan tampil lagi di daftar kerja sama. Riwayatnya tetap tersimpan.
                        </>
                    ) : pending?.type === 'document' ? (
                        <>
                            <strong>{pending.document.original_name}</strong> akan dihapus dari kerja sama ini.
                        </>
                    ) : (
                        pendingAction?.description
                    )
                }
                confirmLabel={pending?.type === 'delete' || pending?.type === 'document' ? 'Hapus' : (pendingAction?.label ?? 'Lanjutkan')}
                onConfirm={runPending}
            />

            <CompletionDialog
                open={needsExceptionNote}
                collaboration={collaboration}
                blockers={completionBlockers}
                onClose={() => setPending(null)}
            />
        </InternalLayout>
    );
}

function SummaryTab({
    collaboration,
    allocations,
    shipments,
    deliverables,
    paymentRequests,
    onOpen,
}: {
    collaboration: Collaboration;
    allocations: ProductAllocation[];
    shipments: ShipmentSummary[] | null;
    deliverables: DeliverableSummary[] | null;
    paymentRequests: PaymentRequestSummary[] | null;
    onOpen: (tab: Tab) => void;
}) {
    const units = allocations.reduce((sum, a) => sum + a.quantity, 0);
    const barterValue = allocations.reduce((sum, a) => sum + a.total_value, 0);

    return (
        <div className="grid items-start gap-6 lg:grid-cols-[minmax(0,1fr)_340px]">
            <div className="flex min-w-0 flex-col gap-6">
                <SectionCard title="Status proses" icon={Rocket} tone="emerald" description="Ringkasan setiap tahap kerja sama.">
                    <div className="grid gap-3 sm:grid-cols-2">
                        <ProcessTile
                            icon={Handshake}
                            label="Kerja sama"
                            value={collaboration.status.label}
                            badge={collaboration.status.badge}
                            className="sm:col-span-2"
                        />
                        <ProcessTile
                            icon={Package}
                            label="Produk"
                            value={allocations.length ? `${formatNumber(units)} unit · ${formatRupiah(barterValue)}` : 'Belum ada produk'}
                            onOpen={() => onOpen('produk')}
                        />
                        {shipments && (
                            <ProcessTile
                                icon={Truck}
                                label="Pengiriman"
                                value={shipmentSummary(shipments, allocations)}
                                onOpen={() => onOpen('pengiriman')}
                            />
                        )}
                        {deliverables && (
                            <ProcessTile icon={Video} label="Konten" value={deliverableSummary(deliverables)} onOpen={() => onOpen('konten')} />
                        )}
                        {paymentRequests && (
                            <ProcessTile
                                icon={Receipt}
                                label="Pembayaran"
                                value={paymentSummary(paymentRequests)}
                                onOpen={() => onOpen('pembayaran')}
                            />
                        )}
                    </div>
                </SectionCard>

                {collaboration.completion_exception_note && (
                    <SectionCard
                        title="Catatan pengecualian"
                        icon={TriangleAlert}
                        tone="amber"
                        description="Kerja sama ditutup walau ada kewajiban yang belum tuntas."
                    >
                        <p className="text-body-md text-on-surface whitespace-pre-line">{collaboration.completion_exception_note}</p>
                    </SectionCard>
                )}
            </div>

            <SectionCard title="Catatan" icon={MessageSquareText} tone="violet">
                <div className="flex flex-col gap-4">
                    <TextBlock label="Catatan untuk talent" hint="Tampil di portal talent">
                        {collaboration.notes_for_talent}
                    </TextBlock>
                    <TextBlock label="Catatan internal" hint="Hanya untuk tim internal" locked>
                        {collaboration.internal_notes}
                    </TextBlock>
                </div>
            </SectionCard>
        </div>
    );
}

/** Ringkasan pembayaran untuk tile Status proses, mis. "Rp 2.000.000 dari Rp 5.000.000 dibayar · 1 termin lewat jatuh tempo". */
function paymentSummary(requests: PaymentRequestSummary[]): string {
    const active = requests.filter((r) => r.status.value !== 'cancelled');
    if (active.length === 0) return 'Belum ada pengajuan';

    const total = active.reduce((sum, r) => sum + r.total_amount, 0);
    const paid = active.reduce((sum, r) => sum + r.paid_amount, 0);
    if (paid >= total) return `Lunas · ${formatRupiah(total)}`;
    const overdue = active.filter((r) => r.next_term?.is_overdue).length;
    return `${formatRupiah(paid)} dari ${formatRupiah(total)} dibayar${overdue ? ` · ${overdue} termin lewat jatuh tempo` : ''}`;
}

/** Ringkasan konten untuk tile Status proses, mis. "2 dari 5 tayang · 1 menunggu review · 1 terlambat". */
function deliverableSummary(deliverables: DeliverableSummary[]): string {
    const active = deliverables.filter((d) => d.status.value !== 'cancelled');
    if (active.length === 0) return 'Belum ada konten';

    const published = active.filter((d) => d.status.value === 'published').length;
    const review = active.filter((d) => d.status.value === 'in_review').length;
    const revision = active.filter((d) => d.status.value === 'revision_required').length;
    const overdue = active.filter((d) => d.deadline_flag === 'overdue').length;
    const parts = [`${published} dari ${active.length} tayang`];
    if (review) parts.push(`${review} menunggu review`);
    if (revision) parts.push(`${revision} perlu revisi`);
    if (overdue) parts.push(`${overdue} terlambat`);

    return parts.join(' · ');
}

/** Ringkasan pengiriman untuk tile Status proses, mis. "1 dari 2 diterima · 1 macet". */
function shipmentSummary(shipments: ShipmentSummary[], allocations: ProductAllocation[]): string {
    const allocated = allocations.reduce((sum, a) => sum + a.quantity, 0);
    const shipped = allocations.reduce((sum, a) => sum + a.shipped_quantity, 0);
    const active = shipments.filter((s) => s.status.value !== 'cancelled');

    if (active.length === 0) {
        return allocated > 0 ? `Belum dikirim · ${formatNumber(allocated)} unit menunggu` : 'Belum ada pengiriman';
    }

    const delivered = active.filter((s) => s.status.value === 'delivered').length;
    const stuck = active.filter((s) => s.is_stuck).length;
    const problem = active.filter((s) => s.status.value === 'failed' || s.status.value === 'returned').length;
    const parts = [`${delivered} dari ${active.length} diterima`];
    if (stuck) parts.push(`${stuck} macet`);
    if (problem) parts.push(`${problem} bermasalah`);
    if (shipped < allocated) parts.push(`${formatNumber(allocated - shipped)} unit belum dikirim`);

    return parts.join(' · ');
}

function ProcessTile({
    icon: Icon,
    label,
    value,
    badge,
    onOpen,
    className,
}: {
    icon: LucideIcon;
    label: string;
    value: string;
    badge?: Collaboration['status']['badge'];
    onOpen?: () => void;
    className?: string;
}) {
    return (
        <div className={cn('bg-surface-container-low/70 flex items-center gap-3 rounded-xl px-4 py-3', className)}>
            <span
                className="bg-surface-container-lowest text-on-surface-variant inline-flex size-9 shrink-0 items-center justify-center rounded-lg"
                aria-hidden="true"
            >
                <Icon className="size-4" />
            </span>
            <div className="min-w-0 flex-1">
                <p className="text-label-md text-on-surface-variant">{label}</p>
                {badge ? (
                    <Badge variant={badge} dot className="mt-1">
                        {value}
                    </Badge>
                ) : (
                    <p className="text-body-md text-on-surface-variant mt-0.5">{value}</p>
                )}
            </div>
            {onOpen && (
                <Button variant="ghost" size="sm" className="text-primary" onClick={onOpen}>
                    Lihat
                </Button>
            )}
        </div>
    );
}

function DocumentsTab({
    collaboration,
    documents,
    categories,
    canManage,
    onDelete,
}: {
    collaboration: Collaboration;
    documents: CollaborationDocument[];
    categories: Option[];
    canManage: boolean;
    onDelete: (document: CollaborationDocument) => void;
}) {
    const { data, setData, post, processing, errors, reset } = useForm<{ category: string; file: File | null }>({
        category: categories[0]?.value ?? '',
        file: null,
    });
    const [inputKey, setInputKey] = useState(0);

    const submit: FormEventHandler = (e) => {
        e.preventDefault();
        post(route('internal.collaboration.dokumen.store', collaboration.ulid), {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => {
                reset('file');
                setInputKey((key) => key + 1);
            },
        });
    };

    return (
        <SectionCard title="Dokumen" icon={FileText} tone="primary" description="Kontrak dan dokumen pendukung kerja sama.">
            <div className="flex flex-col gap-5">
                {canManage && (
                    <form
                        onSubmit={submit}
                        className="bg-surface-container-low/70 grid gap-3 rounded-xl p-4 md:grid-cols-[260px_1fr_auto] md:items-start"
                    >
                        <div className="flex flex-col gap-1.5">
                            <Label htmlFor="category" className="text-label-md">
                                Jenis dokumen
                            </Label>
                            <NativeSelect id="category" value={data.category} onChange={(e) => setData('category', e.target.value)}>
                                {categories.map((option) => (
                                    <option key={option.value} value={option.value}>
                                        {option.label}
                                    </option>
                                ))}
                            </NativeSelect>
                            <InputError message={errors.category} />
                        </div>
                        <div className="flex flex-col gap-1.5">
                            <Label htmlFor="file" className="text-label-md">
                                File
                            </Label>
                            <Input
                                key={inputKey}
                                id="file"
                                type="file"
                                accept=".pdf,.jpg,.jpeg,.png"
                                className="h-auto py-2"
                                aria-invalid={Boolean(errors.file)}
                                onChange={(e) => setData('file', e.target.files?.[0] ?? null)}
                            />
                            <p className="text-body-sm text-on-surface-variant">PDF, JPG, atau PNG, maksimal 5 MB.</p>
                            <InputError message={errors.file} />
                        </div>
                        <Button type="submit" className="md:mt-[26px]" disabled={processing || !data.file}>
                            <Upload />
                            Unggah
                        </Button>
                    </form>
                )}

                {documents.length === 0 ? (
                    <div className="border-outline-variant text-on-surface-variant rounded-xl border border-dashed px-4 py-8 text-center">
                        <p className="text-body-md">Belum ada dokumen.</p>
                    </div>
                ) : (
                    <ul className="divide-outline-variant/60 border-outline-variant divide-y rounded-xl border">
                        {documents.map((document) => (
                            <li key={document.ulid} className="flex items-center gap-3 px-4 py-3">
                                <span
                                    className="bg-primary-soft text-on-primary-soft inline-flex size-9 shrink-0 items-center justify-center rounded-lg"
                                    aria-hidden="true"
                                >
                                    <FileText className="size-4" />
                                </span>
                                <div className="min-w-0 flex-1">
                                    <p className="text-title-sm text-on-surface truncate">{document.original_name}</p>
                                    <p className="text-body-sm text-on-surface-variant">
                                        {document.category} · {formatFileSize(document.size_bytes)} · {formatDateTime(document.created_at)}
                                        {document.uploaded_by && <> · {document.uploaded_by}</>}
                                    </p>
                                </div>
                                <Button variant="ghost" size="icon" asChild>
                                    <a href={document.url} aria-label={`Unduh ${document.original_name}`}>
                                        <Download />
                                    </a>
                                </Button>
                                {canManage && (
                                    <Button
                                        variant="ghost"
                                        size="icon"
                                        className="text-error"
                                        aria-label={`Hapus ${document.original_name}`}
                                        onClick={() => onDelete(document)}
                                    >
                                        <Trash2 />
                                    </Button>
                                )}
                            </li>
                        ))}
                    </ul>
                )}
            </div>
        </SectionCard>
    );
}

/** Menutup kerja sama yang masih punya kewajiban terbuka wajib disertai catatan (FR-COL-07). */
function CompletionDialog({
    open,
    collaboration,
    blockers,
    onClose,
}: {
    open: boolean;
    collaboration: Collaboration;
    blockers: string[];
    onClose: () => void;
}) {
    const { data, setData, patch, processing, errors, reset, clearErrors } = useForm({ status: 'completed', completion_exception_note: '' });

    const close = () => {
        if (processing) return;
        reset();
        clearErrors();
        onClose();
    };

    const submit: FormEventHandler = (e) => {
        e.preventDefault();
        patch(route('internal.collaboration.status', collaboration.ulid), { preserveScroll: true, onSuccess: close });
    };

    return (
        <Dialog open={open} onOpenChange={(value) => !value && close()}>
            <DialogContent className="sm:max-w-lg">
                <form onSubmit={submit} className="flex flex-col gap-4">
                    <DialogHeader>
                        <DialogTitle>Tutup kerja sama dengan pengecualian?</DialogTitle>
                        <DialogDescription>Masih ada kewajiban yang belum tuntas:</DialogDescription>
                    </DialogHeader>
                    <ul className="bg-amber-soft text-on-amber-soft text-body-md list-disc rounded-xl py-3 pr-4 pl-8">
                        {blockers.map((blocker) => (
                            <li key={blocker}>{blocker}</li>
                        ))}
                    </ul>
                    <div className="flex flex-col gap-1.5">
                        <Label htmlFor="completion_exception_note" className="text-label-md">
                            Catatan pengecualian
                        </Label>
                        <Textarea
                            id="completion_exception_note"
                            rows={3}
                            value={data.completion_exception_note}
                            onChange={(e) => setData('completion_exception_note', e.target.value)}
                            aria-invalid={Boolean(errors.completion_exception_note)}
                        />
                        <InputError message={errors.completion_exception_note} />
                    </div>
                    <DialogFooter>
                        <Button type="button" variant="outline" onClick={close} disabled={processing}>
                            Batal
                        </Button>
                        <Button type="submit" disabled={processing || data.completion_exception_note.trim() === ''}>
                            Tandai selesai
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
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

function TextBlock({ label, hint, locked, children }: { label: string; hint: string; locked?: boolean; children: string | null }) {
    return (
        <div>
            <p className="text-label-md text-on-surface-variant flex items-center gap-1.5">
                {locked && <Lock className="size-3.5" aria-hidden="true" />}
                {label}
            </p>
            <p className="text-body-sm text-outline">{hint}</p>
            <p className="text-body-md text-on-surface mt-1 whitespace-pre-line">{children || <span className="text-on-surface-variant">—</span>}</p>
        </div>
    );
}
