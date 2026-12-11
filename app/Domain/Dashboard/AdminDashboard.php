<?php

namespace App\Domain\Dashboard;

use App\Domain\Collaboration\Enums\CollaborationStatus;
use App\Domain\Collaboration\Models\Collaboration;
use App\Domain\Content\Enums\DeliverableStatus;
use App\Domain\Content\Models\Deliverable;
use App\Domain\Payment\Enums\PaymentRequestStatus;
use App\Domain\Payment\Enums\PaymentTermStatus;
use App\Domain\Payment\Models\PaymentRequest;
use App\Domain\Payment\Models\PaymentTerm;
use App\Domain\Shipment\Enums\ShipmentStatus;
use App\Domain\Shipment\Models\Shipment;
use App\Domain\Talent\Models\Talent;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Data dashboard Admin (FR-DSH-01, BR-DASH-01/02): ringkasan kondisi saat ini,
 * daftar "Perlu tindakan", dan hasil dalam periode.
 */
class AdminDashboard
{
    /** Periode sampai sekian hari dikelompokkan per minggu; lebih panjang per bulan. */
    private const WEEKLY_MAX_DAYS = 62;

    public function __construct(private readonly DashboardFilters $filters) {}

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'stats' => $this->stats(),
            'actions' => $this->actions(),
            'distributions' => [
                'shipments' => $this->shipmentDistribution(),
                'deliverables' => $this->deliverableDistribution(),
                'payments' => $this->paymentDistribution(),
            ],
            'period' => $this->period(),
        ];
    }

    /**
     * @return array<string, int|float>
     */
    private function stats(): array
    {
        $openRequests = $this->payments()->whereIn('status', PaymentRequestStatus::openValues());

        return [
            'active_collaborations' => $this->collaborations()
                ->whereIn('status', [CollaborationStatus::Agreed->value, CollaborationStatus::InProgress->value])
                ->count(),
            'shipments_open' => $this->shipments()
                ->whereIn('status', [ShipmentStatus::Packing->value, ShipmentStatus::Ready->value, ShipmentStatus::InTransit->value])
                ->count(),
            'deliverables_open' => $this->deliverables()->whereIn('status', DeliverableStatus::openValues())->count(),
            'payments_open' => (clone $openRequests)->count(),
            'payments_outstanding' => (float) PaymentTerm::query()
                ->where('status', PaymentTermStatus::Unpaid->value)
                ->whereIn('payment_request_id', (clone $openRequests)->select('id'))
                ->sum('amount'),
        ];
    }

    /**
     * Tujuh kategori BR-DASH-02 (verifikasi dan deadline dipecah agar tiap baris punya satu tautan).
     *
     * @return list<array{key: string, label: string, hint: string, count: int, href: string, tone: string}>
     */
    private function actions(): array
    {
        $f = $this->filters;
        $content = fn (string $flag) => $this->url('internal.konten.index', ['penanda' => $flag, ...$f->linkParams(['campaign', 'pic'])]);

        return [
            [
                'key' => 'unshipped',
                'label' => 'Produk belum dikirim',
                'hint' => 'Kerja sama berjalan dengan alokasi produk yang belum dikirim penuh',
                'count' => $this->collaborations()->withUnshippedAllocations()->count(),
                'href' => $this->url('internal.collaboration.index', ['belum_kirim' => 1, ...$f->linkParams(['campaign', 'pic'])]),
                'tone' => 'violet',
            ],
            [
                'key' => 'shipment_problem',
                'label' => 'Pengiriman bermasalah',
                'hint' => 'Macet, gagal kirim, atau dikembalikan',
                'count' => $this->shipments()->problem()->count(),
                'href' => $this->url('internal.pengiriman.index', ['masalah' => 1, ...$f->linkParams(['pic'])]),
                'tone' => 'rose',
            ],
            [
                'key' => 'receipt_confirmation',
                'label' => 'Konfirmasi terima dari talent',
                'hint' => 'Menunggu verifikasi tim',
                'count' => $this->shipments()->has('pendingReceiptConfirmation')->count(),
                'href' => $this->url('internal.pengiriman.index', ['konfirmasi' => 1, ...$f->linkParams(['pic'])]),
                'tone' => 'sky',
            ],
            [
                'key' => 'content_submission',
                'label' => 'Kiriman konten dari talent',
                'hint' => 'Draft atau link tayang yang menunggu dicek',
                'count' => $this->deliverables()->withPendingSubmission()->count(),
                'href' => $content('kiriman'),
                'tone' => 'sky',
            ],
            [
                'key' => 'received_not_published',
                'label' => 'Produk diterima, konten belum tayang',
                'hint' => 'Talent sudah menerima produk',
                'count' => $this->deliverables()->receivedNotPublished()->count(),
                'href' => $content('diterima'),
                'tone' => 'amber',
            ],
            [
                'key' => 'overdue',
                'label' => 'Konten terlambat',
                'hint' => 'Lewat deadline dan belum tayang',
                'count' => $this->deliverables()->overdue()->count(),
                'href' => $content('terlambat'),
                'tone' => 'rose',
            ],
            [
                'key' => 'due_soon',
                'label' => 'Konten mendekati deadline',
                'hint' => 'Deadline dalam '.Deliverable::DUE_SOON_DAYS.' hari',
                'count' => $this->deliverables()->dueSoon()->count(),
                'href' => $content('mendekati'),
                'tone' => 'amber',
            ],
            [
                'key' => 'finance_note',
                'label' => 'Pengajuan dengan catatan Finance',
                'hint' => 'Catatan terakhir dari Finance belum dibalas',
                'count' => $this->payments()->awaitingFinanceNoteReply()->count(),
                'href' => $this->url('internal.keuangan.pengajuan.index', ['catatan' => 'finance']),
                'tone' => 'violet',
            ],
            [
                'key' => 'pending_activation',
                'label' => 'Talent belum aktivasi akun',
                'hint' => 'Undangan portal belum dipakai atau kedaluwarsa',
                'count' => Talent::query()
                    ->pendingActivation()
                    ->when($f->isFiltered(), fn (Builder $q) => $q->whereHas('collaborations', fn (Builder $c) => $f->scopeCollaboration($c)))
                    ->count(),
                'href' => $this->url('internal.talent.index', ['portal' => 'belum']),
                'tone' => 'neutral',
            ],
        ];
    }

    /**
     * @return list<array{value: string, label: string, count: int, href: string}>
     */
    private function shipmentDistribution(): array
    {
        $counts = $this->countBy($this->shipments());

        return array_map(fn (ShipmentStatus $s) => [
            'value' => $s->value,
            'label' => $s->label(),
            'count' => (int) ($counts[$s->value] ?? 0),
            'href' => $this->url('internal.pengiriman.index', ['status' => $s->value, ...$this->filters->linkParams(['pic'])]),
        ], ShipmentStatus::cases());
    }

    /**
     * @return list<array{value: string, label: string, count: int, href: string}>
     */
    private function deliverableDistribution(): array
    {
        $counts = $this->countBy($this->deliverables());

        return array_map(fn (DeliverableStatus $s) => [
            'value' => $s->value,
            'label' => $s->label(),
            'count' => (int) ($counts[$s->value] ?? 0),
            'href' => $this->url('internal.konten.index', ['status' => $s->value, ...$this->filters->linkParams(['campaign', 'pic'])]),
        ], DeliverableStatus::cases());
    }

    /**
     * @return list<array{value: string, label: string, count: int, href: string}>
     */
    private function paymentDistribution(): array
    {
        $counts = $this->countBy($this->payments());

        return array_map(fn (PaymentRequestStatus $s) => [
            'value' => $s->value,
            'label' => $s->label(),
            'count' => (int) ($counts[$s->value] ?? 0),
            'href' => $this->url('internal.keuangan.pengajuan.index', ['status' => $s->value]),
        ], PaymentRequestStatus::cases());
    }

    /**
     * Hasil dalam periode: paket diterima dan konten tayang (total dan per minggu/bulan).
     *
     * @return array<string, mixed>
     */
    private function period(): array
    {
        $from = $this->filters->from->toDateString();
        $to = $this->filters->to->toDateString();

        $delivered = $this->shipments()->where('status', ShipmentStatus::Delivered->value)
            ->whereBetween('received_at', [$from, $to])->pluck('received_at');
        $published = $this->deliverables()->where('status', DeliverableStatus::Published->value)
            ->whereBetween('published_at', [$from, $to]);
        $publishedDates = (clone $published)->pluck('published_at');
        $onTime = (clone $published)->whereColumn('published_at', '<=', 'deadline')->count();

        $buckets = $this->buckets();
        $series = array_map(fn (array $bucket) => [
            ...$bucket,
            'delivered' => $delivered->filter(fn ($d) => $this->inBucket($d, $bucket))->count(),
            'published' => $publishedDates->filter(fn ($d) => $this->inBucket($d, $bucket))->count(),
        ], $buckets);

        return [
            'delivered' => $delivered->count(),
            'published' => $publishedDates->count(),
            'on_time' => $onTime,
            'on_time_rate' => $publishedDates->count() > 0 ? round($onTime / $publishedDates->count() * 100) : null,
            'grouping' => $this->weekly() ? 'week' : 'month',
            'series' => $series,
        ];
    }

    /**
     * Tautan relatif agar tetap benar di host mana pun aplikasi dibuka.
     *
     * @param  array<string, mixed>  $params
     */
    private function url(string $name, array $params = []): string
    {
        return route($name, $params, absolute: false);
    }

    private function weekly(): bool
    {
        return $this->filters->from->diffInDays($this->filters->to) <= self::WEEKLY_MAX_DAYS;
    }

    /**
     * Rentang per minggu (Senin–Minggu) atau per bulan, dipotong ke batas periode.
     *
     * @return list<array{start: string, end: string}>
     */
    private function buckets(): array
    {
        $from = $this->filters->from;
        $to = $this->filters->to;
        $weekly = $this->weekly();
        $buckets = [];

        $cursor = $from;
        while ($cursor->lte($to) && count($buckets) < 60) {
            $end = $weekly ? $cursor->endOfWeek(CarbonImmutable::SUNDAY)->startOfDay() : $cursor->endOfMonth()->startOfDay();
            $end = $end->gt($to) ? $to : $end;
            $buckets[] = ['start' => $cursor->toDateString(), 'end' => $end->toDateString()];
            $cursor = $end->addDay();
        }

        return $buckets;
    }

    /**
     * @param  array{start: string, end: string}  $bucket
     */
    private function inBucket(mixed $date, array $bucket): bool
    {
        $day = CarbonImmutable::parse($date)->toDateString();

        return $day >= $bucket['start'] && $day <= $bucket['end'];
    }

    /**
     * @param  Builder<Model>  $query
     * @return Collection<string, int>
     */
    private function countBy(Builder $query): Collection
    {
        return $query->select('status', DB::raw('count(*) as total'))->groupBy('status')->pluck('total', 'status');
    }

    /**
     * @return Builder<Collaboration>
     */
    private function collaborations(): Builder
    {
        return $this->filters->scopeCollaboration(Collaboration::query());
    }

    /**
     * @return Builder<Shipment>
     */
    private function shipments(): Builder
    {
        return $this->filters->scopeRelated(Shipment::query());
    }

    /**
     * @return Builder<Deliverable>
     */
    private function deliverables(): Builder
    {
        return $this->filters->scopeRelated(Deliverable::query());
    }

    /**
     * @return Builder<PaymentRequest>
     */
    private function payments(): Builder
    {
        return $this->filters->scopeRelated(PaymentRequest::query());
    }
}
