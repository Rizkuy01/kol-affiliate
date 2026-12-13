import DeliverableCard from '@/components/portal/deliverable-card';
import PaymentCard from '@/components/portal/payment-card';
import { PortalEmpty, PortalField } from '@/components/portal/portal-ui';
import ShipmentCard from '@/components/portal/shipment-card';
import { Badge } from '@/components/ui/badge';
import PortalLayout from '@/layouts/portal-layout';
import { formatDate, formatRupiah } from '@/lib/format';
import { cn } from '@/lib/utils';
import { type PortalCollaboration, type PortalDeliverable, type PortalPayment, type PortalProduct, type PortalShipment } from '@/types/portal';
import { Head } from '@inertiajs/react';
import { ChatTextIcon, ImageBrokenIcon, TruckIcon, VideoCameraIcon, WalletIcon } from '@phosphor-icons/react';
import { useState } from 'react';

interface Props {
    collaboration: PortalCollaboration;
    products: PortalProduct[];
    shipments: PortalShipment[];
    deliverables: PortalDeliverable[];
    payments: PortalPayment[];
}

type Tab = 'ringkasan' | 'pengiriman' | 'konten' | 'pembayaran';
const TABS: Tab[] = ['ringkasan', 'pengiriman', 'konten', 'pembayaran'];

