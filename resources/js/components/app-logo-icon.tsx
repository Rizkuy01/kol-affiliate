import { cn } from '@/lib/utils';
import { Sparkles } from 'lucide-react';

/** Tanda merek: kotak bergradasi teal dengan ikon kilau (kreator & kampanye). */
export default function AppLogoIcon({ className, size = 'md' }: { className?: string; size?: 'sm' | 'md' | 'lg' }) {
    const box = { sm: 'size-8 rounded-lg', md: 'size-9 rounded-[10px]', lg: 'size-12 rounded-xl' }[size];
    const icon = { sm: 'size-4', md: 'size-[18px]', lg: 'size-6' }[size];

    return (
        <span
            className={cn(
                'inline-flex shrink-0 items-center justify-center bg-gradient-to-br from-[#0a8fb0] to-[#00536a] text-white shadow-[0_4px_12px_-2px_rgba(0,100,124,0.4),inset_0_1px_0_rgba(255,255,255,0.2)]',
                box,
                className,
            )}
        >
            <Sparkles className={icon} aria-hidden="true" />
        </span>
    );
}
