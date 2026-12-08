import { type ReactNode } from 'react';

/** Judul halaman dengan deskripsi dan area aksi di kanan. */
export default function PageHeader({ title, description, actions }: { title: string; description?: string; actions?: ReactNode }) {
    return (
        <div className="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div className="min-w-0">
                <h1 className="text-headline-md md:text-headline-lg text-on-surface">{title}</h1>
                {description && <p className="text-body-md text-on-surface-variant mt-1">{description}</p>}
            </div>
            {actions && <div className="flex shrink-0 flex-wrap items-center gap-2">{actions}</div>}
        </div>
    );
}
