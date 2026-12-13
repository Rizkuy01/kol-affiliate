<?php

namespace Database\Factories;

use App\Domain\Collaboration\Enums\CollaborationStatus;
use App\Domain\Collaboration\Models\Collaboration;
use App\Domain\MasterData\Models\Courier;
use App\Domain\Shipment\Enums\ShipmentStatus;
use App\Domain\Shipment\Models\Shipment;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Shipment>
 */
class ShipmentFactory extends Factory
{
    protected $model = Shipment::class;

    private static int $sequence = 0;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'reference_no' => sprintf('SHP-%d-%05d', now()->year, ++self::$sequence + 90000),
            'collaboration_id' => fn () => Collaboration::factory()->status(CollaborationStatus::InProgress)->create()->id,
            'courier_id' => fn () => Courier::query()->firstOrCreate(['code' => 'jne'], ['name' => 'JNE', 'is_active' => true])->id,
            'recipient_name' => fake()->name(),
            'recipient_phone' => '0812'.fake()->numerify('########'),
            'address_text' => fake()->streetAddress()."\nJakarta Selatan, DKI Jakarta 12345",
            'status' => ShipmentStatus::Packing,
            'last_status_changed_at' => CarbonImmutable::now(),
        ];
    }

    public function status(ShipmentStatus $status): static
    {
        return $this->state(fn () => [
            'status' => $status,
            'awb_number' => $status->requiresAwb() ? 'JP'.fake()->numerify('##########') : null,
            'shipped_at' => $status->requiresAwb() ? CarbonImmutable::today()->subDays(2) : null,
            'received_at' => $status === ShipmentStatus::Delivered ? CarbonImmutable::today() : null,
        ]);
    }

    /** Statusnya tidak berubah selama $days hari. */
    public function unchangedFor(int $days): static
    {
        return $this->state(fn () => ['last_status_changed_at' => CarbonImmutable::now()->subDays($days)->subHour()]);
    }
}
