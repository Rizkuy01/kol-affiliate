<?php

namespace App\Http\Controllers\Internal\Payment;

use App\Domain\Campaign\Models\Campaign;
use App\Domain\Export\Exporter;
use App\Domain\Export\ExportSheet;
use App\Domain\Export\Sheets\PaymentTermSheet;
use App\Domain\MasterData\Models\PaymentType;
use App\Domain\Payment\Actions\MarkTermPaid;
use App\Domain\Payment\Actions\RevertTermPaid;
use App\Domain\Payment\Enums\PaymentRequestStatus;
use App\Domain\Payment\Enums\PaymentTermStatus;
use App\Domain\Payment\Models\PaymentRequest;
use App\Domain\Payment\Models\PaymentTerm;
use App\Domain\Payment\Support\PaymentCharts;
use App\Domain\Payment\Support\PaymentPresenter;
use App\Domain\Shared\Actions\StoreAttachment;
use App\Domain\Shared\Support\PerPage;
use App\Domain\Shared\Support\SearchTerm;
use App\Http\Controllers\Controller;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Termin pembayaran (FR-PAY-07, FR-PAY-08, FR-PAY-11): daftar termin belum dibayar
 * (jatuh tempo terdekat dulu), riwayat pembayaran, serta tandai dibayar dan koreksinya oleh Finance.
 */
class PaymentTermController extends Controller
{
    /** @var list<string> */
    /** Filter campaign & PIC (dipakai juga oleh tautan dashboard). */
    private const SCOPE_RULES = ['campaign' => ['nullable', 'integer'], 'pic' => ['nullable', 'integer']];

    public function unpaid(Request $request): Response
    {
        Gate::authorize('viewAny', PaymentRequest::class);

        $filters = $this->unpaidFilters($request);
        $today = PaymentRequest::today()->toDateString();

        $base = fn () => $this->unpaidBase($filters);

        $terms = $this->unpaidQuery($filters)
            ->with(PaymentPresenter::TERM_ROW_RELATIONS)
            ->paginate(PerPage::from($request))
            ->withQueryString()
            ->through(fn (PaymentTerm $term) => PaymentPresenter::termRow($term));

        return Inertia::render('internal/keuangan/termin', [
            'terms' => $terms,
            'filters' => [
                'cari' => $filters['cari'] ?? '',
                'jenis' => (string) ($filters['jenis'] ?? ''),
                'jatuh_tempo' => $filters['jatuh_tempo'] ?? '',
                ...$this->scopeValues($filters),
            ],
            'summary' => [
                'count' => $base()->count(),
                'amount' => $this->sumAmount($base()),
                'overdue_count' => $base()->where('due_date', '<', $today)->count(),
                'overdue_amount' => $this->sumAmount($base()->where('due_date', '<', $today)),
            ],
            'charts' => [
                'aging' => PaymentCharts::termAging($base()),
                'byType' => PaymentCharts::termsByType($base()),
            ],
            'types' => $this->types(),
            ...$this->scopeOptions(),
            'canMarkPaid' => $request->user()->can('payments.mark_paid'),
        ]);
    }

    public function history(Request $request): Response
    {
        Gate::authorize('viewAny', PaymentRequest::class);

        $filters = $this->historyFilters($request);

        $base = fn () => $this->historyBase($filters);

        $terms = $this->historyQuery($filters)
            ->with(PaymentPresenter::TERM_ROW_RELATIONS)
            ->paginate(PerPage::from($request))
            ->withQueryString()
            ->through(fn (PaymentTerm $term) => PaymentPresenter::termRow($term));

        return Inertia::render('internal/keuangan/riwayat', [
            'terms' => $terms,
            'filters' => [
                'cari' => $filters['cari'] ?? '',
                'jenis' => (string) ($filters['jenis'] ?? ''),
                'dari' => $filters['dari'] ?? '',
                'sampai' => $filters['sampai'] ?? '',
                ...$this->scopeValues($filters),
            ],
            'summary' => [
                'count' => $base()->count(),
                'amount' => $this->sumAmount($base()),
            ],
            'charts' => [
                ...PaymentCharts::paidByMonth($base(), $filters['dari'] ?? null, $filters['sampai'] ?? null),
                'byType' => PaymentCharts::termsByType($base()),
            ],
            'types' => $this->types(),
            ...$this->scopeOptions(),
        ]);
    }

