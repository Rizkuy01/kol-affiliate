<?php

namespace App\Domain\Notification\Notifications;

use App\Domain\Content\Models\Deliverable;
use App\Models\User;
use Illuminate\Support\Str;

/** N-12: konten perlu revisi, untuk talent. Catatan revisi ikut ditampilkan. */
class DeliverableRevisionRequested extends AppNotification
{
    public function __construct(
        public readonly Deliverable $deliverable,
        public readonly ?string $note = null,
    ) {}

    public function code(): string
    {
        return 'N-12';
    }

    protected function title(User $notifiable): string
    {
        return 'Konten perlu revisi';
    }

    protected function body(User $notifiable): string
    {
        return $this->deliverable->title.($this->note ? ': '.Str::limit($this->note, 160) : '.');
    }

    protected function url(User $notifiable): ?string
    {
        return self::path('portal.konten');
    }
}
