import { Label } from '@/components/ui/label';
import { NativeSelect } from '@/components/ui/native-select';
import { cn } from '@/lib/utils';
import { type Option } from '@/types';
import { type ReactNode } from 'react';

/** Kartu ringkasan yang sekaligus menjadi filter. */
export function FilterCard({ active, onClick, card }: { active: boolean; onClick: () => void; card: ReactNode }) {
    return (
        <button
            type="button"
            aria-pressed={active}
            onClick={onClick}
            className={cn(
                'focus-visible:ring-ring rounded-lg text-left transition-shadow focus-visible:ring-2 focus-visible:outline-none [&>*]:h-full',
                active && 'ring-primary ring-2',
            )}
        >
            {card}
        </button>
    );
}

export function FilterSelect({
    id,
    label,
    placeholder,
    value,
    options,
    onChange,
}: {
    id: string;
    label: string;
    placeholder: string;
    value: string;
    options: Option[];
    onChange: (value: string) => void;
}) {
    return (
        <div>
            <Label htmlFor={id} className="sr-only">
                {label}
            </Label>
            <NativeSelect id={id} value={value} onChange={(e) => onChange(e.target.value)}>
                <option value="">{placeholder}</option>
                {options.map((option) => (
                    <option key={option.value} value={option.value}>
                        {option.label}
                    </option>
                ))}
            </NativeSelect>
        </div>
    );
}
