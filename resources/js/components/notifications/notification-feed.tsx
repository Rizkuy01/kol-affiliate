import NotificationItem from '@/components/notifications/notification-item';
import Pagination from '@/components/pagination';
import SegmentedTabs from '@/components/segmented-tabs';
import { Button } from '@/components/ui/button';
import { formatDate } from '@/lib/format';
import { type Paginated } from '@/types';
import { type AppNotification, type NotificationArea } from '@/types/notification';
import { router } from '@inertiajs/react';
import { BellSlashIcon, CheckIcon, ChecksIcon } from '@phosphor-icons/react';

export interface NotificationFeedProps {
    notifications: Paginated<AppNotification>;
    filters: { status: string };
    unreadCount: number;
}

/** "Hari ini", "Kemarin", atau tanggal; dipakai untuk mengelompokkan notifikasi. */
function dayLabel(value: string | null): string {
    if (!value) return 'Lainnya';
    const date = new Date(value);
    const today = new Date();
    const yesterday = new Date();
    yesterday.setDate(today.getDate() - 1);
    if (date.toDateString() === today.toDateString()) return 'Hari ini';
    if (date.toDateString() === yesterday.toDateString()) return 'Kemarin';
    return formatDate(date);
}

/** Daftar notifikasi lengkap (FR-NTF-03): filter belum dibaca, tandai satu atau semua. */
export default function NotificationFeed({ area, notifications, filters, unreadCount }: NotificationFeedProps & { area: NotificationArea }) {
    const setStatus = (status: string) =>
        router.get(route(`${area}.notifikasi.index`), status ? { status } : {}, { preserveState: true, preserveScroll: true, replace: true });

    const markRead = (id: string) => router.post(route(`${area}.notifikasi.dibaca`, id), {}, { preserveScroll: true });
    const markAll = () => router.post(route(`${area}.notifikasi.dibaca-semua`), {}, { preserveScroll: true });

    const groups = notifications.data.reduce<{ label: string; items: AppNotification[] }[]>((acc, item) => {
        const label = dayLabel(item.created_at);
        const last = acc[acc.length - 1];
        if (last && last.label === label) last.items.push(item);
        else acc.push({ label, items: [item] });
        return acc;
    }, []);

    return (
        <section className="panel overflow-hidden">
            <div className="border-outline-variant flex flex-wrap items-center justify-between gap-3 border-b p-4 md:px-5">
                <SegmentedTabs
                    label="Saring notifikasi"
                    value={filters.status}
                    onChange={setStatus}
                    options={[
                        { value: '', label: 'Semua' },
                        { value: 'belum', label: `Belum dibaca${unreadCount ? ` (${unreadCount})` : ''}` },
                    ]}
                />
                {unreadCount > 0 && (
                    <Button variant="outline" size="sm" onClick={markAll}>
                        <ChecksIcon />
                        Tandai semua dibaca
                    </Button>
                )}
            </div>

            {notifications.data.length === 0 ? (
                <div className="flex flex-col items-center px-6 py-14 text-center">
                    <span
                        className="bg-surface-container text-on-surface-variant flex size-12 items-center justify-center rounded-full"
                        aria-hidden="true"
                    >
                        <BellSlashIcon className="size-5" />
                    </span>
                    <p className="text-title-md text-on-surface mt-3">{filters.status ? 'Semua notifikasi sudah dibaca' : 'Belum ada notifikasi'}</p>
                    <p className="text-body-md text-on-surface-variant mt-1">
                        {filters.status ? 'Tidak ada notifikasi yang menunggu.' : 'Pemberitahuan baru akan muncul di sini dan di ikon lonceng.'}
                    </p>
                </div>
            ) : (
                <div className="flex flex-col gap-4 p-2 md:p-3">
                    {groups.map((group) => (
                        <div key={group.label}>
                            <h2 className="text-label-md text-on-surface-variant px-3 pt-2 pb-1.5">{group.label}</h2>
                            <ul className="flex flex-col gap-1">
                                {group.items.map((item) => (
                                    <li key={item.id}>
                                        <NotificationItem
                                            notification={item}
                                            action={
                                                item.read_at === null ? (
                                                    <Button
                                                        variant="ghost"
                                                        size="icon"
                                                        className="text-on-surface-variant size-8"
                                                        onClick={() => markRead(item.id)}
                                                        aria-label={`Tandai "${item.title}" sudah dibaca`}
                                                        title="Tandai sudah dibaca"
                                                    >
                                                        <CheckIcon />
                                                    </Button>
                                                ) : undefined
                                            }
                                        />
                                    </li>
                                ))}
                            </ul>
                        </div>
                    ))}
                </div>
            )}

            <div className="border-outline-variant border-t px-5 py-3.5">
                <Pagination meta={notifications} />
            </div>
        </section>
    );
}
