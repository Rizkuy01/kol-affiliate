<?php

namespace Database\Seeders;

use App\Domain\Collaboration\Models\Collaboration;
use App\Domain\Product\Actions\SaveAllocation;
use App\Domain\Product\Models\Product;
use Database\Seeders\Support\DemoTheme;
use Illuminate\Database\Seeder;

/**
 * Produk contoh dan alokasinya ke kerja sama demo (hanya untuk lingkungan lokal).
 */
class ProductDemoSeeder extends Seeder
{
    public function run(): void
    {
        if (Product::query()->exists()) {
            return;
        }

        // [sku, nama, kategori, nilai acuan (perkiraan), deskripsi, aktif]
        foreach (DemoTheme::get('products') as [$sku, $name, $category, $value, $description, $active]) {
            Product::create(['sku' => $sku, 'name' => $name, 'category' => $category, 'reference_value' => $value, 'description' => $description, 'is_active' => $active]);
        }

        $collaborations = Collaboration::query()->orderBy('id')->get()->values();
        $save = app(SaveAllocation::class);

        // [urutan kerja sama demo, sku, jumlah]
        foreach (DemoTheme::get('demo_allocations') as [$index, $sku, $quantity]) {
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
