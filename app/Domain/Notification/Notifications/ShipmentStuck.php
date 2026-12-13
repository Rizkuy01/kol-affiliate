<?php

namespace App\Domain\Notification\Notifications;

use App\Domain\Shipment\Models\Shipment;
use App\Models\User;

/** N-08: pengiriman macet (sekali per periode macet), untuk PIC. */
class ShipmentStuck extends AppNotification
{
    public function __construct(public readonly Shipment $shipment) {}

    public function code(): string
    {
        return 'N-08';
    }

    protected function title(User $notifiable): string
    {
        return 'Pengiriman macet';
    }

    protected function body(User $notifiable): string
    {
        $shipment = $this->shipment;
        $days = $shipment->stuckDays() ?? Shipment::stuckAfterDays();

        return "{$shipment->reference_no} · {$shipment->collaboration->talent->name}: status {$shipment->status->label()} tidak berubah selama {$days} hari. Cek resi di situs ekspedisi.";
    }

    protected function url(User $notifiable): ?string
    {
        return self::path('internal.pengiriman.show', $this->shipment);
    }
}
