import { cn } from '@/lib/utils';

/**
 * Tanda aplikasi: monogram "KA" di kotak teal polos.
 * Belum ada logo resmi perusahaan, jadi dipakai tanda tipografis yang jujur, bukan ikon generik.
 * Ganti komponen ini saat logo resmi tersedia.
 */
export default function AppLogoIcon({ className, size = 'md' }: { className?: string; size?: 'sm' | 'md' | 'lg' }) {
    const box = { sm: 'size-8 rounded-lg text-[13px]', md: 'size-9 rounded-[10px] text-[14px]', lg: 'size-12 rounded-xl text-[18px]' }[size];

    return (
        <span
            className={cn(
                'bg-primary font-heading text-on-primary inline-flex shrink-0 items-center justify-center font-bold tracking-tight',
                box,
                className,
            )}
            aria-hidden="true"
        >
            KA
        </span>
    );
}
