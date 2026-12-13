<?php

namespace App\Domain\Shipment\Actions;

use App\Domain\ActivityLog\ActivityRecorder;
use App\Domain\Collaboration\Models\Collaboration;
use App\Domain\Notification\Notifications\ShipmentShipped;
use App\Domain\Notification\Support\Notifier;
use App\Domain\Product\Models\ProductAllocation;
use App\Domain\Shared\Support\ReferenceNumber;
use App\Domain\Shipment\Enums\ShipmentStatus;
use App\Domain\Shipment\Models\Shipment;
use App\Domain\Shipment\Models\ShipmentItem;
use App\Domain\Shipment\Models\ShipmentStatusHistory;
use App\Domain\Talent\Models\TalentAddress;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Membuat atau mengubah pengiriman (FR-SHP-01..03).
 *
 * - Alamat talent di-snapshot saat dipilih.
 * - Total kuantitas per alokasi tidak boleh melebihi alokasinya; pengiriman batal tidak dihitung.
 * - Barang dan alamat hanya dapat diubah selama status Dikemas/Siap kirim.
 */
class SaveShipment
{
    public function __construct(
        private readonly ActivityRecorder $recorder,
        private readonly Notifier $notifier,
    ) {}

    /**
     * @param  array{
     *     courier_id: int,
     *     talent_address_id?: int|null,
     *     awb_number?: string|null,
     *     shipped_at?: string|null,
     *     estimated_arrival?: string|null,
     *     status?: string|null,
     *     items?: list<array{allocation: string, quantity: int}>,
     * }  $data
     */
    public function handle(Collaboration $collaboration, ?Shipment $shipment, array $data, ?User $user): Shipment
    {
        return DB::transaction(function () use ($collaboration, $shipment, $data, $user) {
            $creating = $shipment === null;
            $shipment ??= new Shipment;
            $status = $creating ? ShipmentStatus::from($data['status'] ?? ShipmentStatus::Packing->value) : $shipment->status;
            $editItems = $creating || $status->allowsItemChanges();

            $awb = isset($data['awb_number']) && trim((string) $data['awb_number']) !== '' ? trim((string) $data['awb_number']) : null;
            if ($status->requiresAwb() && $awb === null) {
                throw ValidationException::withMessages(['awb_number' => 'Nomor resi wajib diisi untuk pengiriman yang sudah diserahkan ke ekspedisi.']);
            }

            $shipment->fill([
                'courier_id' => $data['courier_id'],
                'awb_number' => $awb,
                'shipped_at' => $data['shipped_at'] ?? ($status === ShipmentStatus::InTransit && ! $shipment->shipped_at ? CarbonImmutable::today()->toDateString() : $shipment->shipped_at),
                'estimated_arrival' => $data['estimated_arrival'] ?? null,
            ]);

            if ($editItems) {
                $this->applyAddress($collaboration, $shipment, (int) ($data['talent_address_id'] ?? 0));
            }

            $items = $editItems ? $this->resolveItems($collaboration, $data['items'] ?? [], $shipment->exists ? $shipment->id : null) : null;

            if ($creating) {
                $shipment->reference_no = ReferenceNumber::next('SHP', 5);
                $shipment->status = $status;
                $shipment->last_status_changed_at = CarbonImmutable::now();
                $shipment->created_by = $user?->id;
                $shipment->collaboration()->associate($collaboration);
            }

            $shipment->save();

            if ($items !== null) {
                $before = $creating ? null : $this->describeItems($shipment->items()->with('allocation.product')->get());
                $shipment->items()->delete();
                foreach ($items as [$allocation, $quantity]) {
                    $shipment->items()->create(['product_allocation_id' => $allocation->id, 'quantity' => $quantity]);
                }
                $after = $this->describeItems($shipment->items()->with('allocation.product')->get());

                if (! $creating && $before !== $after) {
                    $this->recorder->action($shipment, 'items_changed', "Barang dikirim diubah: {$after}");
                }
            }

            if ($creating) {
                $shipment->statusHistories()->create([
                    'from_status' => null,
                    'to_status' => $status,
                    'note' => 'Pengiriman dibuat',
                    'source' => ShipmentStatusHistory::SOURCE_MANUAL,
                    'changed_by' => $user?->id,
                    'changed_at' => CarbonImmutable::now(),
                ]);
                $this->recorder->action($collaboration, 'shipment_created', "Pengiriman {$shipment->reference_no} dibuat ({$status->label()})");

                if ($status === ShipmentStatus::InTransit) {
                    $this->notifier->send(Notifier::talentOf($collaboration), new ShipmentShipped($shipment), $user);
                }
            }

            return $shipment;
        });
    }

    private function applyAddress(Collaboration $collaboration, Shipment $shipment, int $addressId): void
    {
        if ($shipment->exists && $addressId === (int) $shipment->talent_address_id) {
            return; // Alamat tidak diganti: snapshot lama dipertahankan walau alamat talent sudah berubah.
        }

        $address = TalentAddress::query()->where('talent_id', $collaboration->talent_id)->find($addressId);

        if (! $address) {
            throw ValidationException::withMessages(['talent_address_id' => 'Pilih alamat pengiriman talent.']);
        }

        $shipment->fill([
            'talent_address_id' => $address->id,
            'recipient_name' => $address->recipient_name,
            'recipient_phone' => $address->phone,
            'address_text' => self::formatAddress($address),
        ]);
    }

    public static function formatAddress(TalentAddress $address): string
    {
        $region = trim($address->city.', '.$address->province.($address->postal_code ? ' '.$address->postal_code : ''));

        return trim($address->address_line)."\n".$region;
    }

    /**
     * @param  list<array{allocation: string, quantity: int}>  $items
     * @return list<array{0: ProductAllocation, 1: int}>
     */
    private function resolveItems(Collaboration $collaboration, array $items, ?int $shipmentId): array
    {
        $items = array_values(array_filter($items, fn (array $item) => (int) $item['quantity'] > 0));

        if ($items === []) {
            throw ValidationException::withMessages(['items' => 'Pilih minimal satu produk beserta jumlahnya.']);
        }

        // Dikunci agar dua pengiriman bersamaan tidak melebihi alokasi yang sama.
        $allocations = $collaboration->allocations()
            ->whereIn('ulid', array_column($items, 'allocation'))
            ->with('product')
            ->lockForUpdate()
            ->get()
            ->keyBy('ulid');

        $resolved = [];
        $errors = [];
        foreach ($items as $index => $item) {
            $allocation = $allocations->get($item['allocation']);
            if (! $allocation) {
                $errors["items.{$index}.quantity"] = 'Produk tidak termasuk alokasi kerja sama ini.';

                continue;
            }

            $remaining = $allocation->remainingQuantity($shipmentId);
            if ((int) $item['quantity'] > $remaining) {
                $errors["items.{$index}.quantity"] = "Jumlah {$allocation->product->name} melebihi sisa yang belum dikirim ({$remaining}).";

                continue;
            }

            $resolved[] = [$allocation, (int) $item['quantity']];
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }

        return $resolved;
    }

    /**
     * @param  Collection<int, ShipmentItem>  $items
     */
    private function describeItems(Collection $items): string
    {
        return $items->map(fn ($item) => "{$item->allocation->product->name} × {$item->quantity}")->implode(', ');
    }
}
