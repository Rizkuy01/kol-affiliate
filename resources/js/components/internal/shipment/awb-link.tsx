import { cn } from '@/lib/utils';
import { type ShipmentTracking } from '@/types/shipment';
import { ArrowSquareOutIcon, CheckIcon, CopyIcon } from '@phosphor-icons/react';
import { useEffect, useState } from 'react';

type Props = {
    awb: string | null;
    tracking: ShipmentTracking | null;
    courier?: string | null;
    className?: string;
};

/** Menyalin teks ke clipboard; `copied` bernilai true selama 2,5 detik setelahnya. */
export function useCopy(text: string | null) {
    const [copied, setCopied] = useState(false);

    useEffect(() => {
        if (!copied) return;
        const timer = window.setTimeout(() => setCopied(false), 2500);
        return () => window.clearTimeout(timer);
    }, [copied]);

    const copy = () => {
        if (text) void navigator.clipboard?.writeText(text).then(() => setCopied(true));
    };

    return { copied, copy };
}

/**
 * Nomor resi yang membuka halaman lacak resmi ekspedisi (FR-SHP-04).
 * Bila halaman itu tidak dapat menerima resi lewat URL, resi disalin ke clipboard
 * saat tautan diklik agar tinggal ditempel di kolom lacak ekspedisi.
 */
export default function AwbLink({ awb, tracking, courier, className }: Props) {
    const { copied, copy } = useCopy(awb);

    if (!awb) {
        return <span className={cn('text-on-surface-variant', className)}>Belum ada resi</span>;
    }

    const site = courier ? `situs ${courier}` : 'situs ekspedisi';

    return (
        <span className={cn('inline-flex min-w-0 flex-wrap items-center gap-x-1.5 gap-y-0.5', className)}>
            {tracking ? (
                <a
                    href={tracking.url}
                    target="_blank"
                    rel="noopener noreferrer"
                    onClick={tracking.direct ? undefined : copy}
                    className="text-primary inline-flex items-center gap-1 font-mono hover:underline"
                    title={tracking.direct ? `Lacak resi di ${site}` : `Buka halaman lacak ${site}; resi disalin untuk ditempel`}
                >
                    {awb}
                    <ArrowSquareOutIcon className="size-3.5 shrink-0" aria-hidden="true" />
                    <span className="sr-only">(lacak di {site}, buka tab baru)</span>
                </a>
            ) : (
                <span className="text-on-surface font-mono">{awb}</span>
            )}
            <button
                type="button"
                onClick={copy}
                className="text-on-surface-variant hover:text-on-surface hover:bg-surface-container focus-visible:ring-ring rounded p-0.5 focus-visible:ring-2 focus-visible:outline-none"
                aria-label={`Salin nomor resi ${awb}`}
            >
                {copied ? <CheckIcon className="text-success size-3.5" aria-hidden="true" /> : <CopyIcon className="size-3.5" aria-hidden="true" />}
            </button>
            <span role="status" className={cn('text-label-sm text-success', !copied && 'sr-only')}>
                {copied ? 'Resi disalin' : ''}
            </span>
        </span>
    );
}
