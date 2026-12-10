import ConfirmDialog from '@/components/confirm-dialog';
import InputError from '@/components/input-error';
import ActivityTimeline from '@/components/internal/activity-timeline';
import ProductThumb from '@/components/internal/product/product-thumb';
import AwbLink from '@/components/internal/shipment/awb-link';
import ShipmentFormDialog from '@/components/internal/shipment/shipment-form-dialog';
import { StatusBadges } from '@/components/internal/shipment/shipments-tab';
import StatusDialog from '@/components/internal/shipment/status-dialog';
import SectionCard from '@/components/section-card';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import InternalLayout from '@/layouts/internal-layout';
import { formatDate, formatDateTime, formatFileSize, formatPhone } from '@/lib/format';
import { cn } from '@/lib/utils';
import { type ActivityEntry } from '@/types';
import { type ShipmentDetail, type ShipmentFormOptions, type ShipmentStatus } from '@/types/shipment';
import { Head, Link, router, useForm } from '@inertiajs/react';
import {
    ArrowRight,
    Clock,
    Download,
    FileCheck2,
    History,
    Info,
    ListChecks,
    LoaderCircle,
    MapPin,
    MessageSquareWarning,
    Package,
    Pencil,
    RefreshCw,
    Trash2,
    Upload,
} from 'lucide-react';
import { useState, type FormEventHandler, type ReactNode } from 'react';

interface TimelineEntry {
    id: number;
    from: ShipmentStatus | null;
    to: ShipmentStatus;
    note: string | null;
    is_correction: boolean;
    source: 'manual' | 'api';
    by: string | null;
    at: string;
}

interface Proof {
    ulid: string;
    original_name: string;
    mime_type: string;
    size_bytes: number;
    uploaded_by: string | null;
    created_at: string | null;
    url: string;
}

interface Props {
    shipment: ShipmentDetail;
    timeline: TimelineEntry[];
    notes: { id: number; body: string; by: string | null; at: string | null }[];
    proofs: Proof[];
    nextStatuses: ShipmentStatus[];
    isFinal: boolean;
    allowsItemChanges: boolean;
    suggestCollaborationStart: boolean;
    formOptions: ShipmentFormOptions | null;
    activities: ActivityEntry[] | null;
    can: { update: boolean; changeStatus: boolean; addNote: boolean; manageProof: boolean; viewCollaboration: boolean };
}