    public function markPaid(Request $request, PaymentTerm $term, MarkTermPaid $mark): RedirectResponse
    {
        Gate::authorize('markPaid', $term->paymentRequest);

        $data = $request->validate([
            'paid_at' => ['required', 'date', 'before_or_equal:today'],
            'payment_reference' => ['required', 'string', 'max:100'],
            'proof' => ['nullable', ...StoreAttachment::RULES],
        ], [], [
            'paid_at' => 'tanggal bayar',
            'payment_reference' => 'referensi transfer',
            'proof' => 'bukti transfer',
        ]);

        $mark->handle($term, $data, $request->user());

        return back()->with('success', "Termin {$term->name} ditandai dibayar.");
    }

    public function revertPaid(Request $request, PaymentTerm $term, RevertTermPaid $revert): RedirectResponse
    {
        Gate::authorize('revertPaid', $term->paymentRequest);

        $data = $request->validate(['reason' => ['required', 'string', 'max:2000']], [], ['reason' => 'alasan koreksi']);
        $revert->handle($term, $data['reason']);

        return back()->with('success', "Tanda dibayar termin {$term->name} dibatalkan.");
    }

    public function downloadProof(PaymentTerm $term, string $attachment): StreamedResponse
    {
        Gate::authorize('view', $term->paymentRequest);

        $file = $term->attachments()->where('ulid', $attachment)->firstOrFail();
        abort_unless(Storage::disk($file->disk)->exists($file->path), 404);

        return Storage::disk($file->disk)->download($file->path, $file->original_name);
    }

