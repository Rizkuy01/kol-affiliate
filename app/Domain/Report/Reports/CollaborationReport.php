<?php

namespace App\Domain\Report\Reports;

use App\Domain\Campaign\Models\Campaign;
use App\Domain\Collaboration\Enums\CollaborationStatus;
use App\Domain\Collaboration\Enums\CollaborationType;
use App\Domain\Collaboration\Models\Collaboration;
use App\Domain\Content\Enums\DeliverableStatus;
use App\Domain\Dashboard\DashboardFilters;
use App\Domain\Export\ExportColumn;
use App\Domain\Export\ExportSheet;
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
        return new ExportSheet(
            $this->title(),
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
            $this->base()
                ->with(['talent:id,name', 'campaign:id,code,name', 'pic:id,name'])
                ->withCount(['allocations', 'deliverables', 'deliverables as published_count' => fn (Builder $q) => $q->where('status', DeliverableStatus::Published->value)])
                ->orderByRaw(self::DATE)
                ->orderBy('id'),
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
            $this->describedFilters(),
        );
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
