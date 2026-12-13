import { cn } from '@/lib/utils';
import { type ReactNode } from 'react';

interface SectionCardProps {
    title: string;
    description?: ReactNode;
    action?: ReactNode;
    className?: string;
    children: ReactNode;
}

/**
 * Panel konten berjudul. Judul cukup teks: ikon dalam kotak berwarna di setiap
 * panel hanya menambah lapisan tanpa membedakan apa pun (lihat docs/design-decisions.md).
 */
export default function SectionCard({ title, description, action, className, children }: SectionCardProps) {
    return (
        <section className={cn('panel p-5 md:p-6', className)}>
            <div className="mb-5 flex items-start justify-between gap-3">
                <div className="min-w-0">
                    <h2 className="text-title-md text-on-surface">{title}</h2>
                    {description && <p className="text-body-sm text-on-surface-variant mt-1">{description}</p>}
                </div>
                {action && <div className="shrink-0">{action}</div>}
            </div>
            {children}
        </section>
    );
}
