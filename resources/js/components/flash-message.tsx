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
        <div role={isError ? 'alert' : 'status'} className={cn('panel text-body-md text-on-surface flex items-start gap-3 px-4 py-3', className)}>
            <span
                className={cn(
                    'flex size-6 shrink-0 items-center justify-center rounded-full',
                    isError ? 'bg-error-container text-error' : 'bg-success-container text-success',
                )}
            >
                <Icon className="size-4" aria-hidden="true" />
            </span>
            <p className="pt-0.5">{flash.error ?? flash.success}</p>
        </div>
    );
}
