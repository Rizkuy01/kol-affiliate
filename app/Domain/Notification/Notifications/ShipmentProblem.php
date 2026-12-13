<?php

namespace App\Domain\Notification\Notifications;

use App\Domain\Shipment\Enums\ShipmentStatus;
use App\Domain\Shipment\Models\Shipment;
use App\Models\User;

/** N-09: pengiriman Gagal kirim atau Dikembalikan, untuk PIC. */
class ShipmentProblem extends AppNotification
{
    public function __construct(public readonly Shipment $shipment) {}

    public function code(): string
    {
        return 'N-09';
    }

    protected function title(User $notifiable): string
    {
        return $this->shipment->status === ShipmentStatus::Returned ? 'Pengiriman dikembalikan' : 'Pengiriman gagal';
    }

    protected function body(User $notifiable): string
    {
        $shipment = $this->shipment;

        return "{$shipment->reference_no} · {$shipment->collaboration->talent->name} berstatus {$shipment->status->label()}. Tindak lanjuti dengan ekspedisi atau talent.";
    }

    protected function url(User $notifiable): ?string
    {
        return self::path('internal.pengiriman.show', $this->shipment);
    }
}
