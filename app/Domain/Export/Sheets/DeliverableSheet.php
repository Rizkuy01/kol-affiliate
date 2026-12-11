<?php

namespace App\Domain\Export\Sheets;

use App\Domain\Content\Enums\DeliverableStatus;
use App\Domain\Content\Models\Deliverable;
use App\Domain\Export\ExportColumn;
use App\Domain\Export\ExportSheet;
use Carbon\CarbonImmutable;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Builder;

/** Kolom export konten, dipakai daftar konten dan laporan penyelesaian konten (RPT-04). */
final class DeliverableSheet
{
    /**
     * @param  Builder<Deliverable>  $query  Sudah terfilter dan terurut.
     * @param  array<string, string>  $filters
     */
    public static function make(string $title, Builder $query, array $filters): ExportSheet
    {
        return new ExportSheet(
            $title,
            [
                ExportColumn::text('title', 'Judul konten', 32),
                ExportColumn::text('collaboration', 'No. kerja sama', 16),
                ExportColumn::text('talent', 'Talent', 26),
                ExportColumn::text('campaign', 'Campaign', 26),
                ExportColumn::text('pic', 'PIC', 20),
                ExportColumn::text('platform', 'Platform', 14),
                ExportColumn::text('format', 'Format', 14),
                ExportColumn::text('status', 'Status', 16),
                ExportColumn::date('deadline', 'Deadline'),
                ExportColumn::date('published_at', 'Tanggal tayang'),
                ExportColumn::text('timeliness', 'Ketepatan waktu', 16),
                ExportColumn::number('days_late', 'Terlambat (hari)', 14),
                ExportColumn::text('content_url', 'Link konten', 40),
            ],
            $query->with([
                'collaboration:id,reference_no,talent_id,campaign_id,pic_user_id',
                'collaboration.talent' => fn ($q) => $q->withTrashed()->select('id', 'name'),
                'collaboration.campaign:id,name', 'collaboration.pic:id,name', 'platform:id,name', 'contentFormat:id,name',
            ]),
            fn (Deliverable $d) => [
                'title' => $d->title,
                'collaboration' => $d->collaboration?->reference_no,
                'talent' => $d->collaboration?->talent?->name,
                'campaign' => $d->collaboration?->campaign?->name,
                'pic' => $d->collaboration?->pic?->name,
                'platform' => $d->platform?->name,
                'format' => $d->contentFormat?->name,
                'status' => $d->status->label(),
                'deadline' => $d->deadline,
                'published_at' => $d->published_at,
                'timeliness' => self::timeliness($d),
                'days_late' => self::daysLate($d),
                'content_url' => $d->content_url,
            ],
            $filters,
        );
    }

    public static function timeliness(Deliverable $d): ?string
    {
        if ($d->status === DeliverableStatus::Published && $d->published_at) {
            return self::days($d->deadline, $d->published_at) <= 0 ? 'Tepat waktu' : 'Terlambat';
        }

        if ($d->status->isFinal()) {
            return null;
        }

        return self::days($d->deadline, Deliverable::today()) > 0 ? 'Lewat deadline' : 'Belum jatuh tempo';
    }

    /** Hari keterlambatan: tayang setelah deadline, atau belum tayang padahal deadline lewat. */
    public static function daysLate(Deliverable $d): ?int
    {
        $until = $d->status === DeliverableStatus::Published ? $d->published_at : ($d->status->isFinal() ? null : Deliverable::today());
        $days = $until ? self::days($d->deadline, $until) : 0;

        return $days > 0 ? $days : null;
    }

    private static function days(DateTimeInterface $from, DateTimeInterface $to): int
    {
        return (int) CarbonImmutable::parse($from->format('Y-m-d'))->diffInDays(CarbonImmutable::parse($to->format('Y-m-d')), false);
    }
}
