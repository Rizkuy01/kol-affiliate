<?php

namespace App\Domain\Report\Reports;

use App\Domain\Collaboration\Enums\CollaborationStatus;
use App\Domain\Export\ExportColumn;
use App\Domain\Export\ExportSheet;
use App\Domain\Product\Models\Product;
use App\Domain\Report\Report;
use App\Domain\Shipment\Enums\ShipmentStatus;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * RPT-02 Rekap produk barter: kuantitas & nilai per produk, campaign, dan talent.
 * Nilai = kuantitas × nilai satuan saat dialokasikan. Kerja sama dibatalkan tidak dihitung.
 */
class BarterReport extends Report
{
    private const DATE = 'COALESCE(c.agreement_date, DATE(pa.created_at))';

    private const VALUE = 'SUM(pa.quantity * pa.unit_value)';

    private const DELIVERED = 'SUM(COALESCE(dl.quantity, 0))';

    public function title(): string
    {
        return 'Rekap produk barter';
    }

    public function data(): array
    {
        $totals = $this->base()
            ->selectRaw('COALESCE(SUM(pa.quantity), 0) as quantity')
            ->selectRaw('COALESCE('.self::VALUE.', 0) as total_value')
            ->selectRaw('COALESCE('.self::DELIVERED.', 0) as delivered')
            ->selectRaw('COALESCE(SUM(COALESCE(dl.quantity, 0) * pa.unit_value), 0) as delivered_value')
            ->selectRaw('COUNT(DISTINCT c.id) as collaborations')
            ->selectRaw('COUNT(DISTINCT c.talent_id) as talents')
            ->selectRaw('COUNT(DISTINCT pa.product_id) as products')
            ->first();

        return [
            'stats' => array_map('intval', (array) $totals),
            'byProduct' => $this->byProduct(),
            'byCampaign' => $this->grouped(['cmp.ulid', 'cmp.code', 'cmp.name'], 'COUNT(DISTINCT pa.product_id) as products', fn (object $r) => [
                'key' => $r->ulid ?? 'tanpa',
                'label' => $r->name ?? 'Tanpa campaign',
                'sublabel' => $r->code,
                'href' => $r->ulid ? route('internal.campaign.show', $r->ulid) : null,
                'secondary' => (int) $r->products,
            ]),
            'byTalent' => $this->grouped(['t.ulid', 't.name'], 'COUNT(DISTINCT pa.product_id) as products', fn (object $r) => [
                'key' => $r->ulid,
                'label' => $r->name,
                'sublabel' => null,
                'href' => route('internal.talent.show', $r->ulid),
                'secondary' => (int) $r->products,
            ]),
            'limit' => self::LIST_LIMIT,
        ];
    }

    public function export(): ExportSheet
    {
        return new ExportSheet(
            $this->title(),
            [
                ExportColumn::text('reference_no', 'No. kerja sama', 16),
                ExportColumn::date('date', 'Tanggal kesepakatan', 14),
                ExportColumn::text('talent', 'Talent', 26),
                ExportColumn::text('campaign', 'Campaign', 28),
                ExportColumn::text('pic', 'PIC', 20),
                ExportColumn::text('sku', 'SKU', 14),
                ExportColumn::text('product', 'Produk', 30),
                ExportColumn::text('category', 'Kategori', 16),
                ExportColumn::number('quantity', 'Kuantitas', 10),
                ExportColumn::money('unit_value', 'Nilai satuan'),
                ExportColumn::money('total_value', 'Nilai total'),
                ExportColumn::number('delivered', 'Sudah diterima', 12),
            ],
            $this->base()
                ->leftJoin('users as u', 'u.id', '=', 'c.pic_user_id')
                ->select('c.reference_no', 't.name as talent', 'cmp.name as campaign', 'u.name as pic', 'p.sku', 'p.name as product', 'p.category', 'pa.quantity', 'pa.unit_value', 'pa.id')
                ->selectRaw(self::DATE.' as date')
                ->selectRaw('COALESCE(dl.quantity, 0) as delivered')
                ->orderByRaw(self::DATE)
                ->orderBy('pa.id'),
            fn (object $r) => [
                ...(array) $r,
                'campaign' => $r->campaign ?? 'Tanpa campaign',
                'total_value' => (int) $r->quantity * (int) $r->unit_value,
            ],
            $this->describedFilters(),
        );
    }

