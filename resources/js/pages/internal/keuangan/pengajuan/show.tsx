import ConfirmDialog from '@/components/confirm-dialog';
import InputError from '@/components/input-error';
import ActivityTimeline from '@/components/internal/activity-timeline';
import { ContentPreviewMedia } from '@/components/internal/content/content-preview';
import { PublishedNote } from '@/components/internal/content/deliverable-badges';
import { MarkPaidDialog, ReasonDialog, RevertPaidDialog, type TermTarget } from '@/components/internal/payment/payment-dialogs';
import PaymentFormDialog from '@/components/internal/payment/payment-form-dialog';
import { DueHint } from '@/components/internal/payment/term-table';
import SectionCard from '@/components/section-card';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { NativeSelect } from '@/components/ui/native-select';
import { Textarea } from '@/components/ui/textarea';
import InternalLayout from '@/layouts/internal-layout';
import { formatDate, formatDateTime, formatFileSize, formatRupiah } from '@/lib/format';
import { cn } from '@/lib/utils';
import { type ActivityEntry } from '@/types';
import { type DeliverableSummary } from '@/types/content';
import { type PaymentFile, type PaymentFormOptions, type PaymentRequestDetail, type PaymentTerm } from '@/types/payment';
import { type BadgeVariant } from '@/types/talent';
import { Head, Link, router, useForm } from '@inertiajs/react';
import {
    BadgeCheck,
    Ban,
    CircleAlert,
    CircleCheck,
    Download,
    FileText,
    History,
    IdCard,
    Images,
    Landmark,
    ListOrdered,
    LoaderCircle,
    MessageSquareText,
    Paperclip,
    Pencil,
    Trash2,
    Undo2,
    Upload,
} from 'lucide-react';
import { useState, type FormEventHandler, type ReactNode } from 'react';

interface Props {
    paymentRequest: PaymentRequestDetail;
    notes: { id: number; body: string; by: string | null; at: string | null }[];
    identityDocuments: { category: { value: string; label: string }; file: PaymentFile | null }[] | null;
    publishedDeliverables: DeliverableSummary[];
    collaborationStatus: { label: string; badge: BadgeVariant };
    formOptions: PaymentFormOptions | null;
    activities: ActivityEntry[] | null;
    can: {
        update: boolean;
        cancel: boolean;
        markPaid: boolean;
        revertPaid: boolean;
        addNote: boolean;
        manageDocuments: boolean;
        viewCollaboration: boolean;
        viewTalent: boolean;
        viewDeliverables: boolean;
    };
}

