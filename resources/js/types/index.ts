import { type Icon } from '@phosphor-icons/react';

export type RoleValue = 'superadmin' | 'admin' | 'finance' | 'management' | 'talent';

/** Data user yang login (App\Http\Resources\AuthUserResource). */
export interface AuthUser {
    ulid: string;
    name: string;
    email: string;
    role: RoleValue | null;
    role_label: string | null;
    permissions: string[];
}

export interface Auth {
    user: AuthUser | null;
}

export interface Flash {
    success?: string | null;
    error?: string | null;
    /** Hasil ubah status massal pengiriman. */
    bulkResult?: BulkResult | null;
}

export interface BulkResult {
    status: string;
    changed: string[];
    skipped: { reference_no: string; reason: string }[];
}

export interface SharedData {
    name: string;
    auth: Auth;
    flash: Flash;
    errors: Record<string, string>;
    /** Hanya untuk pemilik `system.jobs.view`; null bila tidak ada masalah. */
    systemAlert?: { errors: number; failedJobs: number } | null;
    /** Angka penanda menu per nama route, mis. termin lewat jatuh tempo. */
    navBadges?: Record<string, { count: number; label: string }>;
    [key: string]: unknown;
}

/** SharedData pada halaman yang dilindungi middleware `auth`. */
export interface AuthenticatedSharedData extends SharedData {
    auth: { user: AuthUser };
}

export interface BreadcrumbItem {
    title: string;
    href?: string;
}

export interface NavSubItem {
    title: string;
    routeName: string;
    /** Parameter route; juga dipakai untuk menandai submenu aktif. */
    params?: Record<string, string>;
    /** Permission yang dibutuhkan agar submenu tampil. */
    permission?: string;
}

export interface NavItem {
    title: string;
    /** Nama route Ziggy tujuan. Untuk menu ber-submenu, dipakai sebagai cadangan. */
    routeName: string;
    /** Submenu; jika ada, menu induk menjadi tombol buka/tutup. */
    children?: NavSubItem[];
    /** Nama route Ziggy untuk menandai menu aktif (mendukung wildcard, mis. "internal.pengaturan.*"). */
    active: string;
    icon: Icon;
    /** Permission yang dibutuhkan agar menu tampil; daftar berarti cukup salah satu. */
    permission?: string | string[];
}

export interface Option<T extends string = string> {
    value: T;
    label: string;
}

export interface PaginationLink {
    url: string | null;
    label: string;
    active: boolean;
}

export interface Paginated<T> {
    data: T[];
    current_page: number;
    last_page: number;
    per_page: number;
    total: number;
    from: number | null;
    to: number | null;
    links: PaginationLink[];
}

/** Satu entri activity log untuk tab Riwayat (App\Http\Resources\Internal\ActivityResource). */
export interface ActivityEntry {
    id: number;
    description: string;
    event: string | null;
    log: string | null;
    /** Null jika dilakukan sistem (seeder, scheduler) atau tamu (gagal login). */
    causer: string | null;
    created_at: string;
    changes: { field: string; old: string | null; new: string | null }[];
    /** Kelompok data terenkripsi yang berubah; nilainya tidak pernah dicatat. */
    sensitive: string[];
    context: { ip?: string; email?: string; file?: string } | null;
}
