import { formatNumber } from '@/lib/format';
import { cn } from '@/lib/utils';

export interface Segment {
    key: string;
    label: string;
    value: number;
    color: string;
    /** Warna teks persentase di dalam blok (lihat CHART_TEXT). */
    textColor: string;
}

interface SegmentedBarProps {
    segments: Segment[];
    /** Satuan untuk teks, mis. "pengajuan". */
    unit: string;
    activeKey?: string;
    onSelect?: (key: string) => void;
}

/**
 * Satu keseluruhan yang dibagi menjadi bagian (tinggi 28px). Persentase dicetak di dalam
 * blok bila muat; legenda di bawah memuat nama dan jumlah, dan dapat dipakai menyaring.
 */
export default function SegmentedBar({ segments, unit, activeKey, onSelect }: SegmentedBarProps) {
    const total = segments.reduce((sum, s) => sum + s.value, 0);
    const visible = segments.filter((s) => s.value > 0);
    const summary = visible.map((s) => `${s.label} ${formatNumber(s.value)}`).join(', ');

    return (
        <div>
            <div className="flex h-7 gap-0.5" role="img" aria-label={`${formatNumber(total)} ${unit}: ${summary}`}>
                {visible.map((s) => {
                    const share = (s.value / total) * 100;
                    return (
                        <div
                            key={s.key}
                            title={`${s.label}: ${formatNumber(s.value)} ${unit} (${Math.round(share)}%)`}
                            className={cn(
                                'text-label-md flex items-center overflow-hidden rounded-[4px] px-2 font-semibold',
                                activeKey && activeKey !== s.key && 'opacity-40',
                            )}
                            style={{ width: `${share}%`, backgroundColor: s.color, color: s.textColor }}
                        >
                            {share >= 12 && <span className="tabular">{Math.round(share)}%</span>}
                        </div>
                    );
                })}
            </div>

            <ul className="mt-4 grid grid-cols-2 gap-1">
                {segments.map((s) => {
                    const content = (
                        <>
                            <span className="mt-1 size-2.5 shrink-0 rounded-[3px]" style={{ backgroundColor: s.color }} aria-hidden="true" />
                            <span className="min-w-0">
                                <span className="text-body-sm text-on-surface-variant block">{s.label}</span>
                                <span className="text-title-sm text-on-surface tabular block">{formatNumber(s.value)}</span>
                            </span>
                        </>
                    );
                    const itemClass = 'flex w-full items-start gap-2 rounded-md px-2 py-1.5 text-left';
                    return (
                        <li key={s.key}>
                            {onSelect ? (
                                <button
                                    type="button"
                                    aria-pressed={activeKey === s.key}
                                    onClick={() => onSelect(activeKey === s.key ? '' : s.key)}
                                    className={cn(
                                        itemClass,
                                        'hover:bg-surface-container-low focus-visible:ring-ring transition-colors focus-visible:ring-2 focus-visible:outline-none',
                                        activeKey === s.key && 'bg-primary-soft hover:bg-primary-soft',
                                    )}
                                >
                                    {content}
                                </button>
                            ) : (
                                <div className={itemClass}>{content}</div>
                            )}
                        </li>
                    );
                })}
            </ul>
        </div>
    );
}
