<?php

namespace App\Domain\Notification\Notifications;

use App\Domain\Content\Models\Deliverable;
use App\Models\User;

/** N-05: talent mengirim URL konten, untuk PIC. Dipicu dari portal talent. */
class ContentSubmitted extends AppNotification
{
    public function __construct(public readonly Deliverable $deliverable) {}

    public function code(): string
    {
        return 'N-05';
    }

    protected function title(User $notifiable): string
    {
        return 'Talent mengirim konten';
    }

    protected function body(User $notifiable): string
    {
        return "{$this->deliverable->title} · {$this->deliverable->collaboration->talent->name}. Tinjau kontennya.";
    }

    protected function url(User $notifiable): ?string
    {
        return self::path('internal.konten.show', $this->deliverable);
    }
}
