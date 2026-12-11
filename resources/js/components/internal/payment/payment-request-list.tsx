import ClickableRow from '@/components/internal/clickable-row';
import { Badge } from '@/components/ui/badge';
import { formatDate, formatRupiah } from '@/lib/format';
import { cn } from '@/lib/utils';
import { type PaymentRequestSummary } from '@/types/payment';
import { Link } from '@inertiajs/react';
import { ChevronRight } from 'lucide-react';

type Props = {
    requests: PaymentRequestSummary[];
    /** Tampilkan talent dan kerja sama (daftar Keuangan). */
    showCollaboration?: boolean;
};

/** Progres termin, mis. "1/2 termin". */
export function TermProgress({ request }: { request: PaymentRequestSummary }) {
    if (request.status.value === 'cancelled') return <span className="text-on-surface-variant">Dibatalkan</span>;
    return (
        <span className="tabular">
            {request.terms_paid}/{request.terms_total} termin
        </span>
    );
}

/** Termin berikutnya, mis. "Pelunasan · jatuh tempo 20 Des 2026" atau penanda lewat jatuh tempo. */
export function NextTerm({ request }: { request: PaymentRequestSummary }) {
    const next = request.next_term;
    if (!next) return null;
    return (
        <span className={cn('text-body-sm block', next.is_overdue ? 'text-error font-medium' : 'text-on-surface-variant')}>
            Berikutnya {next.name} {formatRupiah(next.amount)}
            {next.due_date && (
                <>
                    {' '}
                    · {next.is_overdue ? 'lewat jatuh tempo' : 'jatuh tempo'} {formatDate(next.due_date)}
                </>
            )}
        </span>
    );
}

/** Daftar pengajuan: tab Pembayaran kerja sama dan daftar Keuangan. Baris menuju detail pengajuan. */
export default function PaymentRequestList({ requests, showCollaboration = false }: Props) {
    return (
        <>
            <div className="hidden overflow-x-auto md:block">
                <table className="w-full text-left">
                    <thead className="bg-surface-container-low/60 border-outline-variant border-y">
                        <tr className="text-label-sm text-outline tracking-wider uppercase">
                            <th scope="col" className="px-5 py-3.5">
                                Pengajuan
                            </th>
                            {showCollaboration && (
                                <th scope="col" className="px-5 py-3.5">
                                    Talent
                                </th>
                            )}
                            <th scope="col" className="px-5 py-3.5 text-right">
                                Total
                            </th>
                            <th scope="col" className="px-5 py-3.5">
                                Status
                            </th>
                            <th scope="col" className="w-10 px-5 py-3.5">
                                <span className="sr-only">Buka</span>
                            </th>
                        </tr>
                    </thead>
                    <tbody className="divide-outline-variant/60 divide-y">
                        {requests.map((request) => (
                            <ClickableRow
                                key={request.ulid}
                                href={route('internal.keuangan.pengajuan.show', request.ulid)}
                                className={cn('text-body-md align-top', request.next_term?.is_overdue && 'bg-error-container/20')}
                            >
                                <td className="px-5 py-3.5">
                                    <Link
                                        href={route('internal.keuangan.pengajuan.show', request.ulid)}
                                        className="text-title-sm text-on-surface hover:text-primary font-mono"
                                    >
                                        {request.reference_no}
                                    </Link>
                                    <p className="text-body-sm text-on-surface-variant">
                                        {request.type} · {formatDate(request.created_at)}
                                    </p>
                                    <p className="text-body-sm text-on-surface-variant line-clamp-1 max-w-md">{request.reason}</p>
                                </td>
                                {showCollaboration && (
                                    <td className="px-5 py-3.5">
                                        <p className="text-on-surface">{request.collaboration.talent}</p>
                                        <p className="text-body-sm text-on-surface-variant">
                                            <span className="font-mono">{request.collaboration.reference_no}</span>
                                            {request.collaboration.campaign && <> · {request.collaboration.campaign}</>}
                                        </p>
                                    </td>
                                )}
                                <td className="px-5 py-3.5 text-right">
                                    <p className="text-title-sm text-on-surface tabular">{formatRupiah(request.total_amount)}</p>
                                    {request.status.value === 'partially_paid' && (
                                        <p className="text-body-sm text-on-surface-variant tabular">
                                            sisa {formatRupiah(request.outstanding_amount)}
                                        </p>
                                    )}
                                </td>
                                <td className="px-5 py-3.5">
                                    <Badge variant={request.status.badge} dot>
                                        {request.status.label}
                                    </Badge>
                                    <p className="text-body-sm text-on-surface-variant mt-1">
                                        <TermProgress request={request} />
                                    </p>
                                    <NextTerm request={request} />
                                </td>
                                <td className="text-on-surface-variant px-5 py-3.5">
                                    <ChevronRight className="size-4" aria-hidden="true" />
                                </td>
                            </ClickableRow>
                        ))}
                    </tbody>
                </table>
            </div>

            <ul className="divide-outline-variant/60 border-outline-variant divide-y border-y md:hidden">
                {requests.map((request) => (
                    <li key={request.ulid} className={cn(request.next_term?.is_overdue && 'bg-error-container/20')}>
                        <Link
                            href={route('internal.keuangan.pengajuan.show', request.ulid)}
                            className="hover:bg-surface-container-low/60 flex flex-col gap-1.5 px-4 py-3.5"
                        >
                            <span className="flex items-center justify-between gap-2">
                                <span className="text-title-sm text-on-surface font-mono">{request.reference_no}</span>
                                <span className="text-title-sm text-on-surface tabular">{formatRupiah(request.total_amount)}</span>
                            </span>
                            <span className="flex flex-wrap items-center gap-2">
                                <Badge variant={request.status.badge} dot>
                                    {request.status.label}
                                </Badge>
                                <span className="text-body-sm text-on-surface-variant">
                                    <TermProgress request={request} />
                                </span>
                            </span>
                            <span className="text-body-sm text-on-surface-variant">
                                {showCollaboration ? `${request.collaboration.talent} · ` : ''}
                                {request.type}
                            </span>
                            <NextTerm request={request} />
                        </Link>
                    </li>
                ))}
            </ul>
        </>
    );
}
