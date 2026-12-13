<?php

namespace App\Domain\Product\Models;

use App\Domain\ActivityLog\Concerns\LogsBusinessActivity;
use App\Domain\Collaboration\Models\Collaboration;
use App\Domain\Shared\Concerns\HasPublicUlid;
use App\Domain\Shipment\Enums\ShipmentStatus;
use App\Domain\Shipment\Models\ShipmentItem;
use Database\Factories\ProductAllocationFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Produk yang dialokasikan ke satu collaboration (SRS §4.6, FR-PRD-02..04).
 * Nilai total = quantity × unit_value dan tidak disimpan.
 *
 * @property int $id
 * @property string $ulid
 * @property int $collaboration_id
 * @property int $product_id
 * @property int $quantity
 * @property int $unit_value
 * @property string|null $notes
 */
#[UseFactory(ProductAllocationFactory::class)]
class ProductAllocation extends Model
{
    /** @use HasFactory<ProductAllocationFactory> */
    use HasFactory, HasPublicUlid, LogsBusinessActivity;

    /**
     * @var list<string>
     */
    protected $fillable = ['product_id', 'quantity', 'unit_value', 'notes'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
            'unit_value' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Collaboration, $this>
     */
    public function collaboration(): BelongsTo
    {
        return $this->belongsTo(Collaboration::class)->withTrashed();
    }

    /**
     * @return BelongsTo<Product, $this>
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function totalValue(): int
    {
        return $this->quantity * $this->unit_value;
    }

    /**
     * @return HasMany<ShipmentItem, $this>
     */
    public function shipmentItems(): HasMany
    {
        return $this->hasMany(ShipmentItem::class);
    }

    /**
     * Memuat `shipped_quantity` sekaligus untuk banyak alokasi (menghindari N+1).
     *
     * @param  Builder<self>  $query
     */
    public function scopeWithShippedQuantity(Builder $query): void
    {
        $query->withSum(['shipmentItems as shipped_quantity' => fn (Builder $q) => $q->whereHas(
            'shipment',
            fn (Builder $s) => $s->where('status', '!=', ShipmentStatus::Cancelled->value),
        )], 'quantity');
    }

    /**
     * Jumlah yang sudah masuk ke pengiriman non-batal (FR-PRD-04, FR-SHP-02).
     * `$exceptShipmentId` dipakai saat mengubah pengiriman agar isinya sendiri tidak terhitung.
     */
    public function shippedQuantity(?int $exceptShipmentId = null): int
    {
        if ($exceptShipmentId === null && array_key_exists('shipped_quantity', $this->attributes)) {
            return (int) $this->attributes['shipped_quantity'];
        }

        return (int) $this->shipmentItems()
            ->whereHas('shipment', fn (Builder $q) => $q->where('status', '!=', ShipmentStatus::Cancelled->value))
            ->when($exceptShipmentId, fn (Builder $q, int $id) => $q->where('shipment_id', '!=', $id))
            ->sum('quantity');
    }

    public function remainingQuantity(?int $exceptShipmentId = null): int
    {
        return max(0, $this->quantity - $this->shippedQuantity($exceptShipmentId));
    }

    // --- Activity log (FR-LOG): tercatat di riwayat collaboration ---

    public function activitySubject(): Model
    {
        return $this->collaboration;
    }

    public static function activityEntityLabel(): string
    {
        return 'Produk';
    }

    public function activityDisplayName(): ?string
    {
        return $this->product?->name;
    }

    protected function activityAttributes(): array
    {
        return ['product_id', 'quantity', 'unit_value', 'notes'];
    }

    public static function activityAttributeLabels(): array
    {
        return [
            'product_id' => 'Produk',
            'quantity' => 'Jumlah',
            'unit_value' => 'Nilai per unit',
            'notes' => 'Catatan',
        ];
    }

    public static function activityValueLabel(string $attribute, mixed $value): ?string
    {
        return match (true) {
            $attribute === 'product_id' && $value !== null => Product::query()->whereKey($value)->value('name'),
            $attribute === 'unit_value' && is_numeric($value) => 'Rp '.number_format((int) $value, 0, ',', '.'),
            default => null,
        };
    }
}