/** Detail kerja sama di portal (FR-PTL-03): produk, catatan, pengiriman, konten, pembayaran. */
export default function PortalCollaborationShow({ collaboration, products, shipments, deliverables, payments }: Props) {
    const [tab, setTab] = useState<Tab>(() => {
        const requested = typeof window === 'undefined' ? null : new URLSearchParams(window.location.search).get('tab');
        return requested && TABS.includes(requested as Tab) ? (requested as Tab) : 'ringkasan';
    });

    const tabs: { value: Tab; label: string; count?: number }[] = [
        { value: 'ringkasan', label: 'Ringkasan' },
        { value: 'pengiriman', label: 'Pengiriman', count: shipments.length },
        { value: 'konten', label: 'Konten', count: deliverables.length },
        { value: 'pembayaran', label: 'Pembayaran', count: payments.length },
    ];
    const totalValue = products.reduce((sum, product) => sum + product.total_value, 0);
    const title = collaboration.campaign ?? `Kerja sama ${collaboration.type}`;

    return (
        <PortalLayout title="Detail kerja sama" back={route('portal.kerja-sama')}>
            <Head title={title} />

            <section className="panel flex flex-col gap-2 p-4">
                <div className="flex items-start justify-between gap-3">
                    <h1 className="text-headline-sm text-on-surface min-w-0">{title}</h1>
                    <Badge variant={collaboration.status.badge} className="mt-1 shrink-0">
                        {collaboration.status.label}
                    </Badge>
                </div>
                <p className="text-body-sm text-on-surface-variant">
                    <span className="font-mono">{collaboration.reference_no}</span> · {collaboration.type}
                    {collaboration.agreement_date && <> · disepakati {formatDate(collaboration.agreement_date)}</>}
                </p>
            </section>

            {/* Tab menempel di bawah header saat menggulir. */}
            <div className="bg-surface sticky top-14 z-10 -mx-4 px-4 py-2">
                <div role="tablist" aria-label="Bagian kerja sama" className="bg-surface-container grid grid-cols-4 gap-1 rounded-xl p-1">
                    {tabs.map((item) => {
                        const active = item.value === tab;
                        return (
                            <button
                                key={item.value}
                                type="button"
                                role="tab"
                                aria-selected={active}
                                onClick={() => setTab(item.value)}
                                className={cn(
                                    'text-label-md relative min-h-11 rounded-lg px-1 whitespace-nowrap transition-colors',
                                    active ? 'bg-surface-container-lowest text-on-surface shadow-sm' : 'text-on-surface-variant',
                                )}
                            >
                                {item.label}
                                {item.count ? (
                                    <span className="bg-primary text-label-sm text-on-primary absolute -top-1 -right-0.5 flex h-4 min-w-4 items-center justify-center rounded-full px-1 leading-none">
                                        {item.count}
                                    </span>
                                ) : null}
                            </button>
                        );
                    })}
                </div>
            </div>

            {tab === 'ringkasan' && (
                <div className="flex flex-col gap-4">
                    {collaboration.notes_for_talent && (
                        <section className="bg-primary-soft/60 text-on-surface flex gap-3 rounded-2xl p-4">
                            <ChatTextIcon className="text-primary mt-0.5 size-5 shrink-0" aria-hidden="true" />
                            <div className="min-w-0">
                                <h2 className="text-title-sm">Catatan dari tim</h2>
                                <p className="text-body-md mt-1 whitespace-pre-line">{collaboration.notes_for_talent}</p>
                            </div>
                        </section>
                    )}

                    <section className="panel flex flex-col gap-3 p-4">
                        <div className="flex items-baseline justify-between gap-3">
                            <h2 className="text-title-md text-on-surface">Produk</h2>
                            {products.length > 0 && <p className="text-body-sm text-on-surface-variant tabular">Nilai {formatRupiah(totalValue)}</p>}
                        </div>
                        {products.length === 0 ? (
                            <p className="text-body-md text-on-surface-variant">Belum ada produk untuk kerja sama ini.</p>
                        ) : (
                            <ul className="divide-outline-variant/60 flex flex-col divide-y">
                                {products.map((product) => (
                                    <li key={product.id} className="flex items-center gap-3 py-2.5 first:pt-0 last:pb-0">
                                        {product.cover_url ? (
                                            <img src={product.cover_url} alt="" className="size-14 shrink-0 rounded-xl object-cover" loading="lazy" />
                                        ) : (
                                            <span
                                                className="bg-surface-container text-on-surface-variant flex size-14 shrink-0 items-center justify-center rounded-xl"
                                                aria-hidden="true"
                                            >
                                                <ImageBrokenIcon className="size-5" />
                                            </span>
                                        )}
                                        <div className="min-w-0 flex-1">
                                            <p className="text-title-sm text-on-surface">{product.name}</p>
                                            <p className="text-body-sm text-on-surface-variant tabular">
                                                {product.quantity} × {formatRupiah(product.unit_value)}
                                            </p>
                                        </div>
                                    </li>
                                ))}
                            </ul>
                        )}
                    </section>

                    <section className="panel p-4">
                        <h2 className="text-title-md text-on-surface">Ringkasan</h2>
                        <dl className="mt-3 flex flex-col gap-2">
                            <PortalField label="Pengiriman">
                                {shipments.length === 0 ? 'Belum ada' : `${shipments.length} paket`}
                                {collaboration.counts.shipments_in_transit > 0 && ` · ${collaboration.counts.shipments_in_transit} dalam perjalanan`}
                            </PortalField>
                            <PortalField label="Konten">
                                {collaboration.counts.deliverables === 0
                                    ? 'Belum ada'
                                    : `${collaboration.counts.deliverables_published} dari ${collaboration.counts.deliverables} tayang`}
                            </PortalField>
                            <PortalField label="Pembayaran">
                                {collaboration.counts.payment_total === 0
                                    ? 'Belum ada'
                                    : `${formatRupiah(collaboration.counts.payment_paid)} dari ${formatRupiah(collaboration.counts.payment_total)}`}
                            </PortalField>
                        </dl>
                    </section>
                </div>
            )}

            {tab === 'pengiriman' &&
                (shipments.length === 0 ? (
                    <PortalEmpty icon={TruckIcon} title="Belum ada pengiriman" text="Anda akan dikabari saat produk mulai dikirim." />
                ) : (
                    <div className="flex flex-col gap-3">
                        {shipments.map((shipment) => (
                            <ShipmentCard key={shipment.ulid} shipment={shipment} />
                        ))}
                    </div>
                ))}

            {tab === 'konten' &&
                (deliverables.length === 0 ? (
                    <PortalEmpty
                        icon={VideoCameraIcon}
                        title="Belum ada konten"
                        text="Daftar konten yang perlu dibuat akan tampil di sini beserta brief-nya."
                    />
                ) : (
                    <div className="flex flex-col gap-3">
                        {deliverables.map((deliverable) => (
                            <DeliverableCard key={deliverable.ulid} deliverable={deliverable} showCampaign={false} />
                        ))}
                    </div>
                ))}

            {tab === 'pembayaran' &&
                (payments.length === 0 ? (
                    <PortalEmpty icon={WalletIcon} title="Belum ada pembayaran" text="Pengajuan pembayaran dari tim akan tampil di sini." />
                ) : (
                    <div className="flex flex-col gap-3">
                        {payments.map((payment) => (
                            <PaymentCard key={payment.ulid} payment={payment} showCampaign={false} />
                        ))}
                    </div>
                ))}
        </PortalLayout>
    );
}
