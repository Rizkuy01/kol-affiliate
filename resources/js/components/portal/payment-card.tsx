import { Badge } from '@/components/ui/badge';
import { formatDate, formatRupiah } from '@/lib/format';
import { cn } from '@/lib/utils';
import { type PortalPayment } from '@/types/portal';
import { CheckCircleIcon, ClockIcon } from '@phosphor-icons/react';

/** Kartu pengajuan pembayaran: total, progres, dan termin (FR-PTL-08). */
export default function PaymentCard({ payment, showCampaign = true }: { payment: PortalPayment; showCampaign?: boolean }) {
    const cancelled = payment.status.value === 'cancelled';
    const progress = payment.total_amount > 0 ? Math.round((payment.paid_amount / payment.total_amount) * 100) : 0;

    return (
        <article className={cn('panel flex flex-col gap-3 p-4', cancelled && 'opacity-70')}>
            <div className="flex items-start justify-between gap-3">
                <div className="min-w-0">
                    <p className="text-title-sm text-on-surface">{payment.type ?? 'Pembayaran'}</p>
                    <p className="text-body-sm text-on-surface-variant truncate">
                        {showCampaign && payment.collaboration.campaign ? `${payment.collaboration.campaign} · ` : ''}
                        <span className="font-mono">{payment.reference_no}</span>
                    </p>
                </div>
                <Badge variant={payment.status.badge} className="shrink-0">
                    {payment.status.label}
                </Badge>
            </div>

            <div>
                <p className="text-headline-sm text-on-surface tabular">{formatRupiah(payment.total_amount)}</p>
                {!cancelled && (
                    <>
                        <div
                            className="bg-surface-container mt-2 h-2 overflow-hidden rounded-full"
                            role="progressbar"
                            aria-valuenow={progress}
                            aria-valuemin={0}
                            aria-valuemax={100}
                            aria-label="Sudah dibayar"
                        >
                            <div className="bg-success h-full rounded-full" style={{ width: `${progress}%` }} />
                        </div>
                        <p className="text-body-sm text-on-surface-variant tabular mt-1.5">
                            {formatRupiah(payment.paid_amount)} sudah dibayar
                            {payment.outstanding_amount > 0 && <> · sisa {formatRupiah(payment.outstanding_amount)}</>}
                        </p>
                    </>
                )}
            </div>

            <ol className="border-outline-variant/70 flex flex-col gap-2 border-t pt-3">
                {payment.terms.map((term) => {
                    const paid = term.status.value === 'paid';
                    return (
                        <li key={term.ulid} className="flex items-start gap-2.5">
                            {paid ? (
                                <CheckCircleIcon className="text-success mt-0.5 size-5 shrink-0" aria-hidden="true" />
                            ) : (
                                <ClockIcon className="text-on-surface-variant mt-0.5 size-5 shrink-0" aria-hidden="true" />
                            )}
                            <div className="min-w-0 flex-1">
                                <p className="text-body-md text-on-surface flex justify-between gap-3">
                                    <span>{term.name}</span>
                                    <span className="tabular shrink-0 font-medium">{formatRupiah(term.amount)}</span>
                                </p>
                                <p className="text-body-sm text-on-surface-variant">
                                    {paid
                                        ? `Dibayar ${formatDate(term.paid_at)}`
                                        : cancelled
                                          ? 'Dibatalkan'
                                          : term.due_date
                                            ? `Belum dibayar · jatuh tempo ${formatDate(term.due_date)}`
                                            : 'Belum dibayar'}
                                </p>
                            </div>
                        </li>
                    );
                })}
            </ol>
        </article>
    );
}