export default function ShipmentShow({
    shipment,
    timeline,
    notes,
    proofs,
    nextStatuses,
    isFinal,
    allowsItemChanges,
    suggestCollaborationStart,
    formOptions,
    activities,
    can,
}: Props) {
    const [statusOpen, setStatusOpen] = useState(false);
    const [editing, setEditing] = useState(false);
    const [deletingProof, setDeletingProof] = useState<Proof | null>(null);
    const [processing, setProcessing] = useState(false);

    const deleteProof = () => {
        if (!deletingProof) return;
        router.delete(route('internal.pengiriman.bukti.destroy', [shipment.ulid, deletingProof.ulid]), {
            preserveScroll: true,
            onStart: () => setProcessing(true),
            onFinish: () => {
                setProcessing(false);
                setDeletingProof(null);
            },
        });
    };

    const totalQuantity = shipment.items.reduce((sum, item) => sum + item.quantity, 0);
    const showProofs = proofs.length > 0 || shipment.status.value === 'delivered';

    return (
        <InternalLayout breadcrumbs={[{ title: 'Pengiriman', href: route('internal.pengiriman.index') }, { title: shipment.reference_no }]}>
            <Head title={`Pengiriman ${shipment.reference_no}`} />

            <section className="panel flex flex-col gap-5 p-5 md:p-6">
                <div className="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                    <div className="min-w-0">
                        <p className="text-label-md text-on-surface-variant">Pengiriman</p>
                        <h1 className="text-headline-md md:text-headline-lg text-on-surface font-mono">{shipment.reference_no}</h1>
                        <div className="mt-1.5 flex flex-wrap items-center gap-2">
                            <StatusBadges shipment={shipment} />
                        </div>
                        <p className="text-body-md text-on-surface-variant mt-2">
                            Untuk{' '}
                            {can.viewCollaboration ? (
                                <Link
                                    href={route('internal.collaboration.show', shipment.collaboration.ulid)}
                                    className="text-primary font-medium hover:underline"
                                >
                                    {shipment.collaboration.talent} · {shipment.collaboration.reference_no}
                                </Link>
                            ) : (
                                <span className="text-on-surface">
                                    {shipment.collaboration.talent} · {shipment.collaboration.reference_no}
                                </span>
                            )}
                            {shipment.collaboration.pic && <> · PIC {shipment.collaboration.pic}</>}
                        </p>
                    </div>

                    {(can.changeStatus || can.update) && (
                        <div className="flex shrink-0 flex-wrap gap-2">
                            {can.update && formOptions && (
                                <Button variant="outline" onClick={() => setEditing(true)}>
                                    <Pencil />
                                    Ubah
                                </Button>
                            )}
                            {can.changeStatus && nextStatuses.length > 0 && (
                                <Button variant={isFinal ? 'outline' : 'default'} onClick={() => setStatusOpen(true)}>
                                    <RefreshCw />
                                    {isFinal ? 'Koreksi status' : 'Ubah status'}
                                </Button>
                            )}
                        </div>
                    )}
                </div>

                {shipment.is_stuck && (
                    <Notice tone="warning" icon={Clock}>
                        Status tidak berubah selama {shipment.stuck_days} hari. Cek resi di situs ekspedisi, lalu perbarui status atau catat
                        kendalanya.
                    </Notice>
                )}
                {suggestCollaborationStart && (
                    <Notice tone="info" icon={Info}>
                        Barang sudah dikirim, tetapi kerja sama masih berstatus Disepakati.{' '}
                        {can.viewCollaboration && (
                            <Link
                                href={route('internal.collaboration.show', shipment.collaboration.ulid)}
                                className="text-primary font-medium hover:underline"
                            >
                                Ubah kerja sama ke Berjalan
                            </Link>
                        )}
                    </Notice>
                )}

                <dl className="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
                    <Field label="Ekspedisi & resi">
                        <span className="text-on-surface block">{shipment.courier}</span>
                        <AwbLink awb={shipment.awb_number} tracking={shipment.tracking} courier={shipment.courier} />
                        {shipment.tracking && !shipment.tracking.direct && (
                            <span className="text-body-sm text-on-surface-variant mt-1 block">
                                Situs ekspedisi meminta resi diisi manual; resi disalin otomatis saat tautan diklik.
                            </span>
                        )}
                    </Field>
                    <Field label="Tanggal kirim">{formatDate(shipment.shipped_at)}</Field>
                    <Field label="Estimasi tiba">{formatDate(shipment.estimated_arrival)}</Field>
                    <Field label="Tanggal diterima">{formatDate(shipment.received_at)}</Field>
                </dl>
            </section>

            <div className="grid items-start gap-6 lg:grid-cols-[minmax(0,1fr)_minmax(0,1fr)]">
                <div className="flex min-w-0 flex-col gap-6">
                    <SectionCard
                        title="Barang dikirim"
                        icon={Package}
                        tone="violet"
                        description={`${totalQuantity} unit${allowsItemChanges ? ' · masih dapat diubah sebelum diserahkan ke ekspedisi' : ''}`}
                    >
                        <ul className="divide-outline-variant/60 divide-y">
                            {shipment.items.map((item) => (
                                <li key={item.allocation} className="flex items-center gap-3 py-2.5 first:pt-0 last:pb-0">
                                    <ProductThumb url={item.cover_url} />
                                    <div className="min-w-0 flex-1">
                                        <Link
                                            href={route('internal.produk.show', item.product_ulid)}
                                            className="text-title-sm text-on-surface hover:text-primary block truncate"
                                        >
                                            {item.name}
                                        </Link>
                                        <p className="text-body-sm text-on-surface-variant">
                                            <span className="font-mono">{item.sku}</span> · dialokasikan {item.allocated}
                                        </p>
                                    </div>
                                    <span className="text-title-md text-on-surface tabular">× {item.quantity}</span>
                                </li>
                            ))}
                        </ul>
                    </SectionCard>

                    <SectionCard title="Alamat tujuan" icon={MapPin} tone="emerald" description="Disimpan saat pengiriman dibuat.">
                        <p className="text-title-sm text-on-surface">{shipment.recipient_name}</p>
                        <p className="text-body-md text-on-surface tabular">{formatPhone(shipment.recipient_phone)}</p>
                        <p className="text-body-md text-on-surface-variant mt-1 whitespace-pre-line">{shipment.address_text}</p>
                    </SectionCard>

                    {showProofs && (
                        <ProofsCard
                            shipmentUlid={shipment.ulid}
                            proofs={proofs}
                            canManage={can.manageProof}
                            onDelete={(proof) => setDeletingProof(proof)}
                        />
                    )}
                </div>

                <div className="flex min-w-0 flex-col gap-6">
                    <SectionCard title="Riwayat status" icon={ListChecks} tone="primary">
                        <ol className="flex flex-col">
                            {timeline.map((entry, index) => (
                                <li key={entry.id} className="relative flex gap-3 pb-4 last:pb-0">
                                    {index < timeline.length - 1 && (
                                        <span className="bg-outline-variant absolute top-6 bottom-0 left-[7px] w-px" aria-hidden="true" />
                                    )}
                                    <span
                                        className={cn(
                                            'mt-1.5 size-[15px] shrink-0 rounded-full border-[3px]',
                                            index === 0 ? 'border-primary bg-primary-soft' : 'border-outline-variant bg-surface-container-lowest',
                                        )}
                                        aria-hidden="true"
                                    />
                                    <div className="min-w-0 flex-1">
                                        <p className="flex flex-wrap items-center gap-1.5">
                                            {entry.from && (
                                                <>
                                                    <span className="text-body-md text-on-surface-variant">{entry.from.label}</span>
                                                    <ArrowRight className="text-on-surface-variant size-3.5" aria-label="menjadi" />
                                                </>
                                            )}
                                            <Badge variant={entry.to.badge} dot>
                                                {entry.to.label}
                                            </Badge>
                                            {entry.is_correction && <Badge variant="warning">Koreksi</Badge>}
                                            {entry.source === 'api' && <Badge variant="neutral">Otomatis</Badge>}
                                        </p>
                                        <p className="text-body-sm text-on-surface-variant mt-0.5">
                                            {entry.by ?? 'Sistem'} · {formatDateTime(entry.at)}
                                        </p>
                                        {entry.note && <p className="text-body-md text-on-surface mt-1 whitespace-pre-line">{entry.note}</p>}
                                    </div>
                                </li>
                            ))}
                        </ol>
                    </SectionCard>

                    <NotesCard shipmentUlid={shipment.ulid} notes={notes} canAdd={can.addNote} />
                </div>
            </div>

            {activities && (
                <SectionCard title="Riwayat perubahan" icon={History} tone="sky">
                    <ActivityTimeline activities={activities} />
                </SectionCard>
            )}

            {can.changeStatus && (
                <StatusDialog
                    open={statusOpen}
                    onClose={() => setStatusOpen(false)}
                    shipment={shipment}
                    nextStatuses={nextStatuses}
                    isFinal={isFinal}
                />
            )}
            {formOptions && (
                <ShipmentFormDialog
                    open={editing}
                    onClose={() => setEditing(false)}
                    options={formOptions}
                    shipment={shipment}
                    allowsItemChanges={allowsItemChanges}
                />
            )}
            <ConfirmDialog
                open={deletingProof !== null}
                onOpenChange={(open) => !open && !processing && setDeletingProof(null)}
                processing={processing}
                destructive
                title="Hapus bukti terima?"
                description={
                    <>
                        File <strong>{deletingProof?.original_name}</strong> akan dihapus permanen.
                    </>
                }
                confirmLabel="Hapus"
                onConfirm={deleteProof}
            />
        </InternalLayout>
    );
}

