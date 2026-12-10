<?php

namespace App\Domain\Product\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Gambar produk di disk publik. `sort_order` terkecil adalah gambar utama.
 *
 * @property int $id
 * @property string $ulid
 * @property int $product_id
 * @property string $disk
 * @property string $path
 * @property string $original_name
 * @property string $mime_type
 * @property int $size_bytes
 * @property int|null $width
 * @property int|null $height
 * @property int $sort_order
 * @property int|null $uploaded_by
 */
class ProductImage extends Model
{
    /**
     * Semua kolom diisi oleh StoreProductImages, bukan dari input.
     *
     * @var list<string>
     */
    protected $guarded = ['id'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'size_bytes' => 'integer',
            'width' => 'integer',
            'height' => 'integer',
            'sort_order' => 'integer',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'ulid';
    }

    /**
     * @return BelongsTo<Product, $this>
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    /** URL relatif agar tetap benar apa pun host/port aplikasi (`php artisan storage:link`). */
    public function url(): string
    {
        return '/storage/'.ltrim($this->path, '/');
    }

    /**
     * @return array{ulid: string, url: string, original_name: string, size_bytes: int, width: int|null, height: int|null}
     */
    public function toPayload(): array
    {
        return [
            'ulid' => $this->ulid,
            'url' => $this->url(),
            'original_name' => $this->original_name,
            'size_bytes' => $this->size_bytes,
            'width' => $this->width,
            'height' => $this->height,
        ];
    }
}
