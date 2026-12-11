<?php

namespace App\Domain\Report\Reports;

use App\Domain\Content\Enums\DeliverableStatus;
use App\Domain\Content\Models\Deliverable;
use App\Domain\Export\ExportColumn;
use App\Domain\Export\ExportSheet;
use App\Domain\MasterData\Models\Platform;
use App\Domain\Report\Report;
use Illuminate\Database\Eloquent\Builder;

/**
 * RPT-04 Penyelesaian konten: sebaran status, persentase tayang tepat waktu
 * (tanggal tayang ≤ deadline), dan daftar konten terlambat. Periode memakai deadline.
 */
class ContentReport extends Report
{
    public function title(): string
    {
        return 'Penyelesaian konten';
    }

    public function data(): array
    {
        $byStatus = $this->base()->toBase()->selectRaw('status, COUNT(*) as total')->groupBy('status')->pluck('total', 'status');
        $published = (int) ($byStatus[DeliverableStatus::Published->value] ?? 0);
        $onTime = $this->onTime()->count();
        $latePublished = $this->latePublished()->count();
        $overdue = $this->base()->overdue()->count();
        $filter = fn (array $extra) => $this->url('internal.konten.index', [...$extra, ...$this->filters->linkParams(['campaign', 'pic'])]);

        return [
            'stats' => [
                'total' => (int) $byStatus->sum(),
                'published' => $published,
                'on_time' => $onTime,
                'late_published' => $latePublished,
                'overdue' => $overdue,
                'open' => (int) collect(DeliverableStatus::openValues())->sum(fn (string $s) => $byStatus[$s] ?? 0),
                'cancelled' => (int) ($byStatus[DeliverableStatus::Cancelled->value] ?? 0),
                'on_time_rate' => self::ratio($onTime, $published),
            ],
            'statuses' => array_map(fn (DeliverableStatus $s) => [
                'value' => $s->value,
                'label' => $s->label(),
                'count' => (int) ($byStatus[$s->value] ?? 0),
                'href' => $filter(['status' => $s->value]),
            ], DeliverableStatus::cases()),
            'byPlatform' => $this->byPlatform(),
            'late' => [
                'rows' => $this->late()
                    ->with(['collaboration:id,talent_id', 'collaboration.talent:id,name', 'platform:id,name'])
                    ->orderBy('deadline')
                    ->limit(self::LIST_LIMIT)
                    ->get()
                    ->map(fn (Deliverable $d) => [
                        'ulid' => $d->ulid,
                        'title' => $d->title,
                        'talent' => $d->collaboration?->talent?->name,
                        'platform' => $d->platform?->name,
                        'deadline' => $d->deadline->toDateString(),
                        'published_at' => $d->published_at?->toDateString(),
                        'days_late' => self::daysLate($d),
                        'status_label' => $d->status->label(),
                        'status_badge' => $d->status->badge(),
                    ])->all(),
                'count' => $this->late()->count(),
                'overdue_href' => $filter(['penanda' => 'terlambat']),
            ],
        ];
    }

    public function export(): ExportSheet
    {
        return new ExportSheet(
            $this->title(),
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
            $this->base()
                ->with(['collaboration:id,reference_no,talent_id,campaign_id,pic_user_id', 'collaboration.talent:id,name', 'collaboration.campaign:id,name', 'collaboration.pic:id,name', 'platform:id,name', 'contentFormat:id,name'])
                ->orderBy('deadline')
                ->orderBy('id'),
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
            $this->describedFilters(),
        );
    }

    /**
     * @return Builder<Deliverable>
     */
    private function base(): Builder
    {
        return $this->inPeriod($this->filters->scopeRelated(Deliverable::query()), 'deadline');
    }

    /**
     * @return Builder<Deliverable>
     */
    private function onTime(): Builder
    {
        return $this->base()->where('status', DeliverableStatus::Published->value)->whereColumn('published_at', '<=', 'deadline');
    }

    /**
     * @return Builder<Deliverable>
     */
    private function latePublished(): Builder
    {
        return $this->base()->where('status', DeliverableStatus::Published->value)->whereColumn('published_at', '>', 'deadline');
    }

    /**
     * Tayang melewati deadline, atau belum tayang padahal deadline sudah lewat.
     *
     * @return Builder<Deliverable>
     */
    private function late(): Builder
    {
        return $this->base()->where(fn (Builder $q) => $q
            ->where(fn (Builder $p) => $p->where('status', DeliverableStatus::Published->value)->whereColumn('published_at', '>', 'deadline'))
            ->orWhere(fn (Builder $o) => $o->overdue()));
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function byPlatform(): array
    {
        $published = DeliverableStatus::Published->value;
        $rows = $this->base()->toBase()
            ->where('status', '!=', DeliverableStatus::Cancelled->value)
            ->select('platform_id')
            ->selectRaw('COUNT(*) as total')
            ->selectRaw('SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as published', [$published])
            ->selectRaw('SUM(CASE WHEN status = ? AND published_at <= deadline THEN 1 ELSE 0 END) as on_time', [$published])
            ->selectRaw('SUM(CASE WHEN status = ? AND published_at > deadline THEN 1 ELSE 0 END) as late_published', [$published])
            ->groupBy('platform_id')
            ->get();
        $overdue = $this->base()->overdue()->toBase()->selectRaw('platform_id, COUNT(*) as total')->groupBy('platform_id')->pluck('total', 'platform_id');
        $platforms = Platform::query()->whereIn('id', $rows->pluck('platform_id'))->pluck('name', 'id');

        return $rows->map(fn (object $r) => [
            'key' => (string) $r->platform_id,
            'label' => $platforms[$r->platform_id] ?? '—',
            'total' => (int) $r->total,
            'published' => (int) $r->published,
            'on_time' => (int) $r->on_time,
            'late' => (int) $r->late_published + (int) ($overdue[$r->platform_id] ?? 0),
            'on_time_rate' => self::ratio((int) $r->on_time, (int) $r->published),
        ])->sortByDesc('total')->values()->all();
    }

    private static function timeliness(Deliverable $d): ?string
    {
        if ($d->status === DeliverableStatus::Published && $d->published_at) {
            return self::daysBetween($d->deadline, $d->published_at) <= 0 ? 'Tepat waktu' : 'Terlambat';
        }

        if ($d->status->isFinal()) {
            return null;
        }

        return self::daysBetween($d->deadline, Deliverable::today()) > 0 ? 'Lewat deadline' : 'Belum jatuh tempo';
    }

    private static function daysLate(Deliverable $d): ?int
    {
        $until = $d->status === DeliverableStatus::Published ? $d->published_at : ($d->status->isFinal() ? null : Deliverable::today());

        $days = $until ? self::daysBetween($d->deadline, $until) : 0;

        return $days > 0 ? $days : null;
    }
}
