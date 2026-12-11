<?php

namespace App\Domain\Report\Reports;

use App\Domain\Content\Enums\DeliverableStatus;
use App\Domain\Content\Models\Deliverable;
use App\Domain\Export\ExportSheet;
use App\Domain\Export\Sheets\DeliverableSheet;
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
                        'days_late' => DeliverableSheet::daysLate($d),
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
        return DeliverableSheet::make($this->title(), $this->base()->orderBy('deadline')->orderBy('id'), $this->describedFilters());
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
}
