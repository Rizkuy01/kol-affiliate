<?php

namespace App\Domain\Shipment\Models;

use App\Domain\Shared\Models\Attachment;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Konfirmasi terima dari talent lewat portal (FR-PTL-05, BRL-19). Tabel disiapkan
 * bersama modul Pengiriman; alurnya dibuat bersama modul Portal talent.
 *
 * @property int $id
 * @property int $shipment_id
 * @property int $user_id
 * @property CarbonImmutable $received_at
 * @property CarbonImmutable $confirmed_at
 * @property string|null $note
 * @property int|null $attachment_id
 * @property string $status
 * @property int|null $reviewed_by
 * @property CarbonImmutable|null $reviewed_at
 * @property string|null $review_note
 */
class ReceiptConfirmation extends Model
{
    public const STATUS_PENDING = 'pending';

    public const STATUS_VERIFIED = 'verified';

    public const STATUS_REJECTED = 'rejected';

    /**
     * @var list<string>
     */
    protected $fillable = ['user_id', 'received_at', 'confirmed_at', 'note', 'attachment_id', 'status', 'reviewed_by', 'reviewed_at', 'review_note'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'received_at' => 'immutable_date',
            'confirmed_at' => 'immutable_datetime',
            'reviewed_at' => 'immutable_datetime',
        ];
    }

    /**
     * @return BelongsTo<Shipment, $this>
     */
    public function shipment(): BelongsTo
    {
        return $this->belongsTo(Shipment::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    /**
     * @return BelongsTo<Attachment, $this>
     */
    public function attachment(): BelongsTo
    {
        return $this->belongsTo(Attachment::class);
    }

    public function isPending(): bool
    {
        return $this->status === self::STATUS_PENDING;
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            self::STATUS_VERIFIED => 'Diverifikasi',
            self::STATUS_REJECTED => 'Ditolak',
            default => 'Menunggu verifikasi',
        };
    }
}
