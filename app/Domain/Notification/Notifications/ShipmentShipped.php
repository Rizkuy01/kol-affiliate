<?php

namespace App\Domain\Notification\Notifications;

use App\Domain\Shipment\Models\Shipment;
use App\Models\User;

/** N-11: produk mulai dikirim, untuk talent. */
class ShipmentShipped extends AppNotification
{
    public function __construct(public readonly Shipment $shipment) {}

    public function code(): string
    {
        return 'N-11';
    }

    protected function title(User $notifiable): string
    {
        return 'Produk sedang dikirim';
    }

    protected function body(User $notifiable): string
    {
        $shipment = $this->shipment;
        $courier = $shipment->courier?->name ?? 'ekspedisi';

        return "Paket {$shipment->reference_no} dikirim lewat {$courier}".($shipment->awb_number ? " dengan resi {$shipment->awb_number}" : '').'. Konfirmasi di portal setelah paket diterima.';
    }

    protected function url(User $notifiable): ?string
    {
        return self::path('portal.kerja-sama');
    }
}
