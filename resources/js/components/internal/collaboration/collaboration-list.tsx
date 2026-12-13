import { Badge } from '@/components/ui/badge';
import { formatDate } from '@/lib/format';
import { type Collaboration } from '@/types/collaboration';
import { Link } from '@inertiajs/react';
import { CaretRightIcon } from '@phosphor-icons/react';

interface Props {
    collaborations: Collaboration[];
    /** Kolom yang ditampilkan sebagai keterangan kedua: talent (di halaman campaign) atau campaign (di halaman talent). */
    show: 'talent' | 'campaign';
    emptyText: string;
}

/** Daftar ringkas collaboration di halaman detail talent dan campaign. */
export default function CollaborationList({ collaborations, show, emptyText }: Props) {
    if (collaborations.length === 0) {
        return (
            <div className="border-outline-variant text-on-surface-variant rounded-xl border border-dashed px-4 py-6 text-center">
                <p className="text-body-md">{emptyText}</p>
            </div>
        );
    }

    return (
        <ul className="flex flex-col gap-2">
            {collaborations.map((collaboration) => (
                <li key={collaboration.ulid}>
                    <Link
                        href={route('internal.collaboration.show', collaboration.ulid)}
                        className="group border-outline-variant hover:border-outline-input hover:bg-surface-container-low/60 flex items-center gap-3 rounded-xl border px-4 py-3 transition-colors"
                    >
                        <div className="min-w-0 flex-1">
                            <p className="flex flex-wrap items-center gap-x-2 gap-y-0.5">
                                <span className="text-title-sm text-on-surface">
                                    {show === 'talent' ? collaboration.talent.name : (collaboration.campaign?.name ?? 'Tanpa campaign')}
                                </span>
                                <span className="text-label-sm text-on-surface-variant font-mono">{collaboration.reference_no}</span>
                            </p>
                            <p className="text-body-sm text-on-surface-variant mt-0.5">
                                {collaboration.type.label}
                                {collaboration.agreement_date && <> · Sepakat {formatDate(collaboration.agreement_date)}</>}
                                {collaboration.pic && <> · PIC {collaboration.pic.name}</>}
                            </p>
                        </div>
                        <Badge variant={collaboration.status.badge} dot className="shrink-0">
                            {collaboration.status.label}
                        </Badge>
                        <CaretRightIcon className="text-outline group-hover:text-primary size-4 shrink-0" aria-hidden="true" />
                    </Link>
                </li>
            ))}
        </ul>
    );
}
