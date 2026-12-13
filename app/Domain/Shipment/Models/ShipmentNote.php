<?php

namespace App\Domain\Shipment\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Catatan kendala atau follow-up pengiriman (FR-SHP-07).
 *
 * @property int $id
 * @property int $shipment_id
 * @property string $body
 * @property int|null $created_by
 */
class ShipmentNote extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = ['body', 'created_by'];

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
    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
