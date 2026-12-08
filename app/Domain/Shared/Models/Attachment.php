<?php

namespace App\Domain\Shared\Models;

use App\Domain\Shared\Concerns\HasPublicUlid;
use App\Domain\Shared\Enums\DocumentCategory;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Carbon;

/**
 * Lampiran polimorfik (SRS §4.10). File di disk privat dan hanya diunduh
 * melalui controller yang memeriksa Policy (SRS §3.8).
 *
 * @property int $id
 * @property string $ulid
 * @property DocumentCategory $category
 * @property bool $is_sensitive
 * @property string $disk
 * @property string $path
 * @property string $original_name
 * @property string $mime_type
 * @property int $size_bytes
 * @property int|null $uploaded_by
 * @property Carbon $created_at
 */
class Attachment extends Model
{
    use HasPublicUlid;

    /**
     * @var list<string>
     */
    protected $fillable = ['category', 'is_sensitive', 'disk', 'path', 'original_name', 'mime_type', 'size_bytes', 'uploaded_by'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'category' => DocumentCategory::class,
            'is_sensitive' => 'boolean',
            'size_bytes' => 'integer',
        ];
    }

    /**
     * @return MorphTo<Model, $this>
     */
    public function attachable(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }
}
