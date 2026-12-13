<?php

namespace App\Domain\Setting\Notifications;

use App\Domain\Notification\Notifications\AppNotification;
use App\Domain\Setting\Models\SystemError;
use App\Models\User;
use Illuminate\Support\Str;

/** N-16: error aplikasi baru (atau muncul lagi), untuk pemantau sistem. */
class SystemErrorOccurred extends AppNotification
{
    public function __construct(public readonly SystemError $error) {}

    public function code(): string
    {
        return 'N-16';
    }

    protected function title(User $notifiable): string
    {
        return $this->error->occurrences > 1 ? 'Error aplikasi muncul lagi' : 'Error aplikasi baru';
    }

    protected function body(User $notifiable): string
    {
        $where = $this->error->url ? ' · '.Str::limit($this->error->url, 80) : '';

        return $this->error->reference().': '.class_basename($this->error->exception).' · '.Str::limit($this->error->message, 120).$where;
    }

    protected function url(User $notifiable): ?string
    {
        return self::path('internal.pengaturan.sistem', ['error' => $this->error->id]);
    }
}
