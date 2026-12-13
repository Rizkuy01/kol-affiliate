import { contentEmbed } from '@/lib/content-embed';
import { cn } from '@/lib/utils';
import { PlayIcon } from '@phosphor-icons/react';

/** Lebar asli embed yang dirender sebelum diperkecil; embed Instagram tidak rapi di bawah ~320px. */
const FRAME_WIDTH = 326;
/** Tinggi header akun di embed Instagram; disembunyikan agar yang tampil hanya medianya. */
const INSTAGRAM_HEADER = 54;

/**
 * Thumbnail kecil (rasio 4:5) dari link konten tayang, untuk daftar. Embed Instagram/TikTok
 * dirender pada lebar normal lalu diperkecil, karena keduanya tidak punya gambar thumbnail publik.
 * Hanya tampilan: tidak menerima klik dan disembunyikan dari pembaca layar.
 */
export default function ContentThumb({ url, width = 88, className }: { url: string; width?: number; className?: string }) {
    const embed = contentEmbed(url);
    const scale = width / FRAME_WIDTH;
    const height = (width * 5) / 4;

    return (
        <span
            aria-hidden="true"
            className={cn('bg-surface-container relative block shrink-0 overflow-hidden rounded-lg', className)}
            style={{ width, height }}
        >
            {embed?.provider === 'youtube' && <img src={embed.src} alt="" loading="lazy" className="size-full object-cover" />}
            {embed?.provider === 'instagram' && (
                <iframe
                    src={embed.src}
                    title=""
                    loading="lazy"
                    tabIndex={-1}
                    scrolling="no"
                    referrerPolicy="strict-origin-when-cross-origin"
                    className="pointer-events-none absolute top-0 left-0 origin-top-left border-0 bg-white"
                    style={{
                        width: FRAME_WIDTH,
                        height: INSTAGRAM_HEADER + (FRAME_WIDTH * 5) / 4 + 8,
                        transform: `scale(${scale}) translateY(-${INSTAGRAM_HEADER}px)`,
                    }}
                />
            )}
            {embed?.provider === 'tiktok' && (
                <iframe
                    src={embed.src}
                    title=""
                    loading="lazy"
                    tabIndex={-1}
                    scrolling="no"
                    referrerPolicy="strict-origin-when-cross-origin"
                    className="pointer-events-none absolute top-0 left-0 origin-top-left border-0 bg-black"
                    style={{
                        width: FRAME_WIDTH,
                        height: (FRAME_WIDTH * 16) / 9,
                        // Video 9:16 dipotong tengah agar pas di kotak 4:5.
                        transform: `scale(${scale}) translateY(-${((FRAME_WIDTH * 16) / 9 - (FRAME_WIDTH * 5) / 4) / 2}px)`,
                    }}
                />
            )}
            {!embed && (
                <span className="text-on-surface-variant flex size-full items-center justify-center">
                    <PlayIcon className="size-6" />
                </span>
            )}
        </span>
    );
}
