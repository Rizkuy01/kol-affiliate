<?php

namespace App\Domain\Notification\Notifications;

use App\Domain\Shipment\Models\Shipment;
use App\Models\User;

/**
 * N-14: konfirmasi terima ditolak tim, untuk talent. Tambahan di luar daftar N-01–N-13
 * karena konfirmasi terima kini diverifikasi tim lebih dulu (keputusan portal V1.0).
 */
class ReceiptConfirmationRejected extends AppNotification
{
    public function __construct(public readonly Shipment $shipment, public readonly string $reason) {}

    public function code(): string
    {
        return 'N-14';
    }

    protected function title(User $notifiable): string
    {
        return 'Konfirmasi terima perlu dicek ulang';
    }

    protected function body(User $notifiable): string
    {
        return "Paket {$this->shipment->reference_no}: {$this->reason}";
    }

    protected function url(User $notifiable): ?string
    {
        return self::path('portal.kerja-sama.show', $this->shipment->collaboration).'?tab=pengiriman';
    }
}
