import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import { formatDate, formatRupiah } from '@/lib/format';
import { useForm } from '@inertiajs/react';
import { CircleNotchIcon, WarningIcon } from '@phosphor-icons/react';
import { type FormEventHandler, useEffect } from 'react';

const today = () => new Date().toLocaleDateString('en-CA');

/** Termin yang diproses dialog; cukup data yang ditampilkan. */
export interface TermTarget {
    ulid: string;
    name: string;
    amount: number;
    paid_at?: string | null;
    payment_reference?: string | null;
    /** Mis. "PAY-2026-00001 · Nadia Kusuma". */
    context?: string;
}

/** Finance menandai termin dibayar penuh (FR-PAY-07). */
export function MarkPaidDialog({ term, onClose }: { term: TermTarget | null; onClose: () => void }) {
    const { data, setData, post, processing, errors, clearErrors, reset } = useForm<{
        paid_at: string;
        payment_reference: string;
        proof: File | null;
    }>({
        paid_at: today(),
        payment_reference: '',
        proof: null,
    });

    useEffect(() => {
        if (!term) return;
        clearErrors();
        reset();
        setData('paid_at', today());
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [term?.ulid]);

    const submit: FormEventHandler = (e) => {
        e.preventDefault();
        if (!term) return;
        post(route('internal.keuangan.termin.bayar', term.ulid), { forceFormData: true, preserveScroll: true, onSuccess: () => onClose() });
    };

    return (
        <Dialog open={term !== null} onOpenChange={(value) => !value && !processing && onClose()}>
            <DialogContent className="sm:max-w-md">
                <DialogHeader>
                    <DialogTitle className="font-heading text-headline-sm">Tandai dibayar</DialogTitle>
                    <DialogDescription className="text-body-md text-on-surface-variant">
                        {term?.name} · <span className="text-on-surface tabular font-medium">{formatRupiah(term?.amount)}</span>
                        {term?.context && <span className="block">{term.context}</span>}
                    </DialogDescription>
                </DialogHeader>

                <form id="mark-paid-form" onSubmit={submit} className="flex flex-col gap-4" noValidate>
                    <p className="text-body-sm text-on-surface-variant -mt-1">Nominal termin dicatat dibayar penuh.</p>
                    <div className="grid gap-4 sm:grid-cols-[160px_1fr]">
                        <div className="flex flex-col gap-1.5">
                            <Label htmlFor="mp-date" className="text-label-md">
                                Tanggal bayar
                            </Label>
                            <Input
                                id="mp-date"
                                type="date"
                                max={today()}
                                value={data.paid_at}
                                onChange={(e) => setData('paid_at', e.target.value)}
                                aria-invalid={Boolean(errors.paid_at)}
                            />
                            <InputError message={errors.paid_at} />
                        </div>
                        <div className="flex flex-col gap-1.5">
                            <Label htmlFor="mp-ref" className="text-label-md">
                                Referensi transfer
                            </Label>
                            <Input
                                id="mp-ref"
                                placeholder="mis. nomor referensi bank"
                                autoComplete="off"
                                value={data.payment_reference}
                                onChange={(e) => setData('payment_reference', e.target.value)}
                                aria-invalid={Boolean(errors.payment_reference)}
                            />
                            <InputError message={errors.payment_reference} />
                        </div>
                    </div>
                    <div className="flex flex-col gap-1.5">
                        <Label htmlFor="mp-proof" className="text-label-md">
                            Bukti transfer <span className="text-on-surface-variant font-normal">(opsional)</span>
                        </Label>
                        <Input
                            id="mp-proof"
                            type="file"
                            accept=".pdf,.jpg,.jpeg,.png"
                            className="h-auto py-2"
                            onChange={(e) => setData('proof', e.target.files?.[0] ?? null)}
                            aria-invalid={Boolean(errors.proof)}
                        />
                        <p className="text-body-sm text-on-surface-variant">PDF, JPG, atau PNG, maksimal 5 MB.</p>
                        <InputError message={errors.proof} />
                    </div>
                </form>

                <DialogFooter>
                    <Button type="button" variant="outline" onClick={onClose} disabled={processing}>
                        Batal
                    </Button>
                    <Button type="submit" form="mark-paid-form" disabled={processing || data.payment_reference.trim() === '' || data.paid_at === ''}>
                        {processing && <CircleNotchIcon className="animate-spin" />}
                        Tandai dibayar
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    );
}

/** Dialog alasan wajib: koreksi tanda dibayar (FR-PAY-08) dan pembatalan pengajuan (FR-PAY-06). */
export function ReasonDialog({
    open,
    onClose,
    url,
    title,
    description,
    warning,
    label,
    placeholder,
    confirmLabel,
}: {
    open: boolean;
    onClose: () => void;
    url: string;
    title: string;
    description: React.ReactNode;
    warning: string;
    label: string;
    placeholder: string;
    confirmLabel: string;
}) {
    const { data, setData, post, processing, errors, clearErrors, reset } = useForm({ reason: '' });

    useEffect(() => {
        if (!open) return;
        clearErrors();
        reset();
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [open]);

    const submit: FormEventHandler = (e) => {
        e.preventDefault();
        post(url, { preserveScroll: true, onSuccess: () => onClose() });
    };

    return (
        <Dialog open={open} onOpenChange={(value) => !value && !processing && onClose()}>
            <DialogContent className="sm:max-w-md">
                <DialogHeader>
                    <DialogTitle className="font-heading text-headline-sm">{title}</DialogTitle>
                    <DialogDescription className="text-body-md text-on-surface-variant">{description}</DialogDescription>
                </DialogHeader>
                <div className="bg-warning-container text-on-warning-container text-body-md flex gap-2.5 rounded-xl px-4 py-3">
                    <WarningIcon className="mt-0.5 size-4 shrink-0" aria-hidden="true" />
                    <p>{warning}</p>
                </div>
                <form id="reason-form" onSubmit={submit} className="flex flex-col gap-1.5" noValidate>
                    <Label htmlFor="reason" className="text-label-md">
                        {label}
                    </Label>
                    <Textarea
                        id="reason"
                        rows={3}
                        placeholder={placeholder}
                        value={data.reason}
                        onChange={(e) => setData('reason', e.target.value)}
                        aria-invalid={Boolean(errors.reason)}
                    />
                    <InputError message={errors.reason} />
                </form>
                <DialogFooter>
                    <Button type="button" variant="outline" onClick={onClose} disabled={processing}>
                        Kembali
                    </Button>
                    <Button type="submit" form="reason-form" variant="destructive" disabled={processing || data.reason.trim() === ''}>
                        {processing && <CircleNotchIcon className="animate-spin" />}
                        {confirmLabel}
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    );
}

/** Koreksi tanda dibayar oleh Finance. */
export function RevertPaidDialog({ term, onClose }: { term: TermTarget | null; onClose: () => void }) {
    return (
        <ReasonDialog
            open={term !== null}
            onClose={onClose}
            url={term ? route('internal.keuangan.termin.koreksi', term.ulid) : ''}
            title="Koreksi tanda dibayar"
            description={
                <>
                    {term?.name} · {formatRupiah(term?.amount)}
                    {term?.paid_at && (
                        <span className="block">
                            Dibayar {formatDate(term.paid_at)}
                            {term.payment_reference && <> · ref {term.payment_reference}</>}
                        </span>
                    )}
                </>
            }
            warning="Termin kembali Belum dibayar dan bukti transfernya dihapus. Data pembayaran lama tetap tercatat di riwayat."
            label="Alasan koreksi"
            placeholder="mis. salah memilih termin"
            confirmLabel="Koreksi"
        />
    );
}
