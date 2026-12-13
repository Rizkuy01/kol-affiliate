<?php

namespace App\Domain\Notification\Notifications;

use App\Domain\Content\Models\Deliverable;
use App\Models\User;
use Illuminate\Support\Str;

/**
 * N-15: link konten tayang dari talent ditolak tim, untuk talent. Tambahan di luar
 * daftar N-01–N-13 (keputusan portal V1.0); draft yang ditolak memakai N-12.
 */
class ContentSubmissionRejected extends AppNotification
{
    public function __construct(public readonly Deliverable $deliverable, public readonly string $reason) {}

    public function code(): string
    {
        return 'N-15';
    }

    protected function title(User $notifiable): string
    {
        return 'Link konten tayang perlu dicek ulang';
    }

    protected function body(User $notifiable): string
    {
        return $this->deliverable->title.': '.Str::limit($this->reason, 160);
    }

    protected function url(User $notifiable): ?string
    {
        return self::path('portal.konten.show', $this->deliverable);
    }
}
