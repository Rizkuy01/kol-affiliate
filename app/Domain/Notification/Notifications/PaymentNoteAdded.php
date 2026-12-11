<?php

namespace App\Domain\Notification\Notifications;

use App\Domain\Payment\Models\PaymentRequest;
use App\Models\User;
use Illuminate\Support\Str;

/** N-03: catatan baru dari Finance, untuk Admin pembuat dan PIC. */
class PaymentNoteAdded extends AppNotification
{
    public function __construct(
        public readonly PaymentRequest $request,
        public readonly string $note,
    ) {}

    public function code(): string
    {
        return 'N-03';
    }

    protected function title(User $notifiable): string
    {
        return 'Catatan baru dari Finance';
    }

    protected function body(User $notifiable): string
    {
        return "{$this->request->reference_no} · {$this->request->collaboration->talent->name}: ".Str::limit($this->note, 140);
    }

    protected function url(User $notifiable): ?string
    {
        return self::path('internal.keuangan.pengajuan.show', $this->request);
    }
}
