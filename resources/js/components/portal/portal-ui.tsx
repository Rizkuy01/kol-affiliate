import { cn } from '@/lib/utils';
import { Link } from '@inertiajs/react';
import { CaretRightIcon, type Icon } from '@phosphor-icons/react';
import { type ReactNode } from 'react';

/** Bagian halaman portal: judul kecil di atas, isi kartu di bawah. */
export function PortalSection({
    title,
    action,
    children,
    className,
}: {
    title: string;
    action?: { label: string; href: string };
    children: ReactNode;
    className?: string;
}) {
    return (
        <section className={cn('flex flex-col gap-2.5', className)}>
            <div className="flex min-h-8 items-center justify-between gap-3 px-1">
                <h2 className="text-title-md text-on-surface">{title}</h2>
                {action && (
                    <Link href={action.href} className="text-label-lg text-primary -mr-2 inline-flex min-h-11 items-center gap-0.5 rounded-lg px-2">
                        {action.label}
                        <CaretRightIcon className="size-4" aria-hidden="true" />
                    </Link>
                )}
            </div>
            {children}
        </section>
    );
}

/** Keadaan kosong yang ramah, dengan ikon dan penjelasan singkat. */
export function PortalEmpty({ icon: Icon, title, text }: { icon: Icon; title: string; text: string }) {
    return (
        <div className="panel flex flex-col items-center px-6 py-10 text-center">
            <span className="bg-surface-container text-on-surface-variant flex size-12 items-center justify-center rounded-full" aria-hidden="true">
                <Icon className="size-5" />
            </span>
            <p className="text-title-md text-on-surface mt-3">{title}</p>
            <p className="text-body-md text-on-surface-variant mt-1 max-w-xs">{text}</p>
        </div>
    );
}

/** Baris label–nilai di dalam kartu. */
export function PortalField({ label, children, className }: { label: string; children: ReactNode; className?: string }) {
    return (
        <div className={cn('flex items-baseline justify-between gap-4', className)}>
            <dt className="text-body-sm text-on-surface-variant shrink-0">{label}</dt>
            <dd className="text-body-md text-on-surface tabular min-w-0 text-right">{children}</dd>
        </div>
    );
}

/** Judul halaman portal (header layout sudah memuat nama halaman; ini untuk konteks tambahan). */
export function PortalIntro({ title, text }: { title: string; text?: string }) {
    return (
        <div className="px-1">
            <h1 className="text-headline-sm text-on-surface">{title}</h1>
            {text && <p className="text-body-md text-on-surface-variant mt-0.5">{text}</p>}
        </div>
    );
}
