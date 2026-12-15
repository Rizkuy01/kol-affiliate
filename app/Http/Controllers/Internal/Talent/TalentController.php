<?php

namespace App\Http\Controllers\Internal\Talent;

use App\Domain\ActivityLog\ActivityHistory;
use App\Domain\Collaboration\Models\Collaboration;
use App\Domain\Content\Models\Deliverable;
use App\Domain\Content\Support\DeliverablePresenter;
use App\Domain\Export\Exporter;
use App\Domain\Export\ExportSheet;
use App\Domain\Export\Sheets\TalentSheet;
use App\Domain\MasterData\Models\MasterDataModel;
use App\Domain\MasterData\Models\Niche;
use App\Domain\MasterData\Models\Platform;
use App\Domain\Shared\Support\PerPage;
use App\Domain\Shared\Support\SearchTerm;
use App\Domain\Shared\Support\SocialUsername;
use App\Domain\Talent\Actions\AnonymizeTalent;
use App\Domain\Talent\Actions\SaveTalent;
use App\Domain\Talent\Enums\TalentStatus;
use App\Domain\Talent\Enums\TalentType;
use App\Domain\Talent\Models\Talent;
use App\Domain\Talent\Models\TalentInvitation;
use App\Domain\Talent\Support\DuplicateTalentFinder;
use App\Http\Controllers\Controller;
use App\Http\Requests\Internal\TalentRequest;
use App\Http\Resources\Internal\ActivityResource;
use App\Http\Resources\Internal\CollaborationResource;
use App\Http\Resources\Internal\TalentListResource;
use App\Http\Resources\Internal\TalentResource;
use App\Http\Resources\Internal\TalentSensitiveResource;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Daftar, form, dan detail talent (FR-TAL-01–06, SRS §6.1 `/app/talent`).
 */
class TalentController extends Controller
{
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', Talent::class);

        $filters = $this->listFilters($request);

        $talents = $this->listQuery($filters)
            ->with(['niches', 'socialAccounts.platform'])
            ->paginate(PerPage::from($request))
            ->withQueryString()
            ->through(fn (Talent $talent) => TalentListResource::make($talent)->resolve($request));

        $statusCounts = Talent::query()->select('status', DB::raw('count(*) as total'))->groupBy('status')->pluck('total', 'status');

