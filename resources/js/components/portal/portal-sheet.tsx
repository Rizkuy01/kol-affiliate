import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Sheet, SheetContent, SheetDescription, SheetHeader, SheetTitle } from '@/components/ui/sheet';
import { CircleNotchIcon } from '@phosphor-icons/react';
import { type ReactNode } from 'react';

/** Lembar bawah portal berisi formulir; tombol kirim memakai `formId`. Ramah ponsel. */
export default function PortalSheet({
    open,
    onClose,
    title,
    description,
    formId,
    submitLabel,
    processing,
    children,
}: {
    open: boolean;
    onClose: () => void;
    title: string;
    description?: ReactNode;
    formId: string;
    submitLabel: string;
    processing: boolean;
    children: ReactNode;
}) {
    return (
        <Sheet open={open} onOpenChange={(value) => !value && !processing && onClose()}>
            <SheetContent
                side="bottom"
                className="mx-auto flex max-h-[92dvh] max-w-lg flex-col gap-5 overflow-y-auto rounded-t-3xl px-5 pt-6 pb-[max(1.25rem,env(safe-area-inset-bottom))]"
            >
                <SheetHeader className="text-left">
                    <SheetTitle className="font-heading text-headline-sm text-on-surface pr-8">{title}</SheetTitle>
                    {description && <SheetDescription className="text-body-md text-on-surface-variant">{description}</SheetDescription>}
                </SheetHeader>
                {children}
                <div className="flex flex-col gap-2">
                    <Button type="submit" form={formId} className="h-12 text-base" disabled={processing}>
                        {processing && <CircleNotchIcon className="animate-spin" />}
                        {submitLabel}
                    </Button>
                    <Button type="button" variant="ghost" className="h-11" onClick={onClose} disabled={processing}>
                        Batal
                    </Button>
                </div>
            </SheetContent>
        </Sheet>
    );
}

/** Kolom formulir portal: label, isian, dan pesan galat. */
export function PortalFormField({
    id,
    label,
    optional,
    error,
    children,
}: {
    id: string;
    label: string;
    optional?: boolean;
    error?: string;
    children: ReactNode;
}) {
    return (
        <div className="flex flex-col gap-1.5">
            <label htmlFor={id} className="text-label-lg text-on-surface">
                {label} {optional && <span className="text-on-surface-variant font-normal">(opsional)</span>}
            </label>
            {children}
            <InputError message={error} />
        </div>
    );
}
