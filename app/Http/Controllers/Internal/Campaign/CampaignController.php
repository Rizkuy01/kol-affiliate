<?php

namespace App\Http\Controllers\Internal\Campaign;

use App\Domain\ActivityLog\ActivityHistory;
use App\Domain\Campaign\Actions\ChangeCampaignStatus;
use App\Domain\Campaign\Actions\SaveCampaign;
use App\Domain\Campaign\Enums\CampaignStatus;
use App\Domain\Campaign\Models\Campaign;
use App\Domain\Collaboration\Enums\CollaborationStatus;
use App\Domain\Collaboration\Models\Collaboration;
use App\Domain\Content\Enums\DeliverableStatus;
use App\Domain\Content\Models\Deliverable;
use App\Domain\Content\Support\DeliverablePresenter;
use App\Domain\Export\Exporter;
use App\Domain\Export\ExportSheet;
use App\Domain\Export\Sheets\CampaignSheet;
use App\Domain\Payment\Enums\PaymentRequestStatus;
use App\Domain\Payment\Enums\PaymentTermStatus;
use App\Domain\Payment\Models\PaymentRequest;
use App\Domain\Payment\Models\PaymentTerm;
use App\Domain\Product\Models\ProductAllocation;
use App\Domain\Shared\Support\PerPage;
use App\Domain\Shared\Support\SearchTerm;
use App\Http\Controllers\Controller;
use App\Http\Requests\Internal\CampaignRequest;
use App\Http\Resources\Internal\ActivityResource;
use App\Http\Resources\Internal\CampaignResource;
use App\Http\Resources\Internal\CollaborationResource;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Campaign (FR-CMP-01..03).
 */
class CampaignController extends Controller
{
    /** Batas konten tayang yang dikirim ke galeri di detail campaign. */
    private const GALLERY_LIMIT = 200;

    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', Campaign::class);

        $filters = $this->listFilters($request);

        $campaigns = $this->listQuery($filters)
            ->with('pic')
            ->paginate(PerPage::from($request))
            ->withQueryString()
            ->through(fn (Campaign $campaign) => CampaignResource::make($campaign)->resolve($request));

        $counts = Campaign::query()->select('status', DB::raw('count(*) as total'))->groupBy('status')->pluck('total', 'status');

