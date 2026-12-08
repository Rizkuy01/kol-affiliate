import { initials } from '@/lib/format';
import { cn } from '@/lib/utils';

/** Pasangan warna lembut; dipilih tetap per nama agar orang yang sama selalu berwarna sama. */
const TONES = [
    'bg-primary-soft text-on-primary-soft',
    'bg-violet-soft text-on-violet-soft',
    'bg-amber-soft text-on-amber-soft',
    'bg-emerald-soft text-on-emerald-soft',
    'bg-sky-soft text-on-sky-soft',
    'bg-rose-soft text-on-rose-soft',
];

function toneFor(name: string): string {
    let hash = 0;
    for (let i = 0; i < name.length; i++) hash = (hash * 31 + name.charCodeAt(i)) >>> 0;
    return TONES[hash % TONES.length];
}

const SIZES = {
    sm: 'size-8 text-label-sm',
    md: 'size-9 text-label-md',
    lg: 'size-14 text-title-md',
};

/** Avatar inisial berwarna (tanpa foto). */
export default function InitialsAvatar({ name, size = 'md', className }: { name: string; size?: keyof typeof SIZES; className?: string }) {
    return (
        <span
            className={cn('inline-flex shrink-0 items-center justify-center rounded-full font-semibold', SIZES[size], toneFor(name), className)}
            aria-hidden="true"
        >
            {initials(name)}
        </span>
    );
}
