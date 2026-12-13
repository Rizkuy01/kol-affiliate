<?php

namespace App\Domain\Content\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Catatan konten (FR-CNT-03). Hanya visibilitas `talent` yang tampil di portal.
 *
 * @property int $id
 * @property int $deliverable_id
 * @property string $visibility
 * @property string $body
 * @property int|null $created_by
 */
class DeliverableNote extends Model
{
    public const VISIBILITY_INTERNAL = 'internal';

    public const VISIBILITY_TALENT = 'talent';

    public const VISIBILITIES = [self::VISIBILITY_INTERNAL, self::VISIBILITY_TALENT];

    /**
     * @var list<string>
     */
    protected $fillable = ['visibility', 'body', 'created_by'];

    /**
     * @return BelongsTo<Deliverable, $this>
     */
    public function deliverable(): BelongsTo
    {
        return $this->belongsTo(Deliverable::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function isForTalent(): bool
    {
        return $this->visibility === self::VISIBILITY_TALENT;
    }
}
