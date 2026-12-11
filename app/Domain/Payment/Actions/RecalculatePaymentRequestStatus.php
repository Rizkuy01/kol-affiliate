<?php

namespace App\Domain\Payment\Actions;

use App\Domain\Payment\Enums\PaymentRequestStatus;
use App\Domain\Payment\Enums\PaymentTermStatus;
use App\Domain\Payment\Models\PaymentRequest;
use App\Domain\Payment\Models\PaymentTerm;
use App\Domain\Payment\Support\Money;

/**
 * Menghitung ulang total dan status pengajuan dari termin (FR-PAY-02, FR-PAY-09):
 * Dibatalkan tetap; semua termin dibayar = Lunas; sebagian = Dibayar sebagian; selain itu Belum dibayar.
 * Perubahan status tercatat otomatis di riwayat lewat log model.
 */
class RecalculatePaymentRequestStatus
{
    public function handle(PaymentRequest $request): PaymentRequest
    {
        $terms = $request->terms()->get();
        $request->setRelation('terms', $terms);

        $request->total_amount = Money::fromCents($terms->sum(fn (PaymentTerm $term) => Money::toCents($term->amount)));

        if ($request->status !== PaymentRequestStatus::Cancelled) {
            $paid = $terms->filter(fn (PaymentTerm $term) => $term->status === PaymentTermStatus::Paid)->count();
            $request->status = match (true) {
                $paid === 0 => PaymentRequestStatus::Unpaid,
                $paid === $terms->count() => PaymentRequestStatus::Paid,
                default => PaymentRequestStatus::PartiallyPaid,
            };
        }

        if ($request->isDirty()) {
            $request->save();
        }

        return $request;
    }
}
