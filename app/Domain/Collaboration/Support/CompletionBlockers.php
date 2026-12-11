<?php

namespace App\Domain\Collaboration\Support;

use App\Domain\Collaboration\Models\Collaboration;
use App\Domain\Content\Enums\DeliverableStatus;
use App\Domain\Content\Models\Deliverable;
use App\Domain\Payment\Models\PaymentRequest;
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

        $deliverables = $collaboration->deliverables()
            ->whereIn('status', DeliverableStatus::openValues())
            ->get(['title', 'status'])
            ->map(fn (Deliverable $deliverable) => "Konten {$deliverable->title} masih {$deliverable->status->label()}")
            ->all();

        $payments = $collaboration->paymentRequests()
            ->open()
            ->oldest('id')
            ->get(['reference_no', 'status'])
            ->map(fn (PaymentRequest $request) => "Pengajuan {$request->reference_no} masih {$request->status->label()}")
            ->all();

        return array_values([...$blockers, ...$deliverables, ...$payments]);
    }
}
