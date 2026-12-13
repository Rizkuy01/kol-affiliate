import ClickableRow from '@/components/internal/clickable-row';
import { Button } from '@/components/ui/button';
import { formatDate, formatRupiah } from '@/lib/format';
import { cn } from '@/lib/utils';
import { type PaymentTermRow } from '@/types/payment';
import { Link } from '@inertiajs/react';
import { PaperclipIcon, SealCheckIcon } from '@phosphor-icons/react';

type Props = {
    terms: PaymentTermRow[];
    /** `unpaid`: kolom jatuh tempo + tombol tandai dibayar; `paid`: tanggal bayar, referensi, bukti. */
    mode: 'unpaid' | 'paid';
    onMarkPaid?: (term: PaymentTermRow) => void;
};

/** Keterangan jatuh tempo, mis. "Lewat 3 hari", "Hari ini", "5 hari lagi". */
export function DueHint({ term }: { term: Pick<PaymentTermRow, 'due_date' | 'days_to_due' | 'is_overdue'> }) {
    if (!term.due_date) return <span className="text-on-surface-variant">Tanpa jatuh tempo</span>;
    const days = term.days_to_due ?? 0;
    return (
        <span className={cn('tabular', term.is_overdue ? 'text-error font-medium' : days <= 7 ? 'text-warning' : 'text-on-surface-variant')}>
            {term.is_overdue ? `Lewat ${Math.abs(days)} hari` : days === 0 ? 'Jatuh tempo hari ini' : `${days} hari lagi`}
        </span>
    );
}

/** Daftar termin lintas pengajuan untuk halaman Keuangan. Baris menuju detail pengajuan. */
export default function TermTable({ terms, mode, onMarkPaid }: Props) {
    const unpaid = mode === 'unpaid';

    return (
        <>
            <div className="hidden overflow-x-auto md:block">
                <table className="w-full text-left">
                    <thead className="bg-surface-container-low/60 border-outline-variant border-y">
                        <tr className="text-label-md text-on-surface-variant">
                            <th scope="col" className="px-5 py-3.5">
                                Termin
                            </th>
                            <th scope="col" className="px-5 py-3.5">
                                Talent
                            </th>
                            <th scope="col" className="px-5 py-3.5 text-right">
                                Nominal
                            </th>
                            <th scope="col" className="px-5 py-3.5 whitespace-nowrap">
                                {unpaid ? 'Jatuh tempo' : 'Dibayar'}
                            </th>
                            <th scope="col" className="px-5 py-3.5">
                                <span className="sr-only">Aksi</span>
                            </th>
                        </tr>
                    </thead>
                    <tbody className="divide-outline-variant/60 divide-y">
                        {terms.map((term) => (
                            <ClickableRow
                                key={term.ulid}
                                href={route('internal.keuangan.pengajuan.show', term.request.ulid)}
                                className={cn('text-body-md align-top', unpaid && term.is_overdue && 'bg-error-container/20')}
                            >
                                <td className="px-5 py-3.5">
                                    <p className="text-title-sm text-on-surface">{term.name}</p>
                                    <Link
                                        href={route('internal.keuangan.pengajuan.show', term.request.ulid)}
                                        className="text-body-sm text-primary font-mono hover:underline"
                                    >
                                        {term.request.reference_no}
                                    </Link>
                                    <span className="text-body-sm text-on-surface-variant"> · {term.request.type}</span>
                                </td>
                                <td className="px-5 py-3.5">
                                    <p className="text-on-surface">{term.request.collaboration.talent}</p>
                                    <p className="text-body-sm text-on-surface-variant">
                                        <span className="font-mono">{term.request.collaboration.reference_no}</span>
                                        {term.request.collaboration.campaign && <> · {term.request.collaboration.campaign}</>}
                                    </p>
                                </td>
                                <td className="text-title-sm text-on-surface tabular px-5 py-3.5 text-right whitespace-nowrap">
                                    {formatRupiah(term.amount)}
                                </td>
                                <td className="px-5 py-3.5 whitespace-nowrap">
                                    {unpaid ? (
                                        <>
                                            <p className="text-on-surface tabular">{formatDate(term.due_date)}</p>
                                            <p className="text-body-sm">
                                                <DueHint term={term} />
                                            </p>
                                        </>
                                    ) : (
                                        <>
                                            <p className="text-on-surface tabular">{formatDate(term.paid_at)}</p>
                                            <p className="text-body-sm text-on-surface-variant">
                                                Ref <span className="font-mono">{term.payment_reference}</span>
                                                {term.marked_paid_by && <> · {term.marked_paid_by}</>}
                                            </p>
                                        </>
                                    )}
                                </td>
                                <td className="px-5 py-3.5 text-right" data-row-ignore>
                                    {unpaid && onMarkPaid && (
                                        <Button size="sm" variant="outline" onClick={() => onMarkPaid(term)}>
                                            <SealCheckIcon />
                                            Tandai dibayar
                                        </Button>
                                    )}
                                    {!unpaid &&
                                        term.proofs.map((proof) => (
                                            <a
                                                key={proof.ulid}
                                                href={proof.url}
                                                className="text-primary text-body-sm inline-flex items-center gap-1 font-medium whitespace-nowrap hover:underline"
                                            >
                                                <PaperclipIcon className="size-3.5" aria-hidden="true" />
                                                Bukti transfer
                                            </a>
                                        ))}
                                </td>
                            </ClickableRow>
                        ))}
                    </tbody>
                </table>
            </div>

            <ul className="divide-outline-variant/60 border-outline-variant divide-y border-y md:hidden">
                {terms.map((term) => (
                    <li key={term.ulid} className={cn('flex flex-col gap-2 px-4 py-3.5', unpaid && term.is_overdue && 'bg-error-container/20')}>
                        <Link href={route('internal.keuangan.pengajuan.show', term.request.ulid)} className="flex flex-col gap-1">
                            <span className="flex items-center justify-between gap-2">
                                <span className="text-title-sm text-on-surface">{term.name}</span>
                                <span className="text-title-sm text-on-surface tabular">{formatRupiah(term.amount)}</span>
                            </span>
                            <span className="text-body-sm text-on-surface-variant">
                                {term.request.collaboration.talent} · <span className="font-mono">{term.request.reference_no}</span>
                            </span>
                            <span className="text-body-sm">
                                {unpaid ? (
                                    <>
                                        <span className="text-on-surface-variant">{term.due_date ? `${formatDate(term.due_date)} · ` : ''}</span>
                                        <DueHint term={term} />
                                    </>
                                ) : (
                                    <span className="text-on-surface-variant">
                                        Dibayar {formatDate(term.paid_at)} · ref {term.payment_reference}
                                    </span>
                                )}
                            </span>
                        </Link>
                        {unpaid && onMarkPaid && (
                            <Button size="sm" variant="outline" className="self-start" onClick={() => onMarkPaid(term)}>
                                <SealCheckIcon />
                                Tandai dibayar
                            </Button>
                        )}
                    </li>
                ))}
            </ul>
        </>
    );
}
