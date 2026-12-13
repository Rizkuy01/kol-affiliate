import { Badge } from '@/components/ui/badge';
import { type DeliverableSummary } from '@/types/content';

/** Badge status konten beserta penanda deadline (FR-CNT-06): Terlambat atau Mendekati deadline. */
export function DeliverableBadges({
    deliverable,
}: {
    deliverable: Pick<DeliverableSummary, 'status' | 'deadline_flag' | 'days_to_deadline'> & Partial<Pick<DeliverableSummary, 'pending_submission'>>;
}) {
    return (
        <>
            <Badge variant={deliverable.status.badge} dot>
                {deliverable.status.label}
            </Badge>
            {deliverable.pending_submission === 'final' && (
                <Badge variant="secondary" title="Talent mengirim link konten tayang dari portal">
                    Link tayang menunggu verifikasi
                </Badge>
            )}
            <DeadlineBadge deliverable={deliverable} />
        </>
    );
}

export function DeadlineBadge({ deliverable }: { deliverable: Pick<DeliverableSummary, 'deadline_flag' | 'days_to_deadline'> }) {
    const days = deliverable.days_to_deadline ?? 0;

    if (deliverable.deadline_flag === 'overdue') {
        return <Badge variant="error">Terlambat {Math.abs(days)} hari</Badge>;
    }
    if (deliverable.deadline_flag === 'due_soon') {
        return <Badge variant="warning">{days === 0 ? 'Deadline hari ini' : `Deadline ${days} hari lagi`}</Badge>;
    }
    return null;
}

/** Keterangan tayang: tepat waktu atau terlambat dari deadline. */
export function PublishedNote({ deliverable }: { deliverable: Pick<DeliverableSummary, 'published_at' | 'published_on_time'> }) {
    if (!deliverable.published_at) return null;
    return (
        <span className={deliverable.published_on_time === false ? 'text-error' : 'text-success'}>
            {deliverable.published_on_time === false ? 'Tayang terlambat' : 'Tayang tepat waktu'}
        </span>
    );
}
