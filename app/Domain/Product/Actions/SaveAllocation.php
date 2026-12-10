<?php

namespace App\Domain\Product\Actions;

use App\Domain\Collaboration\Models\Collaboration;
use App\Domain\Product\Models\Product;
use App\Domain\Product\Models\ProductAllocation;
use Illuminate\Validation\ValidationException;

/**
 * Menambah atau mengubah alokasi produk pada collaboration (FR-PRD-02..04).
 */
class SaveAllocation
{
    /**
     * @param  array{product_id?: int, quantity: int, unit_value?: int|null, notes?: string|null}  $data
     */
    public function handle(Collaboration $collaboration, ?ProductAllocation $allocation, array $data): ProductAllocation
    {
        if ($allocation === null) {
            $product = Product::query()->findOrFail($data['product_id']);

            $allocation = new ProductAllocation(['product_id' => $product->id]);
            $allocation->collaboration()->associate($collaboration);
            // Nilai per unit diambil dari harga per pcs (reference_value) bila tidak diisi; setelah itu tidak ikut berubah (BR-PRD-03/04).
            $allocation->unit_value = $data['unit_value'] ?? $product->reference_value;
        } elseif (array_key_exists('unit_value', $data) && $data['unit_value'] !== null) {
            $allocation->unit_value = $data['unit_value'];
        }

        $shipped = $allocation->exists ? $allocation->shippedQuantity() : 0;

        if ($data['quantity'] < $shipped) {
            throw ValidationException::withMessages([
                'quantity' => "Jumlah tidak boleh kurang dari yang sudah dikirim ({$shipped}).",
            ]);
        }

        $allocation->quantity = $data['quantity'];
        $allocation->notes = $data['notes'] ?? null;
        $allocation->save();

        return $allocation;
    }
}
