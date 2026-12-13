<?php

namespace App\Domain\Notification\Notifications;

use App\Domain\Collaboration\Models\Collaboration;
use App\Models\User;

/** N-10: kerja sama baru untuk talent (status bukan Draft lagi). */
class CollaborationStarted extends AppNotification
{
    public function __construct(public readonly Collaboration $collaboration) {}

    public function code(): string
    {
        return 'N-10';
    }

    protected function title(User $notifiable): string
    {
        return 'Kerja sama baru';
    }

    protected function body(User $notifiable): string
    {
        $collaboration = $this->collaboration;
        $name = $collaboration->campaign?->name ? "{$collaboration->campaign->name} ({$collaboration->reference_no})" : $collaboration->reference_no;

        return "Kerja sama {$name} sudah disepakati. Lihat produk, konten, dan detailnya di portal.";
    }

    protected function url(User $notifiable): ?string
    {
        return self::path('portal.kerja-sama');
    }
}
