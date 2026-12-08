import { cn } from '@/lib/utils';
import { type Paginated } from '@/types';
import { Link } from '@inertiajs/react';

/** Paginasi server (NFR-PRF-03). Label dari Laravel diterjemahkan lewat lang/id/pagination.php. */
export default function Pagination({ meta }: { meta: Paginated<unknown> }) {
    if (meta.last_page <= 1) {
        return meta.total > 0 ? <p className="text-body-sm text-on-surface-variant">{meta.total} data</p> : null;
    }

    return (
        <div className="flex flex-col items-center justify-between gap-3 sm:flex-row">
            <p className="text-body-sm text-on-surface-variant tabular">
                Menampilkan {meta.from}–{meta.to} dari {meta.total} data
            </p>
            <nav aria-label="Paginasi">
                <ul className="flex flex-wrap items-center gap-1">
                    {meta.links.map((link, index) => {
                        const label = decodeLabel(link.label);
                        const className = cn(
                            'text-label-md tabular flex h-8 min-w-8 items-center justify-center rounded-lg px-2.5 transition-colors duration-150',
                            link.active
                                ? 'bg-primary text-primary-foreground shadow-[0_1px_2px_rgba(0,83,106,0.3)]'
                                : 'text-on-surface-variant hover:bg-surface-container',
                            !link.url && 'pointer-events-none opacity-40',
                        );
                        return (
                            <li key={index}>
                                {link.url ? (
                                    <Link
                                        href={link.url}
                                        preserveScroll
                                        preserveState
                                        className={className}
                                        aria-current={link.active ? 'page' : undefined}
                                    >
                                        {label}
                                    </Link>
                                ) : (
                                    <span className={className}>{label}</span>
                                )}
                            </li>
                        );
                    })}
                </ul>
            </nav>
        </div>
    );
}

function decodeLabel(label: string): string {
    return label.replace('&laquo;', '«').replace('&raquo;', '»').trim();
}
