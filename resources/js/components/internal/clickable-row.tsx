import { cn } from '@/lib/utils';
import { router } from '@inertiajs/react';
import { type ComponentProps, type MouseEvent } from 'react';

/** Elemen di dalam baris yang punya aksinya sendiri; kliknya tidak membuka detail. */
const INTERACTIVE = 'a, button, input, select, textarea, label, summary, [role="button"], [role="menuitem"], [role="checkbox"], [data-row-ignore]';

type Props = ComponentProps<'tr'> & {
    /** Halaman detail yang dibuka saat baris diklik. */
    href: string;
};

/**
 * Baris tabel yang seluruhnya dapat diklik untuk membuka halaman detail.
 * Link di dalam baris (mis. nama) tetap ada untuk pengguna keyboard dan pembaca layar;
 * klik pada tombol/menu di baris, seleksi teks, dan klik dari dialog/menu portal diabaikan.
 * Ctrl/Cmd/Shift+klik dan klik tengah membuka detail di tab baru, seperti link biasa.
 */
export default function ClickableRow({ href, className, onClick, onAuxClick, children, ...props }: Props) {
    const shouldIgnore = (event: MouseEvent<HTMLTableRowElement>) => {
        const target = event.target as Element;

        return (
            event.defaultPrevented ||
            // Event dari portal (dropdown, dialog) ikut naik lewat pohon React walau bukan bagian baris.
            !event.currentTarget.contains(target) ||
            target.closest(INTERACTIVE) !== null ||
            (window.getSelection()?.toString() ?? '') !== ''
        );
    };

    const handleClick = (event: MouseEvent<HTMLTableRowElement>) => {
        onClick?.(event);
        if (event.button !== 0 || shouldIgnore(event)) {
            return;
        }

        if (event.ctrlKey || event.metaKey || event.shiftKey) {
            window.open(href, '_blank', 'noopener');
        } else {
            router.visit(href);
        }
    };

    const handleAuxClick = (event: MouseEvent<HTMLTableRowElement>) => {
        onAuxClick?.(event);
        if (event.button === 1 && !shouldIgnore(event)) {
            window.open(href, '_blank', 'noopener');
        }
    };

    return (
        <tr
            {...props}
            className={cn('hover:bg-surface-container-low/60 cursor-pointer transition-colors duration-150', className)}
            onClick={handleClick}
            onAuxClick={handleAuxClick}
        >
            {children}
        </tr>
    );
}
