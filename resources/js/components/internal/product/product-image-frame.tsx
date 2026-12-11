import { cn } from '@/lib/utils';

/**
 * Bingkai gambar produk berukuran tetap (mis. persegi) untuk foto dengan rasio apa pun.
 * Foto selalu tampil utuh (object-contain) di tengah; ruang sisa diisi versi buram
 * dari foto yang sama sehingga foto potret, lanskap, atau berlatar warna tetap rapi.
 * Untuk foto berlatar putih, latar buramnya ikut putih sehingga menyatu.
 */
export default function ProductImageFrame({
    src,
    alt,
    className,
    padded = false,
    backdrop = true,
}: {
    src: string;
    alt: string;
    className?: string;
    /** Jarak kecil di sekeliling foto agar tidak menempel ke tepi bingkai. */
    padded?: boolean;
    /** Latar buram dari foto yang sama; matikan untuk ukuran sangat kecil. */
    backdrop?: boolean;
}) {
    return (
        <span className={cn('relative block overflow-hidden bg-white', className)}>
            {backdrop && (
                <img
                    src={src}
                    alt=""
                    aria-hidden="true"
                    loading="lazy"
                    className="pointer-events-none absolute inset-0 size-full scale-125 object-cover opacity-50 blur-2xl"
                />
            )}
            <img src={src} alt={alt} loading="lazy" className={cn('relative size-full object-contain', padded && 'p-[4%]')} />
        </span>
    );
}
