import ConfirmDialog from '@/components/confirm-dialog';
import InputError from '@/components/input-error';
import ActivityTimeline from '@/components/internal/activity-timeline';
import { ContentPreviewMedia } from '@/components/internal/content/content-preview';
import { DeliverableBadges, PublishedNote } from '@/components/internal/content/deliverable-badges';
import DeliverableFormDialog from '@/components/internal/content/deliverable-form-dialog';
import DeliverableStatusDialog from '@/components/internal/content/status-dialog';
import SubmissionCard, { type PendingSubmission } from '@/components/internal/content/submission-card';
import SectionCard from '@/components/section-card';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import InternalLayout from '@/layouts/internal-layout';
import { formatDate, formatDateTime } from '@/lib/format';
import { cn } from '@/lib/utils';
import { type ActivityEntry } from '@/types';
import { type DeliverableDetail, type DeliverableFormOptions, type DeliverableStatus } from '@/types/content';
import { Head, Link, router, useForm } from '@inertiajs/react';
import {
    BadgeCheck,
    CalendarClock,
    ExternalLink,
    FileText,
    History,
    Link2,
    LoaderCircle,
    MessageSquareText,
    Pencil,
    RefreshCw,
    Trash2,
    TriangleAlert,
} from 'lucide-react';
import { useState, type FormEventHandler, type ReactNode } from 'react';

interface Note {
    id: number;
    visibility: 'internal' | 'talent';
    body: string;
    by: string | null;
    at: string | null;
}

interface Props {
    deliverable: DeliverableDetail;
    notes: Note[];
    submission: PendingSubmission | null;
    nextStatuses: DeliverableStatus[];
    isFinal: boolean;
    dueSoonDays: number;
    formOptions: DeliverableFormOptions | null;
    activities: ActivityEntry[] | null;
    can: { update: boolean; delete: boolean; changeStatus: boolean; addNote: boolean; viewCollaboration: boolean; viewTalent: boolean };
}