export default function PaymentRequestShow({
    paymentRequest: request,
    notes,
    identityDocuments,
    publishedDeliverables,
    collaborationStatus,
    formOptions,
    activities,
    can,
}: Props) {
    const [editing, setEditing] = useState(false);
    const [cancelling, setCancelling] = useState(false);
    const [paying, setPaying] = useState<TermTarget | null>(null);
    const [reverting, setReverting] = useState<TermTarget | null>(null);

    const cancelled = request.status.value === 'cancelled';
    const collab = request.collaboration;
    const context = `${request.reference_no} · ${collab.talent}`;

    return (
        <InternalLayout
            breadcrumbs={[
                { title: 'Keuangan' },
                { title: 'Pengajuan pembayaran', href: route('internal.keuangan.pengajuan.index') },
                { title: request.reference_no },
            ]}
        >
            <Head title={`Pengajuan ${request.reference_no}`} />

            <section className="panel flex flex-col gap-5 p-5 md:p-6">
                <div className="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                    <div className="min-w-0">
                        <p className="text-label-md text-on-surface-variant">Pengajuan pembayaran{request.type && <> · {request.type}</>}</p>
                        <h1 className="text-headline-md md:text-headline-lg text-on-surface font-mono">{request.reference_no}</h1>
                        <div className="mt-1.5 flex flex-wrap items-center gap-2">
                            <Badge variant={request.status.badge}>{request.status.label}</Badge>
                        </div>
                        <p className="text-body-md text-on-surface-variant mt-2">
                            Untuk{' '}
                            {can.viewCollaboration ? (
                                <Link href={route('internal.collaboration.show', collab.ulid)} className="text-primary font-medium hover:underline">
                                    {collab.talent} · {collab.reference_no}
                                </Link>
                            ) : (
                                <span className="text-on-surface">
                                    {collab.talent} · {collab.reference_no}
                                </span>
                            )}
                            {collab.campaign && <> · {collab.campaign}</>}
                            {' · '}kerja sama {collaborationStatus.label.toLowerCase()}
                        </p>
                        <p className="text-body-sm text-on-surface-variant mt-1">
                            Diajukan {request.created_by ?? 'sistem'} · {formatDateTime(request.created_at)}
                            {collab.pic && <> · PIC {collab.pic}</>}
                        </p>
                    </div>

                    {(can.update || can.cancel) && (
                        <div className="flex shrink-0 flex-wrap gap-2">
                            {can.update && formOptions && (
                                <Button variant="outline" onClick={() => setEditing(true)}>
                                    <Pencil />
                                    Ubah
                                </Button>
                            )}
                            {can.cancel && (
                                <Button variant="outline" className="text-error hover:text-error" onClick={() => setCancelling(true)}>
                                    <Ban />
                                    Batalkan
                                </Button>
                            )}
                        </div>
                    )}
                </div>

                {cancelled && (
                    <div role="note" className="bg-surface-container-high text-on-surface text-body-md flex gap-2.5 rounded-xl px-4 py-3">
                        <Ban className="mt-0.5 size-4 shrink-0" aria-hidden="true" />
                        <p>
                            Dibatalkan {request.cancelled_by ?? 'sistem'} · {formatDateTime(request.cancelled_at)}
                            {request.cancelled_reason && <span className="text-on-surface-variant block">Alasan: {request.cancelled_reason}</span>}
                        </p>
                    </div>
                )}

                <dl className="grid gap-3 sm:grid-cols-3">
                    <Amount label="Total pengajuan" value={request.total_amount} />
                    <Amount label="Sudah dibayar" value={request.paid_amount} tone={request.paid_amount > 0 ? 'success' : undefined} />
                    <Amount
                        label="Sisa"
                        value={cancelled ? 0 : request.outstanding_amount}
                        tone={request.outstanding_amount > 0 && !cancelled ? 'warning' : undefined}
                    />
                </dl>

                <div>
                    <p className="text-label-md text-on-surface-variant">Alasan pembayaran</p>
                    <p className="text-body-md text-on-surface mt-0.5 whitespace-pre-line">{request.reason}</p>
                </div>
            </section>

            <div className="grid items-start gap-6 lg:grid-cols-[minmax(0,3fr)_minmax(0,2fr)]">
                <div className="flex min-w-0 flex-col gap-6">
                    <SectionCard
                        title="Termin"
                        icon={ListOrdered}
                        tone="violet"
                        description={`${request.terms_paid} dari ${request.terms_total} termin dibayar.`}
                    >
                        <ol className="flex flex-col gap-3">
                            {request.terms.map((term) => (
                                <TermItem
                                    key={term.ulid}
                                    term={term}
                                    cancelled={cancelled}
                                    canMarkPaid={can.markPaid}
                                    canRevert={can.revertPaid}
                                    onMarkPaid={() => setPaying({ ...term, context })}
                                    onRevert={() => setReverting(term)}
                                />
                            ))}
                        </ol>
                    </SectionCard>

                    <DocumentsCard request={request} formOptions={formOptions} canManage={can.manageDocuments} />

                    <PublishedContentCard deliverables={publishedDeliverables} canOpen={can.viewDeliverables} />
                </div>

                <div className="flex min-w-0 flex-col gap-6">
                    <BankCard request={request} />

                    {identityDocuments && (
                        <IdentityCard documents={identityDocuments} talentUlid={collab.talent_ulid} canViewTalent={can.viewTalent} />
                    )}

                    <NotesCard requestUlid={request.ulid} notes={notes} canAdd={can.addNote} />
                </div>
            </div>

            {activities && (
                <SectionCard title="Riwayat perubahan" icon={History} tone="sky">
                    <ActivityTimeline activities={activities} />
                </SectionCard>
            )}

            {formOptions && <PaymentFormDialog open={editing} onClose={() => setEditing(false)} options={formOptions} paymentRequest={request} />}
            {can.cancel && (
                <ReasonDialog
                    open={cancelling}
                    onClose={() => setCancelling(false)}
                    url={route('internal.keuangan.pengajuan.batal', request.ulid)}
                    title="Batalkan pengajuan?"
                    description={
                        <>
                            {request.reference_no} · {formatRupiah(request.total_amount)}
                        </>
                    }
                    warning="Pengajuan yang dibatalkan tidak dapat diaktifkan lagi. Buat pengajuan baru bila pembayaran tetap diperlukan."
                    label="Alasan pembatalan"
                    placeholder="mis. talent membatalkan kerja sama"
                    confirmLabel="Batalkan pengajuan"
                />
            )}
            {can.markPaid && <MarkPaidDialog term={paying} onClose={() => setPaying(null)} />}
            {can.revertPaid && <RevertPaidDialog term={reverting} onClose={() => setReverting(null)} />}
        </InternalLayout>
    );
}

