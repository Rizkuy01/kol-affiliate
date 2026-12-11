<?php

namespace App\Http\Controllers\Internal\Content;

use App\Domain\ActivityLog\ActivityHistory;
use App\Domain\ActivityLog\ActivityRecorder;
use App\Domain\Campaign\Models\Campaign;
use App\Domain\Collaboration\Models\Collaboration;
use App\Domain\Content\Actions\BulkChangeDeliverableStatus;
use App\Domain\Content\Actions\ChangeDeliverableStatus;
use App\Domain\Content\Actions\ReviewContentSubmission;
use App\Domain\Content\Actions\SaveDeliverable;
use App\Domain\Content\Actions\SubmitContent;
use App\Domain\Content\Enums\DeliverableStatus;
use App\Domain\Content\Models\ContentSubmission;
use App\Domain\Content\Models\Deliverable;
use App\Domain\Content\Models\DeliverableNote;
use App\Domain\Content\Support\DeliverablePresenter;
use App\Domain\Export\Exporter;
use App\Domain\Export\ExportSheet;
use App\Domain\Export\Sheets\DeliverableSheet;
use App\Domain\MasterData\Models\Platform;
use App\Domain\Shared\Support\PerPage;
use App\Domain\Shared\Support\SearchTerm;
use App\Http\Controllers\Controller;
use App\Http\Resources\Internal\ActivityResource;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Konten dan deliverables (FR-CNT-01..07): daftar global, detail, dan pengelolaan oleh Admin.
 */
class DeliverableController extends Controller
{
    /** Batas jumlah konten per ubah status massal. */
    public const BULK_LIMIT = 100;

    /** Pilihan filter penanda di daftar konten. */
    private const FLAGS = ['terlambat', 'mendekati', 'review', 'kiriman', 'diterima'];

    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', Deliverable::class);

        $filters = $this->listFilters($request);

        $base = fn () => Deliverable::query()->whereHas('collaboration');

        $deliverables = $this->listQuery($filters)
            ->with(DeliverablePresenter::SUMMARY_RELATIONS)
            ->paginate(PerPage::from($request))
            ->withQueryString()
            ->through(fn (Deliverable $deliverable) => [
                ...DeliverablePresenter::summary($deliverable),
                'next_statuses' => array_map(fn (DeliverableStatus $s) => $s->value, $deliverable->status->nextStatuses()),
            ]);

        $today = Deliverable::today();
        $user = $request->user();

