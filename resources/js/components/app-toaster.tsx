import { type SharedData } from '@/types';
import { usePage } from '@inertiajs/react';
import { CheckCircleIcon, WarningCircleIcon } from '@phosphor-icons/react';
import { useEffect } from 'react';
import { Toaster, toast } from 'sonner';

/**
 * Pesan flash dari server sebagai toast: tidak menggeser isi halaman dan hilang sendiri.
 * Pesan error bertahan lebih lama dan bisa ditutup, karena biasanya perlu dibaca.
 */
export default function AppToaster({ position = 'top-right' }: { position?: 'top-right' | 'top-center' }) {
    const { flash } = usePage<SharedData>().props;

    useEffect(() => {
        if (flash?.error) toast.error(flash.error, { duration: 8000 });
        if (flash?.success) toast.success(flash.success);
    }, [flash]);

    return (
        <Toaster
            position={position}
            offset={16}
            closeButton
            icons={{
                success: <CheckCircleIcon weight="fill" className="text-success size-5" />,
                error: <WarningCircleIcon weight="fill" className="text-error size-5" />,
            }}
            toastOptions={{
                classNames: {
                    toast: '!bg-surface-container-lowest !text-on-surface !border-outline-variant !rounded-xl !shadow-[var(--shadow-float)] !font-sans !text-body-md !gap-3',
                    closeButton: '!bg-surface-container-lowest !border-outline-variant !text-on-surface-variant',
                },
            }}
        />
    );
}