function Amount({ label, value, tone }: { label: string; value: number; tone?: 'success' | 'warning' }) {
    return (
        <div className="bg-surface-container-low/70 rounded-xl px-4 py-3">
            <dt className="text-label-md text-on-surface-variant">{label}</dt>
            <dd
                className={cn(
                    'text-headline-sm tabular mt-0.5',
                    tone === 'success' ? 'text-success' : tone === 'warning' ? 'text-warning' : 'text-on-surface',
                )}
            >
                {formatRupiah(value)}
            </dd>
        </div>
    );
}

function TermItem({
    term,
    cancelled,
    canMarkPaid,
    canRevert,
    onMarkPaid,
    onRevert,
}: {
    term: PaymentTerm;
    cancelled: boolean;
    canMarkPaid: boolean;
    canRevert: boolean;
    onMarkPaid: () => void;
    onRevert: () => void;
}) {
    const paid = term.status.value === 'paid';

    return (
        <li
            className={cn(
                'border-outline-variant flex flex-col gap-3 rounded-xl border px-4 py-3 sm:flex-row sm:items-start',
                paid && 'bg-success-container/25',
                !paid && !cancelled && term.is_overdue && 'border-error/40 bg-error-container/20',
            )}
        >
            <span
                className={cn(
                    'text-label-md flex size-7 shrink-0 items-center justify-center rounded-full',
                    paid ? 'bg-success text-white' : 'bg-surface-container-high text-on-surface-variant',
                )}
                aria-hidden="true"
            >
                {paid ? <CircleCheck className="size-4" /> : term.sequence}
            </span>
            <div className="min-w-0 flex-1">
                <div className="flex flex-wrap items-center justify-between gap-x-3 gap-y-1">
                    <p className="text-title-sm text-on-surface">
                        {term.name} <Badge variant={term.status.badge}>{term.status.label}</Badge>
                    </p>
                    <p className="text-title-md text-on-surface tabular">{formatRupiah(term.amount)}</p>
                </div>
                {paid ? (
                    <div className="text-body-sm text-on-surface-variant mt-1 flex flex-col gap-0.5">
                        <p>
                            Dibayar {formatDate(term.paid_at)} · ref <span className="text-on-surface font-mono">{term.payment_reference}</span>
                        </p>
                        {term.marked_paid_by && (
                            <p>
                                Ditandai {term.marked_paid_by} · {formatDateTime(term.marked_paid_at)}
                            </p>
                        )}
                        {term.proofs.map((proof) => (
                            <a key={proof.ulid} href={proof.url} className="text-primary inline-flex items-center gap-1 font-medium hover:underline">
                                <Paperclip className="size-3.5" aria-hidden="true" />
                                {proof.original_name}
                            </a>
                        ))}
                    </div>
                ) : (
                    <p className="text-body-sm mt-1">
                        {term.due_date && <span className="text-on-surface-variant">Jatuh tempo {formatDate(term.due_date)} · </span>}
                        {cancelled ? <span className="text-on-surface-variant">Tidak akan dibayar</span> : <DueHint term={term} />}
                    </p>
                )}
            </div>
            {!paid && !cancelled && canMarkPaid && (
                <Button size="sm" className="self-start" onClick={onMarkPaid}>
                    <BadgeCheck />
                    Tandai dibayar
                </Button>
            )}
            {paid && canRevert && (
                <Button size="sm" variant="ghost" className="self-start" onClick={onRevert}>
                    <Undo2 />
                    Koreksi
                </Button>
            )}
        </li>
    );
}

