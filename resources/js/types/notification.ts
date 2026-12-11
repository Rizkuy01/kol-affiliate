/** Notifikasi milik pengguna (FR-NTF). `code` adalah kode katalog SRS, mis. "N-01". */
export interface AppNotification {
    id: string;
    code: string;
    title: string;
    body: string;
    /** Membuka notifikasi: menandai dibaca lalu menuju halaman terkait. */
    href: string;
    has_link: boolean;
    read_at: string | null;
    created_at: string | null;
}

export type NotificationArea = 'internal' | 'portal';
