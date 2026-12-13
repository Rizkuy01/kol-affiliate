import ClickableRow from '@/components/internal/clickable-row';
import { DeliverableBadges, PublishedNote } from '@/components/internal/content/deliverable-badges';
import { formatDate } from '@/lib/format';
import { cn } from '@/lib/utils';
import { type DeliverableSummary } from '@/types/content';
import { Link } from '@inertiajs/react';
import { ArrowSquareOutIcon, CaretRightIcon } from '@phosphor-icons/react';

type Props = {
    deliverables: DeliverableSummary[];
    /** Tampilkan kolom kerja sama (tab Konten di detail talent). */
    showCollaboration?: boolean;
};

/** Daftar konten ringkas untuk tab Konten (kerja sama dan talent). Baris menuju detail konten. */
export default function DeliverableTable({ deliverables, showCollaboration = false }: Props) {
    return (
        <>
            <div className="border-outline-variant hidden overflow-hidden rounded-xl border md:block">
                <div className="overflow-x-auto">
                    <table className="w-full text-left">
                        <thead className="bg-surface-container-low/60 border-outline-variant border-b">
                            <tr className="text-label-md text-on-surface-variant">
                                <th scope="col" className="px-4 py-3 font-semibold">
                                    Konten
                                </th>
                                {showCollaboration && (
                                    <th scope="col" className="px-4 py-3 font-semibold">
                                        Kerja sama
                                    </th>
                                )}
                                <th scope="col" className="px-4 py-3 font-semibold whitespace-nowrap">
                                    Deadline
                                </th>
                                <th scope="col" className="px-4 py-3 font-semibold">
                                    Status
                                </th>
                                <th scope="col" className="px-4 py-3">
                                    <span className="sr-only">Aksi</span>
                                </th>
                            </tr>
                        </thead>
                        <tbody className="divide-outline-variant/60 divide-y">
                            {deliverables.map((deliverable) => (
                                <ClickableRow
                                    key={deliverable.ulid}
                                    href={route('internal.konten.show', deliverable.ulid)}
                                    className={cn('text-body-md align-top', deliverable.deadline_flag === 'overdue' && 'bg-error-container/20')}
                                >
                                    <td className="px-4 py-3">
                                        <Link
                                            href={route('internal.konten.show', deliverable.ulid)}
                                            className="text-title-sm text-on-surface hover:text-primary"
                                        >
                                            {deliverable.title}
                                        </Link>
                                        <p className="text-body-sm text-on-surface-variant">
                                            {deliverable.platform} · {deliverable.format}
                                        </p>
                                    </td>
                                    {showCollaboration && (
                                        <td className="px-4 py-3">
                                            <Link
                                                href={route('internal.collaboration.show', deliverable.collaboration.ulid)}
                                                className="text-on-surface hover:text-primary font-mono"
                                            >
                                                {deliverable.collaboration.reference_no}
                                            </Link>
                                            {deliverable.collaboration.campaign && (
                                                <p className="text-body-sm text-on-surface-variant">{deliverable.collaboration.campaign}</p>
                                            )}
                                        </td>
                                    )}
                                    <td className="text-on-surface tabular px-4 py-3 whitespace-nowrap">
                                        {formatDate(deliverable.deadline)}
                                        {deliverable.published_at && (
                                            <span className="text-body-sm block">
                                                <span className="text-on-surface-variant">Tayang {formatDate(deliverable.published_at)} · </span>
                                                <PublishedNote deliverable={deliverable} />
                                            </span>
                                        )}
                                    </td>
                                    <td className="px-4 py-3">
                                        <div className="flex flex-col items-start gap-1">
                                            <DeliverableBadges deliverable={deliverable} />
                                        </div>
                                    </td>
                                    <td className="px-4 py-3 text-right">
                                        {deliverable.content_url ? (
                                            <a
                                                href={deliverable.content_url}
                                                target="_blank"
                                                rel="noopener noreferrer"
                                                className="text-primary text-body-sm inline-flex items-center gap-1 font-medium hover:underline"
                                            >
                                                Lihat
                                                <ArrowSquareOutIcon className="size-3.5" aria-hidden="true" />
                                                <span className="sr-only">konten {deliverable.title} (tab baru)</span>
                                            </a>
                                        ) : (
                                            <CaretRightIcon className="text-on-surface-variant ml-auto size-4" aria-hidden="true" />
                                        )}
                                    </td>
                                </ClickableRow>
                            ))}
                        </tbody>
                    </table>
                </div>
            </div>

            <ul className="flex flex-col gap-2 md:hidden">
                {deliverables.map((deliverable) => (
                    <li key={deliverable.ulid}>
                        <Link
                            href={route('internal.konten.show', deliverable.ulid)}
                            className={cn(
                                'border-outline-variant hover:bg-surface-container-low/60 flex flex-col gap-1.5 rounded-xl border px-4 py-3',
                                deliverable.deadline_flag === 'overdue' && 'bg-error-container/20',
                            )}
                        >
                            <span className="flex items-center justify-between gap-2">
                                <span className="text-title-sm text-on-surface">{deliverable.title}</span>
                                <CaretRightIcon className="text-on-surface-variant size-4 shrink-0" aria-hidden="true" />
                            </span>
                            <span className="flex flex-wrap gap-1.5">
                                <DeliverableBadges deliverable={deliverable} />
                            </span>
                            <span className="text-body-sm text-on-surface-variant">
                                {deliverable.platform} · deadline {formatDate(deliverable.deadline)}
                                {showCollaboration && <span className="font-mono"> · {deliverable.collaboration.reference_no}</span>}
                            </span>
                        </Link>
                    </li>
                ))}
            </ul>
        </>
    );
}
