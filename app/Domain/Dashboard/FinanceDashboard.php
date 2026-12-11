<?php

namespace App\Domain\Dashboard;

use App\Domain\Payment\Enums\PaymentRequestStatus;
use App\Domain\Payment\Enums\PaymentTermStatus;
use App\Domain\Payment\Models\PaymentRequest;
use App\Domain\Payment\Models\PaymentTerm;
use App\Domain\Payment\Support\PaymentPresenter;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Dashboard Finance (FR-DSH-02, BR-DASH-03): pengajuan Unpaid & Partially Paid,
 * termin belum dibayar dengan jatuh tempo terdekat, dan pembayaran terakhir.
 * Angka kondisi saat ini memakai campaign & PIC; "dibayar" memakai periode.
 */
class FinanceDashboard
{
    private const LIST_SIZE = 10;

    /** Jumlah minggu ke depan pada grafik jatuh tempo. */
    private const DUE_WEEKS = 8;

    public function __construct(private readonly DashboardFilters $filters) {}

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'stats' => $this->stats(),
            'upcoming_terms' => $this->upcomingTerms(),
            'recent_payments' => $this->recentPayments(),
            'paid_period' => $this->paidPeriod(),
            'due_ahead' => $this->dueAhead(),
            'statuses' => $this->statuses(),
            'links' => $this->links(),
        ];
    }

    /**
     * @return array<string, int|float>
     */
    private function stats(): array
    {
        $today = PaymentRequest::today()->toDateString();
        $unpaidTerms = fn () => $this->unpaidTerms();
        $period = $this->paidInPeriod();

        return [
            'unpaid_count' => $this->requests()->where('status', PaymentRequestStatus::Unpaid->value)->count(),
            'unpaid_amount' => $this->sum($unpaidTerms()->whereHas('paymentRequest', fn (Builder $r) => $r->where('status', PaymentRequestStatus::Unpaid->value))),
            'partial_count' => $this->requests()->where('status', PaymentRequestStatus::PartiallyPaid->value)->count(),
            'partial_amount' => $this->sum($unpaidTerms()->whereHas('paymentRequest', fn (Builder $r) => $r->where('status', PaymentRequestStatus::PartiallyPaid->value))),
            'outstanding_amount' => $this->sum($unpaidTerms()),
            'outstanding_terms' => $unpaidTerms()->count(),
            'overdue_amount' => $this->sum($unpaidTerms()->where('due_date', '<', $today)),
            'overdue_terms' => $unpaidTerms()->where('due_date', '<', $today)->count(),
            'paid_amount' => $this->sum(clone $period),
            'paid_terms' => (clone $period)->count(),
        ];
    }

    /**
     * Termin belum dibayar, jatuh tempo terdekat (termasuk yang sudah lewat) lebih dulu.
     *
     * @return list<array<string, mixed>>
     */
    private function upcomingTerms(): array
    {
        return $this->unpaidTerms()
            ->with(PaymentPresenter::TERM_ROW_RELATIONS)
            ->orderByRaw('CASE WHEN due_date IS NULL THEN 1 ELSE 0 END')
            ->orderBy('due_date')
            ->orderBy('id')
            ->limit(self::LIST_SIZE)
            ->get()
            ->map(fn (PaymentTerm $term) => PaymentPresenter::termRow($term))
            ->all();
    }

    /**
     * Pembayaran terakhir menurut tanggal bayar, sama seperti halaman Riwayat (tidak dibatasi periode).
     *
     * @return list<array<string, mixed>>
     */
    private function recentPayments(): array
    {
        return $this->paidTerms()
            ->with(PaymentPresenter::TERM_ROW_RELATIONS)
            ->orderByDesc('paid_at')
            ->orderByDesc('marked_paid_at')
            ->orderByDesc('id')
            ->limit(self::LIST_SIZE)
            ->get()
            ->map(fn (PaymentTerm $term) => PaymentPresenter::termRow($term))
            ->all();
    }

    /**
     * Nominal dibayar per minggu/bulan dalam periode (berdasarkan tanggal bayar).
     *
     * @return array<string, mixed>
     */
    private function paidPeriod(): array
    {
        $paid = $this->paidInPeriod()->get(['paid_at', 'amount']);

        return [
            'grouping' => $this->filters->grouping(),
            'series' => array_map(fn (array $bucket) => [
                ...$bucket,
                'amount' => round((float) $paid->filter(fn (PaymentTerm $t) => DashboardFilters::inBucket($t->paid_at, $bucket))->sum('amount'), 2),
            ], $this->filters->buckets()),
        ];
    }

    /**
     * Nominal termin belum dibayar yang jatuh tempo per minggu, mulai minggu ini.
     *
     * @return list<array{start: string, end: string, amount: float}>
     */
    private function dueAhead(): array
    {
        $start = PaymentRequest::today()->startOfWeek(CarbonImmutable::MONDAY);
        $end = $start->addWeeks(self::DUE_WEEKS)->subDay();
        $terms = $this->unpaidTerms()->whereBetween('due_date', [$start->toDateString(), $end->toDateString()])->get(['due_date', 'amount']);

        $weeks = [];
        for ($i = 0; $i < self::DUE_WEEKS; $i++) {
            $bucket = ['start' => $start->addWeeks($i)->toDateString(), 'end' => $start->addWeeks($i + 1)->subDay()->toDateString()];
            $weeks[] = [
                ...$bucket,
                'amount' => round((float) $terms->filter(fn (PaymentTerm $t) => DashboardFilters::inBucket($t->due_date, $bucket))->sum('amount'), 2),
            ];
        }

        return $weeks;
    }

    /**
     * @return list<array{value: string, label: string, count: int, href: string}>
     */
    private function statuses(): array
    {
        $counts = $this->requests()->select('status', DB::raw('count(*) as total'))->groupBy('status')->pluck('total', 'status');

        return array_map(fn (PaymentRequestStatus $s) => [
            'value' => $s->value,
            'label' => $s->label(),
            'count' => (int) ($counts[$s->value] ?? 0),
            'href' => route('internal.keuangan.pengajuan.index', ['status' => $s->value, ...$this->filters->linkParams(['campaign', 'pic'])], false),
        ], PaymentRequestStatus::cases());
    }

    /**
     * @return array<string, string>
     */
    private function links(): array
    {
        $scope = $this->filters->linkParams(['campaign', 'pic']);

        return [
            'unpaid' => route('internal.keuangan.pengajuan.index', ['status' => PaymentRequestStatus::Unpaid->value, ...$scope], false),
            'partial' => route('internal.keuangan.pengajuan.index', ['status' => PaymentRequestStatus::PartiallyPaid->value, ...$scope], false),
            'terms' => route('internal.keuangan.termin', $scope, false),
            'overdue' => route('internal.keuangan.termin', ['jatuh_tempo' => 'lewat', ...$scope], false),
            'history' => route('internal.keuangan.riwayat', $scope, false),
            'history_period' => route('internal.keuangan.riwayat', [
                'dari' => $this->filters->from->toDateString(),
                'sampai' => $this->filters->to->toDateString(),
                ...$scope,
            ], false),
        ];
    }

    /**
     * Pengajuan yang boleh dilihat (kerja sama tidak dihapus), dibatasi campaign & PIC.
     *
     * @return Builder<PaymentRequest>
     */
    private function requests(): Builder
    {
        return $this->filters->scopeRelated(PaymentRequest::query()->visible());
    }

    /**
     * @return Builder<PaymentTerm>
     */
    private function unpaidTerms(): Builder
    {
        return PaymentTerm::query()
            ->where('status', PaymentTermStatus::Unpaid->value)
            ->whereIn('payment_request_id', $this->requests()->open()->select('id'));
    }

    /**
     * @return Builder<PaymentTerm>
     */
    private function paidTerms(): Builder
    {
        return PaymentTerm::query()
            ->where('status', PaymentTermStatus::Paid->value)
            ->whereIn('payment_request_id', $this->requests()->where('status', '!=', PaymentRequestStatus::Cancelled->value)->select('id'));
    }

    /**
     * @return Builder<PaymentTerm>
     */
    private function paidInPeriod(): Builder
    {
        return $this->paidTerms()->whereBetween('paid_at', [$this->filters->from->toDateString(), $this->filters->to->toDateString()]);
    }

    /**
     * Jumlah dalam rupiah (2 desimal), dijumlahkan dalam sen agar tidak ada galat pembulatan.
     *
     * @param  Builder<PaymentTerm>  $query
     */
    private function sum(Builder $query): float
    {
        return (int) $query->sum(DB::raw('ROUND(amount * 100)')) / 100;
    }
}
