import { initials } from '@/lib/format';
import { cn } from '@/lib/utils';

const SIZES = {
    sm: 'size-8 text-label-sm',
    md: 'size-9 text-label-md',
    lg: 'size-14 text-title-md',
};

/**
 * Avatar inisial (tanpa foto). Satu warna netral-teal untuk semua orang: warna status
 * (merah, kuning, hijau) di avatar akan terbaca sebagai kondisi, padahal hanya hiasan.
 */
export default function InitialsAvatar({ name, size = 'md', className }: { name: string; size?: keyof typeof SIZES; className?: string }) {
    return (
        <span
            className={cn(
                'inline-flex shrink-0 items-center justify-center rounded-full font-semibold',
                'bg-primary-soft text-on-primary-soft',
                SIZES[size],
                className,
            )}
            aria-hidden="true"
        >
            {initials(name)}
        </span>
    );
}
