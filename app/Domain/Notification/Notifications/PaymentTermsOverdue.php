<?php

namespace App\Domain\Notification\Notifications;

use App\Models\User;

/** N-19: ringkasan termin lewat jatuh tempo, untuk Finance, Admin pembuat, dan PIC. */
class PaymentTermsOverdue extends PaymentTermsReminder
{
    public function code(): string
    {
        return 'N-19';
    }

    protected function title(User $notifiable): string
    {
        return 'Termin lewat jatuh tempo';
    }

    protected function body(User $notifiable): string
    {
        $days = abs($this->summary['days']);

        return "{$this->totals()}{$this->scopeNote()} sudah lewat jatuh tempo. Terlama: {$this->first()} (lewat {$days} hari).";
    }

    protected function url(User $notifiable): ?string
    {
        return self::path('internal.keuangan.termin', ['jatuh_tempo' => 'lewat']);
    }
}
