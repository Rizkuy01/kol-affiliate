<?php

namespace App\Domain\Notification\Notifications;

use App\Domain\Content\Models\ContentSubmission;
use App\Domain\Content\Models\Deliverable;
use App\Models\User;

/** N-05: talent mengirim URL konten, untuk PIC. Dipicu dari portal talent. */
class ContentSubmitted extends AppNotification
{
    public function __construct(
        public readonly Deliverable $deliverable,
        public readonly string $type = ContentSubmission::TYPE_FINAL,
    ) {}

    public function code(): string
    {
        return 'N-05';
    }

    protected function title(User $notifiable): string
    {
        return $this->type === ContentSubmission::TYPE_DRAFT ? 'Talent mengirim draft konten' : 'Talent mengirim link konten tayang';
    }

    protected function body(User $notifiable): string
    {
        return "{$this->deliverable->title} · {$this->deliverable->collaboration->talent->name}. ".($this->type === ContentSubmission::TYPE_DRAFT ? 'Review draftnya.' : 'Verifikasi link tayangnya.');
    }

    protected function url(User $notifiable): ?string
    {
        return self::path('internal.konten.show', $this->deliverable);
    }
}