function BankCard({ request }: { request: PaymentRequestDetail }) {
    const bank = request.bank;
    return (
        <SectionCard
            title="Rekening tujuan"
            icon={Landmark}
            tone="emerald"
            description={bank.masked ? 'Nomor rekening disamarkan untuk role Anda.' : 'Disimpan saat pengajuan dibuat.'}
        >
            <dl className="flex flex-col gap-3">
                <BankField label="Nama penerima">{request.recipient_name}</BankField>
                <BankField label="Bank">{bank.name ?? '—'}</BankField>
                <BankField label="Nomor rekening">
                    <span className="font-mono tracking-wide">{bank.account_number ?? '—'}</span>
                </BankField>
                {!bank.masked && <BankField label="Atas nama">{bank.account_holder ?? '—'}</BankField>}
            </dl>
        </SectionCard>
    );
}

function BankField({ label, children }: { label: string; children: ReactNode }) {
    return (
        <div className="flex flex-col gap-0.5 sm:flex-row sm:items-baseline sm:justify-between sm:gap-4">
            <dt className="text-label-md text-on-surface-variant shrink-0">{label}</dt>
            <dd className="text-body-md text-on-surface tabular sm:text-right">{children}</dd>
        </div>
    );
}

function FileRow({ file, label, action }: { file: PaymentFile; label?: string; action?: ReactNode }) {
    return (
        <li className="border-outline-variant flex items-center gap-3 rounded-xl border px-4 py-2.5">
            <FileText className="text-on-surface-variant size-5 shrink-0" aria-hidden="true" />
            <div className="min-w-0 flex-1">
                <p className="text-title-sm text-on-surface truncate">{file.original_name}</p>
                <p className="text-body-sm text-on-surface-variant">
                    {label ?? file.category.label} · {formatFileSize(file.size_bytes)}
                    {file.uploaded_by && <> · {file.uploaded_by}</>}
                </p>
            </div>
            <Button variant="ghost" size="icon" asChild>
                <a href={file.url} aria-label={`Unduh ${file.original_name}`}>
                    <Download />
                </a>
            </Button>
            {action}
        </li>
    );
}

