import { useCopy } from '@/components/internal/shipment/awb-link';
import { PortalField } from '@/components/portal/portal-ui';
import ReceiptConfirmSheet from '@/components/portal/receipt-confirm-sheet';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { formatDate } from '@/lib/format';
import { type PortalShipment } from '@/types/portal';
import { ArrowSquareOutIcon, CheckIcon, CopyIcon, HourglassMediumIcon, PackageIcon, WarningCircleIcon } from '@phosphor-icons/react';
import { useState, type ReactNode } from 'react';

/** Kartu pengiriman di portal (FR-PTL-04): ekspedisi, resi + lacak, status, tanggal. */
export default function ShipmentCard({
    shipment,
    footer,
    showCampaign = false,
}: {
    shipment: PortalShipment;
    footer?: ReactNode;
    showCampaign?: boolean;
}) {
    const { copied, copy } = useCopy(shipment.awb_number);
    const totalItems = shipment.items.reduce((sum, item) => sum + item.quantity, 0);
    const [confirming, setConfirming] = useState(false);
    const confirmation = shipment.confirmation;

    return (
        <article className="panel flex flex-col gap-3.5 p-4">
            <div className="flex items-start gap-3">
                <span
                    className="bg-primary-soft text-on-primary-soft flex size-10 shrink-0 items-center justify-center rounded-xl"
                    aria-hidden="true"
                >
                    <PackageIcon className="size-5" />
                </span>
                <div className="min-w-0 flex-1">
                    <p className="text-title-sm text-on-surface">
                        {totalItems} barang{shipment.courier && <> · {shipment.courier}</>}
                    </p>
                    <p className="text-body-sm text-on-surface-variant truncate">
                        {showCampaign && shipment.collaboration.campaign ? `${shipment.collaboration.campaign} · ` : ''}
                        <span className="font-mono">{shipment.reference_no}</span>
                    </p>
                </div>
                <Badge variant={shipment.status.badge} className="shrink-0">
                    {shipment.status.label}
                </Badge>
            </div>

            <ul className="text-body-md text-on-surface flex flex-col gap-1">
                {shipment.items.map((item) => (
                    <li key={item.name} className="flex justify-between gap-3">
                        <span className="min-w-0">{item.name}</span>
                        <span className="text-on-surface-variant tabular shrink-0">× {item.quantity}</span>
                    </li>
                ))}
            </ul>

            <dl className="border-outline-variant/70 flex flex-col gap-1.5 border-t pt-3">
                {shipment.shipped_at && <PortalField label="Dikirim">{formatDate(shipment.shipped_at)}</PortalField>}
                {shipment.estimated_arrival && !shipment.received_at && (
                    <PortalField label="Perkiraan tiba">{formatDate(shipment.estimated_arrival)}</PortalField>
                )}
                {shipment.received_at && <PortalField label="Diterima">{formatDate(shipment.received_at)}</PortalField>}
                <PortalField label="Nomor resi">
                    {shipment.awb_number ? (
                        <span className="font-mono">{shipment.awb_number}</span>
                    ) : (
                        <span className="text-on-surface-variant">Belum ada</span>
                    )}
                </PortalField>
            </dl>

            {shipment.awb_number && (
                <div className="grid grid-cols-2 gap-2">
                    <Button variant="outline" className="h-11" onClick={copy}>
                        {copied ? <CheckIcon className="text-success" /> : <CopyIcon />}
                        {copied ? 'Resi disalin' : 'Salin resi'}
                    </Button>
                    {shipment.tracking ? (
                        <Button variant="outline" className="h-11" asChild>
                            <a
                                href={shipment.tracking.url}
                                target="_blank"
                                rel="noopener noreferrer"
                                onClick={shipment.tracking.direct ? undefined : copy}
                            >
                                <ArrowSquareOutIcon />
                                Lacak paket
                            </a>
                        </Button>
                    ) : (
                        <span />
                    )}
                </div>
            )}
            {shipment.tracking && !shipment.tracking.direct && (
                <p className="text-body-sm text-on-surface-variant -mt-1">
                    Saat melacak, resi disalin otomatis. Tempel di kolom lacak situs {shipment.courier ?? 'ekspedisi'}.
                </p>
            )}

            {confirmation?.status === 'pending' && (
                <div className="bg-primary-soft text-on-primary-soft flex gap-2.5 rounded-xl px-3.5 py-3" role="status">
                    <HourglassMediumIcon className="mt-0.5 size-4 shrink-0" aria-hidden="true" />
                    <p className="text-body-md">Konfirmasi terkirim (diterima {formatDate(confirmation.received_at)}). Menunggu dicek tim.</p>
                </div>
            )}
            {confirmation?.status === 'rejected' && shipment.can_confirm && (
                <div className="bg-warning-container text-on-warning-container flex gap-2.5 rounded-xl px-3.5 py-3">
                    <WarningCircleIcon className="mt-0.5 size-4 shrink-0" aria-hidden="true" />
                    <div className="text-body-md min-w-0">
                        <p className="font-medium">Konfirmasi sebelumnya belum bisa diterima tim</p>
                        {confirmation.review_note && <p className="whitespace-pre-line">{confirmation.review_note}</p>}
                    </div>
                </div>
            )}
            {shipment.can_confirm && (
                <>
                    <Button className="h-12 text-base" onClick={() => setConfirming(true)}>
                        <PackageIcon />
                        {confirmation?.status === 'rejected' ? 'Konfirmasi ulang' : 'Paket sudah diterima'}
                    </Button>
                    <ReceiptConfirmSheet shipment={shipment} open={confirming} onClose={() => setConfirming(false)} />
                </>
            )}

            {footer}
        </article>
    );
}
