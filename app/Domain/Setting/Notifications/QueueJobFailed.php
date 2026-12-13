<?php

namespace App\Domain\Setting\Notifications;

use App\Domain\Notification\Notifications\AppNotification;
use App\Models\User;
use Illuminate\Support\Str;

/** N-17: job antrean gagal setelah semua percobaan, untuk pemantau sistem. */
class QueueJobFailed extends AppNotification
{
    public function __construct(
        public readonly string $uuid,
        public readonly string $job,
        public readonly string $error,
    ) {}

    public function code(): string
    {
        return 'N-17';
    }

    protected function title(User $notifiable): string
    {
        return 'Job antrean gagal';
    }

    protected function body(User $notifiable): string
    {
        return class_basename($this->job).': '.Str::limit($this->error, 140);
    }

    protected function url(User $notifiable): ?string
    {
        return self::path('internal.pengaturan.sistem', ['job' => $this->uuid]);
    }
}
