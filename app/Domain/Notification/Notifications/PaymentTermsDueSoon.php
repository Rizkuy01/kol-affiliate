<?php

namespace App\Domain\Notification\Notifications;

use App\Models\User;

/** N-18: ringkasan termin mendekati jatuh tempo, untuk Finance, Admin pembuat, dan PIC. */
class PaymentTermsDueSoon extends PaymentTermsReminder
{
    public function code(): string
    {
        return 'N-18';
    }

    protected function title(User $notifiable): string
    {
        return 'Termin mendekati jatuh tempo';
    }

    protected function body(User $notifiable): string
    {
        $days = $this->summary['days'];
        $when = $days === 0 ? 'hari ini' : "{$days} hari lagi";

        return "{$this->totals()}{$this->scopeNote()} segera jatuh tempo. Terdekat: {$this->first()} ({$when}).";
    }

    protected function url(User $notifiable): ?string
    {
        return self::path('internal.keuangan.termin');
    }
}
