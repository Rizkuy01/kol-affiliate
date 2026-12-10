import { cn } from '@/lib/utils';
import { Boxes } from 'lucide-react';

const SIZES = {
    sm: 'size-8 rounded-lg',
    md: 'size-10 rounded-lg',
    lg: 'size-12 rounded-xl',
} as const;

/** Gambar utama produk; ikon kotak bila produk belum punya gambar. */
export default function ProductThumb({ url, size = 'md', className }: { url: string | null; size?: keyof typeof SIZES; className?: string }) {
    if (url) {
        return (
            <img
                src={url}
                alt=""
                loading="lazy"
                className={cn('bg-surface-container ring-outline-variant/60 shrink-0 object-cover ring-1', SIZES[size], className)}
            />
        );
    }

    return (
        <span
            className={cn('bg-primary-soft text-on-primary-soft inline-flex shrink-0 items-center justify-center', SIZES[size], className)}
            aria-hidden="true"
        >
            <Boxes className="size-4" />
        </span>
    );
}