function Notice({ tone, icon: Icon, children }: { tone: 'warning' | 'info'; icon: typeof Info; children: ReactNode }) {
    return (
        <div
            role="note"
            className={cn(
                'text-body-md flex gap-2.5 rounded-xl px-4 py-3',
                tone === 'warning' ? 'bg-warning-container text-on-warning-container' : 'bg-sky-soft text-on-sky-soft',
            )}
        >
            <Icon className="mt-0.5 size-4 shrink-0" aria-hidden="true" />
            <p>{children}</p>
        </div>
    );
}

function Field({ label, children }: { label: string; children: ReactNode }) {
    return (
        <div className="bg-surface-container-low/70 rounded-xl px-4 py-3">
            <dt className="text-label-md text-on-surface-variant">{label}</dt>
            <dd className="text-body-md text-on-surface tabular mt-0.5">{children}</dd>
        </div>
    );
}

function NotesCard({ shipmentUlid, notes, canAdd }: { shipmentUlid: string; notes: Props['notes']; canAdd: boolean }) {
    const { data, setData, post, processing, errors, reset } = useForm({ body: '' });

    const submit: FormEventHandler = (e) => {
        e.preventDefault();
        post(route('internal.pengiriman.catatan.store', shipmentUlid), { preserveScroll: true, onSuccess: () => reset() });
    };

    return (
        <SectionCard title="Kendala & follow-up" icon={MessageSquareWarning} tone="amber" description="Catatan tim tentang kendala pengiriman.">
            <div className="flex flex-col gap-4">
                {canAdd && (
                    <form onSubmit={submit} className="flex flex-col gap-2">
                        <Label htmlFor="note-body" className="sr-only">
                            Catatan baru
                        </Label>
                        <Textarea
                            id="note-body"
                            rows={2}
                            placeholder="mis. talent minta dikirim ulang ke alamat kantor"
                            value={data.body}
                            onChange={(e) => setData('body', e.target.value)}
                            aria-invalid={Boolean(errors.body)}
                        />
                        <InputError message={errors.body} />
                        <Button type="submit" size="sm" className="self-end" disabled={processing || data.body.trim() === ''}>
                            {processing && <LoaderCircle className="animate-spin" />}
                            Tambah catatan
                        </Button>
                    </form>
                )}
                {notes.length === 0 ? (
                    <p className="text-body-md text-on-surface-variant">Belum ada catatan.</p>
                ) : (
                    <ul className="flex flex-col gap-3">
                        {notes.map((note) => (
                            <li key={note.id} className="bg-surface-container-low/70 rounded-xl px-4 py-3">
                                <p className="text-body-md text-on-surface whitespace-pre-line">{note.body}</p>
                                <p className="text-body-sm text-on-surface-variant mt-1">
                                    {note.by ?? 'Sistem'} · {formatDateTime(note.at)}
                                </p>
                            </li>
                        ))}
                    </ul>
                )}
            </div>
        </SectionCard>
    );
}