    /**
     * Alokasi yang dihitung, beserta jumlah yang sudah diterima talent (pengiriman Terkirim).
     */
    private function base(): Builder
    {
        $delivered = DB::table('shipment_items as si')
            ->join('shipments as s', 's.id', '=', 'si.shipment_id')
            ->where('s.status', ShipmentStatus::Delivered->value)
            ->groupBy('si.product_allocation_id')
            ->select('si.product_allocation_id')
            ->selectRaw('SUM(si.quantity) as quantity');

        $query = DB::table('product_allocations as pa')
            ->join('collaborations as c', 'c.id', '=', 'pa.collaboration_id')
            ->join('products as p', 'p.id', '=', 'pa.product_id')
            ->join('talents as t', 't.id', '=', 'c.talent_id')
            ->leftJoin('campaigns as cmp', 'cmp.id', '=', 'c.campaign_id')
            ->leftJoinSub($delivered, 'dl', 'dl.product_allocation_id', '=', 'pa.id')
            ->whereNull('c.deleted_at')
            ->where('c.status', '!=', CollaborationStatus::Cancelled->value)
            ->when($this->filters->campaignId, fn (Builder $q, int $id) => $q->where('c.campaign_id', $id))
            ->when($this->filters->picId, fn (Builder $q, int $id) => $q->where('c.pic_user_id', $id));

        return $this->inPeriod($query, self::DATE);
    }

    /**
     * @return array{rows: list<array<string, mixed>>, count: int}
     */
    private function byProduct(): array
    {
        $query = $this->base()->groupBy('p.id', 'p.ulid', 'p.sku', 'p.name', 'p.category')
            ->select('p.ulid', 'p.sku', 'p.name', 'p.category')
            ->selectRaw('COUNT(DISTINCT c.talent_id) as talents');

        $rows = $this->withMeasures($query)->limit(self::LIST_LIMIT)->get();
        $covers = Product::query()->whereIn('ulid', $rows->pluck('ulid'))->with('images')->get()
            ->mapWithKeys(fn (Product $p) => [$p->ulid => $p->coverUrl()]);

        return [
            'rows' => $rows->map(fn (object $r) => [
                'key' => $r->ulid,
                'label' => $r->name,
                'sublabel' => $r->sku.($r->category ? " · {$r->category}" : ''),
                'href' => route('internal.produk.show', $r->ulid),
                'cover_url' => $covers[$r->ulid] ?? null,
                'secondary' => (int) $r->talents,
                ...self::measures($r),
            ])->all(),
            'count' => $this->base()->distinct()->count('pa.product_id'),
        ];
    }

    /**
     * @param  list<string>  $columns
     * @param  callable(object): array<string, mixed>  $describe
     * @return array{rows: list<array<string, mixed>>, count: int}
     */
    private function grouped(array $columns, string $secondary, callable $describe): array
    {
        $query = $this->base()->groupBy($columns)->select($columns)->selectRaw($secondary);

        return [
            'rows' => $this->withMeasures($query)->limit(self::LIST_LIMIT)->get()
                ->map(fn (object $r) => [...$describe($r), ...self::measures($r)])->all(),
            'count' => DB::query()->fromSub($this->base()->groupBy($columns)->select($columns), 'g')->count(),
        ];
    }

    private function withMeasures(Builder $query): Builder
    {
        return $query
            ->selectRaw('SUM(pa.quantity) as quantity')
            ->selectRaw(self::VALUE.' as total_value')
            ->selectRaw(self::DELIVERED.' as delivered')
            ->selectRaw('COUNT(DISTINCT c.id) as collaborations')
            ->orderByDesc('total_value')
            ->orderByDesc('quantity');
    }

    /**
     * @return array{quantity: int, total_value: int, delivered: int, collaborations: int}
     */
    private static function measures(object $r): array
    {
        return [
            'quantity' => (int) $r->quantity,
            'total_value' => (int) $r->total_value,
            'delivered' => (int) $r->delivered,
            'collaborations' => (int) $r->collaborations,
        ];
    }
}
