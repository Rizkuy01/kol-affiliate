<?php

namespace App\Domain\Shipment\Actions;

use App\Domain\ActivityLog\ActivityRecorder;
use App\Domain\Notification\Notifications\ShipmentProblem;
use App\Domain\Notification\Notifications\ShipmentShipped;
use App\Domain\Notification\Support\Notifier;
use App\Domain\Shared\Actions\StoreAttachment;
use App\Domain\Shared\Enums\DocumentCategory;
use App\Domain\Shipment\Enums\ShipmentStatus;
use App\Domain\Shipment\Models\ReceiptConfirmation;
use App\Domain\Shipment\Models\Shipment;
use App\Domain\Shipment\Models\ShipmentStatusHistory;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Mengubah status pengiriman (FR-SHP-03/05/06).
 *
 * - Nomor resi wajib sejak "Dalam pengiriman"; tanggal kirim diisi hari ini bila kosong.
 * - "Diterima" wajib tanggal terima dan dapat disertai bukti terima.
 * - Status final hanya dapat dikoreksi dengan alasan.
 * - Setiap perubahan tercatat di riwayat status dan memperbarui last_status_changed_at.
 */
class ChangeShipmentStatus
{
    public function __construct(
        private readonly ActivityRecorder $recorder,
        private readonly StoreAttachment $attachments,
        private readonly Notifier $notifier,
    ) {}

    /**
     * @param  array{note?: string|null, awb_number?: string|null, shipped_at?: string|null, received_at?: string|null, proof?: UploadedFile|null, source?: string}  $data
     */
    public function handle(Shipment $shipment, ShipmentStatus $to, array $data, ?User $user): Shipment
    {
        $from = $shipment->status;
        $note = isset($data['note']) && trim((string) $data['note']) !== '' ? trim((string) $data['note']) : null;

        if (! $from->canTransitionTo($to)) {
            throw ValidationException::withMessages(['status' => "Status tidak dapat diubah dari {$from->label()} ke {$to->label()}."]);
        }

        $correction = $from->isFinal();
        if ($correction && $note === null) {
            throw ValidationException::withMessages(['note' => 'Alasan koreksi wajib diisi karena status sebelumnya sudah final.']);
        }

        $awb = isset($data['awb_number']) && trim((string) $data['awb_number']) !== '' ? trim((string) $data['awb_number']) : $shipment->awb_number;
        if ($to->requiresAwb() && $awb === null) {
            throw ValidationException::withMessages(['awb_number' => 'Nomor resi wajib diisi.']);
        }

        $receivedAt = null;
        if ($to === ShipmentStatus::Delivered) {
            if (empty($data['received_at'])) {
                throw ValidationException::withMessages(['received_at' => 'Tanggal diterima wajib diisi.']);
            }
            $receivedAt = CarbonImmutable::parse($data['received_at'])->startOfDay();
            $shippedAt = $shipment->shipped_at ?? (isset($data['shipped_at']) && $data['shipped_at'] ? CarbonImmutable::parse($data['shipped_at']) : null);
            if ($shippedAt && $receivedAt->lt($shippedAt)) {
                throw ValidationException::withMessages(['received_at' => 'Tanggal diterima tidak boleh sebelum tanggal kirim.']);
            }
        }

        return DB::transaction(function () use ($shipment, $from, $to, $note, $correction, $awb, $receivedAt, $data, $user) {
            // Mengaktifkan lagi pengiriman batal: kuantitasnya kembali dihitung terhadap alokasi.
            if ($from === ShipmentStatus::Cancelled) {
                $this->assertItemsStillAvailable($shipment);
            }

            $now = CarbonImmutable::now();
            $shipment->awb_number = $awb;
            if ($to === ShipmentStatus::InTransit && ! $shipment->shipped_at) {
                $shipment->shipped_at = isset($data['shipped_at']) && $data['shipped_at'] ? CarbonImmutable::parse($data['shipped_at']) : $now->startOfDay();
            }
            $shipment->received_at = $to === ShipmentStatus::Delivered ? $receivedAt : null;
            $shipment->status = $to;
            $shipment->last_status_changed_at = $now;
            // Periode macet baru dimulai: N-08 boleh dikirim lagi bila macet kembali.
            $shipment->stuck_notified_at = null;
            $shipment->save();

            $shipment->statusHistories()->create([
                'from_status' => $from,
                'to_status' => $to,
                'note' => $note,
                'is_correction' => $correction,
                'source' => $data['source'] ?? ShipmentStatusHistory::SOURCE_MANUAL,
                'changed_by' => $user?->id,
                'changed_at' => $now,
            ]);

            $verb = $correction ? 'dikoreksi' : 'diubah';
            // Catatan ikut di deskripsi: riwayat perubahan adalah tempat riwayat status tampil di detail pengiriman.
            $this->recorder->action($shipment, 'status_changed', "Status {$verb}: {$from->label()} → {$to->label()}".($note ? ". Catatan: {$note}" : ''));

            $proof = $data['proof'] ?? null;
            if ($to === ShipmentStatus::Delivered && $proof instanceof UploadedFile) {
                $attachment = $this->attachments->handle($shipment, 'shipment', $proof, DocumentCategory::ReceiptProof, $user);
                $this->recorder->action($shipment, 'proof_uploaded', 'Bukti terima diunggah', ['file' => $attachment->original_name]);
            }

            // Diterima dicatat manual: konfirmasi talent yang masih menunggu ikut dianggap terverifikasi.
            if ($to === ShipmentStatus::Delivered) {
                $shipment->receiptConfirmations()->where('status', ReceiptConfirmation::STATUS_PENDING)->update([
                    'status' => ReceiptConfirmation::STATUS_VERIFIED,
                    'reviewed_by' => $user?->id,
                    'reviewed_at' => $now,
                ]);
            }

            $this->notify($shipment, $from, $to, $correction, $user);

            return $shipment;
        });
    }

    private function notify(Shipment $shipment, ShipmentStatus $from, ShipmentStatus $to, bool $correction, ?User $user): void
    {
        $collaboration = $shipment->collaboration;

        if (in_array($to, [ShipmentStatus::Failed, ShipmentStatus::Returned], true)) {
            $this->notifier->send(Notifier::picOrAdmins($collaboration), new ShipmentProblem($shipment), $user);
        }

        // Koreksi (mis. Diterima kembali ke Dalam pengiriman) tidak dikabarkan ulang ke talent.
        if ($to === ShipmentStatus::InTransit && $from !== ShipmentStatus::InTransit && ! $correction) {
            $this->notifier->send(Notifier::talentOf($collaboration), new ShipmentShipped($shipment), $user);
        }
    }

    private function assertItemsStillAvailable(Shipment $shipment): void
    {
        foreach ($shipment->items()->with('allocation.product')->get() as $item) {
            $allocation = $item->allocation()->lockForUpdate()->firstOrFail();
            $remaining = $allocation->remainingQuantity($shipment->id);

            if ($item->quantity > $remaining) {
                throw ValidationException::withMessages([
                    'status' => "Tidak dapat diaktifkan lagi: {$item->allocation->product->name} hanya tersisa {$remaining} yang belum dikirim.",
                ]);
            }
        }
    }
}
