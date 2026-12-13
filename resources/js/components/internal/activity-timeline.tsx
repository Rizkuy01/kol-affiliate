import { formatDateTime } from '@/lib/format';
import { cn } from '@/lib/utils';
import { type ActivityEntry } from '@/types';
import {
    ArrowRightIcon,
    CaretRightIcon,
    ClockCounterClockwiseIcon,
    FileArrowDownIcon,
    FileArrowUpIcon,
    FileXIcon,
    KeyIcon,
    LockKeyIcon,
    PaperPlaneTiltIcon,
    PencilSimpleLineIcon,
    PlusIcon,
    ShieldWarningIcon,
    SignInIcon,
    SignOutIcon,
    TrashIcon,
    UserCheckIcon,
} from '@phosphor-icons/react';

interface ActivityTimelineProps {
    activities: ActivityEntry[];
    emptyText?: string;
}

const ICONS = {
    created: PlusIcon,
    updated: PencilSimpleLineIcon,
    deleted: TrashIcon,
    login: SignInIcon,
    logout: SignOutIcon,
    login_failed: ShieldWarningIcon,
    password_changed: KeyIcon,
    password_reset: KeyIcon,
    invitation_sent: PaperPlaneTiltIcon,
    portal_activated: UserCheckIcon,
    document_uploaded: FileArrowUpIcon,
    document_downloaded: FileArrowDownIcon,
    document_deleted: FileXIcon,
} as const;

const TONES: Record<string, string> = {
    created: 'bg-success-container text-on-success-container',
    updated: 'bg-primary-soft text-on-primary-soft',
    deleted: 'bg-error-container text-on-error-container',
    login_failed: 'bg-error-container text-on-error-container',
    login: 'bg-primary-soft text-on-primary-soft',
    invitation_sent: 'bg-surface-container text-on-surface-variant',
    portal_activated: 'bg-surface-container text-on-surface-variant',
    password_changed: 'bg-warning-container text-on-warning-container',
    password_reset: 'bg-warning-container text-on-warning-container',
};

/**
 * Riwayat aktivitas sebuah entitas (FR-LOG-04), terbaru di atas.
 * Hanya baca: tidak ada tindakan ubah/hapus log (FR-LOG-05).
 */
export default function ActivityTimeline({ activities, emptyText = 'Belum ada riwayat aktivitas.' }: ActivityTimelineProps) {
    if (activities.length === 0) {
        return (
            <div className="text-on-surface-variant flex flex-col items-center gap-2 py-10 text-center">
                <ClockCounterClockwiseIcon className="size-6" aria-hidden="true" />
                <p className="text-body-md">{emptyText}</p>
            </div>
        );
    }

    return (
        <ol className="flex flex-col">
            {activities.map((activity, index) => {
                const Icon = ICONS[activity.event as keyof typeof ICONS] ?? ClockCounterClockwiseIcon;
                const isLast = index === activities.length - 1;
                const hasDetails = activity.changes.length > 0 || activity.sensitive.length > 0;

                return (
                    <li key={activity.id} className="relative flex gap-3 pb-6 last:pb-0">
                        {!isLast && <span className="bg-outline-variant absolute top-9 bottom-1 left-[15px] w-px" aria-hidden="true" />}
                        <span
                            className={cn(
                                'flex size-8 shrink-0 items-center justify-center rounded-full',
                                TONES[activity.event ?? ''] ?? 'bg-surface-container text-on-surface-variant',
                            )}
                        >
                            <Icon className="size-4" aria-hidden="true" />
                        </span>

                        <div className="min-w-0 flex-1 pt-0.5">
                            <p className="text-label-lg text-on-surface">{activity.description}</p>
                            <p className="text-body-sm text-on-surface-variant mt-0.5">
                                {activity.causer ?? 'Sistem'} · <time dateTime={activity.created_at}>{formatDateTime(activity.created_at)}</time>
                                {activity.context?.ip && <> · IP {activity.context.ip}</>}
                            </p>

                            {activity.context?.email && (
                                <p className="text-body-sm text-on-surface-variant mt-1">
                                    {activity.event === 'login_failed' ? 'Email yang dicoba: ' : 'Email: '}
                                    <span className="font-mono">{activity.context.email}</span>
                                </p>
                            )}

                            {activity.context?.file && (
                                <p className="text-body-sm text-on-surface-variant mt-1">
                                    File: <span className="text-on-surface">{activity.context.file}</span>
                                </p>
                            )}

                            {hasDetails &&
                                (activity.event === 'created' ? (
                                    <details className="group mt-1.5">
                                        <summary className="text-label-md text-primary inline-flex cursor-pointer list-none items-center gap-1 select-none hover:underline [&::-webkit-details-marker]:hidden">
                                            <CaretRightIcon className="size-3.5 transition-transform group-open:rotate-90" aria-hidden="true" />
                                            Lihat data awal
                                        </summary>
                                        <ChangeList activity={activity} />
                                    </details>
                                ) : (
                                    <ChangeList activity={activity} />
                                ))}
                        </div>
                    </li>
                );
            })}
        </ol>
    );
}

function ChangeList({ activity }: { activity: ActivityEntry }) {
    return (
        <dl className="bg-surface-container-low/80 text-body-sm mt-2 flex flex-col gap-1.5 rounded-lg px-3 py-2.5">
            {activity.changes.map((change) => (
                <div key={change.field} className="grid gap-x-3 sm:grid-cols-[140px_1fr]">
                    <dt className="text-on-surface-variant">{change.field}</dt>
                    <dd className="text-on-surface flex min-w-0 flex-wrap items-center gap-1.5 break-words">
                        {activity.event === 'updated' && (
                            <>
                                <span className="text-on-surface-variant line-through">{change.old ?? '—'}</span>
                                <ArrowRightIcon className="text-on-surface-variant size-3.5 shrink-0" aria-label="menjadi" />
                            </>
                        )}
                        <span>{change.new ?? '—'}</span>
                    </dd>
                </div>
            ))}
            {activity.sensitive.map((group) => (
                <div key={group} className="text-on-surface-variant flex items-center gap-1.5">
                    <LockKeyIcon className="size-3.5 shrink-0" aria-hidden="true" />
                    <span>{group} diubah (nilai tidak dicatat)</span>
                </div>
            ))}
        </dl>
    );
}
