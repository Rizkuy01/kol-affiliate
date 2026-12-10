<?php

namespace App\Domain\Shipment\Tracking;

use App\Domain\MasterData\Models\Courier;

/**
 * Kontrak pelacakan resi lewat API resmi satu ekspedisi (rencana V1.1).
 * Setiap ekspedisi punya implementasi sendiri, didaftarkan di CourierTrackerRegistry.
 * Hasilnya disimpan ke `shipment_tracking_events`, dan perubahan status yang
 * diturunkan dari API dicatat di riwayat status dengan `source = api`.
 */
interface CourierTracker
{
    /** Kode ekspedisi di master (`couriers.code`) yang ditangani, mis. 'jne'. */
    public function courierCode(): string;

    /**
     * @return list<TrackingEvent> diurutkan dari yang terlama
     */
    public function track(Courier $courier, string $awb): array;
}
