import InputError from '@/components/input-error';
import { Label } from '@/components/ui/label';
import { type ReactNode } from 'react';

interface FormFieldProps {
    id: string;
    label: string;
    optional?: boolean;
    hint?: ReactNode;
    error?: string;
    children: ReactNode;
}

/** Label, kontrol, petunjuk, dan pesan error dalam satu kolom form. */
export default function FormField({ id, label, optional = false, hint, error, children }: FormFieldProps) {
    return (
        <div className="flex flex-col gap-1.5">
            <Label htmlFor={id} className="text-label-md">
                {label}
                {optional && <span className="text-on-surface-variant font-normal"> (opsional)</span>}
            </Label>
            {children}
            {hint && <p className="text-body-sm text-on-surface-variant">{hint}</p>}
            <InputError message={error} />
        </div>
    );
}
