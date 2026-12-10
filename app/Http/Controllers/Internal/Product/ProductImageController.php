<?php

namespace App\Http\Controllers\Internal\Product;

use App\Domain\Product\Actions\ManageProductImages;
use App\Domain\Product\Models\Product;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * Kelola gambar produk dari halaman ubah produk. Setiap aksi langsung tersimpan.
 */
class ProductImageController extends Controller
{
    public function store(Request $request, Product $product, ManageProductImages $images): RedirectResponse
    {
        Gate::authorize('update', $product);

        $request->validate([
            'images' => ['required', 'array', 'min:1', 'max:'.ManageProductImages::MAX_IMAGES],
            'images.*' => ManageProductImages::RULES,
        ], [
            'images.max' => 'Maksimal '.ManageProductImages::MAX_IMAGES.' gambar per produk.',
        ], ['images' => 'gambar', 'images.*' => 'gambar']);

        $images->upload($product, array_values($request->file('images', [])), $request->user());

        return back()->with('success', 'Gambar diunggah.');
    }

    public function reorder(Request $request, Product $product, ManageProductImages $images): RedirectResponse
    {
        Gate::authorize('update', $product);

        $data = $request->validate([
            'order' => ['required', 'array', 'max:'.ManageProductImages::MAX_IMAGES],
            'order.*' => ['required', 'string', 'size:26', 'distinct'],
        ]);

        $images->reorder($product, array_values($data['order']));

        return back()->with('success', 'Urutan gambar disimpan.');
    }

    public function destroy(Product $product, string $image, ManageProductImages $images): RedirectResponse
    {
        Gate::authorize('update', $product);

        $images->delete($product, $product->images()->where('ulid', $image)->firstOrFail());

        return back()->with('success', 'Gambar dihapus.');
    }
}
