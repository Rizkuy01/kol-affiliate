import { Badge } from '@/components/ui/badge';
import { formatDate } from '@/lib/format';
import { cn } from '@/lib/utils';
import { type PortalCollaboration } from '@/types/portal';
import { Link } from '@inertiajs/react';
import { CaretRightIcon, PackageIcon, TruckIcon, VideoCameraIcon } from '@phosphor-icons/react';

/** Kartu kerja sama di daftar portal. */
export default function CollaborationCard({ collaboration }: { collaboration: PortalCollaboration }) {
    const { counts } = collaboration;

    return (
        <Link
            href={route('portal.kerja-sama.show', collaboration.ulid)}
            className={cn(
                'panel active:bg-surface-container-low flex flex-col gap-3 p-4 transition-colors',
                !collaboration.is_active && 'opacity-80',
            )}
        >
            <div className="flex items-start justify-between gap-3">
                <div className="min-w-0">
                    <p className="text-title-md text-on-surface">{collaboration.campaign ?? `Kerja sama ${collaboration.type}`}</p>
                    <p className="text-body-sm text-on-surface-variant">
                        <span className="font-mono">{collaboration.reference_no}</span> · {collaboration.type}
                        {collaboration.agreement_date && <> · {formatDate(collaboration.agreement_date)}</>}
                    </p>
                </div>
                <Badge variant={collaboration.status.badge} className="shrink-0">
                    {collaboration.status.label}
                </Badge>
            </div>
            <ul className="text-body-sm text-on-surface-variant flex flex-wrap gap-x-4 gap-y-1">
                <li className="inline-flex items-center gap-1.5">
                    <PackageIcon className="size-4" aria-hidden="true" />
                    {counts.products} produk
                </li>
                {counts.shipments_in_transit > 0 && (
                    <li className="text-on-primary-soft inline-flex items-center gap-1.5 font-medium">
                        <TruckIcon className="size-4" aria-hidden="true" />
                        {counts.shipments_in_transit} dalam pengiriman
                    </li>
                )}
                {counts.deliverables > 0 && (
                    <li className="inline-flex items-center gap-1.5">
                        <VideoCameraIcon className="size-4" aria-hidden="true" />
                        {counts.deliverables_published}/{counts.deliverables} konten tayang
                    </li>
                )}
            </ul>
            <span className="text-label-lg text-primary flex items-center justify-between">
                Lihat detail
                <CaretRightIcon className="size-4" aria-hidden="true" />
            </span>
        </Link>
    );
}
