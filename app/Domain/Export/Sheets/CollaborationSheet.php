<?php

namespace App\Domain\Export\Sheets;

use App\Domain\Collaboration\Models\Collaboration;
use App\Domain\Content\Enums\DeliverableStatus;
use App\Domain\Export\ExportColumn;
use App\Domain\Export\ExportSheet;
use Illuminate\Database\Eloquent\Builder;

/** Kolom export kerja sama, dipakai daftar kerja sama dan rekap kerja sama (RPT-01). */
final class CollaborationSheet
{
    /**
     * @param  Builder<Collaboration>  $query  Sudah terfilter dan terurut.
     * @param  array<string, string>  $filters
     */
    public static function make(string $title, Builder $query, array $filters): ExportSheet
    {
        return new ExportSheet(
            $title,
            [
                ExportColumn::text('reference_no', 'No. referensi', 16),
                ExportColumn::text('talent', 'Talent', 26),
                ExportColumn::text('type', 'Jenis', 10),
                ExportColumn::text('campaign_code', 'Kode campaign', 14),
                ExportColumn::text('campaign', 'Campaign', 28),
                ExportColumn::text('pic', 'PIC', 20),
                ExportColumn::text('status', 'Status', 12),
                ExportColumn::date('agreement_date', 'Tanggal kesepakatan', 14),
                ExportColumn::number('allocations', 'Jenis produk', 10),
                ExportColumn::number('deliverables', 'Konten', 10),
                ExportColumn::number('published', 'Konten tayang', 12),
                ExportColumn::datetime('created_at', 'Dibuat'),
            ],
            $query
                ->with(['talent' => fn ($q) => $q->withTrashed()->select('id', 'name'), 'campaign:id,code,name', 'pic:id,name'])
                ->withCount(['allocations', 'deliverables', 'deliverables as published_count' => fn (Builder $q) => $q->where('status', DeliverableStatus::Published->value)]),
            fn (Collaboration $c) => [
                'reference_no' => $c->reference_no,
                'talent' => $c->talent?->name,
                'type' => $c->type->label(),
                'campaign_code' => $c->campaign?->code,
                'campaign' => $c->campaign?->name ?? 'Tanpa campaign',
                'pic' => $c->pic?->name,
                'status' => $c->status->label(),
                'agreement_date' => $c->agreement_date,
                'allocations' => $c->allocations_count,
                'deliverables' => $c->deliverables_count,
                'published' => $c->published_count,
                'created_at' => $c->created_at,
            ],
            $filters,
        );
    }
}