function ProofsCard({
    shipmentUlid,
    proofs,
    canManage,
    onDelete,
}: {
    shipmentUlid: string;
    proofs: Proof[];
    canManage: boolean;
    onDelete: (proof: Proof) => void;
}) {
    const { data, setData, post, processing, errors, reset } = useForm<{ file: File | null }>({ file: null });

    const submit: FormEventHandler = (e) => {
        e.preventDefault();
        post(route('internal.pengiriman.bukti.store', shipmentUlid), {
            preserveScroll: true,
            forceFormData: true,
            onSuccess: () => reset(),
        });
    };

    return (
        <SectionCard title="Bukti terima" icon={FileCheck2} tone="sky" description="Foto atau dokumen tanda terima dari talent.">
            <div className="flex flex-col gap-4">
                {proofs.length === 0 ? (
                    <p className="text-body-md text-on-surface-variant">Belum ada bukti terima.</p>
                ) : (
                    <ul className="flex flex-col gap-2">
                        {proofs.map((proof) => (
                            <li key={proof.ulid} className="border-outline-variant flex items-center gap-3 rounded-xl border px-4 py-2.5">
                                <div className="min-w-0 flex-1">
                                    <p className="text-title-sm text-on-surface truncate">{proof.original_name}</p>
                                    <p className="text-body-sm text-on-surface-variant">
                                        {formatFileSize(proof.size_bytes)} · {proof.uploaded_by ?? '—'} · {formatDateTime(proof.created_at)}
                                    </p>
                                </div>
                                <Button variant="ghost" size="icon" asChild>
                                    <a href={proof.url} aria-label={`Unduh ${proof.original_name}`}>
                                        <Download />
                                    </a>
                                </Button>
                                {canManage && (
                                    <Button
                                        variant="ghost"
                                        size="icon"
                                        className="text-error hover:text-error"
                                        onClick={() => onDelete(proof)}
                                        aria-label={`Hapus ${proof.original_name}`}
                                    >
                                        <Trash2 />
                                    </Button>
                                )}
                            </li>
                        ))}
                    </ul>
                )}
                {canManage && (
                    <form onSubmit={submit} className="flex flex-col gap-2 sm:flex-row sm:items-start">
                        <div className="flex-1">
                            <Label htmlFor="proof-file" className="sr-only">
                                File bukti terima
                            </Label>
                            <Input
                                id="proof-file"
                                type="file"
                                accept=".pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png"
                                onChange={(e) => setData('file', e.target.files?.[0] ?? null)}
                                aria-invalid={Boolean(errors.file)}
                            />
                            <InputError message={errors.file} />
                        </div>
                        <Button type="submit" variant="outline" disabled={processing || data.file === null}>
                            {processing ? <LoaderCircle className="animate-spin" /> : <Upload />}
                            Unggah
                        </Button>
                    </form>
                )}
            </div>
        </SectionCard>
    );
}
