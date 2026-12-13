import InputError from '@/components/input-error';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import { cn } from '@/lib/utils';
import { type ShipmentDetail, type ShipmentStatus, type ShipmentStatusValue } from '@/types/shipment';
import { useForm } from '@inertiajs/react';
import { CircleNotchIcon, WarningIcon } from '@phosphor-icons/react';
import { type FormEventHandler, useEffect } from 'react';

type Props = {
    open: boolean;
    onClose: () => void;
    shipment: ShipmentDetail;
    nextStatuses: ShipmentStatus[];
    isFinal: boolean;
    /** Status tujuan yang langsung dipilih saat dialog dibuka. */
    preset?: ShipmentStatusValue | null;
};

type Form = {
    status: ShipmentStatusValue | '';
    note: string;
    awb_number: string;
    shipped_at: string;
    received_at: string;
    proof: File | null;
};

const HANDED_OVER: ShipmentStatusValue[] = ['in_transit', 'delivered', 'failed', 'returned'];
const today = () => new Date().toLocaleDateString('en-CA');

/** Penjelasan singkat tiap status tujuan agar Admin tahu akibatnya. */
const HINTS: Partial<Record<ShipmentStatusValue, string>> = {
    packing: 'Barang sedang disiapkan.',
    ready: 'Barang sudah dikemas dan menunggu diserahkan ke ekspedisi.',
    in_transit: 'Barang sudah diserahkan ke ekspedisi. Nomor resi wajib diisi.',
    delivered: 'Barang sudah sampai ke talent.',
    failed: 'Ekspedisi gagal mengantar; dapat dikirim ulang.',
    returned: 'Barang kembali ke pengirim.',
    cancelled: 'Pengiriman batal; jumlahnya kembali menjadi sisa alokasi.',
};