        return Inertia::render('internal/campaign/index', [
            'campaigns' => $campaigns,
            'filters' => [
                'cari' => $filters['cari'] ?? '',
                'status' => $filters['status'] ?? '',
                'pic' => (string) ($filters['pic'] ?? ''),
            ],
            'summary' => collect(CampaignStatus::cases())
                ->mapWithKeys(fn (CampaignStatus $s) => [$s->value => (int) ($counts[$s->value] ?? 0)])
                ->put('total', (int) $counts->sum()),
            'statuses' => CampaignStatus::options(),
            'pics' => $this->picOptions(),
            'canCreate' => $request->user()->can('create', Campaign::class),
        ]);
    }

    /** Export daftar campaign sesuai filter aktif (FR-DAT-03). */
    public function export(Request $request, Exporter $exporter): StreamedResponse
    {
        Gate::authorize('viewAny', Campaign::class);

        $filters = $this->listFilters($request);

        return $exporter->download(
            CampaignSheet::make($this->listQuery($filters), ExportSheet::describeFilters($filters)),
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
            'status' => ['nullable', Rule::enum(CampaignStatus::class)],
            'pic' => ['nullable', 'integer'],
        ]);
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return Builder<Campaign>
     */
    private function listQuery(array $filters): Builder
    {
        return Campaign::query()
            ->when($filters['cari'] ?? null, fn (Builder $q, string $term) => $this->search($q, $term))
            ->when($filters['status'] ?? null, fn (Builder $q, string $status) => $q->where('status', $status))
            ->when($filters['pic'] ?? null, fn (Builder $q, int $id) => $q->where('pic_user_id', $id))
            ->orderByDesc('start_date')
            ->orderByDesc('id');
    }

    public function create(Request $request): Response
    {
        Gate::authorize('create', Campaign::class);

        return Inertia::render('internal/campaign/form', [
            'campaign' => null,
            'defaultPicId' => $request->user()->id,
            'pics' => $this->picOptions(),
        ]);
    }

    public function store(CampaignRequest $request, SaveCampaign $save): RedirectResponse
    {
        Gate::authorize('create', Campaign::class);

        $campaign = $save->handle(new Campaign, $request->validated());

        return to_route('internal.campaign.show', $campaign)->with('success', "Campaign {$campaign->code} dibuat sebagai Draft.");
    }

    public function show(Request $request, Campaign $campaign, ActivityHistory $history): Response
    {
        Gate::authorize('view', $campaign);

        $campaign->load('pic');
        $user = $request->user();

        $collaborations = $campaign->collaborations()
            ->visibleTo($user)
            ->with(['talent', 'campaign', 'pic'])
            ->latest('id')
            ->get();

        $activeCollaborations = $campaign->collaborations()->where('status', '!=', CollaborationStatus::Cancelled->value)->select('id');

        // FR-CMP-03: progres konten dari kerja sama yang tidak dibatalkan; konten yang dibatalkan tidak dihitung.
        $deliverables = Deliverable::query()
            ->whereIn('collaboration_id', $campaign->collaborations()->where('status', '!=', CollaborationStatus::Cancelled->value)->select('id'))
            ->where('status', '!=', DeliverableStatus::Cancelled->value);

        return Inertia::render('internal/campaign/show', [
            'campaign' => CampaignResource::make($campaign)->resolve($request),
            'collaborations' => CollaborationResource::collection($collaborations)->resolve($request),
            'summary' => [
                'collaborations' => $collaborations->count(),
                'talents' => $collaborations->pluck('talent_id')->unique()->count(),
                // Nilai barter dihitung dari alokasi, tanpa kerja sama yang dibatalkan (SRS §4.6).
                'barter_value' => (int) ProductAllocation::query()
                    ->whereIn('collaboration_id', $campaign->collaborations()->where('status', '!=', CollaborationStatus::Cancelled->value)->select('id'))
                    ->sum(DB::raw('quantity * unit_value')),
                // Pembayaran dari pengajuan yang tidak dibatalkan (FR-CMP-03).
                'payment_submitted' => $this->paymentTotal($activeCollaborations, paid: false),
                'payment_paid' => $this->paymentTotal($activeCollaborations, paid: true),
                'deliverables_published' => (clone $deliverables)->where('status', DeliverableStatus::Published->value)->count(),
                'deliverables_total' => (clone $deliverables)->count(),
            ],
            // Galeri konten tayang dari kerja sama yang terlihat oleh pengguna, terbaru lebih dulu.
            'publishedDeliverables' => $user->can('viewAny', Deliverable::class)
                ? Deliverable::query()
                    ->whereIn('collaboration_id', $collaborations->reject(fn (Collaboration $c) => $c->status === CollaborationStatus::Cancelled)->modelKeys())
                    ->where('status', DeliverableStatus::Published->value)
                    ->whereNotNull('content_url')
                    ->with(DeliverablePresenter::SUMMARY_RELATIONS)
                    ->latest('published_at')
                    ->latest('id')
                    ->limit(self::GALLERY_LIMIT)
                    ->get()
                    ->map(fn (Deliverable $deliverable) => DeliverablePresenter::summary($deliverable))
                    ->all()
                : null,
            'activities' => $user->can('viewActivity', $campaign)
                ? ActivityResource::collection($history->for($campaign))->resolve($request)
                : null,
            'can' => [
                'createCollaboration' => $user->can('create', Collaboration::class) && $campaign->acceptsCollaborations(),
                'update' => $user->can('update', $campaign),
                'changeStatus' => $user->can('changeStatus', $campaign),
                'delete' => $user->can('delete', $campaign),
            ],
        ]);
    }

    /**
     * Total nominal pengajuan (diajukan) atau termin yang sudah dibayar, tanpa pengajuan dibatalkan.
     *
     * @param  HasMany<Collaboration, Campaign>  $collaborations  Subquery id kerja sama.
     */
    private function paymentTotal(HasMany $collaborations, bool $paid): float
    {
        $requests = PaymentRequest::query()
            ->whereIn('collaboration_id', $collaborations)
            ->where('status', '!=', PaymentRequestStatus::Cancelled->value);

        $cents = $paid
            ? PaymentTerm::query()->whereIn('payment_request_id', $requests->select('id'))->where('status', PaymentTermStatus::Paid->value)->sum(DB::raw('ROUND(amount * 100)'))
            : $requests->sum(DB::raw('ROUND(total_amount * 100)'));

        return (int) $cents / 100;
    }

    public function edit(Request $request, Campaign $campaign): Response
    {
        Gate::authorize('update', $campaign);

        $campaign->load('pic');

        return Inertia::render('internal/campaign/form', [
            'campaign' => CampaignResource::make($campaign)->resolve($request),
            'defaultPicId' => $campaign->pic_user_id,
            'pics' => $this->picOptions($campaign->pic_user_id),
        ]);
    }

    public function update(CampaignRequest $request, Campaign $campaign, SaveCampaign $save): RedirectResponse
    {
        Gate::authorize('update', $campaign);

        $save->handle($campaign, $request->validated());

        return to_route('internal.campaign.show', $campaign)->with('success', 'Perubahan campaign disimpan.');
    }

    public function changeStatus(Request $request, Campaign $campaign, ChangeCampaignStatus $change): RedirectResponse
    {
        Gate::authorize('changeStatus', $campaign);

        $data = $request->validate(['status' => ['required', Rule::enum(CampaignStatus::class)]]);

        $change->handle($campaign, CampaignStatus::from($data['status']));

        return back()->with('success', "Status campaign menjadi {$campaign->status->label()}.");
    }

    public function destroy(Campaign $campaign): RedirectResponse
    {
        Gate::authorize('delete', $campaign);

        $campaign->delete();

        return to_route('internal.campaign.index')->with('success', "Campaign {$campaign->code} dihapus.");
    }

    /**
     * Pencarian global: kode, nama, deskripsi, tujuan, PIC, dan status.
     *
     * @param  Builder<Campaign>  $query
     */
    private function search(Builder $query, string $term): void
    {
        $like = SearchTerm::like($term);
        $statuses = SearchTerm::matchingKeys(
            collect(CampaignStatus::cases())->mapWithKeys(fn (CampaignStatus $s) => [$s->value => $s->label()])->all(),
            $term,
        );

        $query->where(function (Builder $q) use ($like, $statuses) {
            $q->whereRaw('LOWER(code) LIKE ?', [$like])
                ->orWhereRaw('LOWER(name) LIKE ?', [$like])
                ->orWhereRaw('LOWER(description) LIKE ?', [$like])
                ->orWhereRaw('LOWER(objective) LIKE ?', [$like])
                ->orWhereHas('pic', fn (Builder $p) => $p->whereRaw('LOWER(name) LIKE ?', [$like]));

            if ($statuses !== []) {
                $q->orWhereIn('status', $statuses);
            }
        });
    }

    /**
     * Pengguna internal aktif sebagai pilihan PIC. PIC lama tetap disertakan
     * walau akunnya sudah nonaktif, agar form edit tidak kehilangan nilainya.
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
