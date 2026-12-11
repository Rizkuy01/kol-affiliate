<?php

namespace App\Domain\Report\Reports;

use App\Domain\Campaign\Models\Campaign;
use App\Domain\Collaboration\Enums\CollaborationStatus;
use App\Domain\Collaboration\Enums\CollaborationType;
use App\Domain\Collaboration\Models\Collaboration;
use App\Domain\Dashboard\DashboardFilters;
use App\Domain\Export\ExportSheet;
use App\Domain\Export\Sheets\CollaborationSheet;
use App\Domain\Report\Report;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * RPT-01 Rekap kerja sama: jumlah per status, campaign, PIC, dan periode.
 * Periode memakai tanggal kesepakatan, atau tanggal dibuat bila kosong.
 */
class CollaborationReport extends Report
{
    public const DATE = 'COALESCE(agreement_date, DATE(created_at))';

    public function title(): string
    {
        return 'Rekap kerja sama';
    }

    public function data(): array
    {
        $byStatus = $this->countBy('status')->groupBy('status')->map->sum('total');
        $total = (int) $byStatus->sum();
        $open = collect(CollaborationStatus::cases())->filter->isOpen()->sum(fn (CollaborationStatus $s) => $byStatus[$s->value] ?? 0);

        return [
            'stats' => [
                'total' => $total,
                'open' => (int) $open,
                'completed' => (int) ($byStatus[CollaborationStatus::Completed->value] ?? 0),
                'cancelled' => (int) ($byStatus[CollaborationStatus::Cancelled->value] ?? 0),
                'kol' => $this->base()->where('type', CollaborationType::Kol->value)->count(),
                'affiliate' => $this->base()->where('type', CollaborationType::Affiliate->value)->count(),
            ],
            'statuses' => array_map(fn (CollaborationStatus $s) => [
                'value' => $s->value,
                'label' => $s->label(),
                'count' => (int) ($byStatus[$s->value] ?? 0),
                'href' => $this->url('internal.collaboration.index', ['status' => $s->value, ...$this->filters->linkParams(['campaign', 'pic'])]),
            ], CollaborationStatus::cases()),
            'byCampaign' => $this->byCampaign(),
            'byPic' => $this->byPic(),
            'series' => $this->series(),
            'grouping' => $this->filters->grouping(),
        ];
    }

    public function export(): ExportSheet
    {
        return CollaborationSheet::make($this->title(), $this->base()->orderByRaw(self::DATE)->orderBy('id'), $this->describedFilters());
    }

    /**
     * @return Builder<Collaboration>
     */
    private function base(): Builder
    {
        return $this->inPeriod($this->filters->scopeCollaboration(Collaboration::query()), self::DATE);
    }

    /**
     * @return Collection<int, object>
     */
    private function countBy(string ...$columns): Collection
    {
        return $this->base()->toBase()
            ->select(array_values(array_unique([...$columns, 'status'])))
            ->selectRaw('COUNT(*) as total')
            ->groupBy(array_values(array_unique([...$columns, 'status'])))
            ->get();
    }

    /**
     * Baris per kelompok: total, berjalan, selesai, batal.
     *
     * @param  Collection<int, object>  $rows
     * @return array{total: int, open: int, completed: int, cancelled: int}
     */
    private static function tally(Collection $rows): array
    {
        $count = fn (array $statuses) => (int) $rows->whereIn('status', array_map(fn (CollaborationStatus $s) => $s->value, $statuses))->sum('total');

        return [
            'total' => (int) $rows->sum('total'),
            'open' => $count(array_values(array_filter(CollaborationStatus::cases(), fn (CollaborationStatus $s) => $s->isOpen()))),
            'completed' => $count([CollaborationStatus::Completed]),
            'cancelled' => $count([CollaborationStatus::Cancelled]),
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function byCampaign(): array
    {
        $rows = $this->countBy('campaign_id')->groupBy(fn (object $r) => (int) $r->campaign_id);
        $campaigns = Campaign::query()->whereIn('id', $rows->keys()->filter())->get(['id', 'ulid', 'code', 'name'])->keyBy('id');

        return $rows->map(function (Collection $group, int $id) use ($campaigns) {
            $campaign = $campaigns->get($id);

            return [
                'key' => $campaign?->ulid ?? 'tanpa',
                'label' => $campaign?->name ?? 'Tanpa campaign',
                'sublabel' => $campaign?->code,
                'href' => $this->url('internal.collaboration.index', ['campaign' => $campaign ? $campaign->id : 'tanpa', 'pic' => $this->filters->picId]),
                ...self::tally($group),
            ];
        })->sortByDesc('total')->values()->all();
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function byPic(): array
    {
        $rows = $this->countBy('pic_user_id')->groupBy(fn (object $r) => (int) $r->pic_user_id);
        $users = User::query()->whereIn('id', $rows->keys())->pluck('name', 'id');

        return $rows->map(fn (Collection $group, int $id) => [
            'key' => (string) $id,
            'label' => $users[$id] ?? '—',
            'sublabel' => null,
            'href' => $this->url('internal.collaboration.index', ['pic' => $id, 'campaign' => $this->filters->campaignId]),
            ...self::tally($group),
        ])->sortByDesc('total')->values()->all();
    }

    /**
     * Kerja sama baru per minggu/bulan.
     *
     * @return list<array{start: string, end: string, value: int}>
     */
    private function series(): array
    {
        $dates = $this->base()->toBase()->selectRaw(self::DATE.' as day')->pluck('day');

        return array_map(fn (array $bucket) => [
            ...$bucket,
            'value' => $dates->filter(fn ($day) => DashboardFilters::inBucket($day, $bucket))->count(),
        ], $this->filters->buckets());
    }
}