function DocumentsCard({
    request,
    formOptions,
    canManage,
}: {
    request: PaymentRequestDetail;
    formOptions: PaymentFormOptions | null;
    canManage: boolean;
}) {
    const [deleting, setDeleting] = useState<PaymentFile | null>(null);
    const [processing, setProcessing] = useState(false);
    const categories = formOptions?.documentCategories ?? [];
    const required =
        formOptions?.paymentTypes.find((type) => type.value === request.payment_type_id)?.required_documents.filter((doc) => !doc.from_talent) ?? [];
    const {
        data,
        setData,
        post,
        processing: uploading,
        errors,
        reset,
    } = useForm<{ category: string; file: File | null }>({
        category: categories[0]?.value ?? '',
        file: null,
    });

    const submit: FormEventHandler = (e) => {
        e.preventDefault();
        post(route('internal.keuangan.pengajuan.dokumen.store', request.ulid), {
            preserveScroll: true,
            forceFormData: true,
            onSuccess: () => reset('file'),
        });
    };

    const destroy = () => {
        if (!deleting) return;
        router.delete(route('internal.keuangan.pengajuan.dokumen.destroy', [request.ulid, deleting.ulid]), {
            preserveScroll: true,
            onStart: () => setProcessing(true),
            onFinish: () => {
                setProcessing(false);
                setDeleting(null);
            },
        });
    };

    return (
        <SectionCard
            title="Dokumen pendukung"
            icon={FileText}
            tone="amber"
            description="Invoice, kontrak, atau bukti konten yang diunggah saat pengajuan."
        >
            <div className="flex flex-col gap-4">
                {canManage && required.length > 0 && (
                    <ul className="flex flex-wrap gap-2" aria-label="Dokumen wajib">
                        {required.map((doc) => {
                            const has = request.documents.some((file) => file.category.value === doc.value);
                            return (
                                <li
                                    key={doc.value}
                                    className={cn(
                                        'text-label-md inline-flex items-center gap-1.5 rounded-full px-3 py-1',
                                        has ? 'bg-success-container text-on-success-container' : 'bg-warning-container text-on-warning-container',
                                    )}
                                >
                                    {has ? (
                                        <CircleCheck className="size-3.5" aria-hidden="true" />
                                    ) : (
                                        <CircleAlert className="size-3.5" aria-hidden="true" />
                                    )}
                                    {doc.label} wajib
                                </li>
                            );
                        })}
                    </ul>
                )}

                {request.documents.length === 0 ? (
                    <p className="text-body-md text-on-surface-variant">Belum ada dokumen.</p>
                ) : (
                    <ul className="flex flex-col gap-2">
                        {request.documents.map((file) => (
                            <FileRow
                                key={file.ulid}
                                file={file}
                                action={
                                    canManage ? (
                                        <Button
                                            variant="ghost"
                                            size="icon"
                                            className="text-error hover:text-error"
                                            onClick={() => setDeleting(file)}
                                            aria-label={`Hapus ${file.original_name}`}
                                        >
                                            <Trash2 />
                                        </Button>
                                    ) : undefined
                                }
                            />
                        ))}
                    </ul>
                )}

                {canManage && categories.length > 0 && (
                    <form onSubmit={submit} className="grid gap-2 sm:grid-cols-[180px_1fr_auto] sm:items-start">
                        <div>
                            <Label htmlFor="doc-category" className="sr-only">
                                Jenis dokumen
                            </Label>
                            <NativeSelect id="doc-category" value={data.category} onChange={(e) => setData('category', e.target.value)}>
                                {categories.map((category) => (
                                    <option key={category.value} value={category.value}>
                                        {category.label}
                                    </option>
                                ))}
                            </NativeSelect>
                            <InputError message={errors.category} />
                        </div>
                        <div>
                            <Label htmlFor="doc-file" className="sr-only">
                                File dokumen
                            </Label>
                            <Input
                                id="doc-file"
                                type="file"
                                accept=".pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png"
                                onChange={(e) => setData('file', e.target.files?.[0] ?? null)}
                                aria-invalid={Boolean(errors.file)}
                            />
                            <InputError message={errors.file} />
                        </div>
                        <Button type="submit" variant="outline" disabled={uploading || data.file === null}>
                            {uploading ? <LoaderCircle className="animate-spin" /> : <Upload />}
                            Unggah
                        </Button>
                    </form>
                )}
            </div>

            <ConfirmDialog
                open={deleting !== null}
                onOpenChange={(open) => !open && !processing && setDeleting(null)}
                processing={processing}
                destructive
                title="Hapus dokumen?"
                description={
                    <>
                        File <strong>{deleting?.original_name}</strong> akan dihapus permanen.
                    </>
                }
                confirmLabel="Hapus"
                onConfirm={destroy}
            />
        </SectionCard>
    );
}

