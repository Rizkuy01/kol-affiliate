import { ContentPreviewMedia } from '@/components/content/content-preview-media';
import ContentSubmitSheet from '@/components/portal/content-submit-sheet';
import { DeadlineText } from '@/components/portal/deliverable-card';
import { PortalField } from '@/components/portal/portal-ui';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import PortalLayout from '@/layouts/portal-layout';
import { formatDate, formatDateTime } from '@/lib/format';
import { type PortalDeliverable } from '@/types/portal';
import { Head, Link } from '@inertiajs/react';
import {
    ArrowSquareOutIcon,
    ChatCircleTextIcon,
    HourglassMediumIcon,
    LightbulbIcon,
    LinkSimpleIcon,
    NotebookIcon,
    PaperPlaneTiltIcon,
    WarningCircleIcon,
} from '@phosphor-icons/react';
import { useState } from 'react';

/** Detail konten di portal: brief, deadline, langkah berikutnya, dan catatan revisi. */
export default function PortalDeliverableShow({ deliverable }: { deliverable: PortalDeliverable }) {
    const revision = deliverable.status.value === 'revision_required';
    const published = deliverable.status.value === 'published';
    const submission = deliverable.submission;
    const [sheet, setSheet] = useState<'draft' | 'final' | null>(null);

    return (
        <PortalLayout title="Detail konten" back={route('portal.konten')}>
            <Head title={deliverable.title} />

            <section className="panel flex flex-col gap-3 p-4">
                <div className="flex items-start justify-between gap-3">
                    <div className="min-w-0">
                        <h1 className="text-headline-sm text-on-surface">{deliverable.title}</h1>
                        <p className="text-body-sm text-on-surface-variant">
                            {[deliverable.platform, deliverable.format].filter(Boolean).join(' · ')}
                        </p>
                    </div>
                    <Badge variant={deliverable.status.badge} className="mt-1 shrink-0">
                        {deliverable.status.label}
                    </Badge>
                </div>
                <dl className="flex flex-col gap-1.5">
                    <PortalField label="Deadline">
                        <DeadlineText deliverable={deliverable} />
                    </PortalField>
                    <PortalField label="Kerja sama">
                        <Link href={route('portal.kerja-sama.show', deliverable.collaboration.ulid)} className="text-primary">
                            {deliverable.collaboration.campaign ?? deliverable.collaboration.reference_no}
                        </Link>
                    </PortalField>
                    {deliverable.published_at && <PortalField label="Tayang">{formatDate(deliverable.published_at)}</PortalField>}
                </dl>
            </section>

            {published && deliverable.content_url && (
                <section className="panel flex flex-col gap-3 p-4" aria-label="Konten tayang">
                    <ContentPreviewMedia url={deliverable.content_url} title={deliverable.title} className="mx-auto w-full max-w-sm" />
                    <Button className="h-11" asChild>
                        <a href={deliverable.content_url} target="_blank" rel="noopener noreferrer">
                            <ArrowSquareOutIcon />
                            Lihat konten tayang
                        </a>
                    </Button>
                </section>
            )}

            <section className="bg-primary-soft/60 text-on-surface flex flex-col gap-3 rounded-2xl p-4" aria-label="Langkah berikutnya">
                <div className="flex gap-3">
                    <LightbulbIcon className="text-primary mt-0.5 size-5 shrink-0" aria-hidden="true" />
                    <p className="text-body-md">{deliverable.next_step}</p>
                </div>

                {submission?.status === 'pending' && (
                    <div className="bg-surface flex flex-col gap-1 rounded-xl px-3.5 py-3" role="status">
                        <p className="text-label-md text-on-surface-variant flex items-center gap-1.5">
                            <HourglassMediumIcon className="size-3.5" aria-hidden="true" />
                            {submission.type === 'draft' ? 'Draft terkirim' : 'Link tayang terkirim'}
                            {submission.submitted_at && <> · {formatDateTime(submission.submitted_at)}</>}
                        </p>
                        <a
                            href={submission.url}
                            target="_blank"
                            rel="noopener noreferrer"
                            className="text-body-md text-primary truncate underline-offset-2 hover:underline"
                        >
                            {submission.url}
                        </a>
                        {submission.published_at && (
                            <p className="text-body-sm text-on-surface-variant">Tayang {formatDate(submission.published_at)}</p>
                        )}
                    </div>
                )}
                {submission?.status === 'rejected' && (
                    <div className="bg-warning-container text-on-warning-container flex gap-2.5 rounded-xl px-3.5 py-3">
                        <WarningCircleIcon className="mt-0.5 size-4 shrink-0" aria-hidden="true" />
                        <div className="text-body-md min-w-0">
                            <p className="font-medium">Link sebelumnya belum bisa diterima tim</p>
                            {submission.review_note && <p className="whitespace-pre-line">{submission.review_note}</p>}
                        </div>
                    </div>
                )}

                {deliverable.can_submit_draft && (
                    <Button className="h-12 text-base" onClick={() => setSheet('draft')}>
                        <PaperPlaneTiltIcon />
                        {revision ? 'Kirim draft revisi' : 'Kirim link draft'}
                    </Button>
                )}
                {deliverable.can_submit_final && (
                    <Button className="h-12 text-base" onClick={() => setSheet('final')}>
                        <LinkSimpleIcon />
                        {submission?.status === 'rejected' ? 'Kirim ulang link tayang' : 'Kirim link konten tayang'}
                    </Button>
                )}
            </section>

            {deliverable.can_submit_draft && (
                <ContentSubmitSheet deliverable={deliverable} type="draft" open={sheet === 'draft'} onClose={() => setSheet(null)} />
            )}
            {deliverable.can_submit_final && (
                <ContentSubmitSheet deliverable={deliverable} type="final" open={sheet === 'final'} onClose={() => setSheet(null)} />
            )}

            {deliverable.notes.length > 0 && (
                <section className="panel flex flex-col gap-3 p-4">
                    <h2 className="text-title-md text-on-surface flex items-center gap-2">
                        <ChatCircleTextIcon className={revision ? 'text-warning size-5' : 'text-on-surface-variant size-5'} aria-hidden="true" />
                        Catatan dari tim
                    </h2>
                    <ul className="flex flex-col gap-2.5">
                        {deliverable.notes.map((note, index) => (
                            <li
                                key={note.id}
                                className={
                                    index === 0 && revision
                                        ? 'bg-warning-container rounded-xl px-3.5 py-3'
                                        : 'bg-surface-container-low rounded-xl px-3.5 py-3'
                                }
                            >
                                <p className="text-body-md text-on-surface whitespace-pre-line">{note.body}</p>
                                <p className="text-body-sm text-on-surface-variant mt-1">{formatDateTime(note.at)}</p>
                            </li>
                        ))}
                    </ul>
                </section>
            )}

            <section className="panel flex flex-col gap-2 p-4">
                <h2 className="text-title-md text-on-surface flex items-center gap-2">
                    <NotebookIcon className="text-on-surface-variant size-5" aria-hidden="true" />
                    Brief
                </h2>
                <p className="text-body-md text-on-surface whitespace-pre-line">
                    {deliverable.brief || 'Belum ada brief. Hubungi tim bila perlu arahan.'}
                </p>
            </section>

            {(deliverable.draft_url || (deliverable.content_url && !published)) && (
                <section className="panel flex flex-col gap-2.5 p-4">
                    <h2 className="text-title-md text-on-surface">Tautan</h2>
                    {deliverable.draft_url && (
                        <Button variant="outline" className="h-11 justify-start" asChild>
                            <a href={deliverable.draft_url} target="_blank" rel="noopener noreferrer">
                                <ArrowSquareOutIcon />
                                Buka draft
                            </a>
                        </Button>
                    )}
                    {deliverable.content_url && !published && (
                        <Button variant="outline" className="h-11 justify-start" asChild>
                            <a href={deliverable.content_url} target="_blank" rel="noopener noreferrer">
                                <ArrowSquareOutIcon />
                                Buka konten tayang
                            </a>
                        </Button>
                    )}
                </section>
            )}
        </PortalLayout>
    );
}
