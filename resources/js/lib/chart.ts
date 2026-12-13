/**
 * Warna dan format grafik. Satu warna merek untuk data biasa; merah/kuning/hijau hanya
 * untuk kondisi (lihat docs/design-decisions.md). Teks grafik tetap memakai warna teks,
 * bukan warna data. Warna berupa variabel CSS (resources/css/app.css) sehingga
 * otomatis berganti di mode gelap.
 */
export const CHART_COLORS = {
    /** Seri utama: teal merek. */
    primary: 'var(--color-chart-1)',
    /** Tingkat teal yang lebih dekat ke latar untuk pasangan "belum". */
    primaryLight: 'var(--color-chart-1-soft)',
    critical: 'var(--color-chart-critical)',
    warning: 'var(--color-chart-warning)',
    success: 'var(--color-chart-success)',
    /** Netral untuk data yang sengaja tidak menonjol (mis. dibatalkan, tanpa jatuh tempo). */
    muted: 'var(--color-chart-muted)',
    grid: 'var(--color-chart-grid)',
    axisText: 'var(--color-chart-axis)',
} as const;

/**
 * Warna teks di dalam blok berwarna. Nilainya variabel CSS yang ikut berganti di mode gelap:
 * "light" untuk blok berwarna terang (teks gelap), "dark" untuk blok berwarna gelap.
 */
export const CHART_TEXT = {
    onLight: 'var(--color-chart-on-light)',
    onDark: 'var(--color-chart-on-dark)',
} as const;

export type ChartTone = 'primary' | 'critical' | 'warning' | 'success' | 'neutral' | 'muted';

export const TONE_COLORS: Record<ChartTone, string> = {
    primary: CHART_COLORS.primary,
    neutral: CHART_COLORS.primary,
    critical: CHART_COLORS.critical,
    warning: CHART_COLORS.warning,
    success: CHART_COLORS.success,
    muted: CHART_COLORS.muted,
};

const compactFormatter = new Intl.NumberFormat('id-ID', { maximumFractionDigits: 1 });

/** "Rp12,5 jt", "Rp1,2 M", "Rp500 rb" untuk sumbu dan label grafik. */
export function formatRupiahCompact(value: number): string {
    const abs = Math.abs(value);
    if (abs >= 1e9) return `Rp${compactFormatter.format(value / 1e9)} M`;
    if (abs >= 1e6) return `Rp${compactFormatter.format(value / 1e6)} jt`;
    if (abs >= 1e3) return `Rp${compactFormatter.format(value / 1e3)} rb`;
    return `Rp${compactFormatter.format(value)}`;
}
