<?php

namespace App\Domain\Shipment\Actions;

use App\Domain\ActivityLog\ActivityRecorder;
use App\Domain\Notification\Notifications\ReceiptConfirmationRejected;
use App\Domain\Notification\Support\Notifier;
use App\Domain\Shared\Actions\StoreAttachment;
use App\Domain\Shipment\Enums\ShipmentStatus;
use App\Domain\Shipment\Models\ReceiptConfirmation;
use App\Domain\Shipment\Models\Shipment;
use App\Domain\Shipment\Models\ShipmentStatusHistory;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Tim memeriksa konfirmasi terima dari talent.
 *
 * - Verifikasi: status pengiriman menjadi Diterima dengan tanggal dari talent.
 * - Tolak: alasan wajib, foto dari talent dihapus, talent diberi tahu dan dapat mengirim ulang.
 */
class ReviewReceiptConfirmation
{
    public function __construct(
        private readonly ChangeShipmentStatus $changeStatus,
        private readonly ActivityRecorder $recorder,
        private readonly StoreAttachment $attachments,
        private readonly Notifier $notifier,
    ) {}

    public function verify(Shipment $shipment, ReceiptConfirmation $confirmation, User $user): void
    {
        $this->assertPending($shipment, $confirmation);

        if ($shipment->status !== ShipmentStatus::InTransit) {
            throw ValidationException::withMessages([
                'confirmation' => "Status pengiriman sudah {$shipment->status->label()}. Ubah status secara manual atau tolak konfirmasi ini.",
            ]);
        }

        DB::transaction(function () use ($shipment, $confirmation, $user) {
            // ChangeShipmentStatus menandai konfirmasi menunggu sebagai terverifikasi oleh pengguna ini.
            $this->changeStatus->handle($shipment, ShipmentStatus::Delivered, [
                'received_at' => $confirmation->received_at->toDateString(),
                'note' => 'Dikonfirmasi talent lewat portal',
                'source' => ShipmentStatusHistory::SOURCE_TALENT,
            ], $user);
        });
    }

    public function reject(Shipment $shipment, ReceiptConfirmation $confirmation, string $reason, User $user): void
    {
        $this->assertPending($shipment, $confirmation);

        DB::transaction(function () use ($shipment, $confirmation, $reason, $user) {
            $confirmation->fill([
                'status' => ReceiptConfirmation::STATUS_REJECTED,
                'reviewed_by' => $user->id,
                'reviewed_at' => CarbonImmutable::now(),
                'review_note' => $reason,
            ])->save();

            if ($confirmation->attachment) {
                $this->attachments->delete($confirmation->attachment);
            }

            $this->recorder->action($shipment, 'receipt_rejected', "Konfirmasi terima dari talent ditolak. Alasan: {$reason}");

            $this->notifier->send(Notifier::talentOf($shipment->collaboration), new ReceiptConfirmationRejected($shipment, $reason), $user);
        });
    }

    private function assertPending(Shipment $shipment, ReceiptConfirmation $confirmation): void
    {
        if ($confirmation->shipment_id !== $shipment->id || ! $confirmation->isPending()) {
            throw ValidationException::withMessages(['confirmation' => 'Konfirmasi ini sudah diperiksa.']);
        }
    }
}
