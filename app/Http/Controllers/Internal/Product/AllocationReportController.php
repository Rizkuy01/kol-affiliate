<?php

namespace App\Http\Controllers\Internal\Product;

use App\Domain\Campaign\Models\Campaign;
use App\Domain\Collaboration\Enums\CollaborationStatus;
use App\Domain\Product\Models\Product;
use App\Domain\Shared\Support\PerPage;
use App\Domain\Shared\Support\SearchTerm;
use App\Http\Controllers\Controller;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Rekap alokasi produk per produk atau per campaign dalam satu periode (FR-PRD-05, BR-PRD-06).
 * Kerja sama yang dibatalkan atau dihapus tidak dihitung.
 */
class AllocationReportController extends Controller
{
    public function __invoke(Request $request): Response
    {
        Gate::authorize('viewAny', Product::class);

        $filters = $request->validate([
            'per' => ['nullable', Rule::in(['produk', 'campaign'])],
            'cari' => ['nullable', 'string', 'max:100'],
            'dari' => ['nullable', 'date'],
            'sampai' => ['nullable', 'date', 'after_or_equal:dari'],
            'campaign' => ['nullable', 'string', 'max:30'],
            'kategori' => ['nullable', 'string', 'max:100'],
        ], [], ['dari' => 'tanggal awal', 'sampai' => 'tanggal akhir']);

        $per = $filters['per'] ?? 'produk';
        $value = 'SUM(pa.quantity * pa.unit_value)';

        $rows = $per === 'produk'
            ? $this->base($filters)
                ->groupBy('p.id', 'p.ulid', 'p.sku', 'p.name', 'p.category')
                ->select('p.ulid', 'p.sku', 'p.name', 'p.category')
                ->selectRaw('SUM(pa.quantity) as quantity')
                ->selectRaw("{$value} as total_value")
                ->selectRaw('COUNT(DISTINCT c.id) as collaborations')
                ->selectRaw('COUNT(DISTINCT c.talent_id) as talents')
                ->orderByDesc('total_value')
                ->orderBy('p.name')
            : $this->base($filters)
                ->groupBy('cmp.id', 'cmp.ulid', 'cmp.code', 'cmp.name')
                ->select('cmp.ulid', 'cmp.code', 'cmp.name')
                ->selectRaw('SUM(pa.quantity) as quantity')
                ->selectRaw("{$value} as total_value")
                ->selectRaw('COUNT(DISTINCT c.id) as collaborations')
                ->selectRaw('COUNT(DISTINCT pa.product_id) as products')
                ->orderByDesc('total_value')
                ->orderBy('cmp.name');

        $totals = $this->base($filters)
            ->selectRaw('COALESCE(SUM(pa.quantity), 0) as quantity')
            ->selectRaw("COALESCE({$value}, 0) as total_value")
            ->selectRaw('COUNT(DISTINCT c.id) as collaborations')
            ->selectRaw('COUNT(DISTINCT pa.product_id) as products')
            ->first();

        $page = $rows->paginate(PerPage::from($request))->withQueryString();
        $covers = $per === 'produk' ? $this->coverUrls(collect($page->items())->pluck('ulid')->all()) : [];

        return Inertia::render('internal/produk/alokasi', [
            'rows' => $page->through(fn (object $row) => [
                ...(array) $row,
                ...($per === 'produk' ? ['cover_url' => $covers[$row->ulid] ?? null] : []),
                'quantity' => (int) $row->quantity,
                'total_value' => (int) $row->total_value,
                'collaborations' => (int) $row->collaborations,
                ...(isset($row->talents) ? ['talents' => (int) $row->talents] : []),
                ...(isset($row->products) ? ['products' => (int) $row->products] : []),
            ]),
            'totals' => [
                'quantity' => (int) $totals->quantity,
                'total_value' => (int) $totals->total_value,
                'collaborations' => (int) $totals->collaborations,
                'products' => (int) $totals->products,
            ],
            'filters' => [
                'per' => $per,
                'cari' => $filters['cari'] ?? '',
                'dari' => $filters['dari'] ?? '',
                'sampai' => $filters['sampai'] ?? '',
                'campaign' => $filters['campaign'] ?? '',
                'kategori' => $filters['kategori'] ?? '',
            ],
            'campaigns' => Campaign::query()->orderByDesc('start_date')->get(['id', 'code', 'name'])
                ->map(fn (Campaign $c) => ['value' => (string) $c->id, 'label' => "{$c->code} · {$c->name}"])
                ->all(),
            'categories' => Product::query()->whereNotNull('category')->distinct()->orderBy('category')->pluck('category')->all(),
        ]);
    }

    /**
     * URL gambar utama per ulid produk.
     *
     * @param  list<string>  $ulids
     * @return array<string, string>
     */
    private function coverUrls(array $ulids): array
    {
        return Product::query()
            ->whereIn('ulid', $ulids)
            ->with('images')
            ->get()
            ->mapWithKeys(fn (Product $product) => [$product->ulid => $product->coverUrl()])
            ->filter()
            ->all();
    }

    /**
     * Alokasi yang dihitung beserta filternya. Periode memakai tanggal kesepakatan
     * collaboration, atau tanggal alokasi bila tanggal kesepakatan kosong.
     *
     * @param  array<string, mixed>  $filters
     */
    private function base(array $filters): Builder
    {
        $date = 'COALESCE(c.agreement_date, DATE(pa.created_at))';

        return DB::table('product_allocations as pa')
            ->join('collaborations as c', 'c.id', '=', 'pa.collaboration_id')
            ->join('products as p', 'p.id', '=', 'pa.product_id')
            ->leftJoin('campaigns as cmp', 'cmp.id', '=', 'c.campaign_id')
            ->whereNull('c.deleted_at')
            ->where('c.status', '!=', CollaborationStatus::Cancelled->value)
            ->when($filters['dari'] ?? null, fn (Builder $q, string $from) => $q->whereRaw("{$date} >= ?", [$from]))
            ->when($filters['sampai'] ?? null, fn (Builder $q, string $to) => $q->whereRaw("{$date} <= ?", [$to]))
            ->when($filters['kategori'] ?? null, fn (Builder $q, string $category) => $q->where('p.category', $category))
            ->when($filters['campaign'] ?? null, fn (Builder $q, string $campaign) => $campaign === 'tanpa'
                ? $q->whereNull('c.campaign_id')
                : $q->where('c.campaign_id', (int) $campaign))
            ->when($filters['cari'] ?? null, function (Builder $q, string $term) {
                $like = SearchTerm::like($term);
                $q->where(fn (Builder $w) => $w
                    ->whereRaw('LOWER(p.sku) LIKE ?', [$like])
                    ->orWhereRaw('LOWER(p.name) LIKE ?', [$like])
                    ->orWhereRaw('LOWER(p.category) LIKE ?', [$like])
                    ->orWhereRaw('LOWER(cmp.name) LIKE ?', [$like])
                    ->orWhereRaw('LOWER(cmp.code) LIKE ?', [$like]));
            });
    }
}
