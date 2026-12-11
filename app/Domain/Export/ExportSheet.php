<?php

namespace App\Domain\Export;

use Closure;
use Illuminate\Database\Eloquent\Builder as EloquentBuilder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Collection;

/**
 * Data yang akan diekspor: judul (jenis data), kolom, query sumber, dan pemetaan
 * tiap baris. Query harus sudah memuat filter aktif dan batas akses pengguna (FR-DAT-03).
 */
final readonly class ExportSheet
{
    /**
     * @param  list<ExportColumn>  $columns
     * @param  EloquentBuilder<covariant \Illuminate\Database\Eloquent\Model>|QueryBuilder|Collection<int, mixed>  $source
     * @param  Closure(mixed): array<string, mixed>  $map  Baris sumber → nilai per kunci kolom.
     * @param  array<string, string>  $filters  Filter aktif dalam bahasa manusia, untuk log aktivitas.
     */
    public function __construct(
        public string $title,
        public array $columns,
        public EloquentBuilder|QueryBuilder|Collection $source,
        public Closure $map,
        public array $filters = [],
    ) {}

    public function count(): int
    {
        return match (true) {
            $this->source instanceof Collection => $this->source->count(),
            $this->source instanceof EloquentBuilder => $this->source->toBase()->getCountForPagination(),
            default => $this->source->getCountForPagination(),
        };
    }

    /**
     * @return iterable<array<string, mixed>>
     */
    public function rows(): iterable
    {
        $items = $this->source instanceof Collection ? $this->source : $this->source->lazy(1000);

        foreach ($items as $item) {
            yield ($this->map)($item);
        }
    }

    /**
     * Filter daftar (hasil validasi) menjadi teks untuk log export; yang kosong dibuang.
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, string>
     */
    public static function describeFilters(array $filters): array
    {
        $described = [];
        foreach ($filters as $key => $value) {
            if ($value === null || $value === '' || $value === false) {
                continue;
            }
            $described[ucfirst(str_replace('_', ' ', $key))] = $value === true ? 'Ya' : (string) $value;
        }

        return $described;
    }
}
