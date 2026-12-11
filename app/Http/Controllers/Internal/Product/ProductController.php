<?php

namespace App\Http\Controllers\Internal\Product;

use App\Domain\ActivityLog\ActivityHistory;
use App\Domain\Collaboration\Enums\CollaborationStatus;
use App\Domain\Export\Exporter;
use App\Domain\Export\ExportSheet;
use App\Domain\Export\Sheets\ProductSheet;
use App\Domain\Product\Actions\ManageProductImages;
use App\Domain\Product\Models\Product;
use App\Domain\Product\Models\ProductAllocation;
use App\Domain\Product\Models\ProductImage;
use App\Domain\Shared\Support\PerPage;
use App\Domain\Shared\Support\SearchTerm;
use App\Http\Controllers\Controller;
use App\Http\Resources\Internal\ActivityResource;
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
 * Master produk dan detailnya (FR-PRD-01): deskripsi, komposisi, harga per pcs, dan gambar.
 */
class ProductController extends Controller
{
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', Product::class);

        $filters = $this->listFilters($request);

        $user = $request->user();

        $products = $this->listQuery($filters)
            ->with('images')
            ->withCount('allocations')
            ->withSum('allocations as allocated_quantity', 'quantity')
            ->paginate(PerPage::from($request))
            ->withQueryString()
            ->through(fn (Product $product) => [
                'ulid' => $product->ulid,
                'sku' => $product->sku,
                'name' => $product->name,
                'category' => $product->category,
                'reference_value' => $product->reference_value,
                'is_active' => $product->is_active,
                'cover_url' => $product->coverUrl(),
                'image_count' => $product->images->count(),
                'allocated_quantity' => (int) $product->allocated_quantity,
                'can_delete' => $user->can('delete', $product),
            ]);

