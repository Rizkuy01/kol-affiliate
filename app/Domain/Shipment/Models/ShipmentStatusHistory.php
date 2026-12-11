<?php

namespace App\Domain\Shipment\Models;

use App\Domain\Shipment\Enums\ShipmentStatus;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Riwayat status pengiriman (FR-SHP-05). `source` = api disiapkan untuk pelacakan otomatis V1.1.
 *
 * @property int $id
 * @property int $shipment_id
 * @property ShipmentStatus|null $from_status
 * @property ShipmentStatus $to_status
 * @property string|null $note
 * @property bool $is_correction
 * @property string $source
 * @property int|null $changed_by
 * @property CarbonImmutable $changed_at
 */
class ShipmentStatusHistory extends Model
{
    public const SOURCE_MANUAL = 'manual';

    public const SOURCE_API = 'api';

    /** Diterima berdasarkan konfirmasi talent di portal yang diverifikasi tim. */
    public const SOURCE_TALENT = 'talent';

    public $timestamps = false;

    /**
     * @var list<string>
     */
    protected $fillable = ['from_status', 'to_status', 'note', 'is_correction', 'source', 'changed_by', 'changed_at'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'from_status' => ShipmentStatus::class,
            'to_status' => ShipmentStatus::class,
            'is_correction' => 'boolean',
            'changed_at' => 'immutable_datetime',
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
    public function changer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'changed_by');
    }
}
