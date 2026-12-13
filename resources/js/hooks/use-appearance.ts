import { useCallback, useEffect, useState } from 'react';

/** Pilihan tema pengguna. "system" mengikuti pengaturan perangkat. */
export type Appearance = 'light' | 'dark' | 'system';

const STORAGE_KEY = 'appearance';
const EVENT = 'appearance-change';

const darkQuery = () => window.matchMedia('(prefers-color-scheme: dark)');

function stored(): Appearance {
    if (typeof window === 'undefined') return 'system';
    const value = window.localStorage.getItem(STORAGE_KEY);
    return value === 'light' || value === 'dark' ? value : 'system';
}

/** Pasang/lepas kelas `.dark` di <html>; token warna di app.css mengikuti kelas ini. */
function apply(appearance: Appearance): void {
    const dark = appearance === 'dark' || (appearance === 'system' && darkQuery().matches);
    document.documentElement.classList.toggle('dark', dark);
}

/**
 * Dipanggil sekali saat aplikasi dimulai. Skrip di app.blade.php sudah memasang kelas
 * sebelum halaman tampil (tanpa kedipan); di sini hanya mendengarkan perubahan tema perangkat.
 */
export function initializeAppearance(): void {
    apply(stored());
    darkQuery().addEventListener('change', () => {
        if (stored() === 'system') apply('system');
    });
}

/** Tema yang dipilih pengguna, disimpan di perangkat ini (localStorage). */
export function useAppearance() {
    const [appearance, setAppearance] = useState<Appearance>(stored);

    useEffect(() => {
        const sync = () => setAppearance(stored());
        window.addEventListener(EVENT, sync);
        return () => window.removeEventListener(EVENT, sync);
    }, []);

    const update = useCallback((value: Appearance) => {
        if (value === 'system') window.localStorage.removeItem(STORAGE_KEY);
        else window.localStorage.setItem(STORAGE_KEY, value);
        apply(value);
        window.dispatchEvent(new Event(EVENT));
    }, []);

    return { appearance, update } as const;
}
