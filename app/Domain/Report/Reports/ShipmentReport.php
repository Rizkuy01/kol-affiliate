<?php

namespace App\Domain\Report\Reports;

use App\Domain\Dashboard\DashboardFilters;
use App\Domain\Export\ExportSheet;
use App\Domain\Export\Sheets\ShipmentSheet;
use App\Domain\MasterData\Models\Courier;
use App\Domain\Report\Report;
use App\Domain\Shipment\Enums\ShipmentStatus;
use App\Domain\Shipment\Models\Shipment;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * RPT-03 Status pengiriman: sebaran status, daftar bermasalah, dan rata-rata lama
 * pengiriman (tanggal kirim → tanggal diterima). Periode memakai tanggal kirim,
 * atau tanggal dibuat untuk pengiriman yang belum dikirim.
 */
class ShipmentReport extends Report
{
    public const DATE = 'COALESCE(shipped_at, DATE(created_at))';

    public function title(): string
    {
        return 'Status pengiriman';
    }

    public function data(): array
    {
        $byStatus = $this->base()->toBase()->selectRaw('status, COUNT(*) as total')->groupBy('status')->pluck('total', 'status');
        $count = fn (ShipmentStatus ...$s) => (int) collect($s)->sum(fn (ShipmentStatus $x) => $byStatus[$x->value] ?? 0);
        $durations = $this->durations();
        $problems = $this->filters->scopeRelated(Shipment::query())->problem();

        return [
            'stats' => [
                'total' => (int) $byStatus->sum(),
                'delivered' => $count(ShipmentStatus::Delivered),
                'in_progress' => $count(ShipmentStatus::Packing, ShipmentStatus::Ready, ShipmentStatus::InTransit),
                'problem' => $this->base()->problem()->count(),
                'avg_days' => $durations->isEmpty() ? null : round($durations->avg('days'), 1),
                'measured' => $durations->count(),
            ],
            'statuses' => array_map(fn (ShipmentStatus $s) => [
                'value' => $s->value,
                'label' => $s->label(),
                'count' => (int) ($byStatus[$s->value] ?? 0),
                'href' => $this->url('internal.pengiriman.index', ['status' => $s->value, ...$this->filters->linkParams(['pic'])]),
            ], ShipmentStatus::cases()),
            'byCourier' => $this->byCourier($durations),
            'problems' => [
                'rows' => (clone $problems)->with(['collaboration.talent:id,ulid,name', 'courier:id,name'])
                    ->orderBy('last_status_changed_at')
                    ->limit(self::LIST_LIMIT)
                    ->get()
                    ->map(fn (Shipment $s) => [
                        'ulid' => $s->ulid,
                        'reference_no' => $s->reference_no,
                        'talent' => $s->collaboration?->talent?->name,
                        'courier' => $s->courier?->name,
                        'awb_number' => $s->awb_number,
                        'status' => $s->status->value,
                        'status_label' => $s->status->label(),
                        'status_badge' => $s->status->badge(),
                        'stuck_days' => $s->stuckDays(),
                        'last_status_changed_at' => $s->last_status_changed_at?->toIso8601String(),
                    ])->all(),
                'count' => $problems->count(),
                'href' => $this->url('internal.pengiriman.index', ['masalah' => 1, ...$this->filters->linkParams(['pic'])]),
            ],
            'series' => $this->series(),
            'grouping' => $this->filters->grouping(),
            'stuckDays' => Shipment::stuckAfterDays(),
        ];
    }

    public function export(): ExportSheet
    {
        return ShipmentSheet::make($this->title(), $this->base()->orderByRaw(self::DATE)->orderBy('id'), $this->describedFilters());
    }

    /**
     * @return Builder<Shipment>
     */
    private function base(): Builder
    {
        return $this->inPeriod($this->filters->scopeRelated(Shipment::query()), self::DATE);
    }

    /**
     * Lama pengiriman tiap paket yang sudah diterima dan punya tanggal kirim.
     *
     * @return Collection<int, array{courier_id: int, days: int}>
     */
    private function durations(): Collection
    {
        return $this->base()
            ->where('status', ShipmentStatus::Delivered->value)
            ->whereNotNull('shipped_at')
            ->whereNotNull('received_at')
            ->get(['courier_id', 'shipped_at', 'received_at'])
            ->map(fn (Shipment $s) => [
                'courier_id' => (int) $s->courier_id,
                'days' => max(0, self::daysBetween($s->shipped_at, $s->received_at)),
            ]);
    }

    /**
     * @param  Collection<int, array{courier_id: int, days: int}>  $durations
     * @return list<array<string, mixed>>
     */
    private function byCourier(Collection $durations): array
    {
        $rows = $this->base()->toBase()->selectRaw('courier_id, status, COUNT(*) as total')->groupBy('courier_id', 'status')->get()
            ->groupBy(fn (object $r) => (int) $r->courier_id);
        $problem = $this->base()->problem()->toBase()->selectRaw('courier_id, COUNT(*) as total')->groupBy('courier_id')->pluck('total', 'courier_id');
        $couriers = Courier::query()->whereIn('id', $rows->keys())->pluck('name', 'id');

        return $rows->map(function (Collection $group, int $id) use ($problem, $couriers, $durations) {
            $days = $durations->where('courier_id', $id);

            return [
                'key' => (string) $id,
                'label' => $couriers[$id] ?? '—',
                'total' => (int) $group->sum('total'),
                'delivered' => (int) $group->where('status', ShipmentStatus::Delivered->value)->sum('total'),
                'problem' => (int) ($problem[$id] ?? 0),
                'avg_days' => $days->isEmpty() ? null : round($days->avg('days'), 1),
            ];
        })->sortByDesc('total')->values()->all();
    }

    /**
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
