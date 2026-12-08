import { cn } from '@/lib/utils';
import { type LucideIcon } from 'lucide-react';
import { type ReactNode } from 'react';

export const SECTION_TONES = {
    primary: 'bg-primary-soft text-on-primary-soft',
    violet: 'bg-violet-soft text-on-violet-soft',
    amber: 'bg-amber-soft text-on-amber-soft',
    emerald: 'bg-emerald-soft text-on-emerald-soft',
    sky: 'bg-sky-soft text-on-sky-soft',
    rose: 'bg-rose-soft text-on-rose-soft',
    neutral: 'bg-surface-container text-on-surface-variant',
} as const;

interface SectionCardProps {
    title: string;
    icon: LucideIcon;
    tone?: keyof typeof SECTION_TONES;
    description?: ReactNode;
    action?: ReactNode;
    className?: string;
    children: ReactNode;
}

/** Panel konten dengan judul berikon berwarna. */
export default function SectionCard({ title, icon: Icon, tone = 'primary', description, action, className, children }: SectionCardProps) {
    return (
        <section className={cn('panel p-5 md:p-6', className)}>
            <div className="mb-5 flex items-start justify-between gap-3">
                <div className="flex min-w-0 items-start gap-3">
                    <span
                        className={cn('inline-flex size-9 shrink-0 items-center justify-center rounded-xl', SECTION_TONES[tone])}
                        aria-hidden="true"
                    >
                        <Icon className="size-[18px]" />
                    </span>
                    <div className="min-w-0 pt-0.5">
                        <h2 className="text-title-md text-on-surface">{title}</h2>
                        {description && <p className="text-body-sm text-on-surface-variant mt-0.5">{description}</p>}
                    </div>
                </div>
                {action && <div className="shrink-0">{action}</div>}
            </div>
            {children}
        </section>
    );
}
