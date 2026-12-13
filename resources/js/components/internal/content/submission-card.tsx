import InputError from '@/components/input-error';
import { ReasonDialog } from '@/components/internal/payment/payment-dialogs';
import { Button } from '@/components/ui/button';
import { formatDate, formatDateTime } from '@/lib/format';
import { router, usePage } from '@inertiajs/react';
import { ArrowSquareOutIcon, CheckIcon, CircleNotchIcon, FileVideoIcon, LinkSimpleIcon, XIcon } from '@phosphor-icons/react';
import { useState } from 'react';

export interface PendingSubmission {
    id: number;
    type: 'draft' | 'final';
    url: string;
    published_at: string | null;
    note: string | null;
    by: string | null;
    submitted_at: string | null;
    can_accept: boolean;
}

const COPY = {
    draft: {
        title: 'Talent mengirim draft',
        accept: 'Setujui draft',
        reject: 'Minta revisi',
        dialogTitle: 'Minta revisi draft?',
        warning: 'Status menjadi Perlu revisi. Catatan ini tampil di portal talent dan dikirim sebagai notifikasi.',
        label: 'Catatan revisi untuk talent',
        placeholder: 'mis. sebutkan kode promo di 5 detik pertama',
        blocked: 'Status konten bukan lagi Menunggu review, jadi draft ini tidak bisa disetujui langsung. Ubah status secara manual.',
    },
    final: {
        title: 'Talent mengirim link konten tayang',
        accept: 'Verifikasi, tandai Tayang',
        reject: 'Tolak link',
        dialogTitle: 'Tolak link konten tayang?',
        warning: 'Status konten tidak berubah. Talent menerima alasan ini dan dapat mengirim link yang benar.',
        label: 'Alasan untuk talent',
        placeholder: 'mis. link mengarah ke postingan lain',
        blocked: 'Status konten bukan lagi Disetujui/Terjadwal, jadi link ini tidak bisa diverifikasi langsung. Ubah status secara manual.',
    },
} as const;

/** Kiriman dari portal talent yang menunggu dicek tim (FR-CNT-05). */
export default function SubmissionCard({
    deliverableUlid,
    deliverableTitle,
    submission,
    canReview,
}: {
    deliverableUlid: string;
    deliverableTitle: string;
    submission: PendingSubmission;
    canReview: boolean;
}) {
    const copy = COPY[submission.type];
    const [accepting, setAccepting] = useState(false);
    const [rejecting, setRejecting] = useState(false);
    const error = usePage().props.errors?.submission as string | undefined;
    const params = [deliverableUlid, submission.id];
    const Icon = submission.type === 'draft' ? FileVideoIcon : LinkSimpleIcon;

    const accept = () => {
        setAccepting(true);
        router.post(route('internal.konten.kiriman.terima', params), {}, { preserveScroll: true, onFinish: () => setAccepting(false) });
    };

    return (
        <section
            className="border-primary/30 bg-primary-soft/40 flex flex-col gap-4 rounded-2xl border p-4 md:p-5"
            aria-labelledby="submission-title"
        >
            <div className="flex items-start gap-3">
                <span className="bg-primary text-on-primary flex size-10 shrink-0 items-center justify-center rounded-xl" aria-hidden="true">
                    <Icon className="size-5" />
                </span>
                <div className="min-w-0 flex-1">
                    <h2 id="submission-title" className="text-title-md text-on-surface">
                        {copy.title}
                    </h2>
                    <p className="text-body-md text-on-surface-variant">
                        {submission.by ?? 'Talent'}
                        {submission.submitted_at && <> · dikirim {formatDateTime(submission.submitted_at)}</>}
                    </p>
                </div>
            </div>

            <dl className="grid gap-3 sm:grid-cols-[minmax(0,1fr)_auto] sm:gap-x-8">
                <div className="min-w-0">
                    <dt className="text-label-md text-on-surface-variant">Link</dt>
                    <dd>
                        <a
                            href={submission.url}
                            target="_blank"
                            rel="noopener noreferrer"
                            className="text-body-md text-primary inline-flex max-w-full items-center gap-1.5 underline-offset-2 hover:underline"
                        >
                            <span className="truncate">{submission.url}</span>
                            <ArrowSquareOutIcon className="size-3.5 shrink-0" aria-hidden="true" />
                        </a>
                    </dd>
                </div>
                {submission.published_at && (
                    <div>
                        <dt className="text-label-md text-on-surface-variant">Tanggal tayang</dt>
                        <dd className="text-title-sm text-on-surface">{formatDate(submission.published_at)}</dd>
                    </div>
                )}
                {submission.note && (
                    <div className="min-w-0 sm:col-span-2">
                        <dt className="text-label-md text-on-surface-variant">Catatan talent</dt>
                        <dd className="text-body-md text-on-surface whitespace-pre-line">{submission.note}</dd>
                    </div>
                )}
            </dl>

            {!submission.can_accept && <p className="text-body-md text-on-surface-variant">{copy.blocked}</p>}
            <InputError message={error} />

            {canReview && (
                <div className="flex flex-col gap-2 sm:flex-row">
                    {submission.can_accept && (
                        <Button onClick={accept} disabled={accepting}>
                            {accepting ? <CircleNotchIcon className="animate-spin" /> : <CheckIcon />}
                            {copy.accept}
                        </Button>
                    )}
                    <Button variant="outline" onClick={() => setRejecting(true)} disabled={accepting}>
                        <XIcon />
                        {copy.reject}
                    </Button>
                </div>
            )}

            <ReasonDialog
                open={rejecting}
                onClose={() => setRejecting(false)}
                url={route('internal.konten.kiriman.tolak', params)}
                title={copy.dialogTitle}
                description={deliverableTitle}
                warning={copy.warning}
                label={copy.label}
                placeholder={copy.placeholder}
                confirmLabel={copy.reject}
            />
        </section>
    );
}
