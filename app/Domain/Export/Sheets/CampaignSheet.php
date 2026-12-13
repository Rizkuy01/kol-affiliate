<?php

namespace App\Domain\Export\Sheets;

use App\Domain\Campaign\Models\Campaign;
use App\Domain\Collaboration\Enums\CollaborationStatus;
use App\Domain\Export\ExportColumn;
use App\Domain\Export\ExportSheet;
use Illuminate\Database\Eloquent\Builder;

/** Kolom export daftar campaign. */
final class CampaignSheet
{
    /**
     * @param  Builder<Campaign>  $query  Sudah terfilter dan terurut.
     * @param  array<string, string>  $filters
     */
    public static function make(Builder $query, array $filters): ExportSheet
    {
        return new ExportSheet(
            'Daftar campaign',
            [
                ExportColumn::text('code', 'Kode', 14),
                ExportColumn::text('name', 'Nama campaign', 30),
                ExportColumn::text('status', 'Status', 11),
                ExportColumn::date('start_date', 'Mulai'),
                ExportColumn::date('end_date', 'Selesai'),
                ExportColumn::text('pic', 'PIC', 20),
                ExportColumn::number('collaborations', 'Kerja sama', 11),
                ExportColumn::text('objective', 'Tujuan', 40),
                ExportColumn::text('description', 'Deskripsi', 40),
            ],
            $query->with('pic:id,name')->withCount([
                'collaborations' => fn (Builder $q) => $q->where('status', '!=', CollaborationStatus::Cancelled->value),
            ]),
            fn (Campaign $c) => [
                'code' => $c->code,
                'name' => $c->name,
                'status' => $c->status->label(),
                'start_date' => $c->start_date,
                'end_date' => $c->end_date,
                'pic' => $c->pic?->name,
                'collaborations' => $c->collaborations_count,
                'objective' => $c->objective,
                'description' => $c->description,
            ],
            $filters,
        );
    }
}
