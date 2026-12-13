import { NativeSelect } from '@/components/ui/native-select';
import { cn } from '@/lib/utils';
import { type Paginated } from '@/types';
import { Link, router } from '@inertiajs/react';
import { useId } from 'react';

/** Harus sama dengan App\Domain\Shared\Support\PerPage. */
const PER_PAGE_OPTIONS = [10, 25, 50];
const DEFAULT_PER_PAGE = 10;

/**
 * Paginasi server (NFR-PRF-03) dengan pilihan jumlah baris per halaman.
 * Label dari Laravel diterjemahkan lewat lang/id/pagination.php.
 */
export default function Pagination({ meta }: { meta: Paginated<unknown> }) {
    const selectId = useId();

    if (meta.total === 0) {
        return null;
    }

    const changePerPage = (value: number) => {
        const params = Object.fromEntries(new URLSearchParams(window.location.search));
        delete params.page;
        if (value === DEFAULT_PER_PAGE) {
            delete params.per_page;
        } else {
            params.per_page = String(value);
        }
        router.get(window.location.pathname, params, { preserveState: true, preserveScroll: true, replace: true });
    };

    return (
        <div className="flex flex-col items-center justify-between gap-3 md:flex-row">
            <div className="text-body-sm text-on-surface-variant flex flex-wrap items-center justify-center gap-x-4 gap-y-2">
                <div className="flex items-center gap-2">
                    <label htmlFor={selectId}>Tampilkan</label>
                    <NativeSelect
                        id={selectId}
                        value={meta.per_page}
                        onChange={(e) => changePerPage(Number(e.target.value))}
                        className="text-body-sm h-8 w-[72px] py-1 pr-8 pl-2.5"
                    >
                        {PER_PAGE_OPTIONS.map((option) => (
                            <option key={option} value={option}>
                                {option}
                            </option>
                        ))}
                    </NativeSelect>
                    <span>per halaman</span>
                </div>
                <p className="tabular">
                    {meta.from}–{meta.to} dari {meta.total} data
                </p>
            </div>

            {meta.last_page > 1 && (
                <nav aria-label="Paginasi">
                    <ul className="flex flex-wrap items-center justify-center gap-1">
                        {meta.links.map((link, index) => {
                            const label = decodeLabel(link.label);
                            const className = cn(
                                'text-label-md tabular pointer-coarse:h-11 pointer-coarse:min-w-11 flex h-8 min-w-8 items-center justify-center rounded-lg px-2.5 transition-colors duration-150',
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
            )}
        </div>
    );
}

function decodeLabel(label: string): string {
    return label.replace('&laquo;', '«').replace('&raquo;', '»').trim();
}
