import { formatNumber } from '@/lib/format';
import { cn } from '@/lib/utils';
import { Link } from '@inertiajs/react';
import { type ReactNode, useState } from 'react';

/** Warna mark chart: teal merek, lolos uji lightness/chroma/kontras pada permukaan putih. */
const MARK = 'var(--color-chart-1)';

export interface StatusBarItem {
    value: string;
    label: string;
    count: number;
    /** Tautan ke daftar terfilter; tanpa tautan baris hanya ditampilkan. */
    href?: string | null;
}

/**
 * Batang horizontal satu warna untuk sebaran status. Tiap baris adalah tautan
 * ke daftar yang sudah terfilter; angka selalu tampil sebagai teks.
 */
export function StatusBars({ items, caption }: { items: StatusBarItem[]; caption: string }) {
    const max = Math.max(1, ...items.map((i) => i.count));
    const total = items.reduce((sum, i) => sum + i.count, 0);

    return (
        <figure className="flex flex-col gap-1">
            <figcaption className="sr-only">
                {caption}: total {formatNumber(total)}
            </figcaption>
            <ul className="flex flex-col">
                {items.map((item) => {
                    const pct = (item.count / max) * 100;
                    return (
                        <li key={item.value}>
                            <RowShell
                                href={item.href}
                                className="group pointer-coarse:min-h-11 hover:bg-surface-container-low focus-visible:ring-ring -mx-2 grid grid-cols-[minmax(0,7.5rem)_minmax(0,1fr)_2.5rem] items-center gap-3 rounded-lg px-2 py-1.5 focus-visible:ring-2 focus-visible:outline-none"
                                title={`${item.label}: ${formatNumber(item.count)}`}
                            >
                                <span className={cn('text-body-sm truncate', item.count > 0 ? 'text-on-surface' : 'text-on-surface-variant')}>
                                    {item.label}
                                </span>
                                <span className="bg-surface-container-low relative h-3 overflow-hidden rounded-r-[4px]" aria-hidden="true">
                                    {item.count > 0 && (
                                        <span
                                            className="absolute inset-y-0 left-0 rounded-r-[4px] transition-opacity group-hover:opacity-85"
                                            style={{ width: `max(${pct}%, 4px)`, backgroundColor: MARK }}
                                        />
                                    )}
                                </span>
                                <span
                                    className={cn('text-label-md tabular text-right', item.count > 0 ? 'text-on-surface' : 'text-on-surface-variant')}
                                >
                                    {formatNumber(item.count)}
                                </span>
                            </RowShell>
                        </li>
                    );
                })}
            </ul>
        </figure>
    );
}

function RowShell({ href, className, title, children }: { href?: string | null; className: string; title: string; children: ReactNode }) {
    return href ? (
        <Link href={href} className={className} title={title}>
            {children}
        </Link>
    ) : (
        <div className={className} title={title}>
            {children}
        </div>
    );
}

export interface PeriodBucket {
    start: string;
    end: string;
    value: number;
}

const MONTHS = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];

function parseDate(value: string): Date {
    const [y, m, d] = value.split('-').map(Number);
    return new Date(y, m - 1, d);
}

export type PeriodGrouping = 'day' | 'week' | 'month';

const GROUPING_LABEL: Record<PeriodGrouping, string> = { day: 'hari', week: 'minggu', month: 'bulan' };

function bucketLabel(bucket: { start: string; end: string }, grouping: PeriodGrouping): string {
    const start = parseDate(bucket.start);
    if (grouping === 'month') {
        return `${MONTHS[start.getMonth()]} ${String(start.getFullYear()).slice(2)}`;
    }
    return `${start.getDate()} ${MONTHS[start.getMonth()]}`;
}

function bucketRange(bucket: { start: string; end: string }): string {
    const start = parseDate(bucket.start);
    const end = parseDate(bucket.end);
    const fmt = (d: Date) => `${d.getDate()} ${MONTHS[d.getMonth()]}`;
    return bucket.start === bucket.end ? fmt(start) : `${fmt(start)} – ${fmt(end)} ${end.getFullYear()}`;
}

/**
 * Kolom per minggu/bulan untuk satu ukuran. Dipakai sebagai small multiples
 * (satu chart per ukuran) agar tidak perlu dua sumbu.
 */
export function PeriodColumns({
    title,
    total,
    unit,
    buckets,
    grouping,
    format = formatNumber,
}: {
    title: string;
    total: number;
    unit: string;
    buckets: PeriodBucket[];
    grouping: PeriodGrouping;
    /** Format angka (mis. rupiah); bawaan angka biasa. */
    format?: (value: number) => string;
}) {
    const [active, setActive] = useState<number | null>(null);
    const max = Math.max(1, ...buckets.map((b) => b.value));
    const showEvery = buckets.length > 8 ? Math.ceil(buckets.length / 6) : 1;
    const current = active !== null ? buckets[active] : null;

    return (
        <figure className="flex min-w-0 flex-col">
            <div className="flex items-baseline justify-between gap-3">
                <figcaption className="text-title-sm text-on-surface">{title}</figcaption>
                <p className="text-body-sm text-on-surface-variant tabular">
                    <span className="font-heading text-on-surface text-[22px] font-bold">{format(total)}</span> {unit}
                </p>
            </div>

            <div className="relative mt-4">
                <p className="text-body-sm text-on-surface-variant tabular h-5" aria-live="polite">
                    {current ? (
                        <>
                            <span className="text-on-surface font-medium">{format(current.value)}</span> {unit} · {bucketRange(current)}
                        </>
                    ) : (
                        <span>Arahkan ke kolom untuk detail · per {GROUPING_LABEL[grouping]}</span>
                    )}
                </p>

                <div className="mt-2 flex h-32 items-end gap-1 border-b border-[var(--color-outline-variant)]" onMouseLeave={() => setActive(null)}>
                    {buckets.map((bucket, index) => {
                        const height = (bucket.value / max) * 100;
                        return (
                            <button
                                key={bucket.start}
                                type="button"
                                className="focus-visible:ring-ring group relative flex h-full min-w-0 flex-1 items-end justify-center rounded-t focus-visible:ring-2 focus-visible:outline-none"
                                onMouseEnter={() => setActive(index)}
                                onFocus={() => setActive(index)}
                                onBlur={() => setActive(null)}
                                aria-label={`${bucketRange(bucket)}: ${format(bucket.value)} ${unit}`}
                            >
                                <span
                                    className={cn('absolute inset-0 rounded-t transition-colors', active === index && 'bg-surface-container-low')}
                                    aria-hidden="true"
                                />
                                {bucket.value > 0 && (
                                    <span
                                        className="relative w-full max-w-6 rounded-t-[4px]"
                                        style={{
                                            height: `max(${height}%, 4px)`,
                                            backgroundColor: MARK,
                                            opacity: active === null || active === index ? 1 : 0.55,
                                        }}
                                        aria-hidden="true"
                                    />
                                )}
                            </button>
                        );
                    })}
                </div>
                <div className="mt-1.5 flex gap-1" aria-hidden="true">
                    {buckets.map((bucket, index) => (
                        <span
                            key={bucket.start}
                            className="text-on-surface-variant flex min-w-0 flex-1 justify-center overflow-visible text-[11px] leading-4 whitespace-nowrap"
                        >
                            {index % showEvery === 0 ? bucketLabel(bucket, grouping) : ''}
                        </span>
                    ))}
                </div>
            </div>
        </figure>
    );
}
