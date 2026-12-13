<?php

namespace App\Domain\Report\Reports;

use App\Domain\Dashboard\DashboardFilters;
use App\Domain\Export\ExportSheet;
use App\Domain\Export\Sheets\PaymentRequestSheet;
use App\Domain\MasterData\Models\PaymentType;
use App\Domain\Payment\Enums\PaymentRequestStatus;
use App\Domain\Payment\Enums\PaymentTermStatus;
use App\Domain\Payment\Models\PaymentRequest;
use App\Domain\Payment\Models\PaymentTerm;
use App\Domain\Report\Report;
use Illuminate\Database\Eloquent\Builder;

/**
 * RPT-05 Pengajuan & pembayaran: sebaran status, total diajukan / dibayar / sisa,
 * dan termin lewat jatuh tempo dari pengajuan yang dibuat dalam periode.
 * Kolom rekening & NPWP pada export hanya untuk Admin dan Finance (FR-DAT-04).
 */
class PaymentReport extends Report
{
    private const DATE = 'DATE(created_at)';

    public function title(): string
    {
        return 'Pengajuan dan pembayaran';
    }

    public function data(): array
    {
        $byStatus = $this->requests()->toBase()
            ->selectRaw('status, COUNT(*) as total, SUM(total_amount) as amount')
            ->groupBy('status')
            ->get()
            ->keyBy('status');
        $today = PaymentRequest::today()->toDateString();
        $overdue = fn () => $this->unpaidTerms()->where('due_date', '<', $today);
        $link = fn (array $extra = []) => $this->url('internal.keuangan.pengajuan.index', [
            ...$extra,
            'dari' => $this->filters->from->toDateString(),
            'sampai' => $this->filters->to->toDateString(),
            ...$this->filters->linkParams(['campaign', 'pic']),
        ]);

        return [
            'stats' => [
                'count' => (int) $byStatus->sum('total'),
                'submitted_amount' => (float) $byStatus->reject(fn (object $r, string $s) => $s === PaymentRequestStatus::Cancelled->value)->sum('amount'),
                'paid_amount' => (float) $this->paidTerms()->sum('amount'),
                'outstanding_amount' => (float) $this->unpaidTerms()->sum('amount'),
                'overdue_amount' => (float) $overdue()->sum('amount'),
                'overdue_terms' => $overdue()->count(),
                'cancelled' => (int) ($byStatus[PaymentRequestStatus::Cancelled->value]->total ?? 0),
            ],
            'statuses' => array_map(fn (PaymentRequestStatus $s) => [
                'value' => $s->value,
                'label' => $s->label(),
                'count' => (int) ($byStatus[$s->value]->total ?? 0),
                'amount' => (float) ($byStatus[$s->value]->amount ?? 0),
                'href' => $link(['status' => $s->value]),
            ], PaymentRequestStatus::cases()),
            'byType' => $this->byType(),
            'overdue' => [
                'rows' => $overdue()
                    ->with(['paymentRequest:id,ulid,reference_no,collaboration_id', 'paymentRequest.collaboration:id,talent_id', 'paymentRequest.collaboration.talent:id,name'])
                    ->orderBy('due_date')
                    ->limit(self::LIST_LIMIT)
                    ->get()
                    ->map(fn (PaymentTerm $t) => [
                        'key' => $t->ulid,
                        'request_ulid' => $t->paymentRequest?->ulid,
                        'reference_no' => $t->paymentRequest?->reference_no,
                        'talent' => $t->paymentRequest?->collaboration?->talent?->name,
                        'name' => $t->name,
                        'amount' => (float) $t->amount,
                        'due_date' => $t->due_date?->toDateString(),
                        'days_overdue' => $t->due_date ? self::daysBetween($t->due_date, PaymentRequest::today()) : 0,
                    ])->all(),
                'count' => $overdue()->count(),
                'href' => $link(['jatuh_tempo' => 'lewat']),
            ],
            'paidSeries' => $this->paidSeries(),
            'grouping' => $this->filters->grouping(),
        ];
    }

    public function export(): ExportSheet
    {
        return PaymentRequestSheet::make($this->title(), $this->requests()->orderBy('created_at')->orderBy('id'), $this->describedFilters(), $this->user);
    }

    /**
     * @return Builder<PaymentRequest>
     */
    private function requests(): Builder
    {
        return $this->inPeriod($this->filters->scopeRelated(PaymentRequest::query()->visible()), self::DATE);
    }

    /**
     * Termin belum dibayar dari pengajuan yang masih terbuka.
     *
     * @return Builder<PaymentTerm>
     */
    private function unpaidTerms(): Builder
    {
        return PaymentTerm::query()
            ->where('payment_terms.status', PaymentTermStatus::Unpaid->value)
            ->whereIn('payment_terms.payment_request_id', $this->requests()->open()->select('id'));
    }

    /**
     * @return Builder<PaymentTerm>
     */
    private function paidTerms(): Builder
    {
        return PaymentTerm::query()
            ->where('payment_terms.status', PaymentTermStatus::Paid->value)
            ->whereIn('payment_terms.payment_request_id', $this->requests()->where('status', '!=', PaymentRequestStatus::Cancelled->value)->select('id'));
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function byType(): array
    {
        $rows = $this->requests()->toBase()
            ->where('status', '!=', PaymentRequestStatus::Cancelled->value)
            ->selectRaw('payment_type_id, COUNT(*) as total, SUM(total_amount) as amount')
            ->groupBy('payment_type_id')
            ->get();
        $paid = $this->paidTerms()->join('payment_requests as pr', 'pr.id', '=', 'payment_terms.payment_request_id')
            ->toBase()->selectRaw('pr.payment_type_id, SUM(payment_terms.amount) as amount')->groupBy('pr.payment_type_id')->pluck('amount', 'payment_type_id');
        $outstanding = $this->unpaidTerms()->join('payment_requests as pr', 'pr.id', '=', 'payment_terms.payment_request_id')
            ->toBase()->selectRaw('pr.payment_type_id, SUM(payment_terms.amount) as amount')->groupBy('pr.payment_type_id')->pluck('amount', 'payment_type_id');
        $types = PaymentType::query()->whereIn('id', $rows->pluck('payment_type_id'))->pluck('name', 'id');

        return $rows->map(fn (object $r) => [
            'key' => (string) $r->payment_type_id,
            'label' => $types[$r->payment_type_id] ?? '—',
            'count' => (int) $r->total,
            'amount' => (float) $r->amount,
            'paid' => (float) ($paid[$r->payment_type_id] ?? 0),
            'outstanding' => (float) ($outstanding[$r->payment_type_id] ?? 0),
        ])->sortByDesc('amount')->values()->all();
    }

    /**
     * Arus pembayaran dalam periode berdasarkan tanggal bayar, dari pengajuan mana pun.
     *
     * @return list<array{start: string, end: string, value: float}>
     */
    private function paidSeries(): array
    {
        $paid = PaymentTerm::query()
            ->where('status', PaymentTermStatus::Paid->value)
            ->whereIn('payment_request_id', $this->filters->scopeRelated(PaymentRequest::query()->visible())
                ->where('status', '!=', PaymentRequestStatus::Cancelled->value)->select('id'))
            ->whereBetween('paid_at', [$this->filters->from->toDateString(), $this->filters->to->toDateString()])
            ->get(['paid_at', 'amount']);

        return array_map(fn (array $bucket) => [
            ...$bucket,
            'value' => round((float) $paid->filter(fn (PaymentTerm $t) => DashboardFilters::inBucket($t->paid_at, $bucket))->sum('amount'), 2),
        ], $this->filters->buckets());
    }
}