        return Inertia::render('internal/produk/index', [
            'products' => $products,
            'filters' => [
                'cari' => $filters['cari'] ?? '',
                'kategori' => $filters['kategori'] ?? '',
                'status' => $filters['status'] ?? '',
            ],
            'categories' => $this->categories(),
            'summary' => [
                'total' => Product::query()->count(),
                'active' => Product::query()->where('is_active', true)->count(),
                'allocated' => Product::query()->has('allocations')->count(),
            ],
            'canManage' => $user->can('create', Product::class),
        ]);
    }

    /** Export daftar produk sesuai filter aktif (FR-DAT-03). */
    public function export(Request $request, Exporter $exporter): StreamedResponse
    {
        Gate::authorize('viewAny', Product::class);

        $filters = $this->listFilters($request);

        return $exporter->download(
            ProductSheet::make($this->listQuery($filters), ExportSheet::describeFilters($filters)),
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
            'kategori' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::in(['aktif', 'nonaktif'])],
        ]);
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return Builder<Product>
     */
    private function listQuery(array $filters): Builder
    {
        return Product::query()
            ->when($filters['cari'] ?? null, fn (Builder $q, string $term) => $this->search($q, $term))
            ->when($filters['kategori'] ?? null, fn (Builder $q, string $category) => $q->where('category', $category))
            ->when($filters['status'] ?? null, fn (Builder $q, string $status) => $q->where('is_active', $status === 'aktif'))
            ->orderByDesc('is_active')
            ->orderBy('name');
    }

    public function create(): Response
    {
        Gate::authorize('create', Product::class);

        return Inertia::render('internal/produk/form', [
            'product' => null,
            'categories' => $this->categories(),
            'imageRules' => $this->imageRules(),
        ]);
    }

    public function store(Request $request, ManageProductImages $images): RedirectResponse
    {
        Gate::authorize('create', Product::class);

        $data = $this->validated($request, withImages: true);
        unset($data['images']);

        $product = DB::transaction(function () use ($data, $request, $images) {
            $product = Product::create($data);
            $images->upload($product, array_values($request->file('images', [])), $request->user());

            return $product;
        });

        return to_route('internal.produk.show', $product)->with('success', "Produk {$product->sku} ditambahkan.");
    }

    public function show(Request $request, Product $product, ActivityHistory $history): Response
    {
        Gate::authorize('view', $product);

        $user = $request->user();
        $product->load('images');

        // Hanya kerja sama yang boleh dilihat pengguna (Finance dibatasi Policy kerja sama).
        $visible = fn () => ProductAllocation::query()
            ->where('product_id', $product->id)
            ->whereHas('collaboration', fn (Builder $q) => $q->withoutTrashed()->visibleTo($user));

        $allocations = $visible()
            ->with(['collaboration.talent', 'collaboration.campaign'])
            ->latest('id')
            ->paginate(PerPage::from($request))
            ->withQueryString();

        // Ringkasan dihitung dari semua alokasi, bukan hanya halaman yang tampil.
        $counted = $visible()->whereHas('collaboration', fn (Builder $q) => $q->where('status', '!=', CollaborationStatus::Cancelled->value));
        $summary = (clone $counted)
            ->selectRaw('coalesce(sum(quantity), 0) as quantity, coalesce(sum(quantity * unit_value), 0) as total_value, count(distinct collaboration_id) as collaborations')
            ->toBase()
            ->first();

        return Inertia::render('internal/produk/show', [
            'product' => [
                ...$this->payload($product),
                'images' => $product->images->map(fn (ProductImage $image) => $image->toPayload())->values(),
                'created_at' => $product->created_at?->toIso8601String(),
                'updated_at' => $product->updated_at?->toIso8601String(),
            ],
            'allocations' => $allocations->through(fn (ProductAllocation $allocation) => [
                'ulid' => $allocation->ulid,
                'quantity' => $allocation->quantity,
                'unit_value' => $allocation->unit_value,
                'total_value' => $allocation->totalValue(),
                'collaboration' => [
                    'ulid' => $allocation->collaboration->ulid,
                    'reference_no' => $allocation->collaboration->reference_no,
                    'talent' => $allocation->collaboration->talent?->name,
                    'campaign' => $allocation->collaboration->campaign?->name,
                    'status' => [
                        'value' => $allocation->collaboration->status->value,
                        'label' => $allocation->collaboration->status->label(),
                        'badge' => $allocation->collaboration->status->badge(),
                    ],
                ],
            ]),
            'summary' => [
                'quantity' => (int) $summary->quantity,
                'total_value' => (int) $summary->total_value,
                'collaborations' => (int) $summary->collaborations,
            ],
            'activities' => $user->can('activity_log.view')
                ? ActivityResource::collection($history->for($product))->resolve($request)
                : null,
            'can' => [
                'update' => $user->can('update', $product),
                'delete' => $user->can('delete', $product),
            ],
        ]);
    }

    public function edit(Product $product): Response
    {
        Gate::authorize('update', $product);

        $product->load('images');

        return Inertia::render('internal/produk/form', [
            'product' => [
                ...$this->payload($product),
                'images' => $product->images->map(fn (ProductImage $image) => $image->toPayload())->values(),
            ],
            'categories' => $this->categories(),
            'imageRules' => $this->imageRules(),
        ]);
    }

    public function update(Request $request, Product $product): RedirectResponse
    {
        Gate::authorize('update', $product);

        $product->update($this->validated($request, $product));

        return to_route('internal.produk.show', $product)->with('success', 'Perubahan produk disimpan.');
    }

    public function toggleActive(Product $product): RedirectResponse
    {
        Gate::authorize('update', $product);

        $product->update(['is_active' => ! $product->is_active]);

        return back()->with('success', $product->is_active ? 'Produk diaktifkan.' : 'Produk dinonaktifkan dan tidak dapat dipilih untuk alokasi baru.');
    }

    public function destroy(Product $product, ManageProductImages $images): RedirectResponse
    {
        Gate::authorize('delete', $product);

        $images->deleteAll($product);
        $product->delete();

        return to_route('internal.produk.index')->with('success', 'Produk dihapus.');
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(Product $product): array
    {
        return [
            'ulid' => $product->ulid,
            'sku' => $product->sku,
            'name' => $product->name,
            'category' => $product->category,
            'description' => $product->description,
            'composition' => $product->composition,
            'reference_value' => $product->reference_value,
            'is_active' => $product->is_active,
        ];
    }

    /**
     * @return array{max_images: int, max_size_mb: int, accept: string}
     */
    private function imageRules(): array
    {
        return [
            'max_images' => ManageProductImages::MAX_IMAGES,
            'max_size_mb' => 5,
            'accept' => '.jpg,.jpeg,.png,.webp',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, ?Product $product = null, bool $withImages = false): array
    {
        $imageRules = $withImages ? [
            'images' => ['nullable', 'array', 'max:'.ManageProductImages::MAX_IMAGES],
            'images.*' => ManageProductImages::RULES,
        ] : [];

        $request->merge([
            'sku' => strtoupper(trim((string) $request->input('sku'))),
            'category' => filled($request->input('category')) ? trim((string) $request->input('category')) : null,
        ]);

        return $request->validate([
            'sku' => ['required', 'string', 'max:50', 'regex:/^[A-Z0-9][A-Z0-9\-_.\/]*$/', Rule::unique('products', 'sku')->ignore($product)],
            'name' => ['required', 'string', 'max:150'],
            'category' => ['nullable', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:5000'],
            'composition' => ['nullable', 'string', 'max:5000'],
            'reference_value' => ['required', 'integer', 'min:0', 'max:1000000000000'],
            ...$imageRules,
        ], [
            'images.max' => 'Maksimal '.ManageProductImages::MAX_IMAGES.' gambar per produk.',
            'sku.regex' => 'SKU hanya boleh berisi huruf, angka, dan tanda - _ . /',
            'sku.unique' => 'SKU sudah dipakai produk lain.',
        ], [
            'sku' => 'SKU',
            'name' => 'nama',
            'category' => 'kategori',
            'description' => 'deskripsi',
            'composition' => 'komposisi',
            'reference_value' => 'harga per pcs',
            'images' => 'gambar',
            'images.*' => 'gambar',
        ]);
    }

    /**
     * @return list<string>
     */
    private function categories(): array
    {
        return Product::query()->whereNotNull('category')->distinct()->orderBy('category')->pluck('category')->all();
    }

    private function search(Builder $query, string $term): void
    {
        $like = SearchTerm::like($term);
        $states = SearchTerm::matchingActiveStates($term);

        $query->where(function (Builder $q) use ($like, $states) {
            $q->whereRaw('LOWER(sku) LIKE ?', [$like])
                ->orWhereRaw('LOWER(name) LIKE ?', [$like])
                ->orWhereRaw('LOWER(category) LIKE ?', [$like]);

            if ($states !== []) {
                $q->orWhereIn('is_active', $states);
            }
        });
    }
}
