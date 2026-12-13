import { FilterSelect } from '@/components/internal/list-filter-controls';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { NativeSelect } from '@/components/ui/native-select';
import { type Option } from '@/types';
import { router } from '@inertiajs/react';
import { ArrowCounterClockwiseIcon } from '@phosphor-icons/react';
import { useState } from 'react';

export interface DashboardFilterValues {
    dari: string;
    sampai: string;
    campaign: string;
    pic: string;
}

function iso(date: Date): string {
    const pad = (n: number) => String(n).padStart(2, '0');
    return `${date.getFullYear()}-${pad(date.getMonth() + 1)}-${pad(date.getDate())}`;
}

function presets(now = new Date()): { key: string; label: string; dari: string; sampai: string }[] {
    const y = now.getFullYear();
    const m = now.getMonth();
    return [
        { key: 'bulan-ini', label: 'Bulan ini', dari: iso(new Date(y, m, 1)), sampai: iso(new Date(y, m + 1, 0)) },
        { key: 'bulan-lalu', label: 'Bulan lalu', dari: iso(new Date(y, m - 1, 1)), sampai: iso(new Date(y, m, 0)) },
        { key: '3-bulan', label: '3 bulan terakhir', dari: iso(new Date(y, m - 2, 1)), sampai: iso(new Date(y, m + 1, 0)) },
        { key: 'tahun-ini', label: 'Tahun ini', dari: iso(new Date(y, 0, 1)), sampai: iso(new Date(y, 11, 31)) },
    ];
}

/**
 * Filter periode, campaign, dan PIC untuk dashboard (FR-DSH-05) dan laporan.
 * Nilai disimpan di URL agar bisa dibagikan dan bertahan saat halaman dimuat ulang.
 */
export default function DashboardFilterBar({
    filters,
    campaigns,
    pics,
    routeName = 'internal.dashboard',
    idPrefix = 'dashboard',
}: {
    filters: DashboardFilterValues;
    campaigns: Option[];
    pics: Option[];
    /** Halaman tujuan saat filter berubah. */
    routeName?: string;
    idPrefix?: string;
}) {
    const options = presets();
    const matched = options.find((p) => p.dari === filters.dari && p.sampai === filters.sampai);
    const [custom, setCustom] = useState(!matched);
    const isDefault = matched?.key === 'bulan-ini' && !filters.campaign && !filters.pic;

    const apply = (next: Partial<DashboardFilterValues>) => {
        const merged = { ...filters, ...next };
        const params = Object.fromEntries(Object.entries(merged).filter(([, v]) => v !== ''));
        router.get(route(routeName), params, { preserveState: true, preserveScroll: true, replace: true });
    };

    const onPreset = (key: string) => {
        if (key === 'kustom') {
            setCustom(true);
            return;
        }
        const preset = options.find((p) => p.key === key);
        if (preset) {
            setCustom(false);
            apply({ dari: preset.dari, sampai: preset.sampai });
        }
    };

    return (
        <div className="panel flex flex-col gap-3 p-4 md:flex-row md:flex-wrap md:items-center">
            <div className="md:w-48">
                <Label htmlFor={`${idPrefix}-periode`} className="sr-only">
                    Periode
                </Label>
                <NativeSelect
                    id={`${idPrefix}-periode`}
                    value={custom ? 'kustom' : (matched?.key ?? 'kustom')}
                    onChange={(e) => onPreset(e.target.value)}
                >
                    {options.map((p) => (
                        <option key={p.key} value={p.key}>
                            {p.label}
                        </option>
                    ))}
                    <option value="kustom">Rentang tanggal…</option>
                </NativeSelect>
            </div>

            {custom && (
                <div className="grid grid-cols-2 gap-2 md:flex md:items-center">
                    <div>
                        <Label htmlFor={`${idPrefix}-dari`} className="sr-only">
                            Dari tanggal
                        </Label>
                        <Input
                            id={`${idPrefix}-dari`}
                            type="date"
                            value={filters.dari}
                            max={filters.sampai}
                            onChange={(e) => e.target.value && apply({ dari: e.target.value })}
                        />
                    </div>
                    <div>
                        <Label htmlFor={`${idPrefix}-sampai`} className="sr-only">
                            Sampai tanggal
                        </Label>
                        <Input
                            id={`${idPrefix}-sampai`}
                            type="date"
                            value={filters.sampai}
                            min={filters.dari}
                            onChange={(e) => e.target.value && apply({ sampai: e.target.value })}
                        />
                    </div>
                </div>
            )}

            <div className="grid grid-cols-2 gap-2 md:flex md:flex-1 md:justify-end [&>div]:min-w-0 md:[&>div]:w-56">
                <FilterSelect
                    id={`${idPrefix}-campaign`}
                    label="Campaign"
                    placeholder="Semua campaign"
                    value={filters.campaign}
                    options={campaigns}
                    onChange={(campaign) => apply({ campaign })}
                />
                <FilterSelect
                    id={`${idPrefix}-pic`}
                    label="PIC"
                    placeholder="Semua PIC"
                    value={filters.pic}
                    options={pics}
                    onChange={(pic) => apply({ pic })}
                />
            </div>

            {!isDefault && (
                <button
                    type="button"
                    onClick={() => {
                        setCustom(false);
                        router.get(route(routeName), {}, { preserveScroll: true, replace: true });
                    }}
                    className="text-label-md text-primary hover:text-primary-strong inline-flex items-center gap-1.5 self-start md:self-center"
                >
                    <ArrowCounterClockwiseIcon className="size-3.5" aria-hidden="true" />
                    Atur ulang
                </button>
            )}
        </div>
    );
}