        return Inertia::render('internal/talent/index', [
            'talents' => $talents,
            'presetFilter' => ($filters['portal'] ?? null) === 'belum' ? ['param' => 'portal', 'label' => 'Belum mengaktifkan akun portal'] : null,
            'filters' => [
                'tipe' => $filters['tipe'] ?? '',
                'cari' => $filters['cari'] ?? '',
                'status' => $filters['status'] ?? '',
                'niche' => (string) ($filters['niche'] ?? ''),
                'platform' => (string) ($filters['platform'] ?? ''),
            ],
            'summary' => [
                'total' => (int) $statusCounts->sum(),
                'active' => (int) ($statusCounts[TalentStatus::Active->value] ?? 0),
                'prospect' => (int) ($statusCounts[TalentStatus::Prospect->value] ?? 0),
            ],
            'statuses' => TalentStatus::options(),
            'niches' => $this->options(Niche::query()->orderBy('name')),
            'platforms' => $this->options(Platform::query()->orderBy('name')),
            'canCreate' => $request->user()->can('create', Talent::class),
        ]);
    }

    /** Export daftar talent sesuai filter aktif (FR-DAT-03); data sensitif hanya untuk yang berhak. */
    public function export(Request $request, Exporter $exporter): StreamedResponse
    {
        Gate::authorize('viewAny', Talent::class);

        $filters = $this->listFilters($request);

        return $exporter->download(
            TalentSheet::make($this->listQuery($filters), ExportSheet::describeFilters($filters), $request->user()),
            (string) $request->query('format', 'xlsx'),
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function listFilters(Request $request): array
    {
        return $request->validate([
            'tipe' => ['nullable', Rule::enum(TalentType::class)],
            'cari' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::enum(TalentStatus::class)],
            'niche' => ['nullable', 'integer'],
            'platform' => ['nullable', 'integer'],
            'portal' => ['nullable', Rule::in(['belum'])],
        ]);
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return Builder<Talent>
     */
    private function listQuery(array $filters): Builder
    {
        return Talent::query()
            ->when($filters['tipe'] ?? null, fn (Builder $q, string $tipe) => TalentType::from($tipe)->apply($q))
            ->when($filters['cari'] ?? null, fn (Builder $q, string $term) => $this->search($q, $term))
            ->when($filters['status'] ?? null, fn (Builder $q, string $status) => $q->where('status', $status))
            ->when($filters['niche'] ?? null, fn (Builder $q, int $id) => $q->whereHas('niches', fn (Builder $n) => $n->whereKey($id)))
            ->when($filters['platform'] ?? null, fn (Builder $q, int $id) => $q->whereHas('socialAccounts', fn (Builder $s) => $s->where('platform_id', $id)))
            ->when(($filters['portal'] ?? null) === 'belum', fn (Builder $q) => $q->pendingActivation())
            ->orderBy('name');
    }

    public function create(): Response
    {
        Gate::authorize('create', Talent::class);

        return Inertia::render('internal/talent/form', [
            'talent' => null,
            ...$this->formOptions(),
        ]);
    }

    public function store(TalentRequest $request, SaveTalent $save, DuplicateTalentFinder $finder): RedirectResponse
    {
        Gate::authorize('create', Talent::class);

        $data = $request->validated();

        if (! $request->boolean('confirm_duplicate')) {
            $this->warnAboutDuplicates($finder, $data);
        }

        $talent = $save->handle(new Talent, $data);

        return to_route('internal.talent.show', $talent)->with('success', "Talent {$talent->name} ditambahkan.");
    }

    /**
     * Pencarian talent untuk pilihan di form lain, mis. form collaboration (FR-COL-01).
     * Respons JSON, maksimal 10 hasil.
     */
    public function lookup(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', Talent::class);

        $term = trim((string) $request->query('q', ''));

        $talents = Talent::query()
            ->with('socialAccounts')
            ->whereNull('anonymized_at')
            ->when($term !== '', fn (Builder $q) => $this->search($q, $term))
            ->orderBy('name')
            ->limit(10)
            ->get();

        return response()->json($talents->map(fn (Talent $talent) => $this->lookupItem($talent))->all());
    }

    /**
     * Tambah talent cepat dari form lain tanpa meninggalkan halaman (FR-COL-02).
     * Hanya data dasar; profil lengkap dilengkapi di halaman talent.
     */
    public function quickStore(Request $request, SaveTalent $save, DuplicateTalentFinder $finder): JsonResponse
    {
        Gate::authorize('create', Talent::class);

        $request->merge(['email' => filled($request->input('email')) ? trim((string) $request->input('email')) : null]);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'email' => ['nullable', 'email', 'max:150'],
            'phone' => ['nullable', 'string', TalentRequest::PHONE_RULE],
            'is_kol' => ['boolean'],
            'is_affiliate' => ['boolean'],
        ], [], ['name' => 'nama', 'phone' => 'nomor telepon']);

        if (! $request->boolean('is_kol') && ! $request->boolean('is_affiliate')) {
            throw ValidationException::withMessages(['is_kol' => 'Pilih minimal satu tipe: KOL atau Affiliate.']);
        }

        if (! $request->boolean('confirm_duplicate')) {
            $this->warnAboutDuplicates($finder, $data);
        }

        $talent = $save->handle(new Talent, [
            ...$data,
            'is_kol' => $request->boolean('is_kol'),
            'is_affiliate' => $request->boolean('is_affiliate'),
            'status' => TalentStatus::Active->value,
        ]);

        return response()->json($this->lookupItem($talent->load('socialAccounts')), 201);
    }

    public function show(Request $request, Talent $talent, ActivityHistory $history): Response
    {
        Gate::authorize('view', $talent);

        $talent->load(['niches', 'socialAccounts.platform', 'addresses', 'user', 'latestInvitation.sender', 'attachments', 'anonymizedBy']);
        $user = $request->user();

        // Tab Konten: semua deliverable talent lintas kerja sama; yang masih berjalan di atas, deadline terdekat dulu.
        $deliverables = $user->can('viewAny', Deliverable::class)
            ? $talent->deliverables()->with(DeliverablePresenter::SUMMARY_RELATIONS)->orderBy('deliverables.deadline')->orderBy('deliverables.id')->get()
                ->sortBy(fn (Deliverable $d) => $d->status->isFinal() ? 1 : 0)->values()
            : null;

        return Inertia::render('internal/talent/show', [
            'talent' => TalentResource::make($talent)->resolve($request),
            'collaborations' => $user->can('viewAny', Collaboration::class)
                ? CollaborationResource::collection(
                    $talent->collaborations()->visibleTo($user)->with(['talent', 'campaign', 'pic'])->latest('id')->get(),
                )->resolve($request)
                : null,
            'canCreateCollaboration' => $user->can('create', Collaboration::class),
            'invitationValidHours' => TalentInvitation::validHours(),
            'deliverables' => $deliverables?->map(fn (Deliverable $d) => DeliverablePresenter::summary($d))->all(),
            'deliverableCounts' => $deliverables ? DeliverablePresenter::counts($deliverables) : null,
            'sensitive' => $user->can('viewSensitive', $talent)
                ? TalentSensitiveResource::make($talent)->resolve($request)
                : null,
            'activities' => $user->can('viewActivity', $talent)
                ? ActivityResource::collection($history->for($talent))->resolve($request)
                : null,
            'can' => [
                'update' => $user->can('update', $talent),
                'delete' => $user->can('delete', $talent),
                'updateSensitive' => $user->can('updateSensitive', $talent),
                'managePortalAccount' => $user->can('managePortalAccount', $talent),
                'anonymize' => $user->can('anonymize', $talent),
            ],
            'anonymizeBlocker' => $user->can('anonymize', $talent) ? AnonymizeTalent::blocker($talent) : null,
        ]);
    }

    public function edit(Request $request, Talent $talent): Response
    {
        Gate::authorize('update', $talent);

        $talent->load(['niches', 'socialAccounts.platform', 'addresses', 'user', 'latestInvitation']);

        return Inertia::render('internal/talent/form', [
            'talent' => TalentResource::make($talent)->resolve($request),
            ...$this->formOptions($talent),
        ]);
    }

    public function update(TalentRequest $request, Talent $talent, SaveTalent $save): RedirectResponse
    {
        Gate::authorize('update', $talent);

        $save->handle($talent, $request->validated());

        return to_route('internal.talent.show', $talent)->with('success', 'Perubahan data talent disimpan.');
    }

    /**
     * FR-TAL-06: soft delete; data dan riwayatnya tetap ada. Akun portal ikut dinonaktifkan.
     */
    public function destroy(Talent $talent): RedirectResponse
    {
        Gate::authorize('delete', $talent);

        DB::transaction(function () use ($talent) {
            $talent->user?->update(['is_active' => false]);
            $talent->delete();
        });

        return to_route('internal.talent.index')->with('success', "Talent {$talent->name} dihapus.");
    }

    /** FR-PDP-03/04: anonimisasi permanen, konfirmasi ketik ulang nama. */
    public function anonymize(Request $request, Talent $talent, AnonymizeTalent $anonymize): RedirectResponse
    {
        Gate::authorize('anonymize', $talent);

        $data = $request->validate([
            'confirm_name' => ['required', 'string', 'max:150'],
            'reason' => ['required', 'string', 'max:500'],
        ], [], ['confirm_name' => 'nama talent', 'reason' => 'alasan']);

        $anonymize->handle($talent, $data['confirm_name'], $data['reason'], $request->user());

        return to_route('internal.talent.show', $talent)->with('success', 'Talent dianonimkan. Data pribadinya sudah dihapus permanen.');
    }

    /**
     * @param  Builder<Talent>  $query
     */
    private function search(Builder $query, string $term): void
    {
        $like = SearchTerm::like($term);
        $username = '%'.SocialUsername::normalize($term).'%';
        $digits = ltrim((string) preg_replace('/\D+/', '', $term), '0');
        $statuses = SearchTerm::matchingKeys(
            collect(TalentStatus::cases())->mapWithKeys(fn (TalentStatus $s) => [$s->value => $s->label()])->all(),
            $term,
        );
        $types = SearchTerm::matchingKeys(
            collect(TalentType::cases())->mapWithKeys(fn (TalentType $t) => [$t->value => $t->label()])->all(),
            $term,
        );

        // Pencarian global: semua kolom yang tampil di tabel (nama, kontak,
        // akun sosial & platformnya, niche, tipe, status).
        $query->where(function (Builder $q) use ($like, $username, $digits, $statuses, $types) {
            $q->whereRaw('LOWER(name) LIKE ?', [$like])
                ->orWhereRaw('LOWER(email) LIKE ?', [$like])
                ->orWhereHas('socialAccounts', fn (Builder $s) => $s
                    ->where('username', 'like', $username)
                    ->orWhereHas('platform', fn (Builder $p) => $p->whereRaw('LOWER(name) LIKE ?', [$like])))
                ->orWhereHas('niches', fn (Builder $n) => $n->whereRaw('LOWER(name) LIKE ?', [$like]));

            if ($statuses !== []) {
                $q->orWhereIn('status', $statuses);
            }

            foreach ($types as $type) {
                $q->orWhere(fn (Builder $t) => TalentType::from($type)->apply($t));
            }

            // Telepon disimpan +62...; cocokkan tanpa awalan 0 agar "0812" menemukan "+62812".
            if (strlen($digits) >= 4) {
                $q->orWhere('phone', 'like', '%'.$digits.'%');
            }
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    /**
     * @return array{id: int, ulid: string, name: string, type_label: string|null, is_kol: bool, is_affiliate: bool, username: string|null, status_label: string}
     */
    private function lookupItem(Talent $talent): array
    {
        $account = $talent->socialAccounts->first();

        return [
            'id' => $talent->id,
            'ulid' => $talent->ulid,
            'name' => $talent->name,
            'type_label' => $talent->type()?->label(),
            'is_kol' => $talent->is_kol,
            'is_affiliate' => $talent->is_affiliate,
            'username' => $account ? '@'.$account->username : null,
            'status_label' => $talent->status->label(),
        ];
    }

    private function warnAboutDuplicates(DuplicateTalentFinder $finder, array $data): void
    {
        $duplicates = $finder->find($data['email'] ?? null, $data['phone'] ?? null, $data['social_accounts'] ?? []);

        if ($duplicates === []) {
            return;
        }

        $list = implode('; ', array_map(
            fn (array $d) => $d['name'].' ('.implode(', ', $d['reasons']).')',
            $duplicates,
        ));

        throw ValidationException::withMessages([
            'duplicate' => "Kemungkinan data ganda dengan talent yang sudah ada: {$list}.",
        ]);
    }

    /**
     * Pilihan form: master data aktif, ditambah yang sudah terpasang walaupun nonaktif.
     *
     * @return array<string, mixed>
     */
    private function formOptions(?Talent $talent = null): array
    {
        $nicheIds = $talent?->niches->pluck('id')->all() ?? [];
        $platformIds = $talent?->socialAccounts->pluck('platform_id')->all() ?? [];

        return [
            'statuses' => TalentStatus::options(),
            'niches' => $this->options(Niche::query()->where(fn (Builder $q) => $q->where('is_active', true)->orWhereIn('id', $nicheIds))->orderBy('name')),
            'platforms' => $this->options(Platform::query()->where(fn (Builder $q) => $q->where('is_active', true)->orWhereIn('id', $platformIds))->orderBy('name')),
        ];
    }

    /**
     * @param  Builder<MasterDataModel>  $query
     * @return list<array{value: string, label: string}>
     */
    private function options(Builder $query): array
    {
        return $query->get(['id', 'name'])
            ->map(fn ($row) => ['value' => (string) $row->id, 'label' => $row->name])
            ->values()
            ->all();
    }
}
