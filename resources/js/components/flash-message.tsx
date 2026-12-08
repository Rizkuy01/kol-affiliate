import { cn } from '@/lib/utils';
import { type SharedData } from '@/types';
import { usePage } from '@inertiajs/react';
import { CircleAlert, CircleCheck } from 'lucide-react';

/** Menampilkan pesan flash `success`/`error` dari server. */
export default function FlashMessage({ className }: { className?: string }) {
    const { flash } = usePage<SharedData>().props;

    if (!flash?.success && !flash?.error) return null;

    const isError = Boolean(flash.error);
    const Icon = isError ? CircleAlert : CircleCheck;

    return (
        <div
            role={isError ? 'alert' : 'status'}
            className={cn(
                'text-body-md flex items-start gap-2.5 rounded border px-4 py-3',
                isError
                    ? 'border-error/30 bg-error-container text-on-error-container'
                    : 'border-success/30 bg-success-container text-on-success-container',
                className,
            )}
        >
            <Icon className="mt-0.5 size-4 shrink-0" aria-hidden="true" />
            <p>{flash.error ?? flash.success}</p>
        </div>
    );
}
