<?php

namespace App\Domain\Notification\Notifications;

use App\Domain\Payment\Models\PaymentTerm;
use App\Domain\Payment\Support\Money;
use App\Models\User;

/** N-02: termin ditandai dibayar atau tanda dibayar dikoreksi; untuk Admin pembuat, PIC, dan talent. */
class PaymentTermStatusChanged extends AppNotification
{
    public function __construct(
        public readonly PaymentTerm $term,
        public readonly bool $reverted = false,
    ) {}

    public function code(): string
    {
        return 'N-02';
    }

    protected function title(User $notifiable): string
    {
        return $this->reverted ? 'Tanda dibayar dikoreksi' : 'Termin dibayar';
    }

    protected function body(User $notifiable): string
    {
        $term = $this->term;
        $request = $term->paymentRequest;
        $amount = Money::format($term->amount);

        if (self::isTalent($notifiable)) {
            return $this->reverted
                ? "Pembayaran {$term->name} ({$amount}) untuk kerja sama {$request->collaboration->reference_no} dikoreksi menjadi belum dibayar."
                : "Pembayaran {$term->name} sebesar {$amount} untuk kerja sama {$request->collaboration->reference_no} sudah ditransfer pada {$term->paid_at?->translatedFormat('d M Y')}.";
        }

        return $this->reverted
            ? "{$term->name} ({$amount}) pada {$request->reference_no} · {$request->collaboration->talent->name} kembali belum dibayar."
            : "{$term->name} ({$amount}) pada {$request->reference_no} · {$request->collaboration->talent->name} dibayar {$term->paid_at?->translatedFormat('d M Y')}.";
    }

    protected function url(User $notifiable): ?string
    {
        return self::isTalent($notifiable)
            ? self::path('portal.pembayaran')
            : self::path('internal.keuangan.pengajuan.show', $this->term->paymentRequest);
    }
}
