/**
 * Warna dan format grafik. Satu warna merek untuk data biasa; merah/kuning/hijau hanya
 * untuk kondisi (lihat docs/design-decisions.md). Teks grafik tetap memakai warna teks,
 * bukan warna data.
 */
export const CHART_COLORS = {
    /** Seri utama: teal merek. */
    primary: '#00647c',
    /** Tingkat terang teal (lolos kontras 2:1 terhadap putih) untuk pasangan "belum". */
    primaryLight: '#7fbccc',
    critical: '#ba1a1a',
    warning: '#e0a030',
    success: '#2e9e55',
    /** Netral untuk data yang sengaja tidak menonjol (mis. dibatalkan, tanpa jatuh tempo). */
    muted: '#b8c2c8',
    grid: '#e3e8ec',
    axisText: '#566369',
    surface: '#ffffff',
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

/** Warna teks di dalam blok berwarna: putih untuk warna gelap, hampir hitam untuk warna terang. */
export function textOn(hex: string): string {
    const n = parseInt(hex.slice(1), 16);
    const [r, g, b] = [(n >> 16) & 255, (n >> 8) & 255, n & 255].map((c) => {
        const s = c / 255;
        return s <= 0.03928 ? s / 12.92 : ((s + 0.055) / 1.055) ** 2.4;
    });
    const luminance = 0.2126 * r + 0.7152 * g + 0.0722 * b;
    return luminance > 0.35 ? '#171c1e' : '#ffffff';
}
