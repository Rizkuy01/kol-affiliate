<?php

namespace App\Domain\Notification\Notifications;

use App\Domain\Content\Models\Deliverable;
use App\Models\User;

/** N-07: konten terlambat (sekali per konten), untuk PIC dan talent. */
class DeliverableOverdue extends AppNotification
{
    public function __construct(public readonly Deliverable $deliverable) {}

    public function code(): string
    {
        return 'N-07';
    }

    protected function title(User $notifiable): string
    {
        return 'Konten terlambat';
    }

    protected function body(User $notifiable): string
    {
        $deliverable = $this->deliverable;
        $talent = self::isTalent($notifiable) ? '' : " · {$deliverable->collaboration->talent->name}";

        return "{$deliverable->title}{$talent}: deadline {$deliverable->deadline->translatedFormat('d M Y')} sudah lewat dan konten belum tayang.";
    }

    protected function url(User $notifiable): ?string
    {
        return self::isTalent($notifiable) ? self::path('portal.konten') : self::path('internal.konten.show', $this->deliverable);
    }
}
