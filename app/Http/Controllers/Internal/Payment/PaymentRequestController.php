<?php

namespace App\Http\Controllers\Internal\Payment;

use App\Domain\ActivityLog\ActivityHistory;
use App\Domain\ActivityLog\ActivityRecorder;
use App\Domain\Campaign\Models\Campaign;
use App\Domain\Collaboration\Models\Collaboration;
use App\Domain\Content\Enums\DeliverableStatus;
use App\Domain\Content\Models\Deliverable;
use App\Domain\Content\Support\DeliverablePresenter;
use App\Domain\Export\Exporter;
use App\Domain\Export\ExportSheet;
use App\Domain\Export\Sheets\PaymentRequestSheet;
use App\Domain\MasterData\Models\PaymentType;
use App\Domain\Notification\Notifications\PaymentNoteAdded;
use App\Domain\Notification\Support\Notifier;
use App\Domain\Payment\Actions\CancelPaymentRequest;
use App\Domain\Payment\Actions\SavePaymentRequest;
use App\Domain\Payment\Enums\PaymentRequestStatus;
use App\Domain\Payment\Enums\PaymentTermStatus;
use App\Domain\Payment\Models\PaymentRequest;
use App\Domain\Payment\Models\PaymentRequestNote;
use App\Domain\Payment\Support\PaymentCharts;
use App\Domain\Payment\Support\PaymentPresenter;
use App\Domain\Shared\Actions\StoreAttachment;
use App\Domain\Shared\Enums\DocumentCategory;
use App\Domain\Shared\Models\Attachment;
use App\Domain\Shared\Support\PerPage;
use App\Domain\Shared\Support\SearchTerm;
use App\Http\Controllers\Controller;
use App\Http\Resources\Internal\ActivityResource;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Pengajuan pembayaran (FR-PAY-01..06, FR-PAY-10..12): daftar Keuangan, detail,
 * pembuatan dari tab Pembayaran kerja sama, perubahan, pembatalan, dokumen, dan catatan Finance.
 */
class PaymentRequestController extends Controller
{
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', PaymentRequest::class);

        $filters = $this->listFilters($request);

        $base = fn () => PaymentRequest::query()->visible();

        $requests = $this->listQuery($filters)
            ->with(PaymentPresenter::SUMMARY_RELATIONS)
            ->paginate(PerPage::from($request))
            ->withQueryString()
            ->through(fn (PaymentRequest $paymentRequest) => PaymentPresenter::summary($paymentRequest));

