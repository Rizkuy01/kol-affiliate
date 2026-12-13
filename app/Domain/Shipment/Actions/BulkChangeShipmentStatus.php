<?php

namespace App\Domain\Shipment\Actions;

use App\Domain\Shipment\Enums\ShipmentStatus;
use App\Domain\Shipment\Models\Shipment;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Mengubah status banyak pengiriman sekaligus.
 *
 * Setiap pengiriman diproses sendiri-sendiri lewat ChangeShipmentStatus (aturan, riwayat, dan
 * log aktivitas sama persis dengan ubah status satuan). Pengiriman yang tidak lolos dilewati
 * beserta alasannya, sehingga satu masalah tidak menggagalkan yang lain.
 */
class BulkChangeShipmentStatus
{
    public function __construct(private readonly ChangeShipmentStatus $change) {}

    /**
     * @param  Collection<int, Shipment>  $shipments
     * @param  array{note?: string|null, shipped_at?: string|null, received_at?: string|null}  $data
     * @param  array<string, string|null>  $awbNumbers  Nomor resi per ulid pengiriman.
     * @return array{changed: list<string>, skipped: list<array{reference_no: string, reason: string}>}
     */
    public function handle(Collection $shipments, ShipmentStatus $to, array $data, array $awbNumbers, User $user): array
    {
        $changed = [];
        $skipped = [];

        foreach ($shipments as $shipment) {
            if (Gate::forUser($user)->denies('changeStatus', $shipment)) {
                $skipped[] = ['reference_no' => $shipment->reference_no, 'reason' => 'Tidak dapat diubah (kerja sama sudah dihapus).'];

                continue;
            }

            if ($shipment->status === $to) {
                $skipped[] = ['reference_no' => $shipment->reference_no, 'reason' => "Statusnya sudah {$to->label()}."];

                continue;
            }

            try {
                $this->change->handle($shipment, $to, [
                    ...$data,
                    'awb_number' => $awbNumbers[$shipment->ulid] ?? null,
                ], $user);
                $changed[] = $shipment->reference_no;
            } catch (ValidationException $e) {
                $skipped[] = ['reference_no' => $shipment->reference_no, 'reason' => collect($e->errors())->flatten()->first()];
            }
        }

        return ['changed' => $changed, 'skipped' => $skipped];
    }
}