        return Inertia::render('internal/konten/index', [
            'deliverables' => $deliverables,
            'filters' => [
                'cari' => $filters['cari'] ?? '',
                'status' => $filters['status'] ?? '',
                'platform' => (string) ($filters['platform'] ?? ''),
                'pic' => (string) ($filters['pic'] ?? ''),
                'campaign' => (string) ($filters['campaign'] ?? ''),
                'penanda' => $filters['penanda'] ?? '',
                'dari' => $filters['dari'] ?? '',
                'sampai' => $filters['sampai'] ?? '',
            ],
            'summary' => [
                'in_review' => $base()->where('status', DeliverableStatus::InReview->value)->count(),
                'due_soon' => $base()->dueSoon()->count(),
                'overdue' => $base()->overdue()->count(),
                'published_this_month' => $base()->where('status', DeliverableStatus::Published->value)
                    ->whereBetween('published_at', [$today->startOfMonth()->toDateString(), $today->endOfMonth()->toDateString()])
                    ->count(),
            ],
            'dueSoonDays' => Deliverable::DUE_SOON_DAYS,
            'statuses' => DeliverableStatus::options(),
            'statusOptions' => DeliverablePresenter::statusOptions(),
            'platforms' => Platform::query()->orderBy('name')->get(['id', 'name'])
                ->map(fn (Platform $p) => ['value' => (string) $p->id, 'label' => $p->name])->all(),
            'campaigns' => Campaign::query()->orderByDesc('start_date')->get(['id', 'code', 'name'])
                ->map(fn (Campaign $c) => ['value' => (string) $c->id, 'label' => "{$c->code} · {$c->name}"])->all(),
            'pics' => User::query()->internal()->orderBy('name')->get(['id', 'name'])
                ->map(fn (User $u) => ['value' => (string) $u->id, 'label' => $u->name])->all(),
            'canBulkChangeStatus' => $user->can('bulkChangeStatus', Deliverable::class),
        ]);
    }

    /** Export daftar konten sesuai filter aktif (FR-DAT-03). */
    public function export(Request $request, Exporter $exporter): StreamedResponse
    {
        Gate::authorize('viewAny', Deliverable::class);

        $filters = $this->listFilters($request);

        return $exporter->download(
            DeliverableSheet::make('Daftar konten', $this->listQuery($filters), ExportSheet::describeFilters($filters)),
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
            'status' => ['nullable', Rule::enum(DeliverableStatus::class)],
            'platform' => ['nullable', 'integer'],
            'pic' => ['nullable', 'integer'],
            'campaign' => ['nullable', 'integer'],
            'penanda' => ['nullable', Rule::in(self::FLAGS)],
            'dari' => ['nullable', 'date'],
            'sampai' => ['nullable', 'date', 'after_or_equal:dari'],
        ]);
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return Builder<Deliverable>
     */
    private function listQuery(array $filters): Builder
    {
        return Deliverable::query()->whereHas('collaboration')
            ->when($filters['cari'] ?? null, fn (Builder $q, string $term) => $this->search($q, $term))
            ->when($filters['status'] ?? null, fn (Builder $q, string $status) => $q->where('status', $status))
            ->when($filters['platform'] ?? null, fn (Builder $q, int $id) => $q->where('platform_id', $id))
            ->when($filters['pic'] ?? null, fn (Builder $q, int $id) => $q->whereHas('collaboration', fn (Builder $c) => $c->where('pic_user_id', $id)))
            ->when($filters['campaign'] ?? null, fn (Builder $q, int $id) => $q->whereHas('collaboration', fn (Builder $c) => $c->where('campaign_id', $id)))
            ->when(($filters['penanda'] ?? null) === 'terlambat', fn (Builder $q) => $q->overdue())
            ->when(($filters['penanda'] ?? null) === 'mendekati', fn (Builder $q) => $q->dueSoon())
            ->when(($filters['penanda'] ?? null) === 'review', fn (Builder $q) => $q->where('status', DeliverableStatus::InReview->value))
            ->when(($filters['penanda'] ?? null) === 'kiriman', fn (Builder $q) => $q->withPendingSubmission())
            ->when(($filters['penanda'] ?? null) === 'diterima', fn (Builder $q) => $q->receivedNotPublished())
            ->when($filters['dari'] ?? null, fn (Builder $q, string $date) => $q->where('deadline', '>=', $date))
            ->when($filters['sampai'] ?? null, fn (Builder $q, string $date) => $q->where('deadline', '<', CarbonImmutable::parse($date)->addDay()->toDateString()))
            // Yang masih berjalan dulu, deadline terdekat di atas; yang final di bawah.
            ->orderByRaw('CASE WHEN status IN ('.implode(',', array_fill(0, count(DeliverableStatus::openValues()), '?')).') THEN 0 ELSE 1 END', DeliverableStatus::openValues())
            ->orderBy('deadline')
            ->orderBy('id');
    }

    public function show(Request $request, Deliverable $deliverable, ActivityHistory $history): Response
    {
        Gate::authorize('view', $deliverable);

        $deliverable->load([...DeliverablePresenter::SUMMARY_RELATIONS, 'notes.author', 'creator', 'verifier', 'pendingSubmission.submitter']);
        $user = $request->user();
        $collaboration = $deliverable->collaboration;

        return Inertia::render('internal/konten/show', [
            'deliverable' => [
                ...DeliverablePresenter::summary($deliverable),
                'platform_id' => $deliverable->platform_id,
                'content_format_id' => $deliverable->content_format_id,
                'brief' => $deliverable->brief,
                'verified_at' => $deliverable->verified_at?->toIso8601String(),
                'verified_by' => $deliverable->verifier?->name,
                'created_by' => $deliverable->creator?->name,
                'created_at' => $deliverable->created_at?->toIso8601String(),
            ],
            'notes' => $deliverable->notes->map(fn (DeliverableNote $note) => [
                'id' => $note->id,
                'visibility' => $note->visibility,
                'body' => $note->body,
                'by' => $note->author?->name,
                'at' => $note->created_at?->toIso8601String(),
            ])->values(),
            'submission' => $this->submissionProps($deliverable),
            'nextStatuses' => array_map(fn (DeliverableStatus $s) => DeliverablePresenter::status($s), $deliverable->status->nextStatuses()),
            'isFinal' => $deliverable->status->isFinal(),
            'dueSoonDays' => Deliverable::DUE_SOON_DAYS,
            'formOptions' => $user->can('update', $deliverable) ? DeliverablePresenter::formOptions($deliverable) : null,
            'activities' => $user->can('viewActivity', $deliverable)
                ? ActivityResource::collection($history->for($deliverable))->resolve($request)
                : null,
            'can' => [
                'update' => $user->can('update', $deliverable),
                'delete' => $user->can('delete', $deliverable),
                'changeStatus' => $user->can('changeStatus', $deliverable),
                'addNote' => $user->can('addNote', $deliverable),
                'viewCollaboration' => $user->can('view', $collaboration),
                'viewTalent' => $user->can('view', $collaboration->talent),
            ],
        ]);
    }

    public function store(Request $request, Collaboration $collaboration, SaveDeliverable $save): RedirectResponse
    {
        Gate::authorize('create', [Deliverable::class, $collaboration]);

        $data = $this->validated($request, creating: true);
        $created = $save->create($collaboration, $data, $request->user());

        $message = count($created) > 1
            ? count($created).' konten ditambahkan.'
            : "Konten {$created[0]->title} ditambahkan.";

        return back()->with('success', $message);
    }

    public function update(Request $request, Deliverable $deliverable, SaveDeliverable $save): RedirectResponse
    {
        Gate::authorize('update', $deliverable);

        $save->update($deliverable, $this->validated($request, creating: false));

        return back()->with('success', 'Perubahan konten disimpan.');
    }

    public function destroy(Deliverable $deliverable, ActivityRecorder $recorder): RedirectResponse
    {
        Gate::authorize('delete', $deliverable);

        $collaboration = $deliverable->collaboration;
        $title = $deliverable->title;

        DB::transaction(function () use ($deliverable, $collaboration, $title, $recorder) {
            $deliverable->delete();
            $recorder->action($collaboration, 'deliverable_deleted', "Konten {$title} dihapus");
        });

        return to_route('internal.collaboration.show', ['collaboration' => $collaboration, 'tab' => 'konten'])
            ->with('success', "Konten {$title} dihapus.");
    }

    public function changeStatus(Request $request, Deliverable $deliverable, ChangeDeliverableStatus $change): RedirectResponse
    {
        Gate::authorize('changeStatus', $deliverable);

        $data = $request->validate([
            'status' => ['required', Rule::enum(DeliverableStatus::class)],
            ...$this->statusRules(),
            'draft_url' => ['nullable', 'url:http,https', 'max:2048'],
            'content_url' => ['nullable', 'url:http,https', 'max:2048'],
        ], [], $this->statusAttributes());

        $to = DeliverableStatus::from($data['status']);
        $change->handle($deliverable, $to, $data, $request->user());

        return back()->with('success', "Status konten diubah menjadi {$to->label()}.");
    }

    public function acceptSubmission(Request $request, Deliverable $deliverable, ContentSubmission $submission, ReviewContentSubmission $review): RedirectResponse
    {
        Gate::authorize('changeStatus', $deliverable);

        $review->accept($deliverable, $submission, $request->user());

        return back()->with('success', $submission->isFinal() ? 'Link diverifikasi. Konten ditandai Tayang.' : 'Draft disetujui.');
    }

    public function rejectSubmission(Request $request, Deliverable $deliverable, ContentSubmission $submission, ReviewContentSubmission $review): RedirectResponse
    {
        Gate::authorize('changeStatus', $deliverable);

        $data = $request->validate(['reason' => ['required', 'string', 'max:2000']], ['reason.required' => 'Catatan untuk talent wajib diisi.']);
        $review->reject($deliverable, $submission, trim($data['reason']), $request->user());

        return back()->with('success', $submission->isFinal() ? 'Link ditolak. Talent sudah diberi tahu.' : 'Revisi diminta. Talent sudah diberi tahu.');
    }

    /**
     * Kiriman talent yang menunggu dicek.
     *
     * @return array<string, mixed>|null
     */
    private function submissionProps(Deliverable $deliverable): ?array
    {
        $submission = $deliverable->pendingSubmission;
        if (! $submission) {
            return null;
        }

        return [
            'id' => $submission->id,
            'type' => $submission->type,
            'url' => $submission->url,
            'published_at' => $submission->published_at?->toDateString(),
            'note' => $submission->note,
            'by' => $submission->submitter?->name,
            'submitted_at' => $submission->created_at?->toIso8601String(),
            // Terima hanya mengubah status dari status yang wajar untuk jenis kirimannya.
            'can_accept' => $submission->isFinal()
                ? in_array($deliverable->status, SubmitContent::FINAL_FROM, true)
                : $deliverable->status === DeliverableStatus::InReview,
        ];
    }

    public function bulkChangeStatus(Request $request, BulkChangeDeliverableStatus $bulk): RedirectResponse
    {
        Gate::authorize('bulkChangeStatus', Deliverable::class);

        $data = $request->validate([
            'deliverables' => ['required', 'array', 'min:1', 'max:'.self::BULK_LIMIT],
            'deliverables.*' => ['required', 'string', 'distinct'],
            'status' => ['required', Rule::enum(DeliverableStatus::class)],
            ...$this->statusRules(),
            'urls' => ['nullable', 'array'],
            'urls.*' => ['nullable', 'url:http,https', 'max:2048'],
        ], [
            'deliverables.required' => 'Pilih minimal satu konten.',
            'deliverables.max' => 'Maksimal '.self::BULK_LIMIT.' konten sekali ubah.',
        ], [...$this->statusAttributes(), 'urls.*' => 'link']);

        $deliverables = Deliverable::query()
            ->whereIn('ulid', $data['deliverables'])
            ->with('collaboration.talent')
            ->orderBy('deadline')
            ->orderBy('id')
            ->get();

        $to = DeliverableStatus::from($data['status']);
        $result = $bulk->handle(
            $deliverables,
            $to,
            collect($data)->only(['note', 'published_at'])->all(),
            $data['urls'] ?? [],
            $request->user(),
        );

        $changed = count($result['changed']);
        $skipped = count($result['skipped']);
        $message = $changed > 0
            ? "{$changed} konten diubah menjadi {$to->label()}.".($skipped > 0 ? " {$skipped} dilewati." : '')
            : 'Tidak ada konten yang diubah.';

        return back()
            ->with($changed > 0 ? 'success' : 'error', $message)
            ->with('bulkResult', ['status' => $to->label(), ...$result]);
    }

    public function storeNote(Request $request, Deliverable $deliverable, ActivityRecorder $recorder): RedirectResponse
    {
        Gate::authorize('addNote', $deliverable);

        $data = $request->validate([
            'visibility' => ['required', Rule::in(DeliverableNote::VISIBILITIES)],
            'body' => ['required', 'string', 'max:2000'],
        ], [], ['visibility' => 'visibilitas', 'body' => 'catatan']);

        $note = $deliverable->notes()->create([
            'visibility' => $data['visibility'],
            'body' => trim($data['body']),
            'created_by' => $request->user()->id,
        ]);
        $recorder->action($deliverable, 'note_added', $note->isForTalent() ? 'Catatan untuk talent ditambahkan' : 'Catatan internal ditambahkan');

        return back()->with('success', 'Catatan ditambahkan.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, bool $creating): array
    {
        return $request->validate([
            'platform_id' => ['required', 'integer', Rule::exists('platforms', 'id')],
            'content_format_id' => ['required', 'integer', Rule::exists('content_formats', 'id')],
            'title' => ['required', 'string', 'max:150'],
            'brief' => ['nullable', 'string', 'max:5000'],
            'deadline' => ['required', 'date'],
            'draft_url' => ['nullable', 'url:http,https', 'max:2048'],
            ...($creating
                ? ['quantity' => ['required', 'integer', 'min:1', 'max:'.SaveDeliverable::MAX_QUANTITY]]
                : [
                    'content_url' => ['nullable', 'url:http,https', 'max:2048'],
                    'published_at' => ['nullable', 'date', 'before_or_equal:'.Deliverable::today()->toDateString()],
                ]),
        ], [], [
            'platform_id' => 'platform',
            'content_format_id' => 'format',
            'title' => 'judul',
            'deadline' => 'deadline',
            'quantity' => 'jumlah',
            'draft_url' => 'link draft',
            'content_url' => 'link konten',
            'published_at' => 'tanggal tayang',
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function statusRules(): array
    {
        return [
            'note' => ['nullable', 'string', 'max:2000'],
            'published_at' => ['nullable', 'date', 'before_or_equal:'.Deliverable::today()->toDateString()],
        ];
    }

    /**
     * @return array<string, string>
     */
    private function statusAttributes(): array
    {
        return [
            'note' => 'catatan',
            'draft_url' => 'link draft',
            'content_url' => 'link konten',
            'published_at' => 'tanggal tayang',
        ];
    }

    private function search(Builder $query, string $term): void
    {
        $like = SearchTerm::like($term);
        $statuses = SearchTerm::matchingKeys(
            collect(DeliverableStatus::cases())->mapWithKeys(fn (DeliverableStatus $s) => [$s->value => $s->label()])->all(),
            $term,
        );

        $query->where(function (Builder $q) use ($like, $statuses) {
            $q->whereRaw('LOWER(title) LIKE ?', [$like])
                ->orWhereRaw('LOWER(content_url) LIKE ?', [$like])
                ->orWhereHas('platform', fn (Builder $p) => $p->whereRaw('LOWER(name) LIKE ?', [$like]))
                ->orWhereHas('contentFormat', fn (Builder $f) => $f->whereRaw('LOWER(name) LIKE ?', [$like]))
                ->orWhereHas('collaboration', fn (Builder $c) => $c->where(fn (Builder $c) => $c
                    ->whereRaw('LOWER(reference_no) LIKE ?', [$like])
                    ->orWhereHas('talent', fn (Builder $t) => $t->withTrashed()->whereRaw('LOWER(name) LIKE ?', [$like]))))
                ->when($statuses !== [], fn (Builder $q) => $q->orWhereIn('status', $statuses));
        });
    }
}
