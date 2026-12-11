<?php

namespace App\Http\Controllers\Internal\Collaboration;

use App\Domain\ActivityLog\ActivityHistory;
use App\Domain\Campaign\Enums\CampaignStatus;
use App\Domain\Campaign\Models\Campaign;
use App\Domain\Collaboration\Actions\ChangeCollaborationStatus;
use App\Domain\Collaboration\Actions\SaveCollaboration;
use App\Domain\Collaboration\Enums\CollaborationStatus;
use App\Domain\Collaboration\Enums\CollaborationType;
use App\Domain\Collaboration\Models\Collaboration;
use App\Domain\Collaboration\Support\CompletionBlockers;
use App\Domain\Content\Models\Deliverable;
use App\Domain\Content\Support\DeliverablePresenter;
use App\Domain\Export\Exporter;
use App\Domain\Export\ExportSheet;
use App\Domain\Export\Sheets\CollaborationSheet;
use App\Domain\Payment\Models\PaymentRequest;
use App\Domain\Payment\Support\PaymentPresenter;
use App\Domain\Product\Models\Product;
use App\Domain\Product\Models\ProductAllocation;
use App\Domain\Shared\Support\PerPage;
use App\Domain\Shared\Support\SearchTerm;
use App\Domain\Shipment\Models\Shipment;
use App\Domain\Shipment\Support\ShipmentPresenter;
use App\Domain\Talent\Models\Talent;
use App\Http\Controllers\Controller;
use App\Http\Requests\Internal\CollaborationRequest;
use App\Http\Resources\Internal\ActivityResource;
use App\Http\Resources\Internal\CollaborationResource;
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
 * Collaboration (FR-COL-01..07).
 */
class CollaborationController extends Controller
{
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', Collaboration::class);

        $user = $request->user();

        $filters = $this->listFilters($request);

        $collaborations = $this->listQuery($filters, $user)
            ->with(['talent', 'campaign', 'pic'])
            ->paginate(PerPage::from($request))
            ->withQueryString()
            ->through(fn (Collaboration $collaboration) => CollaborationResource::make($collaboration)->resolve($request));

        $counts = Collaboration::query()->visibleTo($user)
            ->select('status', DB::raw('count(*) as total'))
            ->groupBy('status')
            ->pluck('total', 'status');

