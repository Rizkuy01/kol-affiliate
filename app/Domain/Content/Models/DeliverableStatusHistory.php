<?php

namespace App\Domain\Content\Models;

use App\Domain\Content\Enums\DeliverableStatus;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Riwayat status konten (FR-CNT-02); dasar laporan ketepatan waktu.
 *
 * @property int $id
 * @property int $deliverable_id
 * @property DeliverableStatus|null $from_status
 * @property DeliverableStatus $to_status
 * @property string|null $note
 * @property bool $is_correction
 * @property int|null $changed_by
 * @property CarbonImmutable $changed_at
 */
class DeliverableStatusHistory extends Model
{
    public $timestamps = false;

    /**
     * @var list<string>
     */
    protected $fillable = ['from_status', 'to_status', 'note', 'is_correction', 'changed_by', 'changed_at'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'from_status' => DeliverableStatus::class,
            'to_status' => DeliverableStatus::class,
            'is_correction' => 'boolean',
            'changed_at' => 'immutable_datetime',
        ];
    }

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
    public function changer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'changed_by');
    }
}
