<?php

namespace App\Domain\Shipment\Support;

use App\Domain\Collaboration\Models\Collaboration;
use App\Domain\MasterData\Models\Courier;
use App\Domain\Product\Models\ProductAllocation;
use App\Domain\Shipment\Actions\SaveShipment;
use App\Domain\Shipment\Enums\ShipmentStatus;
use App\Domain\Shipment\Models\Shipment;
use App\Domain\Shipment\Models\ShipmentItem;
use App\Domain\Talent\Models\TalentAddress;

/**
 * Bentuk data pengiriman untuk halaman Inertia (daftar, tab kerja sama, detail, dan form).
 */
class ShipmentPresenter
{
    /**
     * Relasi yang perlu dimuat sebelum summary().
     *
     * @var list<string>
     */
    public const SUMMARY_RELATIONS = ['courier', 'items.allocation.product', 'collaboration.talent', 'collaboration.pic', 'pendingReceiptConfirmation'];

    /**
     * @return array<string, mixed>
     */
    public static function summary(Shipment $shipment): array
    {
        return [
            'ulid' => $shipment->ulid,
            'reference_no' => $shipment->reference_no,
            'status' => self::status($shipment->status),
            'is_stuck' => $shipment->isStuck(),
            // Talent sudah mengonfirmasi diterima di portal; menunggu verifikasi tim.
            'awaiting_confirmation' => $shipment->pendingReceiptConfirmation !== null,
            'stuck_days' => $shipment->stuckDays(),
            'courier' => $shipment->courier?->name,
            'awb_number' => $shipment->awb_number,
            'tracking' => self::tracking($shipment),
            'recipient_name' => $shipment->recipient_name,
            'shipped_at' => $shipment->shipped_at?->toDateString(),
            'estimated_arrival' => $shipment->estimated_arrival?->toDateString(),
            'received_at' => $shipment->received_at?->toDateString(),
            'last_status_changed_at' => $shipment->last_status_changed_at->toIso8601String(),
            'total_quantity' => (int) $shipment->items->sum('quantity'),
            'items' => $shipment->items->map(fn (ShipmentItem $item) => [
                'name' => $item->allocation->product->name,
                'quantity' => $item->quantity,
            ])->values()->all(),
            'collaboration' => [
                'ulid' => $shipment->collaboration->ulid,
                'reference_no' => $shipment->collaboration->reference_no,
                'talent' => $shipment->collaboration->talent->name,
                'pic' => $shipment->collaboration->pic?->name,
            ],
        ];
    }

    /**
     * Tautan lacak resmi ekspedisi; `direct` = langsung menampilkan hasil resi tersebut.
     *
     * @return array{url: string, direct: bool}|null
     */
    public static function tracking(Shipment $shipment): ?array
    {
        $url = $shipment->trackingUrl();

        return $url ? ['url' => $url, 'direct' => (bool) $shipment->courier?->trackingLinksDirectly()] : null;
    }

    /**
     * @return array{value: string, label: string, badge: string}
     */
    public static function status(ShipmentStatus $status): array
    {
        return ['value' => $status->value, 'label' => $status->label(), 'badge' => $status->badge()];
    }

    /**
     * Pilihan untuk dialog tambah/ubah pengiriman pada satu kerja sama.
     *
     * @return array<string, mixed>
     */
    public static function formOptions(Collaboration $collaboration, ?Shipment $shipment = null): array
    {
        $couriers = Courier::query()
            ->where(fn ($q) => $q->where('is_active', true)->when($shipment, fn ($q) => $q->orWhere('id', $shipment->courier_id)))
            ->orderBy('name')
            ->get(['id', 'name']);

        $inShipment = $shipment ? $shipment->items->pluck('quantity', 'product_allocation_id') : collect();

        return [
            'couriers' => $couriers->map(fn (Courier $c) => ['value' => $c->id, 'label' => $c->name])->all(),
            'addresses' => $collaboration->talent->addresses()->orderByDesc('is_primary')->orderBy('id')->get()
                ->map(fn (TalentAddress $address) => [
                    'id' => $address->id,
                    'label' => $address->label,
                    'is_primary' => $address->is_primary,
                    'recipient_name' => $address->recipient_name,
                    'phone' => $address->phone,
                    'text' => SaveShipment::formatAddress($address),
                ])->all(),
            'allocations' => $collaboration->allocations()->with('product.images')->withShippedQuantity()->get()
                ->map(function (ProductAllocation $allocation) use ($inShipment) {
                    $own = (int) ($inShipment[$allocation->id] ?? 0);
                    $shipped = $allocation->shippedQuantity();

                    return [
                        'ulid' => $allocation->ulid,
                        'name' => $allocation->product->name,
                        'sku' => $allocation->product->sku,
                        'cover_url' => $allocation->product->coverUrl(),
                        'quantity' => $allocation->quantity,
                        // Sisa yang dapat dipilih; saat mengubah, isi pengiriman ini dikembalikan ke sisa.
                        'available' => max(0, $allocation->quantity - $shipped + $own),
                    ];
                })->all(),
            'initialStatuses' => array_map(
                fn (ShipmentStatus $s) => ['value' => $s->value, 'label' => $s->label()],
                [ShipmentStatus::Packing, ShipmentStatus::Ready, ShipmentStatus::InTransit],
            ),
        ];
    }
}
