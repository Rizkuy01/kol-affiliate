import { router } from '@inertiajs/react';
import { useEffect, useRef, useState } from 'react';

/** Jeda setelah berhenti mengetik sebelum pencarian dikirim ke server. */
const SEARCH_DELAY_MS = 350;

/**
 * State filter tabel daftar. Pencarian dan filter selalu dijalankan di server
 * terhadap seluruh data (bukan hanya baris yang tampil), lalu kembali ke
 * halaman 1. Pilihan jumlah baris per halaman (`per_page`) dipertahankan.
 */
export function useListFilters<F extends { [K in keyof F]: string }>(url: string, initial: F) {
    const [form, setForm] = useState<F>(initial);
    const timer = useRef<number | undefined>(undefined);

    useEffect(() => () => window.clearTimeout(timer.current), []);

    const visit = (next: F) => {
        window.clearTimeout(timer.current);

        const query: Record<string, string> = Object.fromEntries(Object.entries<string>(next).filter(([, value]) => value !== ''));
        const perPage = new URLSearchParams(window.location.search).get('per_page');
        if (perPage) query.per_page = perPage;

        router.get(url, query, { preserveState: true, preserveScroll: true, replace: true });
    };

    /** Ubah filter pilihan (dropdown/tab) dan langsung terapkan. */
    const setFilter = (key: keyof F, value: string) => {
        const next = { ...form, [key]: value };
        setForm(next);
        visit(next);
    };

    /** Ubah beberapa filter sekaligus (mis. mengosongkan rentang tanggal) dan langsung terapkan. */
    const setFilters = (values: Partial<F>) => {
        const next = { ...form, ...values };
        setForm(next);
        visit(next);
    };

    /** Ubah kata kunci; dikirim otomatis setelah pengguna berhenti mengetik. */
    const setSearch = (key: keyof F, value: string) => {
        const next = { ...form, [key]: value };
        setForm(next);
        window.clearTimeout(timer.current);
        timer.current = window.setTimeout(() => visit(next), SEARCH_DELAY_MS);
    };

    /** Terapkan segera (mis. saat menekan Enter). */
    const apply = () => visit(form);

    return { form, setFilter, setFilters, setSearch, apply };
}
