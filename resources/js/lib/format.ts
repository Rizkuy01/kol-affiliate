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

/** Waktu relatif singkat: "Baru saja", "5 menit lalu", "3 jam lalu", "Kemarin", lalu tanggal. */
export function formatRelativeTime(value: string | Date | null | undefined, now: Date = new Date()): string {
    if (!value) return '—';
    const date = new Date(value);
    const minutes = Math.floor((now.getTime() - date.getTime()) / 60000);
    if (minutes < 1) return 'Baru saja';
    if (minutes < 60) return `${minutes} menit lalu`;
    const hours = Math.floor(minutes / 60);
    if (hours < 24 && date.getDate() === now.getDate()) return `${hours} jam lalu`;
    const yesterday = new Date(now);
    yesterday.setDate(now.getDate() - 1);
    if (date.toDateString() === yesterday.toDateString()) return `Kemarin, ${timeFormatter.format(date)}`;
    return formatDateTime(date);
}

/** "Rp1.250.000" */
export function formatRupiah(value: number | string | null | undefined): string {
    if (value === null || value === undefined || value === '') return '—';
    return `Rp${currencyFormatter.format(Number(value))}`;
}

/** "+6281234567890" → "0812-3456-7890" (nomor Indonesia); nomor lain ditampilkan apa adanya. */
export function formatPhone(value: string | null | undefined): string {
    if (!value) return '—';
    if (!value.startsWith('+62')) return value;
    const local = '0' + value.slice(3);
    return local.replace(/^(\d{4})(\d{4})(\d+)$/, '$1-$2-$3');
}

/** "182000" → "182.000" */
export function formatNumber(value: number | null | undefined): string {
    if (value === null || value === undefined) return '—';
    return currencyFormatter.format(value);
}

/** Ukuran file: "1,2 MB", "340 KB". */
export function formatFileSize(bytes: number): string {
    if (bytes >= 1024 * 1024) return `${(bytes / (1024 * 1024)).toLocaleString('id-ID', { maximumFractionDigits: 1 })} MB`;
    return `${Math.max(1, Math.round(bytes / 1024))} KB`;
}

/** Inisial untuk avatar: "Nadia Kusuma" → "NK". */
export function initials(name: string): string {
    return name
        .split(/\s+/)
        .filter(Boolean)
        .slice(0, 2)
        .map((part) => part[0]?.toUpperCase() ?? '')
        .join('');
}
