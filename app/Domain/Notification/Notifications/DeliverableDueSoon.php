<?php

namespace App\Domain\Notification\Notifications;

use App\Domain\Content\Models\Deliverable;
use App\Models\User;

/** N-06: konten mendekati deadline (sekali per konten), untuk PIC dan talent. */
class DeliverableDueSoon extends AppNotification
{
    public function __construct(public readonly Deliverable $deliverable) {}

    public function code(): string
    {
        return 'N-06';
    }

    protected function title(User $notifiable): string
    {
        return 'Konten mendekati deadline';
    }

    protected function body(User $notifiable): string
    {
        $deliverable = $this->deliverable;
        $days = $deliverable->daysToDeadline() ?? 0;
        $when = $days === 0 ? 'hari ini' : "{$days} hari lagi";
        $talent = self::isTalent($notifiable) ? '' : " · {$deliverable->collaboration->talent->name}";

        return "{$deliverable->title}{$talent}: deadline {$deliverable->deadline->translatedFormat('d M Y')} ({$when}).";
    }

    protected function url(User $notifiable): ?string
    {
        return self::isTalent($notifiable) ? self::path('portal.konten') : self::path('internal.konten.show', $this->deliverable);
    }
}
