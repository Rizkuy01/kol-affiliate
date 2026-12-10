import { PublishedNote } from '@/components/internal/content/deliverable-badges';
import { Button } from '@/components/ui/button';
import { contentEmbed, linkDomain } from '@/lib/content-embed';
import { formatDate } from '@/lib/format';
import { cn } from '@/lib/utils';
import { type DeliverableSummary } from '@/types/content';
import { Link } from '@inertiajs/react';
import { ExternalLink, Images } from 'lucide-react';
import { useMemo, useState } from 'react';

/**
 * Pratinjau konten tayang. Pratinjau hanya untuk dilihat (tidak bisa diputar di sini);
 * klik di mana saja pada pratinjau membuka konten aslinya di tab baru.
 */
export function ContentPreviewMedia({ url, title, className }: { url: string; title: string; className?: string }) {
    const embed = contentEmbed(url);
    const site = embed?.label ?? linkDomain(url);

    return (
        <div className={cn('group bg-surface-container-low @container relative overflow-clip rounded-xl', className)}>
            {embed?.provider === 'instagram' && (
                // Tinggi = header akun (54px) + media 4:5; bagian suka/komentar di bawahnya dipotong.
                <div className="relative h-[calc(125cqw+54px)] bg-white">
                    <EmbedFrame src={embed.src} title={`Pratinjau Instagram: ${title}`} className="h-[calc(125cqw+260px)]" />
                    {/* Isi embed tidak bisa diubah (lintas situs), jadi tombol "View profile" di kanan header
                        ditutup lapisan putih yang memudar ke arah nama akun. */}
                    <span
                        aria-hidden="true"
                        className="absolute top-0 right-0 h-[54px] w-[132px] bg-gradient-to-l from-white from-85% to-transparent"
                    />
                </div>
            )}
            {embed?.provider === 'tiktok' && (
                <div className="relative aspect-[9/16] bg-black">
                    <EmbedFrame src={embed.src} title={`Pratinjau TikTok: ${title}`} className="h-full" />
                </div>
            )}
            {embed?.provider === 'youtube' && <img src={embed.src} alt="" loading="lazy" className="aspect-video w-full bg-black object-cover" />}
            {!embed && (
                <div className="text-on-surface-variant flex aspect-video flex-col items-center justify-center gap-2 px-4 text-center">
                    <ExternalLink className="size-6" aria-hidden="true" />
                    <span className="text-label-md">Pratinjau tidak tersedia untuk {site}</span>
                </div>
            )}

            <a
                href={url}
                target="_blank"
                rel="noopener noreferrer"
                data-row-ignore
                className="focus-visible:ring-ring absolute inset-0 flex items-end justify-center rounded-xl bg-gradient-to-t from-black/50 via-transparent to-transparent p-3 opacity-0 transition-opacity group-hover:opacity-100 focus-visible:opacity-100 focus-visible:ring-2 focus-visible:outline-none focus-visible:ring-inset"
            >
                <span className="text-label-md inline-flex items-center gap-1.5 rounded-full bg-white px-3 py-1.5 text-neutral-900 shadow">
                    <ExternalLink className="size-3.5" aria-hidden="true" />
                    Buka di {site}
                </span>
                <span className="sr-only"> {title} (tab baru)</span>
            </a>
        </div>
    );
}

function EmbedFrame({ src, title, className }: { src: string; title: string; className?: string }) {
    return (
        <>
            {/* Terlihat sampai halaman embed selesai dimuat dan menutupinya. */}
            <span className="text-body-sm absolute inset-x-0 top-1/3 text-center text-neutral-400">Memuat pratinjau…</span>
            <iframe
                src={src}
                title={title}
                loading="lazy"
                tabIndex={-1}
                aria-hidden="true"
                scrolling="no"
                referrerPolicy="strict-origin-when-cross-origin"
                className={cn('pointer-events-none relative block w-full border-0', className)}
            />
        </>
    );
}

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
                    <Images className="text-on-surface-variant size-4" aria-hidden="true" />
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
