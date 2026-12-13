<?php

namespace App\Domain\Payment\Actions;

use App\Domain\Payment\Enums\PaymentRequestStatus;
use App\Domain\Payment\Models\PaymentRequest;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Membatalkan pengajuan yang belum memiliki termin dibayar, dengan alasan wajib (FR-PAY-06, BRL-12).
 */
class CancelPaymentRequest
{
    public function handle(PaymentRequest $request, string $reason, User $user): PaymentRequest
    {
        $reason = trim($reason);
        if ($reason === '') {
            throw ValidationException::withMessages(['reason' => 'Alasan pembatalan wajib diisi.']);
        }

        return DB::transaction(function () use ($request, $reason, $user) {
            $request = PaymentRequest::query()->whereKey($request->id)->lockForUpdate()->firstOrFail();

            if (! $request->isEditable()) {
                throw ValidationException::withMessages(['reason' => 'Pengajuan yang sudah memiliki termin dibayar atau sudah dibatalkan tidak dapat dibatalkan.']);
            }

            $request->status = PaymentRequestStatus::Cancelled;
            $request->cancelled_reason = $reason;
            $request->cancelled_at = CarbonImmutable::now();
            $request->cancelled_by = $user->id;
            $request->save();

            return $request;
        });
    }
}
