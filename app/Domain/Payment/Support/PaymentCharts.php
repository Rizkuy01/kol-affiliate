<?php

namespace App\Domain\Payment\Support;

use App\Domain\MasterData\Models\PaymentType;
use App\Domain\Payment\Enums\PaymentRequestStatus;
use App\Domain\Payment\Enums\PaymentTermStatus;
use App\Domain\Payment\Models\PaymentRequest;
use App\Domain\Payment\Models\PaymentTerm;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Data grafik halaman Keuangan. Nominal dijumlahkan dalam sen (lihat Money) lalu dikirim
 * sebagai rupiah. Pengelompokan bulan dilakukan di PHP agar sama di PostgreSQL dan SQLite.
 */
final class PaymentCharts
{
    /** Jenis pembayaran yang ditampilkan terpisah; sisanya digabung menjadi "Lainnya". */
    public const TYPE_LIMIT = 5;

    /** Rentang terpanjang grafik bulanan, agar batang tetap terbaca. */
    public const MAX_MONTHS = 24;

    /**
     * Nilai pengajuan per bulan dibuat (WIB), dipecah menjadi termin sudah dan belum dibayar.
     * Pengajuan dibatalkan tidak dihitung.
     *
     * @param  Builder<PaymentRequest>  $requests
     * @return list<array{month: string, label: string, paid: float, unpaid: float}>
     */
    public static function requestsByMonth(Builder $requests, int $months = 6): array
    {
        $end = CarbonImmutable::now(PaymentRequest::TIMEZONE)->startOfMonth();
        $start = $end->subMonths($months - 1);
        $buckets = self::emptyMonths($start, $end, ['paid' => 0, 'unpaid' => 0]);

        $ids = (clone $requests)
            ->where('status', '!=', PaymentRequestStatus::Cancelled->value)
            ->where('created_at', '>=', $start->utc())
            ->select('payment_requests.id');

        DB::table('payment_terms')
            ->join('payment_requests', 'payment_requests.id', '=', 'payment_terms.payment_request_id')
            ->whereIn('payment_requests.id', $ids)
            ->get(['payment_requests.created_at', 'payment_terms.status', DB::raw('ROUND(payment_terms.amount * 100) as cents')])
            ->each(function (object $row) use (&$buckets): void {
                $key = CarbonImmutable::parse($row->created_at, 'UTC')->setTimezone(PaymentRequest::TIMEZONE)->format('Y-m');
                $series = $row->status === PaymentTermStatus::Paid->value ? 'paid' : 'unpaid';

                if (isset($buckets[$key])) {
                    $buckets[$key][$series] += (int) $row->cents;
                }
            });

        return self::toRupiah($buckets, ['paid', 'unpaid']);
    }

