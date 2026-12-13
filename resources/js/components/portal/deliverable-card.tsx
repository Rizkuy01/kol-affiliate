import ContentThumb from '@/components/content/content-thumb';
import { Badge } from '@/components/ui/badge';
import { formatDate } from '@/lib/format';
import { cn } from '@/lib/utils';
import { type PortalDeliverable } from '@/types/portal';
import { Link } from '@inertiajs/react';
import { CalendarDotsIcon, CaretRightIcon, ChatCircleTextIcon } from '@phosphor-icons/react';

/** Keterangan deadline: "Terlambat 2 hari", "Hari ini", "3 hari lagi". */
export function DeadlineText({ deliverable }: { deliverable: Pick<PortalDeliverable, 'deadline' | 'deadline_flag' | 'days_to_deadline'> }) {
    const days = deliverable.days_to_deadline;
    if (days === null) return <span className="text-on-surface-variant">{formatDate(deliverable.deadline)}</span>;
    const tone =
        deliverable.deadline_flag === 'overdue'
            ? 'text-error font-medium'
            : deliverable.deadline_flag === 'due_soon'
              ? 'text-warning font-medium'
              : 'text-on-surface-variant';
    const hint = days < 0 ? `terlambat ${Math.abs(days)} hari` : days === 0 ? 'hari ini' : `${days} hari lagi`;
    return (
        <span className={tone}>
            {formatDate(deliverable.deadline)} · {hint}
        </span>
    );
}

/** Kartu konten yang dapat diketuk untuk membuka detail. */
export default function DeliverableCard({ deliverable, showCampaign = true }: { deliverable: PortalDeliverable; showCampaign?: boolean }) {
    const revision = deliverable.status.value === 'revision_required';
    const latestNote = deliverable.notes[0];
    const published = deliverable.status.value === 'published' && Boolean(deliverable.content_url);

    return (
        <Link
            href={route('portal.konten.show', deliverable.ulid)}
            className={cn(
                'panel active:bg-surface-container-low flex flex-col gap-2.5 p-4 transition-colors',
                deliverable.deadline_flag === 'overdue' && 'border-error/40',
            )}
        >
            <div className="flex items-start gap-3">
                {published && <ContentThumb url={deliverable.content_url!} width={72} />}
                <div className="flex min-w-0 flex-1 flex-col gap-1">
                    <div className="flex items-start justify-between gap-3">
                        <p className="text-title-sm text-on-surface min-w-0">{deliverable.title}</p>
                        <Badge variant={deliverable.status.badge} className="shrink-0">
                            {deliverable.status.label}
                        </Badge>
                    </div>
                    <p className={cn('text-body-sm text-on-surface-variant', published ? 'line-clamp-2' : 'truncate')}>
                        {[deliverable.platform, deliverable.format, showCampaign ? deliverable.collaboration.campaign : null]
                            .filter(Boolean)
                            .join(' · ')}
                    </p>
                    {published && deliverable.published_at && (
                        <p className="text-body-sm text-on-surface-variant tabular">Tayang {formatDate(deliverable.published_at)}</p>
                    )}
                </div>
            </div>
            {deliverable.group !== 'done' && (
                <p className="text-body-sm flex items-center gap-1.5">
                    <CalendarDotsIcon className="text-on-surface-variant size-4 shrink-0" aria-hidden="true" />
                    <DeadlineText deliverable={deliverable} />
                </p>
            )}
            {revision && latestNote && (
                <p className="bg-warning-container text-on-warning-container text-body-sm flex gap-2 rounded-lg px-3 py-2">
                    <ChatCircleTextIcon className="mt-0.5 size-4 shrink-0" aria-hidden="true" />
                    <span className="line-clamp-2">{latestNote.body}</span>
                </p>
            )}
            <p className="text-body-sm text-primary flex items-center justify-between gap-2 font-medium">
                <span className="min-w-0">{deliverable.next_step}</span>
                <CaretRightIcon className="size-4 shrink-0" aria-hidden="true" />
            </p>
        </Link>
    );
}
