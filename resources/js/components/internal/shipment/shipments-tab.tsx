import ClickableRow from '@/components/internal/clickable-row';
import AwbLink from '@/components/internal/shipment/awb-link';
import ShipmentFormDialog from '@/components/internal/shipment/shipment-form-dialog';
import SectionCard from '@/components/section-card';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { formatDate, formatNumber } from '@/lib/format';
import { type Collaboration } from '@/types/collaboration';
import { type ProductAllocation } from '@/types/product';
import { type ShipmentFormOptions, type ShipmentSummary } from '@/types/shipment';
import { Link } from '@inertiajs/react';
import { ChevronRight, Info, Plus, Truck } from 'lucide-react';
import { useState } from 'react';

type Props = {
    collaboration: Collaboration;
    shipments: ShipmentSummary[];
    allocations: ProductAllocation[];
    formOptions: ShipmentFormOptions | null;
    canCreate: boolean;
};

/** Tab Pengiriman pada detail kerja sama (FR-SHP-01): daftar pengiriman dan sisa produk yang belum dikirim. */
export default function ShipmentsTab({ collaboration, shipments, allocations, formOptions, canCreate }: Props) {
    const [creating, setCreating] = useState(false);

    const allocated = allocations.reduce((sum, a) => sum + a.quantity, 0);
    const shipped = allocations.reduce((sum, a) => sum + a.shipped_quantity, 0);
    const remaining = allocated - shipped;
    const status = collaboration.status.value;
    const blockedReason =
        status === 'draft'
            ? 'Pengiriman dapat dibuat setelah kerja sama Disepakati.'
            : status === 'on_hold'
              ? 'Kerja sama sedang ditunda; pengiriman baru tidak dapat dibuat.'
              : null;
    const suggestStart = status === 'agreed' && shipments.some((s) => s.status.value === 'in_transit' || s.status.value === 'delivered');

    return (
        <SectionCard
            title="Pengiriman"
            icon={Truck}
            tone="sky"
            description={
                allocated > 0
                    ? `${formatNumber(shipped)} dari ${formatNumber(allocated)} unit sudah masuk pengiriman${remaining > 0 ? ` · ${formatNumber(remaining)} belum dikirim` : ''}.`
                    : 'Produk yang dialokasikan dapat dikirim dalam satu atau beberapa pengiriman.'
            }
            action={
                canCreate && formOptions ? (
                    <Button size="sm" onClick={() => setCreating(true)} disabled={remaining <= 0}>
                        <Plus />
                        Buat pengiriman
                    </Button>
                ) : undefined
            }
        >
            <div className="flex flex-col gap-4">
                {suggestStart && (
                    <p className="bg-primary-soft/60 text-on-surface text-body-md flex gap-2.5 rounded-xl px-4 py-3">
                        <Info className="text-primary mt-0.5 size-4 shrink-0" aria-hidden="true" />
                        Barang sudah dikirim, tetapi kerja sama masih berstatus Disepakati. Ubah ke Berjalan melalui tombol status di atas bila kerja
                        sama sudah dimulai.
                    </p>
                )}
                {blockedReason && shipments.length === 0 && <p className="text-body-md text-on-surface-variant">{blockedReason}</p>}
                {canCreate && allocated === 0 && (
                    <p className="text-body-md text-on-surface-variant">Tambahkan produk di tab Produk sebelum membuat pengiriman.</p>
                )}

                {shipments.length === 0 ? (
                    !blockedReason && (
                        <div className="border-outline-variant text-body-md text-on-surface-variant rounded-xl border border-dashed px-4 py-8 text-center">
                            Belum ada pengiriman untuk kerja sama ini.
                        </div>
                    )
                ) : (
                    <>
                        <div className="border-outline-variant hidden overflow-hidden rounded-xl border md:block">
                            <div className="overflow-x-auto">
                                <table className="w-full text-left">
                                    <thead className="bg-surface-container-low/60 border-outline-variant border-b">
                                        <tr className="text-label-sm text-outline tracking-wider uppercase">
                                            <th scope="col" className="px-4 py-3 font-semibold">
                                                Pengiriman
                                            </th>
                                            <th scope="col" className="px-4 py-3 font-semibold">
                                                Ekspedisi & resi
                                            </th>
                                            <th scope="col" className="px-4 py-3 font-semibold">
                                                Barang
                                            </th>
                                            <th scope="col" className="px-4 py-3 font-semibold whitespace-nowrap">
                                                Dikirim
                                            </th>
                                            <th scope="col" className="px-4 py-3">
                                                <span className="sr-only">Aksi</span>
                                            </th>
                                        </tr>
                                    </thead>
                                    <tbody className="divide-outline-variant/60 divide-y">
                                        {shipments.map((shipment) => (
                                            <ClickableRow
                                                key={shipment.ulid}
                                                href={route('internal.pengiriman.show', shipment.ulid)}
                                                className="text-body-md align-top"
                                            >
                                                <td className="px-4 py-3">
                                                    <Link
                                                        href={route('internal.pengiriman.show', shipment.ulid)}
                                                        className="text-title-sm text-on-surface hover:text-primary font-mono"
                                                    >
                                                        {shipment.reference_no}
                                                    </Link>
                                                    <div className="mt-1 flex flex-wrap gap-1.5">
                                                        <StatusBadges shipment={shipment} />
                                                    </div>
                                                </td>
                                                <td className="px-4 py-3">
                                                    <p className="text-on-surface">{shipment.courier}</p>
                                                    <AwbLink
                                                        awb={shipment.awb_number}
                                                        tracking={shipment.tracking}
                                                        courier={shipment.courier}
                                                        className="text-body-sm"
                                                    />
                                                </td>
                                                <td className="text-on-surface px-4 py-3">
                                                    <ItemList items={shipment.items} />
                                                </td>
                                                <td className="text-on-surface tabular px-4 py-3 whitespace-nowrap">
                                                    {formatDate(shipment.shipped_at)}
                                                    {shipment.received_at && (
                                                        <span className="text-body-sm text-on-surface-variant block">
                                                            Diterima {formatDate(shipment.received_at)}
                                                        </span>
                                                    )}
                                                </td>
                                                <td className="px-4 py-3 text-right">
                                                    <ChevronRight className="text-on-surface-variant ml-auto size-4" aria-hidden="true" />
                                                </td>
                                            </ClickableRow>
                                        ))}
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        <ul className="flex flex-col gap-2 md:hidden">
                            {shipments.map((shipment) => (
                                <li key={shipment.ulid}>
                                    <Link
                                        href={route('internal.pengiriman.show', shipment.ulid)}
                                        className="border-outline-variant hover:bg-surface-container-low/60 flex flex-col gap-1.5 rounded-xl border px-4 py-3"
                                    >
                                        <span className="flex items-center justify-between gap-2">
                                            <span className="text-title-sm text-on-surface font-mono">{shipment.reference_no}</span>
                                            <ChevronRight className="text-on-surface-variant size-4" aria-hidden="true" />
                                        </span>
                                        <span className="flex flex-wrap gap-1.5">
                                            <StatusBadges shipment={shipment} />
                                        </span>
                                        <span className="text-body-sm text-on-surface-variant">
                                            {shipment.courier}
                                            {shipment.awb_number && <span className="font-mono"> · {shipment.awb_number}</span>}
                                        </span>
                                        <span className="text-body-sm text-on-surface">
                                            <ItemList items={shipment.items} />
                                        </span>
                                    </Link>
                                </li>
                            ))}
                        </ul>
                    </>
                )}
            </div>

            {formOptions && (
                <ShipmentFormDialog open={creating} onClose={() => setCreating(false)} options={formOptions} collaborationUlid={collaboration.ulid} />
            )}
        </SectionCard>
    );
}

export function StatusBadges({ shipment }: { shipment: Pick<ShipmentSummary, 'status' | 'is_stuck' | 'stuck_days' | 'awaiting_confirmation'> }) {
    return (
        <>
            <Badge variant={shipment.status.badge} dot>
                {shipment.status.label}
            </Badge>
            {shipment.is_stuck && (
                <Badge variant="warning" title={`Status tidak berubah selama ${shipment.stuck_days} hari`}>
                    Macet {shipment.stuck_days} hari
                </Badge>
            )}
            {shipment.awaiting_confirmation && (
                <Badge variant="secondary" title="Talent sudah mengonfirmasi diterima di portal">
                    Menunggu verifikasi
                </Badge>
            )}
        </>
    );
}

function ItemList({ items }: { items: ShipmentSummary['items'] }) {
    return (
        <>
            {items.map((item, index) => (
                <span key={index} className="block">
                    {item.name} <span className="text-on-surface-variant tabular">× {item.quantity}</span>
                </span>
            ))}
        </>
    );
}
