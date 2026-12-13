import { formatRelativeTime } from '@/lib/format';
import { cn } from '@/lib/utils';
import { type AppNotification } from '@/types/notification';
import { Link } from '@inertiajs/react';
import {
    BellIcon,
    BugIcon,
    CalendarDotsIcon,
    CalendarXIcon,
    ChatTextIcon,
    HandshakeIcon,
    HourglassMediumIcon,
    type Icon,
    LinkBreakIcon,
    MagnifyingGlassIcon,
    PackageIcon,
    PencilSimpleLineIcon,
    ReceiptIcon,
    SealCheckIcon,
    TimerIcon,
    TrayIcon,
    TruckIcon,
    UserGearIcon,
    VideoCameraIcon,
    WarningCircleIcon,
} from '@phosphor-icons/react';

/** Warna mengikuti sifat kejadian: masalah, perlu perhatian, selesai, atau informasi. */
type Tone = 'info' | 'success' | 'warning' | 'critical' | 'neutral';

/** Ikon dan warna per kode katalog notifikasi. */
const META: Record<string, { icon: Icon; tone: Tone }> = {
    'N-01': { icon: ReceiptIcon, tone: 'neutral' },
    'N-02': { icon: SealCheckIcon, tone: 'success' },
    'N-03': { icon: ChatTextIcon, tone: 'warning' },
    'N-04': { icon: PackageIcon, tone: 'success' },
    'N-05': { icon: VideoCameraIcon, tone: 'info' },
    'N-06': { icon: CalendarDotsIcon, tone: 'warning' },
    'N-07': { icon: CalendarXIcon, tone: 'critical' },
    'N-08': { icon: TimerIcon, tone: 'warning' },
    'N-09': { icon: PackageIcon, tone: 'critical' },
    'N-10': { icon: HandshakeIcon, tone: 'info' },
    'N-11': { icon: TruckIcon, tone: 'info' },
    'N-12': { icon: PencilSimpleLineIcon, tone: 'critical' },
    'N-13': { icon: UserGearIcon, tone: 'neutral' },
    'N-14': { icon: MagnifyingGlassIcon, tone: 'warning' },
    'N-15': { icon: LinkBreakIcon, tone: 'warning' },
    'N-16': { icon: BugIcon, tone: 'critical' },
    'N-17': { icon: TrayIcon, tone: 'critical' },
    'N-18': { icon: HourglassMediumIcon, tone: 'warning' },
    'N-19': { icon: WarningCircleIcon, tone: 'critical' },
};

const TONES: Record<Tone, string> = {
    info: 'bg-primary-soft text-on-primary-soft',
    success: 'bg-success-container text-on-success-container',
    warning: 'bg-warning-container text-on-warning-container',
    critical: 'bg-error-container text-on-error-container',
    neutral: 'bg-surface-container text-on-surface-variant',
};

/** Satu baris notifikasi; klik membuka halaman terkait sekaligus menandai dibaca. */
export default function NotificationItem({
    notification,
    compact = false,
    action,
}: {
    notification: AppNotification;
    compact?: boolean;
    action?: React.ReactNode;
}) {
    const meta = META[notification.code] ?? { icon: BellIcon, tone: 'info' as Tone };
    const Icon = meta.icon;
    const unread = notification.read_at === null;

    return (
        <div
            className={cn(
                'group relative flex gap-3 rounded-xl px-3 py-3 transition-colors',
                unread ? 'bg-primary-soft/35' : 'hover:bg-surface-container-low',
            )}
        >
            <span className={cn('flex size-9 shrink-0 items-center justify-center rounded-full', TONES[meta.tone])} aria-hidden="true">
                <Icon className="size-4" />
            </span>
            <div className="min-w-0 flex-1">
                <Link
                    href={notification.href}
                    className="focus-visible:after:ring-primary block after:absolute after:inset-0 after:rounded-xl focus-visible:outline-none focus-visible:after:ring-2"
                >
                    <span className={cn('text-title-sm text-on-surface block', compact && 'truncate')}>
                        {notification.title}
                        {unread && <span className="sr-only"> (belum dibaca)</span>}
                    </span>
                    <span className={cn('text-body-sm text-on-surface-variant mt-0.5 block', compact ? 'line-clamp-2' : 'whitespace-pre-line')}>
                        {notification.body}
                    </span>
                </Link>
                <span className="text-label-sm text-outline mt-1 block">{formatRelativeTime(notification.created_at)}</span>
            </div>
            <div className="relative z-10 flex shrink-0 flex-col items-end gap-2">
                {unread && <span className="bg-primary mt-1.5 size-2 rounded-full" aria-hidden="true" />}
                {action}
            </div>
        </div>
    );
}
