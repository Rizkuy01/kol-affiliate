import { ContentPreviewMedia } from '@/components/content/content-preview-media';
import { PublishedNote } from '@/components/internal/content/deliverable-badges';
import { Button } from '@/components/ui/button';
import { formatDate } from '@/lib/format';
import { type DeliverableSummary } from '@/types/content';
import { Link } from '@inertiajs/react';
import { ImagesIcon } from '@phosphor-icons/react';
import { useMemo, useState } from 'react';

type CardDeliverable = Pick<
    DeliverableSummary,
    'ulid' | 'title' | 'platform' | 'format' | 'content_url' | 'published_at' | 'published_on_time' | 'collaboration'
>;

export function ContentPreviewCard({ deliverable, showTalent = false }: { deliverable: CardDeliverable; showTalent?: boolean }) {
    if (!deliverable.content_url) return null;

    return (
        <article className="flex flex-col gap-2.5">
            <ContentPreviewMedia url={deliverable.content_url} title={deliverable.title} />
            <div className="min-w-0 px-1">
                <Link
                    href={route('internal.konten.show', deliverable.ulid)}
                    className="text-title-sm text-on-surface hover:text-primary line-clamp-2 underline-offset-2 hover:underline"
                >
                    {deliverable.title}
                </Link>
                <p className="text-body-sm text-on-surface-variant truncate">
                    {[showTalent ? deliverable.collaboration.talent : null, deliverable.platform, deliverable.format].filter(Boolean).join(' · ')}
                </p>
                {deliverable.published_at && (
                    <p className="text-body-sm text-on-surface-variant tabular">
                        {formatDate(deliverable.published_at)} · <PublishedNote deliverable={deliverable} />
                    </p>
                )}
            </div>
        </article>
    );
}

const INITIAL = 8;

/** Galeri konten tayang, terbaru lebih dulu. `heading` false bila judul sudah diberikan wadahnya. */
export function PublishedGallery({
    deliverables,
    showTalent = false,
    heading = true,
}: {
    deliverables: DeliverableSummary[];
    showTalent?: boolean;
    heading?: boolean;
}) {
    const [expanded, setExpanded] = useState(false);
    const published = useMemo(
        () =>
            deliverables
                .filter((d) => d.status.value === 'published' && d.content_url)
                .sort((a, b) => (b.published_at ?? '').localeCompare(a.published_at ?? '')),
        [deliverables],
    );

    if (published.length === 0) return null;
    const visible = expanded ? published : published.slice(0, INITIAL);

    return (
        <section aria-label={heading ? undefined : 'Galeri konten tayang'} className="flex flex-col gap-3">
            {heading && (
                <h3 className="text-title-sm text-on-surface flex items-center gap-2">
                    <ImagesIcon className="text-on-surface-variant size-4" aria-hidden="true" />
                    Galeri konten tayang · {published.length}
                </h3>
            )}
            <div className="grid grid-cols-[repeat(auto-fill,minmax(220px,1fr))] items-start gap-4">
                {visible.map((deliverable) => (
                    <ContentPreviewCard key={deliverable.ulid} deliverable={deliverable} showTalent={showTalent} />
                ))}
            </div>
            {published.length > INITIAL && (
                <Button variant="outline" size="sm" className="self-start" onClick={() => setExpanded((v) => !v)}>
                    {expanded ? 'Tampilkan lebih sedikit' : `Tampilkan semua (${published.length})`}
                </Button>
            )}
        </section>
    );
}

export { ContentPreviewMedia };
