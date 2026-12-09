<?php

namespace App\Http\Controllers\Internal\Product;

use App\Domain\Product\Models\Product;
use App\Domain\Shared\Support\PerPage;
use App\Domain\Shared\Support\SearchTerm;
use App\Http\Controllers\Controller;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Master produk (FR-PRD-01).
 */
class ProductController extends Controller
{
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', Product::class);

        $filters = $request->validate([
            'cari' => ['nullable', 'string', 'max:100'],
            'kategori' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::in(['aktif', 'nonaktif'])],
        ]);

        $user = $request->user();

        $products = Product::query()
            ->withCount('allocations')
            ->withSum('allocations as allocated_quantity', 'quantity')
            ->when($filters['cari'] ?? null, fn (Builder $q, string $term) => $this->search($q, $term))
            ->when($filters['kategori'] ?? null, fn (Builder $q, string $category) => $q->where('category', $category))
            ->when($filters['status'] ?? null, fn (Builder $q, string $status) => $q->where('is_active', $status === 'aktif'))
            ->orderByDesc('is_active')
            ->orderBy('name')
            ->paginate(PerPage::from($request))
            ->withQueryString()
            ->through(fn (Product $product) => [
                'ulid' => $product->ulid,
                'sku' => $product->sku,
                'name' => $product->name,
                'category' => $product->category,
                'reference_value' => $product->reference_value,
                'is_active' => $product->is_active,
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

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('create', Product::class);

        $product = Product::create($this->validated($request));

        return back()->with('success', "Produk {$product->sku} ditambahkan.");
    }

    public function update(Request $request, Product $product): RedirectResponse
    {
        Gate::authorize('update', $product);

        $product->update($this->validated($request, $product));

        return back()->with('success', 'Perubahan produk disimpan.');
    }

    public function toggleActive(Product $product): RedirectResponse
    {
        Gate::authorize('update', $product);

        $product->update(['is_active' => ! $product->is_active]);

        return back()->with('success', $product->is_active ? 'Produk diaktifkan.' : 'Produk dinonaktifkan dan tidak dapat dipilih untuk alokasi baru.');
    }

    public function destroy(Product $product): RedirectResponse
    {
        Gate::authorize('delete', $product);

        $product->delete();

        return back()->with('success', 'Produk dihapus.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, ?Product $product = null): array
    {
        $request->merge([
            'sku' => strtoupper(trim((string) $request->input('sku'))),
            'category' => filled($request->input('category')) ? trim((string) $request->input('category')) : null,
        ]);

        return $request->validate([
            'sku' => ['required', 'string', 'max:50', 'regex:/^[A-Z0-9][A-Z0-9\-_.\/]*$/', Rule::unique('products', 'sku')->ignore($product)],
            'name' => ['required', 'string', 'max:150'],
            'category' => ['nullable', 'string', 'max:100'],
            'reference_value' => ['required', 'integer', 'min:0', 'max:1000000000000'],
        ], [
            'sku.regex' => 'SKU hanya boleh berisi huruf, angka, dan tanda - _ . /',
            'sku.unique' => 'SKU sudah dipakai produk lain.',
        ], [
            'sku' => 'SKU',
            'name' => 'nama',
            'category' => 'kategori',
            'reference_value' => 'nilai acuan',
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
