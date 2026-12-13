import { cn } from '@/lib/utils';
import { type Option } from '@/types';

interface SegmentedTabsProps {
    options: Option[];
    value: string;
    onChange: (value: string) => void;
    label: string;
    className?: string;
}

/** Pilihan filter berbentuk pil (bukan tab bergaris bawah). */
export default function SegmentedTabs({ options, value, onChange, label, className }: SegmentedTabsProps) {
    return (
        <div
            role="tablist"
            aria-label={label}
            className={cn('bg-surface-container inline-flex max-w-full gap-1 overflow-x-auto rounded-xl p-1', className)}
        >
            {options.map((option) => {
                const active = option.value === value;
                return (
                    <button
                        key={option.value || 'semua'}
                        type="button"
                        role="tab"
                        aria-selected={active}
                        onClick={() => onChange(option.value)}
                        className={cn(
                            'text-label-lg cursor-pointer rounded-lg px-3.5 py-1.5 whitespace-nowrap transition-[background-color,color,box-shadow] duration-150',
                            active
                                ? 'bg-surface-container-lowest text-on-surface shadow-[0_1px_3px_rgba(15,40,55,0.12)]'
                                : 'text-on-surface-variant hover:text-on-surface',
                        )}
                    >
                        {option.label}
                    </button>
                );
            })}
        </div>
    );
}