        return Inertia::render('internal/keuangan/pengajuan/index', [
            'requests' => $requests,
            'filters' => [
                'cari' => $filters['cari'] ?? '',
                'status' => $filters['status'] ?? '',
                'jenis' => (string) ($filters['jenis'] ?? ''),
                'jatuh_tempo' => $filters['jatuh_tempo'] ?? '',
                'dari' => $filters['dari'] ?? '',
                'sampai' => $filters['sampai'] ?? '',
                'campaign' => (string) ($filters['campaign'] ?? ''),
                'pic' => (string) ($filters['pic'] ?? ''),
            ],
            'summary' => $this->summary($base),
            'charts' => [
                'monthly' => PaymentCharts::requestsByMonth($base()),
                'statuses' => PaymentCharts::requestStatusCounts($base()),
            ],
            'campaigns' => Campaign::query()->orderByDesc('start_date')->get(['id', 'code', 'name'])
                ->map(fn (Campaign $c) => ['value' => (string) $c->id, 'label' => "{$c->code} · {$c->name}"])->all(),
            'pics' => User::query()->internal()->orderBy('name')->get(['id', 'name'])
                ->map(fn (User $u) => ['value' => (string) $u->id, 'label' => $u->name])->all(),
            'statuses' => PaymentRequestStatus::options(),
            'presetFilter' => ($filters['catatan'] ?? null) === 'finance' ? ['param' => 'catatan', 'label' => 'Ada catatan dari Finance'] : null,
            'types' => PaymentType::query()->orderBy('name')->get(['id', 'name'])
                ->map(fn (PaymentType $t) => ['value' => (string) $t->id, 'label' => $t->name])->all(),
        ]);
    }

    /** Export daftar pengajuan sesuai filter aktif (FR-DAT-03); rekening hanya untuk Admin/Finance. */
    public function export(Request $request, Exporter $exporter): StreamedResponse
    {
        Gate::authorize('viewAny', PaymentRequest::class);

        $filters = $this->listFilters($request);

        return $exporter->download(
            PaymentRequestSheet::make('Daftar pengajuan pembayaran', $this->listQuery($filters), ExportSheet::describeFilters($filters), $request->user()),
            (string) $request->query('format', 'xlsx'),
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function listFilters(Request $request): array
    {
        return $request->validate([
            'cari' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::enum(PaymentRequestStatus::class)],
            'jenis' => ['nullable', 'integer'],
            'jatuh_tempo' => ['nullable', Rule::in(['lewat', '7hari'])],
            'catatan' => ['nullable', Rule::in(['finance'])],
            'campaign' => ['nullable', 'integer'],
            'pic' => ['nullable', 'integer'],
            'dari' => ['nullable', 'date'],
            'sampai' => ['nullable', 'date', 'after_or_equal:dari'],
        ]);
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return Builder<PaymentRequest>
     */
    private function listQuery(array $filters): Builder
    {
        $today = PaymentRequest::today()->toDateString();

        return PaymentRequest::query()->visible()
            ->when($filters['cari'] ?? null, fn (Builder $q, string $term) => $this->search($q, $term))
            ->when($filters['status'] ?? null, fn (Builder $q, string $status) => $q->where('status', $status))
            ->when($filters['jenis'] ?? null, fn (Builder $q, int $id) => $q->where('payment_type_id', $id))
            ->when($filters['jatuh_tempo'] ?? null, fn (Builder $q, string $due) => $q->open()->whereHas('terms', fn (Builder $t) => $t
                ->where('status', PaymentTermStatus::Unpaid->value)
                ->when($due === 'lewat', fn (Builder $t) => $t->where('due_date', '<', $today))
                ->when($due === '7hari', fn (Builder $t) => $t->whereBetween('due_date', [$today, PaymentRequest::today()->addDays(7)->toDateString()]))))
            ->when(($filters['catatan'] ?? null) === 'finance', fn (Builder $q) => $q->awaitingFinanceNoteReply())
            ->when($filters['campaign'] ?? null, fn (Builder $q, int $id) => $q->whereHas('collaboration', fn (Builder $c) => $c->where('campaign_id', $id)))
            ->when($filters['pic'] ?? null, fn (Builder $q, int $id) => $q->whereHas('collaboration', fn (Builder $c) => $c->where('pic_user_id', $id)))
            ->when($filters['dari'] ?? null, fn (Builder $q, string $date) => $q->where('created_at', '>=', $date))
            ->when($filters['sampai'] ?? null, fn (Builder $q, string $date) => $q->where('created_at', '<', CarbonImmutable::parse($date)->addDay()->toDateString()))
            // Yang belum lunas lebih dulu, lalu terbaru.
            ->orderByRaw('CASE WHEN status IN (?, ?) THEN 0 ELSE 1 END', PaymentRequestStatus::openValues())
            ->latest('id');
    }

    public function show(Request $request, PaymentRequest $paymentRequest, ActivityHistory $history): Response
    {
        Gate::authorize('view', $paymentRequest);

        $paymentRequest->load([
            ...PaymentPresenter::SUMMARY_RELATIONS,
            'terms.attachments.uploader',
            'terms.markedPaidBy',
            'attachments.uploader',
            'notes.author',
            'canceller',
            'collaboration.talent.attachments',
        ]);
        $user = $request->user();
        $collaboration = $paymentRequest->collaboration;
        $talent = $collaboration->talent;

        return Inertia::render('internal/keuangan/pengajuan/show', [
            'paymentRequest' => PaymentPresenter::detail($paymentRequest, $user),
            'notes' => $paymentRequest->notes->map(fn (PaymentRequestNote $note) => [
                'id' => $note->id,
                'body' => $note->body,
                'by' => $note->author?->name,
                'at' => $note->created_at?->toIso8601String(),
            ])->values(),
            // KTP/NPWP dari profil talent untuk Finance dan Admin (FR-PAY-03).
            'identityDocuments' => $user->can('viewSensitive', $talent)
                ? collect([DocumentCategory::Ktp, DocumentCategory::Npwp])
                    ->map(fn (DocumentCategory $category) => [
                        'category' => ['value' => $category->value, 'label' => $category->label()],
                        'file' => ($file = $talent->identityDocument($category))
                            ? PaymentPresenter::file($file, route('internal.talent.dokumen', [$talent, $file->ulid]))
                            : null,
                    ])->values()
                : null,
            // Bukti konten tayang dari kerja sama ini.
            'publishedDeliverables' => $collaboration->deliverables()
                ->where('status', DeliverableStatus::Published->value)
                ->with(DeliverablePresenter::SUMMARY_RELATIONS)
                ->get()
                ->map(fn (Deliverable $deliverable) => DeliverablePresenter::summary($deliverable))
                ->values(),
            'collaborationStatus' => ['label' => $collaboration->status->label(), 'badge' => $collaboration->status->badge()],
            'formOptions' => $user->can('update', $paymentRequest) ? PaymentPresenter::formOptions($collaboration, $user, $paymentRequest) : null,
            'activities' => $user->can('viewActivity', $paymentRequest)
                ? ActivityResource::collection($history->for($paymentRequest))->resolve($request)
                : null,
            'can' => [
                'update' => $user->can('update', $paymentRequest),
                'cancel' => $user->can('cancel', $paymentRequest),
                'markPaid' => $user->can('markPaid', $paymentRequest),
                'revertPaid' => $user->can('revertPaid', $paymentRequest),
                'addNote' => $user->can('addNote', $paymentRequest),
                'manageDocuments' => $user->can('manageDocuments', $paymentRequest),
                'viewCollaboration' => $user->can('view', $collaboration),
                'viewTalent' => $user->can('view', $talent),
                'viewDeliverables' => $user->can('viewAny', Deliverable::class),
            ],
        ]);
    }

    public function store(Request $request, Collaboration $collaboration, SavePaymentRequest $save): RedirectResponse
    {
        Gate::authorize('create', [PaymentRequest::class, $collaboration]);

        [$data, $documents] = $this->validated($request);
        $paymentRequest = $save->create($collaboration, $data, $documents, $request->user());

        return to_route('internal.keuangan.pengajuan.show', $paymentRequest)->with('success', "Pengajuan {$paymentRequest->reference_no} dibuat.");
    }

    public function update(Request $request, PaymentRequest $paymentRequest, SavePaymentRequest $save): RedirectResponse
    {
        Gate::authorize('update', $paymentRequest);

        [$data, $documents] = $this->validated($request);
        $save->update($paymentRequest, $data, $documents, $request->user());

        return back()->with('success', 'Perubahan pengajuan disimpan.');
    }

    public function cancel(Request $request, PaymentRequest $paymentRequest, CancelPaymentRequest $cancel): RedirectResponse
    {
        Gate::authorize('cancel', $paymentRequest);

        $data = $request->validate(['reason' => ['required', 'string', 'max:2000']], [], ['reason' => 'alasan pembatalan']);
        $cancel->handle($paymentRequest, $data['reason'], $request->user());

        return back()->with('success', "Pengajuan {$paymentRequest->reference_no} dibatalkan.");
    }

    public function storeNote(Request $request, PaymentRequest $paymentRequest, ActivityRecorder $recorder, Notifier $notifier): RedirectResponse
    {
        Gate::authorize('addNote', $paymentRequest);

        $data = $request->validate(['body' => ['required', 'string', 'max:2000']], [], ['body' => 'catatan']);

        $paymentRequest->notes()->create(['body' => trim($data['body']), 'author_id' => $request->user()->id]);
        $recorder->action($paymentRequest, 'note_added', 'Catatan Finance ditambahkan');
        $notifier->send(
            [$paymentRequest->creator, ...Notifier::picOrAdmins($paymentRequest->collaboration)],
            new PaymentNoteAdded($paymentRequest, $data['body']),
        );

        return back()->with('success', 'Catatan ditambahkan.');
    }

    public function storeDocument(Request $request, PaymentRequest $paymentRequest, StoreAttachment $store, ActivityRecorder $recorder): RedirectResponse
    {
        Gate::authorize('manageDocuments', $paymentRequest);

        $data = $request->validate([
            'category' => ['required', Rule::in(self::uploadCategories())],
            'file' => ['required', ...StoreAttachment::RULES],
        ], [], ['category' => 'jenis dokumen', 'file' => 'dokumen']);

        $category = DocumentCategory::from($data['category']);
        $file = $store->handle($paymentRequest, SavePaymentRequest::FOLDER, $data['file'], $category, $request->user());
        $recorder->action($paymentRequest, 'document_uploaded', "Dokumen {$category->label()} diunggah", ['file' => $file->original_name]);

        return back()->with('success', 'Dokumen diunggah.');
    }

    public function downloadDocument(PaymentRequest $paymentRequest, string $attachment): StreamedResponse
    {
        Gate::authorize('view', $paymentRequest);

        $file = $paymentRequest->attachments()->where('ulid', $attachment)->firstOrFail();
        abort_unless(Storage::disk($file->disk)->exists($file->path), 404);

        return Storage::disk($file->disk)->download($file->path, $file->original_name);
    }

    public function destroyDocument(PaymentRequest $paymentRequest, string $attachment, StoreAttachment $store, ActivityRecorder $recorder): RedirectResponse
    {
        Gate::authorize('manageDocuments', $paymentRequest);

        /** @var Attachment $file */
        $file = $paymentRequest->attachments()->where('ulid', $attachment)->firstOrFail();
        $required = $paymentRequest->paymentType?->requiredDocuments() ?? [];
        $sameCategory = $paymentRequest->attachments()->where('category', $file->category->value)->count();
        if (in_array($file->category, $required, true) && $sameCategory <= 1) {
            return back()->with('error', "{$file->category->label()} wajib untuk jenis pembayaran ini; unggah penggantinya dulu sebelum menghapus.");
        }

        $store->delete($file);
        $recorder->action($paymentRequest, 'document_deleted', "Dokumen {$file->category->label()} dihapus", ['file' => $file->original_name]);

        return back()->with('success', 'Dokumen dihapus.');
    }

    /**
     * @return list<string>
     */
    public static function uploadCategories(): array
    {
        return array_map(fn (DocumentCategory $c) => $c->value, [DocumentCategory::Invoice, DocumentCategory::Contract, DocumentCategory::ContentProof, DocumentCategory::Other]);
    }

    /**
     * @return array{0: array<string, mixed>, 1: list<array{category: string, file: UploadedFile}>}
     */
    private function validated(Request $request): array
    {
        $bankRequired = $request->user()->can('viewBank', PaymentRequest::class) ? 'required' : 'prohibited';

        $data = $request->validate([
            'payment_type_id' => ['required', 'integer', Rule::exists('payment_types', 'id')],
            'reason' => ['required', 'string', 'max:2000'],
            'recipient_name' => ['required', 'string', 'max:255'],
            'bank_name' => [$bankRequired, 'nullable', 'string', 'max:100'],
            'bank_account_number' => [$bankRequired, 'nullable', 'string', 'max:50', 'regex:/^[0-9 .-]+$/'],
            'bank_account_holder' => [$bankRequired, 'nullable', 'string', 'max:255'],
            'terms' => ['required', 'array', 'min:1', 'max:'.SavePaymentRequest::MAX_TERMS],
            'terms.*.ulid' => ['nullable', 'string', 'size:26', 'distinct'],
            'terms.*.name' => ['required', 'string', 'max:100'],
            'terms.*.amount' => ['required', 'numeric', 'min:1', 'max:9999999999999', 'decimal:0,2'],
            'terms.*.due_date' => ['nullable', 'date'],
            'documents' => ['nullable', 'array', 'max:10'],
            'documents.*.category' => ['required', Rule::in(self::uploadCategories())],
            'documents.*.file' => ['required', ...StoreAttachment::RULES],
        ], [
            'terms.required' => 'Tambahkan minimal satu termin.',
            'bank_account_number.regex' => 'Nomor rekening hanya boleh berisi angka.',
            'bank_name.prohibited' => 'Anda tidak dapat mengubah data rekening.',
            'bank_account_number.prohibited' => 'Anda tidak dapat mengubah data rekening.',
            'bank_account_holder.prohibited' => 'Anda tidak dapat mengubah data rekening.',
        ], [
            'payment_type_id' => 'jenis pembayaran',
            'reason' => 'alasan',
            'recipient_name' => 'nama penerima',
            'bank_name' => 'nama bank',
            'bank_account_number' => 'nomor rekening',
            'bank_account_holder' => 'nama pemilik rekening',
            'terms.*.name' => 'nama termin',
            'terms.*.amount' => 'nominal termin',
            'terms.*.due_date' => 'jatuh tempo',
            'documents.*.category' => 'jenis dokumen',
            'documents.*.file' => 'dokumen',
        ]);

        $documents = array_values(array_map(
            fn (array $document) => ['category' => $document['category'], 'file' => $document['file']],
            $data['documents'] ?? [],
        ));
        unset($data['documents']);

        return [$data, $documents];
    }

    /**
     * @param  callable(): Builder<PaymentRequest>  $base
     * @return array<string, int|float>
     */
    private function summary(callable $base): array
    {
        $open = PaymentRequestStatus::openValues();
        $outstandingCents = (int) DB::table('payment_terms')
            ->join('payment_requests', 'payment_requests.id', '=', 'payment_terms.payment_request_id')
            ->whereIn('payment_requests.id', $base()->open()->select('payment_requests.id'))
            ->where('payment_terms.status', PaymentTermStatus::Unpaid->value)
            ->sum(DB::raw('ROUND(payment_terms.amount * 100)'));
        $overdue = DB::table('payment_terms')
            ->whereIn('payment_request_id', $base()->open()->select('payment_requests.id'))
            ->where('status', PaymentTermStatus::Unpaid->value)
            ->where('due_date', '<', PaymentRequest::today()->toDateString())
            ->count();

        return [
            'unpaid' => $base()->where('status', $open[0])->count(),
            'partially_paid' => $base()->where('status', $open[1])->count(),
            'outstanding' => $outstandingCents / 100,
            'overdue_terms' => $overdue,
        ];
    }

    private function search(Builder $query, string $term): void
    {
        $like = SearchTerm::like($term);

        $query->where(fn (Builder $q) => $q
            ->whereRaw('LOWER(reference_no) LIKE ?', [$like])
            ->orWhereRaw('LOWER(recipient_name) LIKE ?', [$like])
            ->orWhereHas('collaboration', fn (Builder $c) => $c->where(fn (Builder $c) => $c
                ->whereRaw('LOWER(reference_no) LIKE ?', [$like])
                ->orWhereHas('talent', fn (Builder $t) => $t->withTrashed()->whereRaw('LOWER(name) LIKE ?', [$like])))));
    }
}
