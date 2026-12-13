<?php

namespace Database\Seeders;

use App\Domain\Collaboration\Models\Collaboration;
use App\Domain\MasterData\Models\Courier;
use App\Domain\Shipment\Actions\ChangeShipmentStatus;
use App\Domain\Shipment\Actions\SaveShipment;
use App\Domain\Shipment\Enums\ShipmentStatus;
use App\Domain\Shipment\Models\Shipment;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;

/**
 * Contoh pengiriman untuk kerja sama demo: diterima, dalam pengiriman (Macet),
 * gagal kirim, dan masih dikemas.
 */
class ShipmentDemoSeeder extends Seeder
{
    public function run(): void
    {
        if (Shipment::query()->exists()) {
            return;
        }

        $admin = User::query()->where('email', 'admin@kol.test')->first();
        $save = app(SaveShipment::class);
        $change = app(ChangeShipmentStatus::class);
        $courier = fn (string $code) => (int) Courier::query()->where('code', $code)->value('id');
        $collaborations = Collaboration::query()->with(['talent.addresses', 'allocations'])->orderBy('id')->get()->filter(fn ($c) => $c->allocations->isNotEmpty())->values();

        // [indeks kerja sama, indeks alokasi, ekspedisi, status akhir, hari sejak perubahan status terakhir, resi (opsional)]
        $plan = [
            [0, 0, 'jne', ShipmentStatus::Delivered, 6],
            [0, 1, 'ninja', ShipmentStatus::InTransit, 1],
            [1, 0, 'sicepat', ShipmentStatus::InTransit, 5],
            [2, 0, 'pos', ShipmentStatus::Failed, 2],
            [2, 1, 'anteraja', ShipmentStatus::Packing, 0],
            [3, 0, 'jnt', ShipmentStatus::Delivered, 20],
            // Resi SPX asli dari user, untuk mencoba tautan lacak resmi SPX.
            [1, 1, 'spx', ShipmentStatus::InTransit, 0, 'SPXID06318755470C'],
        ];

        foreach ($plan as $i => $row) {
            [$collabIndex, $allocationIndex, $code, $target, $days] = $row;
            $awb = $row[5] ?? sprintf('%s%010d', strtoupper(substr($code, 0, 2)), 4_810_000_000 + $i * 7919);
            $collaboration = $collaborations->get($collabIndex);
            $allocation = $collaboration?->allocations->get($allocationIndex);
            $address = $collaboration?->talent->addresses->first();

            if (! $allocation || ! $address) {
                continue;
            }

            $initial = $target === ShipmentStatus::Packing ? ShipmentStatus::Packing : ShipmentStatus::InTransit;
            $shipment = $save->handle($collaboration, null, [
                'courier_id' => $courier($code),
                'talent_address_id' => $address->id,
                'awb_number' => $initial === ShipmentStatus::InTransit ? $awb : null,
                'shipped_at' => $initial === ShipmentStatus::InTransit ? CarbonImmutable::today()->subDays($days + 2)->toDateString() : null,
                'estimated_arrival' => $initial === ShipmentStatus::InTransit ? CarbonImmutable::today()->subDays($days - 1)->toDateString() : null,
                'status' => $initial->value,
                'items' => [['allocation' => $allocation->ulid, 'quantity' => $allocation->quantity]],
            ], $admin);

            if ($target === ShipmentStatus::Delivered) {
                $change->handle($shipment, $target, ['received_at' => CarbonImmutable::today()->subDays($days)->toDateString()], $admin);
            } elseif ($target === ShipmentStatus::Failed) {
                $change->handle($shipment, $target, ['note' => 'Penerima tidak di tempat, kurir akan mencoba lagi.'], $admin);
                $shipment->notes()->create(['body' => 'Sudah menghubungi talent lewat WhatsApp, menunggu konfirmasi jam kirim ulang.', 'created_by' => $admin?->id]);
            }

            $shipment->forceFill(['last_status_changed_at' => CarbonImmutable::now()->subDays($days)->subHours(2)])->saveQuietly();
        }
    }
}
