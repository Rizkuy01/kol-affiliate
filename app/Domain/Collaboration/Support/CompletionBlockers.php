<?php

namespace App\Domain\Collaboration\Support;

use App\Domain\Collaboration\Models\Collaboration;
use App\Domain\Shipment\Enums\ShipmentStatus;
use App\Domain\Shipment\Models\Shipment;

/**
 * Pemeriksaan BRL-07 sebelum collaboration ditutup (FR-COL-07): pengiriman yang
 * belum final, deliverable yang belum published/rejected, dan pengajuan yang belum paid/cancelled.
 */
class CompletionBlockers
{
    /**
     * Daftar hal yang belum tuntas, mis. ['Pengiriman SHP-2026-00001 masih Dalam pengiriman'].
     * Kosong berarti collaboration dapat ditutup tanpa catatan pengecualian.
     *
     * @return list<string>
     */
    public function for(Collaboration $collaboration): array
    {
        $blockers = $collaboration->shipments()
            ->whereIn('status', array_map(fn (ShipmentStatus $s) => $s->value, ShipmentStatus::open()))
            ->oldest('id')
            ->get(['reference_no', 'status'])
            ->map(fn (Shipment $shipment) => "Pengiriman {$shipment->reference_no} masih {$shipment->status->label()}")
            ->all();

        // Deliverable (modul Konten) dan payment_requests (modul Pembayaran) ditambahkan saat modulnya dibuat.
        return array_values($blockers);
    }
}
