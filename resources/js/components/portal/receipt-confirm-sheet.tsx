import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Sheet, SheetContent, SheetDescription, SheetHeader, SheetTitle } from '@/components/ui/sheet';
import { Textarea } from '@/components/ui/textarea';
import { formatDate } from '@/lib/format';
import { type PortalShipment } from '@/types/portal';
import { useForm } from '@inertiajs/react';
import { CameraIcon, CircleNotchIcon, PaperPlaneTiltIcon, XIcon } from '@phosphor-icons/react';
import { useEffect, useRef, type FormEventHandler } from 'react';

/** Tanggal hari ini menurut perangkat talent, format YYYY-MM-DD. */
function today(): string {
    return new Date().toLocaleDateString('sv-SE');
}

/** Lembar bawah untuk konfirmasi paket diterima (FR-PTL-05). Dirancang untuk layar ponsel. */
export default function ReceiptConfirmSheet({ shipment, open, onClose }: { shipment: PortalShipment; open: boolean; onClose: () => void }) {
    const fileInput = useRef<HTMLInputElement>(null);
    const { data, setData, post, processing, errors, progress, clearErrors, reset } = useForm<{
        received_at: string;
        note: string;
        photo: File | null;
    }>({ received_at: today(), note: '', photo: null });

    useEffect(() => {
        if (!open) return;
        clearErrors();
        reset();
        setData('received_at', today());
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [open]);

    const submit: FormEventHandler = (e) => {
        e.preventDefault();
        post(route('portal.pengiriman.konfirmasi', shipment.ulid), {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => onClose(),
        });
    };

    const removePhoto = () => {
        setData('photo', null);
        if (fileInput.current) fileInput.current.value = '';
    };

    return (
        <Sheet open={open} onOpenChange={(value) => !value && !processing && onClose()}>
            <SheetContent
                side="bottom"
                className="mx-auto flex max-h-[92dvh] max-w-lg flex-col gap-5 overflow-y-auto rounded-t-3xl px-5 pt-6 pb-[max(1.25rem,env(safe-area-inset-bottom))]"
            >
                <SheetHeader className="text-left">
                    <SheetTitle className="font-heading text-headline-sm text-on-surface pr-8">Paket sudah diterima?</SheetTitle>
                    <SheetDescription className="text-body-md text-on-surface-variant">
                        {shipment.courier ?? 'Paket'} · <span className="font-mono">{shipment.awb_number ?? shipment.reference_no}</span>. Tim akan
                        mengecek lalu menandainya Diterima.
                    </SheetDescription>
                </SheetHeader>

                <form id={`receipt-${shipment.ulid}`} onSubmit={submit} className="flex flex-col gap-4" noValidate>
                    <div className="flex flex-col gap-1.5">
                        <Label htmlFor={`received-${shipment.ulid}`} className="text-label-lg">
                            Tanggal diterima
                        </Label>
                        <Input
                            id={`received-${shipment.ulid}`}
                            type="date"
                            className="h-12 text-base"
                            value={data.received_at}
                            min={shipment.shipped_at ?? undefined}
                            max={today()}
                            onChange={(e) => setData('received_at', e.target.value)}
                            aria-invalid={Boolean(errors.received_at)}
                            required
                        />
                        {shipment.shipped_at && <p className="text-body-sm text-on-surface-variant">Dikirim {formatDate(shipment.shipped_at)}</p>}
                        <InputError message={errors.received_at} />
                    </div>

                    <div className="flex flex-col gap-1.5">
                        <span className="text-label-lg text-on-surface">
                            Foto paket <span className="text-on-surface-variant font-normal">(opsional)</span>
                        </span>
                        <input
                            ref={fileInput}
                            id={`photo-${shipment.ulid}`}
                            type="file"
                            accept="image/jpeg,image/png"
                            className="sr-only"
                            onChange={(e) => setData('photo', e.target.files?.[0] ?? null)}
                        />
                        {data.photo ? (
                            <div className="border-outline-variant flex items-center gap-3 rounded-xl border p-2 pl-3">
                                <CameraIcon className="text-primary size-5 shrink-0" aria-hidden="true" />
                                <span className="text-body-md text-on-surface min-w-0 flex-1 truncate">{data.photo.name}</span>
                                <Button type="button" variant="ghost" size="icon" className="size-10" onClick={removePhoto} aria-label="Hapus foto">
                                    <XIcon />
                                </Button>
                            </div>
                        ) : (
                            <label
                                htmlFor={`photo-${shipment.ulid}`}
                                className="border-outline-variant text-on-surface-variant hover:bg-surface-container-low flex h-20 cursor-pointer flex-col items-center justify-center gap-1 rounded-xl border border-dashed"
                            >
                                <CameraIcon className="size-5" aria-hidden="true" />
                                <span className="text-label-md">Ambil atau pilih foto</span>
                            </label>
                        )}
                        <p className="text-body-sm text-on-surface-variant">JPG atau PNG, maksimal 5 MB. Membantu tim memverifikasi lebih cepat.</p>
                        {data.photo && progress && (
                            <div
                                className="bg-surface-container h-1.5 overflow-hidden rounded-full"
                                role="progressbar"
                                aria-valuenow={progress.percentage}
                                aria-valuemin={0}
                                aria-valuemax={100}
                                aria-label="Mengunggah foto"
                            >
                                <div className="bg-primary h-full transition-all" style={{ width: `${progress.percentage ?? 0}%` }} />
                            </div>
                        )}
                        <InputError message={errors.photo} />
                    </div>

                    <div className="flex flex-col gap-1.5">
                        <Label htmlFor={`note-${shipment.ulid}`} className="text-label-lg">
                            Catatan <span className="text-on-surface-variant font-normal">(opsional)</span>
                        </Label>
                        <Textarea
                            id={`note-${shipment.ulid}`}
                            rows={3}
                            className="text-base"
                            placeholder="mis. kemasan agak penyok, isi aman"
                            value={data.note}
                            onChange={(e) => setData('note', e.target.value)}
                            maxLength={1000}
                        />
                        <InputError message={errors.note} />
                    </div>
                </form>

                <div className="flex flex-col gap-2">
                    <Button type="submit" form={`receipt-${shipment.ulid}`} className="h-12 text-base" disabled={processing}>
                        {processing ? <CircleNotchIcon className="animate-spin" /> : <PaperPlaneTiltIcon />}
                        Kirim konfirmasi
                    </Button>
                    <Button type="button" variant="ghost" className="h-11" onClick={onClose} disabled={processing}>
                        Batal
                    </Button>
                </div>
            </SheetContent>
        </Sheet>
    );
}
