import { formatNumber } from '@/lib/format';
import { cn } from '@/lib/utils';
import { type ComponentType, type ReactNode } from 'react';

const TONES = {
    primary: 'bg-primary-soft text-primary',
    violet: 'bg-violet-soft text-on-violet-soft',
    amber: 'bg-amber-soft text-on-amber-soft',
    emerald: 'bg-emerald-soft text-on-emerald-soft',
    sky: 'bg-sky-soft text-on-sky-soft',
    rose: 'bg-rose-soft text-on-rose-soft',
};

interface StatCardProps {
    icon: ComponentType<{ className?: string }>;
    label: string;
    /** Angka diformat otomatis; teks (mis. rupiah) ditampilkan apa adanya. */
    value: number | string;
    tone?: keyof typeof TONES;
    hint?: ReactNode;
}

/** Kartu angka ringkasan dengan ikon berwarna. */
export default function StatCard({ icon: Icon, label, value, tone = 'primary', hint }: StatCardProps) {
    return (
        <div className="panel flex items-start justify-between gap-4 p-5">
            <div className="min-w-0">
                <p className="text-label-md text-on-surface-variant">{label}</p>
                <p
                    className={cn(
                        'font-heading text-on-surface tabular mt-2 leading-none font-bold tracking-tight',
                        // Nominal panjang (mis. "Rp155.000.000") diperkecil agar tidak menabrak ikon.
                        typeof value === 'string' && value.length > 9 ? 'text-[24px]' : 'text-[30px]',
                    )}
                >
                    {typeof value === 'number' ? formatNumber(value) : value}
                </p>
                {hint && <p className="text-body-sm text-on-surface-variant mt-2">{hint}</p>}
            </div>
            <span className={cn('flex size-10 shrink-0 items-center justify-center rounded-xl', TONES[tone])} aria-hidden="true">
                <Icon className="size-5" />
            </span>
        </div>
    );
}
