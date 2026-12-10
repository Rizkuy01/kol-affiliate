<?php

namespace App\Domain\Product\Models;

use App\Domain\ActivityLog\Concerns\LogsBusinessActivity;
use App\Domain\Shared\Concerns\HasPublicUlid;
use Database\Factories\ProductFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Master produk barter (SRS §4.6, FR-PRD-01).
 *
 * @property int $id
 * @property string $ulid
 * @property string $sku
 * @property string $name
 * @property string|null $category
 * @property string|null $description
 * @property string|null $composition
 * @property int $reference_value Harga per pcs; nilai awal barter saat dialokasikan.
 * @property bool $is_active
 */
#[UseFactory(ProductFactory::class)]
class Product extends Model
{
    /** @use HasFactory<ProductFactory> */
    use HasFactory, HasPublicUlid, LogsBusinessActivity;

    /**
     * @var list<string>
     */
    protected $fillable = ['sku', 'name', 'category', 'description', 'composition', 'reference_value', 'is_active'];

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'is_active' => true,
        'reference_value' => 0,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'reference_value' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    /**
     * @return HasMany<ProductAllocation, $this>
     */
    public function allocations(): HasMany
    {
        return $this->hasMany(ProductAllocation::class);
    }

    /**
     * @return HasMany<ProductImage, $this>
     */
    public function images(): HasMany
    {
        return $this->hasMany(ProductImage::class)->orderBy('sort_order')->orderBy('id');
    }

    /** URL gambar utama dari relasi `images` yang sudah dimuat. */
    public function coverUrl(): ?string
    {
        return $this->images->first()?->url();
    }

    // --- Activity log (FR-LOG) ---

    public static function activityEntityLabel(): string
    {
        return 'Produk';
    }

    protected function activityAttributes(): array
    {
        return ['sku', 'name', 'category', 'description', 'composition', 'reference_value', 'is_active'];
    }

    public static function activityAttributeLabels(): array
    {
        return [
            'sku' => 'SKU',
            'name' => 'Nama',
            'category' => 'Kategori',
            'description' => 'Deskripsi',
            'composition' => 'Komposisi',
            'reference_value' => 'Harga per pcs',
            'is_active' => 'Status',
        ];
    }

    public static function activityValueLabel(string $attribute, mixed $value): ?string
    {
        return match (true) {
            $attribute === 'is_active' && $value !== null => $value ? 'Aktif' : 'Nonaktif',
            $attribute === 'reference_value' && is_numeric($value) => 'Rp '.number_format((int) $value, 0, ',', '.'),
            default => null,
        };
    }

    public function activityDisplayName(): ?string
    {
        return $this->name;
    }
}
