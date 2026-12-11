import ClickableRow from '@/components/internal/clickable-row';
import { formatNumber } from '@/lib/format';
import { cn } from '@/lib/utils';
import { Link } from '@inertiajs/react';
import { type LucideIcon } from 'lucide-react';
import { type ReactNode } from 'react';

export interface ReportColumn<T> {
    key: string;
    label: string;
    align?: 'left' | 'right';
    className?: string;
    render: (row: T) => ReactNode;
}

/** Panel tabel laporan dengan judul berikon, catatan, dan keterangan "menampilkan N dari M". */
export function ReportTablePanel<T>({
    title,
    icon: Icon,
    description,
    action,
    columns,
    rows,
    rowKey,
    rowHref,
    total,
    empty = 'Tidak ada data untuk filter ini.',
    minWidth = 640,
    footer,
}: {
    title: string;
    icon: LucideIcon;
    description?: ReactNode;
    action?: ReactNode;
    columns: ReportColumn<T>[];
    rows: T[];
    rowKey: (row: T) => string;
    rowHref?: (row: T) => string | null | undefined;
    /** Jumlah seluruh baris bila tabel hanya menampilkan sebagian. */
    total?: number;
    empty?: string;
    minWidth?: number;
    footer?: ReactNode;
}) {
    const truncated = total !== undefined && total > rows.length;

    return (
        <section className="panel overflow-hidden">
            <div className="flex items-start justify-between gap-3 p-5 md:px-6">
                <div className="flex min-w-0 items-start gap-3">
                    <span
                        className="bg-primary-soft text-on-primary-soft inline-flex size-9 shrink-0 items-center justify-center rounded-xl"
                        aria-hidden="true"
                    >
                        <Icon className="size-[18px]" />
                    </span>
                    <div className="min-w-0 pt-0.5">
                        <h2 className="text-title-md text-on-surface">{title}</h2>
                        {description && <p className="text-body-sm text-on-surface-variant mt-0.5">{description}</p>}
                    </div>
                </div>
                {action && <div className="shrink-0 pt-1">{action}</div>}
            </div>

            {rows.length === 0 ? (
                <p className="text-body-md text-on-surface-variant border-outline-variant border-t px-6 py-10 text-center">{empty}</p>
            ) : (
                <div className="overflow-x-auto">
                    <table className="w-full text-left" style={{ minWidth }}>
                        <thead className="bg-surface-container-low/60 border-outline-variant border-y">
                            <tr className="text-label-sm text-outline tracking-wider uppercase">
                                {columns.map((col) => (
                                    <th
                                        key={col.key}
                                        scope="col"
                                        className={cn('px-5 py-3 whitespace-nowrap', col.align === 'right' && 'text-right')}
                                    >
                                        {col.label}
                                    </th>
                                ))}
                            </tr>
                        </thead>
                        <tbody className="divide-outline-variant/60 divide-y">
                            {rows.map((row) => {
                                const cells = columns.map((col) => (
                                    <td
                                        key={col.key}
                                        className={cn(
                                            'text-on-surface px-5 py-3',
                                            col.align === 'right' && 'tabular text-right whitespace-nowrap',
                                            col.className,
                                        )}
                                    >
                                        {col.render(row)}
                                    </td>
                                ));
                                const href = rowHref?.(row);

                                return href ? (
                                    <ClickableRow key={rowKey(row)} href={href} className="text-body-md">
                                        {cells}
                                    </ClickableRow>
                                ) : (
                                    <tr key={rowKey(row)} className="text-body-md">
                                        {cells}
                                    </tr>
                                );
                            })}
                        </tbody>
                    </table>
                </div>
            )}

            {(truncated || footer) && (
                <div className="border-outline-variant text-body-sm text-on-surface-variant flex flex-wrap items-center justify-between gap-2 border-t px-5 py-3 md:px-6">
                    {truncated && (
                        <span>
                            Menampilkan {formatNumber(rows.length)} dari {formatNumber(total)} · daftar lengkap ada di file export
                        </span>
                    )}
                    {footer}
                </div>
            )}
        </section>
    );
}

/** Sel nama dengan sub-label kecil; `mono` untuk kode, SKU, atau nomor referensi. */
export function NameCell({ label, sublabel, href, mono = false }: { label: ReactNode; sublabel?: ReactNode; href?: string | null; mono?: boolean }) {
    const content = (
        <>
            <span className={cn('text-title-sm text-on-surface block', href && 'group-hover:text-primary')}>{label}</span>
            {sublabel && <span className={cn('text-body-sm text-on-surface-variant block', mono && 'font-mono')}>{sublabel}</span>}
        </>
    );

    // Link tetap ada di sel agar baris bisa dibuka dengan keyboard (lihat ClickableRow).
    return href ? (
        <Link href={href} className="group block min-w-0">
            {content}
        </Link>
    ) : (
        <span className="block min-w-0">{content}</span>
    );
}

/** Persentase 0–1 → "86,8%"; kosong bila tidak ada pembanding. */
export function formatPercent(value: number | null | undefined): string {
    if (value === null || value === undefined) return '—';
    return `${(value * 100).toLocaleString('id-ID', { maximumFractionDigits: 1 })}%`;
}
