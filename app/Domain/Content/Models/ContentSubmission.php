<?php

namespace App\Domain\Content\Models;

use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Kiriman talent dari portal: link draft atau link konten tayang (FR-CNT-05, FR-PTL-07).
 * Draft langsung membuat konten "Menunggu review"; link tayang menunggu verifikasi tim.
 *
 * @property int $id
 * @property int $deliverable_id
 * @property string $type
 * @property int|null $submitted_by
 * @property string $url
 * @property CarbonImmutable|null $published_at
 * @property string|null $note
 * @property string $status
 * @property int|null $reviewed_by
 * @property CarbonImmutable|null $reviewed_at
 * @property string|null $review_note
 */
class ContentSubmission extends Model
{
    public const TYPE_DRAFT = 'draft';

    public const TYPE_FINAL = 'final';

    public const STATUS_PENDING = 'pending';

    public const STATUS_ACCEPTED = 'accepted';

    public const STATUS_REJECTED = 'rejected';

    /**
     * @var list<string>
     */
    protected $fillable = ['type', 'submitted_by', 'url', 'published_at', 'note', 'status', 'reviewed_by', 'reviewed_at', 'review_note'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'published_at' => 'immutable_date',
            'reviewed_at' => 'immutable_datetime',
        ];
    }

    /**
     * @return BelongsTo<Deliverable, $this>
     */
    public function deliverable(): BelongsTo
    {
        return $this->belongsTo(Deliverable::class);
    }

    public function isPending(): bool
    {
        return $this->status === self::STATUS_PENDING;
    }

    public function isFinal(): bool
    {
        return $this->type === self::TYPE_FINAL;
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function submitter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'submitted_by');
    }
}
