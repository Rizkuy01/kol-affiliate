<?php

namespace App\Domain\Shipment\Models;

use App\Domain\Product\Models\ProductAllocation;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Produk dan kuantitas dalam satu pengiriman; satu alokasi dapat dikirim bertahap (BR-SHP-03).
 *
 * @property int $id
 * @property int $shipment_id
 * @property int $product_allocation_id
 * @property int $quantity
 */
class ShipmentItem extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = ['product_allocation_id', 'quantity'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['quantity' => 'integer'];
    }

    /**
     * @return BelongsTo<Shipment, $this>
     */
    public function shipment(): BelongsTo
    {
        return $this->belongsTo(Shipment::class);
    }

    /**
     * @return BelongsTo<ProductAllocation, $this>
     */
    public function allocation(): BelongsTo
    {
        return $this->belongsTo(ProductAllocation::class, 'product_allocation_id');
    }
}
