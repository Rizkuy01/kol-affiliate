import { type SharedData } from '@/types';
import { usePage } from '@inertiajs/react';

/**
 * Cek permission user yang login. Hanya untuk menyembunyikan elemen UI;
 * otorisasi sebenarnya selalu diperiksa di server (NFR-01).
 */
export function useCan() {
    const permissions = usePage<SharedData>().props.auth.user?.permissions ?? [];

    return (permission: string) => permissions.includes(permission);
}