export default function StatusDialog({ open, onClose, shipment, nextStatuses, isFinal, preset = null }: Props) {
    const { data, setData, post, processing, errors, clearErrors, reset } = useForm<Form>({
        status: '',
        note: '',
        awb_number: '',
        shipped_at: '',
        received_at: '',
        proof: null,
    });

    useEffect(() => {
        if (!open) return;
        clearErrors();
        setData({
            status: preset ?? (nextStatuses.length === 1 ? nextStatuses[0].value : ''),
            note: '',
            awb_number: shipment.awb_number ?? '',
            shipped_at: shipment.shipped_at ?? today(),
            received_at: today(),
            proof: null,
        });
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [open, preset]);

    const target = data.status;
    const needsAwb = target !== '' && HANDED_OVER.includes(target);
    const needsShippedAt = target === 'in_transit' && !shipment.shipped_at;
    const delivering = target === 'delivered';

    const close = () => {
        if (processing) return;
        reset();
        onClose();
    };

    const submit: FormEventHandler = (e) => {
        e.preventDefault();
        post(route('internal.pengiriman.status', shipment.ulid), {
            preserveScroll: true,
            forceFormData: data.proof !== null,
            onSuccess: () => {
                reset();
                onClose();
            },
        });
    };

    return (
        <Dialog open={open} onOpenChange={(value) => !value && close()}>
            <DialogContent className="max-h-[92vh] overflow-y-auto sm:max-w-lg">
                <DialogHeader>
                    <DialogTitle className="font-heading text-headline-sm">{isFinal ? 'Koreksi status' : 'Ubah status'}</DialogTitle>
                    <DialogDescription className="text-body-md text-on-surface-variant">
                        {shipment.reference_no} · saat ini{' '}
                        <Badge variant={shipment.status.badge} dot>
                            {shipment.status.label}
                        </Badge>
                    </DialogDescription>
                </DialogHeader>

                {isFinal && (
                    <div className="bg-warning-container text-on-warning-container text-body-md flex gap-2.5 rounded-xl px-4 py-3">
                        <WarningIcon className="mt-0.5 size-4 shrink-0" aria-hidden="true" />
                        <p>Status ini sudah final. Koreksi hanya untuk memperbaiki kesalahan pencatatan dan wajib disertai alasan.</p>
                    </div>
                )}

                <form id="status-form" onSubmit={submit} className="flex flex-col gap-4" noValidate>
                    <fieldset className="flex flex-col gap-2">
                        <legend className="text-label-md mb-1.5">Status baru</legend>
                        {nextStatuses.map((option) => (
                            <label
                                key={option.value}
                                className={cn(
                                    'border-outline-variant has-[:focus-visible]:ring-ring flex cursor-pointer items-start gap-3 rounded-xl border px-4 py-3 transition-colors has-[:focus-visible]:ring-2',
                                    target === option.value ? 'border-primary bg-primary-soft/40' : 'hover:bg-surface-container-low',
                                )}
                            >
                                <input
                                    type="radio"
                                    name="status"
                                    value={option.value}
                                    checked={target === option.value}
                                    onChange={() => setData('status', option.value)}
                                    className="accent-primary mt-1"
                                />
                                <span className="flex flex-col gap-0.5">
                                    <Badge variant={option.badge} dot className="self-start">
                                        {option.label}
                                    </Badge>
                                    {HINTS[option.value] && <span className="text-body-sm text-on-surface-variant">{HINTS[option.value]}</span>}
                                </span>
                            </label>
                        ))}
                        <InputError message={errors.status} />
                    </fieldset>

                    {(needsAwb || needsShippedAt) && (
                        <div className="grid gap-4 sm:grid-cols-2">
                            {needsAwb && (
                                <div className="flex flex-col gap-1.5">
                                    <Label htmlFor="st-awb" className="text-label-md">
                                        Nomor resi
                                    </Label>
                                    <Input
                                        id="st-awb"
                                        className="font-mono"
                                        autoComplete="off"
                                        value={data.awb_number}
                                        onChange={(e) => setData('awb_number', e.target.value)}
                                        aria-invalid={Boolean(errors.awb_number)}
                                    />
                                    <InputError message={errors.awb_number} />
                                </div>
                            )}
                            {needsShippedAt && (
                                <div className="flex flex-col gap-1.5">
                                    <Label htmlFor="st-shipped" className="text-label-md">
                                        Tanggal kirim
                                    </Label>
                                    <Input
                                        id="st-shipped"
                                        type="date"
                                        max={today()}
                                        value={data.shipped_at}
                                        onChange={(e) => setData('shipped_at', e.target.value)}
                                        aria-invalid={Boolean(errors.shipped_at)}
                                    />
                                    <InputError message={errors.shipped_at} />
                                </div>
                            )}
                        </div>
                    )}

                    {delivering && (
                        <div className="grid gap-4 sm:grid-cols-2">
                            <div className="flex flex-col gap-1.5">
                                <Label htmlFor="st-received" className="text-label-md">
                                    Tanggal diterima
                                </Label>
                                <Input
                                    id="st-received"
                                    type="date"
                                    max={today()}
                                    min={shipment.shipped_at ?? undefined}
                                    value={data.received_at}
                                    onChange={(e) => setData('received_at', e.target.value)}
                                    aria-invalid={Boolean(errors.received_at)}
                                />
                                <InputError message={errors.received_at} />
                            </div>
                            <div className="flex flex-col gap-1.5">
                                <Label htmlFor="st-proof" className="text-label-md">
                                    Bukti terima <span className="text-on-surface-variant font-normal">(opsional)</span>
                                </Label>
                                <Input
                                    id="st-proof"
                                    type="file"
                                    accept=".pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png"
                                    onChange={(e) => setData('proof', e.target.files?.[0] ?? null)}
                                    aria-describedby="st-proof-hint"
                                    aria-invalid={Boolean(errors.proof)}
                                />
                                <p id="st-proof-hint" className="text-body-sm text-on-surface-variant">
                                    Foto atau PDF, maksimal 5 MB.
                                </p>
                                <InputError message={errors.proof} />
                            </div>
                        </div>
                    )}

                    <div className="flex flex-col gap-1.5">
                        <Label htmlFor="st-note" className="text-label-md">
                            {isFinal ? 'Alasan koreksi' : 'Catatan'}{' '}
                            {!isFinal && <span className="text-on-surface-variant font-normal">(opsional)</span>}
                        </Label>
                        <Textarea
                            id="st-note"
                            rows={2}
                            placeholder={isFinal ? 'mis. salah pilih status sebelumnya' : 'mis. diserahkan ke kurir pukul 14.00'}
                            value={data.note}
                            onChange={(e) => setData('note', e.target.value)}
                            aria-invalid={Boolean(errors.note)}
                        />
                        <InputError message={errors.note} />
                    </div>
                </form>

                <DialogFooter>
                    <Button type="button" variant="outline" onClick={close} disabled={processing}>
                        Batal
                    </Button>
                    <Button type="submit" form="status-form" disabled={processing || target === '' || (isFinal && data.note.trim() === '')}>
                        {processing && <CircleNotchIcon className="animate-spin" />}
                        Simpan status
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    );
}
