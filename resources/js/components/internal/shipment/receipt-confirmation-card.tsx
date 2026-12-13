import InputError from '@/components/input-error';
import { ReasonDialog } from '@/components/internal/payment/payment-dialogs';
import { Button } from '@/components/ui/button';
import { formatDate, formatDateTime } from '@/lib/format';
import { router, usePage } from '@inertiajs/react';
import { CheckIcon, CircleNotchIcon, ImageIcon, PackageIcon, XIcon } from '@phosphor-icons/react';
import { useState } from 'react';

export interface PendingReceiptConfirmation {
    id: number;
    received_at: string;
    confirmed_at: string;
    note: string | null;
    by: string | null;
    photo: { original_name: string; mime_type: string; url: string } | null;
    can_verify: boolean;
}

/** Konfirmasi terima dari portal talent yang menunggu verifikasi tim. */
export default function ReceiptConfirmationCard({
    shipmentUlid,
    referenceNo,
    confirmation,
    canReview,
}: {
    shipmentUlid: string;
    referenceNo: string;
    confirmation: PendingReceiptConfirmation;
    canReview: boolean;
}) {
    const [verifying, setVerifying] = useState(false);
    const [rejecting, setRejecting] = useState(false);
    const error = usePage().props.errors?.confirmation as string | undefined;
    const params = [shipmentUlid, confirmation.id];

    const verify = () => {
        setVerifying(true);
        router.post(route('internal.pengiriman.konfirmasi.verifikasi', params), {}, { preserveScroll: true, onFinish: () => setVerifying(false) });
    };

    return (
        <section
            className="border-primary/30 bg-primary-soft/40 flex flex-col gap-4 rounded-2xl border p-4 md:p-5"
            aria-labelledby="receipt-confirmation-title"
        >
            <div className="flex items-start gap-3">
                <span className="bg-primary text-on-primary flex size-10 shrink-0 items-center justify-center rounded-xl" aria-hidden="true">
                    <PackageIcon className="size-5" />
                </span>
                <div className="min-w-0 flex-1">
                    <h2 id="receipt-confirmation-title" className="text-title-md text-on-surface">
                        Talent mengonfirmasi barang sudah diterima
                    </h2>
                    <p className="text-body-md text-on-surface-variant">
                        {confirmation.by ?? 'Talent'} · dikirim {formatDateTime(confirmation.confirmed_at)}
                    </p>
                </div>
            </div>

            <dl className="grid gap-3 sm:grid-cols-[auto_minmax(0,1fr)] sm:gap-x-8">
                <div>
                    <dt className="text-label-md text-on-surface-variant">Tanggal diterima</dt>
                    <dd className="text-title-sm text-on-surface">{formatDate(confirmation.received_at)}</dd>
                </div>
                <div className="min-w-0">
                    <dt className="text-label-md text-on-surface-variant">Catatan talent</dt>
                    <dd className="text-body-md text-on-surface whitespace-pre-line">
                        {confirmation.note ?? <span className="text-on-surface-variant">Tidak ada catatan</span>}
                    </dd>
                </div>
            </dl>

            {confirmation.photo && (
                <a
                    href={confirmation.photo.url}
                    target="_blank"
                    rel="noopener noreferrer"
                    className="border-outline-variant bg-surface hover:bg-surface-container-low flex max-w-sm items-center gap-3 rounded-xl border p-2 pr-3"
                >
                    <img src={confirmation.photo.url} alt="Foto penerimaan dari talent" className="size-14 rounded-lg object-cover" />
                    <span className="min-w-0 flex-1">
                        <span className="text-title-sm text-on-surface flex items-center gap-1.5">
                            <ImageIcon className="size-4" aria-hidden="true" />
                            Foto penerimaan
                        </span>
                        <span className="text-body-sm text-on-surface-variant block truncate">{confirmation.photo.original_name}</span>
                    </span>
                </a>
            )}

            {!confirmation.can_verify && (
                <p className="text-body-md text-on-surface-variant">
                    Status pengiriman bukan lagi Dalam pengiriman, jadi konfirmasi ini tidak bisa diverifikasi langsung. Ubah status secara manual
                    atau tolak konfirmasinya.
                </p>
            )}
            <InputError message={error} />

            {canReview && (
                <div className="flex flex-col gap-2 sm:flex-row">
                    {confirmation.can_verify && (
                        <Button onClick={verify} disabled={verifying}>
                            {verifying ? <CircleNotchIcon className="animate-spin" /> : <CheckIcon />}
                            Verifikasi, tandai Diterima
                        </Button>
                    )}
                    <Button variant="outline" onClick={() => setRejecting(true)} disabled={verifying}>
                        <XIcon />
                        Tolak
                    </Button>
                </div>
            )}

            <ReasonDialog
                open={rejecting}
                onClose={() => setRejecting(false)}
                url={route('internal.pengiriman.konfirmasi.tolak', params)}
                title="Tolak konfirmasi terima?"
                description={
                    <>
                        {referenceNo} · diterima {formatDate(confirmation.received_at)}
                    </>
                }
                warning="Foto dari talent ikut dihapus. Talent mendapat notifikasi beserta alasannya dan dapat mengirim konfirmasi ulang."
                label="Alasan penolakan"
                placeholder="mis. resi di ekspedisi masih menunjukkan paket di gudang"
                confirmLabel="Tolak konfirmasi"
            />
        </section>
    );
}