export default function ContentShow({ deliverable, notes, submission, nextStatuses, isFinal, formOptions, activities, can }: Props) {
    const [statusOpen, setStatusOpen] = useState(false);
    const [editing, setEditing] = useState(false);
    const [deleting, setDeleting] = useState(false);
    const [processing, setProcessing] = useState(false);
    const collaboration = deliverable.collaboration;

    const destroy = () => {
        router.delete(route('internal.konten.destroy', deliverable.ulid), {
            onStart: () => setProcessing(true),
            onFinish: () => setProcessing(false),
        });
    };

    return (
        <InternalLayout breadcrumbs={[{ title: 'Konten', href: route('internal.konten.index') }, { title: deliverable.title }]}>
            <Head title={`Konten ${deliverable.title}`} />

            <section className="panel flex flex-col gap-5 p-5 md:p-6">
                <div className="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                    <div className="min-w-0">
                        <p className="text-label-md text-on-surface-variant">
                            Konten · {deliverable.platform} · {deliverable.format}
                        </p>
                        <h1 className="text-headline-md md:text-headline-lg text-on-surface">{deliverable.title}</h1>
                        <div className="mt-1.5 flex flex-wrap items-center gap-2">
                            <DeliverableBadges deliverable={deliverable} />
                        </div>
                        <p className="text-body-md text-on-surface-variant mt-2">
                            Oleh{' '}
                            {can.viewTalent ? (
                                <Link
                                    href={route('internal.talent.show', collaboration.talent_ulid)}
                                    className="text-primary font-medium hover:underline"
                                >
                                    {collaboration.talent}
                                </Link>
                            ) : (
                                <span className="text-on-surface">{collaboration.talent}</span>
                            )}{' '}
                            ·{' '}
                            {can.viewCollaboration ? (
                                <Link
                                    href={route('internal.collaboration.show', collaboration.ulid)}
                                    className="text-primary font-mono font-medium hover:underline"
                                >
                                    {collaboration.reference_no}
                                </Link>
                            ) : (
                                <span className="font-mono">{collaboration.reference_no}</span>
                            )}
                            {collaboration.campaign && <> · {collaboration.campaign}</>}
                            {collaboration.pic && <> · PIC {collaboration.pic}</>}
                        </p>
                    </div>

                    {(can.changeStatus || can.update || can.delete) && (
                        <div className="flex shrink-0 flex-wrap gap-2">
                            {can.delete && (
                                <Button variant="outline" className="text-error hover:text-error" onClick={() => setDeleting(true)}>
                                    <Trash2 />
                                    Hapus
                                </Button>
                            )}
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

                {deliverable.deadline_flag === 'overdue' && (
                    <Notice tone="error">
                        Sudah lewat deadline {Math.abs(deliverable.days_to_deadline ?? 0)} hari dan belum tayang. Hubungi talent, lalu perbarui status
                        atau catat kendalanya.
                    </Notice>
                )}
                {deliverable.status.value === 'in_review' && (
                    <Notice tone="warning">Draft menunggu review tim. Setujui, atau minta revisi dengan catatan untuk talent.</Notice>
                )}

                <dl className="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
                    <Field label="Deadline" icon={CalendarClock}>
                        {formatDate(deliverable.deadline)}
                    </Field>
                    <Field label="Tanggal tayang">
                        {deliverable.published_at ? (
                            <>
                                {formatDate(deliverable.published_at)}
                                <span className="text-body-sm block">
                                    <PublishedNote deliverable={deliverable} />
                                </span>
                            </>
                        ) : (
                            '—'
                        )}
                    </Field>
                    <Field label="Verifikasi link">
                        {deliverable.verified_at ? (
                            <span className="inline-flex items-center gap-1.5">
                                <BadgeCheck className="text-success size-4" aria-hidden="true" />
                                {deliverable.verified_by ?? 'Sistem'}
                                <span className="text-body-sm text-on-surface-variant block">{formatDateTime(deliverable.verified_at)}</span>
                            </span>
                        ) : (
                            'Belum'
                        )}
                    </Field>
                    <Field label="Dibuat">
                        {deliverable.created_by ?? 'Sistem'}
                        <span className="text-body-sm text-on-surface-variant block">{formatDateTime(deliverable.created_at)}</span>
                    </Field>
                </dl>
            </section>

            {submission && (
                <SubmissionCard
                    deliverableUlid={deliverable.ulid}
                    deliverableTitle={deliverable.title}
                    submission={submission}
                    canReview={can.changeStatus}
                />
            )}

            <div className="grid items-start gap-6 lg:grid-cols-[minmax(0,1fr)_minmax(0,1fr)]">
                <div className="flex min-w-0 flex-col gap-6">
                    <SectionCard title="Brief" icon={FileText} tone="violet" description="Arahan untuk talent; nanti tampil di portal.">
                        {deliverable.brief ? (
                            <p className="text-body-md text-on-surface whitespace-pre-line">{deliverable.brief}</p>
                        ) : (
                            <p className="text-body-md text-on-surface-variant">Belum ada brief.</p>
                        )}
                    </SectionCard>

                    <SectionCard title="Link" icon={Link2} tone="sky" description="Draft untuk direview dan konten setelah tayang.">
                        <div className="flex flex-col gap-3">
                            <LinkRow label="Draft" url={deliverable.draft_url} empty="Belum ada link draft." />
                            <LinkRow
                                label="Konten tayang"
                                url={deliverable.content_url}
                                empty={
                                    deliverable.status.value === 'approved' || deliverable.status.value === 'scheduled'
                                        ? 'Isi saat mengubah status ke Tayang.'
                                        : 'Konten belum tayang. Tayang hanya setelah draft disetujui.'
                                }
                                primary
                            />
                            {deliverable.content_url && (
                                <div className="flex flex-col gap-2">
                                    <p className="text-label-md text-on-surface-variant">Pratinjau · klik untuk membuka konten</p>
                                    <ContentPreviewMedia url={deliverable.content_url} title={deliverable.title} className="w-full max-w-[300px]" />
                                </div>
                            )}
                        </div>
                    </SectionCard>
                </div>

                <NotesCard deliverableUlid={deliverable.ulid} notes={notes} canAdd={can.addNote} />
            </div>

            {activities && (
                <SectionCard title="Riwayat perubahan" icon={History} tone="sky">
                    <ActivityTimeline activities={activities} />
                </SectionCard>
            )}

            {can.changeStatus && (
                <DeliverableStatusDialog
                    open={statusOpen}
                    onClose={() => setStatusOpen(false)}
                    deliverable={deliverable}
                    nextStatuses={nextStatuses}
                    isFinal={isFinal}
                />
            )}
            {formOptions && (
                <DeliverableFormDialog open={editing} onClose={() => setEditing(false)} options={formOptions} deliverable={deliverable} />
            )}
            <ConfirmDialog
                open={deleting}
                onOpenChange={(open) => !open && !processing && setDeleting(false)}
                processing={processing}
                destructive
                title="Hapus konten?"
                description={
                    <>
                        Konten <strong>{deliverable.title}</strong> akan dihapus permanen. Konten yang sudah berjalan sebaiknya dibatalkan agar
                        riwayatnya tetap ada.
                    </>
                }
                confirmLabel="Hapus"
                onConfirm={destroy}
            />
        </InternalLayout>
    );
}

function Notice({ tone, children }: { tone: 'warning' | 'error'; children: ReactNode }) {
    return (
        <div
            role="note"
            className={cn(
                'text-body-md flex gap-2.5 rounded-xl px-4 py-3',
                tone === 'error' ? 'bg-error-container text-on-error-container' : 'bg-warning-container text-on-warning-container',
            )}
        >
            <TriangleAlert className="mt-0.5 size-4 shrink-0" aria-hidden="true" />
            <p>{children}</p>
        </div>
    );
}

function Field({ label, icon: Icon, children }: { label: string; icon?: typeof CalendarClock; children: ReactNode }) {
    return (
        <div className="bg-surface-container-low/70 rounded-xl px-4 py-3">
            <dt className="text-label-md text-on-surface-variant flex items-center gap-1.5">
                {Icon && <Icon className="size-3.5" aria-hidden="true" />}
                {label}
            </dt>
            <dd className="text-body-md text-on-surface tabular mt-0.5">{children}</dd>
        </div>
    );
}

function LinkRow({ label, url, empty, primary = false }: { label: string; url: string | null; empty: string; primary?: boolean }) {
    return (
        <div className="bg-surface-container-low/70 flex flex-col gap-2 rounded-xl px-4 py-3 sm:flex-row sm:items-center sm:justify-between">
            <div className="min-w-0">
                <p className="text-label-md text-on-surface-variant">{label}</p>
                {url ? (
                    <p className="text-body-md text-on-surface truncate font-mono" title={url}>
                        {url}
                    </p>
                ) : (
                    <p className="text-body-md text-on-surface-variant">{empty}</p>
                )}
            </div>
            {url && (
                <Button asChild size="sm" variant={primary ? 'default' : 'outline'} className="shrink-0">
                    <a href={url} target="_blank" rel="noopener noreferrer">
                        <ExternalLink />
                        Buka
                        <span className="sr-only"> {label.toLowerCase()} (tab baru)</span>
                    </a>
                </Button>
            )}
        </div>
    );
}

function NotesCard({ deliverableUlid, notes, canAdd }: { deliverableUlid: string; notes: Note[]; canAdd: boolean }) {
    const { data, setData, post, processing, errors, reset } = useForm<{ visibility: Note['visibility']; body: string }>({
        visibility: 'internal',
        body: '',
    });

    const submit: FormEventHandler = (e) => {
        e.preventDefault();
        post(route('internal.konten.catatan.store', deliverableUlid), { preserveScroll: true, onSuccess: () => reset('body') });
    };

    return (
        <SectionCard
            title="Catatan"
            icon={MessageSquareText}
            tone="amber"
            description="Catatan internal hanya untuk tim. Catatan untuk talent nanti tampil di portal."
        >
            <div className="flex flex-col gap-4">
                {canAdd && (
                    <form onSubmit={submit} className="flex flex-col gap-2">
                        <fieldset className="flex flex-wrap gap-2">
                            <legend className="sr-only">Visibilitas catatan</legend>
                            {(['internal', 'talent'] as const).map((value) => (
                                <label
                                    key={value}
                                    className={cn(
                                        'text-label-md has-[:focus-visible]:ring-ring flex cursor-pointer items-center gap-2 rounded-full border px-3 py-1.5 has-[:focus-visible]:ring-2',
                                        data.visibility === value
                                            ? 'border-primary bg-primary-soft/50 text-on-surface'
                                            : 'border-outline-variant text-on-surface-variant',
                                    )}
                                >
                                    <input
                                        type="radio"
                                        name="visibility"
                                        value={value}
                                        checked={data.visibility === value}
                                        onChange={() => setData('visibility', value)}
                                        className="accent-primary"
                                    />
                                    {value === 'internal' ? 'Internal' : 'Untuk talent'}
                                </label>
                            ))}
                        </fieldset>
                        <Label htmlFor="note-body" className="sr-only">
                            Catatan baru
                        </Label>
                        <Textarea
                            id="note-body"
                            rows={2}
                            placeholder={data.visibility === 'internal' ? 'mis. brand minta cek ulang caption' : 'mis. jangan lupa tag akun brand'}
                            value={data.body}
                            onChange={(e) => setData('body', e.target.value)}
                            aria-invalid={Boolean(errors.body)}
                        />
                        <InputError message={errors.body ?? errors.visibility} />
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
                                <Badge variant={note.visibility === 'talent' ? 'primary' : 'neutral'} className="mb-1.5">
                                    {note.visibility === 'talent' ? 'Untuk talent' : 'Internal'}
                                </Badge>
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
