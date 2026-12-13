<?php

namespace App\Domain\Shipment\Actions;

use App\Domain\ActivityLog\ActivityRecorder;
use App\Domain\Notification\Notifications\ShipmentReceiptConfirmed;
use App\Domain\Notification\Support\Notifier;
use App\Domain\Shared\Actions\StoreAttachment;
use App\Domain\Shared\Enums\DocumentCategory;
use App\Domain\Shipment\Enums\ShipmentStatus;
use App\Domain\Shipment\Models\ReceiptConfirmation;
use App\Domain\Shipment\Models\Shipment;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Talent mengonfirmasi barang sudah diterima lewat portal (FR-PTL-05, BRL-19).
 *
 * Status pengiriman belum berubah: konfirmasi menunggu verifikasi tim
 * (lihat ReviewReceiptConfirmation). Hanya satu konfirmasi menunggu per pengiriman.
 */
class SubmitReceiptConfirmation
{
    public function __construct(
        private readonly ActivityRecorder $recorder,
        private readonly StoreAttachment $attachments,
        private readonly Notifier $notifier,
    ) {}

    /**
     * @param  array{received_at: string, note?: string|null, photo?: UploadedFile|null}  $data
     */
    public function handle(Shipment $shipment, array $data, User $user): ReceiptConfirmation
    {
        if ($shipment->status !== ShipmentStatus::InTransit) {
            throw ValidationException::withMessages(['received_at' => 'Penerimaan hanya dapat dikonfirmasi untuk paket yang sedang dikirim.']);
        }

        $receivedAt = CarbonImmutable::parse($data['received_at'])->startOfDay();
        if ($shipment->shipped_at && $receivedAt->lt($shipment->shipped_at->startOfDay())) {
            throw ValidationException::withMessages(['received_at' => 'Tanggal diterima tidak boleh sebelum tanggal kirim ('.$shipment->shipped_at->translatedFormat('j M Y').').']);
        }

        $note = isset($data['note']) && trim((string) $data['note']) !== '' ? trim((string) $data['note']) : null;

        return DB::transaction(function () use ($shipment, $data, $user, $receivedAt, $note) {
            // Kunci baris pengiriman agar dua kiriman bersamaan tidak sama-sama lolos.
            Shipment::query()->whereKey($shipment->id)->lockForUpdate()->first();

            if ($shipment->receiptConfirmations()->where('status', ReceiptConfirmation::STATUS_PENDING)->exists()) {
                throw ValidationException::withMessages(['received_at' => 'Konfirmasi sebelumnya masih menunggu verifikasi tim.']);
            }

            $photo = $data['photo'] ?? null;
            $attachment = $photo instanceof UploadedFile
                ? $this->attachments->handle($shipment, 'shipment', $photo, DocumentCategory::ReceiptProof, $user)
                : null;

            $confirmation = $shipment->receiptConfirmations()->create([
                'user_id' => $user->id,
                'received_at' => $receivedAt,
                'confirmed_at' => CarbonImmutable::now(),
                'note' => $note,
                'attachment_id' => $attachment?->id,
                'status' => ReceiptConfirmation::STATUS_PENDING,
            ]);

            $this->recorder->action(
                $shipment,
                'receipt_confirmed',
                'Talent mengonfirmasi barang diterima tanggal '.$receivedAt->translatedFormat('j M Y').'; menunggu verifikasi'.($note ? ". Catatan: {$note}" : ''),
                $attachment ? ['file' => $attachment->original_name] : [],
            );

            $this->notifier->send(Notifier::picOrAdmins($shipment->collaboration), new ShipmentReceiptConfirmed($shipment), $user);

            return $confirmation;
        });
    }
}