    /**
     * @param  Builder<PaymentTerm>  $query
     */
    private function sumAmount(Builder $query): float
    {
        return (int) $query->sum(DB::raw('ROUND(amount * 100)')) / 100;
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    private function types(): array
    {
        return PaymentType::query()->orderBy('name')->get(['id', 'name'])
            ->map(fn (PaymentType $t) => ['value' => (string) $t->id, 'label' => $t->name])->all();
    }

    /** Export termin belum dibayar sesuai filter aktif (FR-DAT-03). */
    public function exportUnpaid(Request $request, Exporter $exporter): StreamedResponse
    {
        Gate::authorize('viewAny', PaymentRequest::class);

        $filters = $this->unpaidFilters($request);

        return $exporter->download(
            PaymentTermSheet::make('Termin belum dibayar', $this->unpaidQuery($filters), ExportSheet::describeFilters($filters), $request->user(), paid: false),
            (string) $request->query('format', 'xlsx'),
        );
    }

    /** Export riwayat pembayaran sesuai filter aktif (FR-DAT-03). */
    public function exportHistory(Request $request, Exporter $exporter): StreamedResponse
    {
        Gate::authorize('viewAny', PaymentRequest::class);

        $filters = $this->historyFilters($request);

        return $exporter->download(
            PaymentTermSheet::make('Riwayat pembayaran', $this->historyQuery($filters), ExportSheet::describeFilters($filters), $request->user(), paid: true),
            (string) $request->query('format', 'xlsx'),
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function unpaidFilters(Request $request): array
    {
        return $request->validate([
            'cari' => ['nullable', 'string', 'max:100'],
            'jenis' => ['nullable', 'integer'],
            'jatuh_tempo' => ['nullable', Rule::in(['lewat', '7hari', 'tanpa'])],
            ...self::SCOPE_RULES,
        ]);
    }

    /**
     * Termin belum dibayar dalam cakupan campaign/PIC, sebelum filter daftar (untuk ringkasan).
     *
     * @param  array<string, mixed>  $filters
     * @return Builder<PaymentTerm>
     */
    private function unpaidBase(array $filters): Builder
    {
        return PaymentTerm::query()
            ->where('status', PaymentTermStatus::Unpaid->value)
            ->whereHas('paymentRequest', fn (Builder $r) => $r->open()->visible())
            ->tap(fn (Builder $q) => $this->scope($q, $filters));
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return Builder<PaymentTerm>
     */
    private function unpaidQuery(array $filters): Builder
    {
        $today = PaymentRequest::today()->toDateString();

        return $this->unpaidBase($filters)
            ->when($filters['cari'] ?? null, fn (Builder $q, string $term) => $this->search($q, $term))
            ->when($filters['jenis'] ?? null, fn (Builder $q, int $id) => $q->whereHas('paymentRequest', fn (Builder $r) => $r->where('payment_type_id', $id)))
            ->when(($filters['jatuh_tempo'] ?? null) === 'lewat', fn (Builder $q) => $q->where('due_date', '<', $today))
            ->when(($filters['jatuh_tempo'] ?? null) === '7hari', fn (Builder $q) => $q->whereBetween('due_date', [$today, PaymentRequest::today()->addDays(7)->toDateString()]))
            ->when(($filters['jatuh_tempo'] ?? null) === 'tanpa', fn (Builder $q) => $q->whereNull('due_date'))
            // Jatuh tempo terdekat dulu; termin tanpa jatuh tempo paling akhir.
            ->orderByRaw('CASE WHEN due_date IS NULL THEN 1 ELSE 0 END')
            ->orderBy('due_date')
            ->orderBy('id');
    }

    /**
     * @return array<string, mixed>
     */
    private function historyFilters(Request $request): array
    {
        return $request->validate([
            'cari' => ['nullable', 'string', 'max:100'],
            'jenis' => ['nullable', 'integer'],
            'dari' => ['nullable', 'date'],
            'sampai' => ['nullable', 'date', 'after_or_equal:dari'],
            ...self::SCOPE_RULES,
        ]);
    }

    /**
     * Termin dibayar sesuai seluruh filter (ringkasan riwayat juga mengikuti filter).
     *
     * @param  array<string, mixed>  $filters
     * @return Builder<PaymentTerm>
     */
    private function historyBase(array $filters): Builder
    {
        return PaymentTerm::query()
            ->where('status', PaymentTermStatus::Paid->value)
            ->whereHas('paymentRequest', fn (Builder $r) => $r->visible()->where('status', '!=', PaymentRequestStatus::Cancelled->value))
            ->tap(fn (Builder $q) => $this->scope($q, $filters))
            ->when($filters['cari'] ?? null, fn (Builder $q, string $term) => $this->search($q, $term))
            ->when($filters['jenis'] ?? null, fn (Builder $q, int $id) => $q->whereHas('paymentRequest', fn (Builder $r) => $r->where('payment_type_id', $id)))
            ->when($filters['dari'] ?? null, fn (Builder $q, string $date) => $q->where('paid_at', '>=', $date))
            ->when($filters['sampai'] ?? null, fn (Builder $q, string $date) => $q->where('paid_at', '<', CarbonImmutable::parse($date)->addDay()->toDateString()));
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return Builder<PaymentTerm>
     */
    private function historyQuery(array $filters): Builder
    {
        return $this->historyBase($filters)->orderByDesc('paid_at')->orderByDesc('id');
    }

    /**
     * @param  Builder<PaymentTerm>  $query
     * @param  array<string, mixed>  $filters
     */
    private function scope(Builder $query, array $filters): void
    {
        $query->when(($filters['campaign'] ?? null) || ($filters['pic'] ?? null), fn (Builder $q) => $q->whereHas('paymentRequest.collaboration', fn (Builder $c) => $c
            ->when($filters['campaign'] ?? null, fn (Builder $c, $id) => $c->where('campaign_id', (int) $id))
            ->when($filters['pic'] ?? null, fn (Builder $c, $id) => $c->where('pic_user_id', (int) $id))));
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array{campaign: string, pic: string}
     */
    private function scopeValues(array $filters): array
    {
        return ['campaign' => (string) ($filters['campaign'] ?? ''), 'pic' => (string) ($filters['pic'] ?? '')];
    }

    /**
     * @return array{campaigns: list<array{value: string, label: string}>, pics: list<array{value: string, label: string}>}
     */
    private function scopeOptions(): array
    {
        return [
            'campaigns' => Campaign::query()->orderByDesc('start_date')->get(['id', 'code', 'name'])
                ->map(fn (Campaign $c) => ['value' => (string) $c->id, 'label' => "{$c->code} · {$c->name}"])->all(),
            'pics' => User::query()->internal()->orderBy('name')->get(['id', 'name'])
                ->map(fn (User $u) => ['value' => (string) $u->id, 'label' => $u->name])->all(),
        ];
    }

    private function search(Builder $query, string $term): void
    {
        $like = SearchTerm::like($term);

        $query->where(fn (Builder $q) => $q
            ->whereRaw('LOWER(name) LIKE ?', [$like])
            ->orWhereRaw('LOWER(payment_reference) LIKE ?', [$like])
            ->orWhereHas('paymentRequest', fn (Builder $r) => $r
                ->whereRaw('LOWER(reference_no) LIKE ?', [$like])
                ->orWhereRaw('LOWER(recipient_name) LIKE ?', [$like])
                ->orWhereHas('collaboration', fn (Builder $c) => $c->where(fn (Builder $c) => $c
                    ->whereRaw('LOWER(reference_no) LIKE ?', [$like])
                    ->orWhereHas('talent', fn (Builder $t) => $t->withTrashed()->whereRaw('LOWER(name) LIKE ?', [$like]))))));
    }
}
