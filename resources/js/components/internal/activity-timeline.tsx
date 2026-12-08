import { formatDateTime } from '@/lib/format';
import { cn } from '@/lib/utils';
import { type ActivityEntry } from '@/types';
import {
    ArrowRight,
    FileDown,
    FileUp,
    History,
    KeyRound,
    LockKeyhole,
    LogIn,
    LogOut,
    PencilLine,
    Plus,
    Send,
    ShieldAlert,
    Trash2,
    UserCheck,
} from 'lucide-react';

interface ActivityTimelineProps {
    activities: ActivityEntry[];
    emptyText?: string;
}

const ICONS = {
    created: Plus,
    updated: PencilLine,
    deleted: Trash2,
    login: LogIn,
    logout: LogOut,
    login_failed: ShieldAlert,
    password_changed: KeyRound,
    password_reset: KeyRound,
    invitation_sent: Send,
    portal_activated: UserCheck,
    document_uploaded: FileUp,
    document_downloaded: FileDown,
} as const;

/**
 * Riwayat aktivitas sebuah entitas (FR-LOG-04), terbaru di atas.
 * Hanya baca: tidak ada tindakan ubah/hapus log (FR-LOG-05).
 */
export default function ActivityTimeline({ activities, emptyText = 'Belum ada riwayat aktivitas.' }: ActivityTimelineProps) {
    if (activities.length === 0) {
        return (
            <div className="text-on-surface-variant flex flex-col items-center gap-2 py-10 text-center">
                <History className="size-6" aria-hidden="true" />
                <p className="text-body-md">{emptyText}</p>
            </div>
        );
    }

    return (
        <ol className="flex flex-col">
            {activities.map((activity, index) => {
                const Icon = ICONS[activity.event as keyof typeof ICONS] ?? History;
                const isWarning = activity.event === 'login_failed' || activity.event === 'deleted';
                const isLast = index === activities.length - 1;

                return (
                    <li key={activity.id} className="relative flex gap-3 pb-5 last:pb-0">
                        {!isLast && <span className="bg-outline-variant absolute top-8 bottom-0 left-[15px] w-px" aria-hidden="true" />}
                        <span
                            className={cn(
                                'flex size-8 shrink-0 items-center justify-center rounded-full',
                                isWarning ? 'bg-error-container text-on-error-container' : 'bg-surface-container text-on-surface-variant',
                            )}
                        >
                            <Icon className="size-4" aria-hidden="true" />
                        </span>

                        <div className="min-w-0 flex-1 pt-1">
                            <p className="text-body-md text-on-surface">
                                <span className="font-semibold">{activity.description}</span>
                            </p>
                            <p className="text-body-sm text-on-surface-variant">
                                {activity.causer ?? 'Sistem'} · <time dateTime={activity.created_at}>{formatDateTime(activity.created_at)}</time>
                                {activity.context?.ip && <> · IP {activity.context.ip}</>}
                            </p>

                            {activity.context?.email && (
                                <p className="text-body-sm text-on-surface-variant mt-1">
                                    {activity.event === 'login_failed' ? 'Email yang dicoba: ' : 'Email: '}
                                    <span className="font-mono">{activity.context.email}</span>
                                </p>
                            )}

                            {(activity.changes.length > 0 || activity.sensitive.length > 0) && (
                                <dl className="bg-surface-container-low text-body-sm mt-2 flex flex-col gap-1.5 rounded px-3 py-2">
                                    {activity.changes.map((change) => (
                                        <div key={change.field} className="grid gap-x-3 sm:grid-cols-[140px_1fr]">
                                            <dt className="text-on-surface-variant">{change.field}</dt>
                                            <dd className="text-on-surface flex min-w-0 flex-wrap items-center gap-1.5 break-words">
                                                {activity.event === 'updated' && (
                                                    <>
                                                        <span className="text-on-surface-variant line-through">{change.old ?? '—'}</span>
                                                        <ArrowRight className="text-on-surface-variant size-3.5 shrink-0" aria-label="menjadi" />
                                                    </>
                                                )}
                                                <span>{change.new ?? '—'}</span>
                                            </dd>
                                        </div>
                                    ))}
                                    {activity.sensitive.map((group) => (
                                        <div key={group} className="text-on-surface-variant flex items-center gap-1.5">
                                            <LockKeyhole className="size-3.5 shrink-0" aria-hidden="true" />
                                            <span>{group} diubah (nilai tidak dicatat)</span>
                                        </div>
                                    ))}
                                </dl>
                            )}
                        </div>
                    </li>
                );
            })}
        </ol>
    );
}
