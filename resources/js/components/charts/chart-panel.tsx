import { Button } from '@/components/ui/button';
import { cn } from '@/lib/utils';
import { ChartBarIcon, TableIcon } from '@phosphor-icons/react';
import { type ReactNode, useState } from 'react';

interface ChartPanelProps {
    title: string;
    description?: ReactNode;
    /** Isi yang sama dalam bentuk tabel, agar angka dapat dibaca tanpa hover. */
    table: ReactNode;
    /** Tampil sebagai pengganti grafik bila tidak ada data. */
    empty?: string | null;
    className?: string;
    children: ReactNode;
}

/** Panel grafik dengan tombol beralih ke tampilan tabel. */
export default function ChartPanel({ title, description, table, empty, className, children }: ChartPanelProps) {
    const [showTable, setShowTable] = useState(false);

    return (
        <section className={cn('panel flex flex-col p-5 md:p-6', className)}>
            <div className="mb-4 flex items-start justify-between gap-3">
                <div className="min-w-0">
                    <h2 className="text-title-md text-on-surface">{title}</h2>
                    {description && <p className="text-body-sm text-on-surface-variant mt-1">{description}</p>}
                </div>
                {!empty && (
                    <Button
                        type="button"
                        variant="ghost"
                        size="sm"
                        className="shrink-0"
                        aria-pressed={showTable}
                        onClick={() => setShowTable((v) => !v)}
                    >
                        {showTable ? <ChartBarIcon /> : <TableIcon />}
                        {showTable ? 'Grafik' : 'Tabel'}
                    </Button>
                )}
            </div>

            {empty ? (
                <div className="text-body-md text-on-surface-variant flex flex-1 items-center justify-center py-10 text-center">{empty}</div>
            ) : showTable ? (
                table
            ) : (
                children
            )}
        </section>
    );
}

/** Tabel ringkas untuk tampilan tabel grafik. Kolom pertama label, sisanya angka rata kanan. */
export function ChartTable({ head, rows }: { head: string[]; rows: (string | number)[][] }) {
    return (
        <div className="overflow-x-auto">
            <table className="text-body-sm w-full">
                <thead>
                    <tr className="border-outline-variant border-b">
                        {head.map((h, i) => (
                            <th
                                key={h}
                                scope="col"
                                className={cn('text-label-md text-on-surface-variant py-2 font-medium', i > 0 ? 'pl-4 text-right' : 'text-left')}
                            >
                                {h}
                            </th>
                        ))}
                    </tr>
                </thead>
                <tbody>
                    {rows.map((row, r) => (
                        <tr key={r} className="border-outline-variant border-b last:border-0">
                            {row.map((cell, i) => (
                                <td key={i} className={cn('text-on-surface py-2', i > 0 ? 'tabular pl-4 text-right' : '')}>
                                    {cell}
                                </td>
                            ))}
                        </tr>
                    ))}
                </tbody>
            </table>
        </div>
    );
}
