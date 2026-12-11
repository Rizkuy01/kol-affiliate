import DashboardFilterBar, { type DashboardFilterValues } from '@/components/internal/dashboard/dashboard-filter-bar';
import ExportMenu from '@/components/internal/report/export-menu';
import PageHeader from '@/components/page-header';
import InternalLayout from '@/layouts/internal-layout';
import { formatDate } from '@/lib/format';
import { type Option } from '@/types';
import { Head } from '@inertiajs/react';
import { type ReactNode } from 'react';

export interface ReportMeta {
    jenis: string;
    title: string;
    filters: ('periode' | 'campaign' | 'pic')[];
}

export interface ReportPageProps {
    report: ReportMeta;
    filters: DashboardFilterValues | null;
    filterOptions: { campaigns: Option[]; pics: Option[] } | null;
}

/**
 * Kerangka halaman laporan: judul, tombol export, filter periode/campaign/PIC,
 * dan catatan dasar perhitungan. Export memakai filter yang sama dengan layar.
 */
export default function ReportPage({
    report,
    filters,
    filterOptions,
    description,
    basis,
    exportParams = {},
    children,
}: ReportPageProps & {
    description: string;
    /** Penjelasan singkat dasar periode, mis. "Periode memakai tanggal kesepakatan". */
    basis?: string;
    /** Parameter tambahan di luar filter umum, mis. status. */
    exportParams?: Record<string, string>;
    children: ReactNode;
}) {
    const routeName = `internal.laporan.${report.jenis}`;

    return (
        <InternalLayout breadcrumbs={[{ title: 'Laporan' }, { title: report.title }]}>
            <Head title={report.title} />

            <PageHeader
                title={report.title}
                description={description}
                actions={<ExportMenu routeName={`${routeName}.export`} params={{ ...(filters ?? {}), ...exportParams }} />}
            />

            {filters && filterOptions && (
                <div className="flex flex-col gap-2">
                    <DashboardFilterBar
                        filters={filters}
                        campaigns={filterOptions.campaigns}
                        pics={filterOptions.pics}
                        routeName={routeName}
                        idPrefix="laporan"
                    />
                    <p className="text-body-sm text-on-surface-variant px-1">
                        {formatDate(filters.dari)} – {formatDate(filters.sampai)}
                        {basis && <> · {basis}</>}
                    </p>
                </div>
            )}

            {children}
        </InternalLayout>
    );
}
