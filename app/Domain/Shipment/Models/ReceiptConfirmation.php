<?php

namespace App\Domain\Shipment\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Konfirmasi terima dari talent lewat portal (FR-PTL-05, BRL-19). Tabel disiapkan
 * bersama modul Pengiriman; alurnya dibuat bersama modul Portal talent.
 *
 * @property int $id
 * @property int $shipment_id
 * @property int $user_id
 * @property string $status
 */
class ReceiptConfirmation extends Model
{
    public const STATUS_PENDING = 'pending';

    public const STATUS_VERIFIED = 'verified';

    public const STATUS_REJECTED = 'rejected';

    /**
     * @var list<string>
     */
    protected $fillable = ['user_id', 'received_at', 'confirmed_at', 'note', 'status', 'reviewed_by', 'reviewed_at', 'review_note'];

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
}
