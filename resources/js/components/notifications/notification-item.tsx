import { formatRelativeTime } from '@/lib/format';
import { cn } from '@/lib/utils';
import { type AppNotification } from '@/types/notification';
import { Link } from '@inertiajs/react';
import {
    BadgeCheck,
    Bell,
    CalendarClock,
    CalendarX2,
    FilePenLine,
    Handshake,
    Link2Off,
    MessageSquareText,
    PackageCheck,
    PackageSearch,
    PackageX,
    Receipt,
    Timer,
    Truck,
    UserRoundPen,
    Video,
    type LucideIcon,
} from 'lucide-react';

type Tone = 'primary' | 'emerald' | 'amber' | 'rose' | 'violet' | 'sky';

/** Ikon dan warna per kode katalog notifikasi. */
const META: Record<string, { icon: LucideIcon; tone: Tone }> = {
    'N-01': { icon: Receipt, tone: 'violet' },
    'N-02': { icon: BadgeCheck, tone: 'emerald' },
    'N-03': { icon: MessageSquareText, tone: 'amber' },
    'N-04': { icon: PackageCheck, tone: 'emerald' },
    'N-05': { icon: Video, tone: 'sky' },
    'N-06': { icon: CalendarClock, tone: 'amber' },
    'N-07': { icon: CalendarX2, tone: 'rose' },
    'N-08': { icon: Timer, tone: 'amber' },
    'N-09': { icon: PackageX, tone: 'rose' },
    'N-10': { icon: Handshake, tone: 'primary' },
    'N-11': { icon: Truck, tone: 'sky' },
    'N-12': { icon: FilePenLine, tone: 'rose' },
    'N-13': { icon: UserRoundPen, tone: 'violet' },
    'N-14': { icon: PackageSearch, tone: 'amber' },
    'N-15': { icon: Link2Off, tone: 'amber' },
};

const TONES: Record<Tone, string> = {
    primary: 'bg-primary-soft text-on-primary-soft',
    emerald: 'bg-emerald-soft text-on-emerald-soft',
    amber: 'bg-amber-soft text-on-amber-soft',
    rose: 'bg-rose-soft text-on-rose-soft',
    violet: 'bg-violet-soft text-on-violet-soft',
    sky: 'bg-sky-soft text-on-sky-soft',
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
    const meta = META[notification.code] ?? { icon: Bell, tone: 'primary' as Tone };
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
                <Link href={notification.href} className="block after:absolute after:inset-0 after:rounded-xl focus-visible:outline-none">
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
