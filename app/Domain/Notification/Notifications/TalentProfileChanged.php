<?php

namespace App\Domain\Notification\Notifications;

use App\Domain\Talent\Models\Talent;
use App\Models\User;

/** N-13: talent mengubah profil atau alamat dari portal, untuk PIC kerja sama aktif atau semua Admin. */
class TalentProfileChanged extends AppNotification
{
    /**
     * @param  string  $change  mis. "alamat pengiriman" atau "nomor telepon".
     */
    public function __construct(
        public readonly Talent $talent,
        public readonly string $change,
    ) {}

    public function code(): string
    {
        return 'N-13';
    }

    protected function title(User $notifiable): string
    {
        return "Talent mengubah {$this->change}";
    }

    protected function body(User $notifiable): string
    {
        return "{$this->talent->name} memperbarui {$this->change} dari portal. Pastikan pengiriman berikutnya memakai data terbaru.";
    }

    protected function url(User $notifiable): ?string
    {
        return self::path('internal.talent.show', $this->talent);
    }
}