function IdentityCard({
    documents,
    talentUlid,
    canViewTalent,
}: {
    documents: NonNullable<Props['identityDocuments']>;
    talentUlid: string;
    canViewTalent: boolean;
}) {
    const missing = documents.filter((doc) => !doc.file);
    return (
        <SectionCard title="Identitas talent" icon={IdCard} tone="rose" description="Diambil dari Data Sensitif profil talent.">
            <div className="flex flex-col gap-3">
                <ul className="flex flex-col gap-2">
                    {documents.map((doc) =>
                        doc.file ? (
                            <FileRow key={doc.category.value} file={doc.file} label={doc.category.label} />
                        ) : (
                            <li
                                key={doc.category.value}
                                className="border-outline-variant text-body-md text-on-surface-variant flex items-center gap-3 rounded-xl border border-dashed px-4 py-2.5"
                            >
                                <CircleAlert className="size-5 shrink-0" aria-hidden="true" />
                                {doc.category.label} belum diunggah
                            </li>
                        ),
                    )}
                </ul>
                {missing.length > 0 && canViewTalent && (
                    <Link
                        href={route('internal.talent.show', talentUlid)}
                        className="text-primary text-body-sm self-start font-medium hover:underline"
                    >
                        Lengkapi di profil talent
                    </Link>
                )}
            </div>
        </SectionCard>
    );
}

function PublishedContentCard({ deliverables, canOpen }: { deliverables: DeliverableSummary[]; canOpen: boolean }) {
    return (
        <SectionCard title="Konten tayang" icon={Images} tone="sky" description="Bukti konten dari kerja sama ini untuk verifikasi pembayaran.">
            {deliverables.length === 0 ? (
                <p className="text-body-md text-on-surface-variant">Belum ada konten yang tayang.</p>
            ) : (
                <div className="grid grid-cols-[repeat(auto-fill,minmax(200px,1fr))] items-start gap-4">
                    {deliverables.map((deliverable) => (
                        <article key={deliverable.ulid} className="flex flex-col gap-2.5">
                            {deliverable.content_url && <ContentPreviewMedia url={deliverable.content_url} title={deliverable.title} />}
                            <div className="min-w-0 px-1">
                                {canOpen ? (
                                    <Link
                                        href={route('internal.konten.show', deliverable.ulid)}
                                        className="text-title-sm text-on-surface hover:text-primary line-clamp-2 underline-offset-2 hover:underline"
                                    >
                                        {deliverable.title}
                                    </Link>
                                ) : (
                                    <p className="text-title-sm text-on-surface line-clamp-2">{deliverable.title}</p>
                                )}
                                <p className="text-body-sm text-on-surface-variant truncate">
                                    {[deliverable.platform, deliverable.format].filter(Boolean).join(' · ')}
                                </p>
                                {deliverable.published_at && (
                                    <p className="text-body-sm text-on-surface-variant tabular">
                                        {formatDate(deliverable.published_at)} · <PublishedNote deliverable={deliverable} />
                                    </p>
                                )}
                                {!deliverable.content_url && <p className="text-body-sm text-on-surface-variant">Tautan konten belum diisi.</p>}
                            </div>
                        </article>
                    ))}
                </div>
            )}
        </SectionCard>
    );
}

function NotesCard({ requestUlid, notes, canAdd }: { requestUlid: string; notes: Props['notes']; canAdd: boolean }) {
    const { data, setData, post, processing, errors, reset } = useForm({ body: '' });

    const submit: FormEventHandler = (e) => {
        e.preventDefault();
        post(route('internal.keuangan.pengajuan.catatan.store', requestUlid), { preserveScroll: true, onSuccess: () => reset() });
    };

    return (
        <SectionCard title="Catatan Finance" icon={MessageSquareText} tone="amber" description="Catatan internal tentang proses pembayaran.">
            <div className="flex flex-col gap-4">
                {canAdd && (
                    <form onSubmit={submit} className="flex flex-col gap-2">
                        <Label htmlFor="note-body" className="sr-only">
                            Catatan baru
                        </Label>
                        <Textarea
                            id="note-body"
                            rows={2}
                            placeholder="mis. menunggu invoice revisi dari talent"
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
