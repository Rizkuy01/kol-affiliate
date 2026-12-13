<?php

namespace Database\Seeders;

use App\Domain\Collaboration\Models\Collaboration;
use App\Domain\Product\Actions\SaveAllocation;
use App\Domain\Product\Models\Product;
use Illuminate\Database\Seeder;

/**
 * Produk contoh dan alokasinya ke kerja sama demo (hanya untuk lingkungan lokal).
 */
class ProductDemoSeeder extends Seeder
{
    /**
     * [sku, nama, kategori, nilai acuan, aktif]
     */
    private const PRODUCTS = [
        ['SKN-SRM-VC30', 'Serum Vitamin C 30 ml', 'Skincare', 189_000, true],
        ['SKN-MST-GEL50', 'Moisturizer Gel 50 ml', 'Skincare', 129_000, true],
        ['SKN-SNS-SPF50', 'Sunscreen SPF 50 PA++++', 'Skincare', 99_000, true],
        ['MKP-LIP-MAT01', 'Lip Matte Velvet', 'Makeup', 79_000, true],
        ['GDG-TWS-PRO', 'Earbuds TWS Pro', 'Gadget', 549_000, true],
        ['GDG-PWB-10K', 'Powerbank 10.000 mAh', 'Gadget', 259_000, true],
        ['HRC-SHP-250', 'Shampoo Anti-Rontok 250 ml', 'Haircare', 69_000, false],
    ];

    /**
     * [nomor kerja sama demo (urutan seeder), sku, jumlah]
     */
    private const ALLOCATIONS = [
        [1, 'SKN-SRM-VC30', 3],
        [1, 'SKN-MST-GEL50', 2],
        [2, 'SKN-SRM-VC30', 2],
        [2, 'SKN-SNS-SPF50', 1],
        [3, 'GDG-TWS-PRO', 1],
        [3, 'GDG-PWB-10K', 1],
        [5, 'SKN-SNS-SPF50', 4],
        [5, 'MKP-LIP-MAT01', 2],
    ];

    public function run(): void
    {
        if (Product::query()->exists()) {
            return;
        }

        foreach (self::PRODUCTS as [$sku, $name, $category, $value, $active]) {
            Product::create(['sku' => $sku, 'name' => $name, 'category' => $category, 'reference_value' => $value, 'is_active' => $active]);
        }

        $collaborations = Collaboration::query()->orderBy('id')->get()->values();
        $save = app(SaveAllocation::class);

        foreach (self::ALLOCATIONS as [$index, $sku, $quantity]) {
            $collaboration = $collaborations->get($index - 1);

            if ($collaboration) {
                $save->handle($collaboration, null, [
                    'product_id' => Product::query()->where('sku', $sku)->value('id'),
                    'quantity' => $quantity,
                ]);
            }
        }
    }
}
