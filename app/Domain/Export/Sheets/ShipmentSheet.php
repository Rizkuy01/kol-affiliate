<?php

namespace App\Domain\Export\Sheets;

use App\Domain\Export\ExportColumn;
use App\Domain\Export\ExportSheet;
use App\Domain\Shipment\Models\Shipment;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;

/** Kolom export pengiriman, dipakai daftar pengiriman dan laporan status pengiriman (RPT-03). */
final class ShipmentSheet
{
    /**
     * @param  Builder<Shipment>  $query  Sudah terfilter dan terurut.
     * @param  array<string, string>  $filters
     */
    public static function make(string $title, Builder $query, array $filters): ExportSheet
    {
        return new ExportSheet(
            $title,
            [
                ExportColumn::text('reference_no', 'No. pengiriman', 18),
                ExportColumn::text('collaboration', 'No. kerja sama', 16),
                ExportColumn::text('talent', 'Talent', 26),
                ExportColumn::text('campaign', 'Campaign', 26),
                ExportColumn::text('pic', 'PIC', 20),
                ExportColumn::text('courier', 'Ekspedisi', 14),
                ExportColumn::text('awb_number', 'No. resi', 20),
                ExportColumn::text('status', 'Status', 16),
                ExportColumn::text('stuck', 'Macet', 8),
                ExportColumn::number('items', 'Jumlah barang', 12),
                ExportColumn::date('shipped_at', 'Tanggal kirim'),
                ExportColumn::date('estimated_arrival', 'Estimasi tiba'),
                ExportColumn::date('received_at', 'Tanggal diterima'),
                ExportColumn::number('days', 'Lama kirim (hari)', 14),
                ExportColumn::text('recipient', 'Penerima', 22),
                ExportColumn::text('address', 'Alamat tujuan', 40),
                ExportColumn::datetime('last_status_changed_at', 'Status terakhir berubah'),
            ],
            $query
                ->with([
                    'collaboration:id,reference_no,talent_id,campaign_id,pic_user_id',
                    'collaboration.talent' => fn ($q) => $q->withTrashed()->select('id', 'name'),
                    'collaboration.campaign:id,name', 'collaboration.pic:id,name', 'courier:id,name',
                ])
                ->withSum('items', 'quantity'),
            fn (Shipment $s) => [
                'reference_no' => $s->reference_no,
                'collaboration' => $s->collaboration?->reference_no,
                'talent' => $s->collaboration?->talent?->name,
                'campaign' => $s->collaboration?->campaign?->name,
                'pic' => $s->collaboration?->pic?->name,
                'courier' => $s->courier?->name,
                'awb_number' => $s->awb_number,
                'status' => $s->status->label(),
                'stuck' => $s->isStuck() ? 'Ya' : '',
                'items' => (int) $s->items_sum_quantity,
                'shipped_at' => $s->shipped_at,
                'estimated_arrival' => $s->estimated_arrival,
                'received_at' => $s->received_at,
                'days' => $s->shipped_at && $s->received_at
                    ? max(0, (int) CarbonImmutable::parse($s->shipped_at->toDateString())->diffInDays(CarbonImmutable::parse($s->received_at->toDateString())))
                    : null,
                'recipient' => $s->recipient_name,
                'address' => $s->address_text,
                'last_status_changed_at' => $s->last_status_changed_at,
            ],
            $filters,
        );
    }
}
