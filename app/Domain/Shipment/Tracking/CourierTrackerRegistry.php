<?php

namespace App\Domain\Shipment\Tracking;

use App\Domain\MasterData\Models\Courier;

/**
 * Daftar CourierTracker per ekspedisi. Di V1.0 masih kosong: semua resi dilacak
 * lewat halaman resmi ekspedisi (Courier::trackingUrl). Implementasi API per
 * ekspedisi ditambahkan di sini saat risetnya siap.
 */
class CourierTrackerRegistry
{
    /** @var array<string, CourierTracker> */
    private array $trackers = [];

    /**
     * @param  iterable<CourierTracker>  $trackers
     */
    public function __construct(iterable $trackers = [])
    {
        foreach ($trackers as $tracker) {
            $this->trackers[$tracker->courierCode()] = $tracker;
        }
    }

    public function for(Courier $courier): ?CourierTracker
    {
        return $this->trackers[$courier->code] ?? null;
    }

    public function supports(Courier $courier): bool
    {
        return $this->for($courier) !== null;
    }
}
