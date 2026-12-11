import PaymentFormDialog from '@/components/internal/payment/payment-form-dialog';
import PaymentRequestList from '@/components/internal/payment/payment-request-list';
import SectionCard from '@/components/section-card';
import { Button } from '@/components/ui/button';
import { formatRupiah } from '@/lib/format';
import { type Collaboration } from '@/types/collaboration';
import { type PaymentFormOptions, type PaymentRequestSummary } from '@/types/payment';
import { Plus, Receipt } from 'lucide-react';
import { useState } from 'react';

type Props = {
    collaboration: Collaboration;
    requests: PaymentRequestSummary[];
    formOptions: PaymentFormOptions | null;
    canCreate: boolean;
};

/** Tab Pembayaran pada detail kerja sama (FR-PAY-01): pengajuan dan progres pembayarannya. */
export default function PaymentsTab({ collaboration, requests, formOptions, canCreate }: Props) {
    const [creating, setCreating] = useState(false);

    const active = requests.filter((r) => r.status.value !== 'cancelled');
    const total = active.reduce((sum, r) => sum + r.total_amount, 0);
    const paid = active.reduce((sum, r) => sum + r.paid_amount, 0);
    const status = collaboration.status.value;
    const blockedReason =
        status === 'draft'
            ? 'Pengajuan pembayaran dapat dibuat setelah kerja sama Disepakati.'
            : status === 'on_hold'
              ? 'Kerja sama sedang ditunda; pengajuan baru tidak dapat dibuat.'
              : status === 'completed' || status === 'cancelled'
                ? `Kerja sama sudah ${collaboration.status.label.toLowerCase()}; pengajuan baru tidak dapat dibuat.`
                : null;

    return (
        <SectionCard
            title="Pembayaran"
            icon={Receipt}
            tone="emerald"
            description={
                active.length > 0
                    ? `${formatRupiah(paid)} dari ${formatRupiah(total)} sudah dibayar Finance.`
                    : 'Pengajuan pembayaran ke talent. Kerja sama barter murni tidak wajib memiliki pengajuan.'
            }
            action={
                canCreate && formOptions ? (
                    <Button size="sm" onClick={() => setCreating(true)}>
                        <Plus />
                        Buat pengajuan
                    </Button>
                ) : undefined
            }
        >
            {requests.length === 0 ? (
                blockedReason ? (
                    <p className="text-body-md text-on-surface-variant">{blockedReason}</p>
                ) : (
                    <div className="border-outline-variant text-body-md text-on-surface-variant rounded-xl border border-dashed px-4 py-8 text-center">
                        Belum ada pengajuan pembayaran untuk kerja sama ini.
                    </div>
                )
            ) : (
                <div className="border-outline-variant overflow-hidden rounded-xl border [&_thead]:border-t-0 [&_ul]:border-y-0">
                    <PaymentRequestList requests={requests} />
                </div>
            )}

            {formOptions && (
                <PaymentFormDialog open={creating} onClose={() => setCreating(false)} options={formOptions} collaborationUlid={collaboration.ulid} />
            )}
        </SectionCard>
    );
}