        return Inertia::render('internal/collaboration/index', [
            'collaborations' => $collaborations,
            'filters' => [
                'cari' => $filters['cari'] ?? '',
                'status' => $filters['status'] ?? '',
                'jenis' => $filters['jenis'] ?? '',
                'campaign' => (string) ($filters['campaign'] ?? ''),
                'pic' => (string) ($filters['pic'] ?? ''),
            ],
            'summary' => [
                'total' => (int) $counts->sum(),
                'open' => (int) collect(CollaborationStatus::cases())
                    ->filter(fn (CollaborationStatus $s) => $s->isOpen())
                    ->sum(fn (CollaborationStatus $s) => $counts[$s->value] ?? 0),
                'draft' => (int) ($counts[CollaborationStatus::Draft->value] ?? 0),
                'completed' => (int) ($counts[CollaborationStatus::Completed->value] ?? 0),
            ],
            'statuses' => CollaborationStatus::options(),
            'types' => CollaborationType::options(),
            'presetFilter' => ($filters['belum_kirim'] ?? false) ? ['param' => 'belum_kirim', 'label' => 'Produk belum dikirim'] : null,
            'campaigns' => Campaign::query()->orderByDesc('start_date')->get(['id', 'code', 'name'])
                ->map(fn (Campaign $c) => ['value' => (string) $c->id, 'label' => "{$c->code} · {$c->name}"])
                ->all(),
            'pics' => $this->picOptions(),
            'limitedToPayments' => Collaboration::isLimitedToPayments($user),
            'canCreate' => $user->can('create', Collaboration::class),
        ]);
    }

    /** Export daftar kerja sama sesuai filter aktif dan batas akses pengguna (FR-DAT-03). */
    public function export(Request $request, Exporter $exporter): StreamedResponse
    {
        Gate::authorize('viewAny', Collaboration::class);

        $filters = $this->listFilters($request);

        return $exporter->download(
            CollaborationSheet::make('Daftar kerja sama', $this->listQuery($filters, $request->user()), ExportSheet::describeFilters($filters)),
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
            'status' => ['nullable', Rule::enum(CollaborationStatus::class)],
            'jenis' => ['nullable', Rule::enum(CollaborationType::class)],
            'campaign' => ['nullable', 'string', 'max:30'],
            'pic' => ['nullable', 'integer'],
            'belum_kirim' => ['nullable', 'boolean'],
        ]);
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return Builder<Collaboration>
     */
    private function listQuery(array $filters, User $user): Builder
    {
        return Collaboration::query()
            ->visibleTo($user)
            ->when($filters['cari'] ?? null, fn (Builder $q, string $term) => $this->search($q, $term))
            ->when($filters['status'] ?? null, fn (Builder $q, string $status) => $q->where('status', $status))
            ->when($filters['jenis'] ?? null, fn (Builder $q, string $type) => $q->where('type', $type))
            ->when($filters['campaign'] ?? null, fn (Builder $q, string $campaign) => $campaign === 'tanpa'
                ? $q->whereNull('campaign_id')
                : $q->where('campaign_id', (int) $campaign))
            ->when($filters['pic'] ?? null, fn (Builder $q, int $id) => $q->where('pic_user_id', $id))
            ->when($filters['belum_kirim'] ?? false, fn (Builder $q) => $q->withUnshippedAllocations())
            ->latest('id');
    }

    public function create(Request $request): Response
    {
        Gate::authorize('create', Collaboration::class);

        $talent = $request->filled('talent') ? Talent::query()->where('ulid', $request->query('talent'))->first() : null;
        $campaign = $request->filled('campaign') ? Campaign::query()->where('ulid', $request->query('campaign'))->first() : null;

        return Inertia::render('internal/collaboration/form', [
            'collaboration' => null,
            // Prefill dari tombol "Buat kerja sama" di halaman talent atau campaign.
            'initialTalent' => $talent ? $this->talentOption($talent) : null,
            'initialCampaignId' => $campaign?->acceptsCollaborations() ? $campaign->id : null,
            'defaultPicId' => $request->user()->id,
            ...$this->formOptions(),
        ]);
    }

    public function store(CollaborationRequest $request, SaveCollaboration $save): RedirectResponse
    {
        Gate::authorize('create', Collaboration::class);

        $collaboration = $save->handle(new Collaboration, $request->validated());

        return to_route('internal.collaboration.show', $collaboration)
            ->with('success', "Kerja sama {$collaboration->reference_no} dibuat sebagai Draft.");
    }

    public function show(Request $request, Collaboration $collaboration, ActivityHistory $history, CompletionBlockers $blockers): Response
    {
        Gate::authorize('view', $collaboration);

        $collaboration->load([
            'talent.socialAccounts', 'campaign', 'pic', 'attachments.uploader',
            'allocations' => fn ($q) => $q->withShippedQuantity()->with('product.images'),
        ]);
        $user = $request->user();

        return Inertia::render('internal/collaboration/show', [
            'collaboration' => CollaborationResource::make($collaboration)->resolve($request),
            'talentUsername' => ($account = $collaboration->talent->socialAccounts->first()) ? '@'.$account->username : null,
            'documents' => $collaboration->attachments->map(fn ($attachment) => [
                'ulid' => $attachment->ulid,
                'category' => $attachment->category->label(),
                'original_name' => $attachment->original_name,
                'size_bytes' => $attachment->size_bytes,
                'uploaded_by' => $attachment->uploader?->name,
                'created_at' => $attachment->created_at?->toIso8601String(),
                'url' => route('internal.collaboration.dokumen.download', [$collaboration, $attachment->ulid]),
            ])->values(),
            'documentCategories' => DocumentController::categoryOptions(),
            'allocations' => $collaboration->allocations->map(fn (ProductAllocation $allocation) => [
                'ulid' => $allocation->ulid,
                'product' => [
                    'ulid' => $allocation->product->ulid,
                    'cover_url' => $allocation->product->coverUrl(),
                    'sku' => $allocation->product->sku,
                    'name' => $allocation->product->name,
                    'category' => $allocation->product->category,
                    'is_active' => $allocation->product->is_active,
                ],
                'quantity' => $allocation->quantity,
                'unit_value' => $allocation->unit_value,
                'total_value' => $allocation->totalValue(),
                'shipped_quantity' => $allocation->shippedQuantity(),
                'notes' => $allocation->notes,
            ])->values(),
            // Produk aktif yang belum dialokasikan; hanya dikirim bila pengguna dapat menambah alokasi.
            'productOptions' => $user->can('manageProducts', $collaboration)
                ? Product::query()->where('is_active', true)->whereNotIn('id', $collaboration->allocations->pluck('product_id'))->orderBy('name')->get(['id', 'sku', 'name', 'category', 'reference_value'])
                    ->map(fn (Product $product) => $product->only(['id', 'sku', 'name', 'category', 'reference_value']))
                    ->all()
                : [],
            'shipments' => $user->can('viewAny', Shipment::class)
                ? $collaboration->shipments()->with(ShipmentPresenter::SUMMARY_RELATIONS)->get()
                    ->map(fn (Shipment $shipment) => ShipmentPresenter::summary($shipment))->values()
                : null,
            'shipmentForm' => $user->can('create', [Shipment::class, $collaboration])
                ? ShipmentPresenter::formOptions($collaboration)
                : null,
            'deliverables' => $user->can('viewAny', Deliverable::class)
                ? $collaboration->deliverables()->with(DeliverablePresenter::SUMMARY_RELATIONS)->get()
                    ->map(fn (Deliverable $deliverable) => DeliverablePresenter::summary($deliverable))->values()
                : null,
            'deliverableForm' => $user->can('create', [Deliverable::class, $collaboration])
                ? DeliverablePresenter::formOptions()
                : null,
            'paymentRequests' => $user->can('viewAny', PaymentRequest::class)
                ? $collaboration->paymentRequests()->with(PaymentPresenter::SUMMARY_RELATIONS)->get()
                    ->map(fn (PaymentRequest $paymentRequest) => PaymentPresenter::summary($paymentRequest))->values()
                : null,
            'paymentForm' => $user->can('create', [PaymentRequest::class, $collaboration])
                ? PaymentPresenter::formOptions($collaboration, $user)
                : null,
            'completionBlockers' => $collaboration->status === CollaborationStatus::InProgress ? $blockers->for($collaboration) : [],
            'activities' => $user->can('viewActivity', $collaboration)
                ? ActivityResource::collection($history->for($collaboration))->resolve($request)
                : null,
            'can' => [
                'update' => $user->can('update', $collaboration),
                'changeStatus' => $user->can('changeStatus', $collaboration),
                'delete' => $user->can('delete', $collaboration),
                'manageDocuments' => $user->can('manageDocuments', $collaboration),
                'manageProducts' => $user->can('manageProducts', $collaboration),
                'createShipment' => $user->can('create', [Shipment::class, $collaboration]),
                'createDeliverable' => $user->can('create', [Deliverable::class, $collaboration]),
                'createPayment' => $user->can('create', [PaymentRequest::class, $collaboration]),
            ],
        ]);
    }

    public function edit(Request $request, Collaboration $collaboration): Response
    {
        Gate::authorize('update', $collaboration);

        $collaboration->load(['talent', 'campaign', 'pic']);

        return Inertia::render('internal/collaboration/form', [
            'collaboration' => CollaborationResource::make($collaboration)->resolve($request),
            'initialTalent' => $this->talentOption($collaboration->talent),
            'initialCampaignId' => $collaboration->campaign_id,
            'defaultPicId' => $collaboration->pic_user_id,
            ...$this->formOptions($collaboration),
        ]);
    }

    public function update(CollaborationRequest $request, Collaboration $collaboration, SaveCollaboration $save): RedirectResponse
    {
        Gate::authorize('update', $collaboration);

        $save->handle($collaboration, $request->validated());

        return to_route('internal.collaboration.show', $collaboration)->with('success', 'Perubahan kerja sama disimpan.');
    }

    public function changeStatus(Request $request, Collaboration $collaboration, ChangeCollaborationStatus $change): RedirectResponse
    {
        Gate::authorize('changeStatus', $collaboration);

        $data = $request->validate([
            'status' => ['required', Rule::enum(CollaborationStatus::class)],
            'completion_exception_note' => ['nullable', 'string', 'max:2000'],
        ]);

        $change->handle($collaboration, CollaborationStatus::from($data['status']), $data['completion_exception_note'] ?? null);

        return back()->with('success', "Status kerja sama menjadi {$collaboration->status->label()}.");
    }

    public function destroy(Collaboration $collaboration): RedirectResponse
    {
        Gate::authorize('delete', $collaboration);

        $collaboration->delete();

        return to_route('internal.collaboration.index')->with('success', "Kerja sama {$collaboration->reference_no} dihapus.");
    }

    /**
     * Pencarian global: nomor referensi, talent, campaign, PIC, jenis, dan status.
     *
     * @param  Builder<Collaboration>  $query
     */
    private function search(Builder $query, string $term): void
    {
        $like = SearchTerm::like($term);
        $statuses = SearchTerm::matchingKeys(
            collect(CollaborationStatus::cases())->mapWithKeys(fn (CollaborationStatus $s) => [$s->value => $s->label()])->all(),
            $term,
        );
        $types = SearchTerm::matchingKeys(
            collect(CollaborationType::cases())->mapWithKeys(fn (CollaborationType $t) => [$t->value => $t->label()])->all(),
            $term,
        );

        $query->where(function (Builder $q) use ($like, $statuses, $types) {
            $q->whereRaw('LOWER(reference_no) LIKE ?', [$like])
                ->orWhereHas('talent', fn (Builder $t) => $t->withTrashed()->whereRaw('LOWER(name) LIKE ?', [$like]))
                ->orWhereHas('campaign', fn (Builder $c) => $c->withTrashed()->where(fn (Builder $c) => $c
                    ->whereRaw('LOWER(name) LIKE ?', [$like])
                    ->orWhereRaw('LOWER(code) LIKE ?', [$like])))
                ->orWhereHas('pic', fn (Builder $p) => $p->whereRaw('LOWER(name) LIKE ?', [$like]));

            if ($statuses !== []) {
                $q->orWhereIn('status', $statuses);
            }

            if ($types !== []) {
                $q->orWhereIn('type', $types);
            }
        });
    }

    /**
     * @return array<string, mixed>
     */
    private function formOptions(?Collaboration $collaboration = null): array
    {
        $currentCampaignId = $collaboration?->campaign_id;

        return [
            'types' => CollaborationType::options(),
            // Campaign yang masih Draft/Berjalan, ditambah campaign yang sudah terpasang.
            'campaigns' => Campaign::query()
                ->withTrashed()
                ->where(fn (Builder $q) => $q
                    ->where(fn (Builder $q) => $q->whereNull('deleted_at')->whereIn('status', [CampaignStatus::Draft, CampaignStatus::Active]))
                    ->when($currentCampaignId, fn (Builder $q) => $q->orWhereKey($currentCampaignId)))
                ->orderByDesc('start_date')
                ->get(['id', 'code', 'name', 'status'])
                ->map(fn (Campaign $c) => ['value' => (string) $c->id, 'label' => "{$c->code} · {$c->name} ({$c->status->label()})"])
                ->all(),
            'pics' => $this->picOptions($collaboration?->pic_user_id),
            'canCreateTalent' => request()->user()->can('create', Talent::class),
        ];
    }

    /**
     * @return array{id: int, name: string, type_label: string|null, is_kol: bool, is_affiliate: bool}
     */
    private function talentOption(Talent $talent): array
    {
        return [
            'id' => $talent->id,
            'name' => $talent->name,
            'type_label' => $talent->type()?->label(),
            'is_kol' => $talent->is_kol,
            'is_affiliate' => $talent->is_affiliate,
        ];
    }

    /**
     * Pengguna internal aktif sebagai pilihan PIC, ditambah PIC yang sudah terpasang.
     *
     * @return list<array{value: string, label: string}>
     */
    private function picOptions(?int $currentPicId = null): array
    {
        return User::query()
            ->internal()
            ->where(fn (Builder $q) => $q->where('is_active', true)->when($currentPicId, fn (Builder $q) => $q->orWhereKey($currentPicId)))
            ->orderBy('name')
            ->get(['id', 'name'])
            ->map(fn (User $user) => ['value' => (string) $user->id, 'label' => $user->name])
            ->all();
    }
}
