import InputError from '@/components/input-error';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import { cn } from '@/lib/utils';
import { type BulkResult, type SharedData } from '@/types';
import { type ShipmentListItem, type ShipmentStatus, type ShipmentStatusValue } from '@/types/shipment';
import { useForm } from '@inertiajs/react';
import { CheckCircleIcon, CircleNotchIcon, WarningCircleIcon, WarningIcon } from '@phosphor-icons/react';
import { type FormEventHandler, useEffect, useMemo, useState } from 'react';

type Props = {
    open: boolean;
    onClose: () => void;
    /** Dipanggil setelah hasil ditutup; daftar pilihan dikosongkan. */
    onDone: () => void;
    shipments: ShipmentListItem[];
    /** Semua status, urut sesuai alur; dipakai untuk label dan badge status tujuan. */
    statusOptions: ShipmentStatus[];
};

type Form = {
    shipments: string[];
    status: ShipmentStatusValue | '';
    note: string;
    awb_numbers: Record<string, string>;
    shipped_at: string;
    received_at: string;
};

const HANDED_OVER: ShipmentStatusValue[] = ['in_transit', 'delivered', 'failed', 'returned'];
const FINAL: ShipmentStatusValue[] = ['delivered', 'returned', 'cancelled'];
const today = () => new Date().toLocaleDateString('en-CA');

const HINTS: Partial<Record<ShipmentStatusValue, string>> = {
    packing: 'Barang sedang disiapkan.',
    ready: 'Barang sudah dikemas dan menunggu diserahkan ke ekspedisi.',
    in_transit: 'Barang sudah diserahkan ke ekspedisi. Isi nomor resi tiap pengiriman.',
    delivered: 'Barang sudah sampai ke talent. Bukti terima dapat diunggah dari detail pengiriman.',
    failed: 'Ekspedisi gagal mengantar; dapat dikirim ulang.',
    returned: 'Barang kembali ke pengirim.',
    cancelled: 'Pengiriman batal; jumlahnya kembali menjadi sisa alokasi.',
};

/**
 * Ubah status banyak pengiriman sekaligus dari daftar Pengiriman.
 * Status tujuan hanya yang sah untuk semua pengiriman terpilih; server tetap memeriksa tiap pengiriman
 * dan melewati yang tidak lolos beserta alasannya.
 */
