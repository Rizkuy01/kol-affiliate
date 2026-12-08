import { cn } from '@/lib/utils';
import { Network } from 'lucide-react';

/** Tanda merek: kotak primary dengan ikon jaringan (mockup memakai ikon "hub"). */
export default function AppLogoIcon({ className, size = 'md' }: { className?: string; size?: 'sm' | 'md' | 'lg' }) {
    const box = { sm: 'size-8', md: 'size-9', lg: 'size-12' }[size];
    const icon = { sm: 'size-4', md: 'size-5', lg: 'size-6' }[size];

    return (
        <span className={cn('bg-primary text-primary-foreground inline-flex shrink-0 items-center justify-center rounded-md', box, className)}>
            <Network className={icon} aria-hidden="true" />
        </span>
    );
}
