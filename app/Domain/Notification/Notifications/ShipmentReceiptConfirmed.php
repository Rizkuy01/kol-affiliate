<?php

namespace App\Domain\Notification\Notifications;

use App\Domain\Shipment\Models\Shipment;
use App\Models\User;

/** N-04: talent mengonfirmasi barang diterima, untuk PIC. Dipicu dari portal talent. */
class ShipmentReceiptConfirmed extends AppNotification
{
    public function __construct(public readonly Shipment $shipment) {}

    public function code(): string
    {
        return 'N-04';
    }

    protected function title(User $notifiable): string
    {
        return 'Talent mengonfirmasi barang diterima';
    }

    protected function body(User $notifiable): string
    {
        return "{$this->shipment->reference_no} · {$this->shipment->collaboration->talent->name}. Periksa dan verifikasi penerimaannya.";
    }

    protected function url(User $notifiable): ?string
    {
        return self::path('internal.pengiriman.show', $this->shipment);
    }
}
