/**
 * Format tampilan sesuai SRS §6.3: tanggal "08 Des 2026", uang "Rp1.250.000", waktu WIB.
 */
const TIME_ZONE = 'Asia/Jakarta';

const dateFormatter = new Intl.DateTimeFormat('id-ID', {
    day: '2-digit',
    month: 'short',
    year: 'numeric',
    timeZone: TIME_ZONE,
});

const timeFormatter = new Intl.DateTimeFormat('id-ID', {
    hour: '2-digit',
    minute: '2-digit',
    hour12: false,
    timeZone: TIME_ZONE,
});

const currencyFormatter = new Intl.NumberFormat('id-ID', {
    maximumFractionDigits: 0,
});

/** "08 Des 2026" */
export function formatDate(value: string | Date | null | undefined): string {
    if (!value) return '—';
    return dateFormatter.format(new Date(value)).replace(/\./g, '');
}

/** "08 Des 2026, 14.30 WIB" */
export function formatDateTime(value: string | Date | null | undefined): string {
    if (!value) return '—';
    const date = new Date(value);
    return `${formatDate(date)}, ${timeFormatter.format(date)} WIB`;
}

/** "Rp1.250.000" */
export function formatRupiah(value: number | string | null | undefined): string {
    if (value === null || value === undefined || value === '') return '—';
    return `Rp${currencyFormatter.format(Number(value))}`;
}
