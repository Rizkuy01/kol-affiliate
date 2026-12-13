<?php

namespace App\Domain\Export\Sheets;

use App\Domain\Collaboration\Enums\CollaborationStatus;
use App\Domain\Export\ExportColumn;
use App\Domain\Export\ExportSheet;
use App\Domain\Product\Models\Product;
use Illuminate\Database\Eloquent\Builder;

/** Kolom export daftar produk. Alokasi dari kerja sama yang dibatalkan tidak dihitung. */
final class ProductSheet
{
    /**
     * @param  Builder<Product>  $query  Sudah terfilter dan terurut.
     * @param  array<string, string>  $filters
     */
    public static function make(Builder $query, array $filters): ExportSheet
    {
        $counted = fn (Builder $q) => $q->whereHas('collaboration', fn (Builder $c) => $c->where('status', '!=', CollaborationStatus::Cancelled->value));

        return new ExportSheet(
            'Daftar produk',
            [
                ExportColumn::text('sku', 'SKU', 16),
                ExportColumn::text('name', 'Nama produk', 30),
                ExportColumn::text('category', 'Kategori', 18),
                ExportColumn::money('reference_value', 'Nilai acuan'),
                ExportColumn::text('status', 'Status', 10),
                ExportColumn::number('allocated_quantity', 'Unit dialokasikan', 15),
                ExportColumn::number('collaborations', 'Kerja sama', 11),
                ExportColumn::datetime('created_at', 'Ditambahkan'),
            ],
            $query->withCount(['allocations as collaborations' => $counted])
                ->withSum(['allocations as allocated_quantity' => $counted], 'quantity'),
            fn (Product $p) => [
                'sku' => $p->sku,
                'name' => $p->name,
                'category' => $p->category,
                'reference_value' => $p->reference_value,
                'status' => $p->is_active ? 'Aktif' : 'Nonaktif',
                'allocated_quantity' => (int) $p->allocated_quantity,
                'collaborations' => (int) $p->collaborations,
                'created_at' => $p->created_at,
            ],
            $filters,
        );
    }
}
