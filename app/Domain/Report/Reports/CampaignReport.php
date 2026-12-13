<?php

namespace App\Domain\Report\Reports;

use App\Domain\Campaign\Enums\CampaignStatus;
use App\Domain\Campaign\Models\Campaign;
use App\Domain\Collaboration\Enums\CollaborationStatus;
use App\Domain\Content\Enums\DeliverableStatus;
use App\Domain\Export\ExportColumn;
use App\Domain\Export\ExportSheet;
use App\Domain\Payment\Enums\PaymentRequestStatus;
use App\Domain\Payment\Enums\PaymentTermStatus;
use App\Domain\Report\Report;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * RPT-06 Ringkasan campaign: per campaign yang berjalan dalam periode, jumlah talent,
 * kerja sama, nilai barter, pembayaran, dan progres konten. Kerja sama dibatalkan
 * tidak dihitung; filter PIC membatasi ke kerja sama milik PIC tersebut.
 */
class CampaignReport extends Report
{
    /** @var list<array<string, mixed>>|null */
    private ?array $rows = null;

    public function title(): string
    {
        return 'Ringkasan campaign';
    }

    public function data(): array
    {
        $rows = collect($this->rows());
        $deliverables = (int) $rows->sum('deliverables');
        $published = (int) $rows->sum('published');

        return [
            'stats' => [
                'campaigns' => $rows->count(),
                'active' => $rows->where('status', CampaignStatus::Active->value)->count(),
                'collaborations' => (int) $rows->sum('collaborations'),
                'barter_value' => (int) $rows->sum('barter_value'),
                'payment_amount' => (float) $rows->sum('payment_amount'),
                'paid_amount' => (float) $rows->sum('paid_amount'),
                'deliverables' => $deliverables,
                'published' => $published,
                'progress' => self::ratio($published, $deliverables),
            ],
            'rows' => $rows->map(fn (array $r) => [
                ...$r,
                'href' => route('internal.campaign.show', $r['ulid']),
                'start_date' => $r['start_date']->toDateString(),
                'end_date' => $r['end_date']->toDateString(),
            ])->all(),
        ];
    }

    public function export(): ExportSheet
    {
        return new ExportSheet(
            $this->title(),
            [
                ExportColumn::text('code', 'Kode', 12),
                ExportColumn::text('name', 'Campaign', 30),
                ExportColumn::text('status_label', 'Status', 12),
                ExportColumn::date('start_date', 'Mulai'),
                ExportColumn::date('end_date', 'Selesai'),
                ExportColumn::text('pic', 'PIC campaign', 20),
                ExportColumn::number('talents', 'Talent', 10),
                ExportColumn::number('collaborations', 'Kerja sama', 11),
                ExportColumn::money('barter_value', 'Nilai barter'),
                ExportColumn::money('payment_amount', 'Pembayaran diajukan'),
                ExportColumn::money('paid_amount', 'Sudah dibayar'),
                ExportColumn::number('deliverables', 'Konten', 10),
                ExportColumn::number('published', 'Konten tayang', 12),
                ExportColumn::percent('progress', 'Progres konten', 13),
            ],
            collect($this->rows()),
            fn (array $r) => $r,
            $this->describedFilters(),
        );
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function rows(): array
    {
        if ($this->rows !== null) {
            return $this->rows;
        }

        $campaigns = Campaign::query()
            ->with('pic:id,name')
            ->whereDate('start_date', '<=', $this->filters->to->toDateString())
            ->whereDate('end_date', '>=', $this->filters->from->toDateString())
            ->when($this->filters->campaignId, fn ($q, int $id) => $q->whereKey($id))
            ->orderByDesc('start_date')
            ->orderBy('code')
            ->get();

        $ids = $campaigns->modelKeys();
        $collaborations = $this->collaborations($ids)
            ->groupBy('c.campaign_id')
            ->selectRaw('c.campaign_id, COUNT(*) as total, COUNT(DISTINCT c.talent_id) as talents')
            ->get()->keyBy('campaign_id');
        $barter = $this->collaborations($ids)
            ->join('product_allocations as pa', 'pa.collaboration_id', '=', 'c.id')
            ->groupBy('c.campaign_id')
            ->selectRaw('c.campaign_id, SUM(pa.quantity * pa.unit_value) as amount')
            ->pluck('amount', 'campaign_id');
        $payments = $this->payments($ids)
            ->groupBy('c.campaign_id')
            ->selectRaw('c.campaign_id, SUM(pr.total_amount) as amount')
            ->pluck('amount', 'campaign_id');
        $paid = $this->payments($ids)
            ->join('payment_terms as pt', 'pt.payment_request_id', '=', 'pr.id')
            ->where('pt.status', PaymentTermStatus::Paid->value)
            ->groupBy('c.campaign_id')
            ->selectRaw('c.campaign_id, SUM(pt.amount) as amount')
            ->pluck('amount', 'campaign_id');
        $content = $this->collaborations($ids)
            ->join('deliverables as d', 'd.collaboration_id', '=', 'c.id')
            ->where('d.status', '!=', DeliverableStatus::Cancelled->value)
            ->groupBy('c.campaign_id')
            ->selectRaw('c.campaign_id, COUNT(*) as total')
            ->selectRaw('SUM(CASE WHEN d.status = ? THEN 1 ELSE 0 END) as published', [DeliverableStatus::Published->value])
            ->get()->keyBy('campaign_id');

        $rows = $campaigns
            ->filter(fn (Campaign $c) => ! $this->filters->picId || $collaborations->has($c->id))
            ->map(function (Campaign $c) use ($collaborations, $barter, $payments, $paid, $content) {
                $deliverables = (int) ($content[$c->id]->total ?? 0);
                $published = (int) ($content[$c->id]->published ?? 0);

                return [
                    'ulid' => $c->ulid,
                    'code' => $c->code,
                    'name' => $c->name,
                    'status' => $c->status->value,
                    'status_label' => $c->status->label(),
                    'status_badge' => $c->status->badge(),
                    'start_date' => $c->start_date,
                    'end_date' => $c->end_date,
                    'pic' => $c->pic?->name,
                    'talents' => (int) ($collaborations[$c->id]->talents ?? 0),
                    'collaborations' => (int) ($collaborations[$c->id]->total ?? 0),
                    'barter_value' => (int) ($barter[$c->id] ?? 0),
                    'payment_amount' => (float) ($payments[$c->id] ?? 0),
                    'paid_amount' => (float) ($paid[$c->id] ?? 0),
                    'deliverables' => $deliverables,
                    'published' => $published,
                    'progress' => self::ratio($published, $deliverables),
                ];
            });

        return $this->rows = $rows->values()->all();
    }

    /**
     * Kerja sama yang dihitung pada campaign terpilih.
     *
     * @param  list<int>  $campaignIds
     */
    private function collaborations(array $campaignIds): Builder
    {
        return DB::table('collaborations as c')
            ->whereIn('c.campaign_id', $campaignIds)
            ->whereNull('c.deleted_at')
            ->where('c.status', '!=', CollaborationStatus::Cancelled->value)
            ->when($this->filters->picId, fn (Builder $q, int $id) => $q->where('c.pic_user_id', $id));
    }

    /**
     * @param  list<int>  $campaignIds
     */
    private function payments(array $campaignIds): Builder
    {
        return $this->collaborations($campaignIds)
            ->join('payment_requests as pr', 'pr.collaboration_id', '=', 'c.id')
            ->where('pr.status', '!=', PaymentRequestStatus::Cancelled->value);
    }
}
