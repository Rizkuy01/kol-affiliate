<?php

namespace App\Domain\Shipment\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Event pelacakan dari API ekspedisi (disiapkan untuk V1.1; belum diisi di V1.0).
 *
 * @property int $id
 * @property int $shipment_id
 * @property string $provider
 * @property string|null $status_code
 * @property string $description
 * @property string|null $location
 * @property array<string, mixed>|null $raw
 */
class ShipmentTrackingEvent extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = ['provider', 'occurred_at', 'status_code', 'description', 'location', 'raw'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'occurred_at' => 'immutable_datetime',
            'raw' => 'array',
        ];
    }

    /**
     * @return BelongsTo<Shipment, $this>
     */
    public function shipment(): BelongsTo
    {
        return $this->belongsTo(Shipment::class);
    }
}
