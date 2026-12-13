<?php

namespace App\Domain\Shipment\Tracking;

use App\Domain\Shipment\Enums\ShipmentStatus;
use Carbon\CarbonImmutable;

/**
 * Satu event pelacakan yang sudah dinormalkan dari respons API ekspedisi.
 */
final readonly class TrackingEvent
{
    /**
     * @param  array<string, mixed>  $raw  respons asli untuk penelusuran
     * @param  ShipmentStatus|null  $status  status internal yang ditandai event ini, bila ada
     */
    public function __construct(
        public CarbonImmutable $occurredAt,
        public string $description,
        public ?string $statusCode = null,
        public ?string $location = null,
        public ?ShipmentStatus $status = null,
        public array $raw = [],
    ) {}
}
