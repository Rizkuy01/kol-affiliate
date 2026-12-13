import { cn } from '@/lib/utils';
import { PackageIcon } from '@phosphor-icons/react';
import ProductImageFrame from './product-image-frame';

const SIZES = {
    sm: 'size-8 rounded-lg',
    md: 'size-10 rounded-lg',
    lg: 'size-12 rounded-xl',
} as const;

/** Gambar utama produk; ikon kotak bila produk belum punya gambar. */
export default function ProductThumb({ url, size = 'md', className }: { url: string | null; size?: keyof typeof SIZES; className?: string }) {
    if (url) {
        return (
            <ProductImageFrame src={url} alt="" backdrop={false} className={cn('ring-outline-variant/60 shrink-0 ring-1', SIZES[size], className)} />
        );
    }

    return (
        <span
            className={cn('bg-primary-soft text-on-primary-soft inline-flex shrink-0 items-center justify-center', SIZES[size], className)}
            aria-hidden="true"
        >
            <PackageIcon className="size-4" />
        </span>
    );
}
