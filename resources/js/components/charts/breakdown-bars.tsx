import { cn } from '@/lib/utils';

export interface BreakdownItem {
    key: string;
    label: string;
    value: number;
    /** Angka di ujung batang (sudah diformat). */
    display: string;
    /** Keterangan kecil di bawah label, mis. "5 termin". */
    hint?: string;
    color: string;
    /** Bila ada, baris dapat diklik (mis. untuk menyaring daftar). */
    onSelect?: () => void;
    active?: boolean;
}

/**
 * Batang horizontal untuk membandingkan nominal antar kelompok. Dibuat dengan HTML agar
 * label panjang terbungkus rapi di layar sempit dan setiap baris dapat menjadi tombol filter.
 */
export default function BreakdownBars({ items, label }: { items: BreakdownItem[]; label: string }) {
    const max = Math.max(...items.map((i) => i.value), 0);

    return (
        <ul aria-label={label} className="-mx-2 space-y-0.5">
            {items.map((item) => {
                const width = max > 0 ? (item.value / max) * 100 : 0;
                const body = (
                    <>
                        <div className="flex items-baseline justify-between gap-3">
                            <p className="text-body-sm text-on-surface min-w-0 truncate">
                                {item.label}
                                {item.hint && <span className="text-on-surface-variant"> · {item.hint}</span>}
                            </p>
                            <span className="text-body-sm text-on-surface tabular shrink-0 font-semibold">{item.display}</span>
                        </div>
                        <div className="mt-1.5 h-2.5" aria-hidden="true">
                            {item.value > 0 && (
                                <div className="h-full rounded-r-[4px]" style={{ width: `max(${width}%, 3px)`, backgroundColor: item.color }} />
                            )}
                        </div>
                    </>
                );
                const rowClass = 'block w-full rounded-md px-2 py-2 text-left';

                return (
                    <li key={item.key}>
                        {item.onSelect ? (
                            <button
                                type="button"
                                onClick={item.onSelect}
                                aria-pressed={item.active}
                                className={cn(
                                    rowClass,
                                    'hover:bg-surface-container-low focus-visible:ring-ring transition-colors focus-visible:ring-2 focus-visible:outline-none',
                                    item.active && 'bg-primary-soft hover:bg-primary-soft',
                                )}
                            >
                                {body}
                            </button>
                        ) : (
                            <div className={rowClass}>{body}</div>
                        )}
                    </li>
                );
            })}
        </ul>
    );
}
