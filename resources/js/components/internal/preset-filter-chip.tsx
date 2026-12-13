import { Link } from '@inertiajs/react';
import { FunnelSimpleIcon, XIcon } from '@phosphor-icons/react';

export interface PresetFilter {
    param: string;
    label: string;
}

/**
 * Penanda filter khusus yang dibuka dari dashboard (mis. "Produk belum dikirim").
 * Filter ini tidak punya kontrol sendiri di daftar, jadi ditampilkan sebagai chip yang bisa dilepas.
 */
export default function PresetFilterChip({ filter }: { filter: PresetFilter | null }) {
    if (!filter) return null;

    const url = new URL(window.location.href);
    url.searchParams.delete(filter.param);
    url.searchParams.delete('page');

    return (
        <div className="bg-primary-soft text-on-primary-soft text-label-lg inline-flex items-center gap-2 self-start rounded-full py-1 pr-1 pl-3">
            <FunnelSimpleIcon className="size-3.5" aria-hidden="true" />
            {filter.label}
            <Link
                href={url.pathname + url.search}
                preserveScroll
                className="hover:bg-primary/10 inline-flex size-7 items-center justify-center rounded-full"
                aria-label={`Hapus filter ${filter.label}`}
            >
                <XIcon className="size-4" />
            </Link>
        </div>
    );
}
