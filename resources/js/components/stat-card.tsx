import { formatNumber } from '@/lib/format';
import { cn } from '@/lib/utils';
import { Link } from '@inertiajs/react';
import { type ReactNode } from 'react';

interface StatCardProps {
    label: string;
    /** Angka diformat otomatis; teks (mis. rupiah) ditampilkan apa adanya. */
    value: number | string;
    hint?: ReactNode;
    /** Tautan ke daftar yang sudah difilter sesuai angka ini. */
    href?: string;
}

/**
 * Angka ringkasan. Angkanya yang menjadi fokus; tanpa ikon hiasan.
 * Jika ada `href`, seluruh kartu dapat diklik menuju daftar terkait.
 */
export default function StatCard({ label, value, hint, href }: StatCardProps) {
    const body = (
        <>
            <p className="text-label-md text-on-surface-variant">{label}</p>
            <p
                className={cn(
                    'font-heading text-on-surface tabular mt-2 leading-none font-bold tracking-tight',
                    // Nominal panjang (mis. "Rp155.000.000") diperkecil agar muat.
                    typeof value === 'string' && value.length > 9 ? 'text-[24px]' : 'text-[30px]',
                )}
            >
                {typeof value === 'number' ? formatNumber(value) : value}
            </p>
            {hint && <p className="text-body-sm text-on-surface-variant mt-2">{hint}</p>}
        </>
    );

    return href ? (
        <Link
            href={href}
            className="panel hover:border-outline-input focus-visible:ring-ring block h-full p-5 transition-colors duration-150 focus-visible:ring-2 focus-visible:outline-none"
        >
            {body}
        </Link>
    ) : (
        <div className="panel h-full p-5">{body}</div>
    );
}