export default function BulkStatusDialog({ open, onClose, onDone, shipments, statusOptions }: Props) {
    const [result, setResult] = useState<BulkResult | null>(null);
    const { data, setData, post, processing, errors, clearErrors, transform } = useForm<Form>({
        shipments: [],
        status: '',
        note: '',
        awb_numbers: {},
        shipped_at: '',
        received_at: '',
    });

    /** Status tujuan yang sah untuk semua pengiriman terpilih (irisan). */
    const allowed = useMemo(() => {
        if (shipments.length === 0) return [];
        const common = shipments.reduce<ShipmentStatusValue[]>(
            (acc, shipment) => acc.filter((value) => shipment.next_statuses.includes(value)),
            shipments[0].next_statuses,
        );
        return statusOptions.filter((option) => common.includes(option.value));
    }, [shipments, statusOptions]);

    useEffect(() => {
        if (!open) return;
        clearErrors();
        setResult(null);
        setData({
            shipments: shipments.map((s) => s.ulid),
            status: allowed.length === 1 ? allowed[0].value : '',
            note: '',
            awb_numbers: Object.fromEntries(shipments.map((s) => [s.ulid, s.awb_number ?? ''])),
            shipped_at: today(),
            received_at: today(),
        });
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [open]);

    const target = data.status;
    const needsAwb = target !== '' && HANDED_OVER.includes(target);
    const unshipped = shipments.filter((s) => !s.shipped_at).length;
    const needsShippedAt = target === 'in_transit' && unshipped > 0;
    const delivering = target === 'delivered';
    const finalCount = shipments.filter((s) => FINAL.includes(s.status.value)).length;
    const correcting = finalCount > 0;
    const statuses = [...new Set(shipments.map((s) => s.status.value))];
    const missingAwb = needsAwb ? shipments.filter((s) => (data.awb_numbers[s.ulid] ?? '').trim() === '').length : 0;
    const fieldErrors = errors as Record<string, string | undefined>;

    const close = () => {
        if (processing) return;
        if (result) {
            onDone();
            return;
        }
        onClose();
    };

    const submit: FormEventHandler = (e) => {
        e.preventDefault();
        transform((form) => ({
            ...form,
            // Resi hanya dikirim bila status tujuan memerlukannya.
            awb_numbers: needsAwb ? form.awb_numbers : {},
            shipped_at: needsShippedAt ? form.shipped_at : '',
            received_at: delivering ? form.received_at : '',
        }));
        post(route('internal.pengiriman.status-massal'), {
            preserveScroll: true,
            onSuccess: (page) => {
                const bulk = (page.props as unknown as SharedData).flash?.bulkResult ?? null;
                if (bulk) setResult(bulk);
                else onDone();
            },
        });
    };

    return (
        <Dialog open={open} onOpenChange={(value) => !value && close()}>
            <DialogContent className="max-h-[92vh] overflow-y-auto sm:max-w-2xl">
                {result ? (
                    <ResultView result={result} onDone={onDone} />
                ) : (
                    <>
                        <DialogHeader>
                            <DialogTitle className="font-heading text-headline-sm">Ubah status {shipments.length} pengiriman</DialogTitle>
                            <DialogDescription className="text-body-md text-on-surface-variant flex flex-wrap items-center gap-1.5">
                                Status saat ini:
                                {statuses.map((value) => {
                                    const option = statusOptions.find((o) => o.value === value);
                                    const count = shipments.filter((s) => s.status.value === value).length;
                                    return (
                                        option && (
                                            <Badge key={value} variant={option.badge} dot>
                                                {option.label} · {count}
                                            </Badge>
                                        )
                                    );
                                })}
                            </DialogDescription>
                        </DialogHeader>

                        {allowed.length === 0 ? (
                            <div className="bg-warning-container text-on-warning-container text-body-md flex gap-2.5 rounded-xl px-4 py-3">
                                <WarningIcon className="mt-0.5 size-4 shrink-0" aria-hidden="true" />
                                <p>
                                    Pengiriman yang dipilih tidak punya status tujuan yang sama. Pilih pengiriman dengan status yang sama, misalnya
                                    lewat filter status di daftar.
                                </p>
                            </div>
                        ) : (
                            <form id="bulk-status-form" onSubmit={submit} className="flex flex-col gap-4" noValidate>
                                {correcting && (
                                    <div className="bg-warning-container text-on-warning-container text-body-md flex gap-2.5 rounded-xl px-4 py-3">
                                        <WarningIcon className="mt-0.5 size-4 shrink-0" aria-hidden="true" />
                                        <p>
                                            {finalCount} pengiriman sudah berstatus final. Koreksi hanya untuk memperbaiki kesalahan pencatatan dan
                                            wajib disertai alasan.
                                        </p>
                                    </div>
                                )}
                                <InputError message={fieldErrors.shipments} />

                                <fieldset className="flex flex-col gap-2">
                                    <legend className="text-label-md mb-1.5">Status baru</legend>
                                    <div className="grid gap-2 sm:grid-cols-2">
                                        {allowed.map((option) => (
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
                                                    {HINTS[option.value] && (
                                                        <span className="text-body-sm text-on-surface-variant">{HINTS[option.value]}</span>
                                                    )}
                                                </span>
                                            </label>
                                        ))}
                                    </div>
                                    <InputError message={fieldErrors.status} />
                                </fieldset>

                                {(needsShippedAt || delivering) && (
                                    <div className="grid gap-4 sm:grid-cols-2">
                                        {needsShippedAt && (
                                            <div className="flex flex-col gap-1.5">
                                                <Label htmlFor="bulk-shipped" className="text-label-md">
                                                    Tanggal kirim
                                                </Label>
                                                <Input
                                                    id="bulk-shipped"
                                                    type="date"
                                                    max={today()}
                                                    value={data.shipped_at}
                                                    onChange={(e) => setData('shipped_at', e.target.value)}
                                                    aria-describedby="bulk-shipped-hint"
                                                    aria-invalid={Boolean(fieldErrors.shipped_at)}
                                                />
                                                <p id="bulk-shipped-hint" className="text-body-sm text-on-surface-variant">
                                                    Untuk {unshipped} pengiriman yang belum punya tanggal kirim.
                                                </p>
                                                <InputError message={fieldErrors.shipped_at} />
                                            </div>
                                        )}
                                        {delivering && (
                                            <div className="flex flex-col gap-1.5">
                                                <Label htmlFor="bulk-received" className="text-label-md">
                                                    Tanggal diterima
                                                </Label>
                                                <Input
                                                    id="bulk-received"
                                                    type="date"
                                                    max={today()}
                                                    value={data.received_at}
                                                    onChange={(e) => setData('received_at', e.target.value)}
                                                    aria-describedby="bulk-received-hint"
                                                    aria-invalid={Boolean(fieldErrors.received_at)}
                                                />
                                                <p id="bulk-received-hint" className="text-body-sm text-on-surface-variant">
                                                    Berlaku untuk semua pengiriman yang dipilih.
                                                </p>
                                                <InputError message={fieldErrors.received_at} />
                                            </div>
                                        )}
                                    </div>
                                )}

                                {needsAwb && (
                                    <fieldset className="flex flex-col gap-2">
                                        <legend className="text-label-md mb-1.5">Nomor resi</legend>
                                        <div className="border-outline-variant overflow-hidden rounded-xl border">
                                            <ul className="divide-outline-variant/60 max-h-72 divide-y overflow-y-auto">
                                                {shipments.map((shipment) => {
                                                    const id = `bulk-awb-${shipment.ulid}`;
                                                    const error = fieldErrors[`awb_numbers.${shipment.ulid}`];
                                                    return (
                                                        <li
                                                            key={shipment.ulid}
                                                            className="grid items-center gap-2 px-4 py-2.5 sm:grid-cols-[1fr_220px]"
                                                        >
                                                            <Label htmlFor={id} className="flex flex-col gap-0.5 font-normal">
                                                                <span className="text-title-sm text-on-surface">
                                                                    {shipment.collaboration.talent}{' '}
                                                                    <span className="text-body-sm text-on-surface-variant font-mono">
                                                                        {shipment.reference_no}
                                                                    </span>
                                                                </span>
                                                                <span className="text-body-sm text-on-surface-variant">{shipment.courier}</span>
                                                            </Label>
                                                            <div>
                                                                <Input
                                                                    id={id}
                                                                    className="font-mono"
                                                                    autoComplete="off"
                                                                    placeholder="Nomor resi"
                                                                    value={data.awb_numbers[shipment.ulid] ?? ''}
                                                                    onChange={(e) =>
                                                                        setData('awb_numbers', {
                                                                            ...data.awb_numbers,
                                                                            [shipment.ulid]: e.target.value,
                                                                        })
                                                                    }
                                                                    aria-invalid={Boolean(error)}
                                                                />
                                                                <InputError message={error} />
                                                            </div>
                                                        </li>
                                                    );
                                                })}
                                            </ul>
                                        </div>
                                        {missingAwb > 0 && (
                                            <p className="text-body-sm text-on-surface-variant">
                                                {missingAwb} pengiriman belum diisi resinya dan akan dilewati.
                                            </p>
                                        )}
                                    </fieldset>
                                )}

                                <div className="flex flex-col gap-1.5">
                                    <Label htmlFor="bulk-note" className="text-label-md">
                                        {correcting ? 'Alasan koreksi' : 'Catatan'}{' '}
                                        {!correcting && <span className="text-on-surface-variant font-normal">(opsional)</span>}
                                    </Label>
                                    <Textarea
                                        id="bulk-note"
                                        rows={2}
                                        placeholder={correcting ? 'mis. salah pilih status sebelumnya' : 'mis. diserahkan ke kurir pukul 14.00'}
                                        value={data.note}
                                        onChange={(e) => setData('note', e.target.value)}
                                        aria-describedby="bulk-note-hint"
                                        aria-invalid={Boolean(fieldErrors.note)}
                                    />
                                    <p id="bulk-note-hint" className="text-body-sm text-on-surface-variant">
                                        Dicatat di riwayat perubahan setiap pengiriman.
                                    </p>
                                    <InputError message={fieldErrors.note} />
                                </div>
                            </form>
                        )}

                        <DialogFooter>
                            <Button type="button" variant="outline" onClick={close} disabled={processing}>
                                Batal
                            </Button>
                            {allowed.length > 0 && (
                                <Button
                                    type="submit"
                                    form="bulk-status-form"
                                    disabled={processing || target === '' || (correcting && data.note.trim() === '')}
                                >
                                    {processing && <CircleNotchIcon className="animate-spin" />}
                                    Ubah {shipments.length} pengiriman
                                </Button>
                            )}
                        </DialogFooter>
                    </>
                )}
            </DialogContent>
        </Dialog>
    );
}

function ResultView({ result, onDone }: { result: BulkResult; onDone: () => void }) {
    const changed = result.changed.length;
    const skipped = result.skipped.length;

    return (
        <>
            <DialogHeader>
                <DialogTitle className="font-heading text-headline-sm">Hasil ubah status</DialogTitle>
                <DialogDescription className="text-body-md text-on-surface-variant">
                    {changed > 0 ? `${changed} pengiriman sekarang berstatus ${result.status}.` : 'Tidak ada pengiriman yang diubah.'}
                </DialogDescription>
            </DialogHeader>

            {changed > 0 && (
                <div className="bg-success-container/60 text-body-md text-on-surface flex gap-2.5 rounded-xl px-4 py-3">
                    <CheckCircleIcon className="text-success mt-0.5 size-4 shrink-0" aria-hidden="true" />
                    <p>
                        <span className="text-title-sm">{changed} diubah: </span>
                        <span className="font-mono">{result.changed.join(', ')}</span>
                    </p>
                </div>
            )}

            {skipped > 0 && (
                <section aria-labelledby="bulk-skipped-title" className="flex flex-col gap-2">
                    <h3 id="bulk-skipped-title" className="text-title-sm text-on-surface flex items-center gap-2">
                        <WarningCircleIcon className="text-error size-4" aria-hidden="true" />
                        {skipped} dilewati
                    </h3>
                    <ul className="border-outline-variant divide-outline-variant/60 max-h-72 divide-y overflow-y-auto rounded-xl border">
                        {result.skipped.map((item) => (
                            <li key={item.reference_no} className="flex flex-col gap-0.5 px-4 py-2.5 sm:flex-row sm:gap-3">
                                <span className="text-title-sm text-on-surface shrink-0 font-mono">{item.reference_no}</span>
                                <span className="text-body-md text-on-surface-variant">{item.reason}</span>
                            </li>
                        ))}
                    </ul>
                    <p className="text-body-sm text-on-surface-variant">Perbaiki dari detail pengiriman, atau pilih lagi lalu ulangi.</p>
                </section>
            )}

            <DialogFooter>
                <Button type="button" onClick={onDone}>
                    Selesai
                </Button>
            </DialogFooter>
        </>
    );
}
