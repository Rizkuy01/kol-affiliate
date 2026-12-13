import { contentEmbed, linkDomain } from '@/lib/content-embed';
import { cn } from '@/lib/utils';
import { ArrowSquareOutIcon } from '@phosphor-icons/react';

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
                    <ArrowSquareOutIcon className="size-6" aria-hidden="true" />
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
                    <ArrowSquareOutIcon className="size-3.5" aria-hidden="true" />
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
