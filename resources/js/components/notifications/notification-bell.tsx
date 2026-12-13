import NotificationItem from '@/components/notifications/notification-item';
import { Button } from '@/components/ui/button';
import { DropdownMenu, DropdownMenuContent, DropdownMenuTrigger } from '@/components/ui/dropdown-menu';
import { cn } from '@/lib/utils';
import { type SharedData } from '@/types';
import { type AppNotification, type NotificationArea } from '@/types/notification';
import { Link, router, usePage } from '@inertiajs/react';
import { BellIcon, ChecksIcon, CircleNotchIcon } from '@phosphor-icons/react';
import { useCallback, useEffect, useState } from 'react';

/** FR-NTF-02: polling 60 detik, hanya saat tab browser aktif. */
const POLL_MS = 60_000;

interface Summary {
    unread: number;
    items: AppNotification[];
}

/** Lonceng notifikasi di header: jumlah belum dibaca dan daftar terbaru. */
export default function NotificationBell({ area, className }: { area: NotificationArea; className?: string }) {
    const shared = usePage<SharedData & { unreadNotifications: number | null }>().props.unreadNotifications;
    const [unread, setUnread] = useState(shared ?? 0);
    const [items, setItems] = useState<AppNotification[] | null>(null);
    const [open, setOpen] = useState(false);
    const [loading, setLoading] = useState(false);

    // Setiap navigasi Inertia membawa jumlah terbaru.
    useEffect(() => {
        if (typeof shared === 'number') setUnread(shared);
    }, [shared]);

    const refresh = useCallback(async () => {
        try {
            const response = await fetch(route(`${area}.notifikasi.ringkas`), {
                headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                credentials: 'same-origin',
            });
            if (!response.ok) return;
            const data: Summary = await response.json();
            setUnread(data.unread);
            setItems(data.items);
        } catch {
            // Jaringan terputus: coba lagi pada interval berikutnya.
        }
    }, [area]);

    useEffect(() => {
        const tick = () => {
            if (document.visibilityState === 'visible') void refresh();
        };
        const timer = window.setInterval(tick, POLL_MS);
        document.addEventListener('visibilitychange', tick);
        return () => {
            window.clearInterval(timer);
            document.removeEventListener('visibilitychange', tick);
        };
    }, [refresh]);

    const onOpenChange = (value: boolean) => {
        setOpen(value);
        if (value) {
            setLoading(items === null);
            void refresh().finally(() => setLoading(false));
        }
    };

    const markAll = () => {
        router.post(route(`${area}.notifikasi.dibaca-semua`), {}, { preserveScroll: true, onSuccess: () => void refresh() });
    };

    const label = unread > 0 ? `Notifikasi, ${unread} belum dibaca` : 'Notifikasi';

    return (
        <DropdownMenu open={open} onOpenChange={onOpenChange}>
            <DropdownMenuTrigger asChild>
                <Button variant="ghost" size="icon" className={cn('text-on-surface-variant relative', className)} aria-label={label}>
                    <BellIcon className="size-5" />
                    {unread > 0 && (
                        <span className="bg-error ring-surface text-on-error absolute top-0.5 right-0.5 flex h-[18px] min-w-[18px] items-center justify-center rounded-full px-1 text-[10px] leading-none font-semibold tabular-nums ring-2">
                            {unread > 99 ? '99+' : unread}
                        </span>
                    )}
                </Button>
            </DropdownMenuTrigger>
            <DropdownMenuContent align="end" sideOffset={8} className="w-[min(24rem,calc(100vw-1.5rem))] p-0">
                <div className="border-outline-variant flex items-center justify-between gap-2 border-b px-4 py-3">
                    <p className="text-title-sm text-on-surface flex items-center gap-2">
                        Notifikasi
                        {unread > 0 && (
                            <span className="bg-primary-soft text-on-primary-soft text-label-sm rounded-full px-2 py-0.5">{unread} baru</span>
                        )}
                    </p>
                    {unread > 0 && (
                        <Button variant="ghost" size="sm" className="text-primary h-8 px-2" onClick={markAll}>
                            <ChecksIcon />
                            Tandai semua dibaca
                        </Button>
                    )}
                </div>
                <div className="max-h-[min(28rem,70vh)] overflow-y-auto p-1.5">
                    {loading ? (
                        <div className="text-on-surface-variant flex justify-center py-8">
                            <CircleNotchIcon className="size-5 animate-spin" aria-label="Memuat notifikasi" />
                        </div>
                    ) : items && items.length > 0 ? (
                        <ul className="flex flex-col gap-1">
                            {items.map((item) => (
                                <li key={item.id} onClick={() => setOpen(false)}>
                                    <NotificationItem notification={item} compact />
                                </li>
                            ))}
                        </ul>
                    ) : (
                        <p className="text-body-md text-on-surface-variant px-4 py-8 text-center">Belum ada notifikasi.</p>
                    )}
                </div>
                <div className="border-outline-variant border-t p-1.5">
                    <Link
                        href={route(`${area}.notifikasi.index`)}
                        onClick={() => setOpen(false)}
                        className="text-primary text-label-lg hover:bg-surface-container-low block rounded-lg px-3 py-2.5 text-center"
                    >
                        Lihat semua notifikasi
                    </Link>
                </div>
            </DropdownMenuContent>
        </DropdownMenu>
    );
}
