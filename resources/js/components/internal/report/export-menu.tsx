import { Button } from '@/components/ui/button';
import { DropdownMenu, DropdownMenuContent, DropdownMenuItem, DropdownMenuTrigger } from '@/components/ui/dropdown-menu';
import { useCan } from '@/hooks/use-can';
import { usePage } from '@inertiajs/react';
import { CaretDownIcon, DownloadSimpleIcon, FileTextIcon, FileXlsIcon } from '@phosphor-icons/react';

/** Parameter filter dari URL halaman saat ini, tanpa paginasi. */
function currentQuery(url: string): Record<string, string> {
    const search = new URLSearchParams(url.split('?')[1] ?? '');
    search.delete('page');
    search.delete('per_page');

    return Object.fromEntries(search.entries());
}

/**
 * Tombol export XLSX/CSV (FR-DAT-03). Unduhan memakai tautan biasa, bukan Inertia;
 * bila data melebihi batas, server kembali ke halaman ini dengan pesan error.
 * Tanpa `params`, filter diambil dari URL halaman (termasuk filter preset).
 * Tidak tampil bagi role tanpa hak `export.data`.
 */
export default function ExportMenu({ routeName, params }: { routeName: string; params?: Record<string, string> }) {
    const { url } = usePage();
    const can = useCan();
    const query = Object.fromEntries(Object.entries(params ?? currentQuery(url)).filter(([, v]) => v !== ''));
    const href = (format: 'xlsx' | 'csv') => route(routeName, { ...query, format });

    if (!can('export.data')) {
        return null;
    }

    return (
        <DropdownMenu>
            <DropdownMenuTrigger asChild>
                <Button variant="outline">
                    <DownloadSimpleIcon />
                    Export
                    <CaretDownIcon className="text-on-surface-variant" />
                </Button>
            </DropdownMenuTrigger>
            <DropdownMenuContent align="end" className="w-60">
                <DropdownMenuItem asChild className="cursor-pointer">
                    <a href={href('xlsx')} download>
                        <FileXlsIcon />
                        <span className="flex flex-col">
                            <span>Excel (.xlsx)</span>
                            <span className="text-body-sm text-on-surface-variant">Siap diolah di spreadsheet</span>
                        </span>
                    </a>
                </DropdownMenuItem>
                <DropdownMenuItem asChild className="cursor-pointer">
                    <a href={href('csv')} download>
                        <FileTextIcon />
                        <span className="flex flex-col">
                            <span>CSV (.csv)</span>
                            <span className="text-body-sm text-on-surface-variant">Untuk impor ke sistem lain</span>
                        </span>
                    </a>
                </DropdownMenuItem>
                <p className="text-body-sm text-on-surface-variant border-outline-variant mt-1 border-t px-2 pt-2 pb-1">
                    Mengikuti filter aktif · maks. 10.000 baris
                </p>
            </DropdownMenuContent>
        </DropdownMenu>
    );
}
