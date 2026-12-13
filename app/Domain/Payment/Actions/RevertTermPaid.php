<?php

namespace App\Domain\Payment\Actions;

use App\Domain\ActivityLog\ActivityRecorder;
use App\Domain\Notification\Notifications\PaymentTermStatusChanged;
use App\Domain\Notification\Support\Notifier;
use App\Domain\Payment\Enums\PaymentRequestStatus;
use App\Domain\Payment\Enums\PaymentTermStatus;
use App\Domain\Payment\Models\PaymentRequest;
use App\Domain\Payment\Models\PaymentTerm;
use App\Domain\Payment\Support\Money;
use App\Domain\Shared\Actions\StoreAttachment;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Finance membatalkan tanda dibayar (koreksi) dengan alasan wajib (FR-PAY-08, BRL-12).
 * Termin kembali belum dibayar; data pembayaran lama tetap tercatat di riwayat.
 */
class RevertTermPaid
{
    public function __construct(
        private readonly ActivityRecorder $recorder,
        private readonly StoreAttachment $attachments,
        private readonly RecalculatePaymentRequestStatus $recalculate,
        private readonly Notifier $notifier,
    ) {}

    public function handle(PaymentTerm $term, string $reason): PaymentTerm
    {
        $reason = trim($reason);
        if ($reason === '') {
            throw ValidationException::withMessages(['reason' => 'Alasan koreksi wajib diisi.']);
        }

        return DB::transaction(function () use ($term, $reason) {
            $request = PaymentRequest::query()->whereKey($term->payment_request_id)->lockForUpdate()->firstOrFail();
            $term = PaymentTerm::query()->whereKey($term->id)->firstOrFail();

            if ($request->status === PaymentRequestStatus::Cancelled) {
                throw ValidationException::withMessages(['reason' => 'Pengajuan sudah dibatalkan.']);
            }
            if ($term->status !== PaymentTermStatus::Paid) {
                throw ValidationException::withMessages(['reason' => "Termin {$term->name} belum ditandai dibayar."]);
            }

            $previous = sprintf(
                '%s, tanggal %s, referensi %s',
                Money::format($term->amount),
                $term->paid_at?->translatedFormat('d M Y') ?? '—',
                $term->payment_reference ?? '—',
            );

            $term->status = PaymentTermStatus::Unpaid;
            $term->paid_at = null;
            $term->payment_reference = null;
            $term->marked_paid_by = null;
            $term->marked_paid_at = null;
            // Kembali belum dibayar: pengingat jatuh tempo berlaku lagi.
            $term->due_soon_notified_at = null;
            $term->overdue_notified_at = null;
            $term->save();

            // Bukti transfer milik pembayaran yang dikoreksi tidak berlaku lagi.
            $term->attachments->each(fn ($file) => $this->attachments->delete($file));

            $this->recorder->action($request, 'term_paid_reverted', "Tanda dibayar termin {$term->name} dikoreksi ({$previous}). Alasan: {$reason}");
            $this->recalculate->handle($request);
            $this->notifyTermChange($request, $term, true);

            return $term;
        });
    }

    private function notifyTermChange(PaymentRequest $request, PaymentTerm $term, bool $reverted): void
    {
        $collaboration = $request->collaboration;
        $term->setRelation('paymentRequest', $request);
        $this->notifier->send(
            [$request->creator, ...Notifier::picOrAdmins($collaboration), Notifier::talentOf($collaboration)],
            new PaymentTermStatusChanged($term, $reverted),
        );
    }
}