    /**
     * Jumlah pengajuan per status, urut sesuai alur (belum dibayar → lunas → dibatalkan).
     *
     * @param  Builder<PaymentRequest>  $requests
     * @return list<array{value: string, label: string, count: int}>
     */
    public static function requestStatusCounts(Builder $requests): array
    {
        $counts = (clone $requests)->toBase()
            ->selectRaw('status, COUNT(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        return array_map(fn (PaymentRequestStatus $status) => [
            'value' => $status->value,
            'label' => $status->label(),
            'count' => (int) ($counts[$status->value] ?? 0),
        ], PaymentRequestStatus::cases());
    }

    /**
     * Termin belum dibayar menurut jarak ke jatuh tempo. `filter` adalah nilai filter
     * "jatuh_tempo" di daftar termin yang mencakup kelompok itu (null bila tidak ada).
     *
     * @param  Builder<PaymentTerm>  $terms
     * @return list<array{key: string, label: string, tone: string, filter: ?string, count: int, amount: float}>
     */
    public static function termAging(Builder $terms): array
    {
        $today = PaymentRequest::today();
        $groups = [
            'overdue_30' => ['Lewat lebih dari 30 hari', 'critical', 'lewat'],
            'overdue' => ['Lewat 1–30 hari', 'critical', 'lewat'],
            'week' => ['Jatuh tempo 0–7 hari lagi', 'warning', '7hari'],
            'month' => ['8–30 hari lagi', 'neutral', null],
            'later' => ['Lebih dari 30 hari lagi', 'neutral', null],
            'none' => ['Tanpa jatuh tempo', 'muted', 'tanpa'],
        ];

        $inner = (clone $terms)->toBase()->selectRaw(
            'CASE
                WHEN due_date IS NULL THEN ?
                WHEN due_date < ? THEN ?
                WHEN due_date < ? THEN ?
                WHEN due_date < ? THEN ?
                WHEN due_date < ? THEN ?
                ELSE ?
            END as bucket, ROUND(amount * 100) as cents',
            [
                'none',
                $today->subDays(30)->toDateString(), 'overdue_30',
                $today->toDateString(), 'overdue',
                // "< hari berikutnya", bukan "<=", karena SQLite menyimpan tanggal beserta jam.
                $today->addDays(8)->toDateString(), 'week',
                $today->addDays(31)->toDateString(), 'month',
                'later',
            ],
        );

        $rows = DB::query()->fromSub($inner, 'aging')
            ->selectRaw('bucket, COUNT(*) as count, SUM(cents) as cents')
            ->groupBy('bucket')
            ->get()
            ->keyBy('bucket');

        return array_values(array_map(
            fn (string $key, array $group) => [
                'key' => $key,
                'label' => $group[0],
                'tone' => $group[1],
                'filter' => $group[2],
                'count' => (int) ($rows[$key]->count ?? 0),
                'amount' => ((int) ($rows[$key]->cents ?? 0)) / 100,
            ],
            array_keys($groups),
            $groups,
        ));
    }

    /**
     * Nominal termin per jenis pembayaran, terbesar dulu. Lebih dari TYPE_LIMIT jenis
     * digabung menjadi "Lainnya" (tanpa id, sehingga tidak dapat dijadikan filter).
     *
     * @param  Builder<PaymentTerm>  $terms
     * @return list<array{id: ?int, label: string, count: int, amount: float}>
     */
    public static function termsByType(Builder $terms): array
    {
        $inner = (clone $terms)->toBase()->selectRaw(
            '(SELECT payment_requests.payment_type_id FROM payment_requests WHERE payment_requests.id = payment_terms.payment_request_id) as type_id, ROUND(amount * 100) as cents',
        );

        $rows = DB::query()->fromSub($inner, 'by_type')
            ->selectRaw('type_id, COUNT(*) as count, SUM(cents) as cents')
            ->groupBy('type_id')
            ->get()
            ->sortByDesc(fn (object $row) => (int) $row->cents)
            ->values();

        $names = PaymentType::query()->whereIn('id', $rows->pluck('type_id'))->pluck('name', 'id');

        $items = $rows->take(self::TYPE_LIMIT)->map(fn (object $row) => [
            'id' => (int) $row->type_id,
            'label' => (string) ($names[$row->type_id] ?? 'Tanpa jenis'),
            'count' => (int) $row->count,
            'amount' => ((int) $row->cents) / 100,
        ])->all();

        $rest = $rows->slice(self::TYPE_LIMIT);
        if ($rest->isNotEmpty()) {
            $items[] = [
                'id' => null,
                'label' => "Lainnya ({$rest->count()} jenis)",
                'count' => (int) $rest->sum(fn (object $row) => (int) $row->count),
                'amount' => ((int) $rest->sum(fn (object $row) => (int) $row->cents)) / 100,
            ];
        }

        return $items;
    }

    /**
     * Nominal termin dibayar per bulan tanggal bayar. Tanpa periode: 12 bulan terakhir.
     * Dengan periode: bulan-bulan dalam periode itu, paling banyak MAX_MONTHS bulan terakhir.
     *
     * @param  Builder<PaymentTerm>  $terms
     * @return array{months: list<array{month: string, label: string, amount: float, count: int}>, truncated: bool}
     */
    public static function paidByMonth(Builder $terms, ?string $from, ?string $to): array
    {
        $end = ($to ? CarbonImmutable::parse($to) : PaymentRequest::today())->startOfMonth();
        $start = $from ? CarbonImmutable::parse($from)->startOfMonth() : $end->subMonths(11);
        $end = $end->max($start);

        $truncated = $start->diffInMonths($end) >= self::MAX_MONTHS;
        if ($truncated) {
            $start = $end->subMonths(self::MAX_MONTHS - 1);
        }

        $buckets = self::emptyMonths($start, $end, ['amount' => 0, 'count' => 0]);

        (clone $terms)->toBase()
            ->where('paid_at', '>=', $start->toDateString())
            ->where('paid_at', '<', $end->addMonth()->toDateString())
            ->get(['paid_at', DB::raw('ROUND(amount * 100) as cents')])
            ->each(function (object $row) use (&$buckets): void {
                $key = substr((string) $row->paid_at, 0, 7);

                if (isset($buckets[$key])) {
                    $buckets[$key]['amount'] += (int) $row->cents;
                    $buckets[$key]['count']++;
                }
            });

        return ['months' => self::toRupiah($buckets, ['amount']), 'truncated' => $truncated];
    }

    /**
     * @param  array<string, int>  $values
     * @return array<string, array<string, int|string>>
     */
    private static function emptyMonths(CarbonImmutable $start, CarbonImmutable $end, array $values): array
    {
        $months = [];
        for ($month = $start; $month->lte($end); $month = $month->addMonth()) {
            $months[$month->format('Y-m')] = [
                'month' => $month->format('Y-m'),
                'label' => $month->locale('id')->translatedFormat('M Y'),
                ...$values,
            ];
        }

        return $months;
    }

    /**
     * @param  array<string, array<string, int|string>>  $buckets
     * @param  list<string>  $centKeys
     * @return list<array<string, mixed>>
     */
    private static function toRupiah(array $buckets, array $centKeys): array
    {
        return array_values(array_map(function (array $bucket) use ($centKeys) {
            foreach ($centKeys as $key) {
                $bucket[$key] = ((int) $bucket[$key]) / 100;
            }

            return $bucket;
        }, $buckets));
    }
}
