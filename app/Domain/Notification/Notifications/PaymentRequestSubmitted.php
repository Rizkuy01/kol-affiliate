<?php

namespace App\Domain\Notification\Notifications;

use App\Domain\Payment\Models\PaymentRequest;
use App\Domain\Payment\Support\Money;
use App\Models\User;

/** N-01: pengajuan pembayaran baru, untuk semua Finance. */
class PaymentRequestSubmitted extends AppNotification
{
    public function __construct(public readonly PaymentRequest $request) {}

    public function code(): string
    {
        return 'N-01';
    }

    protected function title(User $notifiable): string
    {
        return 'Pengajuan pembayaran baru';
    }

    protected function body(User $notifiable): string
    {
        $request = $this->request;

        return sprintf('%s · %s · %s, diajukan %s.', $request->reference_no, $request->collaboration->talent->name, Money::format($request->total_amount), $request->creator?->name ?? 'Admin');
    }

    protected function url(User $notifiable): ?string
    {
        return self::path('internal.keuangan.pengajuan.show', $this->request);
    }
}
