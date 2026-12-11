<?php

namespace App\Http\Controllers\Internal\Payment;

use App\Domain\MasterData\Models\PaymentType;
use App\Domain\Payment\Actions\MarkTermPaid;
use App\Domain\Payment\Actions\RevertTermPaid;
use App\Domain\Payment\Enums\PaymentRequestStatus;
use App\Domain\Payment\Enums\PaymentTermStatus;
use App\Domain\Payment\Models\PaymentRequest;
use App\Domain\Payment\Models\PaymentTerm;
use App\Domain\Payment\Support\PaymentPresenter;
use App\Domain\Shared\Actions\StoreAttachment;
use App\Domain\Shared\Support\PerPage;
use App\Domain\Shared\Support\SearchTerm;
use App\Http\Controllers\Controller;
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
    private const RELATIONS = ['paymentRequest.paymentType', 'paymentRequest.collaboration.talent', 'paymentRequest.collaboration.pic', 'paymentRequest.collaboration.campaign', 'markedPaidBy', 'attachments.uploader'];

    public function unpaid(Request $request): Response
    {
        Gate::authorize('viewAny', PaymentRequest::class);

        $filters = $request->validate([
            'cari' => ['nullable', 'string', 'max:100'],
            'jenis' => ['nullable', 'integer'],
            'jatuh_tempo' => ['nullable', Rule::in(['lewat', '7hari', 'tanpa'])],
        ]);
        $today = PaymentRequest::today()->toDateString();

        $base = fn () => PaymentTerm::query()
            ->where('status', PaymentTermStatus::Unpaid->value)
            ->whereHas('paymentRequest', fn (Builder $r) => $r->open()->visible());

        $terms = $base()
            ->with(self::RELATIONS)
            ->when($filters['cari'] ?? null, fn (Builder $q, string $term) => $this->search($q, $term))
            ->when($filters['jenis'] ?? null, fn (Builder $q, int $id) => $q->whereHas('paymentRequest', fn (Builder $r) => $r->where('payment_type_id', $id)))
            ->when(($filters['jatuh_tempo'] ?? null) === 'lewat', fn (Builder $q) => $q->where('due_date', '<', $today))
            ->when(($filters['jatuh_tempo'] ?? null) === '7hari', fn (Builder $q) => $q->whereBetween('due_date', [$today, PaymentRequest::today()->addDays(7)->toDateString()]))
            ->when(($filters['jatuh_tempo'] ?? null) === 'tanpa', fn (Builder $q) => $q->whereNull('due_date'))
            // Jatuh tempo terdekat dulu; termin tanpa jatuh tempo paling akhir.
            ->orderByRaw('CASE WHEN due_date IS NULL THEN 1 ELSE 0 END')
            ->orderBy('due_date')
            ->orderBy('id')
            ->paginate(PerPage::from($request))
            ->withQueryString()
            ->through(fn (PaymentTerm $term) => $this->row($term));

        return Inertia::render('internal/keuangan/termin', [
            'terms' => $terms,
            'filters' => [
                'cari' => $filters['cari'] ?? '',
                'jenis' => (string) ($filters['jenis'] ?? ''),
                'jatuh_tempo' => $filters['jatuh_tempo'] ?? '',
            ],
            'summary' => [
                'count' => $base()->count(),
                'amount' => $this->sumAmount($base()),
                'overdue_count' => $base()->where('due_date', '<', $today)->count(),
                'overdue_amount' => $this->sumAmount($base()->where('due_date', '<', $today)),
            ],
            'types' => $this->types(),
            'canMarkPaid' => $request->user()->can('payments.mark_paid'),
        ]);
    }

    public function history(Request $request): Response
    {
        Gate::authorize('viewAny', PaymentRequest::class);

        $filters = $request->validate([
            'cari' => ['nullable', 'string', 'max:100'],
            'jenis' => ['nullable', 'integer'],
            'dari' => ['nullable', 'date'],
            'sampai' => ['nullable', 'date', 'after_or_equal:dari'],
        ]);

        $base = fn () => PaymentTerm::query()
            ->where('status', PaymentTermStatus::Paid->value)
            ->whereHas('paymentRequest', fn (Builder $r) => $r->visible()->where('status', '!=', PaymentRequestStatus::Cancelled->value))
            ->when($filters['cari'] ?? null, fn (Builder $q, string $term) => $this->search($q, $term))
            ->when($filters['jenis'] ?? null, fn (Builder $q, int $id) => $q->whereHas('paymentRequest', fn (Builder $r) => $r->where('payment_type_id', $id)))
            ->when($filters['dari'] ?? null, fn (Builder $q, string $date) => $q->where('paid_at', '>=', $date))
            ->when($filters['sampai'] ?? null, fn (Builder $q, string $date) => $q->where('paid_at', '<', CarbonImmutable::parse($date)->addDay()->toDateString()));

        $terms = $base()
            ->with(self::RELATIONS)
            ->orderByDesc('paid_at')
            ->orderByDesc('id')
            ->paginate(PerPage::from($request))
            ->withQueryString()
            ->through(fn (PaymentTerm $term) => $this->row($term));

        return Inertia::render('internal/keuangan/riwayat', [
            'terms' => $terms,
            'filters' => [
                'cari' => $filters['cari'] ?? '',
                'jenis' => (string) ($filters['jenis'] ?? ''),
                'dari' => $filters['dari'] ?? '',
                'sampai' => $filters['sampai'] ?? '',
            ],
            'summary' => [
                'count' => $base()->count(),
                'amount' => $this->sumAmount($base()),
            ],
            'types' => $this->types(),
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
     * @return array<string, mixed>
     */
    private function row(PaymentTerm $term): array
    {
        $paymentRequest = $term->paymentRequest;
        $collaboration = $paymentRequest->collaboration;

        return [
            ...PaymentPresenter::term($term, $paymentRequest),
            'request' => [
                'ulid' => $paymentRequest->ulid,
                'reference_no' => $paymentRequest->reference_no,
                'type' => $paymentRequest->paymentType?->name,
                'recipient_name' => $paymentRequest->recipient_name,
                'status' => PaymentPresenter::status($paymentRequest->status),
                'collaboration' => [
                    'ulid' => $collaboration->ulid,
                    'reference_no' => $collaboration->reference_no,
                    'talent' => $collaboration->talent->name,
                    'campaign' => $collaboration->campaign?->name,
                ],
            ],
        ];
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
