import PaymentCard from '@/components/portal/payment-card';
import { PortalEmpty } from '@/components/portal/portal-ui';
import PortalLayout from '@/layouts/portal-layout';
import { formatRupiah } from '@/lib/format';
import { type PortalPayment } from '@/types/portal';
import { Head } from '@inertiajs/react';
import { WalletIcon } from '@phosphor-icons/react';

/** Pembayaran talent (FR-PTL-08): status per pengajuan dan termin. */
export default function PortalPayments({ payments, summary }: { payments: PortalPayment[]; summary: { total: number; paid: number } }) {
    const outstanding = Math.max(0, summary.total - summary.paid);

    return (
        <PortalLayout title="Pembayaran" heading>
            <Head title="Pembayaran" />

            {payments.length === 0 ? (
                <PortalEmpty
                    icon={WalletIcon}
                    title="Belum ada pembayaran"
                    text="Pengajuan pembayaran dari tim untuk kerja sama Anda akan tampil di sini."
                />
            ) : (
                <>
                    <section className="grid grid-cols-2 gap-2.5">
                        <div className="panel p-4">
                            <p className="text-label-md text-on-surface-variant">Sudah dibayar</p>
                            <p className="text-title-md text-success tabular mt-1 font-semibold">{formatRupiah(summary.paid)}</p>
                        </div>
                        <div className="panel p-4">
                            <p className="text-label-md text-on-surface-variant">Belum dibayar</p>
                            <p className="text-title-md text-on-surface tabular mt-1 font-semibold">{formatRupiah(outstanding)}</p>
                        </div>
                    </section>
                    <div className="flex flex-col gap-3">
                        {payments.map((payment) => (
                            <PaymentCard key={payment.ulid} payment={payment} />
                        ))}
                    </div>
                </>
            )}
        </PortalLayout>
    );
}
